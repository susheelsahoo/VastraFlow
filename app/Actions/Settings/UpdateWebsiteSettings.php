<?php

namespace App\Actions\Settings;

use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\MediaOptimizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Throwable;

class UpdateWebsiteSettings
{
    public function __construct(private readonly MediaOptimizer $mediaOptimizer) {}

    /** @param array<string, mixed> $attributes */
    public function handle(
        WebsiteSetting $websiteSetting,
        array $attributes,
        User $actor,
        Request $request,
    ): WebsiteSetting {
        $storedLogoPath = null;
        if ($request->hasFile('logo')) {
            $logoFile = $request->file('logo');
            $storedLogoPath = $logoFile
                ? $this->mediaOptimizer->storeOptimizedImage(
                    $logoFile,
                    'website',
                    'public',
                    (int) config('media.image.logo_max_dimension', 800),
                )
                : null;
            if (! is_string($storedLogoPath)) {
                throw new RuntimeException('The website logo could not be stored.');
            }
        }
        $oldLogoPath = $websiteSetting->logo_path;
        $removeLogo = (bool) ($attributes['remove_logo'] ?? false);

        try {
            $websiteSetting = DB::transaction(function () use (
                $websiteSetting,
                $attributes,
                $actor,
                $request,
                $storedLogoPath,
                $removeLogo,
            ): WebsiteSetting {
                $stores = $this->protectedStores();
                $oldValues = $this->auditValues($websiteSetting, $stores);

                $websiteAttributes = Arr::except($attributes, ['stores', 'logo', 'remove_logo']);
                if ($storedLogoPath !== null) {
                    $websiteAttributes['logo_path'] = $storedLogoPath;
                } elseif ($removeLogo) {
                    $websiteAttributes['logo_path'] = null;
                }

                $websiteSetting->update($websiteAttributes);
                foreach ($attributes['stores'] as $storeAttributes) {
                    $store = $stores->firstWhere('id', (int) $storeAttributes['id']);
                    if (! $store instanceof Store) {
                        throw new LogicException('A protected store is missing from the settings update.');
                    }

                    $store->update(Arr::except($storeAttributes, ['id']));
                }

                $websiteSetting->refresh();
                $stores = $this->protectedStores();
                AuditLog::record(
                    event: 'website_settings.updated',
                    actor: $actor,
                    auditable: $websiteSetting,
                    oldValues: $oldValues,
                    newValues: $this->auditValues($websiteSetting, $stores),
                    request: $request,
                );

                return $websiteSetting;
            });
        } catch (Throwable $exception) {
            if ($storedLogoPath !== null) {
                Storage::disk('public')->delete($storedLogoPath);
            }

            throw $exception;
        }

        if ($oldLogoPath !== null && $oldLogoPath !== $websiteSetting->logo_path) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return $websiteSetting;
    }

    /** @return Collection<int, Store> */
    private function protectedStores(): Collection
    {
        return Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->orderBy('code')
            ->get();
    }

    /** @param Collection<int, Store> $stores */
    private function auditValues(WebsiteSetting $websiteSetting, Collection $stores): array
    {
        return [
            'website' => Arr::except($websiteSetting->getAttributes(), ['created_at', 'updated_at']),
            'stores' => $stores->map(fn (Store $store): array => Arr::only($store->getAttributes(), [
                'id',
                'code',
                'name',
                'email',
                'phone',
                'address_line_1',
                'address_line_2',
                'city',
                'state',
                'postal_code',
                'receipt_header',
                'receipt_footer',
            ]))->all(),
        ];
    }
}

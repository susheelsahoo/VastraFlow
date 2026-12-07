<?php

namespace App\Actions\Settings;

use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use LogicException;

class UpdateWebsiteSettings
{
    /** @param array<string, mixed> $attributes */
    public function handle(
        WebsiteSetting $websiteSetting,
        array $attributes,
        User $actor,
        Request $request,
    ): WebsiteSetting {
        return DB::transaction(function () use ($websiteSetting, $attributes, $actor, $request): WebsiteSetting {
            $stores = $this->protectedStores();
            $oldValues = $this->auditValues($websiteSetting, $stores);

            $websiteSetting->update(Arr::except($attributes, ['stores']));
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

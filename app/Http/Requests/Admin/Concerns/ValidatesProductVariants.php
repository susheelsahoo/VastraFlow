<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

trait ValidatesProductVariants
{
    protected function prepareVariantIdentifiers(): void
    {
        $variants = $this->input('variants', []);
        if (! is_array($variants)) {
            return;
        }

        $productSlug = Str::slug((string) ($this->input('slug') ?: $this->input('name', 'product')));
        $productToken = Str::upper(substr(str_replace('-', '', $productSlug), 0, 20)) ?: 'PRODUCT';
        $productHash = strtoupper(substr(hash('sha256', $productSlug), 0, 6));
        $usedSkus = [];
        $usedBarcodes = [];

        foreach ($variants as $index => $variant) {
            if (! is_array($variant)) {
                continue;
            }

            $sku = trim((string) ($variant['sku'] ?? ''));
            $barcode = trim((string) ($variant['barcode'] ?? ''));

            if (! empty($variant['id'])) {
                $existing = ProductVariant::query()->find((int) $variant['id']);
                $sku = $sku !== '' ? $sku : (string) $existing?->sku;
                $barcode = $barcode !== '' ? $barcode : (string) $existing?->barcode;
            }

            $sizeToken = Str::upper(substr(Str::slug((string) ($variant['size'] ?? ''), ''), 0, 12)) ?: 'SIZE';
            $colourToken = Str::upper(substr(Str::slug((string) ($variant['colour'] ?? ''), ''), 0, 12)) ?: 'COLOUR';

            if ($sku === '') {
                $baseSku = "GNB-{$productToken}-{$sizeToken}-{$colourToken}-{$productHash}";
                $sku = $baseSku;
                $suffix = 1;

                while (isset($usedSkus[mb_strtolower($sku)]) || ProductVariant::query()->where('sku', $sku)->exists()) {
                    $sku = $baseSku.'-'.$suffix++;
                }
            }

            if ($barcode === '') {
                do {
                    $barcode = 'GUR'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
                } while (isset($usedBarcodes[$barcode]) || ProductVariant::query()->where('barcode', $barcode)->exists());
            }

            $variants[$index]['sku'] = $sku;
            $variants[$index]['barcode'] = $barcode;
            $usedSkus[mb_strtolower($sku)] = true;
            $usedBarcodes[$barcode] = true;
        }

        $this->merge(['variants' => $variants]);
    }

    /** @return array<string, array<mixed>> */
    protected function variantRules(bool $updating): array
    {
        return [
            'variants' => ['required', 'array', 'min:1', 'max:100'],
            'variants.*.id' => $updating
                ? ['nullable', 'integer', 'distinct', 'exists:product_variants,id']
                : ['prohibited'],
            'variants.*.sku' => ['required', 'string', 'max:80', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', 'distinct:ignore_case'],
            'variants.*.barcode' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', 'distinct:ignore_case'],
            'variants.*.size' => ['required', 'string', 'max:50'],
            'variants.*.colour' => ['required', 'string', 'max:80'],
            'variants.*.quantities' => ['required', 'array'],
            'variants.*.quantities.*' => ['required', 'integer', 'min:0', 'max:1000000'],
            'inventory_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function validateVariants(Validator $validator, ?Product $product = null): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $variants = $this->input('variants', []);
        $conflictingVariants = ProductVariant::query()
            ->select(['id', 'sku', 'barcode'])
            ->where(function ($query) use ($variants): void {
                $query->whereIn('sku', collect($variants)->pluck('sku'))
                    ->orWhereIn('barcode', collect($variants)->pluck('barcode'));
            })
            ->get();
        $storeIds = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();

        if (count($storeIds) !== 2) {
            $validator->errors()->add('variants', 'Store 1 and Store 2 must both be active before quantities can be saved.');

            return;
        }

        $combinations = [];
        $submittedVariantIds = [];
        foreach ($variants as $index => $variant) {
            $variantId = (int) ($variant['id'] ?? 0);
            $skuConflict = $conflictingVariants->first(
                fn (ProductVariant $existingVariant): bool => $existingVariant->id !== $variantId
                    && mb_strtolower($existingVariant->sku) === mb_strtolower($variant['sku']),
            );
            if ($skuConflict !== null) {
                $validator->errors()->add("variants.{$index}.sku", 'This SKU is already assigned to another variant.');
            }

            $barcodeConflict = $conflictingVariants->first(
                fn (ProductVariant $existingVariant): bool => $existingVariant->id !== $variantId
                    && mb_strtolower($existingVariant->barcode) === mb_strtolower($variant['barcode']),
            );
            if ($barcodeConflict !== null) {
                $validator->errors()->add("variants.{$index}.barcode", 'This barcode is already assigned to another variant.');
            }

            $combination = mb_strtolower(trim((string) ($variant['size'] ?? ''))).'|'.mb_strtolower(trim((string) ($variant['colour'] ?? '')));
            if (isset($combinations[$combination])) {
                $validator->errors()->add("variants.{$index}.colour", 'Each size and colour combination must be unique.');
            }
            $combinations[$combination] = true;

            $quantityStoreIds = collect(array_keys($variant['quantities'] ?? []))
                ->map(fn ($id): int => (int) $id)
                ->sort()
                ->values()
                ->all();
            if ($quantityStoreIds !== $storeIds) {
                $validator->errors()->add("variants.{$index}.quantities", 'Enter a quantity for both Store 1 and Store 2.');
            }

            if (! empty($variant['id'])) {
                $submittedVariantIds[] = (int) $variant['id'];
            }
        }

        if ($product === null) {
            return;
        }

        $existingVariants = ProductVariant::query()
            ->whereBelongsTo($product)
            ->with('inventories')
            ->get()
            ->keyBy('id');

        if ($existingVariants->keys()->map(fn ($id): int => (int) $id)->sort()->values()->all()
            !== collect($submittedVariantIds)->sort()->values()->all()) {
            $validator->errors()->add('variants', 'Existing variants cannot be removed from the product editor.');

            return;
        }

        foreach ($variants as $variant) {
            if (empty($variant['id'])) {
                continue;
            }

            $existingVariant = $existingVariants->get((int) $variant['id']);
            if ($existingVariant === null) {
                $validator->errors()->add('variants', 'One or more variants do not belong to this product.');

                return;
            }

            foreach ($variant['quantities'] ?? [] as $storeId => $quantity) {
                $currentQuantity = (int) ($existingVariant->inventories->firstWhere('store_id', (int) $storeId)?->quantity_on_hand ?? 0);
                if ($currentQuantity !== (int) $quantity && blank($this->input('inventory_note'))) {
                    $validator->errors()->add('inventory_note', 'Explain why the store quantity is changing.');

                    return;
                }
            }
        }
    }

    protected function prepareVariantsForValidation(): void
    {
        $variants = collect($this->input('variants', []))->map(function ($variant): array {
            $variant = is_array($variant) ? $variant : [];
            $variant['sku'] = mb_strtoupper(trim((string) ($variant['sku'] ?? '')));
            $variant['barcode'] = mb_strtoupper(trim((string) ($variant['barcode'] ?? '')));
            $variant['size'] = trim((string) ($variant['size'] ?? ''));
            $variant['colour'] = trim((string) ($variant['colour'] ?? ''));

            return $variant;
        })->values()->all();

        $this->merge(['variants' => $variants]);
    }
}

<?php

namespace App\Actions\Catalogue;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImportBatch;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class ImportProductsFromSpreadsheet
{
    private const MAX_VARIANT_ROWS = 500;

    private const MAX_DISPLAYED_ERRORS = 100;

    public function __construct(private readonly SaveProduct $saveProduct) {}

    /**
     * @return array{products: int, variants: int}
     *
     * @throws ValidationException
     */
    public function handle(UploadedFile $file, User $actor, Request $request): array
    {
        $products = $this->validatedProducts($file);

        $variantCount = array_sum(array_map(fn (array $product): int => count($product['attributes']['variants']), $products));

        DB::transaction(function () use ($products, $actor, $request): void {
            foreach ($products as $product) {
                $this->saveProduct->handle($product['attributes'], $actor, $request);
            }
        });

        return [
            'products' => count($products),
            'variants' => $variantCount,
        ];
    }

    /**
     * Validate the complete workbook and return a safe review summary without writing catalogue or inventory records.
     *
     * @return array{products: int, variants: int, store_one_quantity: int, store_two_quantity: int, items: list<array{product_code: string, name: string, description: ?string, category: string, collections: list<string>, classification: string, original_price: string, price: string, variants: list<array{size: string, colour: string, sku: string, barcode: string, store_one_quantity: int, store_two_quantity: int}>}>}
     *
     * @throws ValidationException
     */
    public function preview(UploadedFile $file): array
    {
        $products = $this->validatedProducts($file);
        $storeIds = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->pluck('id', 'code');
        $categoryIds = array_map(
            fn (array $product): int => (int) $product['attributes']['category_id'],
            $products,
        );
        $categoryNames = Category::query()
            ->whereKey($categoryIds)
            ->pluck('name', 'id');
        $collectionIds = array_unique(array_merge(
            ...array_map(fn (array $product): array => $product['attributes']['collection_ids'], $products),
        ));
        $collectionNames = ProductCollection::query()
            ->whereKey($collectionIds)
            ->pluck('name', 'id');
        $items = [];
        $storeOneQuantity = 0;
        $storeTwoQuantity = 0;

        foreach ($products as $product) {
            $attributes = $product['attributes'];
            $variants = [];

            foreach ($attributes['variants'] as $variant) {
                $storeOneVariantQuantity = (int) $variant['quantities'][$storeIds[Store::STORE_ONE_CODE]];
                $storeTwoVariantQuantity = (int) $variant['quantities'][$storeIds[Store::STORE_TWO_CODE]];
                $storeOneQuantity += $storeOneVariantQuantity;
                $storeTwoQuantity += $storeTwoVariantQuantity;
                $variants[] = [
                    'size' => $variant['size'],
                    'colour' => $variant['colour'],
                    'sku' => $variant['sku'],
                    'barcode' => $variant['barcode'],
                    'store_one_quantity' => $storeOneVariantQuantity,
                    'store_two_quantity' => $storeTwoVariantQuantity,
                ];
            }

            $items[] = [
                'product_code' => $product['product_code'],
                'name' => $attributes['name'],
                'description' => $attributes['description'],
                'category' => (string) $categoryNames[$attributes['category_id']],
                'collections' => array_values(array_map(
                    fn (int $id): string => (string) $collectionNames[$id],
                    $attributes['collection_ids'],
                )),
                'classification' => $attributes['classification'],
                'original_price' => $attributes['original_price'],
                'price' => $attributes['price'],
                'variants' => $variants,
            ];
        }

        return [
            'products' => count($items),
            'variants' => array_sum(array_map(fn (array $item): int => count($item['variants']), $items)),
            'store_one_quantity' => $storeOneQuantity,
            'store_two_quantity' => $storeTwoQuantity,
            'items' => $items,
        ];
    }

    /** @return array<string, int> Product Code to newly created product ID */
    public function stagePendingProducts(
        UploadedFile $file,
        ProductImportBatch $batch,
        User $actor,
        Request $request,
        array $preview,
    ): array {
        $identifiersByVariant = [];
        foreach ($preview['items'] as $item) {
            foreach ($item['variants'] as $variant) {
                $identifiersByVariant[$this->variantIdentifierKey(
                    $item['product_code'],
                    $variant['size'],
                    $variant['colour'],
                )] = [
                    'sku' => $variant['sku'],
                    'barcode' => $variant['barcode'],
                ];
            }
        }
        $products = $this->validatedProducts($file, $identifiersByVariant);
        $productIds = [];
        $storeIds = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->pluck('id', 'code');

        foreach ($products as $importedProduct) {
            $attributes = $importedProduct['attributes'];
            $attributes['status'] = ProductStatus::PendingReview->value;
            foreach ($attributes['variants'] as &$variant) {
                $variant['quantities'] = [
                    (int) $storeIds[Store::STORE_ONE_CODE] => 0,
                    (int) $storeIds[Store::STORE_TWO_CODE] => 0,
                ];
            }
            unset($variant);

            $product = $this->saveProduct->handle($attributes, $actor, $request);
            $product->update(['product_import_batch_id' => $batch->id]);
            $productIds[$importedProduct['product_code']] = (int) $product->id;
        }

        return $productIds;
    }

    /**
     * @return list<array{product_code: string, row: int, attributes: array<string, mixed>}>
     *
     * @throws ValidationException
     */
    /**
     * @param  array<string, array{sku: string, barcode: string}>  $identifiersByVariant
     * @return list<array{product_code: string, row: int, attributes: array<string, mixed>}>
     *
     * @throws ValidationException
     */
    private function validatedProducts(UploadedFile $file, array $identifiersByVariant = []): array
    {
        $errors = [];
        $rows = $this->readRows($file, $errors);
        $products = $this->groupRows($rows, $errors, $identifiersByVariant);

        if ($products === []) {
            $errors[] = 'The Products sheet has no product rows. Download a fresh template with a sample product, or add product rows before uploading.';
        }

        $this->validateExistingCatalogueConflicts($products, $errors);

        if ($errors !== []) {
            $this->throwImportErrors($errors);
        }

        return $products;
    }

    /**
     * @param  list<string>  $errors
     * @return list<array{row: int, cells: list<mixed>}>
     */
    private function readRows(UploadedFile $file, array &$errors): array
    {
        $spreadsheet = null;

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly('Products');
            $spreadsheet = $reader->load($file->getPathname());
            $worksheet = $spreadsheet->getSheetByName('Products');

            if (! $worksheet instanceof Worksheet) {
                $errors[] = 'The workbook must contain a worksheet named Products.';

                return [];
            }

            return $this->extractRows($worksheet, $errors);
        } catch (Throwable) {
            $errors[] = 'Excel could not read this file. Download a fresh .xlsx template and copy your values into its Products sheet.';

            return [];
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    /**
     * @param  list<string>  $errors
     * @return list<array{row: int, cells: list<mixed>}>
     */
    private function extractRows(Worksheet $worksheet, array &$errors): array
    {
        $expectedHeaders = ProductImportTemplate::HEADERS;
        $highestColumn = Coordinate::columnIndexFromString($worksheet->getHighestDataColumn());
        $skuHeaders = array_merge(
            array_slice($expectedHeaders, 0, 10),
            ['SKU'],
            array_slice($expectedHeaders, 10),
        );
        $legacyHeaders = array_merge(
            array_slice($skuHeaders, 0, 11),
            ['Barcode'],
            array_slice($skuHeaders, 11),
        );

        if (! in_array($highestColumn, [count($expectedHeaders), count($skuHeaders), count($legacyHeaders)], true)) {
            $errors[] = 'The Products sheet must use the template columns without adding or removing columns.';

            return [];
        }

        $headers = [];
        for ($index = 0; $index < $highestColumn; $index++) {
            $cell = $worksheet->getCell(Coordinate::stringFromColumnIndex($index + 1).'1');
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                $errors[] = 'Column headings must be plain text, not formulas.';

                return [];
            }

            $headers[] = is_string($cell->getValue()) ? trim($cell->getValue()) : '';
        }

        if (! in_array($headers, [$expectedHeaders, $skuHeaders, $legacyHeaders], true)) {
            $errors[] = 'The Products sheet headings do not match the template. Download a fresh template and keep its header row unchanged.';

            return [];
        }
        $hasSkuColumn = $headers === $skuHeaders || $headers === $legacyHeaders;
        $hasLegacyBarcodeColumn = $headers === $legacyHeaders;

        $highestRow = $worksheet->getHighestDataRow();
        if ($highestRow - 1 > self::MAX_VARIANT_ROWS) {
            $errors[] = 'The workbook can contain no more than '.self::MAX_VARIANT_ROWS.' variant rows.';

            return [];
        }

        $rows = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $cells = [];
            $hasFormula = false;
            for ($column = 1; $column <= $highestColumn; $column++) {
                $cell = $worksheet->getCell(Coordinate::stringFromColumnIndex($column).$row);
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    $errors[] = "Row {$row}: formulas are not supported. Replace formula cells with plain values.";
                    $hasFormula = true;
                    $cells[] = null;

                    continue;
                }

                $cells[] = $cell->getValue();
            }
            if ($hasLegacyBarcodeColumn) {
                array_splice($cells, 11, 1);
            }
            if (! $hasSkuColumn) {
                array_splice($cells, 10, 0, [null]);
            }

            if ($hasFormula || ! $this->isBlankRow($cells)) {
                $rows[] = ['row' => $row, 'cells' => $cells];
            }
        }

        return $rows;
    }

    /**
     * @param  list<array{row: int, cells: list<mixed>}>  $rows
     * @param  array<string, array{sku: string, barcode: string}>  $identifiersByVariant
     * @param  list<string>  $errors
     * @return list<array{product_code: string, row: int, attributes: array<string, mixed>}>
     */
    private function groupRows(array $rows, array &$errors, array $identifiersByVariant): array
    {
        $stores = Store::query()
            ->whereIn('code', [Store::STORE_ONE_CODE, Store::STORE_TWO_CODE])
            ->where('is_active', true)
            ->get(['id', 'code'])
            ->keyBy('code');

        if ($stores->count() !== 2) {
            $errors[] = 'Store 1 and Store 2 must both be active before product quantities can be imported.';

            return [];
        }

        $categoryMatches = Category::query()->get(['id', 'name'])->groupBy(
            fn (Category $category): string => $this->normalize($category->name),
        );
        $collectionMatches = ProductCollection::query()->get(['id', 'name'])->groupBy(
            fn (ProductCollection $collection): string => $this->normalize($collection->name),
        );
        $groups = [];
        $seenSkus = [];
        $seenBarcodes = [];

        foreach ($rows as $rowData) {
            $row = $rowData['row'];
            $cells = $rowData['cells'];
            $productCode = $this->requiredText($cells[0], 'Product Code', $row, 50, $errors);
            $name = $this->requiredText($cells[1], 'Product Name', $row, 200, $errors);
            $description = $this->optionalText($cells[2], 'Description', $row, 20000, $errors);
            $categoryName = $this->requiredText($cells[3], 'Category Name', $row, 150, $errors);
            $collectionNames = $this->optionalText($cells[4], 'Collection Names', $row, 1000, $errors) ?? '';
            $classificationValue = $this->requiredText($cells[5], 'Classification', $row, 20, $errors);
            $originalPrice = $this->price($cells[6], 'Original Price (INR)', $row, $errors);
            $price = $this->price($cells[7], 'Selling Price (INR)', $row, $errors);
            $size = $this->requiredText($cells[8], 'Size', $row, 50, $errors);
            $colour = $this->requiredText($cells[9], 'Colour', $row, 80, $errors);
            $skuText = $this->optionalText($cells[10], 'SKU', $row, 80, $errors);
            $sku = $skuText === null ? null : $this->identifier($skuText, 'SKU', $row, 80, $errors);
            $storeOneQuantity = $this->quantity($cells[11], 'Store 1 Quantity', $row, $errors);
            $storeTwoQuantity = $this->quantity($cells[12], 'Store 2 Quantity', $row, $errors);

            if ($productCode !== null && ! preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', mb_strtoupper($productCode))) {
                $errors[] = "Row {$row}: Product Code may contain only letters, numbers, dots, underscores, and hyphens.";
            }

            if ($productCode === null || $name === null || $categoryName === null || $classificationValue === null
                || $originalPrice === null || $price === null || $size === null || $colour === null
                || $storeOneQuantity === null || $storeTwoQuantity === null) {
                continue;
            }

            if ((float) $originalPrice < (float) $price) {
                $errors[] = "Row {$row}: Original Price must be greater than or equal to Selling Price.";
            }

            $classification = ProductClassification::tryFrom(mb_strtolower($classificationValue));
            if ($classification === null) {
                $errors[] = "Row {$row}: Classification must be stitched or unstitched.";

                continue;
            }

            $matchingCategories = $categoryMatches->get($this->normalize($categoryName), collect());
            if ($matchingCategories->count() !== 1) {
                $errors[] = "Row {$row}: Category Name '{$categoryName}' must match exactly one existing category.";

                continue;
            }
            $categoryId = (int) $matchingCategories->first()->id;

            $collectionIds = [];
            if ($collectionNames !== '') {
                foreach (explode('|', $collectionNames) as $collectionName) {
                    $collectionName = trim($collectionName);
                    $matches = $collectionMatches->get($this->normalize($collectionName), collect());
                    if ($collectionName === '' || $matches->count() !== 1) {
                        $errors[] = "Row {$row}: Collection Names '{$collectionName}' must each match one existing collection.";

                        continue;
                    }

                    $collectionIds[] = (int) $matches->first()->id;
                }
                $collectionIds = array_values(array_unique($collectionIds));
            }

            $productCode = mb_strtoupper($productCode);
            $variantIdentifiers = $identifiersByVariant[$this->variantIdentifierKey($productCode, $size, $colour)] ?? null;
            $sku = $variantIdentifiers['sku'] ?? $sku ?? $this->generateUniqueSku($size, $colour, $seenSkus);
            $sku = mb_strtoupper($sku);
            $barcode = $variantIdentifiers['barcode'] ?? $this->generateUniqueBarcode($seenBarcodes);
            $barcode = mb_strtoupper($barcode);
            $combination = $this->normalize($size).'|'.$this->normalize($colour);
            if (isset($seenSkus[$this->normalize($sku)])) {
                $errors[] = "Row {$row}: SKU '{$sku}' is duplicated with row {$seenSkus[$this->normalize($sku)]} in this workbook.";
            } else {
                $seenSkus[$this->normalize($sku)] = $row;
            }
            $seenBarcodes[$this->normalize($barcode)] = $row;

            $profile = [
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
                'category_id' => $categoryId,
                'classification' => $classification->value,
                'original_price' => $originalPrice,
                'price' => $price,
                'collection_ids' => $collectionIds,
            ];
            if ($profile['slug'] === '') {
                $errors[] = "Row {$row}: Product Name must include letters or numbers so a storefront URL can be created.";
            }

            if (! isset($groups[$productCode])) {
                $groups[$productCode] = [
                    'product_code' => $productCode,
                    'row' => $row,
                    'profile' => $profile,
                    'combinations' => [],
                    'attributes' => [
                        ...$profile,
                        'currency' => 'INR',
                        'status' => ProductStatus::Draft->value,
                        'variants' => [],
                    ],
                ];
            } elseif ($groups[$productCode]['profile'] !== $profile) {
                $errors[] = "Row {$row}: Product-level fields must match the other rows for Product Code '{$productCode}'.";
            }

            if (isset($groups[$productCode]['combinations'][$combination])) {
                $errors[] = "Row {$row}: Size '{$size}' and Colour '{$colour}' are duplicated for Product Code '{$productCode}'.";
            } else {
                $groups[$productCode]['combinations'][$combination] = true;
            }

            $groups[$productCode]['attributes']['variants'][] = [
                'sku' => $sku,
                'barcode' => $barcode,
                'size' => $size,
                'colour' => $colour,
                'quantities' => [
                    (int) $stores->get(Store::STORE_ONE_CODE)->id => $storeOneQuantity,
                    (int) $stores->get(Store::STORE_TWO_CODE)->id => $storeTwoQuantity,
                ],
            ];
        }

        if (count($groups) > 250) {
            $errors[] = 'A workbook can contain no more than 250 products per upload.';
        }

        foreach ($groups as $productCode => $group) {
            if (count($group['attributes']['variants']) > 100) {
                $errors[] = "Product Code '{$productCode}' exceeds the limit of 100 variants per product.";
            }
        }

        return array_values(array_map(
            fn (array $group): array => [
                'product_code' => $group['product_code'],
                'row' => $group['row'],
                'attributes' => $group['attributes'],
            ],
            $groups,
        ));
    }

    /** @param array<string, int> $seenSkus */
    private function generateUniqueSku(string $size, string $colour, array $seenSkus): string
    {
        $sizeToken = preg_replace('/[^A-Z0-9]+/', '', mb_strtoupper($size)) ?? '';
        $colourToken = preg_replace('/[^A-Z0-9]+/', '', mb_strtoupper($colour)) ?? '';
        $sizeToken = $sizeToken !== '' ? mb_substr($sizeToken, 0, 12) : 'SIZE';
        $colourToken = $colourToken !== '' ? mb_substr($colourToken, 0, 12) : 'COLOUR';

        do {
            $sku = 'GUR-'.$sizeToken.'-'.$colourToken.'-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (isset($seenSkus[$this->normalize($sku)])
            || ProductVariant::query()->whereRaw('LOWER(sku) = ?', [mb_strtolower($sku)])->exists());

        return $sku;
    }

    private function variantIdentifierKey(string $productCode, string $size, string $colour): string
    {
        return implode('|', array_map(
            fn (string $value): string => $this->normalize($value),
            [$productCode, $size, $colour],
        ));
    }

    /** @param array<string, int> $seenBarcodes */
    private function generateUniqueBarcode(array $seenBarcodes): string
    {
        do {
            $barcode = 'GUR'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        } while (isset($seenBarcodes[$this->normalize($barcode)])
            || ProductVariant::query()->whereRaw('LOWER(barcode) = ?', [mb_strtolower($barcode)])->exists());

        return $barcode;
    }

    /**
     * @param  list<array{product_code: string, row: int, attributes: array<string, mixed>}>  $products
     * @param  list<string>  $errors
     */
    private function validateExistingCatalogueConflicts(array $products, array &$errors): void
    {
        if ($products === []) {
            return;
        }

        $slugRows = [];
        $skus = [];
        $barcodes = [];
        $skuRows = [];
        $barcodeRows = [];
        foreach ($products as $product) {
            $slug = $product['attributes']['slug'];
            $normalizedSlug = $this->normalize($slug);
            if (isset($slugRows[$normalizedSlug])) {
                $errors[] = "Row {$product['row']}: Product Name creates the same URL slug as row {$slugRows[$normalizedSlug]}.";
            } else {
                $slugRows[$normalizedSlug] = $product['row'];
            }

            foreach ($product['attributes']['variants'] as $variant) {
                $normalizedSku = $this->normalize($variant['sku']);
                $normalizedBarcode = $this->normalize($variant['barcode']);
                $skus[$normalizedSku] = $variant['sku'];
                $barcodes[$normalizedBarcode] = $variant['barcode'];
                $skuRows[$normalizedSku] = $product['row'];
                $barcodeRows[$normalizedBarcode] = $product['row'];
            }
        }

        $existingSlugs = Product::withTrashed()->whereIn('slug', array_keys($slugRows))->pluck('slug');
        foreach ($existingSlugs as $slug) {
            $errors[] = "Row {$slugRows[$this->normalize($slug)]}: Product Name creates a URL slug that already exists.";
        }

        $existingVariants = ProductVariant::query()
            ->select(['sku', 'barcode'])
            ->where(fn (Builder $query): Builder => $query
                ->whereIn(DB::raw('LOWER(sku)'), array_keys($skus))
                ->orWhereIn(DB::raw('LOWER(barcode)'), array_keys($barcodes)))
            ->get();
        foreach ($existingVariants as $variant) {
            $normalizedSku = $this->normalize($variant->sku);
            $normalizedBarcode = $this->normalize($variant->barcode);
            if (isset($skus[$normalizedSku])) {
                $errors[] = "Row {$skuRows[$normalizedSku]}: SKU '{$skus[$normalizedSku]}' already exists in the catalogue.";
            }
            if (isset($barcodes[$normalizedBarcode])) {
                $errors[] = "Row {$barcodeRows[$normalizedBarcode]}: Barcode '{$barcodes[$normalizedBarcode]}' already exists in the catalogue.";
            }
        }
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function isBlankRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== null && (! is_string($cell) || trim($cell) !== '')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $errors
     */
    private function requiredText(mixed $value, string $field, int $row, int $maxLength, array &$errors): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            $errors[] = "Row {$row}: {$field} is required as text.";

            return null;
        }

        $value = trim($value);
        if (mb_strlen($value) > $maxLength) {
            $errors[] = "Row {$row}: {$field} must be no longer than {$maxLength} characters.";

            return null;
        }

        return $value;
    }

    /**
     * @param  list<string>  $errors
     */
    private function optionalText(mixed $value, string $field, int $row, int $maxLength, array &$errors): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)) {
            $errors[] = "Row {$row}: {$field} must be text.";

            return null;
        }

        $value = trim($value);
        if (mb_strlen($value) > $maxLength) {
            $errors[] = "Row {$row}: {$field} must be no longer than {$maxLength} characters.";

            return null;
        }

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<string>  $errors
     */
    private function identifier(mixed $value, string $field, int $row, int $maxLength, array &$errors): ?string
    {
        $value = $this->requiredText($value, $field, $row, $maxLength, $errors);
        if ($value === null) {
            return null;
        }

        $value = mb_strtoupper($value);
        if (! preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $value)) {
            $errors[] = "Row {$row}: {$field} may contain only letters, numbers, dots, underscores, and hyphens.";

            return null;
        }

        return $value;
    }

    /**
     * @param  list<string>  $errors
     */
    private function price(mixed $value, string $field, int $row, array &$errors): ?string
    {
        if ((! is_int($value) && ! is_float($value) && ! is_string($value))
            || ! is_numeric($value)
            || ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', trim((string) $value))) {
            $errors[] = "Row {$row}: {$field} must be a non-negative amount with no more than two decimal places.";

            return null;
        }

        if ((float) $value > 9999999999.99) {
            $errors[] = "Row {$row}: {$field} exceeds the maximum supported price.";

            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @param  list<string>  $errors
     */
    private function quantity(mixed $value, string $field, int $row, array &$errors): ?int
    {
        if ((! is_int($value) && ! is_float($value) && ! is_string($value))
            || ! preg_match('/^\d+$/', trim((string) $value))) {
            $errors[] = "Row {$row}: {$field} must be a whole number from 0 to 1,000,000.";

            return null;
        }

        $quantity = (int) $value;
        if ($quantity > 1000000) {
            $errors[] = "Row {$row}: {$field} must be a whole number from 0 to 1,000,000.";

            return null;
        }

        return $quantity;
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    /**
     * @param  list<string>  $errors
     *
     * @throws ValidationException
     */
    private function throwImportErrors(array $errors): never
    {
        $displayedErrors = array_slice($errors, 0, self::MAX_DISPLAYED_ERRORS);
        if (count($errors) > self::MAX_DISPLAYED_ERRORS) {
            $displayedErrors[] = 'There are '.(count($errors) - self::MAX_DISPLAYED_ERRORS).' additional row issues not shown.';
        }

        throw ValidationException::withMessages(['file' => $displayedErrors]);
    }
}

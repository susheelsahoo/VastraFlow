<?php

namespace App\Actions\Catalogue;

use App\Models\Category;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportTemplate
{
    /** @var list<string> */
    public const HEADERS = [
        'Product Code',
        'Product Name',
        'Description',
        'Category Name',
        'Collection Names',
        'Classification',
        'Original Price (INR)',
        'Selling Price (INR)',
        'Size',
        'Colour',
        'SKU',
        'Barcode',
        'Store 1 Quantity',
        'Store 2 Quantity',
    ];

    public function download(): StreamedResponse
    {
        $sampleRows = $this->sampleRows();
        $spreadsheet = new Spreadsheet;
        $products = $spreadsheet->getActiveSheet();
        $products->setTitle('Products');
        $products->fromArray(self::HEADERS, null, 'A1');
        $this->writeRows($products, $sampleRows, 2);
        $this->styleProductSheet($products);

        $instructions = $spreadsheet->createSheet();
        $instructions->setTitle('Instructions');
        $instructions->fromArray([
            ['Gurniwaz Boutique product import'],
            [$sampleRows !== []
                ? 'The Products sheet contains a working two-variant sample. Upload it as-is to try the import, or replace/delete the sample rows before adding real products.'
                : 'The Products sheet is blank because no category exists yet. Create a category in Admin, then add product rows using its exact name.'],
            ['One row represents one size/colour variant. Repeat product-level values on every row for the same Product Code.'],
            ['Product Code groups variants in this workbook. Keep it identical for all variants of a product and unique between products.'],
            ['Category Name and Collection Names must match existing Admin catalogue names. Separate multiple collection names with |.'],
            ['Classification must be stitched or unstitched. Prices are in INR, and Original Price must be at least the Selling Price.'],
            ['Enter SKU and Barcode as text so Excel does not remove leading zeros. Each variant needs a unique SKU and Barcode.'],
            ['Store quantities are opening on-hand stock for Store 1 and Store 2. They must be whole numbers from 0 to 1,000,000.'],
            ['Imported products start as Pending Review with zero stock. Approve each product after review to move it to Draft and add the listed store quantities; publish it manually later in Admin.'],
            ['Product images are not imported from this workbook. Add images from the product editor after import.'],
            ['Upload only this .xlsx file. The Example sheet is reference only and is never imported.'],
            ['Maximum upload: 500 variant rows. The entire file is validated first; if any row is invalid, nothing is imported.'],
        ], null, 'A1');
        $instructions->getColumnDimension('A')->setWidth(120);
        $instructions->getStyle('A1:A12')->getAlignment()->setWrapText(true);
        $instructions->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $instructions->getRowDimension(1)->setRowHeight(28);
        for ($row = 2; $row <= 12; $row++) {
            $instructions->getRowDimension($row)->setRowHeight(32);
        }

        $example = $spreadsheet->createSheet();
        $example->setTitle('Example');
        $example->fromArray(self::HEADERS, null, 'A1');
        $this->writeRows($example, $sampleRows, 2);
        $this->styleProductSheet($example);
        if ($sampleRows !== []) {
            $lastSampleRow = count($sampleRows) + 1;
            $example->getStyle('A2:N'.$lastSampleRow)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF8E7');
            $example->getStyle('K2:L'.$lastSampleRow)->getNumberFormat()->setFormatCode('@');
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'gurniwaz-boutique-product-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /** @return list<list<string|int|float>> */
    private function sampleRows(): array
    {
        $categoryNames = Category::query()
            ->orderBy('name')
            ->pluck('name')
            ->filter(fn (mixed $name): bool => is_string($name) && trim($name) !== '')
            ->groupBy(fn (string $name): string => mb_strtolower(trim($name)));
        $categoryName = $categoryNames
            ->first(fn ($matches): bool => $matches->count() === 1)
            ?->first();

        if (! is_string($categoryName)) {
            return [];
        }

        $token = Str::upper(Str::random(8));
        $barcode = (string) random_int(1000000000000, 9999999999998);
        $base = [
            'SAMPLE-'.$token,
            'Sample Import Product '.$token,
            'Sample row from the downloadable template. Replace or remove before entering live products.',
            $categoryName,
            '',
            'stitched',
            1999.00,
            1499.00,
        ];

        return [
            [...$base, 'M', 'Maroon', 'GNB-'.$token.'-M-MR', $barcode, 0, 0],
            [...$base, 'L', 'Maroon', 'GNB-'.$token.'-L-MR', (string) ((int) $barcode + 1), 0, 0],
        ];
    }

    /**
     * @param  list<list<string|int|float>>  $rows
     */
    private function writeRows(Worksheet $worksheet, array $rows, int $startRow): void
    {
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + $startRow);
                $type = is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
                $worksheet->setCellValueExplicit($cell, $value, $type);
            }
        }
    }

    private function styleProductSheet(Worksheet $worksheet): void
    {
        $worksheet->freezePane('A2');
        $worksheet->setAutoFilter('A1:N501');
        $worksheet->getRowDimension(1)->setRowHeight(32);
        $worksheet->getStyle('A1:N1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $worksheet->getStyle('A1:N1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF7C2D4D');
        $worksheet->getStyle('A1:N1')->getAlignment()->setWrapText(true)->setVertical('center');
        $worksheet->getStyle('G2:H501')->getNumberFormat()->setFormatCode('0.00');
        $worksheet->getStyle('K2:L501')->getNumberFormat()->setFormatCode('@');
        $worksheet->getStyle('M2:N501')->getNumberFormat()->setFormatCode('0');

        foreach ([
            'A' => 18,
            'B' => 28,
            'C' => 44,
            'D' => 25,
            'E' => 32,
            'F' => 18,
            'G' => 20,
            'H' => 20,
            'I' => 14,
            'J' => 16,
            'K' => 22,
            'L' => 22,
            'M' => 20,
            'N' => 20,
        ] as $column => $width) {
            $worksheet->getColumnDimension($column)->setWidth($width);
        }
    }
}

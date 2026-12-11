<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('website_settings')
            ->where('singleton_key', 'website')
            ->whereIn('business_name', ['CMR Clothing', 'Vastra'.'Flow'])
            ->update(['business_name' => 'Gurniwaz Boutique']);

        DB::table('website_settings')
            ->where('singleton_key', 'website')
            ->whereIn('meta_title', ['CMR Clothing', 'Vastra'.'Flow'])
            ->update(['meta_title' => 'Gurniwaz Boutique']);

        $this->renameVariantIdentifiers('VF-', 'VF-GUR-', 'VF', 'GUR');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('website_settings')
            ->where('singleton_key', 'website')
            ->where('business_name', 'Gurniwaz Boutique')
            ->update(['business_name' => 'CMR Clothing']);

        DB::table('website_settings')
            ->where('singleton_key', 'website')
            ->where('meta_title', 'Gurniwaz Boutique')
            ->update(['meta_title' => 'CMR Clothing']);

        $this->renameVariantIdentifiers('VF-GUR-', 'VF-', 'GUR', 'VF');
    }

    private function renameVariantIdentifiers(
        string $skuPrefix,
        string $replacementSkuPrefix,
        string $barcodePrefix,
        string $replacementBarcodePrefix,
    ): void {
        DB::table('product_variants')
            ->select(['id', 'sku', 'barcode'])
            ->orderBy('id')
            ->chunkById(500, function ($variants) use ($skuPrefix, $replacementSkuPrefix, $barcodePrefix, $replacementBarcodePrefix): void {
                foreach ($variants as $variant) {
                    $updates = [];

                    if (str_starts_with($variant->sku, $skuPrefix)) {
                        $updates['sku'] = $replacementSkuPrefix.substr($variant->sku, strlen($skuPrefix));
                    }

                    if (preg_match('/^'.preg_quote($barcodePrefix, '/').'\d{12}$/', $variant->barcode) === 1) {
                        $updates['barcode'] = $replacementBarcodePrefix.substr($variant->barcode, strlen($barcodePrefix));
                    }

                    if ($updates !== []) {
                        DB::table('product_variants')->where('id', $variant->id)->update($updates);
                    }
                }
            });
    }
};

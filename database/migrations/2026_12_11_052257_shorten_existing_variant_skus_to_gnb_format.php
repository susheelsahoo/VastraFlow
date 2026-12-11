<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<string, string> */
    private array $seededSkuMappings = [
        'VF-GUR-ASM-M-MRN' => 'GNB-AS-M-MR',
        'VF-GUR-ASM-L-MRN' => 'GNB-AS-L-MR',
        'VF-GUR-ZAR-UST-IVR' => 'GNB-ZR-US-IV',
        'VF-GUR-MEH-S-ROS' => 'GNB-MH-S-RS',
        'VF-GUR-MEH-M-ROS' => 'GNB-MH-M-RS',
        'VF-GUR-RUM-UST-CHR' => 'GNB-RM-US-CH',
        'VF-GUR-NAZ-M-WIN' => 'GNB-NZ-M-WN',
        'VF-GUR-NAZ-L-WIN' => 'GNB-NZ-L-WN',
        'VF-GUR-AAF-FS-TEA' => 'GNB-AF-FS-TL',
        'VF-GUR-ROO-UST-IND' => 'GNB-RH-US-IN',
        'VF-GUR-NOO-M-EMR' => 'GNB-NR-M-EM',
        'VF-GUR-NOO-L-EMR' => 'GNB-NR-L-EM',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->renameSkus($this->seededSkuMappings, 'VF-GUR-', 'GNB-');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->renameSkus(array_flip($this->seededSkuMappings), 'GNB-', 'VF-GUR-');
    }

    /** @param array<string, string> $knownMappings */
    private function renameSkus(array $knownMappings, string $prefix, string $replacementPrefix): void
    {
        DB::table('product_variants')
            ->select(['id', 'sku'])
            ->orderBy('id')
            ->chunkById(500, function ($variants) use ($knownMappings, $prefix, $replacementPrefix): void {
                foreach ($variants as $variant) {
                    $newSku = $knownMappings[$variant->sku] ?? null;

                    if ($newSku === null && str_starts_with($variant->sku, $prefix)) {
                        $newSku = $replacementPrefix.substr($variant->sku, strlen($prefix));
                    }

                    if ($newSku !== null && $newSku !== $variant->sku) {
                        DB::table('product_variants')
                            ->where('id', $variant->id)
                            ->update(['sku' => $newSku]);
                    }
                }
            });
    }
};

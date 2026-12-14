<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $this->normalizeSlugs('categories', 'name');
        $this->normalizeSlugs('products', 'slug');
    }

    public function down(): void
    {
        // Slug normalization is intentionally irreversible; original slugs are not retained.
    }

    private function normalizeSlugs(string $table, string $sourceColumn): void
    {
        $rows = DB::table($table)->orderBy('id')->get(['id', $sourceColumn]);
        $temporaryPrefix = 'slug-migration-'.Str::uuid().'-';
        $maxLength = $table === 'categories' ? 170 : 220;

        foreach ($rows as $row) {
            DB::table($table)->where('id', $row->id)->update([
                'slug' => $temporaryPrefix.$row->id,
            ]);
        }

        $used = [];

        foreach ($rows as $row) {
            $base = mb_substr(Str::slug((string) $row->{$sourceColumn}), 0, $maxLength);
            $slug = $base !== '' ? $base : $table.'-'.$row->id;

            $suffix = 0;

            while (isset($used[$slug])) {
                $uniqueSuffix = '-'.$row->id.($suffix > 0 ? '-'.$suffix : '');
                $slug = mb_substr($base, 0, $maxLength - mb_strlen($uniqueSuffix)).$uniqueSuffix;
                $suffix++;
            }

            $used[$slug] = true;
            DB::table($table)->where('id', $row->id)->update(['slug' => $slug]);
        }
    }
};

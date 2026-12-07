<?php

namespace App\Models;

use Database\Factories\WebsiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'business_name',
    'legal_name',
    'contact_email',
    'contact_phone',
    'website_url',
    'address_line_1',
    'address_line_2',
    'city',
    'state',
    'postal_code',
    'country',
    'currency',
    'timezone',
    'date_format',
    'default_low_stock_threshold',
    'meta_title',
    'meta_description',
])]
class WebsiteSetting extends Model
{
    /** @use HasFactory<WebsiteSettingFactory> */
    use HasFactory;

    public const SINGLETON_KEY = 'website';

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['singleton_key' => self::SINGLETON_KEY],
            self::defaults(),
        );
    }

    /** @return array<string, int|string> */
    public static function defaults(): array
    {
        return [
            'business_name' => 'CMR Clothing',
            'country' => 'India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'default_low_stock_threshold' => 5,
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['default_low_stock_threshold' => 'integer'];
    }
}

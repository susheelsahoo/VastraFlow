<?php

namespace Database\Seeders;

use App\Models\ProductCollection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductCollectionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Punjabi Suits',
            'Party Wear Collection',
            'Cotton Suits',
            'Phulkari Collection',
            'Georgette Collection',
            'Wedding Collection',
            'Dupatta Collection',
            'Dress Materials',
            'Jewellery & Accessories',
            'Womens Collection',
            'New Arrivals',
            'Best Sellers',
            'Trending Collection',
            'Special Offers',
            'Clearance Sale',
            'Under ₹999',
            'Under ₹1499',
        ];

        foreach ($names as $index => $name) {
            ProductCollection::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => null,
                    'is_new_arrival' => $name === 'New Arrivals',
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        ProductCollection::query()
            ->whereIn('slug', ['winter-edit', 'festive-trousseau', 'everyday-elegance'])
            ->update(['is_active' => false]);
    }
}

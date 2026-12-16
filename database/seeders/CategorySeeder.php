<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Patiala Suits',
            'Punjabi Salwar Suits',
            'Straight Suits',
            'Palazzo Suits',
            'Anarkali Suits',
            'Ready to Wear Suits',
            'Unstitched Suits',
            'Heavy Party Wear Suits',
            'Designer Suits',
            'Embroidered Suits',
            'Sequence Work Suits',
            'Festive Wear',
            'Printed Cotton Suits',
            'Plain Cotton Suits',
            'Cambric Cotton Suits',
            'Summer Collection',
            'Phulkari Suits',
            'Phulkari Dupattas',
            'Phulkari Stoles',
            'Punjabi Traditional Wear',
            'Georgette Suits',
            'Printed Georgette Suits',
            'Embroidered Georgette Suits',
            'Bridal Suits',
            'Heavy Garara Suits',
            'Sharara Suits',
            'Engagement Wear',
            'Wedding Guest Wear',
            'Cotton Dupattas',
            'Chiffon Dupattas',
            'Georgette Dupattas',
            'Embroidered Dupattas',
            'Cotton Dress Materials',
            'Printed Dress Materials',
            'Embroidered Dress Materials',
            'Unstitched Dress Materials',
            'Necklaces',
            'Earrings',
            'Bangles',
            'Punjabi Paranda',
            'Hair Accessories',
            'Kurtis',
            'Tops',
            'Co-Ord Sets',
            'Gowns',
            'Bottom Wear',
        ];

        foreach ($names as $index => $name) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }

        Category::query()
            ->whereIn('slug', ['stitched-suits-anarkalis', 'dresses-co-ords', 'festive-ensembles'])
            ->update(['is_active' => false]);
    }
}

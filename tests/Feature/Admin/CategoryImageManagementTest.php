<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryImageManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_inventory_manager_can_upload_replace_and_remove_a_category_image(): void
    {
        Storage::fake('public');
        $manager = User::factory()->inventoryManager()->create();
        $category = Category::factory()->create();

        $this->actingAs($manager)
            ->put(route('admin.categories.update', $category), $this->categoryFields($category) + [
                'image' => UploadedFile::fake()->image('first-category.jpg'),
            ])
            ->assertRedirectToRoute('admin.categories.edit', $category);

        $category->refresh();
        $firstImagePath = $category->image_path;
        $this->assertNotNull($firstImagePath);
        Storage::disk('public')->assertExists($firstImagePath);

        $this->actingAs($manager)
            ->put(route('admin.categories.update', $category), $this->categoryFields($category) + [
                'image' => UploadedFile::fake()->image('replacement-category.jpg'),
            ])
            ->assertRedirectToRoute('admin.categories.edit', $category);

        $category->refresh();
        $replacementImagePath = $category->image_path;
        $this->assertNotNull($replacementImagePath);
        $this->assertNotSame($firstImagePath, $replacementImagePath);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists($replacementImagePath);

        $this->actingAs($manager)
            ->put(route('admin.categories.update', $category), $this->categoryFields($category) + [
                'remove_image' => '1',
            ])
            ->assertRedirectToRoute('admin.categories.edit', $category);

        $this->assertNull($category->refresh()->image_path);
        Storage::disk('public')->assertMissing($replacementImagePath);
    }

    /** @return array<string, mixed> */
    private function categoryFields(Category $category): array
    {
        return [
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'sort_order' => $category->sort_order,
            'is_active' => '1',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Http\Requests\Admin\Concerns\ValidatesProductVariants;
use App\Http\Requests\Admin\Concerns\ValidatesProductVideo;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
{
    use ValidatesProductVariants, ValidatesProductVideo;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('product')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')],
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', Rule::unique(Product::class)->ignore($this->route('product'))],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'original_price' => ['required', 'decimal:0,2', 'gte:price', 'max:9999999999.99'],
            'currency' => ['required', Rule::in(['INR'])],
            'classification' => ['required', Rule::enum(ProductClassification::class)],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'collection_ids' => ['nullable', 'array'],
            'collection_ids.*' => ['integer', 'distinct', Rule::exists(ProductCollection::class, 'id')],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'image_alt_texts' => ['nullable', 'array', 'max:8'],
            'image_alt_texts.*' => ['nullable', 'string', 'max:200'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer', 'distinct'],
            'image_sort_order' => ['nullable', 'array'],
            'image_sort_order.*' => ['integer', 'min:0', 'max:4294967295'],
            ...$this->videoRules(true),
            ...$this->variantRules(true),
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['images', 'remove_image_ids'])) {
                return;
            }

            /** @var Product $product */
            $product = $this->route('product');
            $removeIds = array_map('intval', $this->input('remove_image_ids', []));
            $ownedRemoveCount = ProductImage::query()
                ->whereBelongsTo($product)
                ->whereKey($removeIds)
                ->count();

            if ($ownedRemoveCount !== count($removeIds)) {
                $validator->errors()->add('remove_image_ids', 'One or more selected images do not belong to this product.');

                return;
            }

            $newImageCount = count($this->file('images', []));
            if ($product->images()->count() - $ownedRemoveCount + $newImageCount > 8) {
                $validator->errors()->add('images', 'A product may have at most 8 images.');
            }
        }, fn (Validator $validator) => $this->validateUploadedVideo($validator), fn (Validator $validator) => $this->validateVariants($validator, $this->route('product'))];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareVariantsForValidation();
        $this->merge([
            'slug' => Str::slug($this->string('slug')->toString() ?: $this->string('name')->toString()),
            'currency' => 'INR',
        ]);
        $this->prepareVariantIdentifiers();
    }
}

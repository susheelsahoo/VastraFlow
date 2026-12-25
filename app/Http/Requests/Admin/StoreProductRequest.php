<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductClassification;
use App\Enums\ProductStatus;
use App\Http\Requests\Admin\Concerns\ValidatesProductVariants;
use App\Http\Requests\Admin\Concerns\ValidatesProductVideo;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    use ValidatesProductVariants, ValidatesProductVideo;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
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
            'slug' => ['required', 'string', 'max:220', Rule::unique(Product::class)],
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
            ...$this->videoRules(false),
            ...$this->variantRules(false),
        ];
    }

    /** @return array<callable(Validator): void> */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateUploadedVideo($validator),
            fn (Validator $validator) => $this->validateVariants($validator),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareVariantsForValidation();
        $this->merge([
            'slug' => Str::slug($this->string('slug')->toString() ?: $this->string('name')->toString()),
            'currency' => 'INR',
            'status' => ProductStatus::Draft->value,
        ]);
        $this->prepareVariantIdentifiers();
    }
}

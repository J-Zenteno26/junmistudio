<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** @property int $id */
#[Fillable(['category_id', 'subcategory_id', 'name', 'slug', 'description', 'status'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    public const Draft = 'draft';

    public const Active = 'active';

    public const Inactive = 'inactive';

    protected $attributes = ['status' => self::Draft];

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Subcategory, $this> */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    /** @return HasMany<ProductPresentation, $this> */
    public function presentations(): HasMany
    {
        return $this->hasMany(ProductPresentation::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasOne<ProductImage, $this> */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function isReadyForPublication(): bool
    {
        $this->loadMissing(['category', 'subcategory', 'presentations', 'primaryImage']);

        return filled($this->name)
            && filled($this->description)
            && $this->category?->is_active
            && ($this->subcategory === null || ($this->subcategory->category_id === $this->category_id && $this->subcategory->is_active))
            && $this->primaryImage !== null
            && $this->presentations->contains(fn (ProductPresentation $presentation): bool => $presentation->is_active && $presentation->price !== null && (float) $presentation->price > 0);
    }

    /** @param Builder<Product> $query */
    #[Scope]
    protected function availableInCatalog(Builder $query): void
    {
        $query->where('status', self::Active)
            ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('is_active', true))
            ->where(fn (Builder $productQuery) => $productQuery->whereNull('subcategory_id')
                ->orWhereHas('subcategory', fn (Builder $subcategoryQuery) => $subcategoryQuery->where('is_active', true)->whereColumn('subcategories.category_id', 'products.category_id')))
            ->whereHas('primaryImage')
            ->whereHas('presentations', fn (Builder $presentationQuery) => $presentationQuery->where('is_active', true)->where('price', '>', 0));
    }
}

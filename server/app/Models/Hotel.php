<?php

namespace App\Models;

use App\Support\CatalogSlug;
use Database\Factories\HotelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'slug', 'destination', 'country_id', 'address', 'stars', 'description', 'offer_description', 'offer_pdf', 'images', 'status', 'is_featured'])]
class Hotel extends Model
{
    /** @use HasFactory<HotelFactory> */
    use HasCatalogLabels, HasCatalogPdf, HasFactory, SoftDeletes;

    public const PDF_COLUMN = 'offer_pdf';

    public const PDF_DISK = 'hotel-offers';

    protected static function booted(): void
    {
        static::creating(function (Hotel $hotel): void {
            if (blank($hotel->slug)) {
                $hotel->slug = CatalogSlug::generate($hotel, $hotel->name);
            }
        });
        static::saving(function (Hotel $hotel): void {
            if ($hotel->status !== 'published') {
                $hotel->is_featured = false;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'stars' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function canBeFeatured(): bool
    {
        return $this->status === 'published' && ! $this->trashed();
    }

    public function amenities(): BelongsToMany
    {
        return $this->labels()->where('labels.kind', 'amenity');
    }

    public function rates(): HasManyThrough
    {
        return $this->hasManyThrough(HotelRate::class, HotelPackage::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(HotelPackage::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'store_id',
        'shopify_product_id',
        'title',
        'body_html',
        'vendor',
        'product_type',
        'handle',
        'status',
        'tags',
        'variants',
        'images',
        'published_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'variants' => 'array',
        'images' => 'array',
        'published_at' => 'datetime',
    ];

    /**
     * Get the store that owns the product
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}

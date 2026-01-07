<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Collection extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'shopify_collection_id',
        'title',
        'handle',
        'body_html',
        'products_count',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'products_count' => 'integer',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends Model
{
    protected $fillable = ['quote_id', 'product_id', 'quantity', 'unit_price', 'discount', 'subtotal'];

    protected $casts = [
        'quantity'   => 'integer',
        'unit_price' => 'integer',
        'discount'   => 'integer',
        'subtotal'   => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryItem extends Model
{
    protected $fillable = [
        'inventory_session_id',
        'product_id',
        'expected_quantity',
        'counted_quantity',
        'variance',
        'unit_cost',
        'variance_value',
        'reason',
    ];

    protected $casts = [
        'expected_quantity' => 'integer',
        'counted_quantity'  => 'integer',
        'variance'          => 'integer',
        'unit_cost'         => 'integer',
        'variance_value'    => 'integer',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(InventorySession::class, 'inventory_session_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

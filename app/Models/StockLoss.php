<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLoss extends Model
{
    use BelongsToCompany;

    public const TYPES = [
        'damaged' => 'Produit endommagé / casse',
        'expired' => 'Produit périmé',
        'lost'    => 'Perte',
        'theft'   => 'Vol / disparition',
        'other'   => 'Autre perte',
    ];

    protected $fillable = [
        'company_id',
        'product_id',
        'user_id',
        'type',
        'quantity',
        'unit_cost',
        'loss_value',
        'reason',
        'loss_date',
    ];

    protected $casts = [
        'quantity'   => 'integer',
        'unit_cost'  => 'integer',
        'loss_value' => 'integer',
        'loss_date'  => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

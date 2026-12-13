<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'sale_id',
        'user_id',
        'cash_session_id',
        'reference',
        'total_returned',
        'credit_applied_amount',
        'refund_amount',
        'refund_method',
        'restock_items',
        'reason',
    ];

    protected $casts = [
        'total_returned'        => 'integer',
        'credit_applied_amount' => 'integer',
        'refund_amount'         => 'integer',
        'restock_items'         => 'boolean',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }
}

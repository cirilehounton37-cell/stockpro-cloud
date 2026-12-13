<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'user_id',
        'closed_by',
        'reference',
        'status',
        'opening_amount',
        'expected_cash_amount',
        'expected_total_amount',
        'closing_counted_amount',
        'discrepancy_amount',
        'notes',
        'discrepancy_note',
        'opened_at',
        'closed_at',
    ];

    protected $casts = [
        'opening_amount'         => 'integer',
        'expected_cash_amount'   => 'integer',
        'expected_total_amount'  => 'integer',
        'closing_counted_amount' => 'integer',
        'discrepancy_amount'     => 'integer',
        'opened_at'              => 'datetime',
        'closed_at'              => 'datetime',
    ];

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}

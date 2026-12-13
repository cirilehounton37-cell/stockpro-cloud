<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Sale extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'invoice_number',
        'status',
        'cancelled_at',
        'total_amount',
        'global_discount',
        'amount_paid',
        'amount_tendered',
        'change_due',
        'balance_due',
        'due_date',
        'client_id',
        'user_id',
        'cash_session_id',
    ];

    protected $casts = [
        'cancelled_at'    => 'datetime',
        'due_date'        => 'date',
        'total_amount'    => 'integer',
        'global_discount' => 'integer',
        'amount_paid'     => 'integer',
        'amount_tendered' => 'integer',
        'change_due'      => 'integer',
        'balance_due'     => 'integer',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function returns()
    {
        return $this->hasMany(SaleReturn::class);
    }
}
?>
<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Purchase extends Model
{
    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'reference',
        'purchase_date',
        'invoice_number',
        'supplier_id',
        'user_id',
        'status',
        'cancelled_at',
        'total_amount',
        'discount',
        'amount_paid',
        'balance_due',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'cancelled_at'  => 'datetime',
        'due_date'      => 'date',
        'total_amount'  => 'integer',
        'discount'      => 'integer',
        'amount_paid'   => 'integer',
        'balance_due'   => 'integer',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class);
    }
}
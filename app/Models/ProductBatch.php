<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBatch extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'product_id', 'batch_number', 'quantity', 'expiry_date', 'notes'];

    protected $casts = [
        'quantity'    => 'integer',
        'expiry_date' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

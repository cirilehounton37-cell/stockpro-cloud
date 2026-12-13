<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'name', 'code', 'address', 'phone', 'is_default', 'is_active'];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active'  => 'boolean',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStore::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes, BelongsToCompany;

    protected $fillable = [
        'company_id',
        'designation',
        'brand',
        'description',
        'reference',
        'barcode',
        'barcode_type',
        'category_id',
        'subcategory',
        'supplier_id',
        'store_id',
        'photo_path',
        'purchase_price',
        'sale_price',
        'promo_price',
        'stock_quantity',
        'stock_alert',
        'unit',
        'secondary_unit',
        'unit_conversion_rate',
        'warranty_months',
        'purchase_date',
        'expiry_date',
        'secondary_unit_price',
    ];

    protected $casts = [
        'unit_conversion_rate' => 'integer',
        'warranty_months'      => 'integer',
        'promo_price'          => 'integer',
        'purchase_date'        => 'date',
        'expiry_date'          => 'date',
        'secondary_unit_price' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
?>
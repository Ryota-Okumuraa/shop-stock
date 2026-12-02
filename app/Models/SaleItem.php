<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'quantity',
        'unit_price',
    ];

    // 販売詳細は一つの販売に紐づく
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    // 販売詳細は一つの商品に紐づく
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}

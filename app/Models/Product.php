<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'price',
        'stock',
        'alert_threshold',
    ];

    // 商品は一つのカテゴリに属する
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // 一つの商品は複数の在庫履歴を持つ
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // 一つの商品は複数の販売詳細をもつ
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}

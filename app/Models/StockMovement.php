<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\StockMovementType;

#[Fillable(['product_id', 'user_id', 'type', 'quantity', 'note'])]
class StockMovement extends Model
{
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
        ];
    }

    // 在庫履歴は一人のユーザーに紐ずく
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // 在庫履歴は一人の商品に紐ずく
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

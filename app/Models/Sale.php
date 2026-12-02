<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


#[Fillable(['user_id', 'total', 'sold_at'])]
class Sale extends Model
{
    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
        ];
    }

    // 販売は一人のユーザーに紐づく
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // 販売は複数の販売詳細をもつ
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }
}

<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Initial = 'initial';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Disposal = 'disposal';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Initial => '初期在庫',
            self::Purchase => '入荷',
            self::Sale => '売上',
            self::Disposal => '廃棄',
            self::Adjustment => '棚卸しの調整'
        };
    }
}

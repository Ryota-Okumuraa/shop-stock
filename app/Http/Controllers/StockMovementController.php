<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'type' => [
                'required',
                Rule::enum(StockMovementType::class)->only([
                    StockMovementType::Purchase,
                    StockMovementType::Disposal,
                    StockMovementType::Adjustment,
                ]),
            ],
            'quantity' => [
                'required',
                'integer',
                Rule::when(
                    $request->input('type') === StockMovementType::Adjustment->value,
                    ['not_in:0'],
                    ['min:1'],
                ),
            ],
            'note' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'type.required' => '種類を選択してください',
            'type' => '選択できない種類です',
            'quantity.required' => '数量を入力してください',
            'quantity.integer' => '数字を入力してください',
            'quantity.min' => '数量は1以上を入力してください',
            'quantity.not_in' => '調整の数量は0以外を入力してください',
            'note.string' => '文字を入力してください',
            'note.max' => '255文字以下で入力してください',
        ]);

        $type = StockMovementType::from($validated['type']);

        $quantity = match ($type) {
            StockMovementType::Purchase => $validated['quantity'],
            StockMovementType::Disposal => -$validated['quantity'],
            StockMovementType::Adjustment => $validated['quantity'],
        };

        DB::transaction(function () use ($request, $product, $type, $quantity, $validated) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);

            if ($locked->stock + $quantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => '在庫が足りません（現在の在庫：'.$locked->stock.'）',
                ]);
            }

            $locked->stockMovements()->create([
                'user_id' => $request->user()->id,
                'type' => $type,
                'quantity' => $quantity,
                'note' => $validated['note'] ?? null,
            ]);
            $locked->increment('stock', $quantity);
        });

        return redirect()->route('products.show', $product);
    }
}

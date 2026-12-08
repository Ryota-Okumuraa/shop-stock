<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SaleController extends Controller
{
    public function create()
    {
        return Inertia::render('sales/Create', [
            'products' => Product::orderBy('name')->get(['id', 'name', 'price', 'stock']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.product_id' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ], [
            'items.required' => '販売した商品を入力してください',
            'items.bail' => '商品を一つ以上選択してくださ',
            'items.*.product_id.distinct' => '同じ商品は一つの販売にまとめてください',
            'items.*.product_id.exists' => '存在する商品を選択してください',
            'items.*.quantity.required' => '販売した数量を入力してください',
            'items.*.quantity.integer' => '数字を入力してください',
            'items.*.quantity.min' => '1以上の数値を入力してください',
        ]);

        $items = collect($validated['items']);

        DB::transaction(function () use ($request, $items) {
            $products = Product::whereIn('id', $items->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            foreach ($items as $index => $item) {
                $product = $products->get($item['product_id']);

                if (! $product) {
                    $errors["items.{$index}.product_id"] = '選べない商品が含まれています。';
                } elseif ($product->stock < $item['quantity']) {
                    $errors["items.{$index}.quantity"] = "「{$product->name}」の在庫が足りません（現在の在庫：{$product->stock}）";
                }
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $total = 0;
            foreach ($items as $item) {
                $total += $products[$item['product_id']]->price * $item['quantity'];
            }

            $sale = Sale::create([
                'user_id' => $request->user()->id,
                'total' => $total,
                'sold_at' => now(),
            ]);

            foreach ($items as $item) {
                $product = $products[$item['product_id']];

                $sale->saleItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ]);

                $product->stockMovements()->create([
                    'user_id' => $request->user()->id,
                    'type' => StockMovementType::Sale,
                    'quantity' => -$item['quantity'],
                    'note' => "売上 #{$sale->id}",
                ]);

                $product->decrement('stock', $item['quantity']);
            }
        });

        return back();
    }
}

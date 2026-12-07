<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->orderBy('id')->get();

        return Inertia::render('products/Index', [
            'products' => $products,
        ]);
    }

    public function create()
    {
        return Inertia::render('products/Create', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'name')->whereNull('deleted_at'),
            ],
            'price' => [
                'required',
                'integer',
                'min:0',
            ],
            'stock' => [
                'required',
                'integer',
                'min:0',
            ],
            'alert_threshold' => [
                'required',
                'integer',
                'min:0',
            ],
        ], [
            'category_id.required' => 'カテゴリを選択してください',
            'category_id.exists' => '存在するカテゴリIDを選択してください',
            'category_id.integer' => '正しいカテゴリを選択してください',
            'name.required' => '商品名を入力してください',
            'name.string' => '文字を入力してください',
            'name.max' => '商品名は:max文字以下で入力してください',
            'price.required' => '金額を入力してください',
            'price.integer' => '数字を入力してください',
            'price.min' => '金額は:min以上で入力してください',
            'stock.required' => '在庫数を入力してください',
            'stock.integer' => '数字を入力してください',
            'stock.min' => '数量は:min以上で入力してください',
            'alert_threshold.required' => 'アラート数値を入力してください',
            'alert_threshold.integer' => '数字を入力してください',
            'alert_threshold.min' => 'アラート数値は:min以上で設定してください',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $product = Product::create($validated);

            if ($product->stock > 0) {
                $product->stockMovements()->create([
                    'user_id' => $request->user()->id,
                    'type' => StockMovementType::Initial,
                    'quantity' => $product->stock,
                    'note' => '初期在庫',
                ]);
            }
        });

        return redirect()->route('products.index');
    }

    public function show(Product $product)
    {
        $product->load([
            'category',
            'stockMovements' => fn ($query) => $query->latest()->limit(20)->with('user:id,name'),
        ]);

        return Inertia::render('products/Show', [
            'product' => $product,
        ]);
    }

    public function edit(Product $product)
    {
        $product->load('category');

        return Inertia::render('products/Edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                'exists:categories,id',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'name')->whereNull('deleted_at')->ignore($product->id),
            ],
            'price' => [
                'required',
                'integer',
                'min:0',
            ],
            'alert_threshold' => [
                'required',
                'integer',
                'min:0',
            ],
        ], [
            'category_id.required' => 'カテゴリを選択してください',
            'category_id.exists' => '存在するカテゴリIDを選択してください',
            'category_id.integer' => '正しいカテゴリを選択してください',
            'name.required' => '商品名を入力してください',
            'name.string' => '文字を入力してください',
            'name.max' => '商品名は:max文字以下で入力してください',
            'price.required' => '金額を入力してください',
            'price.integer' => '数字を入力してください',
            'price.min' => '金額は:min以上で入力してください',
            'alert_threshold.required' => 'アラート数値を入力してください',
            'alert_threshold.integer' => '数字を入力してください',
            'alert_threshold.min' => 'アラート数値は:min以上で設定してください',
        ]);

        $product->update($validated);

        return redirect()->route('products.index');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index');
    }
}

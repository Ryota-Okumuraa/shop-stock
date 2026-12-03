<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = Category::orderBy('name')->get();

        return Inertia::render('categories/Index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('categories/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:categories,name',
            ],
        ], [
            'name.required' => 'カテゴリ名を入力してください',
            'name.string' => '文字を入力してください',
            'name.max' => 'カテゴリ名は:max文字以内で入力してください',
            'name.unique' => 'すでにその名前は使われています',
        ]);

        Category::create($validated);

        return redirect()->route('categories.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        return Inertia::render('categories/Edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
        ], [
            'name.required' => 'カテゴリ名を入力してください',
            'name.string' => '文字を入力してください',
            'name.max' => 'カテゴリ名は:max文字以内で入力してください',
            'name.unique' => 'すでにその名前は使われています',
        ]);

        $category->update($validated);

        return redirect()->route('categories.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        if ($category->products()->withTrashed()->exists()) {
            return back()->withErrors([
                'category' => '商品が登録されているため削除できません',
            ]);
        }

        $category->delete();

        return redirect()->route('categories.index');
    }
}

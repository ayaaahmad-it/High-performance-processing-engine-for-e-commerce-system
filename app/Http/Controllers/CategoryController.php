<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function addCategory(Request $request)
    {
        $category = new Category();
        $category->category_name = $request->category_name;
        $category->save();

        Cache::forget('all_categories');

        return response()->json([
            'message' => 'category added successfully'
        ]);
    }

    public function showCategories()
    {
        $categories = Cache::remember('all_categories', 300, function () {
            return Category::all();
        });

        return response()->json([
            'message' => 'Categories loaded using cache',
            'categories' => $categories
        ]);
    }

    public function deleteCategory($categoryId)
    {
        Category::findOrFail($categoryId)->delete();

        Cache::forget('all_categories');

        return response()->json([
            'message' => 'deleted successfully'
        ]);
    }
}
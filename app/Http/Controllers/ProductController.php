<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function addProduct(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'name' => 'required|string|max:26',
            'description' => 'required|string|max:255',
            'stock' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::create([
            'category_id' => $request->category_id,
            'price' => $request->price,
            'name' => $request->name,
            'description' => $request->description,
            'stock' => $request->stock
        ]);

        Cache::forget('all_products');
        Cache::forget('popular_products');

        return response()->json([
            'message' => 'Product added successfully!',
            'product' => $product
        ]);
    }

    public function getAllProducts()
{
    

    $products = Product::all();


    return response()->json([
        'success' => true,
        'cache_used' => false,
        'products_count' => $products->count(),
        'products' => $products
    ]);
}

    public function getProductById($productId)
    {
        $product = Cache::remember("product_$productId", 300, function () use ($productId) {
            return Product::with('category')->findOrFail($productId);
        });

        return response()->json([
            'message' => 'Product loaded using cache',
            'product' => $product
        ]);
    }

    public function deleteProduct($productId)
    {
        Product::findOrFail($productId)->delete();

        Cache::forget('all_products');
        Cache::forget("product_$productId");
        Cache::forget('popular_products');

        return response()->json([
            'message' => 'Product deleted successfully!'
        ]);
    }

    public function updateStock(Request $request, $productId)
    {
        $validator = Validator::make($request->all(), [
            'stock' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::findOrFail($productId);

        $product->stock = $request->stock;
        $product->save();

        Cache::forget('all_products');
        Cache::forget("product_$productId");
        Cache::forget('popular_products');

        return response()->json([
            'message' => 'Stock updated successfully!',
            'stock' => $product->stock
        ]);
    }

    public function testCacheProducts()
    {
        $startTime = microtime(true);
    
        $cacheKey = 'all_products';
    
        $cacheHit = Cache::has($cacheKey);
    
        $products = Cache::remember(
            $cacheKey,
            300,
            function () {
                return Product::all();
            }
        );
    
        $responseTime = round(
            (microtime(true) - $startTime) * 1000,
            2
        );
    
        return response()->json([
            'message' => $cacheHit
                ? 'Products loaded from CACHE'
                : 'Products loaded from DATABASE and stored in CACHE',
    
            'cache_used' => $cacheHit,
            'products_count' => $products->count(),
            'response_time_ms' => $responseTime
        ]);
    }
}
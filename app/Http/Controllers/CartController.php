<?php
// app/Http/Controllers/CartController.php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    // الحصول على سلة المستخدم الحالية
    private function getOrCreateCart()
    {
        $user = Auth::user();
        
        if (!$user) {
            return null;
        }
        
        $cart = Cart::where('user_id', $user->id)->first();
        
        if (!$cart) {
            $cart = Cart::create([
                'user_id' => $user->id
            ]);
        }
        
        return $cart;
    }
    
    // إضافة منتج للسلة
    public function addToCart(Request $request, $productId)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }
        
        $product = Product::findOrFail($productId);
        $quantity = $request->input('quantity', 1);
        
        // التحقق من الكمية المتوفرة
        if ($quantity > $product->stock) {
            return response()->json([
                'message' => 'Not enough stock. Only ' . $product->stock . ' available.'
            ], 400);
        }
        
        // الحصول على سلة المستخدم
        $cart = $this->getOrCreateCart();
        
        // البحث إذا المنتج موجود بالسلة
        $cartItem = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->first();
        
        if ($cartItem) {
            // تحديث الكمية
            $newQuantity = $cartItem->quantity + $quantity;
            
            if ($newQuantity > $product->stock) {
                return response()->json([
                    'message' => 'Total quantity would exceed available stock'
                ], 400);
            }
            
            $cartItem->quantity = $newQuantity;
            $cartItem->save();
        } else {
            // إضافة منتج جديد
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $productId,
                'quantity' => $quantity
            ]);
        }
        
        return response()->json([
            'message' => 'Product added to cart successfully',
            'cart' => $this->getCartDetails()
        ]);
    }
    
    // عرض السلة
    public function viewCart()
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }
        
        return response()->json($this->getCartDetails());
    }
    
    // جلب تفاصيل السلة
    private function getCartDetails()
    {
        $user = Auth::user();
        
        if (!$user) {
            return ['items' => [], 'total' => 0, 'total_items' => 0];
        }
        
        $cart = Cart::where('user_id', $user->id)->first();
        
        if (!$cart) {
            return ['items' => [], 'total' => 0, 'total_items' => 0];
        }
        
        $items = CartItem::where('cart_id', $cart->id)
            ->with('product')
            ->get()
            ->map(function ($item) {
                return [
                    'cart_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product->name,
                    'price' => $item->product->price,
                    'quantity' => $item->quantity,
                    'stock' => $item->product->stock,
                    'subtotal' => $item->quantity * $item->product->price
                ];
            });
        
        $total = $items->sum('subtotal');
        $totalItems = $items->sum('quantity');
        
        return [
            'items' => $items,
            'total' => $total,
            'total_items' => $totalItems
        ];
    }
    
    // حذف منتج من السلة
    public function removeFromCart($productId)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }
        
        $cart = Cart::where('user_id', $user->id)->first();
        
        if ($cart) {
            CartItem::where('cart_id', $cart->id)
                ->where('product_id', $productId)
                ->delete();
        }
        
        return response()->json([
            'message' => 'Product removed from cart',
            'cart' => $this->getCartDetails()
        ]);
    }
    
    // تحديث كمية منتج في السلة
    public function updateQuantity(Request $request, $productId)
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }
        
        $quantity = $request->input('quantity', 1);
        $product = Product::findOrFail($productId);
        
        if ($quantity > $product->stock) {
            return response()->json([
                'message' => 'Not enough stock. Only ' . $product->stock . ' available.'
            ], 400);
        }
        
        $cart = Cart::where('user_id', $user->id)->first();
        
        if ($cart) {
            $cartItem = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $productId)
                ->first();
            
            if ($cartItem) {
                if ($quantity <= 0) {
                    $cartItem->delete();
                } else {
                    $cartItem->quantity = $quantity;
                    $cartItem->save();
                }
            }
        }
        
        return response()->json([
            'message' => 'Cart updated successfully',
            'cart' => $this->getCartDetails()
        ]);
    }
    
    // تفريغ السلة بالكامل
    public function clearCart()
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }
        
        $cart = Cart::where('user_id', $user->id)->first();
        
        if ($cart) {
            CartItem::where('cart_id', $cart->id)->delete();
        }
        
        return response()->json([
            'message' => 'Cart cleared successfully',
            'cart' => $this->getCartDetails()
        ]);
    }
}
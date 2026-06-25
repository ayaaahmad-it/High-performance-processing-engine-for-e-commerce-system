<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessHeavyOrderJob;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Jobs\ProcessOrderChunkJob;
use Illuminate\Support\Facades\Cache;

class OrderController extends Controller
{
    public function testResourceManagement(Request $request)
    {
        $count = $request->count ?? 10;

        for ($i = 1; $i <= $count; $i++) {
            ProcessHeavyOrderJob::dispatch($i);
        }

        return response()->json([
            'message' => "{$count} jobs dispatched successfully",
            'note' => 'Only limited workers will process jobs concurrently'
        ]);
    }

    public function testAsyncQueue(Request $request)
    {
        $orderId = $request->order_id ?? 1;

        $start = microtime(true);

        SendOrderConfirmationJob::dispatch($orderId);

        $responseTime = round((microtime(true) - $start) * 1000, 2);

        return response()->json([
            'message' => 'Order received successfully',
            'note' => 'Confirmation is being processed asynchronously in the queue',
            'response_time_ms' => $responseTime
        ]);
    }

    public function testCheckoutUnsafe(Request $request)
    {
        $product = Product::find($request->product_id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $oldStock = $product->stock;

       

        sleep(5);

        $product->stock = $oldStock - $request->quantity;
        $product->save();

        return response()->json([
            'message' => 'Unsafe success',
            'old_stock_read' => $oldStock,
            'remaining_stock' => $product->stock
        ]);
    }

    public function testCheckoutSafe(Request $request)
    {
        try {
            $product = DB::transaction(function () use ($request) {
                $product = Product::where('id', $request->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \Exception('Product not found');
                }

                if ($product->stock < $request->quantity) {
                    throw new \Exception('Not enough stock');
                }

                sleep(5);

                $product->stock = $product->stock - $request->quantity;
                $product->save();

                return $product;
            });

            return response()->json([
                'message' => 'Safe success',
                'remaining_stock' => $product->stock
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function checkoutUnsafe(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }

        $cart = Cart::where('user_id', $user->id)->first();

        if (!$cart) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $cartItems = CartItem::where('cart_id', $cart->id)
            ->with('product')
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $order = Order::create([
            'user_id' => $user->id,
            'date' => now(),
            'order_status' => 'pending',
            'total_price' => 0
        ]);

        $totalPrice = 0;

        foreach ($cartItems as $item) {
            $product = Product::where('id', $item->product_id)->first();

            if (!$product) {
                return response()->json(['message' => 'Product not found'], 404);
            }

            $oldStock = $product->stock;

            if ($oldStock < $item->quantity) {
                return response()->json([
                    'message' => "Product {$product->name} has insufficient stock"
                ], 400);
            }

            sleep(5);

            $product->stock = $oldStock - $item->quantity;
            $product->save();

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'price' => $item->product->price
            ]);

            $totalPrice += $item->product->price * $item->quantity;
        }

        $order->update(['total_price' => $totalPrice]);

        CartItem::where('cart_id', $cart->id)->delete();

        return response()->json([
            'message' => 'Order created without concurrency protection',
            'order' => $order->load('orderItems.product')
        ]);
    }

    public function checkoutSafe(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }

        $cart = Cart::where('user_id', $user->id)->first();

        if (!$cart) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $cartItems = CartItem::where('cart_id', $cart->id)
            ->with('product')
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        try {
            $order = DB::transaction(function () use ($cartItems, $user, $cart) {
                $order = Order::create([
                    'user_id' => $user->id,
                    'date' => now(),
                    'order_status' => 'pending',
                    'total_price' => 0
                ]);

                $totalPrice = 0;

                foreach ($cartItems as $item) {
                    $product = Product::where('id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$product) {
                        throw new \Exception('Product not found');
                    }

                    if ($product->stock < $item->quantity) {
                        throw new \Exception("Product {$product->name} has insufficient stock");
                    }

                    sleep(5);

                    $product->stock = $product->stock - $item->quantity;
                    $product->save();

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'price' => $item->product->price
                    ]);

                    $totalPrice += $item->product->price * $item->quantity;
                }

                $order->update(['total_price' => $totalPrice]);

                CartItem::where('cart_id', $cart->id)->delete();

                return $order;
            });

            SendOrderConfirmationJob::dispatch($order->id);

            return response()->json([
                'message' => 'Order created safely with transaction and lock',
                'note' => 'Confirmation job was dispatched asynchronously',
                'order' => $order->load('orderItems.product')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function myOrders()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }

        $orders = Order::where('user_id', $user->id)
            ->with('orderItems.product')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function show($orderId)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'You must be logged in'], 401);
        }

        $order = Order::with('orderItems.product')
            ->where('id', $orderId)
            ->firstOrFail();

        if ($user->id != $order->user_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($order);
    }

    public function updateStatus(Request $request, $orderId)
    {
        $request->validate([
            'order_status' => 'required|in:pending,accepted,delivered,cancelled'
        ]);

        $order = Order::findOrFail($orderId);
        $order->order_status = $request->order_status;
        $order->save();

        return response()->json([
            'message' => 'Order status updated',
            'order' => $order
        ]);
    }
    public function testParallelProcessing()
{
    $orders = Order::select('id')->get()->chunk(3);

    foreach ($orders as $chunk) {

        ProcessOrderChunkJob::dispatch($chunk->toArray());
    }

    return response()->json([
        'message' => 'Order chunks dispatched in parallel'
    ]);
}
public function checkoutUnsafeDemo(Request $request)
{
    $user = Auth::user();

    if (!$user) {
        return response()->json(['message' => 'You must be logged in'], 401);
    }

    $product = Product::find($request->product_id);

    if (!$product) {
        return response()->json(['message' => 'Product not found'], 404);
    }

    sleep(5);

    $oldStock = $product->stock;

    if ($oldStock < $request->quantity) {
        return response()->json([
            'message' => 'Not enough stock',
            'old_stock_read' => $oldStock
        ], 400);
    }

    sleep(10);

    $order = Order::create([
        'user_id' => $user->id,
        'date' => now(),
        'order_status' => 'pending',
        'total_price' => $product->price * $request->quantity
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => $request->quantity,
        'price' => $product->price
    ]);

    $product->stock = $oldStock - $request->quantity;
    $product->save();

    return response()->json([
        'message' => 'Unsafe checkout success',
        'order_id' => $order->id,
        'old_stock_read' => $oldStock,
        'remaining_stock' => $product->stock
    ]);
}

public function checkoutSafeDemo(Request $request)
{
    $user = Auth::user();

    if (!$user) {
        return response()->json(['message' => 'You must be logged in'], 401);
    }

    try {
        $order = DB::transaction(function () use ($request, $user) {
            $product = Product::where('id', $request->product_id)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw new \Exception('Product not found');
            }

            if ($product->stock < $request->quantity) {
                throw new \Exception('Not enough stock');
            }

            sleep(5);

            $order = Order::create([
                'user_id' => $user->id,
                'date' => now(),
                'order_status' => 'pending',
                'total_price' => $product->price * $request->quantity
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $request->quantity,
                'price' => $product->price
            ]);

            $product->stock = $product->stock - $request->quantity;
            $product->save();

            return $order;
        });

        return response()->json([
            'message' => 'Safe checkout success',
            'order_id' => $order->id
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'message' => $e->getMessage()
        ], 400);
    }
}

public function testDistributedLock()
{
    $lockName = 'checkout_lock';

    DB::table('cache_locks')
        ->where('key', $lockName)
        ->where('expiration', '<', now()->timestamp)
        ->delete();

    $exists = DB::table('cache_locks')
        ->where('key', $lockName)
        ->exists();

    if ($exists) {
        return response()->json([
            'message' => 'Another process is already running'
        ], 409);
    }

    DB::table('cache_locks')->insert([
        'key' => $lockName,
        'owner' => uniqid(),
        'expiration' => now()->addSeconds(30)->timestamp,
    ]);

    return response()->json([
        'message' => 'Distributed lock acquired successfully',
        'note' => 'Lock will expire after 30 seconds'
    ]);
}

public function releaseDistributedLock()
{
    DB::table('cache_locks')
        ->where('key', 'checkout_lock')
        ->delete();

    return response()->json([
        'message' => 'Distributed lock released'
    ]);
}

public function testTransactionIntegrity(Request $request)
{
    $productId = $request->product_id;

    $product = Product::find($productId);

    if (!$product) {
        return response()->json([
            'message' => 'Product not found'
        ], 404);
    }

    $stockBefore = $product->stock;

    try {

        DB::transaction(function () use ($productId) {

            $product = Product::find($productId);

            $product->stock -= 1;
            $product->save();

            throw new \Exception('Simulated failure after stock update');
        });

    } catch (\Exception $e) {

        $stockAfterRollback = Product::find($productId)->stock;

        return response()->json([
            'message' => 'Transaction rolled back successfully',
            'stock_before_transaction' => $stockBefore,
            'attempted_change_inside_transaction' => $stockBefore - 1,
            'stock_after_rollback' => $stockAfterRollback,
            'proof' => 'Stock was changed inside the transaction, then an error happened, so Laravel rolled it back.'
        ]);
    }
}


public function testTransactionIntegrityUnsafe(Request $request)
{
    $productId = $request->product_id;

    $stockBefore = Product::find($productId)->stock;

    try {

        $product = Product::find($productId);

        $product->stock -= 1;
        $product->save();

        throw new \Exception('Simulated failure after stock update');

    } catch (\Exception $e) {

        $stockAfterFailure = Product::find($productId)->stock;

        return response()->json([
            'stock_before_operation' => $stockBefore,
            'stock_after_failure' => $stockAfterFailure
        ]);
    }
}

public function seedTestOrders(Request $request)
{
    $count = $request->count ?? 12;

    for ($i = 1; $i <= $count; $i++) {
        Order::create([
            'user_id' => 1,
            'date' => now(),
            'order_status' => 'pending',
            'total_price' => rand(50, 500)
        ]);
    }

    return response()->json([
        'message' => "{$count} test orders created successfully"
    ]);
}

}
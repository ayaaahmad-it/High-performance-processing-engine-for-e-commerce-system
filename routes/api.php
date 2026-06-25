<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication APIs
|--------------------------------------------------------------------------
*/

Route::post('/register', [UserController::class, 'register'])->middleware('performance');
Route::post('/login', [UserController::class, 'login'])->middleware('performance');
Route::post('/logout', [UserController::class, 'logout'])->middleware('performance');

/*
|--------------------------------------------------------------------------
| Basic Category APIs
|--------------------------------------------------------------------------
*/

Route::middleware('performance')->group(function () {
    Route::post('/addCategory', [CategoryController::class, 'addCategory']);
    Route::get('/showCategories', [CategoryController::class, 'showCategories']);
});

/*
|--------------------------------------------------------------------------
| Basic Product APIs
|--------------------------------------------------------------------------
*/

Route::middleware('performance')->group(function () {
    Route::post('/addProduct', [ProductController::class, 'addProduct']);
    Route::get('/getAllProducts', [ProductController::class, 'getAllProducts']);
    Route::get('/getProductById/{productId}', [ProductController::class, 'getProductById']);
    Route::put('/updateStock/{productId}', [ProductController::class, 'updateStock']);
});

/*
|--------------------------------------------------------------------------
| Cart & Real Checkout APIs
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'performance'])->group(function () {
    Route::post('/cart/add/{productId}', [CartController::class, 'addToCart']);
    Route::get('/cart', [CartController::class, 'viewCart']);
    Route::delete('/cart/remove/{productId}', [CartController::class, 'removeFromCart']);
    Route::delete('/cart/clear', [CartController::class, 'clearCart']);

    Route::post('/checkout/safe', [OrderController::class, 'checkoutSafe']);
    Route::get('/my-orders', [OrderController::class, 'myOrders']);
    Route::get('/order/{orderId}', [OrderController::class, 'show']);
    Route::put('/order/{orderId}/status', [OrderController::class, 'updateStatus']);
});

/*
|--------------------------------------------------------------------------
| Requirement #1 - Race Condition Demonstration
|--------------------------------------------------------------------------
*/

Route::middleware('performance')->group(function () {
    Route::post('/test-checkout/unsafe', [OrderController::class, 'testCheckoutUnsafe']);
    Route::post('/test-checkout/safe', [OrderController::class, 'testCheckoutSafe']);
});

/*
|--------------------------------------------------------------------------
| Requirement #2 - Resource Management
|--------------------------------------------------------------------------
*/
//php artisan queue:work

Route::post('/test-resource-management', [OrderController::class, 'testResourceManagement'])
    ->middleware('performance');

/*
|--------------------------------------------------------------------------
| Requirement #3 - Asynchronous Queue Processing
|--------------------------------------------------------------------------
*/

Route::post('/test-async-queue', [OrderController::class, 'testAsyncQueue'])
    ->middleware('performance');

/*
|--------------------------------------------------------------------------
| Requirement #4 & #5 - Batch Processing and Load Distribution
|--------------------------------------------------------------------------
*/

Route::middleware('performance')->group(function () {
    Route::post('/seed-test-orders', [OrderController::class, 'seedTestOrders']);
    Route::post('/test-parallel-processing', [OrderController::class, 'testParallelProcessing']);
});

/*
|--------------------------------------------------------------------------
| Requirement #6 - Distributed Caching
|--------------------------------------------------------------------------
*/

Route::get('/test-cache-products', [ProductController::class, 'testCacheProducts'])
    ->middleware('performance');

/*
|--------------------------------------------------------------------------
| Requirement #7 - Concurrency Control / Locking
|--------------------------------------------------------------------------
*/

Route::post('/test-concurrency-control', [OrderController::class, 'testCheckoutSafe'])
    ->middleware('performance');

/*
|--------------------------------------------------------------------------
| Requirement #8 - Transaction Integrity / ACID
|--------------------------------------------------------------------------
*/

Route::middleware('performance')->group(function () {
    Route::post('/test-transaction-integrity', [OrderController::class, 'testTransactionIntegrity']);
    Route::post('/test-transaction-integrity-unsafe', [OrderController::class, 'testTransactionIntegrityUnsafe']);
});

/*
|--------------------------------------------------------------------------
| Requirement #9 - Stress Testing Endpoint
|--------------------------------------------------------------------------
*/
//ab -n 1000 -c 100 http://127.0.0.1:8000/api/getAllProducts

Route::get('/stress-test', [ProductController::class, 'getAllProducts'])
    ->middleware('performance');

/*
|--------------------------------------------------------------------------
| Requirement #10 - Benchmark Summary
|--------------------------------------------------------------------------
*/

Route::get('/benchmark-summary', [OrderController::class, 'benchmarkSummary'])
    ->middleware('performance');

/*
|--------------------------------------------------------------------------
| Additional Distributed Lock Demo
|--------------------------------------------------------------------------
*/

Route::middleware('performance')->group(function () {
    Route::post('/test-distributed-lock', [OrderController::class, 'testDistributedLock']);
    Route::post('/release-distributed-lock', [OrderController::class, 'releaseDistributedLock']);
});
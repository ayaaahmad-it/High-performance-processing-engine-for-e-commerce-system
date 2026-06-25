<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendOrderConfirmationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $orderId;

    public function __construct($orderId)
    {
        $this->orderId = $orderId;
    }

    public function handle(): void
    {
        $order = Order::with('orderItems.product', 'user')->find($this->orderId);

        if (!$order) {
            Log::error("Order {$this->orderId} not found");
            return;
        }

        Log::info("START sending confirmation for Order {$order->id} at " . now());

        sleep(5);

        Log::info("Confirmation sent for Order {$order->id} to User {$order->user_id} at " . now());
    }
}
<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessOrderChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $orders;

    public function __construct($orders)
    {
        $this->orders = $orders;
    }

    public function handle(): void
    {
        Log::info("START Processing Chunk");

        foreach ($this->orders as $orderData) {

            $order = Order::find($orderData['id']);

            if ($order) {

                sleep(2);

                Log::info("Processed Order {$order->id}");
            }
        }

        Log::info("END Processing Chunk");
    }
}
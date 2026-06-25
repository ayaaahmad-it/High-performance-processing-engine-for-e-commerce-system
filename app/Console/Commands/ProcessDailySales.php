<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessDailySales extends Command
{
    protected $signature = 'sales:process';

    protected $description = 'Process daily sales in chunks';

    public function handle()
    {
        $totalRevenue = 0;

        Log::info("START Batch Processing at " . now());

        Order::chunk(5, function ($orders) use (&$totalRevenue) {

            Log::info("Processing new chunk...");

            foreach ($orders as $order) {
                sleep(1);

                Log::info("Order ID {$order->id} Total Price = {$order->total_price}");

                $totalRevenue += (float) $order->total_price;

                Log::info("Processed Order ID {$order->id}");
            }

            Log::info("Chunk completed");
        });

        Log::info("END Batch Processing");
        Log::info("Total Revenue = {$totalRevenue}");

        $this->info("Batch Processing Completed");
    }
}
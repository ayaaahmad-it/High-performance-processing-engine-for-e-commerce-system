<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessHeavyOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $jobNumber;

    public function __construct($jobNumber)
    {
        $this->jobNumber = $jobNumber;
    }

    public function handle(): void
    {
        Log::info("START Job {$this->jobNumber} at " . now());

        sleep(10);

        Log::info("END Job {$this->jobNumber} at " . now());
    }
}
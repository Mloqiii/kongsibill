<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
class SendPaymentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
 
    public function __construct(
        public string $name,
        public string $amount,
        public string $reference,
    ) {}
    public function handle(): void
    {
        sleep(2); // pretend we are calling an email/WhatsApp service (slow!)
 
        Log::info('notification.sent', [
            'to' => $this->name,
            'message' => "Payment of RM{$this->amount} received",
            'reference' => $this->reference,
        ]);
    }
}
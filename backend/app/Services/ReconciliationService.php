<?php

namespace App\Services;

use App\Jobs\SendPaymentNotification;
use App\Models\Participant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class ReconciliationService
{
    /** @return array{0: array, 1: int} [response body, HTTP status] */
    public function reconcile(string $reference, float $amount): array
    {
                return DB::transaction(function () use ($reference, $amount) {
                // lockForUpdate: if two payments arrive at once, the second waits its turn
                $p = Participant::where('reference', $reference)->lockForUpdate()->first();
 
               if (! $p) {
                    Log::warning('reconcile.unknown_reference', ['reference' => $reference]);
                    return [['status' => 'UNKNOWN_REFERENCE'], 404];
                }

                if ($p->status === 'PAID') {
                    // Banks can send the same notification twice. Handling it safely = idempotency.
                    return [['status' => 'ALREADY_PAID'], 200];
                }

                if (round((float) $p->amount, 2) !== round($amount, 2)) {
                    Log::warning('reconcile.amount_mismatch', [
                        'reference' => $reference,
                        'expected' => (string) $p->amount,
                        'received' => $amount,
                    ]);
                    return [['status' => 'AMOUNT_MISMATCH', 'expected' => (string) $p->amount], 422];
                }

                $p->update(['status' => 'PAID', 'paid_at' => now()]);
                // The dashboard numbers changed, so throw away the cached copy (Redis)
                Cache::forget('dashboard:' . $p->bill->user_id);
 
                Log::info('reconcile.matched', [
                    'reference' => $reference,
                    'bill_id' => $p->bill_id,
                    'amount' => (string) $p->amount,
                ]);

                // Slow work (notifications) goes to the Redis queue, after the DB commit
                SendPaymentNotification::dispatch($p->name, (string) $p->amount, $reference)
                    ->afterCommit();

                return [['status' => 'PAID'], 200];
            });
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Services\ReconciliationService;

/** The page friends open from the share link. No login: the long random token is the key. */
class SharedBillController extends Controller
{
    public function show(string $token)
    {
        $bill = Bill::with(['participants', 'user'])->where('share_token', $token)->firstOrFail();

        return [
            ...$bill->summary(),
            'owner' => $bill->user->name,
            'can_simulate' => (bool) config('services.demo_login'),
        ];
    }

    // Only where the demo login is on: in real use, payments come from the bank
    public function simulatePayment(string $token, int $participant, ReconciliationService $svc)
    {
        abort_unless(config('services.demo_login'), 404);

        $p = Bill::where('share_token', $token)->firstOrFail()->participants()->findOrFail($participant);
        [$body, $code] = $svc->reconcile($p->reference, (float) $p->amount);

        return response()->json($body, $code);
    }
}

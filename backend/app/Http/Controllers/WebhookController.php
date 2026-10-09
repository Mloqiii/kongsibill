<?php

namespace App\Http\Controllers;

use App\Services\ReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    // The "bank" calls this. There is no logged-in user, so we check a shared secret instead.
    public function bank(Request $request, ReconciliationService $svc)
    {
        $secret = (string) config('services.bank.secret');
        $sent = (string) $request->header('X-Bank-Secret');

        if ($secret === '' || ! hash_equals($secret, $sent)) {
            Log::warning('webhook.unauthorized', ['ip' => $request->ip()]);
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $data = $request->validate([
            'reference' => ['required', 'string'],
            'amount' => ['required', 'numeric'],
        ]);

        [$body, $code] = $svc->reconcile($data['reference'], (float) $data['amount']);

        return response()->json($body, $code);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Participant;
use App\Services\ReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BillController extends Controller
{
    public function index(Request $request)
    {
        $bills = Bill::with('participants')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return $bills->map(fn (Bill $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'total' => $b->total,
            'participants' => $b->participants->map(fn (Participant $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'amount' => $p->amount,
                'reference' => $p->reference,
                'status' => $p->status,
                'paid_at' => optional($p->paid_at)->toDateTimeString(),
            ])->values(),
        ])->values();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'total' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'names' => ['required', 'array', 'min:2', 'max:20'],
            'names.*' => ['required', 'string', 'max:50'],
        ]);

        // Work in whole sen (cents) to avoid rounding errors. RM 10.00 / 3 people:
        // 1000 sen -> 333 each, and the leftover 1 sen goes to the first person.
        $count = count($data['names']);
        $cents = (int) round($data['total'] * 100);
        $base = intdiv($cents, $count);
        $extra = $cents % $count;
 
        $bill = DB::transaction(function () use ($request, $data, $base, $extra) {
           $bill = Bill::create([
               'user_id' => $request->user()->id,
               'title' => $data['title'],
               'total' => $data['total'],
            ]);
            
            foreach ($data['names'] as $i => $name) {
                $bill->participants()->create([
                    'name' => $name,
                    'amount' => ($base + ($i < $extra ? 1 : 0)) / 100,
                    'reference' => 'KB-' . strtoupper(Str::random(8)),
                ]);
            }

        return $bill;

         });
         
        Cache::forget('dashboard:' . $request->user()->id);
        Log::info('bill.created', ['bill_id' => $bill->id, 'people' => $count]);
 
        return response()->json(['id' => $bill->id], 201);
    }  

    public function dashboard(Request $request)
    {
        $uid = $request->user()->id;
        // Cached in Redis for 60 seconds; ReconciliationService clears it on every payment
        return Cache::remember("dashboard:{$uid}", 60, function () use ($uid) {
            $row = Participant::query()
                ->join('bills', 'bills.id', '=', 'participants.bill_id')
                ->where('bills.user_id', $uid)
                ->selectRaw('COALESCE(SUM(participants.amount), 0) AS total')
                ->selectRaw("COALESCE(SUM(CASE WHEN participants.status = 'PAID' "
                    . "THEN participants.amount ELSE 0 END), 0) AS collected")
                ->selectRaw('COUNT(*) AS people')
                ->selectRaw("COALESCE(SUM(CASE WHEN participants.status = 'PAID' "
                    . "THEN 1 ELSE 0 END), 0) AS paid_count")
                ->first();

            $total = (float) $row->total;
            $collected = (float) $row->collected;
 
            return [
                'total' => round($total, 2),
                'collected' => round($collected, 2),
                'outstanding' => round($total - $collected, 2),
                'people' => (int) $row->people,
                'paid_count' => (int) $row->paid_count,
                'generated_at' => now()->toTimeString(),
            ];
        });
    }

    // Stands in for "the bank pays" so you can click instead of typing PowerShell
    public function simulatePayment(Request $request, Participant $participant,
                                    ReconciliationService $svc)
    {
        abort_unless($participant->bill->user_id === $request->user()->id, 403);
 
        [$body, $code] = $svc->reconcile($participant->reference, (float) $participant->amount);
 
        return response()->json($body, $code);
    }
}
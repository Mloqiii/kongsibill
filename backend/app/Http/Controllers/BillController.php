<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Participant;
use App\Services\BillSplitter;
use App\Services\ReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillController extends Controller
{
    private const MAX_SEN = 10_000_000; // RM 100,000

    public function index(Request $request)
    {
        return Bill::with('participants')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(fn (Bill $b) => ['id' => $b->id, 'share_token' => $b->share_token, ...$b->summary()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
            'names' => ['required', 'array', 'list', 'min:2', 'max:20'],
            'names.*' => ['required', 'string', 'max:50', 'distinct:ignore_case'],
            'payer' => ['nullable', 'integer', 'min:0'], // position in names
            'total' => ['nullable', 'required_without:items', 'numeric', 'min:0.01', 'max:100000'],
            'items' => ['nullable', 'array', 'list', 'min:1', 'max:50'],
            'items.*.name' => ['required', 'string', 'max:60'],
            'items.*.price' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'items.*.people' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'items.*.people.*' => ['integer', 'min:0'],
            'extras' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $names = $data['names'];
        $count = count($names);
        $payer = $data['payer'] ?? null;
        $this->check($payer === null || $payer < $count, 'payer', 'Choose who paid from the people sharing.');

        $items = $data['items'] ?? null;
        $extras = $items ? $this->sen($data['extras'] ?? 0) : 0;
        if ($items) {
            foreach ($items as &$item) {
                $item['people'] = array_values(array_unique(array_map('intval', $item['people'])));
                $this->check(max($item['people']) < $count, 'items', 'An item is shared with someone who is not on the bill.');
            }
            unset($item);
            $shares = BillSplitter::byItem(
                array_map(fn ($i) => ['price' => $this->sen($i['price']), 'people' => $i['people']], $items),
                $extras, $count);
        } else {
            $shares = BillSplitter::equal($this->sen($data['total']), $count);
        }
        $total = array_sum($shares);
        $this->check($total <= self::MAX_SEN, 'total', 'The total cannot be more than RM 100,000.');
        $this->check(min($shares) > 0, 'names', 'Everyone needs a share of at least RM 0.01.');

        $bill = DB::transaction(function () use ($request, $data, $names, $payer, $items, $extras, $shares, $total) {
            $bill = Bill::create([
                'user_id' => $request->user()->id,
                'title' => $data['title'],
                'total' => $total / 100,
                'due_on' => $data['due_on'] ?? null,
                'items' => $items,
                'extras' => $extras / 100,
                'share_token' => Str::random(40),
            ]);

            foreach ($names as $i => $name) {
                $bill->participants()->create([
                    'name' => $name,
                    'amount' => $shares[$i] / 100,
                    'reference' => 'KB-' . strtoupper(Str::random(8)),
                    // Whoever paid the shop owes nothing
                    ...($i === $payer ? ['status' => 'PAID', 'method' => 'PAYER', 'paid_at' => now()] : []),
                ]);
            }

            return $bill;
        });

        Cache::forget('dashboard:' . $request->user()->id);
        Log::info('bill.created', ['bill_id' => $bill->id, 'people' => $count]);

        return response()->json(['id' => $bill->id], 201);
    }

    public function destroy(Request $request, Bill $bill)
    {
        abort_unless($bill->user_id === $request->user()->id, 403);

        $bill->delete(); // the database removes its participants too
        Cache::forget('dashboard:' . $request->user()->id);
        Log::info('bill.deleted', ['bill_id' => $bill->id]);

        return response()->noContent();
    }

    public function dashboard(Request $request)
    {
        $uid = $request->user()->id;

        // Cached in Redis for 60 seconds; ReconciliationService clears it on every payment
        return Cache::remember("dashboard:{$uid}", 60, function () use ($uid) {
            $row = Participant::query()
                ->join('bills', 'bills.id', '=', 'participants.bill_id')
                ->where('bills.user_id', $uid)
                // The payer's own share was never money to collect
                ->where(fn ($q) => $q->whereNull('participants.method')
                    ->orWhere('participants.method', '!=', 'PAYER'))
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

    // POST records cash, DELETE undoes it
    public function cash(Request $request, Participant $participant, ReconciliationService $svc)
    {
        abort_unless($participant->bill->user_id === $request->user()->id, 403);

        [$body, $code] = $svc->setCash($participant->id, $request->isMethod('post'));

        return response()->json($body, $code);
    }

    private function sen(mixed $ringgit): int
    {
        return (int) round($ringgit * 100);
    }

    private function check(bool $ok, string $field, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReconciliationTest extends TestCase
{
    use RefreshDatabase;
    private function makeParticipant()
    {
        $user = User::factory()->create();
        $bill = Bill::create(['user_id' => $user->id, 'title' => 'Test', 'total' => 30]);
        return $bill->participants()->create([
            'name' => 'Ali',
            'amount' => 10,
            'reference' => 'KB-TEST0001',
        ]);
    }
    public function test_matching_payment_marks_participant_paid(): void
    {
        config(['services.bank.secret' => 'test-secret']);
        $p = $this->makeParticipant();
        $this->postJson(
            '/api/webhook/bank',
            ['reference' => 'KB-TEST0001', 'amount' => 10],
            ['X-Bank-Secret' => 'test-secret']
        )
            ->assertOk()
            ->assertJson(['status' => 'PAID']);
        $this->assertSame('PAID', $p->fresh()->status);
    }
    public function test_wrong_amount_is_rejected(): void
    {
        config(['services.bank.secret' => 'test-secret']);
        $p = $this->makeParticipant();
        $this->postJson(
            '/api/webhook/bank',
            ['reference' => 'KB-TEST0001', 'amount' => 9.5],
            ['X-Bank-Secret' => 'test-secret']
        )
            ->assertStatus(422);
        $this->assertSame('PENDING', $p->fresh()->status);
    }
    public function test_wrong_secret_is_rejected(): void
    {
        config(['services.bank.secret' => 'test-secret']);
        $this->makeParticipant();
        $this->postJson(
            '/api/webhook/bank',
            ['reference' => 'KB-TEST0001', 'amount' => 10],
            ['X-Bank-Secret' => 'nope']
        )
            ->assertStatus(401);
    }
}

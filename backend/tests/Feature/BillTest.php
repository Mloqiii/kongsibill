<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillTest extends TestCase
{
    use RefreshDatabase;

    private function createBill(array $data = []): Bill
    {
        $user = User::factory()->create(['name' => 'Aina', 'email' => 'aina@example.com']);
        $this->actingAs($user)->postJson('/api/bills', [
            'title' => 'Supper', 'total' => 10, 'names' => ['Aina', 'Ravi', 'Mei'], ...$data,
        ])->assertCreated();

        return Bill::sole();
    }

    public function test_equal_split_leaves_out_the_payer(): void
    {
        $bill = $this->createBill(['payer' => 0, 'due_on' => '2027-01-05']);

        $this->getJson('/api/bills')->assertOk()
            ->assertJsonPath('0.due_on', '2027-01-05')
            ->assertJsonPath('0.participants.*.amount', ['3.34', '3.33', '3.33'])
            ->assertJsonPath('0.participants.*.method', ['PAYER', null, null]);
        $this->getJson('/api/dashboard')->assertJson(['total' => 6.66, 'outstanding' => 6.66, 'people' => 2]);
        $this->assertSame(40, strlen($bill->share_token));
    }

    public function test_item_split_shares_service_and_tax_by_what_people_ordered(): void
    {
        $bill = $this->createBill([
            'total' => null, 'names' => ['Aina', 'Ravi'], 'extras' => 4.80,
            'items' => [
                ['name' => 'Roti', 'price' => 10, 'people' => [0]],
                ['name' => 'Nasi', 'price' => 20, 'people' => [1, 1]],
            ],
        ]);

        $this->assertSame('34.80', $bill->total);
        $this->assertSame(['11.60', '23.20'], $bill->participants->pluck('amount')->all());
    }

    public function test_bad_splits_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $base = ['title' => 'Supper', 'names' => ['Aina', 'Ravi']];
        $item = fn (array $people) => [['name' => 'Roti', 'price' => 5, 'people' => $people]];

        foreach ([
            'a share of zero' => ['total' => 0.01],
            'someone with no items' => ['items' => $item([0])],
            'an unknown person' => ['items' => $item([0, 5])],
            'an unknown payer' => ['total' => 10, 'payer' => 2],
            'the same name twice' => ['total' => 10, 'names' => ['Ravi', 'ravi']],
            'too much money' => ['items' => $item([0, 1]), 'extras' => 100000],
            'no amount' => [],
        ] as $case => $data) {
            $this->assertSame(422, $this->postJson('/api/bills', [...$base, ...$data])->status(), $case);
        }
        $this->assertSame(0, Bill::count());
    }

    public function test_cash_can_be_recorded_and_undone_but_bank_payments_cannot(): void
    {
        [, $ravi, $mei] = $this->createBill(['payer' => 0])->participants->all();
        $this->getJson('/api/dashboard')->assertJson(['collected' => 0]);

        $this->postJson("/api/participants/{$ravi->id}/cash")->assertOk();
        $this->assertSame('CASH', $ravi->fresh()->method);
        $this->getJson('/api/dashboard')->assertJson(['collected' => 3.33]);
        $this->deleteJson("/api/participants/{$ravi->id}/cash")->assertOk();
        $this->assertSame('PENDING', $ravi->fresh()->status);
        $this->assertNull($ravi->fresh()->paid_at);

        $this->postJson("/api/participants/{$mei->id}/simulate-payment")->assertOk();
        $this->deleteJson("/api/participants/{$mei->id}/cash")->assertStatus(409);
        $this->postJson("/api/participants/{$mei->id}/cash")->assertStatus(409);
        $this->assertSame('BANK', $mei->fresh()->method);
    }

    public function test_only_the_owner_can_change_a_bill(): void
    {
        $bill = $this->createBill();
        $id = $bill->participants[1]->id;

        $this->actingAs(User::factory()->create());
        $this->deleteJson("/api/bills/{$bill->id}")->assertForbidden();
        $this->postJson("/api/participants/{$id}/cash")->assertForbidden();
        $this->postJson("/api/participants/{$id}/simulate-payment")->assertForbidden();

        $this->actingAs($bill->user)->deleteJson("/api/bills/{$bill->id}")->assertNoContent();
        $this->assertSame(0, Participant::count());
    }

    public function test_the_share_link_works_without_login_and_hides_the_email(): void
    {
        $bill = $this->createBill(['payer' => 0]);
        $this->app['auth']->logout();
        $url = "/api/shared/{$bill->share_token}";
        $pay = "{$url}/participants/{$bill->participants[1]->id}/simulate-payment";

        $response = $this->getJson($url)->assertOk()->assertJsonPath('owner', 'Aina');
        $this->assertStringNotContainsString('aina@example.com', $response->content());
        $this->getJson('/api/shared/wrong')->assertNotFound();
        $this->getJson('/api/bills')->assertUnauthorized();

        config(['services.demo_login' => false]);
        $this->postJson($pay)->assertNotFound();
        config(['services.demo_login' => true]);
        $this->postJson($pay)->assertOk();
        $this->assertSame('PAID', $bill->participants[1]->fresh()->status);
    }

    public function test_a_share_link_cannot_pay_for_another_bill(): void
    {
        config(['services.demo_login' => true]);
        $bill = $this->createBill();
        $other = Bill::create(['user_id' => $bill->user_id, 'title' => 'Other', 'total' => 5, 'share_token' => 'other']);
        $p = $other->participants()->create(['name' => 'Zul', 'amount' => 5, 'reference' => 'KB-OTHER']);

        $this->postJson("/api/shared/{$bill->share_token}/participants/{$p->id}/simulate-payment")->assertNotFound();
    }
}

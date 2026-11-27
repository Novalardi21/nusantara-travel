<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Member;
use App\Models\OperatorLoket;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private const STATUS = 'https://api.sandbox.midtrans.com/v2/NT-SB-test/status';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        config(['midtrans.is_production' => false, 'midtrans.server_key' => 'SB-Mid-server-test',
            'midtrans.signature_secret_key' => 'test-signature-secret', 'midtrans.client_key' => 'test-client']);
        Http::preventStrayRequests();
    }

    private function booking(Member $member, string $status = 'Belum Bayar'): int
    {
        $this->createTravelTables();

        return DB::table('pesan')->insertGetId([
            'id_jadwal' => $this->createTravelSchedule(), 'id_member' => $member->id_member,
            'nomor_kursi' => '1', 'status' => $status,
        ], 'id_pesan');
    }

    private function payment(int $booking, string $status = 'pending'): void
    {
        DB::table('midtrans_payments')->insert([
            'id_pesan' => $booking, 'order_id' => 'NT-SB-test', 'amount' => 120000,
            'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function event(string $status = 'settlement', string $fraud = 'accept', string $amount = '120000.00'): array
    {
        return [
            'order_id' => 'NT-SB-test', 'gross_amount' => $amount, 'status_code' => '200',
            'transaction_status' => $status, 'fraud_status' => $fraud,
            'transaction_id' => 'transaction-test', 'payment_type' => 'bank_transfer',
            'signature_key' => hash('sha512', 'NT-SB-test200'.$amount.'test-signature-secret'),
        ];
    }

    public function test_checkout_uses_database_price_reuses_token_and_never_trusts_finish_redirect(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $url = 'https://app.sandbox.midtrans.com/snap/v4/redirection/test-token';
        Http::fake([self::SNAP => Http::response(['token' => 'test-token', 'redirect_url' => $url], 201)]);

        $this->actingAs($member, 'member')->get(route('payment', ['pesanan' => $booking]))
            ->assertOk()->assertSee('Bayar sekarang')->assertDontSee('Bayar dengan Midtrans')->assertDontSee('Mode Sandbox')->assertDontSee('SB-Mid-server-test');
        $this->post(route('midtrans.checkout', $booking), ['gross_amount' => 1, 'transaction_status' => 'settlement'])
            ->assertRedirect($url);
        $this->post(route('midtrans.checkout', $booking))->assertRedirect($url);

        $this->assertDatabaseCount('midtrans_payments', 1);
        $this->assertDatabaseHas('midtrans_payments', ['id_pesan' => $booking, 'amount' => 120000, 'status' => 'pending']);
        Http::assertSent(fn ($request): bool => $request->url() === self::SNAP
            && $request['transaction_details']['gross_amount'] === 120000
            && $request['callbacks']['finish'] === route('payment', ['pesanan' => $booking])
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:')));
        Http::assertSentCount(1);
        $this->get(route('payment', ['pesanan' => $booking, 'transaction_status' => 'settlement']))->assertOk();
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
    }

    public function test_production_checkout_returns_to_railway_even_when_request_host_is_local(): void
    {
        config(['app.env' => 'production', 'app.url' => 'https://nusantara-travel-production.up.railway.app/']);
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $url = 'https://app.sandbox.midtrans.com/snap/v4/redirection/test-token';
        Http::fake([self::SNAP => Http::response(['token' => 'test-token', 'redirect_url' => $url], 201)]);

        $this->actingAs($member, 'member')->post('http://localhost:18080/pembayaran/'.$booking.'/midtrans')
            ->assertRedirect($url);

        Http::assertSent(fn ($request): bool => $request['callbacks']['finish']
            === 'https://nusantara-travel-production.up.railway.app/konfirmasi-pembayaran?pesanan='.$booking);
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
        Http::assertSentCount(1);
    }

    public function test_guests_staff_and_other_members_cannot_checkout_or_refresh_another_booking(): void
    {
        $owner = Member::factory()->create();
        $booking = $this->booking($owner);
        $this->payment($booking);
        $this->post(route('midtrans.checkout', $booking))->assertRedirect(route('login'));
        $this->post(route('midtrans.status', $booking))->assertRedirect(route('login'));
        $this->actingAs(Admin::factory()->make(), 'admin')->post(route('midtrans.checkout', $booking))->assertRedirect();
        $this->actingAs(OperatorLoket::factory()->make(), 'operator')->post(route('midtrans.checkout', $booking))->assertRedirect();
        $this->actingAs(Member::factory()->create(), 'member')->post(route('midtrans.checkout', $booking))->assertNotFound();
        $this->post(route('midtrans.status', $booking))->assertNotFound();
        Http::assertNothingSent();
    }

    #[TestWith(['Lunas'])]
    #[TestWith(['Dalam Proses'])]
    #[TestWith(['Dibatalkan'])]
    public function test_closed_or_manually_processing_orders_cannot_start_checkout(string $status): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member, $status);
        $this->actingAs($member, 'member')->post(route('midtrans.checkout', $booking))->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('midtrans_payments', 0);
        Http::assertNothingSent();
    }

    public function test_departed_orders_and_production_configuration_cannot_start_sandbox_checkout(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        DB::table('jadwal')->update(['tgl_berangkat' => now()->subDay()->toDateString()]);
        $this->actingAs($member, 'member')->post(route('midtrans.checkout', $booking))->assertSessionHasErrors('payment');
        config(['midtrans.is_production' => true]);
        $this->post(route('midtrans.checkout', $booking))->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_connection_failure_preserves_attempt_and_does_not_create_duplicate_remote_transactions(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        Http::fake([self::SNAP => Http::failedConnection()]);
        $this->actingAs($member, 'member')->post(route('midtrans.checkout', $booking))->assertSessionHasErrors('payment');
        $this->post(route('midtrans.checkout', $booking))->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('midtrans_payments', 1);
        $this->assertDatabaseHas('midtrans_payments', ['status' => 'unknown', 'snap_token' => null]);
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
        Http::assertSentCount(1);
    }

    public function test_credential_denial_and_untrusted_redirect_never_redirect_member_or_leak_keys(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        Http::fake([self::SNAP => Http::sequence()
            ->push(['error_messages' => ['private provider details']], 403)
            ->push(['token' => 'bad-token', 'redirect_url' => 'https://example.com/phishing'], 201)]);
        $this->actingAs($member, 'member')->post(route('midtrans.checkout', $booking))->assertSessionHasErrors('payment');
        $this->post(route('midtrans.checkout', $booking))->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('midtrans_payments', ['status' => 'failed']);
        $this->assertDatabaseHas('midtrans_payments', ['status' => 'unknown', 'redirect_url' => null]);
        $this->get(route('payment', ['pesanan' => $booking]))->assertOk()->assertDontSee('private provider details')->assertDontSee('SB-Mid-server-test');
        Http::assertSentCount(2);
    }

    public function test_notification_rejects_invalid_or_missing_signature_without_calling_midtrans(): void
    {
        $this->postJson(route('midtrans.notification'), [])->assertForbidden();
        $this->postJson(route('midtrans.notification'), [...$this->event(), 'signature_key' => 'forged'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_signed_notification_fetches_status_is_idempotent_and_ignores_stale_pending(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $this->payment($booking);
        Http::fake([self::STATUS => Http::sequence()->push($this->event())->push($this->event())->push($this->event('pending'))]);
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->postJson(route('midtrans.notification'), $this->event())->assertOk()->assertJson(['success' => true]);
        $this->postJson(route('midtrans.notification'), $this->event())->assertOk();
        $this->postJson(route('midtrans.notification'), $this->event('pending'))->assertOk();
        $this->assertDatabaseCount('midtrans_payments', 1);
        $this->assertDatabaseHas('midtrans_payments', ['status' => 'settlement', 'transaction_id' => 'transaction-test']);
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Lunas']);
        $this->actingAs($member, 'member')->get(route('payment', ['pesanan' => $booking]))
            ->assertOk()->assertSee('Pembayaran berhasil')->assertSee('Lihat E-Ticket')
            ->assertSee(route('ticket', $booking), false)
            ->assertDontSee('Cek status pembayaran')->assertDontSee('Bayar sekarang')
            ->assertDontSee('Status Midtrans')->assertDontSee('settlement');
        Http::assertSentCount(3);
    }

    #[TestWith(['capture', 'accept', 'Lunas', 'capture'])]
    #[TestWith(['capture', 'challenge', 'Belum Bayar', 'challenge'])]
    #[TestWith(['settlement', 'deny', 'Belum Bayar', 'challenge'])]
    #[TestWith(['pending', 'accept', 'Belum Bayar', 'pending'])]
    #[TestWith(['expire', 'accept', 'Belum Bayar', 'expire'])]
    public function test_owner_refresh_uses_verified_status_and_fraud_result(string $status, string $fraud, string $bookingStatus, string $paymentStatus): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $this->payment($booking);
        Http::fake([self::STATUS => Http::response($this->event($status, $fraud))]);
        $this->actingAs($member, 'member')->post(route('midtrans.status', $booking))->assertRedirect(route('payment', ['pesanan' => $booking]));
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => $bookingStatus]);
        $this->assertDatabaseHas('midtrans_payments', ['status' => $paymentStatus]);
        Http::assertSentCount(1);
    }

    public function test_notification_cannot_override_status_with_signed_body_when_remote_transaction_is_pending(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $this->payment($booking);
        Http::fake([self::STATUS => Http::response($this->event('pending'))]);
        $this->postJson(route('midtrans.notification'), $this->event('settlement'))->assertOk();
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
        Http::assertSentCount(1);
    }

    public function test_mismatched_amount_is_rejected_and_paid_canceled_booking_does_not_issue_ticket(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member, 'Dibatalkan');
        $this->payment($booking);
        Http::fake([self::STATUS => Http::sequence()->push($this->event(amount: '1.00'))->push($this->event())]);
        $this->postJson(route('midtrans.notification'), $this->event())->assertStatus(409);
        $this->postJson(route('midtrans.notification'), $this->event())->assertOk();
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Dibatalkan']);
        $this->actingAs($member, 'member')->get(route('ticket', $booking))->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_full_refund_revokes_ticket_and_stale_settlement_cannot_restore_it(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member, 'Lunas');
        $this->payment($booking, 'settlement');
        Http::fake([self::STATUS => Http::sequence()->push($this->event('refund'))->push($this->event())]);
        $this->postJson(route('midtrans.notification'), $this->event('refund'))->assertOk();
        $this->postJson(route('midtrans.notification'), $this->event())->assertOk();
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Dibatalkan']);
        $this->assertDatabaseHas('midtrans_payments', ['status' => 'refund']);
        $this->actingAs($member, 'member')->get(route('ticket', $booking))->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_manual_confirmation_is_blocked_during_gateway_payment(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $this->payment($booking);
        $this->actingAs($member, 'member')->post(route('payment.store', $booking), [
            'no_rek' => '00123', 'tgl_transfer' => now('Asia/Jakarta')->toDateString(), 'jam_transfer' => '08:00',
        ])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('konfirmasi_pesan', 0);
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
    }

    public function test_status_connection_failure_returns_to_payment_page_without_changing_booking(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $this->payment($booking);
        Http::fake([self::STATUS => Http::failedConnection()]);

        $this->actingAs($member, 'member')->post(route('midtrans.status', $booking))
            ->assertRedirect(route('payment', ['pesanan' => $booking]))->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('midtrans_payments', ['status' => 'pending']);
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
        Http::assertSentCount(1);
    }

    public function test_status_not_available_before_payment_method_selection_does_not_change_booking(): void
    {
        $member = Member::factory()->create();
        $booking = $this->booking($member);
        $this->payment($booking);
        Http::fake([self::STATUS => Http::response(['status_code' => '404'], 404)]);
        $this->actingAs($member, 'member')->post(route('midtrans.status', $booking))->assertRedirect();
        $this->assertDatabaseHas('midtrans_payments', ['status' => 'pending']);
        $this->assertDatabaseHas('pesan', ['id_pesan' => $booking, 'status' => 'Belum Bayar']);
        Http::assertSentCount(1);
    }
}

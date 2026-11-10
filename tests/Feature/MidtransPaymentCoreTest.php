<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\EventType;
use App\Enums\PaymentStatus;
use App\Mail\PaymentReceiptMail;
use App\Models\Consent;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\ParticipantProfile;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MidtransPaymentCoreTest extends TestCase
{
    use RefreshDatabase;

    protected User $participant;

    protected User $otherParticipant;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // Setup Midtrans sandbox test keys
        Config::set('services.midtrans.env', 'sandbox');
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key-12345');
        Config::set('services.midtrans.client_key', 'SB-Mid-client-test-key-12345');
        Config::set('services.midtrans.merchant_id', 'G123456789');

        Setting::set('midtrans_enabled', '1', 'payment');
        Setting::set('payment_expiry_hours', '24', 'payment');
        Setting::set('payment_service_fee_percent', '3.00', 'payment');

        // Create participants with complete profile
        $this->participant = User::factory()->create([
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@example.com',
            'role' => User::ROLE_PARTICIPANT,
        ]);

        ParticipantProfile::create([
            'user_id' => $this->participant->id,
            'full_name_ktp' => 'Ahmad Fauzi',
            'nik' => '3329010101900001',
            'phone' => '081234567890',
            'district' => 'Brebes',
            'village' => 'Brebes',
        ]);

        Consent::grantPurpose($this->participant->id, Consent::PURPOSE_ACCOUNT_AND_ACTIVITY);

        $this->otherParticipant = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'role' => User::ROLE_PARTICIPANT,
        ]);

        ParticipantProfile::create([
            'user_id' => $this->otherParticipant->id,
            'full_name_ktp' => 'Budi Santoso',
            'nik' => '3329010101900002',
            'phone' => '081234567891',
            'district' => 'Brebes',
            'village' => 'Brebes',
        ]);

        Consent::grantPurpose($this->otherParticipant->id, Consent::PURPOSE_ACCOUNT_AND_ACTIVITY);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin@example.com',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
    }

    /**
     * Helper untuk mock Midtrans Snap API.
     */
    protected function fakeMidtransSnapSuccess(string $token = 'snap-token-test-12345'): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => $token,
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/'.$token,
            ], 201),
        ]);
    }

    /**
     * 1. Kegiatan fee > 0 wajib dibayar: enrollment berstatus menunggu_pembayaran dan membuat payment pending.
     * Nominal dihitung di SERVER (base_amount + 3% service_fee).
     */
    public function test_fee_greater_than_zero_creates_waiting_payment_and_server_calculated_amount(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek JULEHA Angkatan I',
            'slug' => 'bimtek-juleha-angkatan-i',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);

        $this->assertEquals(EnrollmentStatus::MenungguPembayaran, $enrollment->status);

        $payment = $enrollment->payment;
        $this->assertNotNull($payment);
        $this->assertEquals(PaymentStatus::Pending, $payment->status);
        $this->assertEquals(500000, $payment->base_amount);
        $this->assertEquals(15000, $payment->service_fee); // 3% of 500.000 = 15.000
        $this->assertEquals(515000, $payment->amount);
        $this->assertEquals('snap-token-test-12345', $payment->snap_token);
        $this->assertTrue($payment->expires_at->isFuture());
    }

    /**
     * 2. Kegiatan gratis (fee = 0): alur lama tanpa pembayaran (menunggu konfirmasi).
     */
    public function test_free_event_does_not_create_payment_and_uses_waiting_status(): void
    {
        $freeEvent = Event::create([
            'title' => 'Sosialisasi Halal Gratis',
            'slug' => 'sosialisasi-halal-gratis',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 50,
            'fee' => 0,
            'starts_at' => now()->addDays(5),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $freeEvent, true);

        $this->assertEquals(EnrollmentStatus::Menunggu, $enrollment->status);
        $this->assertNull($enrollment->payment);
        $this->assertDatabaseMissing('payments', [
            'enrollment_id' => $enrollment->id,
        ]);
    }

    /**
     * 3. Kegiatan dengan fee kosong (null) memakai alur tanpa pembayaran dan tidak dapat dibayar.
     */
    public function test_event_with_empty_fee_uses_legacy_flow_and_cannot_be_paid(): void
    {
        $unsetEvent = Event::create([
            'title' => 'TOT Angkatan Mendatang',
            'slug' => 'tot-angkatan-mendatang',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 30,
            'fee' => null,
            'starts_at' => now()->addDays(15),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $unsetEvent, true);

        // Alur pendaftaran lama tanpa pembayaran
        $this->assertEquals(EnrollmentStatus::Menunggu, $enrollment->status);
        $this->assertNull($enrollment->payment);

        // Tidak dapat dibayar
        $paymentService = app(PaymentService::class);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Kegiatan ini tidak memerlukan pembayaran.');
        $paymentService->createPayment($enrollment, $this->participant, $unsetEvent);
    }

    /**
     * 4. Order ID unik, acak, dan tanpa data pribadi peserta (format: JLH-{YYMM}-{RANDOM}).
     */
    public function test_order_id_format_is_random_unique_and_contains_no_personal_data(): void
    {
        $orderId = Payment::generateOrderId();

        $prefix = 'JLH-'.date('ym').'-';
        $this->assertStringStartsWith($prefix, $orderId);
        $this->assertMatchesRegularExpression('/^JLH-\d{4}-[A-Z0-9]{6}$/', $orderId);

        // Pastikan tidak mengandung NIK peserta
        $this->assertStringNotContainsString('332901', $orderId);
        $this->assertStringNotContainsString('081234', $orderId);
    }

    /**
     * 5. Snap payload: item_details terpisah dan customer_details TIDAK memuat NIK.
     */
    public function test_snap_payload_structure_separates_items_and_excludes_nik(): void
    {
        $capturedPayload = null;

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => function ($request) use (&$capturedPayload) {
                $capturedPayload = $request->data();

                return Http::response([
                    'token' => 'captured-snap-token',
                    'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/captured-snap-token',
                ], 201);
            },
        ]);

        $event = Event::create([
            'title' => 'Sertifikasi Kompetensi Juleha',
            'slug' => 'sertifikasi-kompetensi-juleha',
            'type' => EventType::SertifikasiKompetensi,
            'status' => 'open',
            'quota' => 25,
            'fee' => 2500000,
            'starts_at' => now()->addDays(20),
            'location' => 'Brebes',
        ]);

        $this->participant->profile->update([
            'consent' => true,
            'consent_version' => ParticipantProfile::CURRENT_CONSENT_VERSION,
        ]);

        Consent::grantPurpose($this->participant->id, Consent::PURPOSE_NIK_CERTIFICATE);
        Consent::grantPurpose($this->participant->id, Consent::PURPOSE_SHARE_TO_LSP);

        $enrollmentService = app(EnrollmentService::class);
        $enrollmentService->enroll($this->participant, $event, true);

        $this->assertNotNull($capturedPayload);

        // Verifikasi transaction_details
        $this->assertEquals(2575000, $capturedPayload['transaction_details']['gross_amount']); // 2.500.000 + 75.000

        // Verifikasi item_details terpisah
        $this->assertCount(2, $capturedPayload['item_details']);
        $this->assertEquals('EVENT-'.$event->id, $capturedPayload['item_details'][0]['id']);
        $this->assertEquals(2500000, $capturedPayload['item_details'][0]['price']);
        $this->assertEquals(75000, $capturedPayload['item_details'][1]['price']);

        // Verifikasi customer_details: HANYA nama, email, phone (TANPA NIK)
        $this->assertArrayHasKey('first_name', $capturedPayload['customer_details']);
        $this->assertArrayHasKey('email', $capturedPayload['customer_details']);
        $this->assertArrayHasKey('phone', $capturedPayload['customer_details']);
        $this->assertArrayNotHasKey('nik', $capturedPayload['customer_details']);
        $this->assertArrayNotHasKey('identity_number', $capturedPayload['customer_details']);
    }

    /**
     * 6. Webhook: validasi signature key (SHA512), validasi ulang ke Status API Midtrans,
     * dan pencocokan nominal.
     */
    public function test_webhook_verifies_signature_and_revalidates_with_status_api(): void
    {
        Mail::fake();

        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Juleha Brebes',
            'slug' => 'bimtek-juleha-brebes',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);
        $payment = $enrollment->payment;

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = '515000.00';
        $serverKey = 'SB-Mid-server-test-key-12345';

        // Hitung signature resmi: SHA512(order_id + status_code + gross_amount + server_key)
        $validSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        // Mock Status API response dari Midtrans
        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$orderId}/status" => Http::response([
                'order_id' => $orderId,
                'status_code' => '200',
                'gross_amount' => $grossAmount,
                'transaction_status' => 'settlement',
                'payment_type' => 'bank_transfer',
                'transaction_id' => 'midtrans-tx-99999',
                'transaction_time' => now()->toDateTimeString(),
            ], 200),
        ]);

        $response = $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $payment->refresh();
        $enrollment->refresh();

        $this->assertEquals(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertEquals('bank_transfer', $payment->payment_type);
        $this->assertEquals('midtrans-tx-99999', $payment->midtrans_transaction_id);

        // Pendaftaran berstatus "Menunggu diperiksa" (TIDAK otomatis diterima)
        $this->assertEquals(EnrollmentStatus::Menunggu, $enrollment->status);

        // Bukti pembayaran dikirim via queue
        Mail::assertQueued(PaymentReceiptMail::class, function ($mail) use ($payment) {
            return $mail->payment->id === $payment->id;
        });
    }

    /**
     * 7. Webhook menolak notifikasi dengan signature tidak valid (403) atau nominal tidak cocok (400).
     */
    public function test_webhook_rejects_invalid_signature_and_amount_mismatch(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Juleha Brebes 2',
            'slug' => 'bimtek-juleha-brebes-2',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);
        $payment = $enrollment->payment;

        // Signature tidak valid
        $response = $this->postJson(route('midtrans.notification'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '515000.00',
            'signature_key' => 'invalid-signature-hash',
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(403);

        // Signature valid tapi Status API nominal beda (amount mismatch)
        $validSignature = hash('sha512', $payment->order_id.'200'.'515000.00'.'SB-Mid-server-test-key-12345');

        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$payment->order_id}/status" => Http::response([
                'order_id' => $payment->order_id,
                'status_code' => '200',
                'gross_amount' => '100000.00', // Mismatch!
                'transaction_status' => 'settlement',
            ], 200),
        ]);

        $response2 = $this->postJson(route('midtrans.notification'), [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '515000.00',
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
        ]);

        $response2->assertStatus(400);
    }

    /**
     * 8. Webhook idempoten: notifikasi berulang atau terlambat tidak menurunkan status Paid menjadi Pending.
     */
    public function test_webhook_is_idempotent_and_never_downgrades_paid_to_pending(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Idempoten',
            'slug' => 'bimtek-idempoten',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);
        $payment = $enrollment->payment;

        // Tandai sudah Paid
        $payment->status = PaymentStatus::Paid;
        $payment->paid_at = now();
        $payment->save();

        $paymentService = app(PaymentService::class);

        // Notifikasi pending yang datang terlambat
        $paymentService->syncPaymentStatus($payment, [
            'transaction_status' => 'pending',
            'order_id' => $payment->order_id,
        ], 'delayed_webhook');

        $payment->refresh();
        $this->assertEquals(PaymentStatus::Paid, $payment->status);
    }

    /**
     * 9. Kuota kegiatan: menunggu_pembayaran menghitung kuota sampai batas waktu,
     * lalu kursi dilepaskan saat kedaluwarsa.
     */
    public function test_quota_calculation_reserves_seat_and_releases_after_expiry(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Kuota Terbatas',
            'slug' => 'bimtek-kuota-terbatas',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 2,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);

        // Peserta 1 mendaftar (menunggu pembayaran)
        $en1 = $enrollmentService->enroll($this->participant, $event, true);
        $p1 = $en1->payment;

        $this->assertEquals(1, $event->usedSeats());
        $this->assertEquals(1, $event->seatsLeft());
        $this->assertFalse($event->isFull());

        // Peserta 2 mendaftar (menunggu pembayaran)
        $en2 = $enrollmentService->enroll($this->otherParticipant, $event, true);
        $p2 = $en2->payment;

        $this->assertEquals(2, $event->usedSeats());
        $this->assertEquals(0, $event->seatsLeft());
        $this->assertTrue($event->isFull());

        // Simulasikan p1 kedaluwarsa (expires_at sudah lewat)
        $p1->update([
            'expires_at' => now()->subHour(),
        ]);

        // usedSeats() secara dinamis tidak lagi menghitung pembayaran pending yang sudah lewat batas
        $this->assertEquals(1, $event->fresh()->usedSeats());
        $this->assertEquals(1, $event->fresh()->seatsLeft());
        $this->assertFalse($event->fresh()->isFull());

        // Jalankan scheduled command untuk rekonsiliasi dan pembersihan
        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$p1->order_id}/status" => Http::response([
                'transaction_status' => 'expire',
            ], 200),
        ]);

        $this->artisan('payments:expire-pending')->assertSuccessful();

        $p1->refresh();
        $en1->refresh();
        $this->assertEquals(PaymentStatus::Expired, $p1->status);
        $this->assertEquals(EnrollmentStatus::Kedaluwarsa, $en1->status);
    }

    /**
     * 10. Policy pembayaran: peserta hanya dapat melihat pembayarannya sendiri,
     * peserta lain ditolak 403 Forbidden.
     */
    public function test_payment_policy_restricts_participant_to_own_payment(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Policy Test',
            'slug' => 'bimtek-policy-test',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);
        $payment = $enrollment->payment;

        // Pemilik pembayaran dapat mengakses
        $response = $this->actingAs($this->participant)->get(route('participant.payment.show', $payment->order_id));
        $response->assertStatus(200);
        $response->assertSee($payment->order_id);

        // Peserta lain ditolak 403 Forbidden
        $responseOther = $this->actingAs($this->otherParticipant)->get(route('participant.payment.show', $payment->order_id));
        $responseOther->assertStatus(403);
    }

    /**
     * 11. Tombol bayar tidak muncul bila midtrans_enabled = false atau kunci belum diatur.
     */
    public function test_pay_button_hidden_when_midtrans_disabled(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Nonaktifkan Gateway',
            'slug' => 'bimtek-nonaktifkan-gateway',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);
        $payment = $enrollment->payment;

        // Nonaktifkan midtrans di setting
        Setting::set('midtrans_enabled', '0', 'payment');

        // Detail kegiatan menampilkan pesan netral
        $responseDetail = $this->get(route('bimtek.show', $event->slug));
        $responseDetail->assertSee('Pendaftaran untuk kegiatan ini sementara belum dapat diproses');
        $responseDetail->assertDontSee('Isi Formulir Pendaftaran');

        // Buka halaman pembayaran dengan server key kosong
        Config::set('services.midtrans.server_key', '');
        Config::set('services.midtrans.client_key', '');

        $responsePay = $this->actingAs($this->participant)->get(route('participant.payment.show', $payment->order_id));
        $responsePay->assertStatus(200);
        $responsePay->assertSee('Pembayaran online sementara belum tersedia');
        $responsePay->assertDontSee('id="pay-button"', false);
    }

    /**
     * 12. Penanda Sandbox muncul di halaman pembayaran saat MIDTRANS_ENV=sandbox,
     * dan tidak pernah muncul di mode produksi.
     */
    public function test_sandbox_banner_visible_only_in_sandbox_mode(): void
    {
        $this->fakeMidtransSnapSuccess();

        $event = Event::create([
            'title' => 'Bimtek Sandbox Banner',
            'slug' => 'bimtek-sandbox-banner',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $enrollmentService = app(EnrollmentService::class);
        $enrollment = $enrollmentService->enroll($this->participant, $event, true);
        $payment = $enrollment->payment;

        // Mode Sandbox
        Config::set('services.midtrans.env', 'sandbox');
        $responseSandbox = $this->actingAs($this->participant)->get(route('participant.payment.show', $payment->order_id));
        $responseSandbox->assertStatus(200);
        $responseSandbox->assertSee('MODE UJI (Sandbox), tidak ada uang sungguhan');

        // Mode Produksi
        Config::set('services.midtrans.env', 'production');
        $responseProd = $this->actingAs($this->participant)->get(route('participant.payment.show', $payment->order_id));
        $responseProd->assertStatus(200);
        $responseProd->assertDontSee('MODE UJI (Sandbox), tidak ada uang sungguhan');
    }
}

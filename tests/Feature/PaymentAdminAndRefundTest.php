<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\EventType;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\RefundType;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Refunds\RefundResource;
use App\Models\Consent;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\ParticipantProfile;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use App\Services\RefundService;
use App\Support\CsvSanitizer;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentAdminAndRefundTest extends TestCase
{
    use RefreshDatabase;

    protected User $participant;

    protected User $otherParticipant;

    protected User $superAdmin;

    protected User $adminKegiatan;

    protected User $editorKonten;

    protected Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        Config::set('services.midtrans.env', 'sandbox');
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key-12345');
        Config::set('services.midtrans.client_key', 'SB-Mid-client-test-key-12345');

        Setting::set('midtrans_enabled', '1', 'payment');
        Setting::set('payment_expiry_hours', '24', 'payment');
        Setting::set('payment_service_fee_percent', '3.00', 'payment');
        Setting::set('refund_cutoff_days', '7', 'payment');
        Setting::set('refund_service_fee_refundable', '0', 'payment');

        // Peserta 1
        $this->participant = User::factory()->create([
            'name' => 'Ahmad Subandi',
            'email' => 'ahmad.subandi@example.com',
            'role' => User::ROLE_PARTICIPANT,
        ]);
        ParticipantProfile::create([
            'user_id' => $this->participant->id,
            'full_name_ktp' => 'Ahmad Subandi',
            'nik' => '3329010101900001',
            'phone' => '081234567890',
            'district' => 'Brebes',
            'village' => 'Brebes',
        ]);
        Consent::grantPurpose($this->participant->id, Consent::PURPOSE_ACCOUNT_AND_ACTIVITY);

        // Peserta 2
        $this->otherParticipant = User::factory()->create([
            'name' => 'Bambang Irawan',
            'email' => 'bambang.irawan@example.com',
            'role' => User::ROLE_PARTICIPANT,
        ]);
        ParticipantProfile::create([
            'user_id' => $this->otherParticipant->id,
            'full_name_ktp' => 'Bambang Irawan',
            'nik' => '3329010101900002',
            'phone' => '081234567891',
            'district' => 'Jatibarang',
            'village' => 'Jatibarang',
        ]);
        Consent::grantPurpose($this->otherParticipant->id, Consent::PURPOSE_ACCOUNT_AND_ACTIVITY);

        // Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin@example.com',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        // Admin Kegiatan
        $this->adminKegiatan = User::factory()->create([
            'name' => 'Admin Panitia Kegiatan',
            'email' => 'admin.kegiatan@example.com',
            'role' => User::ROLE_ADMIN_KEGIATAN,
        ]);

        // Editor Konten
        $this->editorKonten = User::factory()->create([
            'name' => 'Editor Konten Web',
            'email' => 'editor@example.com',
            'role' => User::ROLE_EDITOR_KONTEN,
        ]);

        // Kegiatan berbayar
        $this->event = Event::create([
            'title' => 'Bimtek Juleha Profesional Brebes 2026',
            'slug' => 'bimtek-juleha-profesional-brebes-2026',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 30,
            'fee' => 500000,
            'location' => 'Aula Kemenag Brebes',
            'starts_at' => Carbon::parse('2026-12-20 08:00:00', 'Asia/Jakarta'),
            'ends_at' => Carbon::parse('2026-12-21 16:00:00', 'Asia/Jakarta'),
        ]);
    }

    /**
     * Buat pembayaran pendaftaran lunas untuk pengujian.
     */
    protected function createPaidEnrollment(User $user, ?Event $event = null): array
    {
        $ev = $event ?? $this->event;

        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'event_id' => $ev->id,
            'status' => EnrollmentStatus::Menunggu,
            'statement_agreed' => true,
            'statement_agreed_at' => now(),
        ]);

        $baseAmount = $ev->fee;
        $serviceFee = (int) ceil($baseAmount * 0.03); // 15.000
        $totalAmount = $baseAmount + $serviceFee; // 515.000

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'user_id' => $user->id,
            'event_id' => $ev->id,
            'order_id' => 'JLH-2612-'.strtoupper(bin2hex(random_bytes(3))),
            'base_amount' => $baseAmount,
            'service_fee' => $serviceFee,
            'amount' => $totalAmount,
            'status' => PaymentStatus::Paid,
            'payment_type' => 'bank_transfer',
            'midtrans_transaction_id' => 'midtrans-test-'.bin2hex(random_bytes(4)),
            'expires_at' => now()->addHours(24),
            'paid_at' => now(),
        ]);

        return [$enrollment, $payment];
    }

    /**
     * 1. Penolakan panitia terhadap pendaftaran yang sudah lunas membuat refund PENUH otomatis.
     */
    public function test_rejecting_paid_enrollment_creates_full_refund(): void
    {
        [$enrollment, $payment] = $this->createPaidEnrollment($this->participant);

        $refundService = app(RefundService::class);
        $refund = $refundService->createRefundForRejectedEnrollment(
            $enrollment,
            'Persyaratan dokumen belum sesuai kriteria',
            $this->adminKegiatan->id
        );

        $this->assertNotNull($refund);
        $this->assertEquals($payment->amount, $refund->amount); // 515.000 (PENUH: pokok + biaya layanan)
        $this->assertEquals(RefundType::DitolakPanitia, $refund->type);
        $this->assertEquals(RefundStatus::PerluDikembalikan, $refund->status);
        $this->assertEquals('Persyaratan dokumen belum sesuai kriteria', $refund->reason);

        // Pastikan tidak ada refund ganda bila dipanggil ulang
        $duplicate = $refundService->createRefundForRejectedEnrollment($enrollment, 'Alasan lain', $this->adminKegiatan->id);
        $this->assertEquals($refund->id, $duplicate->id);
    }

    /**
     * 2. Pembatalan oleh peserta sebelum batas H-7 WIB (berhasil diajukan).
     */
    public function test_participant_cancellation_within_h_minus_7_boundary_wib(): void
    {
        [$enrollment, $payment] = $this->createPaidEnrollment($this->participant);

        // Event starts: 2026-12-20 08:00 WIB.
        // H-7 cutoff: 2026-12-13 23:59:59 WIB.
        // Uji pada: 2026-12-13 21:00:00 WIB (sebelum batas).
        Carbon::setTestNow(Carbon::parse('2026-12-13 21:00:00', 'Asia/Jakarta'));

        $this->assertTrue($enrollment->canRequestCancellation());
        $this->assertFalse($enrollment->isPastCancellationCutoff());

        $response = $this->actingAs($this->participant)
            ->post(route('participant.payment.request-cancellation', $payment->order_id), [
                'cancellation_reason' => 'Ada jadwal tugas dinas mendadak di luar kota pada tanggal pelaksanaan.',
            ]);

        $response->assertRedirect(route('participant.payment.show', $payment->order_id));
        $response->assertSessionHas('success');

        $enrollment->refresh();
        $this->assertEquals('diajukan', $enrollment->cancellation_status);
        $this->assertEquals('Ada jadwal tugas dinas mendadak di luar kota pada tanggal pelaksanaan.', $enrollment->cancellation_reason);
        $this->assertNotNull($enrollment->cancelled_at);

        Carbon::setTestNow();
    }

    /**
     * 3. Pembatalan oleh peserta setelah batas H-7 WIB ditolak oleh sistem.
     */
    public function test_participant_cancellation_past_h_minus_7_is_rejected(): void
    {
        [$enrollment, $payment] = $this->createPaidEnrollment($this->participant);

        // Event starts: 2026-12-20 08:00 WIB.
        // H-7 cutoff: 2026-12-13 23:59:59 WIB.
        // Uji pada: 2026-12-14 00:05:00 WIB (1 menit setelah batas berakhir).
        Carbon::setTestNow(Carbon::parse('2026-12-14 00:05:00', 'Asia/Jakarta'));

        $this->assertFalse($enrollment->canRequestCancellation());
        $this->assertTrue($enrollment->isPastCancellationCutoff());

        $response = $this->actingAs($this->participant)
            ->post(route('participant.payment.request-cancellation', $payment->order_id), [
                'cancellation_reason' => 'Ingin membatalkan pendaftaran.',
            ]);

        $response->assertRedirect(route('participant.payment.show', $payment->order_id));
        $response->assertSessionHas('error');

        $enrollment->refresh();
        $this->assertNull($enrollment->cancellation_status);

        Carbon::setTestNow();
    }

    /**
     * 4. Admin menyetujui pembatalan: kursi dilepas dan biaya layanan mematuhi pengaturan.
     */
    public function test_admin_approving_cancellation_releases_seat_and_respects_service_fee_setting(): void
    {
        [$enrollment, $payment] = $this->createPaidEnrollment($this->participant);

        // Hitung kursi sebelum pembatalan
        $usedSeatsBefore = $this->event->usedSeats();

        // 4a. Pengaturan default: refund_service_fee_refundable = false (hanya biaya pendaftaran pokok yang dikembalikan)
        Setting::set('refund_service_fee_refundable', '0', 'payment');

        $enrollment->update([
            'cancellation_status' => 'diajukan',
            'cancellation_reason' => 'Berhalangan hadir',
            'cancelled_at' => now(),
        ]);

        $refundService = app(RefundService::class);
        $refund = $refundService->approveCancellation($enrollment, $this->adminKegiatan, 'Disetujui panitia');

        $enrollment->refresh();
        $this->assertEquals(EnrollmentStatus::Ditolak, $enrollment->status);
        $this->assertEquals('disetujui', $enrollment->cancellation_status);
        $this->assertEquals($this->adminKegiatan->id, $enrollment->cancellation_reviewed_by);

        // Refund hanya nominal base_amount (Rp 500.000), bukan full (Rp 515.000)
        $this->assertEquals($payment->base_amount, $refund->amount);
        $this->assertEquals(RefundType::DibatalkanPeserta, $refund->type);
        $this->assertEquals(RefundStatus::PerluDikembalikan, $refund->status);

        // Kursi dilepaskan (digunakan berkurang 1)
        $this->assertEquals($usedSeatsBefore - 1, $this->event->fresh()->usedSeats());

        // 4b. Uji jika pengaturan refund_service_fee_refundable diaktifkan (true)
        Setting::set('refund_service_fee_refundable', '1', 'payment');

        [$enrollment2, $payment2] = $this->createPaidEnrollment($this->otherParticipant);
        $enrollment2->update([
            'cancellation_status' => 'diajukan',
            'cancellation_reason' => 'Alasan lain',
            'cancelled_at' => now(),
        ]);

        $refund2 = $refundService->approveCancellation($enrollment2, $this->superAdmin, 'Disetujui penuh');
        $this->assertEquals($payment2->amount, $refund2->amount); // Rp 515.000 (PENUH)
    }

    /**
     * 5. Pembatalan kegiatan oleh panitia menandai semua pendaftaran untuk dikembalikan PENUH.
     */
    public function test_event_cancellation_by_panitia_creates_full_refund_for_all_paid_enrollments(): void
    {
        [$enrollment1, $payment1] = $this->createPaidEnrollment($this->participant);
        [$enrollment2, $payment2] = $this->createPaidEnrollment($this->otherParticipant);

        $refundService = app(RefundService::class);
        $count = $refundService->cancelEventAndRefundAll($this->event, $this->adminKegiatan, 'Instruksi perubahan jadwal LSP');

        $this->assertEquals(2, $count);
        $this->assertEquals('closed', $this->event->fresh()->status);

        $enrollment1->refresh();
        $enrollment2->refresh();
        $this->assertEquals(EnrollmentStatus::Ditolak, $enrollment1->status);
        $this->assertEquals(EnrollmentStatus::Ditolak, $enrollment2->status);

        $refund1 = Refund::where('enrollment_id', $enrollment1->id)->first();
        $refund2 = Refund::where('enrollment_id', $enrollment2->id)->first();

        $this->assertNotNull($refund1);
        $this->assertNotNull($refund2);
        $this->assertEquals($payment1->amount, $refund1->amount); // Penuh
        $this->assertEquals($payment2->amount, $refund2->amount); // Penuh
        $this->assertEquals(RefundType::KegiatanDibatalkan, $refund1->type);
        $this->assertEquals(RefundType::KegiatanDibatalkan, $refund2->type);
    }

    /**
     * 6. Hak akses perizinan: Editor Konten 403, Peserta tidak bisa melihat pembayaran orang lain.
     */
    public function test_role_permissions_editor_konten_forbidden_from_payments_and_refunds(): void
    {
        $this->actingAs($this->editorKonten);
        $this->assertFalse(PaymentResource::canViewAny());
        $this->assertFalse(RefundResource::canViewAny());

        // Super Admin & Admin Kegiatan diperbolehkan
        $this->actingAs($this->superAdmin);
        $this->assertTrue(PaymentResource::canViewAny());
        $this->assertTrue(RefundResource::canViewAny());

        $this->actingAs($this->adminKegiatan);
        $this->assertTrue(PaymentResource::canViewAny());
        $this->assertTrue(RefundResource::canViewAny());

        // Peserta tidak dapat melihat pembayaran peserta lain
        [$enrollment, $payment] = $this->createPaidEnrollment($this->participant);
        $this->actingAs($this->otherParticipant);
        $response = $this->get(route('participant.payment.show', $payment->order_id));
        $response->assertStatus(403);
    }

    /**
     * 7. Ekspor CSV tidak memuat NIK dan menetralkan formula injection.
     */
    public function test_payment_csv_export_has_no_nik_and_sanitizes_formula_injection(): void
    {
        // Buat peserta dengan nama berbahaya (Formula Injection)
        $maliciousUser = User::factory()->create([
            'name' => '=1+2',
            'email' => 'hacker@example.com',
            'role' => User::ROLE_PARTICIPANT,
        ]);
        ParticipantProfile::create([
            'user_id' => $maliciousUser->id,
            'full_name_ktp' => '=1+2',
            'nik' => '3329999999999999',
            'phone' => '089999999999',
            'district' => 'Brebes',
            'village' => 'Brebes',
        ]);
        Consent::grantPurpose($maliciousUser->id, Consent::PURPOSE_ACCOUNT_AND_ACTIVITY);

        $this->createPaidEnrollment($maliciousUser);

        // Ambil data pembayaran untuk ekspor
        $records = Payment::with(['user.profile', 'event', 'enrollment'])->latest('created_at')->get();

        $rows = [];
        $header = [
            'Order ID',
            'Nama Peserta',
            'Email Peserta',
            'Nomor WhatsApp',
            'Kegiatan',
            'Jenis Kegiatan',
            'Biaya Pendaftaran Pokok (Rp)',
            'Biaya Layanan (Rp)',
            'Total Pembayaran (Rp)',
            'Metode Pembayaran',
            'Status Pembayaran',
            'ID Transaksi Gateway / Referensi',
            'Waktu Tagihan Dibuat',
            'Waktu Lunas',
        ];

        // Pastikan tidak ada kolom NIK di header
        $this->assertNotContains('NIK', $header);
        $this->assertNotContains('Nomor Induk Kependudukan', $header);

        $sanitizedHeader = CsvSanitizer::sanitizeRow($header);
        $rows[] = $sanitizedHeader;

        foreach ($records as $item) {
            $row = [
                $item->order_id,
                $item->user?->profile?->full_name_ktp ?? $item->user?->name ?? '-',
                $item->user?->email ?? '-',
                $item->user?->profile?->phone ?? '-',
                $item->event?->title ?? '-',
                $item->event?->type?->label() ?? '-',
                $item->base_amount,
                $item->service_fee,
                $item->amount,
                $item->payment_type ? strtoupper($item->payment_type) : '-',
                $item->status->label(),
                $item->midtrans_transaction_id ?: '-',
                $item->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                $item->paid_at ? $item->paid_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '-',
            ];

            $sanitizedRow = CsvSanitizer::sanitizeRow($row);
            $rows[] = $sanitizedRow;
        }

        $csvOutput = '';
        foreach ($rows as $r) {
            $csvOutput .= implode(',', $r)."\n";
        }

        // 1. Verifikasi NIK TIDAK ADA di dalam keluaran CSV
        $this->assertStringNotContainsString('3329999999999999', $csvOutput);

        // 2. Verifikasi formula injection dinetralkan dengan petik tunggal di depan
        $this->assertStringContainsString("'=1+2", $csvOutput);
    }

    /**
     * 8. Basis data sama sekali tidak memiliki kolom penyimpanan data rekening bank atau kartu.
     */
    public function test_database_has_zero_bank_account_columns(): void
    {
        $paymentsColumns = Schema::getColumnListing('payments');
        $refundsColumns = Schema::getColumnListing('refunds');

        $forbiddenKeywords = [
            'card_number',
            'credit_card',
            'cvv',
            'cvc',
            'bank_account',
            'account_number',
            'rekening',
            'no_rekening',
            'nomor_rekening',
            'nik',
        ];

        foreach ($forbiddenKeywords as $keyword) {
            $this->assertNotContains(
                $keyword,
                $paymentsColumns,
                "Tabel 'payments' tidak boleh memuat kolom sensitif: {$keyword}"
            );

            $this->assertNotContains(
                $keyword,
                $refundsColumns,
                "Tabel 'refunds' tidak boleh memuat kolom sensitif: {$keyword}"
            );
        }
    }
}

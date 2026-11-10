<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\EventType;
use App\Models\Consent;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Faq;
use App\Models\LegalDocument;
use App\Models\ParticipantProfile;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFeeAndPaymentComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * 1. Harga pada kegiatan: pemformatan rupiah konsisten (SSOT)
     */
    public function test_event_fee_formatting_is_consistent_and_uses_dot_separator(): void
    {
        $paidEvent = Event::create([
            'title' => 'Bimtek Berbayar 500rb',
            'slug' => 'bimtek-500rb',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'fee_description' => 'Materi pelatihan & konsumsi',
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $freeEvent = Event::create([
            'title' => 'Bimtek Gratis',
            'slug' => 'bimtek-gratis',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 0,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $unsetEvent = Event::create([
            'title' => 'Bimtek Belum Ditetapkan',
            'slug' => 'bimtek-unset',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => null,
            'starts_at' => now()->addDays(10),
            'location' => 'Brebes',
        ]);

        $this->assertSame('Rp 500.000', $paidEvent->formattedFee());
        $this->assertTrue($paidEvent->hasFixedFee());
        $this->assertTrue($paidEvent->isFeeAnnounced());
        $this->assertFalse($paidEvent->isFree());
        $this->assertFalse($paidEvent->hasUnsetFee());

        $this->assertSame('Gratis', $freeEvent->formattedFee());
        $this->assertTrue($freeEvent->isFree());
        $this->assertTrue($freeEvent->isFeeAnnounced());
        $this->assertFalse($freeEvent->hasFixedFee());
        $this->assertFalse($freeEvent->hasUnsetFee());

        $this->assertSame('Biaya akan diumumkan', $unsetEvent->formattedFee());
        $this->assertTrue($unsetEvent->hasUnsetFee());
        $this->assertFalse($unsetEvent->isFeeAnnounced());
        $this->assertFalse($unsetEvent->isFree());
        $this->assertFalse($unsetEvent->hasFixedFee());
    }

    /**
     * 2. Tampilan harga konsisten di kartu, detail, dan form konfirmasi pendaftaran
     */
    public function test_event_fee_displays_consistently_on_card_and_detail(): void
    {
        $event = Event::create([
            'title' => 'Bimtek Juleha Profesional 2026',
            'slug' => 'bimtek-profesional-2026',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 25,
            'fee' => 500000,
            'fee_description' => 'Sertifikat, buku saku, dan kaos',
            'starts_at' => now()->addDays(14)->setTime(8, 0),
            'ends_at' => now()->addDays(14)->setTime(16, 0),
            'location' => 'Gedung Korpri Brebes',
        ]);

        // Kartu di /bimtek
        $listResponse = $this->get(route('bimtek.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Rp 500.000');
        $listResponse->assertSee($event->title);

        // Halaman Detail di /bimtek/{slug}
        $detailResponse = $this->get(route('bimtek.show', $event->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Rp 500.000');
        $detailResponse->assertSee('Sertifikat, buku saku, dan kaos');
    }

    /**
     * 3. Kegiatan berbiaya yang belum ditetapkan (fee = null) tidak menampilkan tombol bayar/daftar langsung
     */
    public function test_event_with_unset_fee_does_not_display_pay_or_enroll_button(): void
    {
        $unsetFeeEvent = Event::create([
            'title' => 'TOT Juleha Angkatan Khusus',
            'slug' => 'tot-angkatan-khusus',
            'type' => EventType::Tot,
            'status' => 'open',
            'quota' => 15,
            'fee' => null,
            'starts_at' => now()->addDays(30),
            'location' => 'Brebes',
        ]);

        // Di /bimtek, kartu menampilkan "Detail Kegiatan", bukan "Daftar Kegiatan"
        $listResponse = $this->get(route('bimtek.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Biaya akan diumumkan');

        // Di detail /bimtek/{slug}, tombol daftar dinonaktifkan
        $detailResponse = $this->get(route('bimtek.show', $unsetFeeEvent->slug));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Biaya pendaftaran kegiatan ini belum ditetapkan oleh panitia');
        $detailResponse->assertSee('Menunggu Pengumuman Biaya');
    }

    /**
     * 4. Halaman /layanan-dan-biaya memuat Bagian A (kegiatan terbuka) dan Bagian B (layanan sekretariat non-online)
     */
    public function test_layanan_dan_biaya_page_loads_and_displays_open_events_and_offline_services(): void
    {
        $openEvent = Event::create([
            'title' => 'Sertifikasi BNSP Angkatan Brebes',
            'slug' => 'serkom-brebes-1',
            'type' => EventType::SertifikasiKompetensi,
            'status' => 'open',
            'quota' => 20,
            'fee' => 2500000,
            'fee_description' => 'Asesmen LSP, sertifikat BNSP, dan seragam',
            'starts_at' => now()->addDays(20)->setTime(8, 30),
            'location' => 'RPH Brebes',
        ]);

        $closedEvent = Event::create([
            'title' => 'Bimtek Masa Lalu',
            'slug' => 'bimtek-lampau',
            'type' => EventType::Bimtek,
            'status' => 'closed',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->subDays(5),
            'location' => 'Brebes',
        ]);

        $response = $this->get('/layanan-dan-biaya');
        $response->assertStatus(200);

        // Bagian A
        $response->assertSee('Layanan yang Didaftar dan Dibayar Online');
        $response->assertSee('Sertifikasi BNSP Angkatan Brebes');
        $response->assertSee('Rp 2.500.000');
        $response->assertSee('Asesmen LSP, sertifikat BNSP, dan seragam');
        $response->assertDontSee('Bimtek Masa Lalu');

        // Bagian B
        $response->assertSee('Layanan yang Dilayani Langsung oleh Sekretariat (Non-Online)');
        $response->assertSee('Penyembelihan &amp; Pengolahan Aqiqah', false);
        $response->assertSee('Pelayanan &amp; Pendampingan Qurban', false);
        $response->assertSee('Syiar &amp; Edukasi Keliling', false);
        $response->assertSee('Layanan penyembelihan dan pengolahan hingga siap dimasak oleh juru sembelih halal DPD JULEHA Kabupaten Brebes. Biaya disepakati langsung dengan juru sembelih. DPD JULEHA tidak menjual maupun menyediakan hewan, dan layanan ini tidak dibayar melalui website.');
    }

    /**
     * 5. Program Aqiqah dan Qurban menampilkan klausul kepatuhan tanpa istilah penjualan hewan
     */
    public function test_qurban_and_aqiqah_programs_display_compliance_statement_and_no_animal_sales_terms(): void
    {
        $aqiqahResponse = $this->get('/program/penyembelihan-aqiqah');
        $aqiqahResponse->assertStatus(200);
        $aqiqahResponse->assertSee('Layanan penyembelihan dan pengolahan hingga siap dimasak oleh juru sembelih halal DPD JULEHA Kabupaten Brebes');
        $aqiqahResponse->assertSee('DPD JULEHA tidak menjual maupun menyediakan hewan, dan layanan ini tidak dibayar melalui website');
        $aqiqahResponse->assertDontSee('harga hewan');
        $aqiqahResponse->assertDontSee('paket hewan');
        $aqiqahResponse->assertDontSee('pesan hewan');

        $qurbanResponse = $this->get('/program/qurban');
        $qurbanResponse->assertStatus(200);
        $qurbanResponse->assertSee('Layanan penyembelihan dan pengolahan hingga siap dimasak oleh juru sembelih halal DPD JULEHA Kabupaten Brebes');
        $qurbanResponse->assertSee('DPD JULEHA tidak menjual maupun menyediakan hewan, dan layanan ini tidak dibayar melalui website');
        $qurbanResponse->assertDontSee('harga hewan');
        $qurbanResponse->assertDontSee('paket hewan');
        $qurbanResponse->assertDontSee('pesan hewan');
    }

    /**
     * 6. FAQ seeder dilunakkan: tidak mengklaim otomatis 17 kecamatan tanpa verifikasi
     */
    public function test_faq_seeder_has_softened_coordination_statement(): void
    {
        $faq = Faq::where('category', 'like', '%Kurban%')->first();
        $this->assertNotNull($faq);
        $this->assertStringContainsString('sesuai ketersediaan relawan juru sembelih', $faq->answer);
        $this->assertStringContainsString('bukan melalui pemesanan daring', $faq->answer);
    }

    /**
     * 7. Kebijakan Pembayaran berstatus Draft mengembalikan 404 ke publik
     */
    public function test_payment_policy_draft_returns_404_publicly(): void
    {
        $policy = LegalDocument::where('slug', LegalDocument::SLUG_KEBIJAKAN_PEMBAYARAN)->first();
        $this->assertNotNull($policy);
        $this->assertSame(LegalDocument::STATUS_DRAFT, $policy->status);
        $this->assertTrue($policy->hasUnfilledPlaceholders());

        $response = $this->get('/kebijakan-pembayaran');
        $response->assertStatus(404);

        $responseDirect = $this->get('/hukum/kebijakan-pembayaran');
        $responseDirect->assertStatus(404);
    }

    /**
     * 8. Kebijakan Pembayaran tidak dapat diterbitkan selama masih terdapat [ISI]
     */
    public function test_payment_policy_cannot_be_published_while_placeholders_exist(): void
    {
        $policy = LegalDocument::where('slug', LegalDocument::SLUG_KEBIJAKAN_PEMBAYARAN)->first();
        $this->assertNotNull($policy);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak dapat diterbitkan karena masih memuat placeholder [ISI]');

        $policy->status = LegalDocument::STATUS_PUBLISHED;
        $policy->save();
    }

    /**
     * 9. Kebijakan Pembayaran dapat diterbitkan dan diakses setelah semua [ISI] diisi
     */
    public function test_payment_policy_can_be_published_once_placeholders_are_filled(): void
    {
        $policy = LegalDocument::where('slug', LegalDocument::SLUG_KEBIJAKAN_PEMBAYARAN)->first();
        $this->assertNotNull($policy);

        // Ganti seluruh [ISI] dengan teks definitif
        $cleanContent = str_replace(
            ['[ISI] jam', 'Rp [ISI]', '[ISI: penuh/dikurangi biaya layanan]', '[ISI: penggantian peserta]', '[ISI] hari kerja', '[ISI]'],
            ['24 jam', 'Rp 15.000', 'dikurangi biaya layanan', 'Peserta dapat mengusulkan pengganti', '7 hari kerja', 'informasi'],
            $policy->content
        );

        $this->assertFalse(LegalDocument::textHasPlaceholders($cleanContent));

        $policy->content = $cleanContent;
        $policy->status = LegalDocument::STATUS_PUBLISHED;
        $policy->published_at = now();
        $policy->save();

        $response = $this->get('/kebijakan-pembayaran');
        $response->assertStatus(200);
        $response->assertSee('Kebijakan Pembayaran');
        $response->assertSee('24 jam');
        $response->assertSee('Rp 15.000');
    }

    /**
     * 10. Footer menampilkan profil organisasi, nomor SK dari pengaturan situs, dan menyembunyikan dokumen draft
     */
    public function test_footer_displays_organization_info_and_hides_draft_documents(): void
    {
        Setting::set('site_name', 'DPD JULEHA Kabupaten Brebes');
        Setting::set('sk_legalitas', 'AHU-0012345.AH.01.07.2024');
        Setting::set('whatsapp_number', '0816333601');
        Setting::set('admin_email', 'sekretariat@julehabrebes.web.id');

        $response = $this->get('/');
        $response->assertStatus(200);

        // Profil & SK
        $response->assertSee('DPD JULEHA Kabupaten Brebes');
        $response->assertSee('AHU-0012345.AH.01.07.2024');
        $response->assertSee('sekretariat@julehabrebes.web.id');
        $response->assertSee(route('layanan-biaya'));

        // Dokumen Draft tidak boleh tampil di tautan footer
        $response->assertDontSee('/kebijakan-pembayaran');
    }

    /**
     * 11. PaymentService menghitung biaya layanan pembayaran 3% di server (pembulatan ke atas, cap opsional)
     */
    public function test_payment_service_calculates_server_side_fee_and_breakdown(): void
    {
        Setting::set('payment_service_fee_percent', '3.00');
        Setting::set('payment_service_fee_cap', '');

        $service = app(PaymentService::class);

        // Bimtek Rp 500.000 -> 3% = Rp 15.000
        $this->assertSame(15000, $service->calculateServiceFee(500000));
        $this->assertSame('Biaya layanan pembayaran (3%)', $service->getServiceFeeLabel());

        // Angka tidak genap: Rp 555.555 -> 3% = 16.666,65 -> dibulatkan ke atas = 16.667
        $this->assertSame(16667, $service->calculateServiceFee(555555));

        // Gratis -> Biaya layanan 0
        $this->assertSame(0, $service->calculateServiceFee(0));

        // Uji Cap: Jika cap diatur Rp 20.000, maka untuk Rp 2.500.000 (3% = 75.000), biaya dipangkas ke 20.000
        Setting::set('payment_service_fee_cap', '20000');
        $this->assertSame(20000, $service->calculateServiceFee(2500000));

        // Breakdown detail
        Setting::set('payment_service_fee_cap', '');
        $event = Event::create([
            'title' => 'Bimtek Fiqih Sembelih',
            'slug' => 'bimtek-fiqih-breakdown',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 20,
            'fee' => 500000,
            'starts_at' => now()->addDays(5),
            'location' => 'Brebes',
        ]);

        $breakdown = $service->getPaymentBreakdown($event);
        $this->assertSame(500000, $breakdown['base_fee']);
        $this->assertSame(15000, $breakdown['service_fee']);
        $this->assertSame(515000, $breakdown['total']);
        $this->assertSame('Rp 515.000', $breakdown['formatted_total']);
    }

    /**
     * 12. Pendaftaran kegiatan memerlukan pernyataan kesiapan fisik & mental, serta mencatat statement_agreed & statement_agreed_at
     */
    public function test_enrollment_requires_statement_agreement_and_records_consent_timestamp(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
        ParticipantProfile::create([
            'user_id' => $user->id,
            'phone' => '081234567890',
            'full_name_ktp' => 'Budi Santoso',
            'nik' => '3329011002930005',
            'district' => 'Brebes',
            'village' => 'Brebes',
            'status' => 'calon_juleha',
            'consent' => true,
            'consent_at' => now(),
        ]);
        Consent::grantPurpose($user->id, Consent::PURPOSE_ACCOUNT_AND_ACTIVITY, '1.0');

        $event = Event::create([
            'title' => 'Bimtek Juleha Brebes 2026',
            'slug' => 'bimtek-juleha-2026',
            'type' => EventType::Bimtek,
            'status' => 'open',
            'quota' => 30,
            'fee' => 500000,
            'requirements' => 'Data diri (nama dan NIK) sesuai KTP; siap secara fisik dan mental.',
            'starts_at' => now()->addDays(12),
            'location' => 'Brebes',
        ]);

        // Form konfirmasi menampilkan syarat kegiatan
        $confirmResponse = $this->actingAs($user)->get(route('enrollment.create', $event->slug));
        $confirmResponse->assertStatus(200);
        $confirmResponse->assertSee('Data diri (nama dan NIK) sesuai KTP; siap secara fisik dan mental.');
        $confirmResponse->assertSee('Saya menyatakan data saya benar sesuai KTP dan saya siap secara fisik dan mental mengikuti kegiatan ini');

        // Mengirimkan tanpa mencentang pernyataan -> Ditolak validasi
        $invalidResponse = $this->actingAs($user)->post(route('enrollment.store', $event->slug), [
            'statement_agreed' => 0,
        ]);
        $invalidResponse->assertSessionHasErrors('statement_agreed');

        // Mengirimkan dengan mencentang pernyataan -> Berhasil
        $validResponse = $this->actingAs($user)->post(route('enrollment.store', $event->slug), [
            'statement_agreed' => 1,
        ]);
        $validResponse->assertRedirect(route('dashboard'));

        $enrollment = Enrollment::where('user_id', $user->id)->where('event_id', $event->id)->first();
        $this->assertNotNull($enrollment);
        $this->assertTrue($enrollment->statement_agreed);
        $this->assertNotNull($enrollment->statement_agreed_at);
        $this->assertSame(EnrollmentStatus::Menunggu, $enrollment->status);
    }
}

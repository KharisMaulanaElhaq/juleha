<?php

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_header_has_compact_accessible_structure_and_consistent_labels(): void
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        $xpath = $this->makeXPath($response->getContent());

        // Logo ke beranda dengan aria-label="Beranda", tanpa item teks menu "Beranda"
        $brandLinks = $xpath->query('//nav[@id="navbar"]//a[@aria-label="Beranda"]');
        $this->assertGreaterThanOrEqual(1, $brandLinks->length);
        $this->assertSame(route('home'), $brandLinks->item(0)->getAttribute('href'));

        $berandaMenuItems = $xpath->query('//nav[@id="navbar"]//a[normalize-space(.)="Beranda"]');
        $this->assertSame(0, $berandaMenuItems->length);

        // 3 pemicu dropdown aksesibel (Tentang, Program, Informasi) + 1 tautan Kontak
        foreach (['tentang' => 'Tentang', 'program' => 'Program', 'informasi' => 'Informasi'] as $key => $label) {
            $triggerNodes = $xpath->query("//button[@id='nav-trigger-{$key}']");
            $this->assertSame(1, $triggerNodes->length, "Trigger dropdown {$label} harus ada.");

            $trigger = $triggerNodes->item(0);
            $this->assertSame('false', $trigger->getAttribute('aria-expanded'));
            $this->assertSame("nav-menu-{$key}", $trigger->getAttribute('aria-controls'));
            $this->assertSame(1, $xpath->query("//div[@id='nav-menu-{$key}']")->length);
        }

        // Istilah konsisten: "Masuk" (bukan "Portal Peserta") dan "Jadwal Kegiatan"
        $response->assertDontSee('Portal Peserta');
        $response->assertDontSee('Lihat Jadwal Kegiatan');
        $response->assertDontSee('Daftar Bimtek Sekarang');

        $loginLinks = $xpath->query('//nav[@id="navbar"]//a[contains(normalize-space(.), "Masuk")]');
        $this->assertGreaterThanOrEqual(1, $loginLinks->length);
        $this->assertSame(route('login'), $loginLinks->item(0)->getAttribute('href'));

        $ctaLinks = $xpath->query('//nav[@id="navbar"]//a[contains(normalize-space(.), "Jadwal Kegiatan")]');
        $this->assertGreaterThanOrEqual(1, $ctaLinks->length);
        $this->assertSame(route('bimtek.index'), $ctaLinks->item(0)->getAttribute('href'));

        // Hero beranda: 1 tombol utama Jadwal Kegiatan & 1 tautan sekunder Pelajari Program
        $heroPrimary = $xpath->query('//section[@id="beranda"]//a[contains(normalize-space(.), "Jadwal Kegiatan")]');
        $heroSecondary = $xpath->query('//section[@id="beranda"]//a[contains(normalize-space(.), "Pelajari Program")]');
        $this->assertSame(1, $heroPrimary->length);
        $this->assertSame(1, $heroSecondary->length);

        // Halaman tujuan /bimtek memakai judul utama "Jadwal Kegiatan"
        $bimtekPage = $this->get(route('bimtek.index'));
        $bimtekPage->assertOk();
        $bimtekXPath = $this->makeXPath($bimtekPage->getContent());
        $h1 = $bimtekXPath->query('//h1[normalize-space(.)="Jadwal Kegiatan"]');
        $this->assertSame(1, $h1->length);
    }

    public function test_header_auth_link_points_participant_to_dashboard_and_admin_to_admin_panel(): void
    {
        $participant = User::factory()->create(['role' => User::ROLE_PARTICIPANT]);
        $participantResponse = $this->actingAs($participant)->get(route('home'));
        $participantResponse->assertOk();

        $participantXPath = $this->makeXPath($participantResponse->getContent());
        $participantLinks = $participantXPath->query('//nav[@id="navbar"]//a[contains(normalize-space(.), "Dashboard")]');
        $this->assertGreaterThanOrEqual(1, $participantLinks->length);
        $this->assertSame(route('dashboard'), $participantLinks->item(0)->getAttribute('href'));

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_KEGIATAN]);
        $adminResponse = $this->actingAs($admin)->get(route('home'));
        $adminResponse->assertOk();

        $adminXPath = $this->makeXPath($adminResponse->getContent());
        $adminLinks = $adminXPath->query('//nav[@id="navbar"]//a[contains(normalize-space(.), "Dashboard")]');
        $this->assertGreaterThanOrEqual(1, $adminLinks->length);
        $this->assertSame(url('/admin'), $adminLinks->item(0)->getAttribute('href'));
    }

    public function test_dropdown_parent_group_is_marked_active_when_child_route_is_visited(): void
    {
        $cases = [
            '/pengurus' => 'nav-trigger-tentang',
            '/layanan-dan-biaya' => 'nav-trigger-program',
            '/faq' => 'nav-trigger-informasi',
        ];

        foreach ($cases as $url => $triggerId) {
            $response = $this->get($url);
            $response->assertOk();

            $xpath = $this->makeXPath($response->getContent());
            $trigger = $xpath->query("//button[@id='{$triggerId}']")->item(0);
            $this->assertNotNull($trigger);
            $this->assertStringContainsString('is-active', $trigger->getAttribute('class'));
        }
    }

    public function test_topbar_renders_exclusively_from_site_settings_without_permanent_text(): void
    {
        Setting::set('whatsapp_number', '');
        Setting::set('admin_email', '');
        Setting::set('office_hours', '');

        $emptyResponse = $this->get(route('home'));
        $emptyResponse->assertOk();

        $emptyXPath = $this->makeXPath($emptyResponse->getContent());
        $this->assertSame(0, $emptyXPath->query('//div[contains(@class, "topbar")]')->length);

        Setting::set('whatsapp_number', '0816333601');
        Setting::set('admin_email', 'kontak@julehabrebes.web.id');
        Setting::set('office_hours', 'Senin - Jumat 08.00 - 16.00 WIB');

        $filledResponse = $this->get(route('home'));
        $filledResponse->assertOk();
        $filledXPath = $this->makeXPath($filledResponse->getContent());
        $topbar = $filledXPath->query('//div[contains(@class, "topbar")]')->item(0);
        $this->assertNotNull($topbar);
        $this->assertStringContainsString('0816-333-601', $topbar->textContent);
        $this->assertStringContainsString('kontak@julehabrebes.web.id', $topbar->textContent);
        $this->assertStringContainsString('Senin - Jumat 08.00 - 16.00 WIB', $topbar->textContent);
    }

    public function test_footer_has_four_columns_hides_draft_legal_docs_and_preserves_attribution(): void
    {
        Setting::set('site_name', 'DPD JULEHA Kabupaten Brebes');
        Setting::set('office_address', 'Jl. Taman Siswa No. 28 Brebes');
        Setting::set('sk_legalitas', 'AHU-0000118.AH.01.07.TAHUN 2019');

        // Pastikan dokumen tertentu terbit dan lainnya berstatus draft
        LegalDocument::where('slug', LegalDocument::SLUG_PENYIMPANAN_PERANGKAT)->update([
            'status' => LegalDocument::STATUS_PUBLISHED,
        ]);
        LegalDocument::where('slug', LegalDocument::SLUG_DISCLAIMER)->update([
            'status' => LegalDocument::STATUS_DRAFT,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();

        $xpath = $this->makeXPath($response->getContent());

        foreach (['Organisasi', 'Layanan', 'Bantuan', 'Hukum'] as $colHeading) {
            $headingNodes = $xpath->query("//footer//h4[contains(normalize-space(.), '{$colHeading}')]");
            $this->assertSame(1, $headingNodes->length, "Kolom footer {$colHeading} harus tampil.");
        }

        // Dokumen draft disembunyikan dari footer
        $this->assertSame(0, $xpath->query('//footer//a[contains(@href, "/disclaimer")]')->length);
        $this->assertSame(0, $xpath->query('//footer//a[contains(@href, "/kebijakan-pembayaran")]')->length);

        // Dokumen terbit tetap tampil
        $this->assertSame(1, $xpath->query('//footer//a[contains(@href, "/kebijakan-privasi")]')->length);
        $this->assertSame(1, $xpath->query('//footer//a[contains(normalize-space(.), "Penyimpanan di Perangkat")]')->length);
        $this->assertSame(1, $xpath->query('//footer//a[contains(normalize-space(.), "Verifikasi Sertifikat")]')->length);
        $this->assertSame(1, $xpath->query('//footer//a[contains(normalize-space(.), "Hak atas Data")]')->length);

        // Kredit template & data organisasi tetap ada
        $response->assertSee('K29Solutions');
        $response->assertSee('ThemeWagon');
        $response->assertSee('Jl. Taman Siswa No. 28 Brebes');
        $response->assertSee('AHU-0000118.AH.01.07.TAHUN 2019');
    }

    public function test_all_internal_header_and_footer_links_resolve_without_404(): void
    {
        $home = $this->get(route('home'));
        $home->assertOk();

        $xpath = $this->makeXPath($home->getContent());
        $linkNodes = $xpath->query('//nav[@id="navbar"]//a[@href] | //footer//a[@href]');

        $internalPaths = [];
        $appHost = parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost';

        foreach ($linkNodes as $node) {
            $href = trim($node->getAttribute('href'));
            if ($href === '' || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, '#')) {
                continue;
            }

            $parsed = parse_url($href);
            $host = $parsed['host'] ?? null;
            if ($host !== null && ! in_array($host, [$appHost, 'localhost', '127.0.0.1'], true)) {
                continue;
            }

            $path = $parsed['path'] ?? '/';
            $internalPaths[$path] = true;
        }

        $this->assertNotEmpty($internalPaths);

        foreach (array_keys($internalPaths) as $path) {
            $res = $this->get($path);
            $this->assertSame(200, $res->getStatusCode(), "Tautan navigasi [{$path}] mengembalikan status {$res->getStatusCode()}.");
        }
    }

    private function makeXPath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }
}

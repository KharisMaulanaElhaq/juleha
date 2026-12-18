<?php

namespace App\Filament\Pages;

use App\Models\LegalDocument;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ManageSettings extends Page implements HasForms
{
    use HasUnsavedDataChangesAlert;
    use InteractsWithForms;

    protected static ?string $title = 'Pengaturan Situs';

    protected static ?string $navigationLabel = 'Pengaturan Situs';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        // Hanya Super Admin yang berhak melihat dan mengubah pengaturan situs
        return $user && $user->role === 'super_admin';
    }

    /**
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        return array_map(
            fn (NavigationItem $item): NavigationItem => $item->isActiveWhen(
                fn (): bool => request()->routeIs(static::getNavigationItemActiveRoutePattern())
                    && request()->query('tab') !== 'pengaturan-pembayaran'
            ),
            parent::getNavigationItems(),
        );
    }

    public function mount(): void
    {
        $allSettings = Setting::all()->pluck('value', 'key')->toArray();

        // 1. Ekstraksi nomor WhatsApp (deteksi jika ada dua nomor tersambung)
        $rawWa = $allSettings['whatsapp_number'] ?? '082324448886';
        $secondaryWa = $allSettings['whatsapp_secondary'] ?? '';

        if (str_contains($rawWa, '-')) {
            $parts = explode('-', $rawWa, 2);
            $rawWa = trim($parts[0]);
            if (empty($secondaryWa)) {
                $secondaryWa = trim($parts[1]);
            }
        }

        // Tampilkan format ramah admin (08...)
        $primaryPhoneDisplay = $this->formatPhoneForDisplay($rawWa);
        $secondaryPhoneDisplay = $this->formatPhoneForDisplay($secondaryWa);

        // 2. Ekstraksi Misi (bisa dari format array JSON atau string baris-per-baris lama)
        $rawMission = $allSettings['mission'] ?? '';
        $missionItems = [];

        if (! empty($rawMission)) {
            $decoded = json_decode($rawMission, true);
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (is_array($item) && isset($item['point'])) {
                        $missionItems[] = ['point' => $item['point']];
                    } elseif (is_string($item) && filled(trim($item))) {
                        $missionItems[] = ['point' => trim($item)];
                    }
                }
            } else {
                // Format teks lama dengan baris baru
                $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $rawMission));
                foreach ($lines as $line) {
                    $cleaned = trim(ltrim($line, "*-•0123456789. \t"));
                    if (filled($cleaned)) {
                        $missionItems[] = ['point' => $cleaned];
                    }
                }
            }
        }

        if (empty($missionItems)) {
            $missionItems = [
                ['point' => 'Membina dan mengedukasi juru sembelih tentang fiqih penyembelihan syar’i Madzhab Syafi’i dan fatwa MUI.'],
                ['point' => 'Menerapkan kaidah kesejahteraan hewan (animal welfare) dan higienitas penanganan daging.'],
                ['point' => 'Menyelenggarakan bimbingan teknis dan fasilitasi uji kompetensi bersertifikat BNSP.'],
                ['point' => 'Membangun sinergi dengan panitia kurban masjid, Rumah Pemotongan Hewan (RPH), dan dinas terkait.'],
            ];
        }

        $this->form->fill([
            'site_name' => $allSettings['site_name'] ?? 'DPD JULEHA Kabupaten Brebes',
            'whatsapp_number' => $primaryPhoneDisplay,
            'whatsapp_secondary' => $secondaryPhoneDisplay,
            'admin_email' => $allSettings['admin_email'] ?? 'dpdjulehabrebesofficial@gmail.com',
            'sk_legalitas' => $allSettings['sk_legalitas'] ?? 'AHU-0000118.AH.01.07.TAHUN 2019',
            'office_hours' => $allSettings['office_hours'] ?? 'Senin – Jumat, 08.00 – 15.00 WIB',
            'office_address' => trim($allSettings['office_address'] ?? 'Jalan Kaliluwih, Wanasari, Brebes, Jawa Tengah'),

            'vision' => $allSettings['vision'] ?? 'Terwujudnya tata kelola dan juru sembelih halal yang profesional, kompeten, dan beradab di Kabupaten Brebes.',
            'mission' => $missionItems,

            'counter_juleha' => (string) ($allSettings['counter_juleha'] ?? '250'),
            'counter_bimtek' => (string) ($allSettings['counter_bimtek'] ?? '12'),
            'counter_districts' => (string) ($allSettings['counter_districts'] ?? '17'),
            'counter_rph' => (string) ($allSettings['counter_rph'] ?? '8'),

            'social_instagram' => $allSettings['social_instagram'] ?? 'https://instagram.com/julehabrebes',
            'social_facebook' => $allSettings['social_facebook'] ?? 'https://facebook.com/julehabrebes',
            'social_youtube' => $allSettings['social_youtube'] ?? '',
            'social_tiktok' => $allSettings['social_tiktok'] ?? '',

            'allow_email_registration' => ($allSettings['allow_email_registration'] ?? '0') === '1',

            'board_period' => $allSettings['board_period'] ?? '2024-2029',
            'board_sk_note' => $allSettings['board_sk_note'] ?? '',

            'cert_issuer_name' => $allSettings['cert_issuer_name'] ?? 'LSP Pertanian RI',
            'cert_issuer_license' => $allSettings['cert_issuer_license'] ?? '',
            'cert_validity_years' => (string) ($allSettings['cert_validity_years'] ?? '3'),
            'cert_form_note' => $allSettings['cert_form_note'] ?? 'digital',
            'cert_reminder_enabled' => ($allSettings['cert_reminder_enabled'] ?? '1') === '1',
            'cert_record_retention_years' => (string) ($allSettings['cert_record_retention_years'] ?? ''),

            'legal_entity_name' => $allSettings['legal_entity_name'] ?? 'Dewan Pengurus Daerah Juru Sembelih Halal Kabupaten Brebes',
            'legal_sk_date' => $allSettings['legal_sk_date'] ?? '2019-01-15',
            'legal_npwp' => $allSettings['legal_npwp'] ?? '',
            'legal_show_npwp' => ($allSettings['legal_show_npwp'] ?? '0') === '1',
            'legal_show_in_about' => ($allSettings['legal_show_in_about'] ?? '1') === '1',
            'legal_documents_list' => ! empty($allSettings['legal_documents_list']) && is_array(json_decode($allSettings['legal_documents_list'], true)) ? json_decode($allSettings['legal_documents_list'], true) : [],

            'privacy_request_sla_days' => (string) ($allSettings['privacy_request_sla_days'] ?? '3'),
            'privacy_officer_name' => $allSettings['privacy_officer_name'] ?? '',
            'privacy_contact_email' => $allSettings['privacy_contact_email'] ?? '',

            'midtrans_enabled' => ($allSettings['midtrans_enabled'] ?? '0') === '1',
            'payment_expiry_hours' => (string) ($allSettings['payment_expiry_hours'] ?? '24'),
            'payment_service_fee' => (string) ($allSettings['payment_service_fee'] ?? ''),
            'payment_auto_accept' => false,
            'payment_service_fee_percent' => (string) ($allSettings['payment_service_fee_percent'] ?? '3.00'),
            'payment_service_fee_cap' => (string) ($allSettings['payment_service_fee_cap'] ?? ''),

            'refund_cutoff_days' => (string) ($allSettings['refund_cutoff_days'] ?? '7'),
            'refund_service_fee_refundable' => ($allSettings['refund_service_fee_refundable'] ?? '0') === '1',
            'refund_sla_days' => (string) ($allSettings['refund_sla_days'] ?? '7-14 hari kerja'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan Situs DPD JULEHA')
                    ->persistTab()
                    ->persistTabInQueryString('tab')
                    ->id('settings-tabs')
                    ->tabs([
                        // Tab 1: Kontak & Sekretariat
                        Tab::make('Kontak & Sekretariat')
                            ->icon('heroicon-o-building-office-2')
                            ->schema([
                                Section::make('Identitas Organisasi & Kontak')
                                    ->description('Informasi utama yang digunakan untuk identitas situs, komunikasi WhatsApp pendaftar, dan alamat resmi.')
                                    ->icon('heroicon-o-identification')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('site_name')
                                            ->label('Nama Organisasi / Situs')
                                            ->required()
                                            ->placeholder('Contoh: DPD JULEHA Kabupaten Brebes')
                                            ->helperText('Nama resmi yang tampil di header publik dan judul halaman.')
                                            ->columnSpan(2),

                                        TextInput::make('whatsapp_number')
                                            ->label('WhatsApp Admin Utama (Wajib)')
                                            ->required()
                                            ->tel()
                                            ->placeholder('Contoh: 082324448886')
                                            ->helperText('Nomor WhatsApp resmi untuk tombol konsultasi dan link wa.me.')
                                            ->rules(['regex:/^[0-9+\s\-]+$/'])
                                            ->columnSpan(1),

                                        TextInput::make('whatsapp_secondary')
                                            ->label('WhatsApp Cadangan (Opsional)')
                                            ->tel()
                                            ->placeholder('Contoh: 0816333601')
                                            ->helperText('Nomor cadangan pengurus jika admin utama sedang berhalangan.')
                                            ->rules(['nullable', 'regex:/^[0-9+\s\-]+$/'])
                                            ->columnSpan(1),

                                        TextInput::make('admin_email')
                                            ->label('Email Notifikasi & Korespondensi')
                                            ->email()
                                            ->required()
                                            ->placeholder('Contoh: dpdjulehabrebesofficial@gmail.com')
                                            ->helperText('Email untuk menerima pemberitahuan pendaftaran baru.')
                                            ->columnSpan(1),

                                        TextInput::make('sk_legalitas')
                                            ->label('Dasar Hukum & Nomor SK')
                                            ->placeholder('Contoh: AHU-0000118.AH.01.07.TAHUN 2019')
                                            ->helperText('Nomor SK Kemenkumham atau SK Pengukuhan DPD JULEHA Brebes.')
                                            ->columnSpan(1),

                                        TextInput::make('office_hours')
                                            ->label('Hari & Jam Layanan Sekretariat')
                                            ->placeholder('Contoh: Senin – Jumat, 08.00 – 15.00 WIB')
                                            ->helperText('Jadwal pelayanan sekretariat yang ditampilkan pada top bar dan halaman kontak.')
                                            ->columnSpan(2),

                                        Textarea::make('office_address')
                                            ->label('Alamat Sekretariat Lengkap')
                                            ->rows(3)
                                            ->placeholder('Contoh: Jalan Kaliluwih, Wanasari, Kabupaten Brebes, Jawa Tengah 52252')
                                            ->helperText('Alamat lengkap kantor sekretariat yang dicantumkan pada halaman kontak dan footer.')
                                            ->columnSpan(2),
                                    ]),
                            ]),

                        // Tab 2: Profil & Visi-Misi
                        Tab::make('Profil & Visi-Misi')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Visi Organisasi')
                                    ->description('Cita-cita luhur dan panduan arah masa depan DPD JULEHA Kabupaten Brebes.')
                                    ->icon('heroicon-o-eye')
                                    ->schema([
                                        Textarea::make('vision')
                                            ->label('Rumusan Visi')
                                            ->required()
                                            ->rows(3)
                                            ->placeholder('Tuliskan visi resmi organisasi...')
                                            ->helperText('Ditampilkan pada halaman Tentang Kami dan profil organisasi.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Poin-poin Misi Organisasi')
                                    ->description('Kelola poin misi secara terstruktur. Anda dapat menambah, menghapus, atau mengurutkan poin misi.')
                                    ->icon('heroicon-o-list-bullet')
                                    ->schema([
                                        Repeater::make('mission')
                                            ->label('Daftar Poin Misi')
                                            ->addActionLabel('+ Tambah Poin Misi')
                                            ->reorderable()
                                            ->cloneable(false)
                                            ->defaultItems(4)
                                            ->schema([
                                                TextInput::make('point')
                                                    ->label('Poin Misi')
                                                    ->placeholder('Contoh: Mengedukasi juru sembelih tentang fiqih syar’i...')
                                                    ->required()
                                                    ->columnSpanFull(),
                                            ])
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Masa Bakti & SK Kepengurusan')
                                    ->description('Informasi periode kepengurusan resmi yang ditampilkan pada halaman Struktur Pengurus.')
                                    ->icon('heroicon-o-calendar-days')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('board_period')
                                            ->label('Masa Bakti Kepengurusan')
                                            ->required()
                                            ->placeholder('Contoh: 2024-2029')
                                            ->helperText('Ditampilkan sebagai subjudul di halaman Struktur Pengurus: "Masa bakti 2024-2029".')
                                            ->columnSpan(1),

                                        TextInput::make('board_sk_note')
                                            ->label('Catatan SK Penetapan (Opsional)')
                                            ->placeholder('Contoh: Surat Keputusan DPP JULEHA Indonesia No. 012/SK/DPP/2024')
                                            ->helperText('Nomor atau tanggal SK penetapan kepengurusan. Ditampilkan di bawah daftar jika diisi.')
                                            ->columnSpan(1),
                                    ]),
                            ]),

                        // Tab 3: Statistik Beranda
                        Tab::make('Statistik Beranda')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                Section::make('Angka Counter Beranda')
                                    ->description('Angka capaian yang ditampilkan dengan efek animasi counter pada halaman beranda publik.')
                                    ->icon('heroicon-o-presentation-chart-line')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('counter_juleha')
                                            ->label('Juleha Bersertifikat')
                                            ->numeric()
                                            ->required()
                                            ->placeholder('250')
                                            ->helperText('Jumlah juru sembelih yang telah terbina / bersertifikat.')
                                            ->columnSpan(1),

                                        TextInput::make('counter_bimtek')
                                            ->label('Angkatan Bimtek')
                                            ->numeric()
                                            ->required()
                                            ->placeholder('12')
                                            ->helperText('Jumlah angkatan bimbingan teknis yang telah selesai.')
                                            ->columnSpan(1),

                                        TextInput::make('counter_districts')
                                            ->label('Kecamatan Terjangkau')
                                            ->numeric()
                                            ->required()
                                            ->placeholder('17')
                                            ->helperText('Jumlah kecamatan jangkauan di Brebes (maksimal 17).')
                                            ->columnSpan(1),

                                        TextInput::make('counter_rph')
                                            ->label('Mitra RPH / TPH')
                                            ->numeric()
                                            ->required()
                                            ->placeholder('8')
                                            ->helperText('Jumlah mitra Rumah Pemotongan / Tempat Pemotongan Hewan.')
                                            ->columnSpan(1),
                                    ]),
                            ]),

                        // Tab 4: Media Sosial
                        Tab::make('Media Sosial')
                            ->icon('heroicon-o-share')
                            ->schema([
                                Section::make('Tautan Akun Resmi Media Sosial')
                                    ->description('Tautan media sosial resmi DPD JULEHA Brebes yang ditampilkan di footer situs.')
                                    ->icon('heroicon-o-globe-alt')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('social_instagram')
                                            ->label('Instagram URL')
                                            ->url()
                                            ->placeholder('https://instagram.com/dpdjulehabrebes')
                                            ->helperText('URL profil Instagram resmi.')
                                            ->columnSpan(1),

                                        TextInput::make('social_facebook')
                                            ->label('Facebook URL')
                                            ->url()
                                            ->placeholder('https://facebook.com/dpdjulehabrebes')
                                            ->helperText('URL halaman / akun Facebook resmi.')
                                            ->columnSpan(1),

                                        TextInput::make('social_youtube')
                                            ->label('YouTube URL')
                                            ->url()
                                            ->placeholder('https://youtube.com/@julehabrebes')
                                            ->helperText('URL kanal YouTube resmi.')
                                            ->columnSpan(1),

                                        TextInput::make('social_tiktok')
                                            ->label('TikTok URL')
                                            ->url()
                                            ->placeholder('https://tiktok.com/@julehabrebes')
                                            ->helperText('URL akun TikTok resmi.')
                                            ->columnSpan(1),
                                    ]),
                            ]),

                        // Tab 5: Portal Peserta
                        Tab::make('Portal Peserta')
                            ->icon('heroicon-o-user-circle')
                            ->schema([
                                Section::make('Autentikasi & Pendaftaran Peserta')
                                    ->description('Pengaturan akses pendaftaran dan masuk ke Portal Peserta DPD JULEHA Brebes.')
                                    ->icon('heroicon-o-shield-check')
                                    ->schema([
                                        Toggle::make('allow_email_registration')
                                            ->label('Izinkan daftar dengan email dan password sebagai cadangan')
                                            ->helperText('Secara bawaan nonaktif (peserta wajib mendaftar via Google). Jika diaktifkan, formulir pendaftaran dengan email dan password biasa akan ditampilkan di portal peserta.')
                                            ->default(false),
                                    ]),
                            ]),

                        // Tab 6: Sertifikasi BNSP
                        Tab::make('Sertifikasi')
                            ->icon('heroicon-o-academic-cap')
                            ->schema([
                                Section::make('Pengaturan Sertifikasi Kompetensi BNSP')
                                    ->description('Informasi lembaga sertifikasi, lisensi, dan masa berlaku sertifikat yang digunakan pada halaman program dan dokumen persetujuan data.')
                                    ->icon('heroicon-o-document-check')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('cert_issuer_name')
                                            ->label('Nama Lembaga Penerbit Sertifikat (LSP)')
                                            ->required()
                                            ->placeholder('LSP Pertanian RI')
                                            ->helperText('Tulis nama resmi sesuai dokumen lisensi.')
                                            ->columnSpan(1),

                                        TextInput::make('cert_issuer_license')
                                            ->label('Nomor Lisensi LSP (Opsional)')
                                            ->placeholder('Contoh: BNSP-LSP-xxx-ID')
                                            ->helperText('Nomor lisensi resmi LSP dari BNSP. Tampil hanya jika diisi.')
                                            ->columnSpan(1),

                                        TextInput::make('cert_validity_years')
                                            ->label('Masa Berlaku Sertifikat (Tahun)')
                                            ->numeric()
                                            ->required()
                                            ->default(3)
                                            ->helperText('Masa berlaku sertifikat kompetensi BNSP dalam hitungan tahun (default 3 tahun).')
                                            ->columnSpan(1),

                                        TextInput::make('cert_form_note')
                                            ->label('Bentuk / Format Sertifikat (Opsional)')
                                            ->placeholder('digital')
                                            ->helperText('Bentuk terbitan sertifikat (contoh: digital).')
                                            ->columnSpan(1),

                                        Toggle::make('cert_reminder_enabled')
                                            ->label('Aktifkan Pengingat Masa Berlaku Otomatis')
                                            ->helperText('Kirim email pengingat kepada peserta pada 180, 90, 30 hari sebelum masa berlaku habis dan saat kedaluwarsa.')
                                            ->default(true)
                                            ->columnSpanFull(),

                                        TextInput::make('cert_record_retention_years')
                                            ->label('Masa Retensi Catatan Minimal Setelah Kedaluwarsa (Tahun)')
                                            ->numeric()
                                            ->minValue(1)
                                            ->placeholder('Kosongkan jika belum ditetapkan')
                                            ->helperText('Berapa tahun catatan minimal sertifikat dipertahankan setelah tanggal masa berlaku berakhir. Kosongkan jika belum ditetapkan (kebijakan masa retensi diputuskan oleh Pengurus DPD bersama LSP penerbit). Selama kosong, sistem tidak akan menghapus catatan sertifikat apa pun secara otomatis.')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // Tab 7: Legalitas Organisasi
                        Tab::make('Legalitas')
                            ->icon('heroicon-o-scale')
                            ->schema([
                                Section::make('Legalitas & Badan Hukum Organisasi')
                                    ->description('Data resmi badan hukum DPD JULEHA Brebes yang ditampilkan secara transparan pada profil organisasi.')
                                    ->icon('heroicon-o-building-library')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('legal_entity_name')
                                            ->label('Nama Badan Hukum Resmi')
                                            ->placeholder('Contoh: Dewan Pengurus Daerah Juru Sembelih Halal Kabupaten Brebes')
                                            ->helperText('Nama resmi organisasi yang terdaftar pada Kemenkumham atau SK Pengukuhan.')
                                            ->columnSpan(2),

                                        TextInput::make('sk_legalitas')
                                            ->label('Nomor SK Kemenkumham / Pengukuhan')
                                            ->placeholder('AHU-0000118.AH.01.07.TAHUN 2019')
                                            ->helperText('Nomor SK resmi organisasi (terhubung langsung dengan data SK di pengaturan umum). PENTING: Pastikan nomor SK tidak memuat data pribadi perorangan seperti NIK atau alamat pribadi pengurus.')
                                            ->columnSpan(1),

                                        TextInput::make('legal_sk_date')
                                            ->label('Tanggal Penetapan SK')
                                            ->placeholder('Contoh: 15 Januari 2019')
                                            ->helperText('Tanggal penetapan SK resmi organisasi.')
                                            ->columnSpan(1),

                                        TextInput::make('legal_npwp')
                                            ->label('NPWP Organisasi (Opsional)')
                                            ->placeholder('Contoh: 00.000.000.0-000.000')
                                            ->helperText('Nomor Pokok Wajib Pajak atas nama badan hukum organisasi.')
                                            ->columnSpan(1),

                                        Toggle::make('legal_show_npwp')
                                            ->label('Tampilkan NPWP di Halaman Publik')
                                            ->helperText('Secara bawaan tidak ditampilkan demi pertimbangan keamanan.')
                                            ->default(false)
                                            ->columnSpan(1),

                                        Toggle::make('legal_show_in_about')
                                            ->label('Tampilkan Bagian Legalitas di Halaman Tentang Kami (/tentang)')
                                            ->helperText('Hanya akan tampil di /tentang jika opsi ini aktif dan data legalitas terisi.')
                                            ->default(true)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Berkas Dokumen Legalitas (PDF)')
                                    ->description('Kelola salinan dokumen legalitas organisasi. PENTING: Sebelum mengunggah atau menampilkan dokumen ke publik, pastikan dokumen telah disanitasi dan TIDAK memuat data pribadi perorangan (seperti NIK, foto KTP, atau alamat rumah pribadi).')
                                    ->icon('heroicon-o-document-arrow-up')
                                    ->schema([
                                        Repeater::make('legal_documents_list')
                                            ->label('Daftar Berkas Legalitas')
                                            ->addActionLabel('+ Tambah Berkas Legalitas')
                                            ->schema([
                                                TextInput::make('title')
                                                    ->label('Nama / Judul Dokumen')
                                                    ->placeholder('Contoh: SK Kemenkumham Pendirian JULEHA')
                                                    ->required()
                                                    ->columnSpan(2),

                                                TextInput::make('file_url')
                                                    ->label('Tautan / Lokasi Berkas PDF')
                                                    ->placeholder('Contoh: /assets/docs/sk-kemenkumham.pdf')
                                                    ->helperText('Salinan berkas PDF dokumen legalitas.')
                                                    ->columnSpan(2),

                                                Toggle::make('is_public')
                                                    ->label('Tampilkan Tautan Unduh di Halaman Publik')
                                                    ->helperText('Bawaan tidak tampil (privat). Hanya aktifkan jika dokumen aman untuk konsumsi publik tanpa data pribadi.')
                                                    ->default(false)
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(4)
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // Tab 8: Privasi & Hak Data
                        Tab::make('Privasi & Hak Data')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Section::make('Pengaturan Layanan Hak Subjek Data (UU PDP)')
                                    ->description('Konfigurasi batas waktu penanganan (SLA) dan kontak petugas pelindungan data pribadi.')
                                    ->icon('heroicon-o-clock')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('privacy_request_sla_days')
                                            ->label('Batas Waktu Penanganan Permintaan Data (Hari Kalender)')
                                            ->numeric()
                                            ->required()
                                            ->default(3)
                                            ->helperText('Bawaan 3 hari kalender sampai pengurus atau penasihat hukum menetapkan nilai resmi organisasi.')
                                            ->columnSpan(1),

                                        TextInput::make('privacy_officer_name')
                                            ->label('Nama Petugas Kepatuhan Privasi (Opsional)')
                                            ->placeholder('Contoh: Tim Sekretariat & Kepatuhan Data')
                                            ->helperText('Kosongkan untuk menampilkan nama sekretariat secara umum.')
                                            ->columnSpan(1),

                                        TextInput::make('privacy_contact_email')
                                            ->label('Email Khusus Pengaduan Privasi (Opsional)')
                                            ->email()
                                            ->placeholder('Contoh: privasi@julehabrebes.org')
                                            ->helperText('Kosongkan untuk menggunakan email resmi sekretariat (admin_email).')
                                            ->columnSpan(2),
                                    ]),
                            ]),

                        // Tab 9: Pengaturan Pembayaran
                        Tab::make('Pengaturan Pembayaran')
                            ->id('pengaturan-pembayaran')
                            ->key('pengaturan-pembayaran')
                            ->icon('heroicon-o-credit-card')
                            ->schema([
                                Placeholder::make('sandbox_mode_badge')
                                    ->hidden(fn () => config('services.midtrans.env') !== 'sandbox')
                                    ->content(new HtmlString('
                                        <div class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-700/50 p-4 text-xs text-amber-900 dark:text-amber-200 flex items-start gap-3">
                                            <div class="shrink-0 font-bold uppercase tracking-wide bg-amber-200 dark:bg-amber-800 text-amber-900 dark:text-amber-100 px-2.5 py-1 rounded-md text-[11px]">
                                                MODE UJI (Sandbox), tidak ada uang sungguhan
                                            </div>
                                            <p class="mt-0.5">
                                                Gerbang pembayaran saat ini beroperasi pada lingkungan Sandbox Midtrans. Transaksi pendaftaran menggunakan kartu atau VA simulator, tanpa mutasi uang sungguhan. Penanda ini otomatis disembunyikan di lingkungan produksi.
                                            </p>
                                        </div>
                                    '))
                                    ->columnSpanFull(),

                                Placeholder::make('payment_compliance_warnings')
                                    ->content(function () {
                                        $warnings = [];

                                        // Check Kebijakan Pembayaran status & content
                                        $paymentDoc = LegalDocument::where('slug', 'kebijakan-pembayaran')->first();
                                        if (! $paymentDoc || $paymentDoc->status !== LegalDocument::STATUS_PUBLISHED) {
                                            $warnings[] = 'Dokumen <strong>Kebijakan Pembayaran</strong> belum diterbitkan ke publik. Calon peserta tidak dapat membaca ketentuan pengembalian dana resmi.';
                                        } elseif (str_contains($paymentDoc->body ?? '', '[ISI]') || str_contains($paymentDoc->summary ?? '', '[ISI]')) {
                                            $warnings[] = 'Dokumen <strong>Kebijakan Pembayaran</strong> masih memuat penanda draf <code>[ISI]</code> yang belum dilengkapi pengurus.';
                                        }

                                        // Check midtrans_enabled without service fee
                                        $isEnabled = Setting::get('midtrans_enabled', '0') === '1';
                                        $feeFixed = Setting::get('payment_service_fee', '');
                                        $feePercent = Setting::get('payment_service_fee_percent', '');
                                        if ($isEnabled && blank($feeFixed) && (blank($feePercent) || floatval($feePercent) <= 0)) {
                                            $warnings[] = 'Gerbang pembayaran online (Midtrans) diaktifkan tanpa konfigurasi <strong>Biaya Layanan Pembayaran</strong>. Sesuai Keputusan Pengurus, biaya gerbang pembayaran wajib ditanggung peserta.';
                                        }

                                        if (empty($warnings)) {
                                            return new HtmlString('');
                                        }

                                        $html = '<div class="rounded-xl border border-rose-300 bg-rose-50 dark:bg-rose-950/40 dark:border-rose-700/50 p-4 text-xs text-rose-900 dark:text-rose-200 space-y-1.5">';
                                        $html .= '<div class="font-bold flex items-center gap-2 text-rose-800 dark:text-rose-300">⚠️ Peringatan Kepatuhan Kebijakan Pembayaran:</div>';
                                        $html .= '<ul class="list-disc list-inside space-y-1">';
                                        foreach ($warnings as $w) {
                                            $html .= '<li>'.$w.'</li>';
                                        }
                                        $html .= '</ul>';
                                        $html .= '<div class="pt-1"><a href="'.route('filament.admin.resources.legal-documents.index').'" class="font-bold underline text-rose-700 dark:text-rose-300">Buka Kelola Dokumen Hukum &rarr;</a></div>';
                                        $html .= '</div>';

                                        return new HtmlString($html);
                                    })
                                    ->columnSpanFull(),

                                Section::make('Gerbang Pembayaran Midtrans Snap')
                                    ->description('Pengaturan status aktivasi pembayaran online dan masa berlaku pesanan.')
                                    ->icon('heroicon-o-credit-card')
                                    ->columns(2)
                                    ->schema([
                                        Toggle::make('midtrans_enabled')
                                            ->label('Aktifkan Pembayaran Online (Midtrans)')
                                            ->helperText('Bila dinonaktifkan, tombol bayar tidak muncul dan kegiatan berbiaya tidak dapat dibuka pendaftarannya (pesan netral).')
                                            ->default(false)
                                            ->columnSpan(1),

                                        TextInput::make('payment_expiry_hours')
                                            ->label('Batas Waktu Pembayaran (Jam)')
                                            ->numeric()
                                            ->default('24')
                                            ->placeholder('24')
                                            ->helperText('Durasi batas waktu sebelum pesanan kedaluwarsa dan kursi pendaftaran dilepas (default: 24 jam).')
                                            ->required()
                                            ->columnSpan(1),

                                        TextInput::make('payment_service_fee')
                                            ->label('Biaya Layanan Tetap (Rupiah, Opsional)')
                                            ->numeric()
                                            ->placeholder('Kosongkan jika menggunakan persentase')
                                            ->helperText('Jika diisi angka > 0, nominal tetap ini digunakan. Jika kosong atau 0, sistem menggunakan persentase di bawah.')
                                            ->nullable()
                                            ->columnSpan(1),

                                        Toggle::make('payment_auto_accept')
                                            ->label('Terima Otomatis Pendaftaran Setelah Lunas')
                                            ->default(false)
                                            ->disabled()
                                            ->helperText('DINONAKTIFKAN: Sesuai Keputusan Pengurus, pendaftaran yang lunas TIDAK otomatis diterima. Status beralih ke "Menunggu diperiksa" untuk verifikasi manual panitia.')
                                            ->columnSpan(1),
                                    ]),

                                Section::make('Biaya Layanan Pembayaran Online (Midtrans)')
                                    ->description('Konfigurasi persentase biaya layanan pembayaran yang ditanggung peserta.')
                                    ->icon('heroicon-o-banknotes')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('payment_service_fee_percent')
                                            ->label('Persentase Biaya Layanan (%)')
                                            ->numeric()
                                            ->default('3.00')
                                            ->placeholder('3.00')
                                            ->helperText('Default 3,00 (3% dari biaya pendaftaran kegiatan, dibulatkan ke atas ke Rupiah penuh oleh server).')
                                            ->required()
                                            ->columnSpan(1),

                                        TextInput::make('payment_service_fee_cap')
                                            ->label('Batas Maksimal Biaya Layanan (Cap Rp, Opsional)')
                                            ->numeric()
                                            ->placeholder('Kosongkan jika tanpa batas')
                                            ->helperText('Batas atas biaya layanan dalam Rupiah. Kosongkan jika tanpa batas maksimal.')
                                            ->nullable()
                                            ->columnSpan(1),

                                        Placeholder::make('payment_compliance_notice')
                                            ->label('Peringatan Tarif & Transparansi Biaya Layanan')
                                            ->content(new HtmlString('
                                                <div class="rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-700/50 p-4 text-xs text-amber-900 dark:text-amber-200 space-y-2">
                                                    <p class="font-bold text-sm text-amber-800 dark:text-amber-300">
                                                        Peringatan Kepatuhan Midtrans & Kebijakan Organisasi:
                                                    </p>
                                                    <ul class="list-disc list-inside space-y-1">
                                                        <li>Tarif gerbang pembayaran Midtrans berbeda-beda untuk tiap metode (QRIS, Virtual Account, Kartu Kredit, atau E-Wallet).</li>
                                                        <li>Biaya layanan yang melebihi biaya transaksi sebenarnya menjadi pemasukan resmi DPD yang harus dicatat dalam pembukuan organisasi dan dijelaskan secara terbuka dalam dokumen <strong>Kebijakan Pembayaran</strong>.</li>
                                                        <li>Seluruh pembayaran online semata-mata untuk biaya pendaftaran jasa pelatihan/sertifikasi kegiatan resmi DPD JULEHA Brebes. Tidak ada transaksi penjualan hewan.</li>
                                                    </ul>
                                                </div>
                                            '))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Pengembalian Dana & Pembatalan Peserta (Refund)')
                                    ->description('Ketentuan pengajuan pembatalan mandiri oleh peserta dan kebijakan biaya layanan.')
                                    ->icon('heroicon-o-arrow-uturn-left')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('refund_cutoff_days')
                                            ->label('Batas Waktu Pembatalan Peserta (Hari / H-X, WIB)')
                                            ->numeric()
                                            ->default('7')
                                            ->placeholder('7')
                                            ->helperText('Batas maksimal hari sebelum pelaksanaan kegiatan bagi peserta untuk mengajukan pembatalan mandiri (default: 7 hari). Setelah batas waktu, tombol pembatalan mandiri dinonaktifkan.')
                                            ->required()
                                            ->columnSpan(1),

                                        TextInput::make('refund_sla_days')
                                            ->label('Estimasi Durasi Pengembalian Dana (SLA)')
                                            ->default('7-14 hari kerja')
                                            ->placeholder('7-14 hari kerja')
                                            ->helperText('Ditampilkan kepada peserta sebagai estimasi durasi proses transfer/pengembalian dana.')
                                            ->required()
                                            ->columnSpan(1),

                                        Toggle::make('refund_service_fee_refundable')
                                            ->label('Biaya Layanan Dikembalikan Saat Peserta Membatalkan')
                                            ->default(false)
                                            ->helperText('Default NONAKTIF: Sesuai Keputusan Pengurus, jika pembatalan atas kehendak peserta, biaya layanan TIDAK dikembalikan (hanya biaya pokok pendaftaran). Namun jika ditolak panitia atau kegiatan dibatalkan organisasi, pengembalian dana SELALU PENUH.')
                                            ->columnSpanFull(),

                                        Placeholder::make('refund_policy_info')
                                            ->label('Tautan Dokumen Kebijakan Pembayaran')
                                            ->content(new HtmlString('
                                                <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-3.5 text-xs text-gray-700 dark:text-gray-300 space-y-1.5">
                                                    <p>
                                                        Dokumen publik dapat diakses peserta pada: 
                                                        <a href="'.url('/kebijakan-pembayaran').'" target="_blank" class="text-purple-600 dark:text-purple-400 font-bold underline font-mono select-all">'.url('/kebijakan-pembayaran').'</a>.
                                                    </p>
                                                    <p class="text-gray-500 dark:text-gray-400 text-[11px]">
                                                        Setiap kegiatan juga dapat memiliki catatan kebijakan refund tersendiri (misal: uji kompetensi LSP) melalui form kelola kegiatan.
                                                    </p>
                                                </div>
                                            '))
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Konfigurasi URL Dasbor Midtrans')
                                    ->description('Salin URL ini ke dasbor resmi Midtrans pada menu Settings > Configuration.')
                                    ->icon('heroicon-o-link')
                                    ->schema([
                                        Placeholder::make('midtrans_urls')
                                            ->label('Tautan Integrasi Sistem')
                                            ->content(fn () => new HtmlString('
                                                <div class="space-y-3 text-xs">
                                                    <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                                        <span class="font-bold text-gray-700 dark:text-gray-300 block mb-1">Notification URL (Webhook):</span>
                                                        <code class="font-mono text-purple-700 dark:text-purple-400 select-all">'.e(url('/midtrans/notification')).'</code>
                                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">* Wajib menggunakan protokol HTTPS, bersifat publik, dan tidak menghasilkan redirect (301/302).</p>
                                                    </div>
                                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                                                        <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                                            <span class="font-semibold text-gray-700 dark:text-gray-300 block">Finish Redirect URL:</span>
                                                            <code class="font-mono text-purple-700 dark:text-purple-400 text-[11px] select-all">'.e(url('/dashboard')).'</code>
                                                        </div>
                                                        <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                                            <span class="font-semibold text-gray-700 dark:text-gray-300 block">Unfinish Redirect URL:</span>
                                                            <code class="font-mono text-purple-700 dark:text-purple-400 text-[11px] select-all">'.e(url('/dashboard')).'</code>
                                                        </div>
                                                        <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                                            <span class="font-semibold text-gray-700 dark:text-gray-300 block">Error Redirect URL:</span>
                                                            <code class="font-mono text-purple-700 dark:text-purple-400 text-[11px] select-all">'.e(url('/dashboard')).'</code>
                                                        </div>
                                                    </div>
                                                    <div class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-blue-900 dark:text-blue-200">
                                                        <strong>Pemberitahuan Rekening:</strong> Rekening bank penerima pencairan dana (payout) harus atas nama resmi organisasi DPD JULEHA Brebes dan dikonfigurasikan langsung di portal Dasbor Midtrans. Aplikasi ini tidak pernah mencatat atau menyimpan nomor rekening bank pengurus.
                                                    </div>
                                                </div>
                                            '))
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions())
                            ->alignment(Alignment::End)
                            ->sticky()
                            ->key('form-actions'),
                    ]),
            ]);
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Perubahan')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->submit('save'),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_site')
                ->label('Lihat Situs')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(route('home'))
                ->openUrlInNewTab(),

            Action::make('save_top')
                ->label('Simpan Perubahan')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // 1. Simpan Nama & Email & Operasional
        Setting::set('site_name', trim($state['site_name']));
        Setting::set('admin_email', trim($state['admin_email']));
        Setting::set('sk_legalitas', trim($state['sk_legalitas'] ?? ''));
        Setting::set('office_hours', trim($state['office_hours'] ?? ''));
        Setting::set('office_address', trim($state['office_address'] ?? ''));

        // 2. Normalisasi nomor WhatsApp ke 62xxxxxxxxxx
        $primaryPhone = $this->normalizePhoneNumber($state['whatsapp_number']);
        Setting::set('whatsapp_number', $primaryPhone);

        if (filled($state['whatsapp_secondary'] ?? null)) {
            $secondaryPhone = $this->normalizePhoneNumber($state['whatsapp_secondary']);
            Setting::set('whatsapp_secondary', $secondaryPhone);
        } else {
            Setting::set('whatsapp_secondary', '');
        }

        // 3. Simpan Visi & Misi
        Setting::set('vision', trim($state['vision'] ?? ''));

        // Simpan misi sebagai JSON dan juga format newline untuk kompatibilitas penuh
        $missionPoints = [];
        if (isset($state['mission']) && is_array($state['mission'])) {
            foreach ($state['mission'] as $item) {
                if (isset($item['point']) && filled(trim($item['point']))) {
                    $missionPoints[] = trim($item['point']);
                }
            }
        }
        Setting::set('mission', json_encode($missionPoints, JSON_UNESCAPED_UNICODE));

        // 4. Simpan Counter
        Setting::set('counter_juleha', (string) ($state['counter_juleha'] ?? '250'));
        Setting::set('counter_bimtek', (string) ($state['counter_bimtek'] ?? '12'));
        Setting::set('counter_districts', (string) ($state['counter_districts'] ?? '17'));
        Setting::set('counter_rph', (string) ($state['counter_rph'] ?? '8'));

        // 5. Simpan Media Sosial
        Setting::set('social_instagram', trim($state['social_instagram'] ?? ''));
        Setting::set('social_facebook', trim($state['social_facebook'] ?? ''));
        Setting::set('social_youtube', trim($state['social_youtube'] ?? ''));
        Setting::set('social_tiktok', trim($state['social_tiktok'] ?? ''));

        // 6. Simpan Pengaturan Portal Peserta
        Setting::set('allow_email_registration', ! empty($state['allow_email_registration']) ? '1' : '0');

        // 7. Simpan Pengaturan Struktur Pengurus
        Setting::set('board_period', trim($state['board_period'] ?? '2024-2029'), 'profile');
        Setting::set('board_sk_note', trim($state['board_sk_note'] ?? ''), 'profile');

        // 8. Simpan Pengaturan Sertifikasi BNSP
        Setting::set('cert_issuer_name', trim($state['cert_issuer_name'] ?? 'LSP Pertanian RI'), 'certification');
        Setting::set('cert_issuer_license', trim($state['cert_issuer_license'] ?? ''), 'certification');
        Setting::set('cert_validity_years', (string) ($state['cert_validity_years'] ?? '3'), 'certification');
        Setting::set('cert_form_note', trim($state['cert_form_note'] ?? 'digital'), 'certification');
        Setting::set('cert_reminder_enabled', ! empty($state['cert_reminder_enabled']) ? '1' : '0', 'certification');
        Setting::set('cert_record_retention_years', trim($state['cert_record_retention_years'] ?? ''), 'certification');

        // 9. Simpan Pengaturan Legalitas Organisasi
        Setting::set('legal_entity_name', trim($state['legal_entity_name'] ?? ''), 'legal');
        Setting::set('legal_sk_date', trim($state['legal_sk_date'] ?? ''), 'legal');
        Setting::set('legal_npwp', trim($state['legal_npwp'] ?? ''), 'legal');
        Setting::set('legal_show_npwp', ! empty($state['legal_show_npwp']) ? '1' : '0', 'legal');
        Setting::set('legal_show_in_about', ! empty($state['legal_show_in_about']) ? '1' : '0', 'legal');
        Setting::set('legal_documents_list', json_encode($state['legal_documents_list'] ?? [], JSON_UNESCAPED_UNICODE), 'legal');

        // 10. Simpan Pengaturan Privasi & Hak Data
        Setting::set('privacy_request_sla_days', (string) ($state['privacy_request_sla_days'] ?? '3'), 'privacy');
        Setting::set('privacy_officer_name', trim($state['privacy_officer_name'] ?? ''), 'privacy');
        Setting::set('privacy_contact_email', trim($state['privacy_contact_email'] ?? ''), 'privacy');

        // 11. Simpan Pengaturan Pembayaran & Biaya Layanan
        Setting::set('midtrans_enabled', ! empty($state['midtrans_enabled']) ? '1' : '0', 'payment');
        Setting::set('payment_expiry_hours', (string) ($state['payment_expiry_hours'] ?? '24'), 'payment');
        Setting::set('payment_service_fee', trim($state['payment_service_fee'] ?? ''), 'payment');
        Setting::set('payment_auto_accept', '0', 'payment');
        Setting::set('payment_service_fee_percent', trim($state['payment_service_fee_percent'] ?? '3.00'), 'payment');
        Setting::set('payment_service_fee_cap', trim($state['payment_service_fee_cap'] ?? ''), 'payment');

        // 12. Simpan Pengaturan Pengembalian Dana & Pembatalan Peserta (Refund)
        Setting::set('refund_cutoff_days', trim($state['refund_cutoff_days'] ?? '7'), 'payment');
        Setting::set('refund_service_fee_refundable', ! empty($state['refund_service_fee_refundable']) ? '1' : '0', 'payment');
        Setting::set('refund_sla_days', trim($state['refund_sla_days'] ?? '7-14 hari kerja'), 'payment');

        $this->rememberData();
        Setting::clearCache();

        Notification::make()
            ->title('Pengaturan Berhasil Disimpan')
            ->body('Semua perubahan informasi situs telah diperbarui ke sistem.')
            ->success()
            ->send();
    }

    /**
     * Normalisasi nomor telepon ke format internasional Indonesia (628xxxxxxxxxx).
     */
    protected function normalizePhoneNumber(?string $phone): string
    {
        if (blank($phone)) {
            return '';
        }

        // Ambil hanya digit
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        return '62'.$digits;
    }

    /**
     * Format nomor telepon untuk tampilan yang akrab bagi admin (08xxxxxxxxxx).
     */
    protected function formatPhoneForDisplay(?string $phone): string
    {
        if (blank($phone)) {
            return '';
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($digits, '628')) {
            return '08'.substr($digits, 3);
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }
}

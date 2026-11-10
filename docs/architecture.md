# Arsitektur Sistem: Website dan Portal Peserta DPD JULEHA Kabupaten Brebes

Versi 0.3 (24 Oktober 2026). Dokumen pendamping `prd.md`, `ropa.md`, `retensi-data.md`.

## Riwayat perubahan

| Versi | Perubahan |
|---|---|
| 0.1 | Rencana awal: company profile dan pendaftaran bimtek |
| 0.2 | Disesuaikan dengan kondisi aktual (Laravel, Filament, Vite). Menambah login Google, peran dan Policy, profil dengan NIK terenkripsi, enrollment, materi privat, presensi QR, audit, dan catatan deployment |
| 0.3 | Modul Privasi dan Dokumen Hukum (UU PDP): Model & migrasi `legal_documents`, `legal_document_versions`, `consents`, `data_requests`, `SecurityHeaders` middleware, UserAnonymizationService, tab Filament Legalitas & Privasi |

## 1. Kondisi aktual proyek

| Aspek | Nilai |
|---|---|
| Framework | Laravel 13.x (terlihat 13.35 pada halaman error) |
| PHP | 8.3.x |
| Database | MySQL/MariaDB (lokal lewat Laragon, database `juleha_brebes`) |
| Panel admin | Filament, di `/admin` |
| Tampilan | Template CardioCare dikonversi ke Blade + Vite + Tailwind v4, tema ungu tua dan emas |
| Lingkungan kerja | Windows + Laragon, dikerjakan dengan agent di Antigravity |
| Template asli | Disimpan sebagai referensi di luar `public/` (`cardiocare-template/`) dan masuk `.gitignore` |

Catatan: versi Laravel dan paket pihak ketiga (Filament, Socialite, paket ekspor Excel, pembuat QR) harus selalu dicek kompatibilitasnya sebelum dipasang.

## 2. Prinsip arsitektur

1. **Template hanya lapisan tampilan.** Aturan bisnis (kuota, hak akses, presensi) ada di backend.
2. **Satu sumber kebenaran untuk data organisasi:** tabel `settings`. Tidak ada kontak, alamat, atau nomor SK yang tertulis permanen di view.
3. **Hak akses lewat Policy**, bukan pengecekan peran di banyak tempat.
4. **Data sensitif (NIK) dienkripsi, disamarkan, dan diaudit.**
5. **File materi dan sertifikat privat**, diakses lewat route yang memeriksa izin.
6. **Cadangan manual untuk setiap fitur otomatis** (presensi manual, WhatsApp sebagai jalur cadangan).

## 3. Konteks sistem

```mermaid
flowchart LR
  V[Pengunjung] -->|HTTPS| W[Website JULEHA Brebes]
  P[Peserta] -->|HTTPS| W
  A[Admin DPD] -->|HTTPS /admin| W
  P -->|OAuth| G[Google Identity]
  W -->|OAuth| G
  W --> DB[(MySQL)]
  W --> PUB[(Storage publik: foto, berita)]
  W --> PRIV[(Storage privat: materi, sertifikat)]
  W -->|SMTP| E[Email transaksional]
  W -.->|tautan wa.me| WA[WhatsApp admin]
  P -.->|kamera HP memindai| QR[Layar QR presensi]
  QR --- W
```

## 4. Komponen

```mermaid
flowchart TB
  subgraph Frontend
    T[Blade + Tailwind v4 via Vite]
    JS[JS kecil: menu, tema gelap, polling layar QR]
  end
  subgraph Backend [Laravel]
    R[Routes + Controllers]
    FR[Form Requests: validasi]
    POL[Policies: hak akses]
    SVC[Services: Enrollment, Kuota, Presensi, Nik]
    AUTH[Auth: Socialite Google + admin Filament]
    Q[Queue: email dan notifikasi]
    F[Filament Admin Panel]
  end
  subgraph Data
    M[(MySQL)]
    S1[(Storage publik)]
    S2[(Storage privat)]
    C[(Cache)]
  end
  T --> R --> FR --> SVC --> M
  R --> POL
  AUTH --> M
  SVC --> Q
  F --> POL
  F --> M
  F --> S2
  R --> S2
  SVC --> C
```

## 5. Autentikasi dan peran

### 5.1 Dua jalur login terpisah

| Pengguna | Jalur | Akses |
|---|---|---|
| Peserta | **Login dengan Google** (Laravel Socialite, scope `openid email profile`) | `/dashboard`, bukan `/admin` |
| Admin | Email + password Filament | `/admin` |
| Cadangan (opsional) | Daftar email + password untuk peserta, diaktifkan lewat toggle di pengaturan situs, default nonaktif | `/dashboard` |

### 5.2 Alur login Google

```mermaid
sequenceDiagram
  participant U as Peserta
  participant W as Website
  participant G as Google
  participant DB as Database

  U->>W: Klik "Masuk dengan Google"
  W->>G: Redirect (state, scope email profile)
  G-->>U: Layar persetujuan
  U->>G: Setuju
  G->>W: Callback /auth/google/callback (code, state)
  W->>G: Tukar code dengan token, ambil profil
  W->>W: Validasi state, email terverifikasi
  W->>DB: Cari google_id, lalu email terverifikasi, lalu buat baru (role participant)
  W-->>U: Regenerate sesi, arahkan ke Lengkapi Profil atau Dashboard
```

Aturan penting:
- Penautan akun berdasarkan email **hanya jika email terverifikasi oleh Google**.
- Akun dari Google selalu `participant`. Tidak ada jalur OAuth yang bisa menaikkan peran.
- `canAccessPanel` pada model `User` hanya mengizinkan `super_admin`, `admin_kegiatan`, dan `editor_konten`.
- Kredensial (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`) hanya di `.env`.

### 5.3 Matriks hak akses (Policy)

| Aksi | participant | editor_konten | admin_kegiatan | super_admin |
|---|:-:|:-:|:-:|:-:|
| Lihat dan edit profil sendiri | ✓ | ✓ | ✓ | ✓ |
| Mendaftar kegiatan | ✓ | - | - | - |
| Kelola berita, galeri, FAQ, program | - | ✓ | ✓ | ✓ |
| Lihat dan konfirmasi pendaftaran | - | - | ✓ | ✓ |
| Unggah dan ubah materi | - | - | ✓ | ✓ |
| Buka layar presensi, kelola sesi, presensi manual | - | - | ✓ | ✓ |
| Buka NIK lengkap (tercatat) | - | - | ✓ | ✓ |
| Ekspor dengan NIK | - | - | - | ✓ |
| Pengaturan situs, kelola pengguna | - | - | - | ✓ |
| Lihat materi kegiatan | hanya enrollment aktif | - | ✓ | ✓ |

Policy: `EnrollmentPolicy`, `MaterialPolicy`, `EventSessionPolicy`, `AttendancePolicy`. Peran `instruktur` belum ada, dan penambahannya nanti cukup memperluas Policy.

## 6. Model data

```mermaid
erDiagram
  USERS ||--o| PARTICIPANT_PROFILES : memiliki
  USERS ||--o{ ENROLLMENTS : mendaftar
  USERS ||--o{ ATTENDANCES : hadir
  USERS ||--o{ NIK_ACCESS_LOGS : membuka
  PROGRAMS ||--o{ EVENTS : memiliki
  EVENTS ||--o{ ENROLLMENTS : menerima
  EVENTS ||--o{ EVENT_SESSIONS : terdiri_dari
  EVENTS ||--o{ MATERIALS : memiliki
  EVENT_SESSIONS ||--o{ ATTENDANCES : mencatat
  MATERIALS ||--o{ MATERIAL_DOWNLOADS : diunduh
  USERS ||--o{ MATERIAL_DOWNLOADS : mengunduh

  USERS {
    bigint id PK
    string name
    string email
    string password "nullable untuk akun Google"
    string google_id "unik, nullable"
    string avatar
    string role "participant|editor_konten|admin_kegiatan|super_admin"
    datetime email_verified_at
  }
  PARTICIPANT_PROFILES {
    bigint id PK
    bigint user_id FK
    string phone "unik, 62xxxxxxxxxx"
    string ktp_name
    text nik "terenkripsi"
    string nik_hash "HMAC, unik"
    string district
    string village
    string origin "asal atau instansi"
    string participant_type
    boolean consent
    datetime consent_at
  }
  PROGRAMS {
    bigint id PK
    string title
    string slug
    string category "layanan_masyarakat|pendidikan_sertifikasi"
    text summary
    text description
    string partner_name "LSP atau lembaga, diisi admin"
    int sort_order
    boolean is_active
  }
  EVENTS {
    bigint id PK
    bigint program_id FK
    string type "bimtek|sertifikasi_kompetensi|tot"
    string title
    string slug
    datetime starts_at
    string location
    int quota
    int fee
    text description
    string status "draft|open|closed|done"
  }
  ENROLLMENTS {
    bigint id PK
    bigint user_id FK
    bigint event_id FK
    string status "menunggu|aktif|ditolak|selesai"
    text admin_note
    datetime created_at
  }
  EVENT_SESSIONS {
    bigint id PK
    bigint event_id FK
    string title
    datetime starts_at
    datetime ends_at
    string location
    boolean attendance_open
  }
  ATTENDANCES {
    bigint id PK
    bigint event_session_id FK
    bigint user_id FK
    string status "hadir|izin|sakit|alpa"
    string source "qr|manual"
    bigint recorded_by "nullable, admin"
    datetime attended_at
    string ip
    string user_agent
  }
  MATERIALS {
    bigint id PK
    bigint event_id FK
    string title
    text description
    string kind "file|link"
    string path_or_url
    int size
    int sort_order
    boolean is_published
    datetime published_at
  }
  MATERIAL_DOWNLOADS {
    bigint id PK
    bigint material_id FK
    bigint user_id FK
    datetime downloaded_at
  }
  NIK_ACCESS_LOGS {
    bigint id PK
    bigint actor_id FK
    bigint target_user_id FK
    string action "view|export"
    string ip
    datetime created_at
  }
  POSTS {
    bigint id PK
    string title
    string slug
    text body
    string cover
    datetime published_at
  }
  GALLERY_ITEMS {
    bigint id PK
    string caption
    string image
    bigint event_id
  }
  BOARD_MEMBERS {
    bigint id PK
    string name
    string position
    string photo
    int sort_order
  }
  FAQS {
    bigint id PK
    string question
    text answer
    int sort_order
  }
  SETTINGS {
    string key PK
    text value
  }
  CERTIFICATES {
    bigint id PK
    bigint enrollment_id FK "unique"
    bigint user_id FK
    bigint event_id FK
    string result "kompeten|belum_kompeten"
    string certificate_number "nullable, unique"
    text scheme_name
    string issuer_name "default setting cert_issuer_name"
    date issued_at "nullable"
    date valid_until "nullable, auto +3 years"
    string file_path "nullable, disk privat"
    string file_name "nullable"
    bigint file_size "nullable"
    string file_sha256 "nullable, hash 64 char"
    string public_code "unique, 12 char random"
    timestamp revoked_at "nullable"
    text revoked_reason "nullable"
    text internal_note "nullable"
    json reminders_sent "nullable, stages 180,90,30,expired"
    bigint created_by FK
    bigint updated_by FK
  }
  LEGAL_DOCUMENTS {
    bigint id PK
    string slug "unique"
    string title
    string version
    date effective_date
    longtext content
    string status "draft|published"
    text change_summary
    datetime published_at
  }
  LEGAL_DOCUMENT_VERSIONS {
    bigint id PK
    bigint legal_document_id FK
    string version
    date effective_date
    longtext content
    text change_summary
    bigint created_by FK
  }
  CONSENTS {
    bigint id PK
    bigint user_id FK
    string purpose "akun_dan_kegiatan|nik_sertifikat|bagikan_ke_lsp|komunikasi_pengumuman|foto_dokumentasi"
    string document_version
    datetime granted_at
    datetime withdrawn_at
  }
  DATA_REQUESTS {
    bigint id PK
    string ticket_number "unique, REQ-YYYYMMDD-XXXX"
    bigint user_id FK "nullable"
    string request_type "akses|salinan|koreksi|penarikan_persetujuan|hapus_akun|pembatasan"
    string name
    string email
    string phone
    text description
    string status "diajukan|diproses|selesai|ditolak"
    datetime resolved_at
    bigint resolved_by FK
    text resolution_notes
    datetime sla_due_at
  }
```

### Modul Kepatuhan Privasi (UU PDP) & Dokumen Hukum (Fase 5.5)

Modul ini menyediakan infrastruktur tata kelola pelindungan data pribadi yang mandiri dan terakreditasi:
1. **Dokumen Hukum Dinamis**: Dikelola secara mandiri oleh Super Admin di panel Filament dengan pencatatan otomatis riwayat versi pada tabel `legal_document_versions`. Dokumen berstatus `draft` tidak terekspos di publik (menghasilkan HTTP 404).
2. **Persetujuan Granular Berbasis Tujuan (`consents`)**: Menghilangkan persetujuan blanket/gabungan. Memisahkan 3 tujuan wajib dan 2 tujuan opsional. Penarikan persetujuan wajib memblokir pendaftaran kegiatan baru.
3. **Saluran Hak Data Subjek (`data_requests`)**: Menyediakan formulir publik terlindung (*rate-limited* & *honeypot*) dan portal peserta mandiri dengan nomor tiket otomatis serta pelacakan batas waktu SLA (ditandai visual merah di Filament jika terlewat).
4. **Service Anonimisasi Terpusat (`UserAnonymizationService`)**: Menghapus file fisik sertifikat pada private disk, membersihkan NIK, nomor HP, dan alamat, serta menonaktifkan akun melalui soft delete dengan jejak audit anonim.
5. **Keamanan Transport & Self-Hosted Assets**: Menginjeksi `SecurityHeaders` middleware dan men-self-host pustaka icon Lucide di `/assets/lucide.min.js`.

### Modul Hasil Kompetensi & Sertifikat (Fase 5)
- Sistem **TIDAK MEMBUAT atau MENCETAK** sertifikat sendiri. Sertifikat diterbitkan oleh Lembaga Sertifikasi Profesi (default: **LSP Pertanian RI**).
- Berkas disimpan di disk privat `storage/app/private/certificates/` dengan nama acak unik dan hash SHA-256. Validasi wajib memeriksa *Magic Bytes* `%PDF-` pada byte awal untuk menangkal file tiruan.
- Masa berlaku standar **3 tahun** (`cert_validity_years`), dihitung otomatis dari `issued_at` dan dapat disesuaikan admin.
- Status turunan dihitung *runtime* (tidak disimpan): `dicabut`, `belum_kompeten`, `kedaluwarsa`, `segera_berakhir` (<= 90 hari), dan `aktif`.
- Verifikasi publik di `/verifikasi` dan `/verifikasi/{public_code}`: nama disamarkan (nama depan + inisial), tanpa NIK, kontak, atau domisili, strict throttle rate limiting, tag meta `noindex, nofollow`, dan pesan seragam saat nomor tidak ditemukan.
- Pengingat otomatis harian melalui artisan command `php artisan certificates:send-expiry-reminders` untuk tahap 180, 90, 30 hari dan hari kedaluwarsa. Dilengkapi pelacakan `reminders_sent` agar tiap tahap dikirim tepat satu kali.
- **Kebutuhan Server Produksi**: Memerlukan cron job server sistem:
  ```bash
  * * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
  ```
  (Pada pengujian lokal: `php artisan schedule:work`).

### Aturan data penting

- `enrollments`: unique `(user_id, event_id)`. Pengecekan kuota dilakukan **di dalam transaksi database**.
- `certificates`: unique `(enrollment_id)` dan unique `(certificate_number)`.
- `attendances`: unique `(event_session_id, user_id)`.
- `participant_profiles.phone` dinormalisasi ke `62xxxxxxxxxx` dan unik. Format tampilan `0823-2444-8886`, sedangkan link `wa.me` memakai format `62...`.
- `participant_profiles.nik_hash` unik, dipakai untuk mencegah satu NIK dipakai banyak akun.
- Kode registrasi lama (`registrations`) tidak dihapus. Data ditautkan ke akun hanya bila nomor HP cocok, selebihnya dibiarkan sebagai arsip.
- Zona waktu aplikasi `Asia/Jakarta`, dan semua perbandingan waktu sesi memakai zona itu.

## 7. Penanganan NIK

```mermaid
flowchart LR
  I[Peserta mengisi NIK] --> V[Validasi 16 digit dan format]
  V --> E[Simpan nik terenkripsi]
  V --> H[Simpan nik_hash HMAC]
  E --> D[(Database)]
  H --> D
  D --> M[Tampil tersamar]
  M -->|admin berwenang menekan Tampilkan NIK| L[Catat di nik_access_logs]
  L --> S[Tampilkan lengkap sementara]
```

| Kontrol | Implementasi |
|---|---|
| Enkripsi | Cast `encrypted` Laravel, kolom `TEXT` |
| Duplikat | `nik_hash` = HMAC-SHA256 dengan `NIK_HASH_KEY` (terpisah dari `APP_KEY`), unique index |
| Penyamaran | 4 digit awal dan 4 digit akhir di semua tampilan default |
| Pembukaan lengkap | Aksi khusus untuk `super_admin` dan `admin_kegiatan`, tercatat di `nik_access_logs` |
| Kebocoran lewat keluaran | `$hidden` pada model, tidak masuk log, exception report, email, notifikasi, URL, atau pesan WhatsApp |
| Ekspor | Default tanpa NIK. Ekspor dengan NIK hanya `super_admin`, dengan konfirmasi dan tercatat |
| Perubahan | Setelah dipakai pada sertifikat yang terbit, perubahan hanya lewat admin |
| Kunci | `APP_KEY` dan `NIK_HASH_KEY` disimpan di luar repo, **tidak diganti** setelah ada data |
| Backup | Terenkripsi dan disimpan terpisah dari server |
| Dukcapil | Tidak ada verifikasi. Hanya validasi format |

Dokumentasi operasional ditulis di `docs/data-pribadi.md` (data yang dikumpulkan, alasan, akses, rotasi kunci, backup, penghapusan, langkah saat insiden).

## 8. Alur pendaftaran kegiatan

```mermaid
sequenceDiagram
  participant P as Peserta
  participant W as Website
  participant DB as Database
  participant Q as Antrian
  participant A as Admin

  P->>W: Buka kegiatan open, tekan Daftar
  W->>W: Cek login dan profil lengkap (NIK, WA)
  alt belum login
    W-->>P: Arahkan ke Google login, lalu kembali
  else profil belum lengkap
    W-->>P: Arahkan ke Lengkapi Profil
  else siap
    W->>DB: Transaksi: cek status event, kuota, duplikat, simpan menunggu
    W->>Q: Antrikan email ke admin
    W-->>P: Tampil di Kegiatan saya, status Menunggu
    Q->>A: Email pendaftar baru
    A->>W: Ubah status ke aktif atau ditolak
    W->>Q: Email ke peserta
  end
```

## 9. Materi

- File disimpan di **disk privat** (`storage/app/private`), bukan `public/`. Nama file diacak.
- Unggah dibatasi tipe (pdf, ppt/pptx, doc/docx, xls/xlsx, mp4, gambar) dan ukuran. Video besar sebaiknya berupa tautan YouTube/Drive.
- Unduhan melalui route terkontrol `MaterialController@download`, dengan `MaterialPolicy`: peserta harus punya enrollment **aktif** pada kegiatan pemilik materi. Menebak ID atau URL kegiatan lain menghasilkan 403.
- Tautan video dibuka di tab baru. Tidak menanam iframe dari domain yang tidak dipercaya.
- Catatan unduhan disimpan di `material_downloads`.

## 10. Presensi QR

### 10.1 Rancangan anti titip absen

- Layar presensi ada di `/admin/presensi/{session}/layar`, hanya admin.
- QR berisi `https://domain/presensi/{token}`. Token acak, terikat ke satu sesi, **berganti tiap ±45 detik**, berlaku ±60 detik (toleransi jaringan), diverifikasi di server.
- QR dibuat di server atau dengan pustaka JS yang diberi versi tetap. **Tidak** memakai layanan QR pihak ketiga.
- Peserta harus **login**, karena identitas tidak dibaca dari QR melainkan dari sesi login.
- Geolokasi tidak dijadikan syarat.

### 10.2 Alur

```mermaid
sequenceDiagram
  participant AD as Admin (proyektor)
  participant W as Website
  participant P as Peserta (HP)
  participant DB as Database

  AD->>W: Buka layar presensi sesi
  loop tiap 45 detik
    W-->>AD: QR baru dengan token baru
  end
  P->>W: Pindai QR, buka /presensi/{token}
  W->>W: Cek login (jika belum, login lalu kembali)
  W->>DB: Token valid? Sesi berlangsung? Peserta aktif di kegiatan? Belum absen?
  alt semua benar
    W->>DB: Simpan attendance (source qr, waktu, IP, user agent)
    W-->>P: Presensi berhasil
  else gagal
    W-->>P: Pesan alasan (kedaluwarsa, di luar jam, bukan peserta, sudah absen)
  end
```

- **Cadangan:** admin mengisi hadir/izin/sakit/alpa per peserta, sumbernya `manual` dan `recorded_by` tercatat.
- **Rekap:** matriks peserta x sesi per kegiatan, ekspor Excel (tanpa NIK).
- Rate limit pada route presensi, dan IP serta user agent dicatat untuk audit.

## 11. Struktur proyek (aktual dan rencana)

```
juleha-brebes/
├── app/
│   ├── Models/                  User, ParticipantProfile, Program, Event, Enrollment,
│   │                            EventSession, Attendance, Material, Post, ...
│   ├── Enums/                   EventType, EnrollmentStatus, UserRole
│   ├── Http/Controllers/        Home, Program, Event, Auth/GoogleController,
│   │                            Dashboard, Profile, Enrollment, Material, Presensi
│   ├── Http/Requests/           ProfileRequest, EnrollmentRequest
│   ├── Policies/                Enrollment, Material, EventSession, Attendance
│   ├── Services/                EnrollmentService, QuotaService, AttendanceService,
│   │                            NikService (enkripsi, hash, penyamaran, audit)
│   ├── Notifications/           NewEnrollment, EnrollmentStatusChanged, NewMaterial
│   └── Filament/                Resources dan halaman Pengaturan Situs bertab
├── resources/
│   ├── views/
│   │   ├── layouts/app.blade.php
│   │   ├── components/          navbar, footer, topbar, hero, cta, faq, ...
│   │   ├── pages/               home, about, board, programs, events, news, gallery, contact
│   │   ├── dashboard/           index, profil, kegiatan, materi
│   │   └── presensi/            hasil pemindaian, layar QR
│   ├── css/app.css              Tailwind v4 + token warna ungu dan emas
│   └── js/app.js
├── database/migrations/ dan seeders/
├── docs/                        prd.md, architecture.md, google-oauth.md, data-pribadi.md
└── cardiocare-template/         referensi, tidak ikut git atau server
```

## 12. Pengaturan situs

Semua data organisasi di tampilan publik dibaca lewat satu helper (mis. `setting('wa_admin')`) dari tabel `settings`. Cakupan: top bar, navbar, beranda, Tentang, Kontak, footer, tombol dan link WhatsApp, meta tag.

Aturan:
- Cache pengaturan dihapus otomatis saat pengaturan disimpan.
- Nilai kosong menyembunyikan elemen, tidak menampilkan placeholder `[ISI: ...]` ke pengunjung.
- Field yang perlu ada: nama organisasi, WhatsApp utama dan cadangan, email, dasar hukum/SK, alamat, **hari dan jam layanan**, visi (teks) dan misi (Repeater), statistik beranda, media sosial, toggle pendaftaran cadangan.

## 13. Deployment

| Aspek | Usulan |
|---|---|
| Hosting | VPS kecil, atau shared hosting yang mendukung PHP 8.3, SSH, dan Composer |
| Domain | `.or.id` atau `.id`, atas nama organisasi |
| HTTPS | Wajib (Let's Encrypt atau SSL dari penyedia). Juga syarat Google OAuth produksi |
| Web server | Nginx/Apache + PHP-FPM, document root ke `public/` |
| Lingkungan | `local` dan `production` (staging opsional), `APP_DEBUG=false` di produksi |
| Zona waktu | `APP_TIMEZONE=Asia/Jakarta` |
| Antrian | Queue worker lewat Supervisor, atau cron untuk skala kecil |
| Email | SMTP atau layanan email transaksional, diuji sebelum rilis (notifikasi, reset password admin) |
| Upload | Atur `upload_max_filesize` dan `post_max_size`, video besar lewat tautan |
| Cache/CDN | Cloudflare gratis opsional |
| Backup | Dump database harian **terenkripsi** + salinan `storage/` (termasuk file privat), disimpan di luar server |
| Rilis | Git, lalu `composer install --no-dev`, `npm run build`, `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache` |
| Kunci | `APP_KEY`, `NIK_HASH_KEY`, dan kredensial Google disimpan di pengelola password |

### Checklist Google OAuth untuk produksi
1. Project dan OAuth Client dibuat dengan **akun Google resmi DPD**.
2. Layar persetujuan: nama aplikasi, email dukungan, logo, tautan Kebijakan Privasi.
3. Authorized origins dan redirect URI **persis** sama dengan domain produksi, termasuk skema `https` dan tanpa slash tambahan.
4. Ubah status aplikasi dari *Testing* ke **In production**.
5. Uji dari domain nyata (alamat IP lokal tidak diterima sebagai redirect URI).
6. Perbarui Kebijakan Privasi agar memuat penggunaan data Google.

## 14. Keamanan

- HTTPS dan header keamanan dasar. CSRF, validasi server, dan escape output (bawaan Laravel/Blade).
- Rate limit pada login, auth Google, form profil, pendaftaran, dan presensi.
- Session regenerate setelah login. Logout membersihkan sesi.
- Password admin di-hash dengan kebijakan kuat. Aktifkan 2FA admin bila memungkinkan.
- Hak akses minimal lewat Policy. Pengujian otomatis memastikan peserta tidak bisa masuk `/admin` dan tidak bisa mengakses materi kegiatan lain.
- Upload dibatasi tipe dan ukuran, nama acak, disimpan di disk privat.
- Jangan commit `.env` atau kredensial. Jangan membagikan `Client Secret` di chat atau tangkapan layar.
- Tangkapan layar yang memuat email, nomor telepon, atau NIK tidak dibagikan ke publik.

## 15. Pengujian

Pengujian otomatis (`php artisan test`) mencakup minimal:
- Login Google (Socialite di-mock): akun baru berperan `participant`, akun lama tertaut, email tidak terverifikasi ditolak.
- Peserta tidak bisa masuk `/admin`. `editor_konten` ditolak untuk pendaftaran, materi, dan presensi.
- Profil wajib lengkap sebelum mendaftar kegiatan. NIK terenkripsi, hash terisi, NIK ganda dan format salah ditolak, NIK tidak muncul di JSON, email, atau ekspor default. Pembukaan NIK tercatat di audit.
- Enrollment: sukses, duplikat, kuota penuh, event tertutup ditolak.
- Materi: peserta aktif bisa mengunduh, peserta kegiatan lain atau berstatus menunggu mendapat 403, tamu diarahkan ke login.
- Presensi: sukses, token kedaluwarsa, di luar jam sesi, peserta non-aktif, dan presensi ganda ditolak.
- Tiga jenis kegiatan tampil di katalog, tujuh program tampil di `/program`.
- Perubahan pengaturan situs langsung tampil di top bar, footer, Kontak, dan link WhatsApp.

## 16. Roadmap teknis

| Fase | Fokus | Catatan |
|---|---|---|
| 1 | Situs publik, panel admin, pengaturan situs | Sebagian besar selesai |
| 2 | Google login, profil dan NIK, enrollment, tiga jenis kegiatan, tujuh program, Policy | Berikutnya |
| 3 | Materi privat per kegiatan | Setelah fase 2 |
| 4 | Presensi QR dan rekap | Setelah fase 3 |
| 5 | Hasil kompetensi dan sertifikat | Menunggu keputusan pengurus |
| 6 | Pembayaran online (Midtrans Snap) & Pengembalian Dana (Refund) | Selesai (Sandbox Mode) |

Integrasi WhatsApp: saat ini tautan `wa.me` dengan pesan terisi. Notifikasi otomatis nanti hanya lewat WhatsApp Business API atau penyedia resmi. Gateway tidak resmi dihindari karena nomor bisa diblokir.

## 17. Asumsi dan hal yang belum final

- Bentuk Fase 5 (hasil kompetensi dan sertifikat) bergantung pada jawaban pengurus: penerbit dan LSP mitra, field sertifikat, batas kehadiran (Sertifikasi Kompetensi dan Sertifikasi BNSP telah disatukan menjadi Sertifikasi Kompetensi BNSP).
- Pilihan "Google saja" atau "Google + email cadangan" menunggu keputusan DPD. Rancangan sudah menyediakan toggle.
- Peran `instruktur` belum dibuat. Hanya admin yang mengunggah materi dan mengelola presensi.
- Kompatibilitas paket pihak ketiga dengan Laravel 13 diperiksa saat pemasangan.
- Estimasi hosting dan jadwal menyesuaikan anggaran dan ketersediaan konten dari DPD.

## 18. Arsitektur Pembayaran Online & Pengembalian Dana (Midtrans Snap)

### A. Komponen & Alur Data
1. **Model & Relasi**:
   - `Payment` terhubung ke `User`, `Event`, `Enrollment`, dan memiliki banyak `Refund`.
   - `Refund` terhubung ke `Payment`, `Enrollment`, `User`, dan `processor` (`User`).
   - `Enrollment` memiliki kolom pengajuan pembatalan (`cancellation_status`, `cancellation_reason`, `cancelled_at`, `cancellation_reviewed_by`, `cancellation_reviewed_at`, `cancellation_admin_notes`).
2. **Kepatuhan Privasi (UU PDP & PCI-DSS)**:
   - Tidak pernah mencatat atau menyimpan nomor kartu kredit/debit, CVV, tanggal kedaluwarsa kartu, maupun nomor rekening bank peserta.
   - NIK peserta **DILARANG** dikirimkan ke Midtrans.
   - Order ID berupa kode acak tanpa PII (`JLH-YYMM-XXXXXX`).
3. **Verifikasi Webhook Dua Lapis**:
   - Lapisan 1: Verifikasi `signature_key` menggunakan `hash_equals(hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey), $signatureKey)`.
   - Lapisan 2: Validasi ulang status ke `https://api.sandbox.midtrans.com/v2/{order_id}/status` sebelum mengubah status pembayaran.
4. **Logika Bisnis & Pengembalian Dana**:
   - Pembayaran lunas tidak otomatis diterima, melainkan beralih ke status pendaftaran `Menunggu` (Menunggu diperiksa) untuk verifikasi manual panitia.
   - Batas pembatalan mandiri peserta: H-7 sebelum tanggal mulai kegiatan (zona waktu `Asia/Jakarta`).
   - Penolakan panitia atas pendaftaran lunas: otomatis membuat catatan pengembalian dana **PENUH** (`amount`).
   - Pembatalan kegiatan oleh organisasi: otomatis membatalkan semua pendaftaran terkait dan membuat pengembalian dana **PENUH**.
   - Pembatalan oleh peserta sebelum H-7: biaya layanan default tidak dikembalikan (`refund_service_fee_refundable = false`), hanya biaya pokok pendaftaran (`base_amount`).
   - SLA proses refund: 7-14 hari kerja. Dilakukan via reversal Midtrans Dashboard atau transfer manual oleh Bendahara DPD JULEHA Brebes.

# Laporan Audit Keamanan & Kebenaran Modul Pembayaran Midtrans
**DPD Juru Sembelih Halal (JULEHA) Kabupaten Brebes**

| Informasi Audit | Keterangan |
| :--- | :--- |
| **Tanggal Audit** | 10 November 2026 |
| **Cabang Git** | `pembayaran-admin` |
| **Sifat Audit** | *Read-Only* (Pemeriksaan mendalam kode sumber, arsitektur, dan keamanan) |
| **Dokumen Acuan** | `docs/keputusan-pembayaran.md`, `docs/prd.md`, `docs/architecture.md`, `docs/midtrans.md` |
| **Status Keseluruhan** | **SIAP DENGAN CATATAN (Perlu Perbaikan Temuan Kritis & Penting Sebelum Produksi)** |

---

## 1. Ringkasan Eksekutif Hasil Audit

Audit ini dilakukan terhadap seluruh komponen modul pembayaran online Midtrans Snap, webhook handler, administrasi panel Filament, alur pembatalan peserta, mekanisme pengembalian dana (*refund*), serta kepatuhan perlindungan data pribadi (UU PDP No. 27/2022).

### Matriks Status 10 Butir Pemeriksaan:

| No | Area Audit | Status | Ringkasan Temuan |
| :---: | :--- | :---: | :--- |
| **1** | **Nominal & Perhitungan Biaya** | <span style="color:green;font-weight:bold;">Aman</span> | Perhitungan 100% di server, pembulatan `ceil` rupiah penuh, zero browser trust, cap berfungsi. |
| **2** | **Webhook & Validasi Notifikasi** | <span style="color:goldenrod;font-weight:bold;">Berisiko</span> | Verifikasi SHA512 dan Status API sangat baik; namun status `failure` dan `fraud_status: deny` belum dipetakan benar. |
| **3** | **Konkurensi & Manajemen Kuota** | <span style="color:goldenrod;font-weight:bold;">Berisiko</span> | Kuota terkunci via `lockForUpdate()`; namun HTTP call ke Midtrans berada di dalam DB transaction (potensi lock contention). |
| **4** | **Status & Alur Bisnis (Refund/H-7)** | <span style="color:goldenrod;font-weight:bold;">Berisiko</span> | Lunas tidak auto-accept, H-7 WIB akurat; namun aksi setujui pembatalan belum terlindungi dari *double submit* refund. |
| **5** | **Rahasia & Tata Kelola Data** | <span style="color:green;font-weight:bold;">Aman</span> | Server key steril, nol `env()` di luar config, tanpa NIK/kartu/rekening di database, log bersih. |
| **6** | **Otorisasi & Hak Akses (RBAC)** | <span style="color:green;font-weight:bold;">Aman</span> | Policy ketat, peserta hanya akses miliknya, editor konten 403, audit manual lengkap, CSV sanitization. |
| **7** | **Ketahanan & Keandalan Sistem** | <span style="color:goldenrod;font-weight:bold;">Berisiko</span> | Rate limiter aktif, queue email aman, CSRF spesifik; perlu mitigasi bila worker antrean atau cron mati. |
| **8** | **Tampilan Hukum & Transparansi** | <span style="color:green;font-weight:bold;">Aman</span> | Rincian biaya jelas sebelum bayar, label tanpa kata "Midtrans", badge sandbox dinamis sesuai environment. |
| **9** | **Kepatuhan Keputusan Pengurus** | <span style="color:green;font-weight:bold;">Aman</span> | 100% butir keputusan SSOT pengurus dipatuhi, termasuk nilai bawaan pengaturan yang konservatif. |
| **10** | **Kelengkapan & Validitas Pengujian** | <span style="color:goldenrod;font-weight:bold;">Berisiko</span> | 217 test lulus; terdapat celah skenario status failure, edge fraud, dan ketergantungan mock HTTP client. |

---

## 2. Pemeriksaan Rinci per Butir (Evidence & Bukti)

### Butir 1: NOMINAL (Biaya Pendaftaran, Biaya Layanan, & Item Details)
* **Status:** **Aman**
* **Analisis & Bukti:**
  1. *Perhitungan Server-Side:* Pada `App\Services\PaymentService::createPayment()` (baris 162–222) dan `getPaymentBreakdown()` (baris 117–152), nilai `gross_amount`, `service_fee`, dan `item_details` dihitung murni di server dari data `events.fee` dan konfigurasi `settings`.
  2. *Zero Browser Trust:* Pada `App\Http\Controllers\Participant\EnrollmentController::store()` (baris 125–132), tidak ada nominal, persentase, `order_id`, atau ID kegiatan yang diterima dari form browser. Form pendaftaran hanya memvalidasi checkbox pernyataan (`statement_agreed`). Objek kegiatan diikat melalui Route Model Binding (`Event $event`) dan pengguna melalui sesi `Auth::user()`.
  3. *Formula Pembulatan (Round Up):* Biaya layanan dihitung menggunakan formula `(int) ceil(($baseFee * $percent) / 100)` pada `PaymentService::calculateServiceFee()` (baris 65). Nilai desimal selalu dibulatkan ke atas ke Rupiah penuh.
  4. *Batas Atas (Cap):* Diaplikasikan melalui `min($calculated, $cap)` jika parameter `payment_service_fee_cap` disetel > 0 (baris 68–71).
  5. *Kegiatan Gratis & Fee Kosong:* Kegiatan dengan `fee == 0` atau `fee == null` menghasilkan biaya layanan 0, langsung diarahkan ke alur non-pembayaran (`EnrollmentStatus::Menunggu`), dan dicegah dari pembuatan transaksi Snap (`PaymentService.php:163–165`).
* **Referensi Bukti:**
  - Berkas: `app/Services/PaymentService.php:51-74`, `app/Http/Controllers/Participant/EnrollmentController.php:125-132`, `app/Services/EnrollmentService.php:90-106`.
  - Tes: `test_fee_greater_than_zero_creates_waiting_payment_and_server_calculated_amount`, `test_free_event_does_not_create_payment_and_uses_waiting_status`, `test_event_with_empty_fee_uses_legacy_flow_and_cannot_be_paid` pada `tests/Feature/MidtransPaymentCoreTest.php`.

---

### Butir 2: WEBHOOK (Verifikasi Notifikasi, Status API, & Idempotensi)
* **Status:** **Berisiko**
* **Analisis & Bukti:**
  1. *Verifikasi Tanda Tangan Digital:* Menggunakan formula resmi Midtrans `SHA512(order_id + status_code + gross_amount + server_key)` dengan fungsi aman `hash_equals()` pada `MidtransService::verifySignatureKey()` (baris 182–193).
  2. *Validasi Ulang ke Status API:* Pada `MidtransWebhookController::handleNotification()` (baris 64–71), sistem tidak langsung mempercayai isi payload POST webhook, melainkan memanggil kembali Status API resmi Midtrans via HTTPS (`$this->midtransService->getTransactionStatus($orderId)`).
  3. *Pencocokan Nominal:* Nominal dari Status API dicocokkan dengan nilai tersimpan di database (`$apiGrossAmount !== (int) $payment->amount`, baris 75).
  4. *Idempotensi:* Pada `PaymentService::syncPaymentStatus()` (baris 251–262), notifikasi ganda atau terlambat diblokir agar tidak menurunkan status pembayaran yang sudah `Paid` menjadi `Pending`, `Expired`, `Failed`, atau `Cancelled`.
  5. *TEMUAN BERISIKO - Pemetaan Status `failure` (Baris 359-369 `PaymentService.php`):*
     ```php
     return match ($transactionStatus) {
         'settlement' => PaymentStatus::Paid,
         'capture' => ($fraudStatus === 'challenge') ? PaymentStatus::Pending : PaymentStatus::Paid,
         'pending' => PaymentStatus::Pending,
         'deny' => PaymentStatus::Failed,
         'expire' => PaymentStatus::Expired,
         'cancel' => PaymentStatus::Cancelled,
         'refund' => PaymentStatus::Refunded,
         'partial_refund' => PaymentStatus::PartiallyRefunded,
         default => PaymentStatus::Pending, // <-- Status 'failure' jatuh ke default (Pending)!
     };
     ```
     Jika transaksi Midtrans berstatus `'failure'` (misal kegagalan otorisasi direct debit atau sistem bank penerbit), sistem akan salah memetakannya ke `PaymentStatus::Pending` bukannya `Failed`.
  6. *TEMUAN BERISIKO - Penanganan `fraud_status: deny`:*
     Pada transaksi kartu kredit dengan status `capture`, jika `fraud_status === 'deny'`, kode `($fraudStatus === 'challenge') ? PaymentStatus::Pending : PaymentStatus::Paid` akan mengevaluasi status menjadi `Paid`.
  7. *TEMUAN BERISIKO - Idempotensi Status Terminal Non-Paid:*
     Jika pesanan sudah berstatus `Expired` atau `Cancelled`, kedatangan notifikasi webhook yang terlambat dengan status `pending` akan menimpa status pesanan kembali menjadi `Pending`, sehingga kursi dapat terhitung kembali di `usedSeats()`.
* **Referensi Bukti:**
  - Berkas: `app/Http/Controllers/MidtransWebhookController.php:40-84`, `app/Services/PaymentService.php:251-262, 357-370`.
  - Tes: `test_webhook_verifies_signature_and_revalidates_with_status_api`, `test_webhook_is_idempotent_and_never_downgrades_paid_to_pending`.
* **Rekomendasi Perbaikan:**
  - Tambahkan `'failure' => PaymentStatus::Failed` pada `mapMidtransStatus()`.
  - Tangani `fraud_status` pada `capture`: hanya jika `fraud_status === 'accept'` baru dianggap `Paid`; jika `deny` jadikan `Failed`.
  - Lindungi status `Expired` dan `Cancelled` agar tidak dapat ditimpa oleh status `Pending`.

---

### Butir 3: KONKURENSI (Pencegahan Race Condition Kuota & Database Lock)
* **Status:** **Berisiko**
* **Analisis & Bukti:**
  1. *Pencegahan Perebutan Kursi Terakhir:* Pada `EnrollmentService::enroll()` (baris 69–109), proses pendaftaran dibungkus dalam `DB::transaction()` dengan mengunci baris kegiatan menggunakan `Event::where('id', $event->id)->lockForUpdate()->firstOrFail()`. Jika kuota tersisa 1 dan dua peserta mendaftar serentak, request kedua akan menunggu lock, lalu tertolak saat evaluasi ulang `lockedEvent->registrationState()` mendeteksi kuota penuh.
  2. *Pencegahan Pendaftaran Ganda:* Baris `Enrollment::where('user_id', $user->id)->where('event_id', $lockedEvent->id)->lockForUpdate()->exists()` (baris 81–88) mencegah peserta yang sama membuat 2 pendaftaran.
  3. *Pelepasan Kursi Tanpa Double Count:* `Event::usedSeats()` (baris 136–142) mengecek `payments.expires_at > now()`. Pendaftaran kedaluwarsa atau dibatalkan langsung terlepas dari hitungan kuota secara dinamis tanpa menunggu scheduled command.
  4. *TEMUAN BERISIKO - Bottleneck Lock Contention akibat Panggilan HTTP di Dalam DB Transaction:*
     Di dalam transaksi database yang mengunci baris `events`, dijalankan pemanggilan `$paymentService->createPayment(...)` yang mengeksekusi HTTP POST ke Midtrans Snap API (`timeout 15 detik`, `PaymentService.php:225`).
     Jika terjadi serbuan pendaftaran bersamaan (misal saat pendaftaran dibuka), setiap proses pendaftaran akan menahan exclusive row lock selama 1–15 detik menunggu balasan jaringan dari server Midtrans. Ini menyebabkan peserta berikutnya mengalami antrean database dan berisiko memicu galat `Lock wait timeout exceeded` (MySQL Error 1205).
* **Referensi Bukti:**
  - Berkas: `app/Services/EnrollmentService.php:69-109`, `app/Services/PaymentService.php:224-235`, `app/Models/Event.php:128-151`.
  - Tes: `test_quota_calculation_reserves_seat_and_releases_after_expiry`.
* **Rekomendasi Perbaikan:**
  - Pisahkan pemanggilan API Snap Midtrans ke luar blok `DB::transaction()`.
  - Di dalam transaksi DB, cukup buat baris `Payment` berstatus `Pending` dengan `snap_token = null` (hanya butuh < 5 ms). Minta token Snap ke Midtrans setelah transaksi DB di-commit, atau secara *on-demand* saat peserta pertama kali membuka halaman `/dashboard/pembayaran/{order_id}` (halaman ini sudah memiliki logika permintaan token cadangan di `PaymentController::show`).

---

### Butir 4: STATUS DAN ALUR BISNIS (Penolakan Panitia, H-7 Cutoff, & Refund)
* **Status:** **Berisiko**
* **Analisis & Bukti:**
  1. *Lunas Tidak Otomatis Diterima:* Pada `PaymentService::syncPaymentStatus()` (baris 294–301), pembayaran yang lunas selalu beralih ke `EnrollmentStatus::Menunggu` (Menunggu diperiksa panitia), bukan `Aktif`.
  2. *Refund Penuh saat Panitia Menolak:* Pada `RefundService::createRefundForRejectedEnrollment()` (baris 28–72), penolakan panitia terhadap pendaftaran yang telah lunas secara otomatis membuat baris refund sebesar `payment.amount` (biaya pendaftaran + biaya layanan) berstatus `Perlu Dikembalikan`.
  3. *Batas Waktu Pembatalan H-7 WIB:* Pada `Enrollment::cancellationCutoffDate()` (baris 107–121), batas H-7 dihitung presisi menggunakan zona waktu `Asia/Jakarta`:
     `$this->event->starts_at->copy()->timezone('Asia/Jakarta')->subDays($cutoffDays)->endOfDay()`.
     Peserta yang mengajukan pembatalan tepat pada pukul 23:59:59 WIB H-7 diterima; lewat 1 detik (pukul 00:00:00 WIB H-6) tombol hilang dan sistem menolak permohonan.
  4. *Biaya Layanan Pembatalan Mandiri:* Mengikuti parameter `refund_service_fee_refundable` (default: false), di mana biaya layanan tidak dikembalikan jika pembatalan atas inisiatif peserta (`RefundService.php:126–130`).
  5. *TEMUAN BERISIKO - Potensi Refund Ganda pada Persetujuan Pembatalan:*
     Berbeda dengan `createRefundForRejectedEnrollment()` dan `cancelEventAndRefundAll()` yang memiliki guard `firstOrCreate` atau pengecekan refund yang ada, metode `RefundService::approveCancellation()` (baris 139–147) langsung mengeksekusi `Refund::create([...])` tanpa memeriksa apakah pendaftaran tersebut sudah pernah disetujui atau sudah memiliki refund. Jika terjadi *double-click* oleh admin, sistem dapat mencatat dua kali kewajiban pengembalian dana untuk pesanan yang sama.
* **Referensi Bukti:**
  - Berkas: `app/Services/RefundService.php:28-72, 118-160`, `app/Models/Enrollment.php:107-159`.
  - Tes: `test_rejecting_paid_enrollment_creates_full_refund`, `test_participant_cancellation_within_h_minus_7_boundary_wib`, `test_participant_cancellation_past_h_minus_7_is_rejected`, `test_admin_approving_cancellation_releases_seat_and_respects_service_fee_setting`.
* **Rekomendasi Perbaikan:**
  Tambahkan pengecekan idempotensi pada `RefundService::approveCancellation()`:
  `if ($enrollment->cancellation_status === 'disetujui' || Refund::where('enrollment_id', $enrollment->id)->where('type', RefundType::DibatalkanPeserta)->exists()) { throw new DomainException('Pembatalan pendaftaran ini sudah pernah disetujui sebelumnya.'); }`

---

### Butir 5: RAHASIA DAN TATA KELOLA DATA (Kepatuhan UU PDP & Kunci API)
* **Status:** **Aman**
* **Analisis & Bukti:**
  1. *Perlindungan Server Key:* Server key Midtrans hanya tersimpan di `.env`, dimuat melalui `config/services.php:53`, dan diakses melalui `MidtransService::getServerKey()`. Kunci ini tidak pernah dikirim ke view Blade, JavaScript frontend, log aplikasi, maupun respons JSON.
  2. *Keamanan `config:cache`:* Tidak ada satu pun pemanggilan fungsi `env()` di dalam direktori `app/`, `resources/`, maupun `routes/`. Aplikasi 100% aman saat perintah `php artisan config:cache` dijalankan di server produksi.
  3. *Minimisasi Data Pelanggan:* Objek `customer_details` yang dikirim ke Midtrans hanya memuat `first_name`, `email`, dan `phone` (`PaymentService.php:204–208`). NIK, tanggal lahir, dan data profil sensitif lainnya sama sekali tidak dikirim ke pihak ketiga.
  4. *Zero Financial Account Storage:* Tabel `payments` dan `refunds` terbukti steril dari kolom nomor kartu kredit, CVV, bank account, maupun nomor rekening peserta. Pengembalian dana dilakukan langsung via transfer manual bendahara atau dasbor resmi Midtrans.
  5. *Sanitasi Log & Raw Notification:* Log aplikasi hanya mencatat pesan operasional dan ID pesanan. Kolom `raw_notification` pada tabel `payments` difilter hanya menyimpan field non-sensitif (tanpa metadata kartu/rekening).
* **Referensi Bukti:**
  - Berkas: `config/services.php:51-56`, `app/Services/MidtransService.php:11-20`, `app/Services/PaymentService.php:204-208, 265-275`, migrasi database pembayaran.
  - Tes: `test_snap_payload_structure_separates_items_and_excludes_nik`, `test_database_has_zero_bank_account_columns`.

---

### Butir 6: OTORISASI DAN HAK AKSES (RBAC & Audit Trail)
* **Status:** **Aman**
* **Analisis & Bukti:**
  1. *Isolasi Data Peserta:* Route `/dashboard/pembayaran/{order_id}` dilindungi oleh `Gate::authorize('view', $payment)`. Implementasi di `PaymentPolicy::view()` memastikan peserta hanya dapat mengakses pembayarannya sendiri (`$user->id === $payment->user_id`). Percobaan mengakses `order_id` peserta lain langsung menghasilkan error 403 Forbidden.
  2. *Anti-Enumeration:* URL menggunakan identifier `order_id` unik acak (`JLH-2611-X7K9PQ`), bukan ID integer auto-increment.
  3. *Hak Akses Panel Admin:* `PaymentPolicy` dan `RefundPolicy` membatasi akses hanya untuk peran `super_admin` dan `admin_kegiatan`. Peran `editor_konten` ditolak secara mutlak (403 Forbidden).
  4. *Pencatatan Pembayaran Manual:* Tindakan pencatatan pembayaran manual (tunai/transfer) oleh admin mewajibkan alasan (`reason`) dan nomor referensi, serta terekam permanen di tabel `audit_logs` (`AuditLog::log('manual_payment_recorded', ...)`).
  5. *Ekspor Data Pembayaran:* Ekspor CSV menggunakan `CsvSanitizer::sanitizeRow` untuk menetralkan formula injection (`=`, `+`, `-`, `@`) dan tidak memuat kolom NIK.
* **Referensi Bukti:**
  - Berkas: `app/Policies/PaymentPolicy.php`, `app/Policies/RefundPolicy.php`, `app/Filament/Resources/Payments/Tables/PaymentsTable.php:183-368`, `app/Support/CsvSanitizer.php`.
  - Tes: `test_payment_policy_restricts_participant_to_own_payment`, `test_role_permissions_editor_konten_forbidden_from_payments_and_refunds`, `test_payment_csv_export_has_no_nik_and_sanitizes_formula_injection`.

---

### Butir 7: KETAHANAN DAN KEANDALAN (Reliability & Scheduler)
* **Status:** **Berisiko**
* **Analisis & Bukti:**
  1. *Keamanan Endpoint Webhook:* Hanya route `'midtrans/notification'` yang dikecualikan dari proteksi CSRF di `bootstrap/app.php:18–20`. Route pendaftaran dan pembayaran lainnya tetap terlindungi CSRF.
  2. *Pembatasan Laju (Rate Limiting):* Webhook dilindungi `throttle:60,1`, pengecekan status manual `throttle:15,1`, pembatalan `throttle:10,1`, dan permohonan refund `throttle:5,1` (`routes/web.php:237–254`).
  3. *Toleransi Kegagalan Mailer (Queue):* Pengiriman email bukti pembayaran dan notifikasi refund menggunakan antrean (`->queue()`) dan dibungkus blok `try-catch`, sehingga jika server SMTP atau queue offline, alur transaksi tidak mengalami *crash*.
  4. *Scheduled Command:* Perintah `payments:expire-pending` berjalan terjadwal secara `hourly()`, `withoutOverlapping()`, dan `runInBackground()` di `routes/console.php:24–27`.
  5. *TEMUAN BERISIKO - Dampak Matinya Worker Queue & Scheduler:*
     - *Jika Queue Worker Mati:* Email tanda terima dan notifikasi refund tertunda di database antrean. Data transaksi dan hak akses peserta tetap aman di database.
     - *Jika Cron Scheduler Mati:* Status transaksi pending yang kedaluwarsa tidak berubah menjadi `Expired` di admin. Namun, kursi pendaftaran tetap aman dilepas secara *on-the-fly* oleh `Event::usedSeats()` karena filter `expires_at > now()`.
     - *Jika Status API Midtrans Down saat Webhook Masuk:* Controller mengembalikan HTTP `502 Bad Gateway`. Midtrans secara otomatis akan mencoba mengirim ulang webhook beberapa kali, namun sistem lokal belum memiliki tabel log antrean webhook yang gagal divalidasi.
* **Referensi Bukti:**
  - Berkas: `bootstrap/app.php:18-20`, `routes/web.php:236-255`, `routes/console.php:24-27`, `app/Console/Commands/ExpirePendingPaymentsCommand.php`.
* **Rekomendasi Perbaikan:**
  Tambahkan pemantauan (*heartbeat*) pada supervisor Laravel queue dan cron scheduler pada panduan hosting.

---

### Butir 8: TAMPILAN HUKUM DAN PRIVASI (Transparansi Biaya & Syarat)
* **Status:** **Aman**
* **Analisis & Bukti:**
  1. *Transparansi Rincian Biaya:* Baik halaman konfirmasi pendaftaran (`enrollment-confirm.blade.php:147–171`) maupun ringkasan pembayaran (`payment-summary.blade.php:193–224`) menampilkan rincian: Biaya Pendaftaran Pokok, Biaya Layanan Pembayaran, dan Total Tagihan sebelum tombol bayar ditekan.
  2. *Label Tanpa Nama Midtrans:* Sesuai ketetapan pengurus, biaya layanan diberi label "Biaya layanan pembayaran (3%)" dan tidak menyebut nama Midtrans.
  3. *Tautan Dokumen Hukum:* Terdapat tautan terbuka menuju dokumen resmi Kebijakan Pembayaran (`route('kebijakan-pembayaran')`).
  4. *Pernyataan Integritas:* Peserta wajib mencentang persetujuan: *"Saya menyatakan data saya benar sesuai KTP dan saya siap secara fisik dan mental mengikuti kegiatan ini"*.
  5. *Indikator Lingkungan Uji:* Kotak peringatan *"MODE UJI (Sandbox), tidak ada uang sungguhan"* hanya tampil jika variabel `services.midtrans.env !== 'production'` dan otomatis tersembunyi di lingkungan produksi.
* **Referensi Bukti:**
  - Berkas: `resources/views/pages/participant/enrollment-confirm.blade.php`, `resources/views/pages/participant/payment-summary.blade.php`, `app/Services/PaymentService.php:87-101`.
  - Tes: `test_sandbox_banner_visible_only_in_sandbox_mode`.

---

### Butir 9: KEPATUHAN KEPUTUSAN PENGURUS
* **Status:** **Aman**
* **Analisis & Bukti:**
  Seluruh butir keputusan pada `docs/keputusan-pembayaran.md` telah diterapkan secara konsisten pada cabang ini:
  - Pembayaran online hanya untuk jasa pelatihan (tidak ada fitur jual-beli hewan).
  - Biaya diisi manual per kegiatan oleh admin (tidak ada auto-fill harga acuan).
  - Biaya layanan ditanggung peserta (default 3% round up dengan formula `ceil`).
  - Penolakan panitia / pembatalan kegiatan = pengembalian dana PENUH.
  - Pembatalan peserta dibatasi maksimal H-7 WIB, biaya layanan tidak dikembalikan.
  - Nilai bawaan pengaturan di database:
    - `midtrans_enabled`: `false` (Aman, tidak aktif sebelum admin siap).
    - `payment_expiry_hours`: `24` jam.
    - `payment_auto_accept`: `false` (Lunas tidak otomatis diterima).
    - `refund_cutoff_days`: `7` hari.
    - `refund_service_fee_refundable`: `false`.
* **Referensi Bukti:**
  - Berkas: `docs/keputusan-pembayaran.md`, `app/Filament/Pages/ManageSettings.php:155-168`.

---

### Butir 10: KELENGKAPAN TES DAN VALIDITAS PENGUJIAN
* **Status:** **Berisiko**
* **Analisis & Bukti:**
  1. *Cakupan Tes yang Lulus:* Terdapat 20 tes komprehensif pada `tests/Feature/MidtransPaymentCoreTest.php` dan `tests/Feature/PaymentAdminAndRefundTest.php` yang mencakup perhitungan nominal, pemotongan H-7, ekspor steril, otorisasi RBAC, pelepasan kuota, dan signature key. Seluruh rangkaian 217 pengujian aplikasi lulus 100%.
  2. *TEMUAN BERISIKO - Celah Skenario yang Belum Teruji:*
     - Skenario respons webhook dengan status `'failure'` belum diuji (sehingga luput mendeteksi bug mapping status ke Pending).
     - Skenario transaksi kartu kredit dengan `fraud_status: 'deny'` pada status `capture` belum diuji.
     - Skenario perebutan kuota terakhir dengan penundaan latensi HTTP Midtrans belum diuji dalam kondisi *real concurrent thread*.
     - Skenario *double-click* persetujuan refund admin belum diuji terhadap risiko duplikasi baris database.
  3. *Keterbatasan Mocking:* Seluruh pengujian saat ini mengandalkan `Http::fake()`. Belum ada pengujian *end-to-end* yang membuktikan format respons string desimal riil dari Midtrans Sandbox atau interaksi JavaScript `snap.js` di browser pengguna.
* **Referensi Bukti:**
  - Berkas: `tests/Feature/MidtransPaymentCoreTest.php`, `tests/Feature/PaymentAdminAndRefundTest.php`.

---

## 3. Matriks Rekomendasi Tindakan per Prioritas

### Prioritas 1: KRITIS (Wajib Diperbaiki Sebelum Masuk Produksi)
1. **Perbaiki Pemetaan Status Midtrans `failure` dan `fraud_status: deny`:**
   Pada `app/Services/PaymentService.php` method `mapMidtransStatus`:
   - Tambahkan pemetaan eksplisit `'failure' => PaymentStatus::Failed`.
   - Ubah logika `capture` menjadi: `($fraudStatus === 'accept') ? PaymentStatus::Paid : (($fraudStatus === 'challenge') ? PaymentStatus::Pending : PaymentStatus::Failed)`.
2. **Keluarkan Pemanggilan HTTP Snap API dari Transaksi Database (Kurangi Lock Contention):**
   Pada `app/Services/EnrollmentService.php` method `enroll`:
   - Di dalam blok `DB::transaction()`, simpan `Payment` berstatus pending dengan `snap_token = null`.
   - Lakukan panggilan `$paymentService->midtransService->createSnapTransaction()` **setelah** commit database selesai, atau manfaatkan logika permintaan token *on-demand* yang sudah tersedia di `PaymentController::show()`.

### Prioritas 2: PENTING (Stabilitas & Integritas Data)
1. **Proteksi Idempotensi Pembatalan Admin:**
   Di `app/Services/RefundService.php` method `approveCancellation()`, tambahkan pengecekan apakah enrollment sudah berstatus `Ditolak` atau sudah memiliki catatan refund sebelum menjalankan `Refund::create()`.
2. **Proteksi Status Terminal Non-Paid pada Webhook:**
   Di `app/Services/PaymentService.php` method `syncPaymentStatus()`, cegah status `Expired` dan `Cancelled` agar tidak dapat diubah kembali menjadi `Pending` oleh notifikasi webhook yang datang terlambat.
3. **Validasi Awal Gross Amount di Webhook:**
   Di `app/Http/Controllers/MidtransWebhookController.php`, periksa apakah `(int) round((float) $grossAmount) === (int) $payment->amount` sebelum memanggil `getTransactionStatus()`.

### Prioritas 3: SARAN (Peningkatan UX & Operasional)
1. **Informasi Batas QRIS untuk Transaksi Besar:**
   Tampilkan catatan pada instruksi pembayaran bahwa pembayaran di atas Rp 5.000.000 disarankan menggunakan Virtual Account atau Kartu Kredit karena regulasi batas transaksi QRIS Bank Indonesia.
2. **Log Audit Penolakan Webhook:**
   Sediakan tabel/pencatatan log khusus di Filament untuk memantau request webhook yang gagal divalidasi (misal signature tidak cocok).

---

## 4. Daftar Uji Manual Sandbox yang Masih Diperlukan

Lakukan pengujian manual berikut di peramban web menggunakan akun Midtrans Sandbox nyata sebelum aktivasi produksi:

- [ ] **1. Simulasi Pembayaran Virtual Account (BCA / Mandiri / BRI / BNI / Permata):**
  Lakukan pendaftaran pada kegiatan Bimtek (Rp 500.000 + 3% biaya layanan = Rp 515.000). Salin nomor VA dari pop-up Snap, bayar melalui simulator Midtrans, pastikan status halaman otomatis berubah menjadi Lunas dan pendaftaran berstatus Menunggu Diperiksa.
- [ ] **2. Simulasi Pembayaran QRIS (GoPay / ShopeePay):**
  Buka simulator QRIS Midtrans, pindai QR code yang tampil di layar desktop, konfirmasi pembayaran, dan verifikasi status lunas.
- [ ] **3. Simulasi Kartu Kredit Sukses, Challenge, dan Ditolak:**
  Gunakan nomor kartu uji resmi Midtrans (3D Secure). Uji transaksi berhasil (OTP 112233), uji kartu limit habis / ditolak, dan pastikan status tertangani dengan baik.
- [ ] **4. Uji Tombol "Cek Status" Tanpa Webhook:**
  Lakukan pembayaran di simulator Midtrans, jangan jalankan webhook, lalu klik tombol "Cek Status" di halaman `/dashboard/pembayaran/{order_id}`. Pastikan sistem berhasil menarik status lunas langsung dari Status API.
- [ ] **5. Uji Pembatalan Peserta Sebelum dan Sesudah H-7 WIB:**
  - Daftarkan akun pada kegiatan dengan tanggal mulai H-10, ajukan pembatalan, pastikan alasan terkirim ke panel admin.
  - Buat kegiatan dengan tanggal mulai H-5, pastikan tombol "Ajukan Pembatalan" tidak muncul dan tombol WhatsApp sekretariat tampil menggantikannya.
- [ ] **6. Uji Pembatalan Kegiatan oleh Panitia & Refund Rekap:**
  Pada dasbor admin Filament, klik aksi "Batalkan Kegiatan & Refund" pada kegiatan yang memiliki peserta lunas. Pastikan semua peserta tercatat pada tabel `refunds` dan email notifikasi santun terkirim ke alamat email peserta.
- [ ] **7. Uji Transaksi Bernominal Besar (Pelatihan TOT > Rp 5.000.000):**
  Lakukan pendaftaran pada kegiatan dengan biaya Rp 5.200.000 (+ Rp 156.000 biaya layanan = Rp 5.356.000). Pastikan antarmuka Snap membuka metode Virtual Account dan Kartu Kredit dengan lancar.


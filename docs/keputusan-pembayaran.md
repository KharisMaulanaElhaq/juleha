# Keputusan Pengurus & Kepatuhan Pembayaran DPD JULEHA Brebes

Dokumen ini merupakan **Single Source of Truth (SSOT)** mengenai kebijakan biaya, alur pembayaran, kepatuhan gerbang pembayaran (Midtrans), dan syarat kepesertaan kegiatan DPD Juru Sembelih Halal (JULEHA) Kabupaten Brebes.

---

## 1. Lingkup Transaksi Online & Sifat Layanan

1. **Hanya untuk Jasa Pelatihan & Fasilitasi Sertifikasi:**
   - Pembayaran online melalui website/Midtrans **hanya dan semata-mata** untuk biaya pendaftaran kegiatan resmi DPD JULEHA Kabupaten Brebes (Bimbingan Teknis, Sertifikasi Kompetensi, dan Training of Trainer).
   - **TIDAK ADA transaksi jual beli hewan, paket hewan, maupun pemesanan hewan potong** pada sistem website.
   - DPD JULEHA Kabupaten Brebes **bukan penjual hewan** dan **tidak menyediakan hewan ternak**.

2. **Layanan Aqiqah & Qurban (Non-Online / Layanan Sekretariat):**
   - Layanan penyembelihan dan pengolahan hingga siap dimasak oleh juru sembelih halal DPD JULEHA Kabupaten Brebes.
   - Biaya disepakati langsung oleh pemohon dengan juru sembelih terkait.
   - DPD JULEHA tidak menjual maupun menyediakan hewan, dan layanan ini **tidak dibayar melalui website**, melainkan dilayani secara langsung/manual melalui koordinasi sekretariat via WhatsApp.

---

## 2. Penetapan Biaya Kegiatan (Events Fee)

1. **Harga Diisi Manual per Kegiatan oleh Admin:**
   - Biaya pendaftaran diisi langsung oleh admin pada setiap kegiatan (`events.fee`).
   - Nilai harga acuan **JANGAN** diisi otomatis (tidak boleh di-hardcode ke database atau auto-fill tanpa persetujuan admin).
   - Format penyimpanan: integer (Rupiah).
   - Jika belum ditetapkan: bernilai `null` / kosong. Tampil di publik sebagai: **"Biaya akan diumumkan"**.
   - Jika gratis: bernilai `0`. Tampil di publik sebagai: **"Gratis"**.
   - Jika berbayar: tampil dengan pemisah ribuan titik (contoh: **"Rp 500.000"**).
   - Tombol bayar/pendaftaran berbayar **tidak boleh ditampilkan** jika kegiatan berbayar belum ditetapkan nominalnya.

2. **Harga Acuan (Referensi Pengurus):**
   - **Bimtek Juru Sembelih Halal:** Acuan Rp 500.000 per peserta.
   - **Sertifikasi Kompetensi BNSP:** Acuan Rp 2.500.000 per peserta (sudah termasuk semua biaya, termasuk uji LSP; rincian teks ditulis admin di kolom `fee_description`). Biaya ditagih oleh DPD saat pendaftaran.
   - **Training of Trainer (TOT):** Acuan angkatan terdekat Rp 5.200.000 per peserta (ditetapkan spesifik per angkatan).

3. **Transparansi Komponen Biaya:**
   - Setiap kegiatan berbiaya dilengkapi kolom `fee_description` (rincian fasilitas yang diperoleh peserta, misalnya: modul, konsumsi, sertifikat pelatihan, uji kompetensi, dll) dan `fee_note` (catatan tambahan).

---

## 3. Biaya Layanan Pembayaran (Payment Service Fee)

1. **Dibebankan Kepada Peserta:**
   - Biaya layanan pembayaran online ditanggung oleh peserta yang mendaftar.
2. **Perhitungan Server-Side (Aman):**
   - Dihitung sepenuhnya di sisi server menggunakan parameter konfigurasi di `settings`:
     - `payment_service_fee_percent` (default: `3.00` atau 3% dari biaya pendaftaran).
     - `payment_service_fee_cap` (nominal batas atas dalam Rupiah, opsional; jika kosong = tanpa batas maksimal).
   - Formula perhitungan:
     ```php
     $calculatedFee = (int) ceil(($eventFee * $percent) / 100);
     if ($cap !== null && $cap > 0) {
         $calculatedFee = min($calculatedFee, $cap);
     }
     ```
   - Nilai selalu dibulatkan ke atas ke Rupiah penuh (`ceil`).
3. **Penyajian Transparan:**
   - Ditampilkan sebagai baris terpisah berlabel **"Biaya layanan pembayaran (3%)"** (atau sesuai persentase yang aktif).
   - **DILARANG** melabelinya sebagai "Biaya Midtrans".
   - Wajib menjadi item terpisah pada array `item_details` Snap Midtrans.
   - Tampilkan rincian (Biaya Pendaftaran, Biaya Layanan Pembayaran, dan Total) tepat sebelum tombol Bayar.
4. **Peringatan & Selisih Biaya:**
   - Di Pengaturan Pembayaran admin, cantumkan peringatan bahwa tarif Midtrans berbeda-beda untuk tiap metode pembayaran (QRIS, VA, Kartu Kredit, E-Wallet).
   - Biaya layanan yang melebihi tarif riil Midtrans dicatat sebagai pemasukan organisasi DPD JULEHA Brebes dan wajib dijelaskan secara terbuka dalam dokumen **Kebijakan Pembayaran**.

---

## 4. Kebijakan Pembatalan & Pengembalian Dana (Refund)

1. **Pembatalan oleh Peserta:**
   - Pengajuan pembatalan wajib menyertakan alasan yang logis dan dinilai oleh panitia.
   - Hanya dapat diajukan paling lambat **7 hari sebelum hari pelaksanaan kegiatan (H-7)** waktu Indonesia Barat (WIB).
   - Melewati batas H-7, pembatalan tidak dapat diterima dan biaya tidak dapat dikembalikan.
   - Apabila disetujui panitia: **Biaya layanan pembayaran TIDAK dikembalikan** (hanya biaya pokok pendaftaran yang dikembalikan).
2. **Ditolak oleh Panitia atau Kegiatan Dibatalkan oleh Panitia:**
   - Jika pendaftaran ditolak oleh panitia (misal kuota habis atau verifikasi administratif tidak memenuhi kriteria) setelah pembayaran lunas, atau kegiatan dibatalkan sepihak oleh panitia:
   - **Dikembalikan PENUH termasuk biaya layanan pembayaran.**
   - *(Catatan: Poin pengembalian biaya layanan ini ditandai sebagai PERLU KONFIRMASI PENGURUS).*
3. **Mekanisme Pengembalian Dana:**
   - Dilakukan melalui fitur refund pada dasbor resmi Midtrans atau transfer manual oleh Bendahara DPD JULEHA Brebes.
   - Sistem aplikasi web DPD JULEHA Brebes **TIDAK menyimpan data rekening bank peserta** demi keamanan dan privasi data.

---

## 5. Syarat Peserta & Verifikasi Identitas

1. **Teks Syarat Peserta (`events.requirements`):**
   - Ditampilkan di halaman detail kegiatan **SEBELUM** alur pembayaran.
   - Nilai awal default:
     > *"Data diri (nama dan NIK) sesuai KTP; siap secara fisik dan mental."*
2. **Pernyataan Integritas Peserta:**
   - Pada saat konfirmasi pendaftaran, peserta wajib mencentang kotak pernyataan:
     > *"Saya menyatakan data saya benar sesuai KTP dan saya siap secara fisik dan mental mengikuti kegiatan ini"*
   - Disimpan pada sistem pendaftaran (`enrollments`) sebagai:
     - `statement_agreed` (boolean: true)
     - `statement_agreed_at` (timestamp waktu persetujuan WIB)
3. **Batasan Privasi Data (Kepatuhan UU PDP No. 27/2022):**
   - **DILARANG** meminta, mengumpulkan, atau menyimpan data kesehatan, riwayat medis, diagnosis penyakit, maupun foto fisik/scan KTP.
   - Panitia memeriksa kesesuaian nama dan NIK secara manual pada tahap status `Menunggu diperiksa`.
   - Aplikasi **tidak mengklaim** melakukan verifikasi otomatis atau integrasi dengan server Dukcapil Kemendagri.

---

## 6. Analisis Batas Nominal Transaksi Midtrans (Transaksi Besar)

Untuk kegiatan bernominal besar (seperti Pelatihan TOT Rp 5.200.000 + biaya layanan), berikut batasan transaksi metode pembayaran Midtrans:

| Metode Pembayaran | Batas Nominal Transaksi | Status Ketersediaan untuk > Rp 5.000.000 | Catatan & Penanganan Sistem |
| :--- | :--- | :--- | :--- |
| **Virtual Account (VA)** (BCA, Mandiri, BNI, BRI, Permata) | Hingga Rp 100.000.000 per transaksi | **Tersedia (Sangat Direkomendasikan)** | Bebas limit transaksi harian reguler; sangat cocok untuk pembayaran pelatihan & sertifikasi. |
| **Kartu Kredit / Debit Online (Visa/Mastercard/JCB)** | Sesuai limit kartu kredit pemegang | **Tersedia (Direkomendasikan)** | Mendukung nominal besar dengan otentikasi 3D Secure (OTP Bank). |
| **QRIS (GoPay, Dana, LinkAja, BCA, dll)** | Batas standar Bank Indonesia: **Maksimum Rp 5.000.000 per transaksi** (beberapa PJP menetapkan limit dinamis s.d. Rp 10.000.000) | **Kemungkinan Tidak Tersedia / Ditolak Otomatis** | Jika transaksi melebihi Rp 5.000.000, metode QRIS dapat tidak muncul di Snap atau gagal diproses oleh aplikasi dompet digital. |
| **GoPay / ShopeePay / E-Wallet** | Pengguna reguler/unverified: maks. Rp 2.000.000. Pengguna verified/Plus: maks. Rp 10.000.000 / Rp 20.000.000 saldo bulanan | **Terbatas / Berisiko Gagal** | Terkendala saldo maksimum e-wallet atau limit transaksi individual pengguna. |

**Tindakan Sistem:**
- Pada instruksi pembayaran, tampilkan pesan informatif:
  > *"Untuk transaksi di atas Rp 5.000.000, kami menyarankan menggunakan metode Transfer Bank (Virtual Account) atau Kartu Kredit demi kelancaran otorisasi pembayaran Anda."*

---

## 7. Konfigurasi Midtrans & Keamanan Rekening

1. **Akun Rekening Penerima:**
   - Rekening penerima dana harus atas nama resmi organisasi (atau sesuai ketetapan pengurus) dan dikelola langsung pada dasbor Midtrans Merchant.
   - Aplikasi website **tidak menyimpan data nomor rekening atau credential perbankan**.
2. **Kunci API & Konfigurasi Lingkungan (`.env`):**
   - Seluruh kredensial Midtrans (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`, dll) dibaca dari file `.env`.
   - Kode aplikasi tidak terikat pada jenis akun tertentu (perorangan vs badan usaha) sehingga fleksibel diganti tanpa perubahan kode.
3. **Standar Waktu & Mata Uang:**
   - Semua tanggal dan batas waktu mengacu pada **Waktu Indonesia Barat (WIB)**.
   - Semua nominal disajikan dalam satuan **Rupiah (IDR / Rp)** dengan tanda pemisah ribuan titik (`.`).

---

## 8. Hal-Hal yang Masih Terbuka (Perlu Konfirmasi Pengurus)

Daftar berikut merupakan butir kebijakan yang masih terbuka dan menunggu keputusan rapat pleno pengurus DPD JULEHA Brebes:

1. **Nominal Pasti TOT per Angkatan:** Apakah Rp 5.200.000 sudah final untuk angkatan terdekat atau dapat disesuaikan dengan paket akomodasi?
2. **Rincian Perjanjian Biaya Uji LSP:** Konfirmasi resmi bahwa biaya sertifikasi Rp 2.500.000 sudah meng-cover seluruh komponen biaya asesmen/uji kompetensi langsung ke pihak LSP mitra tanpa pungutan tambahan.
3. **Pengembalian Biaya Layanan jika Ditolak Panitia:** Apakah DPD menanggung biaya layanan pembayaran (selisih payment gateway) secara penuh saat mengembalikan dana peserta yang ditolak?
4. **Batas Atas (Cap) Biaya Layanan Pembayaran:** Apakah akan diberlakukan nominal maksimal tertentu (misal cap Rp 50.000) atau flat 3% tanpa batas?
5. **Jangka Waktu SLA Pengembalian Dana:** Berapa hari kerja standar pengembalian dana (misal 7-14 hari kerja)?
6. **Bagi Hasil Layanan Sembelih Offline:** Apakah DPD JULEHA Brebes menerima infaq/kontribusi administrasi dari juru sembelih yang bertugas melayani qurban/aqiqah masyarakat?
7. **Bentuk Legal Akun Midtrans:** Penetapan final apakah menggunakan entitas perorangan ketua/bendahara atau legalitas perkumpulan badan usaha.


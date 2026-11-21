# Dokumentasi Integrasi Gerbang Pembayaran Midtrans Snap
**DPD JULEHA (Juru Sembelih Halal) Kabupaten Brebes**

Dokumen ini memuat panduan teknis, tata kelola keamanan, alur pengujian Sandbox, checklist kesiapan produksi, serta SOP rekonsiliasi dan pengembalian dana (*refund*) resmi untuk modul pembayaran pendaftaran kegiatan online DPD JULEHA Kabupaten Brebes.

---

## 1. Lingkungan & Kredensial API

Integrasi menggunakan modul **Midtrans Snap API** dengan HTTP Client terisolasi yang kompatibel dengan PHP 8.3 dan Laravel 11. Seluruh transaksi di server diverifikasi melalui tanda tangan kriptografis **SHA-512** dan pencocokan ke **Status API Midtrans**.

### Variabel Lingkungan (`.env`)

```ini
# Status Lingkungan: sandbox (uji coba) atau production (resmi)
MIDTRANS_ENV=sandbox

# Kunci Server & Kunci Klien Resmi dari Dasbor Midtrans
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxxxxxxxxx

# Konfigurasi Keamanan Tambahan
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```

> **PERINGATAN KEAMANAN**: Kunci Server (`MIDTRANS_SERVER_KEY`) bersifat sangat rahasia (*secret*). Kunci ini **HANYA** boleh berada di berkas `.env` server dan tidak boleh dimasukkan ke dalam repositori git atau terekspos ke sisi peramban (*browser*).

---

## 2. Pengaturan URL Integrasi pada Dasbor Midtrans

Pada Dasbor Midtrans (*Sandbox* maupun *Production*), buka menu **Settings > Configuration** lalu masukkan alamat tautan berikut:

| Nama Pengaturan | Nilai URL | Catatan Teknis |
|---|---|---|
| **Payment Notification URL** | `https://domainanda.com/midtrans/notification` | Wajib HTTPS, publik, tanpa redirect (301/302). Webhook ini menerima payload notifikasi status HTTP POST. |
| **Finish Redirect URL** | `https://domainanda.com/dashboard` | Tautan peramban peserta setelah pembayaran sukses. |
| **Unfinish Redirect URL** | `https://domainanda.com/dashboard` | Tautan peramban peserta jika menutup pop-up sebelum bayar. |
| **Error Redirect URL** | `https://domainanda.com/dashboard` | Tautan peramban peserta jika transaksi ditolak/gagal. |

---

## 3. Alur Transaksi & Validasi Webhook

```
[Peserta] -> Mendaftar Kegiatan (Biaya > 0)
    |
    v
[Server DPD] -> Hitung Amount (Biaya Pokok + Biaya Layanan Server)
    |        -> Generate Order ID Unik (JLH-YYMM-XXXXXX)
    |        -> Buat Snap Token ke Midtrans Snap API (customer_details TANPA NIK)
    v
[Browser]   -> Snap Pop-up Terbuka (Pilih Metode Bayar)
    |
    v (Peserta Menyelesaikan Pembayaran)
[Midtrans]  -> Mengirim Webhook POST ke /midtrans/notification
    |
    v
[Server DPD] -> Validasi Signature Key (SHA512: order_id + status_code + gross_amount + server_key)
             -> Validasi Ulang ke Status API Midtrans (https://api.sandbox.midtrans.com/v2/{order_id}/status)
             -> Update payments: status=paid, paid_at=now
             -> Update enrollments: status=menunggu (Menunggu Diperiksa Panitia)
             -> Kirim Email Bukti Pembayaran (Queue)
```

> **Aturan Bisnis Penting**: Sesuai Keputusan Pengurus DPD JULEHA Brebes, pembayaran yang berstatus lunas **TIDAK OTOMATIS DITERIMA**. Status pendaftaran menjadi `menunggu` (Menunggu diperiksa) agar panitia dapat memeriksa kecocokan identitas secara manual.

---

## 4. Metode Pengujian pada Lingkungan Sandbox

Gunakan kartu uji dan simulator resmi Midtrans untuk pengujian:

### A. Kartu Kredit Simulator (3D Secure)
- Nomor Kartu: `4811 1111 1111 1114`
- CVV: `123`
- Berlaku Hingga: Bulan dan tahun di masa depan (misal: `12/28`)
- OTP 3DS: `112233`

### B. Virtual Account (VA) Simulator
- Buka simulator Midtrans: [https://simulator.sandbox.midtrans.com/](https://simulator.sandbox.midtrans.com/)
- Pilih bank (BCA / BNI / BRI / Mandiri / Permata).
- Salin nomor Virtual Account yang muncul di antarmuka Snap, tempelkan ke simulator, dan klik tombol "Inquire & Pay".

### C. QRIS / GoPay Simulator
- Gunakan simulator QRIS Midtrans atau pemindai kode QR uji resmi Midtrans.

---

## 5. Prosedur Rekonsiliasi & Pengembalian Dana (Refund)

### Aturan Biaya Layanan Pengembalian Dana:
1. **Ditolak Panitia**: Pengembalian dana **PENUH** (Biaya pendaftaran + biaya layanan pembayaran).
2. **Kegiatan Dibatalkan Panitia**: Pengembalian dana **PENUH**.
3. **Pembatalan Mandiri oleh Peserta (Sebelum Batas H-7)**: Hanya biaya pendaftaran pokok yang dikembalikan. Biaya layanan pembayaran **TIDAK DIKEMBALIKAN** (kecuali opsi pengembalian biaya layanan diaktifkan oleh Super Admin di Pengaturan Pembayaran).
4. **Pembatalan Peserta Lewat Batas H-7**: Tombol mandiri dinonaktifkan di portal. Peserta harus berkonsultasi langsung ke WhatsApp Sekretariat DPD JULEHA Brebes.

### Alur Eksekusi Pengembalian Dana:
1. Permohonan refund tercatat di panel admin pada menu **Kegiatan > Pengembalian Dana** (`RefundResource`) dengan status awal `Perlu Dikembalikan`.
2. Bendahara DPD JULEHA Brebes melakukan salah satu cara:
   - **Metode A (Melalui Dasbor Midtrans)**: Untuk transaksi Kartu Kredit atau e-Wallet yang mendukung tombol Refund di portal Midtrans.
   - **Metode B (Transfer Manual Organisasi)**: Untuk metode Virtual Account atau QRIS bank yang tidak mendukung refund otomatis perbankan. Bendahara menghubungi peserta via WhatsApp/email resmi dan mentransfer dana dari rekening DPD.
3. Setelah dana dikirimkan, admin/bendahara menekan tombol **"Tandai Selesai"** pada baris refund terkait dan wajib memasukkan nomor referensi bukti transfer (misal: `Transfer BCA Ref #99281729`).
4. Aksi pencatatan selesai ini secara otomatis:
   - Mengubah status refund menjadi `Selesai`.
   - Mengubah status pembayaran menjadi `Refunded` atau `Partially Refunded`.
   - Mencatat identitas admin pemroses di `audit_logs`.
   - Mengirimkan email notifikasi konfirmasi kepada peserta.

---

## 6. Checklist Peluncuran ke Produksi (*Production Readiness*)

Sebelum mengaktifkan `MIDTRANS_ENV=production`:

- [ ] **1. Legalitas Akun Midtrans**: Akun merchant Midtrans telah diverifikasi penuh (perorangan/badan usaha) oleh tim Midtrans.
- [ ] **2. Rekening Penarikan Dana (Payout Account)**: Nomor rekening bank penerima pencairan hasil transaksi pendaftaran telah didaftarkan di portal Midtrans atas nama resmi organisasi DPD JULEHA Brebes.
- [ ] **3. Kunci Produksi**: Ganti `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` di server hosting produksi dengan Production Keys resmi.
- [ ] **4. Webhook URL HTTPS**: Pastikan sertifikat SSL server valid dan URL `https://julehabrebes.web.id/midtrans/notification` dapat diakses dari luar tanpa blokir WAF/firewall cPanel.
- [ ] **5. Kebijakan Pembayaran Publik**: Pastikan dokumen hukum `kebijakan-pembayaran` sudah berstatus *Published* dan tidak lagi memuat penanda draf `[ISI]`.
- [ ] **6. Biaya Layanan Server**: Pastikan persentase biaya layanan (default 3%) telah disetujui pengurus pada menu Pengaturan Pembayaran di admin panel.

---

## 7. Masalah Umum & Cara Penanganan (*Troubleshooting*)

| Gejala Galat | Penyebab | Solusi |
|---|---|---|
| **Invalid Signature Key (401)** | Kunci Server di `.env` berbeda dengan akun Midtrans yang mengirim webhook. | Periksa kecocokan `MIDTRANS_SERVER_KEY` di dasbor Midtrans (pastikan bukan kunci Sandbox yang dipakai di Produksi). |
| **Notification URL HTTP 301/302** | URL webhook mengarah ke HTTP bukan HTTPS, atau trailing slash redirect. | Masukkan URL lengkap `https://...` di dasbor Midtrans dan pastikan tidak ada aturan redirect di `.htaccess`. |
| **Tombol Bayar Tidak Muncul** | Pengaturan `midtrans_enabled` belum diaktifkan atau konfigurasi kunci belum lengkap. | Buka menu Pengaturan Pembayaran di panel admin, aktifkan opsi "Aktifkan Pembayaran Online". |
| **Order ID Duplikat (400)** | Percobaan pembuatan Snap token dengan order_id yang pernah dibuat sebelumnya. | Sistem secara otomatis men-generate kode acak baru `JLH-YYMM-XXXXXX` jika pembayaran sebelumnya dibatalkan atau kedaluwarsa. |
| **Refund Tidak Tersedia di Dasbor Midtrans** | Metode pembayaran tertentu (misal: VA Bank Mandiri/BCA lama) tidak mendukung refund API langsung. | Gunakan transfer manual oleh Bendahara dan tandai selesai di menu Pengembalian Dana dengan bukti referensi. |


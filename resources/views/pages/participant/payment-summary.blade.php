@extends('layouts.portal')

@section('title', 'Pembayaran Pendaftaran – ' . ($payment->order_id ?? 'JULEHA'))
@section('meta_description', 'Rincian pembayaran biaya pendaftaran kegiatan DPD JULEHA Kabupaten Brebes.')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    
    <!-- Tombol Navigasi Kembali -->
    <div class="flex items-center justify-between">
        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl portal-surface border portal-border portal-text text-xs sm:text-sm font-semibold hover:portal-surface-subtle shadow-xs transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5 text-[var(--primary)]"></i>
            <span>Kembali ke Dashboard</span>
        </a>
        <div class="text-xs portal-text-muted">
            Order ID: <span class="font-mono font-bold portal-text">{{ $payment->order_id }}</span>
        </div>
    </div>

    <!-- Alert Notifikasi Flash -->
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs sm:text-sm flex items-center gap-2.5">
            <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 rounded-xl portal-badge-danger border portal-border text-xs sm:text-sm flex items-center gap-2.5">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if(session('info'))
        <div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-300 dark:border-blue-800 text-blue-800 dark:text-blue-300 text-xs sm:text-sm flex items-center gap-2.5">
            <i data-lucide="info" class="w-4 h-4 shrink-0 text-blue-600 dark:text-blue-400"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    @if(session('warning'))
        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-xs sm:text-sm flex items-center gap-2.5">
            <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    <!-- Penanda Lingkungan Uji (HANYA tampil pada mode Sandbox) -->
    @if($isSandbox)
        <div class="p-3.5 rounded-xl bg-amber-100/90 dark:bg-amber-900/40 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-xs sm:text-sm flex items-start gap-2.5 shadow-xs">
            <i data-lucide="flask-conical" class="w-4 h-4 shrink-0 text-amber-700 dark:text-amber-400 mt-0.5"></i>
            <div>
                <strong class="font-bold uppercase tracking-wide">MODE UJI (Sandbox), tidak ada uang sungguhan</strong>
                <p class="text-[11px] sm:text-xs text-amber-800 dark:text-amber-300 mt-0.5">
                    Sistem saat ini beroperasi pada lingkungan pengujian Midtrans Sandbox. Gunakan nomor kartu uji atau simulator virtual account resmi Midtrans untuk mencoba alur pembayaran.
                </p>
            </div>
        </div>
    @endif

    <!-- Status Pengembalian Dana (Refund) Bila Ada -->
    @if($payment->refund || $payment->status === \App\Enums\PaymentStatus::Refunded || $payment->status === \App\Enums\PaymentStatus::PartiallyRefunded)
        @php
            $refund = $payment->refund;
            $refundStatus = $refund?->status ?? \App\Enums\RefundStatus::PerluDikembalikan;
            $refundAmount = $refund?->amount ?? $payment->amount;
        @endphp
        <div class="p-4 sm:p-5 rounded-2xl border {{ $refundStatus === \App\Enums\RefundStatus::Selesai ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200' }} space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 font-bold text-sm sm:text-base">
                    <i data-lucide="{{ $refundStatus === \App\Enums\RefundStatus::Selesai ? 'check-check' : 'receipt-refund' }}" class="w-5 h-5 {{ $refundStatus === \App\Enums\RefundStatus::Selesai ? 'text-emerald-600' : 'text-amber-600' }}"></i>
                    <span>Status Pengembalian Dana (Refund)</span>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $refundStatus->badgeClasses() }}">
                    {{ $refundStatus->label() }}
                </span>
            </div>

            <div class="text-xs space-y-1.5 leading-relaxed">
                <div class="flex items-center justify-between">
                    <span class="text-gray-600 dark:text-gray-400">Nominal yang Dikembalikan:</span>
                    <strong class="text-sm font-bold {{ $refundStatus === \App\Enums\RefundStatus::Selesai ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-400' }}">
                        Rp {{ number_format($refundAmount, 0, ',', '.') }}
                    </strong>
                </div>

                @if($refund && $refund->reason)
                    <div class="pt-1">
                        <span class="text-gray-600 dark:text-gray-400 block font-medium">Alasan / Jenis Pengembalian:</span>
                        <p class="italic text-gray-800 dark:text-gray-200">{{ $refund->type?->label() ?? 'Pengembalian' }}: "{{ $refund->reason }}"</p>
                    </div>
                @endif

                @if($refund && $refund->notes)
                    <div class="p-2.5 rounded-xl bg-white/70 dark:bg-gray-800/70 border border-gray-200 dark:border-gray-700 text-[11px] mt-1">
                        <span class="font-semibold block text-gray-700 dark:text-gray-300">Catatan / Bukti Panitia:</span>
                        <p class="text-gray-800 dark:text-gray-200">{{ $refund->notes }}</p>
                    </div>
                @endif

                <p class="text-[11px] text-gray-500 dark:text-gray-400 pt-1">
                    * Estimasi proses pengembalian dana 7-14 hari kerja melalui metode pembayaran asal atau transfer manual oleh Bendahara DPD JULEHA Brebes. Aplikasi ini tidak menyimpan data rekening bank.
                </p>
            </div>
        </div>
    @endif

    <!-- Status Pembayaran Lunas -->
    @if($payment->isPaid())
        <div class="p-4 sm:p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 space-y-2">
            <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300 font-bold text-sm sm:text-base">
                <i data-lucide="check-check" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
                <span>Pembayaran Diterima</span>
            </div>
            <p class="text-xs sm:text-sm leading-relaxed text-emerald-800 dark:text-emerald-300">
                Pembayaran Anda telah diverifikasi oleh sistem. <strong>Pendaftaran Anda sedang diperiksa panitia DPD JULEHA Brebes</strong> untuk memastikan kelengkapan data. Anda akan mendapatkan notifikasi status berikutnya melalui email dan portal peserta.
            </p>
            @if($payment->paid_at)
                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 pt-1">
                    Waktu Bayar: {{ $payment->paid_at->timezone('Asia/Jakarta')->translatedFormat('l, d F Y - H:i') }} WIB
                </div>
            @endif
        </div>
    @elseif($payment->isExpired())
        <div class="p-4 rounded-xl bg-gray-100 dark:bg-gray-800/80 border border-gray-300 dark:border-gray-700 text-gray-800 dark:text-gray-300 space-y-1">
            <div class="flex items-center gap-2 font-bold text-xs sm:text-sm text-gray-700 dark:text-gray-200">
                <i data-lucide="clock-alert" class="w-4 h-4 text-gray-500"></i>
                <span>Pesanan Kedaluwarsa</span>
            </div>
            <p class="text-xs text-gray-600 dark:text-gray-400">
                Batas waktu pembayaran telah habis. Kursi pendaftaran telah dilepas kembali ke kuota umum kegiatan. Silakan daftar ulang bila masih berminat dan kuota tersedia.
            </p>
        </div>
    @elseif($payment->status === \App\Enums\PaymentStatus::Cancelled)
        <div class="p-4 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-300 space-y-1">
            <div class="flex items-center gap-2 font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-200">
                <i data-lucide="ban" class="w-4 h-4 text-slate-500"></i>
                <span>Pesanan Dibatalkan</span>
            </div>
            <p class="text-xs text-slate-600 dark:text-slate-400">
                Pesanan pembayaran ini telah dibatalkan oleh peserta. Kursi pendaftaran telah dilepaskan kembali.
            </p>
        </div>
    @endif

    <!-- Kartu Rincian Pesanan -->
    <div class="portal-card overflow-hidden">
        
        <!-- Header Kartu -->
        <div class="p-5 sm:p-6 portal-surface-subtle border-b portal-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider portal-badge-neutral">
                    {{ $event->type?->label() ?? 'Kegiatan' }}
                </span>
                <h1 class="text-lg sm:text-xl font-bold portal-text mt-1">
                    Ringkasan Pesanan Pembayaran
                </h1>
                <p class="text-xs portal-text-muted mt-0.5">
                    Dibuat pada: {{ $payment->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                </p>
            </div>
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $payment->status->badgeClasses() }}">
                    {{ $payment->status->label() }}
                </span>
            </div>
        </div>

        <div class="p-5 sm:p-6 space-y-5">
            
            <!-- Rincian Kegiatan -->
            <div class="portal-surface-subtle p-4 rounded-xl border portal-border space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider portal-text-muted block">
                    Kegiatan:
                </span>
                <div class="font-bold text-base portal-text">
                    {{ $event->title }}
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs portal-text-muted pt-2 border-t portal-border">
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 portal-text-muted"></i>
                        <span>{{ $event->starts_at?->translatedFormat('l, d F Y - H:i') }} WIB</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5 portal-text-muted"></i>
                        <span>{{ $event->location }}</span>
                    </div>
                </div>
            </div>

            <!-- Rincian Biaya Transparan -->
            <div class="p-4 rounded-xl portal-surface-subtle border portal-border space-y-2.5">
                <span class="text-xs font-bold portal-text uppercase tracking-wider block">
                    Rincian Tagihan
                </span>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between portal-text-muted">
                        <span>Biaya Pendaftaran Kegiatan</span>
                        <span class="font-semibold portal-text">{{ $payment->formattedBaseAmount() }}</span>
                    </div>
                    <div class="flex items-center justify-between portal-text-muted">
                        <span>Biaya layanan pembayaran</span>
                        <span class="font-semibold portal-text">{{ $payment->formattedServiceFee() }}</span>
                    </div>
                    <div class="pt-2 border-t portal-border flex items-center justify-between text-sm font-bold portal-text">
                        <span>Total yang Harus Dibayar</span>
                        <span class="text-lg text-[var(--primary)]">{{ $payment->formattedAmount() }}</span>
                    </div>
                </div>

                @if($payment->canBePaid())
                    <div class="pt-2 border-t portal-border flex items-center justify-between text-xs text-amber-700 dark:text-amber-400">
                        <span class="flex items-center gap-1">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                            Batas Waktu Pembayaran:
                        </span>
                        <span class="font-bold">
                            {{ $payment->expires_at->timezone('Asia/Jakarta')->translatedFormat('l, d F Y - H:i') }} WIB
                        </span>
                    </div>
                @endif
            </div>

            <!-- Tautan Kebijakan Pembayaran -->
            <p class="text-[11px] portal-text-muted leading-relaxed">
                Biaya layanan pembayaran ditanggung peserta dan dihitung di server. Ketentuan mengenai pembatalan dan pengembalian dana tercantum secara terbuka pada 
                <a href="{{ route('kebijakan-pembayaran') }}" target="_blank" class="text-[var(--primary)] font-semibold underline">Kebijakan Pembayaran</a> resmi DPD JULEHA Brebes.
            </p>

            <!-- Aksi Pembayaran & Tombol Interaktif -->
            <div class="pt-3 border-t portal-border flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                
                <!-- Sisi Kiri: Cek Status & Batalkan -->
                <div class="flex items-center gap-2">
                    <form action="{{ route('participant.payment.check-status', $payment->order_id) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full sm:w-auto px-3.5 py-2 rounded-xl portal-surface border portal-border portal-text text-xs font-semibold hover:portal-surface-subtle transition flex items-center justify-center gap-1.5">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            <span>Cek Status</span>
                        </button>
                    </form>

                    @if($payment->canBeCancelled())
                        <form action="{{ route('participant.payment.cancel', $payment->order_id) }}" method="POST"
                              onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan pendaftaran ini? Kursi Anda akan dilepas.');">
                            @csrf
                            <button type="submit"
                                    class="w-full sm:w-auto px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition flex items-center justify-center gap-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span>Batalkan Pesanan</span>
                            </button>
                        </form>
                    @endif
                </div>

                <!-- Sisi Kanan: Tombol Bayar Snap -->
                <div>
                    @if($payment->canBePaid())
                        @if($isConfigured && filled($payment->snap_token))
                            <button type="button" id="pay-button"
                                    class="w-full sm:w-auto h-11 px-6 rounded-xl portal-btn-primary font-bold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2">
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                <span>{{ $payment->status === \App\Enums\PaymentStatus::Pending ? 'Lanjutkan Pembayaran' : 'Bayar Sekarang' }}</span>
                            </button>
                        @elseif(! $isConfigured)
                            <div class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 px-3.5 py-2 rounded-xl border border-amber-200 dark:border-amber-800 text-center">
                                Pembayaran online sementara belum tersedia. Silakan hubungi sekretariat panitia.
                            </div>
                        @else
                            <form action="{{ route('participant.payment.check-status', $payment->order_id) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full sm:w-auto h-11 px-5 rounded-xl portal-btn-primary font-bold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2">
                                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                    <span>Muat Ulang Token Pembayaran</span>
                                </button>
                            </form>
                        @endif
                    @elseif($payment->isPaid())
                        <a href="{{ route('dashboard') }}"
                           class="w-full sm:w-auto h-11 px-5 rounded-xl portal-btn-primary font-semibold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                            <span>Buka Dashboard Kegiatan</span>
                        </a>
                    @else
                        <a href="{{ route('bimtek.show', $event->slug) }}"
                           class="w-full sm:w-auto px-4 py-2.5 rounded-xl portal-surface border portal-border portal-text text-xs font-semibold hover:portal-surface-subtle transition text-center">
                            Lihat Jadwal Lainnya
                        </a>
                    @endif
                </div>

            </div>

        </div>
    </div>

    <!-- Panel Ketentuan Pembatalan & Pengembalian Dana untuk Peserta Lunas -->
    @if($payment->isPaid() && $payment->enrollment)
        @php
            $enrollment = $payment->enrollment;
            $waAdminNumber = preg_replace('/\D/', '', \App\Models\Setting::get('whatsapp_number', '0816-333-601'));
            $waHelpText = urlencode("Halo Panitia DPD JULEHA Brebes, saya {$user->name} (Order ID: {$payment->order_id}). Saya ingin berkonsultasi mengenai permohonan pembatalan/pengembalian pendaftaran untuk kegiatan: {$event->title}.");
            $cancellationCutoff = $enrollment->cancellationCutoffDate();
        @endphp

        <div class="portal-card p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b portal-border pb-3">
                <div class="flex items-center gap-2">
                    <i data-lucide="shield-alert" class="w-5 h-5 text-gray-600 dark:text-gray-300"></i>
                    <h2 class="font-bold text-sm sm:text-base portal-text">
                        Ketentuan Pembatalan & Pengembalian Dana
                    </h2>
                </div>
                @if($cancellationCutoff)
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">
                        Batas H-7: <strong>{{ $cancellationCutoff->translatedFormat('d M Y, 23:59') }} WIB</strong>
                    </span>
                @endif
            </div>

            <!-- Catatan Khusus Kebijakan Refund untuk Kegiatan Ini Bila Ada -->
            @if(filled($event->refund_policy_note))
                <div class="p-3.5 rounded-xl bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800 text-xs text-purple-900 dark:text-purple-200 space-y-1">
                    <span class="font-bold block flex items-center gap-1.5">
                        <i data-lucide="info" class="w-3.5 h-3.5 text-purple-600"></i>
                        Kebijakan Khusus Kegiatan ({{ $event->title }}):
                    </span>
                    <p class="leading-relaxed">{{ $event->refund_policy_note }}</p>
                </div>
            @endif

            <!-- Status Permohonan Pembatalan yang Sedang Berjalan -->
            @if($enrollment->cancellation_status === 'diajukan')
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-2 text-xs">
                    <div class="flex items-center gap-2 font-bold text-sm text-amber-800 dark:text-amber-300">
                        <i data-lucide="clock" class="w-4 h-4 text-amber-600"></i>
                        <span>Permohonan Pembatalan Sedang Ditinjau Panitia</span>
                    </div>
                    <p>
                        Anda telah mengajukan pembatalan kegiatan pada <strong>{{ $enrollment->cancelled_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</strong> dengan alasan:
                    </p>
                    <blockquote class="pl-3 border-l-2 border-amber-400 italic text-gray-700 dark:text-gray-300">
                        "{{ $enrollment->cancellation_reason }}"
                    </blockquote>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Panitia akan memverifikasi permohonan Anda. Jika disetujui, pendaftaran akan dibatalkan, kuota kursi dilepaskan, dan catatan pengembalian dana akan diproses.
                    </p>
                </div>
            @elseif($enrollment->cancellation_status === 'disetujui')
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 space-y-1 text-xs">
                    <div class="flex items-center gap-2 font-bold text-sm text-emerald-800 dark:text-emerald-300">
                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                        <span>Permohonan Pembatalan Telah Disetujui Panitia</span>
                    </div>
                    <p>
                        Pendaftaran Anda telah dibatalkan resmi. Pengembalian dana pendaftaran tercatat pada riwayat di atas.
                    </p>
                    @if($enrollment->cancellation_admin_notes)
                        <p class="pt-1 text-[11px] text-emerald-800 dark:text-emerald-300">
                            <strong>Catatan Panitia:</strong> {{ $enrollment->cancellation_admin_notes }}
                        </p>
                    @endif
                </div>
            @elseif($enrollment->cancellation_status === 'ditolak')
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-300 dark:border-rose-800 text-rose-900 dark:text-rose-200 space-y-1.5 text-xs">
                    <div class="flex items-center gap-2 font-bold text-sm text-rose-800 dark:text-rose-300">
                        <i data-lucide="x-circle" class="w-4 h-4 text-rose-600"></i>
                        <span>Permohonan Pembatalan Ditolak Panitia</span>
                    </div>
                    <p>
                        Mohon maaf, permohonan pembatalan pendaftaran Anda tidak dapat disetujui panitia.
                    </p>
                    @if($enrollment->cancellation_admin_notes)
                        <blockquote class="pl-3 border-l-2 border-rose-400 italic text-rose-900 dark:text-rose-200">
                            "{{ $enrollment->cancellation_admin_notes }}"
                        </blockquote>
                    @endif
                    <div class="pt-2">
                        <a href="https://wa.me/{{ $waAdminNumber }}?text={{ $waHelpText }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-xs transition">
                            <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                            <span>Hubungi WhatsApp Panitia</span>
                        </a>
                    </div>
                </div>
            @elseif($enrollment->canRequestCancellation())
                <!-- Peserta Memenuhi Syarat Mengajukan Pembatalan (Sebelum H-7) -->
                <div x-data="{ openForm: false }" class="space-y-3">
                    <div class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                        Anda dapat mengajukan pembatalan pendaftaran kegiatan mandiri hingga <strong>H-7 sebelum hari pelaksanaan kegiatan</strong>. 
                        Sesuai Kebijakan Pembayaran DPD JULEHA Brebes, untuk pembatalan atas kehendak peserta, biaya layanan pembayaran tidak dapat dikembalikan dan pengembalian dana pokok (Rp {{ number_format($payment->base_amount, 0, ',', '.') }}) akan diproses panitia dalam 7-14 hari kerja.
                    </div>

                    <div x-show="!openForm">
                        <button type="button" @click="openForm = true"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-xs font-semibold transition">
                            <i data-lucide="arrow-uturn-left" class="w-3.5 h-3.5"></i>
                            <span>Ajukan Pembatalan Kegiatan</span>
                        </button>
                    </div>

                    <div x-show="openForm" x-cloak class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/60 border portal-border space-y-3">
                        <h3 class="font-bold text-xs sm:text-sm text-gray-900 dark:text-gray-100 flex items-center gap-1.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                            <span>Formulir Pengajuan Pembatalan Pendaftaran</span>
                        </h3>
                        <form action="{{ route('participant.payment.request-cancellation', $payment->order_id) }}" method="POST" class="space-y-3">
                            @csrf
                            <div>
                                <label for="cancellation_reason" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Alasan Pembatalan <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="cancellation_reason" name="cancellation_reason" rows="3" required
                                          class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-2.5 focus:ring-purple-500 focus:border-purple-500"
                                          placeholder="Tuliskan alasan pembatalan pendaftaran Anda secara ringkas dan jelas..."></textarea>
                            </div>
                            <div class="flex items-center gap-2 pt-1">
                                <button type="submit"
                                        onclick="return confirm('Apakah Anda yakin ingin mengajukan pembatalan kegiatan ini?');"
                                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                    <span>Kirim Pengajuan Pembatalan</span>
                                </button>
                                <button type="button" @click="openForm = false"
                                        class="px-3.5 py-2 rounded-xl portal-surface border portal-border portal-text text-xs font-medium hover:portal-surface-subtle transition">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @elseif($enrollment->isPastCancellationCutoff())
                <!-- Batas Waktu H-7 Telah Lewat -->
                <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/60 border portal-border space-y-2.5 text-xs">
                    <div class="flex items-center gap-2 font-semibold text-gray-700 dark:text-gray-300">
                        <i data-lucide="clock-alert" class="w-4 h-4 text-amber-500"></i>
                        <span>Batas Waktu Pembatalan Mandiri Telah Berakhir</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                        Sesuai ketentuan, batas waktu pengajuan pembatalan mandiri adalah <strong>H-7 sebelum hari pelaksanaan kegiatan</strong>. Karena waktu kegiatan telah dekat, pembatalan mandiri melalui portal sudah tidak tersedia. 
                    </p>
                    <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                        Jika terdapat keadaan mendesak (force majeure), silakan berkonsultasi langsung dengan Panitia Sekretariat DPD JULEHA Kabupaten Brebes melalui WhatsApp.
                    </p>
                    <div class="pt-1">
                        <a href="https://wa.me/{{ $waAdminNumber }}?text={{ $waHelpText }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-xs transition">
                            <i data-lucide="message-circle" class="w-4 h-4"></i>
                            <span>Hubungi Panitia via WhatsApp</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>

<!-- Script Integrasi Midtrans Snap -->
@if($payment->canBePaid() && $isConfigured && filled($payment->snap_token))
    <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const payButton = document.getElementById('pay-button');
            if (!payButton) return;

            payButton.addEventListener('click', function(e) {
                e.preventDefault();
                payButton.disabled = true;

                if (typeof window.snap === 'undefined') {
                    alert('Gagal memuat modul pembayaran Midtrans Snap. Silakan muat ulang halaman atau periksa koneksi internet Anda.');
                    payButton.disabled = false;
                    return;
                }

                window.snap.pay('{{ $payment->snap_token }}', {
                    onSuccess: function(result) {
                        window.location.href = "{{ route('participant.payment.check-status', $payment->order_id) }}";
                    },
                    onPending: function(result) {
                        window.location.href = "{{ route('participant.payment.check-status', $payment->order_id) }}";
                    },
                    onError: function(result) {
                        window.location.href = "{{ route('participant.payment.check-status', $payment->order_id) }}";
                    },
                    onClose: function() {
                        payButton.disabled = false;
                    }
                });
            });
        });
    </script>
@endif

@endsection


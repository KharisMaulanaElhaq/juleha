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

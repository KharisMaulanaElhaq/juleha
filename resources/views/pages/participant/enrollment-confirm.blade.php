@extends('layouts.portal')

@section('title', 'Konfirmasi Pendaftaran – ' . ($event->title ?? 'Kegiatan JULEHA'))
@section('meta_description', 'Konfirmasi pendaftaran kegiatan bimbingan teknis dan sertifikasi DPD JULEHA Kabupaten Brebes.')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    
    <div class="flex items-center justify-between">
        <a href="{{ route('dashboard') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl portal-surface border portal-border portal-text text-xs sm:text-sm font-semibold hover:portal-surface-subtle shadow-xs transition">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5 text-[var(--primary)]"></i>
            <span>Kembali ke Beranda</span>
        </a>
    </div>

    @if(session('error'))
        <div class="p-3.5 rounded-xl portal-badge-danger border portal-border text-xs sm:text-sm flex items-center gap-2.5">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="portal-card overflow-hidden">
        
        <!-- Header Ramping -->
        <div class="p-5 sm:p-6 portal-surface-subtle border-b portal-border space-y-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider portal-badge-neutral">
                {{ $event->type?->label() ?? 'Kegiatan' }}
            </span>
            <h1 class="text-lg sm:text-xl font-bold portal-text leading-snug">
                Konfirmasi Pendaftaran Pelatihan
            </h1>
            <p class="text-xs portal-text-muted">
                Pastikan data identitas Anda sudah sesuai sebelum mengirimkan formulir pendaftaran.
            </p>
        </div>

        <div class="p-5 sm:p-6 space-y-5">
            
            <!-- Rincian Kegiatan -->
            <div class="portal-surface-subtle p-4 rounded-xl border portal-border space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider portal-text-muted block">
                    Kegiatan yang Dipilih:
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
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="users" class="w-3.5 h-3.5 portal-text-muted"></i>
                        <span>Sisa Kuota: <strong class="portal-text">{{ $event->remaining_quota }} peserta</strong></span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <i data-lucide="banknote" class="w-3.5 h-3.5 portal-text-muted"></i>
                        <span>Biaya: <strong class="portal-text">{{ $event->formattedFee() }}</strong></span>
                    </div>
                </div>

                @if($event->fee_description)
                    <div class="text-xs pt-2 border-t portal-border">
                        <span class="portal-text-muted">Fasilitas Termasuk:</span>
                        <p class="font-medium portal-text mt-0.5">{{ $event->fee_description }}</p>
                    </div>
                @endif

                @if($event->fee_note)
                    <div class="text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 p-2 rounded-lg border border-amber-200 dark:border-amber-800">
                        {{ $event->fee_note }}
                    </div>
                @endif
            </div>

            <!-- Syarat Peserta (Sebelum Pembayaran) -->
            <div class="portal-surface-subtle p-4 rounded-xl border portal-border space-y-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--primary)] block flex items-center gap-1.5">
                    <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                    Syarat Peserta:
                </span>
                <p class="text-xs portal-text font-medium leading-relaxed">
                    {{ $event->requirements ?: 'Data diri (nama dan NIK) sesuai KTP; siap secara fisik dan mental.' }}
                </p>
                <p class="text-[11px] portal-text-muted">
                    * Panitia memeriksa kesesuaian nama dan NIK secara manual pada tahap Menunggu diperiksa. Aplikasi tidak meminta data kesehatan, diagnosis medis, maupun foto KTP.
                </p>
            </div>

            <!-- Rincian Peserta -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold portal-text uppercase tracking-wider">
                        Data Identitas Peserta (Sesuai KTP):
                    </span>
                    <a href="{{ route('participant.profile') }}" class="text-xs font-semibold text-[var(--primary)] hover:underline">
                        Ubah Data &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3.5 rounded-xl portal-surface-subtle border portal-border text-xs">
                    <div>
                        <span class="portal-text-muted">Nama Lengkap (KTP):</span>
                        <div class="font-bold portal-text mt-0.5">{{ $profile->full_name_ktp }}</div>
                    </div>
                    <div>
                        <span class="portal-text-muted">NIK (Tersamar):</span>
                        <div class="font-mono font-bold portal-text mt-0.5">{{ $profile->masked_nik }}</div>
                    </div>
                    <div>
                        <span class="portal-text-muted">Nomor WhatsApp:</span>
                        <div class="font-semibold portal-text mt-0.5">{{ $profile->formatted_phone }}</div>
                    </div>
                    <div>
                        <span class="portal-text-muted">Domisili:</span>
                        <div class="font-semibold portal-text mt-0.5">Kec. {{ $profile->district }}, Desa {{ $profile->village }}</div>
                    </div>
                </div>
            </div>

            <!-- Form Submit / Rincian Biaya -->
            @if($event->hasUnsetFee())
                <div class="p-4 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-xs space-y-2">
                    <div class="font-bold text-sm flex items-center gap-1.5 text-amber-800 dark:text-amber-300">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Biaya Pendaftaran Belum Ditetapkan</span>
                    </div>
                    <p>
                        Biaya pendaftaran untuk kegiatan ini belum ditetapkan oleh panitia (<strong>Biaya akan diumumkan</strong>). Formulir pendaftaran dan pembayaran online belum dapat diproses hingga biaya resmi ditetapkan.
                    </p>
                    <div class="pt-2 flex justify-end">
                        <a href="{{ route('bimtek.show', $event->slug) }}" class="px-4 py-2 rounded-xl text-xs font-semibold portal-surface border portal-border portal-text hover:portal-surface-subtle transition">
                            Kembali ke Detail Kegiatan
                        </a>
                    </div>
                </div>
            @else
                <form action="{{ route('enrollment.store', $event->slug) }}" method="POST" class="pt-3 border-t portal-border space-y-4">
                    @csrf

                    @if($event->hasFixedFee())
                        <!-- Rincian Biaya & Biaya Layanan Tepat Sebelum Tombol Bayar -->
                        <div class="p-4 rounded-xl portal-surface-subtle border portal-border space-y-2.5">
                            <span class="text-xs font-bold portal-text uppercase tracking-wider block">
                                Rincian Pembayaran
                            </span>
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between portal-text-muted">
                                    <span>Biaya Pendaftaran Kegiatan</span>
                                    <span class="font-semibold portal-text">{{ $paymentBreakdown['formatted_base_fee'] }}</span>
                                </div>
                                <div class="flex items-center justify-between portal-text-muted">
                                    <span>{{ $paymentBreakdown['fee_label'] }}</span>
                                    <span class="font-semibold portal-text">{{ $paymentBreakdown['formatted_service_fee'] }}</span>
                                </div>
                                <div class="pt-2 border-t portal-border flex items-center justify-between text-sm font-bold portal-text">
                                    <span>Total Pembayaran</span>
                                    <span class="text-base text-[var(--primary)]">{{ $paymentBreakdown['formatted_total'] }}</span>
                                </div>
                            </div>
                            <p class="text-[11px] portal-text-muted leading-relaxed pt-1">
                                * Biaya layanan pembayaran ditanggung peserta dan dihitung oleh server. Pengembalian dana mengikuti ketentuan Kebijakan Pembayaran.
                            </p>
                        </div>
                    @endif

                    <!-- Kotak Pernyataan Integritas & Kesiapan Fisik/Mental -->
                    <div class="space-y-1.5">
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border portal-border portal-surface-subtle cursor-pointer select-none hover:border-[var(--primary)] transition">
                            <input type="checkbox" name="statement_agreed" id="statement_agreed" value="1" required
                                   class="mt-0.5 rounded border-gray-300 text-[var(--primary)] focus:ring-[var(--primary)]">
                            <span class="text-xs portal-text font-medium leading-relaxed">
                                Saya menyatakan data saya benar sesuai KTP dan saya siap secara fisik dan mental mengikuti kegiatan ini.
                            </span>
                        </label>
                        @error('statement_agreed')
                            <p class="text-xs text-red-500 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="text-[11px] portal-text-muted leading-relaxed">
                        Dengan mendaftar, Anda menyetujui ketentuan pada 
                        <a href="{{ route('syarat-ketentuan') }}" target="_blank" class="text-[var(--primary)] font-semibold underline">Syarat &amp; Ketentuan</a> serta 
                        <a href="{{ route('kebijakan-privasi') }}" target="_blank" class="text-[var(--primary)] font-semibold underline">Kebijakan Privasi</a>. 
                        Status pendaftaran Anda akan dicatat sebagai <strong>Menunggu Konfirmasi</strong> dan akan ditinjau oleh panitia DPD JULEHA Brebes.
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-1">
                        <a href="{{ route('bimtek.show', $event->slug) }}" class="px-4 py-2.5 rounded-xl text-xs font-semibold portal-text-muted hover:portal-text hover:portal-surface-subtle transition">
                            Batal
                        </a>
                        <button type="submit"
                                class="h-11 px-5 rounded-xl portal-btn-primary font-semibold text-xs sm:text-sm shadow-xs transition flex items-center gap-1.5 focus:outline-none focus:ring-2 focus:ring-purple-400">
                            <i data-lucide="{{ $event->hasFixedFee() ? 'credit-card' : 'check-circle' }}" class="w-4 h-4"></i>
                            <span>{{ $event->hasFixedFee() ? 'Konfirmasi & Lanjut Bayar' : 'Kirim Pendaftaran' }}</span>
                        </button>
                    </div>
                </form>
            @endif

        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Layanan dan Biaya – DPD JULEHA Kabupaten Brebes')
@section('meta_description', 'Informasi resmi transparansi biaya pendaftaran kegiatan bimbingan teknis, sertifikasi profesi juru sembelih halal, dan layanan kemasyarakatan DPD JULEHA Brebes.')

@section('content')
<!-- ===================== HERO SECTION ===================== -->
<section class="relative bg-gradient-to-b from-brand-hero-dark via-slate-900 to-slate-950 text-white pt-32 pb-16 overflow-hidden">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_30%,rgba(114,72,184,0.15),transparent_50%)] pointer-events-none"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-brand-accent/20 text-brand-highlight border border-brand-accent/30 mb-4" data-aos="fade-down">
            <i data-lucide="scale" class="w-3.5 h-3.5"></i>
            Transparansi &amp; Kepatuhan Biaya
        </span>
        <h1 class="font-heading font-extrabold text-3xl sm:text-4xl lg:text-5xl tracking-tight mb-4" data-aos="fade-up">
            Layanan &amp; Biaya Resmi Organisasi
        </h1>
        <p class="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed" data-aos="fade-up" data-aos-delay="100">
            DPD JULEHA Kabupaten Brebes menjamin transparansi seluruh pembiayaan. Pembayaran online melalui website hanya untuk biaya pendaftaran jasa pelatihan dan fasilitasi sertifikasi profesi.
        </p>
    </div>
</section>

<!-- ===================== NOTICE KEPATUHAN PEMBAYARAN ===================== -->
<section class="py-8 bg-slate-900/60 border-b border-gray-200 dark:border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-400/30 flex flex-col sm:flex-row items-start sm:items-center gap-4 text-xs text-amber-100">
            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-brand-dark-accent flex items-center justify-center flex-shrink-0">
                <i data-lucide="info" class="w-5 h-5"></i>
            </div>
            <div class="space-y-1 leading-relaxed">
                <strong class="text-amber-300 text-sm block">Pernyataan Prinsip Pembayaran:</strong>
                <p>1. Transaksi online pada website ini <strong>hanya untuk jasa pendaftaran pelatihan dan sertifikasi</strong> kompetensi juru sembelih halal. Semua harga ditampilkan dalam mata uang Rupiah (IDR).</p>
                <p>2. DPD JULEHA Kabupaten Brebes <strong>tidak menjual maupun menyediakan hewan</strong> (tidak ada pemesanan, paket, atau jual beli hewan hidup/daging).</p>
            </div>
        </div>
    </div>
</section>

<!-- ===================== BAGIAN A: LAYANAN DIDAFTAR & DIBAYAR ONLINE ===================== -->
<section class="py-14 bg-white dark:bg-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8" data-aos="fade-up">
            <div class="inline-flex items-center gap-2 text-xs font-bold text-brand uppercase tracking-wider mb-2">
                <i data-lucide="globe" class="w-4 h-4"></i>
                Bagian A
            </div>
            <h2 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-800 dark:text-white mb-3">
                Layanan yang Didaftar dan Dibayar Online
            </h2>
            <p class="text-slate-600 dark:text-slate-400 text-sm max-w-3xl leading-relaxed">
                Berikut adalah daftar kegiatan pelatihan dan sertifikasi yang sedang dibuka pendaftarannya secara resmi oleh panitia. Biaya pendaftaran dan rincian fasilitas tercantum di bawah ini:
            </p>
        </div>

        @if($openEvents->isNotEmpty())
            <!-- Kartu (Mobile) -->
            <div class="md:hidden space-y-4" data-aos="fade-up">
                @foreach($openEvents as $event)
                    <article class="rounded-2xl border border-gray-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                        <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold bg-brand/10 text-brand dark:text-brand-dark border border-brand/20">
                            {{ $event->type?->label() ?? 'Kegiatan' }}
                        </span>
                        <h3 class="mt-3 font-heading font-bold text-lg leading-snug text-slate-800 dark:text-white">
                            <a href="{{ route('bimtek.show', $event->slug) }}" class="hover:text-brand transition">
                                {{ $event->title }}
                            </a>
                        </h3>

                        <dl class="mt-3 space-y-2 text-sm text-slate-600 dark:text-slate-300">
                            <div class="flex items-start gap-2">
                                <i data-lucide="calendar" class="w-4 h-4 mt-0.5 flex-shrink-0 text-slate-400"></i>
                                <dt class="sr-only">Jadwal</dt>
                                <dd>{{ $event->starts_at?->translatedFormat('d M Y, H:i') }} WIB</dd>
                            </div>
                            @if($event->location)
                                <div class="flex items-start gap-2">
                                    <i data-lucide="map-pin" class="w-4 h-4 mt-0.5 flex-shrink-0 text-slate-400"></i>
                                    <dt class="sr-only">Lokasi</dt>
                                    <dd class="min-w-0">{{ $event->location }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="mt-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Biaya Pendaftaran</div>
                            <div class="mt-0.5 font-heading font-extrabold text-xl text-slate-800 dark:text-white">
                                {{ $event->formattedFee() }}
                            </div>
                            @if($event->fee_note)
                                <div class="text-xs text-amber-600 dark:text-amber-400 mt-0.5">{{ $event->fee_note }}</div>
                            @endif
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                                <span class="font-medium text-slate-700 dark:text-slate-200">Termasuk:</span>
                                {{ $event->fee_description ?: 'Sertifikat pelatihan, materi pembekalan, bimbingan fiqih & praktik' }}
                            </p>
                        </div>

                        <div class="mt-4">
                            @if($event->hasUnsetFee())
                                <a href="{{ route('bimtek.show', $event->slug) }}" class="btn-outline w-full justify-center text-sm py-3 inline-flex items-center gap-2">
                                    <span>Detail Kegiatan</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </a>
                            @else
                                <a href="{{ route('bimtek.daftar', $event->slug) }}" class="btn-primary w-full justify-center text-sm py-3 inline-flex items-center gap-2 shadow-sm">
                                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                                    <span>Daftar Sekarang</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Tabel (Tablet & Desktop) -->
            <div class="hidden md:block overflow-x-auto rounded-2xl border border-gray-200 dark:border-slate-800 shadow-sm" data-aos="fade-up">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-100 dark:bg-slate-900/80 text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">
                        <tr>
                            <th scope="col" class="py-4 px-5">Nama Kegiatan</th>
                            <th scope="col" class="py-4 px-4">Kategori</th>
                            <th scope="col" class="py-4 px-4">Jadwal (WIB)</th>
                            <th scope="col" class="py-4 px-4">Biaya Pendaftaran</th>
                            <th scope="col" class="py-4 px-5">Rincian yang Termasuk</th>
                            <th scope="col" class="py-4 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-slate-800 bg-white dark:bg-slate-900">
                        @foreach($openEvents as $event)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-4 px-5 font-bold text-slate-800 dark:text-white">
                                    <a href="{{ route('bimtek.show', $event->slug) }}" class="hover:text-brand transition">
                                        {{ $event->title }}
                                    </a>
                                    <div class="text-xs text-slate-500 font-normal mt-0.5 flex items-center gap-1">
                                        <i data-lucide="map-pin" class="w-3 h-3"></i>
                                        <span>{{ $event->location }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold bg-brand/10 text-brand dark:text-brand-dark border border-brand/20">
                                        {{ $event->type?->label() ?? 'Kegiatan' }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-xs text-slate-600 dark:text-slate-300">
                                    <div class="font-medium text-slate-800 dark:text-white">
                                        {{ $event->starts_at?->translatedFormat('d M Y') }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $event->starts_at?->translatedFormat('H:i') }} WIB
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="font-heading font-extrabold text-base text-slate-800 dark:text-white">
                                        {{ $event->formattedFee() }}
                                    </div>
                                    @if($event->fee_note)
                                        <div class="text-[11px] text-amber-600 dark:text-amber-400 mt-0.5">
                                            {{ $event->fee_note }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-5 text-xs text-slate-600 dark:text-slate-300 max-w-xs leading-relaxed">
                                    {{ $event->fee_description ?: 'Sertifikat pelatihan, materi pembekalan, bimbingan fiqih & praktik' }}
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap text-center">
                                    @if($event->hasUnsetFee())
                                        <a href="{{ route('bimtek.show', $event->slug) }}" class="btn-outline text-xs py-2 px-3 inline-flex items-center gap-1">
                                            <span>Detail Kegiatan</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('bimtek.daftar', $event->slug) }}" class="btn-primary text-xs py-2 px-3.5 inline-flex items-center gap-1.5 shadow-sm">
                                            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
                                            <span>Daftar Sekarang</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12 px-6 rounded-3xl border border-dashed border-gray-300 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 space-y-3">
                <i data-lucide="calendar-x" class="w-12 h-12 mx-auto text-slate-400"></i>
                <p class="font-medium text-slate-700 dark:text-slate-200">Saat ini belum ada kegiatan berbayar yang membuka pendaftaran baru.</p>
                <p class="text-xs text-slate-500 max-w-md mx-auto">Silakan hubungi sekretariat kami untuk memperoleh kabar jadwal angkatan bimbingan teknis berikutnya.</p>
            </div>
        @endif

        <div class="mt-6 p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-gray-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 leading-relaxed space-y-1">
            <p><strong>Catatan Pembayaran Online:</strong> Biaya layanan pembayaran online dihitung di sisi server dan ditampilkan secara transparan sebelum pembayaran dilakukan. Transaksi diproses melalui gerbang pembayaran Midtrans. Ketentuan pengembalian dana mengikuti dokumen resmi <a href="{{ route('kebijakan-privasi') }}" class="text-brand font-semibold underline">Kebijakan Organisasi</a>.</p>
        </div>
    </div>
</section>

<!-- ===================== BAGIAN B: LAYANAN DILAYANI LANGSUNG SEKRETARIAT ===================== -->
<section class="py-14 bg-slate-50 dark:bg-slate-900/60 border-t border-gray-200 dark:border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-10" data-aos="fade-up">
            <div class="inline-flex items-center gap-2 text-xs font-bold text-amber-600 dark:text-brand-dark-accent uppercase tracking-wider mb-2">
                <i data-lucide="building-2" class="w-4 h-4"></i>
                Bagian B
            </div>
            <h2 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-800 dark:text-white mb-3">
                Layanan yang Dilayani Langsung oleh Sekretariat (Non-Online)
            </h2>
            <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-400/30 text-amber-900 dark:text-amber-200 text-xs sm:text-sm leading-relaxed max-w-4xl">
                <strong>Penegasan Kebijakan Layanan:</strong>
                <p class="mt-1">
                    "Layanan penyembelihan dan pengolahan hingga siap dimasak oleh juru sembelih halal DPD JULEHA Kabupaten Brebes. Biaya disepakati langsung dengan juru sembelih. DPD JULEHA tidak menjual maupun menyediakan hewan, dan layanan ini tidak dibayar melalui website."
                </p>
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-6 sm:gap-8">
            <!-- 1. Aqiqah -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-aos="fade-up" data-aos-delay="100">
                <div class="space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                        <i data-lucide="heart" class="w-6 h-6"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-slate-800 dark:text-white">
                        Penyembelihan &amp; Pengolahan Aqiqah
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Pendampingan dan pelaksanaan sembelih hewan aqiqah syar'i hingga pengolahan siap masak oleh juru sembelih halal bersertifikat di wilayah Kabupaten Brebes.
                    </p>
                    <div class="text-xs text-slate-500 space-y-1.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500"></i>
                            <span>Biaya disepakati langsung dengan juru sembelih</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="x" class="w-3.5 h-3.5 text-rose-500"></i>
                            <span>Tidak dibayar melalui website</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="x" class="w-3.5 h-3.5 text-rose-500"></i>
                            <span>DPD tidak menjual/menyediakan hewan</span>
                        </div>
                    </div>
                </div>
                <div class="pt-6">
                    <a href="{{ setting_wa_link('Halo Sekretariat DPD JULEHA Brebes, saya ingin menanyakan layanan juru sembelih untuk Penyembelihan Aqiqah.') }}"
                       target="_blank" rel="noopener noreferrer"
                       class="btn-outline w-full justify-center text-xs py-2.5 flex items-center gap-2 border-brand text-brand hover:bg-brand hover:text-white transition">
                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                        <span>Hubungi Sekretariat via WhatsApp</span>
                    </a>
                </div>
            </div>

            <!-- 2. Qurban -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-aos="fade-up" data-aos-delay="200">
                <div class="space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i data-lucide="award" class="w-6 h-6"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-slate-800 dark:text-white">
                        Pelayanan &amp; Pendampingan Qurban
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Layanan perebahan aman (animal welfare) dan penyembelihan hewan qurban saat Iduladha untuk panitia masjid, musholla, dan shohibul qurban di Brebes.
                    </p>
                    <div class="text-xs text-slate-500 space-y-1.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500"></i>
                            <span>Biaya disepakati langsung dengan juru sembelih</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="x" class="w-3.5 h-3.5 text-rose-500"></i>
                            <span>Tidak dibayar melalui website</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="x" class="w-3.5 h-3.5 text-rose-500"></i>
                            <span>DPD tidak menjual hewan qurban</span>
                        </div>
                    </div>
                </div>
                <div class="pt-6">
                    <a href="{{ setting_wa_link('Halo Sekretariat DPD JULEHA Brebes, saya ingin menanyakan pendampingan juru sembelih untuk Pelayanan Qurban.') }}"
                       target="_blank" rel="noopener noreferrer"
                       class="btn-outline w-full justify-center text-xs py-2.5 flex items-center gap-2 border-brand text-brand hover:bg-brand hover:text-white transition">
                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                        <span>Hubungi Sekretariat via WhatsApp</span>
                    </a>
                </div>
            </div>

            <!-- 3. Syiar & Edukasi Keliling -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 shadow-sm flex flex-col justify-between" data-aos="fade-up" data-aos-delay="300">
                <div class="space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                        <i data-lucide="megaphone" class="w-6 h-6"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-slate-800 dark:text-white">
                        Syiar &amp; Edukasi Keliling
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Sosialisasi fiqih sembelih syar'i, demo asah bilah, dan literasi daging ASUH ke pondok pesantren, kampus, instansi, dan majelis taklim di Brebes.
                    </p>
                    <div class="text-xs text-slate-500 space-y-1.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500"></i>
                            <span>Sosialisasi dakwah &amp; edukasi masyarakat</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500"></i>
                            <span>Koordinasi teknis lewat sekretariat</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="x" class="w-3.5 h-3.5 text-rose-500"></i>
                            <span>Tidak dipungut biaya via website</span>
                        </div>
                    </div>
                </div>
                <div class="pt-6">
                    <a href="{{ setting_wa_link('Halo Sekretariat DPD JULEHA Brebes, saya ingin mengajukan permohonan narasumber Syiar dan Edukasi Keliling.') }}"
                       target="_blank" rel="noopener noreferrer"
                       class="btn-outline w-full justify-center text-xs py-2.5 flex items-center gap-2 border-brand text-brand hover:bg-brand hover:text-white transition">
                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                        <span>Hubungi Sekretariat via WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection


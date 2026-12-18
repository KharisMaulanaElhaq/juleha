@php
    $footerColumns = config('navigation.footer.columns', []);

    try {
        $publishedLegalSlugs = \Illuminate\Support\Facades\Schema::hasTable('legal_documents')
            ? \App\Models\LegalDocument::where('status', \App\Models\LegalDocument::STATUS_PUBLISHED)->pluck('slug')->flip()->all()
            : [];
    } catch (\Throwable $e) {
        $publishedLegalSlugs = [];
    }

    $siteName = setting('site_name', 'DPD JULEHA Kabupaten Brebes');
    $officeAddress = setting('office_address');
    $skLegalitas = setting('sk_legalitas');
    $waDisplay = setting_wa_display('whatsapp_number');
    $adminEmail = setting('admin_email');
    $officeHours = setting('office_hours');
@endphp

<!-- ===================== FOOTER ===================== -->
<footer class="text-white overflow-hidden relative bg-[#190e29] border-t border-purple-950/40">
    <!-- Decorative Ambient Glow -->
    <div class="absolute top-0 left-0 w-[500px] h-[500px] rounded-full opacity-[0.08] pointer-events-none"
        style="background: radial-gradient(circle, #7248b8, transparent); transform: translate(-40%, -40%);"></div>
    <div class="absolute bottom-0 right-0 w-[400px] h-[400px] rounded-full opacity-[0.06] pointer-events-none"
        style="background: radial-gradient(circle, #d4a017, transparent); transform: translate(30%, 30%);"></div>

    <!-- Decorative Top Line -->
    <div class="w-full h-1 bg-gradient-to-r from-transparent via-[#7248b8] to-transparent opacity-60"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-8 sm:pt-14 sm:pb-10 relative z-10">
        <!-- TOP ROW: Identitas Organisasi & Kontak Sekretariat -->
        <div class="grid lg:grid-cols-12 gap-8 lg:gap-10 items-start mb-10 pb-10 border-b border-white/10">
            <!-- Profil Organisasi -->
            <div class="lg:col-span-7">
                <a href="{{ route('home') }}" aria-label="Beranda" class="inline-flex items-center gap-3 mb-4 group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight">
                    <img src="{{ asset('assets/logo-juleha-brebes.png') }}" alt="Logo {{ $siteName }}" class="h-12 w-auto object-contain shrink-0 group-hover:scale-105 transition-transform" />
                    <div>
                        <div class="font-heading font-extrabold text-xl sm:text-2xl text-white tracking-tight">{{ $siteName }}</div>
                        <div class="text-xs text-brand-highlight font-semibold uppercase tracking-wider">Juru Sembelih Halal</div>
                    </div>
                </a>
                <p class="text-slate-300 text-sm leading-relaxed max-w-xl">
                    Wadah pembinaan, edukasi, dan standardisasi juru sembelih halal di Kabupaten Brebes untuk memastikan kehalalan, kebersihan, serta higienitas daging sembelihan sesuai syariat Islam dan standar kompetensi.
                </p>

                @if(filled($skLegalitas))
                    <div class="mt-4 inline-flex items-center gap-2 bg-white/5 border border-white/10 rounded-xl px-3.5 py-2 text-xs text-slate-300">
                        <i data-lucide="shield-check" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                        <span>Nomor SK: <strong class="text-white font-medium">{{ $skLegalitas }}</strong></span>
                    </div>
                @endif
            </div>

            <!-- Data Sekretariat dari Pengaturan Situs -->
            <div class="lg:col-span-5 bg-gradient-to-br from-brand-hero/50 to-slate-900/90 border border-brand/30 rounded-2xl p-5 sm:p-6">
                <h3 class="font-heading font-bold text-base text-white mb-3.5 flex items-center gap-2">
                    <i data-lucide="map-pin" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                    <span>Sekretariat</span>
                </h3>

                <div class="space-y-2.5 text-sm text-slate-300">
                    @if(filled($officeAddress))
                        <div class="flex items-start gap-2.5">
                            <i data-lucide="home" class="w-4 h-4 text-brand-dark mt-0.5 shrink-0"></i>
                            <span>{{ $officeAddress }}</span>
                        </div>
                    @endif

                    @if(filled($waDisplay))
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="phone" class="w-4 h-4 text-brand-dark shrink-0"></i>
                            <a href="{{ setting_wa_link() }}" target="_blank" rel="noopener noreferrer" class="hover:text-brand-highlight transition-colors">
                                WhatsApp: <span class="text-white font-medium">{{ $waDisplay }}</span>
                            </a>
                        </div>
                    @endif

                    @if(filled($adminEmail))
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="mail" class="w-4 h-4 text-brand-dark shrink-0"></i>
                            <a href="mailto:{{ $adminEmail }}" class="hover:text-brand-highlight transition-colors break-all">
                                <span class="text-white font-medium">{{ $adminEmail }}</span>
                            </a>
                        </div>
                    @endif

                    @if(filled($officeHours))
                        <div class="flex items-center gap-2.5 text-xs text-slate-300 pt-0.5">
                            <i data-lucide="clock" class="w-4 h-4 text-brand-dark shrink-0"></i>
                            <span>{{ $officeHours }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- MAIN LINKS GRID: 4 Kolom di Desktop, 2 Kolom di HP -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-8 sm:gap-8 mb-10 pb-10 border-b border-white/10">
            @foreach($footerColumns as $column)
                @php
                    $accentClass = ($column['accent'] ?? 'brand-accent') === 'brand-dark' ? 'bg-brand-dark' : 'bg-brand-accent';
                    $visibleLinks = array_values(array_filter($column['items'] ?? [], function (array $item) use ($publishedLegalSlugs): bool {
                        if (! empty($item['check_route']) && ! \Illuminate\Support\Facades\Route::has($item['route'])) {
                            return false;
                        }

                        if (! empty($item['legal_slug'])) {
                            return isset($publishedLegalSlugs[$item['legal_slug']]);
                        }

                        return \Illuminate\Support\Facades\Route::has($item['route']);
                    }));
                @endphp

                <div>
                    <h4 class="font-heading font-semibold text-sm text-white mb-4 flex items-center gap-2">
                        <span class="w-1 h-4 {{ $accentClass }} rounded-full inline-block shrink-0"></span>
                        <span>{{ $column['title'] }}</span>
                    </h4>
                    <ul class="space-y-2.5">
                        @foreach($visibleLinks as $link)
                            <li>
                                <a href="{{ route($link['route']) }}"
                                   class="inline-flex items-center py-0.5 text-slate-300 text-sm hover:text-brand-highlight transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight rounded">
                                    {{ $link['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <!-- BOTTOM BAR: Hak Cipta & Kredit Template -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
            <p class="text-slate-400 text-xs sm:text-sm">
                &copy; {{ date('Y') }} <span class="text-slate-200 font-semibold">{{ $siteName }}</span>. Hak cipta dilindungi.
            </p>
            <p class="text-slate-400 text-xs">
                Template design based on work by <a href="https://www.templatemonster.com/authors/k29solutions/" target="_blank" rel="noopener" class="text-slate-300 hover:underline">K29Solutions</a> &bull; Distributed by <a href="https://www.themewagon.com/" target="_blank" rel="noopener" class="text-slate-300 hover:underline">ThemeWagon</a>.
            </p>
        </div>
    </div>
</footer>

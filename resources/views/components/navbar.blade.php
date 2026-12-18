@php
    $headerConfig = config('navigation.header', []);
    $brand = $headerConfig['brand'] ?? ['aria_label' => 'Beranda', 'route' => 'home'];
    $menuItems = $headerConfig['items'] ?? [];
    $actions = $headerConfig['actions'] ?? [];

    $topWaDisplay = setting_wa_display('whatsapp_number');
    $topEmail = setting('admin_email');
    $topHours = setting('office_hours');
    $hasContactInfo = filled($topWaDisplay) || filled($topEmail) || filled($topHours);

    $showAboutLegalitas = setting('legal_show_in_about', '1') !== '0'
        && (setting_has('legal_entity_name') || setting_has('sk_legalitas'));

    $dashboardUrl = auth()->check()
        ? (auth()->user()->isStaff()
            ? url($actions['auth']['admin_path'] ?? '/admin')
            : route($actions['auth']['participant_route'] ?? 'dashboard'))
        : null;
@endphp

<!-- ===================== TOP BAR (Desktop >= 1024px, murni dari pengaturan situs) ===================== -->
@if($hasContactInfo)
<div class="topbar hidden lg:block py-1.5 text-white text-xs border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-5 min-w-0">
                @if(filled($topWaDisplay))
                    <a href="{{ setting_wa_link() }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-slate-200 hover:text-brand-highlight transition-colors whitespace-nowrap">
                        <i data-lucide="phone" class="w-3.5 h-3.5 text-brand-highlight shrink-0"></i>
                        <span>{{ $topWaDisplay }}</span>
                    </a>
                @endif

                @if(filled($topEmail))
                    <a href="mailto:{{ $topEmail }}"
                       class="inline-flex items-center gap-1.5 text-slate-200 hover:text-brand-highlight transition-colors whitespace-nowrap truncate">
                        <i data-lucide="mail" class="w-3.5 h-3.5 text-brand-highlight shrink-0"></i>
                        <span class="truncate">{{ $topEmail }}</span>
                    </a>
                @endif
            </div>

            @if(filled($topHours))
                <div class="inline-flex items-center gap-1.5 text-brand-highlight/95 whitespace-nowrap shrink-0">
                    <i data-lucide="clock" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>{{ $topHours }}</span>
                </div>
            @endif
        </div>
    </div>
</div>
@endif

<!-- ===================== NAVBAR ===================== -->
<nav id="navbar" aria-label="Navigasi Utama" class="sticky top-0 z-50 bg-white dark:bg-[#0f0918] border-b border-slate-200/80 dark:border-slate-800/80 shadow-sm transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 h-16 xl:h-20">
            <!-- Logo + Nama Organisasi (Tautan ke Beranda) -->
            <a href="{{ route($brand['route']) }}"
               aria-label="{{ $brand['aria_label'] }}"
               class="flex items-center gap-2.5 sm:gap-3 group shrink-0 rounded-xl py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark">
                <img src="{{ asset('assets/logo-juleha-brebes.png') }}"
                     alt="Logo {{ setting('site_name', 'DPD JULEHA Kabupaten Brebes') }}"
                     class="h-9 sm:h-10 xl:h-11 w-auto object-contain group-hover:scale-105 transition-transform shrink-0" />
                <div class="min-w-0">
                    <div class="font-heading font-extrabold text-base sm:text-lg leading-tight text-slate-900 dark:text-white whitespace-nowrap">
                        DPD JULEHA
                    </div>
                    <div class="flex items-center gap-1.5 mt-0.5 whitespace-nowrap">
                        <span class="inline-block text-[10px] leading-none bg-brand-accent text-slate-900 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider">BREBES</span>
                        <span class="hidden sm:inline text-xs text-slate-600 dark:text-slate-400 leading-none">Juru Sembelih Halal</span>
                    </div>
                </div>
            </a>

            <!-- Menu Utama Desktop (1280px+ / xl:flex, maksimal 4 item) -->
            <div class="hidden xl:flex items-center gap-7 2xl:gap-8">
                @foreach($menuItems as $item)
                    @php
                        $isGroupActive = ! empty($item['active_routes']) && request()->routeIs(...$item['active_routes']);
                        $rawChildren = $item['children'] ?? [];
                        $children = array_values(array_filter($rawChildren, function (array $child) use ($showAboutLegalitas): bool {
                            if (($child['condition'] ?? null) === 'about_legalitas') {
                                return $showAboutLegalitas;
                            }

                            return true;
                        }));
                    @endphp

                    @if(! empty($children))
                        <div class="relative nav-dropdown" data-dropdown="{{ $item['key'] }}">
                            <button type="button"
                                    id="nav-trigger-{{ $item['key'] }}"
                                    data-dropdown-trigger
                                    aria-expanded="false"
                                    aria-controls="nav-menu-{{ $item['key'] }}"
                                    aria-haspopup="true"
                                    class="nav-link inline-flex items-center gap-1.5 py-2 px-1 text-sm whitespace-nowrap cursor-pointer rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0f0918] {{ $isGroupActive ? 'text-brand dark:text-brand-dark font-semibold is-active' : 'text-slate-700 dark:text-slate-200 hover:text-brand dark:hover:text-brand-dark' }}">
                                <span>{{ $item['label'] }}</span>
                                <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200 nav-chevron shrink-0"></i>
                            </button>

                            <div id="nav-menu-{{ $item['key'] }}"
                                 data-dropdown-menu
                                 aria-labelledby="nav-trigger-{{ $item['key'] }}"
                                 class="hidden absolute left-0 top-full pt-2 z-50 min-w-[220px]">
                                <div class="rounded-2xl bg-white dark:bg-[#171026] border border-slate-200/90 dark:border-slate-700/80 shadow-xl p-1.5 space-y-0.5">
                                    @foreach($children as $child)
                                        @php
                                            $childUrl = route($child['route']) . ($child['fragment'] ?? '');
                                            $isChildActive = empty($child['fragment'])
                                                && ! empty($child['active_routes'])
                                                && request()->routeIs(...$child['active_routes']);
                                        @endphp
                                        <a href="{{ $childUrl }}"
                                           data-dropdown-item
                                           @if($isChildActive) aria-current="page" @endif
                                           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark {{ $isChildActive ? 'bg-brand/10 dark:bg-brand/20 text-brand dark:text-brand-dark font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-brand dark:hover:text-brand-highlight' }}">
                                            <span>{{ $child['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ route($item['route']) }}"
                           @if($isGroupActive) aria-current="page" @endif
                           class="nav-link py-2 px-1 text-sm whitespace-nowrap rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0f0918] {{ $isGroupActive ? 'text-brand dark:text-brand-dark font-semibold is-active' : 'text-slate-700 dark:text-slate-200 hover:text-brand dark:hover:text-brand-dark' }}">
                            {{ $item['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>

            <!-- Sisi Kanan Desktop (1280px+ / xl:flex) -->
            <div class="hidden xl:flex items-center gap-3 shrink-0">
                <button type="button"
                        onclick="toggleTheme()"
                        aria-label="Ganti mode tema"
                        class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark">
                    <span class="dark:hidden">
                        <i data-lucide="moon" class="w-5 h-5"></i>
                    </span>
                    <span class="hidden dark:inline">
                        <i data-lucide="sun" class="w-5 h-5 text-amber-400"></i>
                    </span>
                </button>

                @auth
                    <a href="{{ $dashboardUrl }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap text-slate-700 dark:text-slate-200 hover:text-brand dark:hover:text-brand-dark hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 text-brand dark:text-brand-dark shrink-0"></i>
                        <span>{{ $actions['auth']['label'] ?? 'Dashboard' }}</span>
                    </a>
                @else
                    <a href="{{ route($actions['guest']['route'] ?? 'login') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap text-slate-700 dark:text-slate-200 hover:text-brand dark:hover:text-brand-dark hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark">
                        <i data-lucide="log-in" class="w-4 h-4 text-brand dark:text-brand-dark shrink-0"></i>
                        <span>{{ $actions['guest']['label'] ?? 'Masuk' }}</span>
                    </a>
                @endauth

                <a href="{{ route($actions['primary_cta']['route'] ?? 'bimtek.index') }}"
                   class="inline-flex items-center gap-2 btn-primary text-sm py-2.5 px-5 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#0f0918]">
                    <i data-lucide="calendar" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $actions['primary_cta']['label'] ?? 'Jadwal Kegiatan' }}</span>
                </a>
            </div>

            <!-- Tombol Hamburger (< 1280px / xl:hidden, area sentuh minimal 44x44px) -->
            <div class="flex xl:hidden items-center">
                <button type="button"
                        id="mobile-menu-btn"
                        aria-label="Menu navigasi"
                        aria-expanded="false"
                        aria-controls="mobile-menu"
                        class="min-w-[44px] min-h-[44px] w-11 h-11 flex items-center justify-center rounded-xl text-slate-800 dark:text-slate-100 hover:text-brand hover:bg-slate-100 dark:hover:bg-slate-800/80 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand dark:focus-visible:ring-brand-dark">
                    <i data-lucide="menu" class="w-6 h-6" id="menu-open"></i>
                    <i data-lucide="x" class="w-6 h-6 hidden" id="menu-close"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Menu Mobile / Tablet (< 1280px / xl:hidden) -->
    <div id="mobile-menu" class="hidden xl:hidden bg-slate-900/98 dark:bg-slate-950/98 backdrop-blur-xl border-t border-white/10 shadow-2xl max-h-[calc(100vh-64px)] overflow-y-auto">
        <div class="max-w-lg mx-auto px-4 py-5 flex flex-col gap-1.5">
            <!-- Grup Akordeon (Tentang, Program, Informasi) + Kontak -->
            @foreach($menuItems as $item)
                @php
                    $isGroupActive = ! empty($item['active_routes']) && request()->routeIs(...$item['active_routes']);
                    $rawChildren = $item['children'] ?? [];
                    $children = array_values(array_filter($rawChildren, function (array $child) use ($showAboutLegalitas): bool {
                        if (($child['condition'] ?? null) === 'about_legalitas') {
                            return $showAboutLegalitas;
                        }

                        return true;
                    }));
                @endphp

                @if(! empty($children))
                    <div class="rounded-xl overflow-hidden">
                        <button type="button"
                                data-mobile-accordion-trigger
                                aria-expanded="{{ $isGroupActive ? 'true' : 'false' }}"
                                aria-controls="mobile-acc-{{ $item['key'] }}"
                                class="w-full min-h-[48px] px-3.5 rounded-xl flex items-center justify-between text-base font-medium transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight {{ $isGroupActive ? 'bg-brand/20 text-brand-highlight font-semibold' : 'text-slate-100 hover:bg-white/5' }}">
                            <span>{{ $item['label'] }}</span>
                            <i data-lucide="chevron-down"
                               data-accordion-chevron
                               class="w-5 h-5 text-slate-400 transition-transform duration-200 {{ $isGroupActive ? 'rotate-180 text-brand-highlight' : '' }}"></i>
                        </button>

                        <div id="mobile-acc-{{ $item['key'] }}"
                             data-mobile-accordion-panel
                             class="{{ $isGroupActive ? '' : 'hidden' }} pl-3.5 ml-3.5 mt-1 space-y-1 border-l border-white/15">
                            @foreach($children as $child)
                                @php
                                    $childUrl = route($child['route']) . ($child['fragment'] ?? '');
                                    $isChildActive = empty($child['fragment'])
                                        && ! empty($child['active_routes'])
                                        && request()->routeIs(...$child['active_routes']);
                                @endphp
                                <a href="{{ $childUrl }}"
                                   @if($isChildActive) aria-current="page" @endif
                                   class="flex items-center min-h-[44px] px-3 rounded-xl text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight {{ $isChildActive ? 'bg-brand/25 text-brand-highlight font-semibold' : 'text-slate-300 hover:text-white hover:bg-white/5' }}">
                                    <span>{{ $child['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ route($item['route']) }}"
                       @if($isGroupActive) aria-current="page" @endif
                       class="flex items-center min-h-[48px] px-3.5 rounded-xl text-base font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight {{ $isGroupActive ? 'bg-brand/20 text-brand-highlight font-semibold' : 'text-slate-100 hover:bg-white/5' }}">
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach

            <!-- Blok Kontak dari Pengaturan Situs -->
            @if($hasContactInfo)
                <div class="pt-3 mt-2 border-t border-white/10 space-y-1 text-xs text-slate-300">
                    @if(filled($topWaDisplay))
                        <a href="{{ setting_wa_link() }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="flex items-center gap-2.5 min-h-[44px] px-3.5 rounded-xl hover:bg-white/5 hover:text-brand-highlight transition-colors">
                            <i data-lucide="phone" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                            <span class="text-white font-medium">{{ $topWaDisplay }}</span>
                        </a>
                    @endif

                    @if(filled($topEmail))
                        <a href="mailto:{{ $topEmail }}"
                           class="flex items-center gap-2.5 min-h-[44px] px-3.5 rounded-xl hover:bg-white/5 hover:text-brand-highlight transition-colors">
                            <i data-lucide="mail" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                            <span class="text-white font-medium break-all">{{ $topEmail }}</span>
                        </a>
                    @endif

                    @if(filled($topHours))
                        <div class="flex items-center gap-2.5 min-h-[44px] px-3.5 text-slate-300">
                            <i data-lucide="clock" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                            <span>{{ $topHours }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Baris Mode Gelap & Masuk / Dashboard -->
            <div class="pt-3 mt-2 border-t border-white/10 grid grid-cols-[48px_1fr] gap-2.5">
                <button type="button"
                        onclick="toggleTheme()"
                        aria-label="Ganti mode tema"
                        class="min-w-[48px] min-h-[48px] flex items-center justify-center rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-slate-200 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight">
                    <i data-lucide="moon" class="w-5 h-5 dark:hidden"></i>
                    <i data-lucide="sun" class="w-5 h-5 hidden dark:inline text-amber-400"></i>
                </button>

                @auth
                    <a href="{{ $dashboardUrl }}"
                       class="min-h-[48px] px-4 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-sm font-semibold text-white flex items-center justify-center gap-2 whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight">
                        <i data-lucide="layout-dashboard" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                        <span>{{ $actions['auth']['label'] ?? 'Dashboard' }}</span>
                    </a>
                @else
                    <a href="{{ route($actions['guest']['route'] ?? 'login') }}"
                       class="min-h-[48px] px-4 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-sm font-semibold text-white flex items-center justify-center gap-2 whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight">
                        <i data-lucide="log-in" class="w-4 h-4 text-brand-highlight shrink-0"></i>
                        <span>{{ $actions['guest']['label'] ?? 'Masuk' }}</span>
                    </a>
                @endauth
            </div>

            <!-- Tombol Utama Selebar Penuh di Bagian Bawah -->
            <div class="pt-2">
                <a href="{{ route($actions['primary_cta']['route'] ?? 'bimtek.index') }}"
                   class="btn-primary w-full justify-center min-h-[48px] text-sm font-semibold flex items-center gap-2 rounded-xl shadow-lg whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-highlight">
                    <i data-lucide="calendar" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $actions['primary_cta']['label'] ?? 'Jadwal Kegiatan' }}</span>
                </a>
            </div>
        </div>
    </div>
</nav>

// Theme Management (Light / Dark mode)
function initTheme() {
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
}

function toggleTheme() {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');

    if (window.lucide) {
        window.lucide.createIcons();
    }
}

window.toggleTheme = toggleTheme;

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    // Init AOS if available
    if (window.AOS) {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.AOS.init({
            duration: 600,
            once: true,
            easing: 'ease-out',
            offset: 40,
            disable: prefersReducedMotion,
        });
    }

    // Init Lucide Icons if available
    if (window.lucide) {
        window.lucide.createIcons();
    }

    // ---- PRELOADER ----
    const preloader = document.getElementById('preloader');
    if (preloader) {
        // Preloader hanya tampil sekali per sesi browser, lalu disembunyikan
        // segera setelah halaman siap — tanpa jeda buatan di setiap pindah halaman.
        const hidePreloader = () => preloader.classList.add('hidden');
        try {
            sessionStorage.setItem('juleha_preloader_seen', '1');
        } catch (e) {}

        if (document.readyState === 'complete') {
            hidePreloader();
        } else {
            window.addEventListener('load', () => setTimeout(hidePreloader, 300), { once: true });
        }
        // Batas maksimum agar konten tidak tertahan pada koneksi lambat
        setTimeout(hidePreloader, 1500);
    }

    // ---- NAVBAR SCROLL ----
    const navbar = document.getElementById('navbar');
    if (navbar) {
        const handleScroll = () => {
            navbar.classList.toggle('scrolled', window.scrollY > 20);
        };
        window.addEventListener('scroll', handleScroll, { passive: true });
        handleScroll();
    }

    // ---- ACCESSIBLE DESKTOP DROPDOWNS ----
    const dropdowns = Array.from(document.querySelectorAll('[data-dropdown]'));
    const hoverTimers = new WeakMap();

    const closeDropdown = (dd, returnFocus = false) => {
        const timer = hoverTimers.get(dd);
        if (timer) {
            clearTimeout(timer);
            hoverTimers.delete(dd);
        }
        const trigger = dd.querySelector('[data-dropdown-trigger]');
        const menu = dd.querySelector('[data-dropdown-menu]');
        if (menu) menu.classList.add('hidden');
        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus) trigger.focus();
        }
        delete dd.dataset.hoverOpen;
    };

    const closeAllDropdowns = (except = null) => {
        dropdowns.forEach((dd) => {
            if (dd !== except) closeDropdown(dd, false);
        });
    };

    const openDropdown = (dd, viaHover = false) => {
        const timer = hoverTimers.get(dd);
        if (timer) {
            clearTimeout(timer);
            hoverTimers.delete(dd);
        }
        closeAllDropdowns(dd);
        const trigger = dd.querySelector('[data-dropdown-trigger]');
        const menu = dd.querySelector('[data-dropdown-menu]');
        if (menu) menu.classList.remove('hidden');
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
        dd.dataset.hoverOpen = viaHover ? '1' : '0';
    };

    dropdowns.forEach((dd) => {
        const trigger = dd.querySelector('[data-dropdown-trigger]');
        const menu = dd.querySelector('[data-dropdown-menu]');
        if (!trigger || !menu) return;

        const getItems = () => Array.from(menu.querySelectorAll('[data-dropdown-item]'));

        trigger.addEventListener('click', () => {
            const isOpen = trigger.getAttribute('aria-expanded') === 'true';
            if (!isOpen) {
                openDropdown(dd, false);
            } else if (dd.dataset.hoverOpen === '1') {
                dd.dataset.hoverOpen = '0';
            } else {
                closeDropdown(dd, false);
            }
        });

        trigger.addEventListener('keydown', (e) => {
            const items = getItems();
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                openDropdown(dd, false);
                items[0]?.focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                openDropdown(dd, false);
                items[items.length - 1]?.focus();
            } else if (e.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
                e.preventDefault();
                closeDropdown(dd, true);
            }
        });

        menu.addEventListener('keydown', (e) => {
            const items = getItems();
            if (!items.length) return;
            const currentIndex = items.indexOf(document.activeElement);

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextIndex = currentIndex >= 0 ? (currentIndex + 1) % items.length : 0;
                items[nextIndex]?.focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevIndex = currentIndex > 0 ? currentIndex - 1 : items.length - 1;
                items[prevIndex]?.focus();
            } else if (e.key === 'Home') {
                e.preventDefault();
                items[0]?.focus();
            } else if (e.key === 'End') {
                e.preventDefault();
                items[items.length - 1]?.focus();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeDropdown(dd, true);
            }
        });

        dd.addEventListener('pointerenter', (e) => {
            if (e.pointerType !== 'mouse') return;
            const timer = hoverTimers.get(dd);
            if (timer) {
                clearTimeout(timer);
                hoverTimers.delete(dd);
            }
            if (trigger.getAttribute('aria-expanded') !== 'true') {
                openDropdown(dd, true);
            }
        });

        dd.addEventListener('pointerleave', (e) => {
            if (e.pointerType !== 'mouse') return;
            const timer = setTimeout(() => {
                if (dd.dataset.hoverOpen === '1') {
                    closeDropdown(dd, false);
                }
            }, 140);
            hoverTimers.set(dd, timer);
        });

        dd.addEventListener('focusout', () => {
            setTimeout(() => {
                if (!dd.contains(document.activeElement) && dd.dataset.hoverOpen !== '1') {
                    closeDropdown(dd, false);
                }
            }, 10);
        });
    });

    document.addEventListener('pointerdown', (e) => {
        if (!e.target.closest('[data-dropdown]')) {
            closeAllDropdowns();
        }
    });

    // ---- MOBILE MENU & ACCORDIONS ----
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    const menuOpen = document.getElementById('menu-open');
    const menuClose = document.getElementById('menu-close');

    const setMobileMenuOpen = (open, returnFocus = false) => {
        if (!mobileMenuBtn || !mobileMenu) return;
        mobileMenu.classList.toggle('hidden', !open);
        mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (menuOpen) menuOpen.classList.toggle('hidden', open);
        if (menuClose) menuClose.classList.toggle('hidden', !open);
        if (!open && returnFocus) mobileMenuBtn.focus();
    };

    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            const isOpen = !mobileMenu.classList.contains('hidden');
            setMobileMenuOpen(!isOpen);
        });

        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMobileMenuOpen(false));
        });

        mobileMenu.querySelectorAll('[data-mobile-accordion-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const panelId = btn.getAttribute('aria-controls');
                const panel = panelId ? document.getElementById(panelId) : null;
                const chevron = btn.querySelector('[data-accordion-chevron]');
                if (!panel) return;

                const isExpanded = btn.getAttribute('aria-expanded') === 'true';
                btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
                panel.classList.toggle('hidden', isExpanded);
                if (chevron) {
                    chevron.classList.toggle('rotate-180', !isExpanded);
                    chevron.classList.toggle('text-brand-highlight', !isExpanded);
                }
            });
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        dropdowns.forEach((dd) => {
            const trigger = dd.querySelector('[data-dropdown-trigger]');
            if (trigger && trigger.getAttribute('aria-expanded') === 'true') {
                closeDropdown(dd, dd.contains(document.activeElement));
            }
        });
        if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
            setMobileMenuOpen(false, true);
        }
    });

    // ---- SCROLL TOP ----
    const scrollBtn = document.getElementById('scroll-top');
    if (scrollBtn) {
        window.addEventListener('scroll', () => {
            scrollBtn.classList.toggle('visible', window.scrollY > 400);
        });
        scrollBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    // ---- ANIMATED COUNTERS ----
    function animateCounter(el, target, duration = 2000) {
        let start = 0;
        const step = (timestamp) => {
            if (!start) start = timestamp;
            const progress = Math.min((timestamp - start) / duration, 1);
            const current = Math.floor(progress * target);
            el.textContent = target > 999 ? current.toLocaleString() + '+' : current + (el.dataset.suffix || '');
            if (progress < 1) requestAnimationFrame(step);
            else el.textContent = target > 999 ? target.toLocaleString() + '+' : target + (el.dataset.suffix || '');
        };
        requestAnimationFrame(step);
    }

    const counterElements = document.querySelectorAll('[data-count]');
    if (counterElements.length > 0) {
        const counterObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const target = parseInt(el.dataset.count);
                    animateCounter(el, target);
                    counterObserver.unobserve(el);
                }
            });
        }, { threshold: 0.5 });

        counterElements.forEach(el => counterObserver.observe(el));
    }

    // ---- TESTIMONIAL SLIDER ----
    const track = document.getElementById('testimonial-track');
    const dotsContainer = document.getElementById('slider-dots');
    if (track && dotsContainer) {
        const slides = track.querySelectorAll('.slide');
        let currentSlide = 0;
        let slidesPerView = window.innerWidth >= 1024 ? 3 : window.innerWidth >= 768 ? 2 : 1;

        function updateSlider() {
            slidesPerView = window.innerWidth >= 1024 ? 3 : window.innerWidth >= 768 ? 2 : 1;
            const offset = currentSlide * (100 / slidesPerView);
            track.style.transform = `translateX(-${offset}%)`;
            dotsContainer.querySelectorAll('button').forEach((d, i) => {
                d.classList.toggle('bg-red-600', i === currentSlide);
                d.classList.toggle('bg-gray-300', i !== currentSlide);
                d.classList.toggle('w-6', i === currentSlide);
                d.classList.toggle('w-2.5', i !== currentSlide);
            });
        }

        dotsContainer.innerHTML = '';
        for (let i = 0; i < slides.length; i++) {
            const dot = document.createElement('button');
            dot.className = `h-2.5 rounded-full transition-all ${i === 0 ? 'bg-red-600 w-6' : 'bg-gray-300 dark:bg-slate-600 w-2.5'}`;
            dot.setAttribute('aria-label', `Slide ${i + 1}`);
            dot.addEventListener('click', () => { currentSlide = i; updateSlider(); });
            dotsContainer.appendChild(dot);
        }

        const prevBtn = document.getElementById('slide-prev');
        const nextBtn = document.getElementById('slide-next');

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                currentSlide = Math.max(0, currentSlide - 1);
                updateSlider();
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                currentSlide = Math.min(slides.length - 1, currentSlide + 1);
                updateSlider();
            });
        }

        window.addEventListener('resize', updateSlider);

        setInterval(() => {
            currentSlide = currentSlide >= slides.length - slidesPerView ? 0 : currentSlide + 1;
            updateSlider();
        }, 5000);
    }

    // ---- FORM SUBMISSIONS ----
    const apptForm = document.getElementById('appt-form');
    if (apptForm) {
        apptForm.addEventListener('submit', (e) => {
            e.preventDefault();
            showToast("Appointment request submitted! We'll confirm within 2 hours.");
            e.target.reset();
        });
    }
});

// ---- FAQ ACCORDION ----
function toggleFAQ(el) {
    const answer = el.nextElementSibling;
    if (!answer) return;
    const isOpen = answer.classList.contains('open');

    document.querySelectorAll('.faq-answer.open').forEach(a => a.classList.remove('open'));
    document.querySelectorAll('.faq-question.active').forEach(q => q.classList.remove('active'));

    if (!isOpen) {
        answer.classList.add('open');
        el.classList.add('active');
    }
    if (window.lucide) {
        window.lucide.createIcons();
    }
}
window.toggleFAQ = toggleFAQ;

// ---- TOAST & NEWSLETTER ----
function handleNewsletter(e) {
    e.preventDefault();
    showToast('Successfully subscribed to health updates!');
    if (e.target && typeof e.target.reset === 'function') {
        e.target.reset();
    }
}
window.handleNewsletter = handleNewsletter;

function showToast(msg) {
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toast-msg');
    if (!toast) return;

    if (toastMsg) toastMsg.textContent = msg;
    toast.classList.remove('translate-x-full', 'opacity-0');
    toast.classList.add('translate-x-0', 'opacity-100');

    setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        toast.classList.remove('translate-x-0', 'opacity-100');
    }, 3500);

    if (window.lucide) {
        window.lucide.createIcons();
    }
}
window.showToast = showToast;

function handleSidebarNewsletter(e) {
    e.preventDefault();
    showToast('Successfully subscribed to health updates!');
    if (e.target && typeof e.target.reset === 'function') {
        e.target.reset();
    }
}
window.handleSidebarNewsletter = handleSidebarNewsletter;

function handleComment(e) {
    e.preventDefault();
    showToast('Pesan berhasil dikirim! Pengurus akan segera merespons.');
    if (e.target && typeof e.target.reset === 'function') {
        e.target.reset();
    }
}
window.handleComment = handleComment;

function handleRegistration(e) {
    e.preventDefault();
    showToast('Formulir berhasil dikirim! Narahubung DPD JULEHA akan menghubungi Anda.');
    if (e.target && typeof e.target.reset === 'function') {
        e.target.reset();
    }
}
window.handleRegistration = handleRegistration;
window.handleAppointment = handleRegistration;




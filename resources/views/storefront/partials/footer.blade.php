@php
    $cartCount = collect(session('store_cart', []))->sum('quantity');
@endphp

<!-- Wave Accent Line -->
<div class="h-1 w-full bg-gradient-to-r from-transparent via-purple-700 to-transparent opacity-90"></div>

<!-- Supermarket Footer -->
<footer class="bg-slate-950 text-slate-300 pb-20 md:pb-0">
    <div class="storefront-shell py-12">
        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 xl:grid-cols-[1.25fr_0.85fr_0.85fr_0.95fr_1.2fr]">
            <!-- Brand Block -->
            <div class="space-y-4">
                <a href="{{ route('store.home') }}" class="inline-block">
                    @if(filled($generalSettings['white_logo'] ?? null))
                        @php
                            $whiteLogo = $generalSettings['white_logo'];
                        @endphp
                        <img src="{{ asset('storage/'.ltrim($whiteLogo, '/')) }}" alt="{{ $generalSettings['site_title'] ?? 'Tisilo' }}" class="h-10 w-auto object-contain">
                    @else
                        <span class="text-2xl font-black text-white tracking-tight">{{ strtoupper($generalSettings['site_title'] ?? 'Tisilo') }}</span>
                        <span class="block text-xs font-bold uppercase tracking-widest text-purple-400">{{ __('Supermarket') }}</span>
                    @endif
                </a>
                @if(filled($generalSettings['footer_about_text'] ?? null))
                    <p class="max-w-sm whitespace-pre-line text-sm leading-relaxed text-slate-400">{{ $generalSettings['footer_about_text'] }}</p>
                @endif

                <!-- Social Icons -->
                @if(count($socialLinks ?? []))
                    <div class="flex flex-wrap gap-2 pt-2">
                        @foreach($socialLinks as $social)
                            @if($social['status'] ?? false)
                                <a href="{{ $social['link'] }}" target="_blank" rel="noopener" class="grid size-9 place-items-center rounded-xl bg-white/10 text-white transition hover:bg-purple-700 hover:-translate-y-0.5">
                                    <span class="text-xs font-bold">{{ substr($social['title'], 0, 2) }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Customer Links -->
            <div>
                <h3 class="relative inline-block pb-2 text-sm font-black uppercase tracking-wider text-white after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-8 after:bg-purple-600 after:rounded-full">
                    {{ __('Customer') }}
                </h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-400">
                    <li><a href="{{ auth()->check() ? route('store.account.dashboard') : route('store.account.login') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('My Account') }}</a></li>
                    <li><a href="{{ auth()->check() ? route('store.account.orders', 'all') : route('store.account.login') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('My Orders') }}</a></li>
                    <li><a href="{{ route('store.shop.index') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Shop All Products') }}</a></li>
                    <li><a href="{{ route('store.about') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('About Us') }}</a></li>
                    <li><a href="{{ route('store.contact') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Contact Us') }}</a></li>
                    <li><a href="{{ route('store.blog') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Blog') }}</a></li>
                    <li><a href="{{ route('store.pages.show', 'complaint') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Complaints') }}</a></li>
                </ul>
            </div>

            <!-- Vendor Links -->
            <div>
                <h3 class="relative inline-block pb-2 text-sm font-black uppercase tracking-wider text-white after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-8 after:bg-purple-600 after:rounded-full">
                    {{ __('Vendor') }}
                </h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-400">
                    <li><a href="{{ url('/seller') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Seller Central') }}</a></li>
                    <li><a href="{{ url('/seller/register') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Become a Vendor') }}</a></li>
                    <li><a href="{{ url('/seller/login') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Vendor Login') }}</a></li>
                    <li><a href="{{ route('store.contact') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Vendor Support') }}</a></li>
                </ul>
            </div>

            <!-- Privacy and Policies -->
            <div>
                <h3 class="relative inline-block pb-2 text-sm font-black uppercase tracking-wider text-white after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-8 after:bg-purple-600 after:rounded-full">
                    {{ __('Privacy Policy') }}
                </h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-400">
                    <li><a href="{{ route('store.pages.show', 'privacy-policy') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Privacy Policy') }}</a></li>
                    <li><a href="{{ route('store.pages.show', 'terms-and-conditions') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Terms & Conditions') }}</a></li>
                    @if(collect($contentPages ?? [])->contains('slug', 'order-policy'))
                        <li><a href="{{ route('store.pages.show', 'order-policy') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Order Policy') }}</a></li>
                    @endif
                    <li><a href="{{ route('store.pages.show', 'order-procedure') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Order Procedure') }}</a></li>
                    <li><a href="{{ route('store.pages.show', 'delivery-rules') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Delivery Rules') }}</a></li>
                    <li><a href="{{ route('store.pages.show', 'return-policy') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Return Policy') }}</a></li>
                    @if(collect($contentPages ?? [])->contains('slug', 'policies-and-notes'))
                        <li><a href="{{ route('store.pages.show', 'policies-and-notes') }}" class="transition hover:text-purple-400 hover:pl-1">{{ __('Policies and Notes') }}</a></li>
                    @endif
                </ul>
            </div>

            <!-- Newsletter -->
            <div>
                <h3 class="relative inline-block pb-2 text-sm font-black uppercase tracking-wider text-white after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-8 after:bg-purple-600 after:rounded-full">
                    {{ __('Newsletter') }}
                </h3>
                <p class="mt-4 text-sm leading-relaxed text-slate-400">
                    {{ __('Subscribe for offers and updates.') }}
                </p>
                <form data-newsletter-form action="{{ route('store.newsletter.subscribe') }}" method="POST" data-success-message="{{ __('Thank you! Your subscription is complete.') }}" class="mt-4 flex items-center">
                    @csrf
                    <input type="email" name="email" required placeholder="{{ __('Enter your email...') }}" class="h-10 w-full rounded-l-xl border border-slate-800 bg-slate-900 px-3.5 text-sm text-white outline-none focus:border-purple-600">
                    <button type="submit" class="h-10 rounded-r-xl bg-purple-700 px-4 text-sm font-bold text-white transition hover:bg-purple-800">
                        {{ __('Join') }}
                    </button>
                </form>

                <!-- Payment Methods -->
                <div class="mt-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Payment Methods') }}</p>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1.5 text-xs font-black text-white">COD</span>
                        <span class="rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1.5 text-xs font-black text-rose-400">bKash</span>
                        <span class="rounded-lg border border-slate-800 bg-slate-900 px-2.5 py-1.5 text-xs font-black text-amber-400">Nagad</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Copyright Bar -->
    <div class="border-t border-slate-900 bg-black px-4 py-5 text-center text-sm text-slate-500">
        <div class="storefront-shell flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p>© {{ date('Y') }} {{ $generalSettings['site_title'] ?? 'Tisilo Supermarket' }}. {{ __('All rights reserved.') }}</p>
            <p class="text-xs text-slate-600">{{ __('Made with passion for online shopping in Bangladesh') }}</p>
        </div>
    </div>
</footer>

<!-- Fixed Mobile Bottom Navigation Bar (Matching tisilo.net mobile experience) -->
<nav class="fixed bottom-0 left-0 right-0 z-40 border-t border-slate-200 bg-white/98 py-1.5 shadow-2xl backdrop-blur-md md:hidden" aria-label="{{ __('Mobile Navigation') }}">
    <div class="grid grid-cols-5 text-center">
        <!-- 1. Home -->
        <a href="{{ route('store.home') }}" class="flex flex-col items-center justify-center py-1 text-xs font-bold transition {{ request()->routeIs('store.home') ? 'text-purple-700' : 'text-slate-600 hover:text-purple-700' }}">
            @svg('heroicon-o-home', 'size-5')
            <span class="mt-0.5">{{ __('Home') }}</span>
        </a>

        <!-- 2. Category Drawer Trigger -->
        <button type="button" class="flex flex-col items-center justify-center py-1 text-xs font-bold text-slate-600 transition hover:text-purple-700" id="mobile-nav-category-btn">
            @svg('heroicon-o-squares-2x2', 'size-5')
            <span class="mt-0.5">{{ __('Category') }}</span>
        </button>

        <!-- 3. Tracking -->
        <a href="{{ auth()->check() ? route('store.account.dashboard') : route('store.account.login') }}" class="flex flex-col items-center justify-center py-1 text-xs font-bold text-slate-600 transition hover:text-purple-700">
            @svg('heroicon-o-truck', 'size-5')
            <span class="mt-0.5">{{ __('Tracking') }}</span>
        </a>

        <!-- 4. Cart -->
        <a href="{{ route('store.cart.index') }}" class="relative flex flex-col items-center justify-center py-1 text-xs font-bold transition {{ request()->routeIs('store.cart.*') ? 'text-purple-700' : 'text-slate-600 hover:text-purple-700' }}">
            <span class="relative">
                @svg('heroicon-o-shopping-bag', 'size-5')
                @if($cartCount > 0)
                    <span class="absolute -right-2 -top-1.5 grid size-4 place-items-center rounded-full bg-purple-700 text-[9px] font-black text-white">{{ $cartCount }}</span>
                @endif
            </span>
            <span class="mt-0.5">{{ __('Cart') }}</span>
        </a>

        <!-- 5. Login / Account -->
        <a href="{{ auth()->check() ? route('store.account.dashboard') : route('store.account.login') }}" class="flex flex-col items-center justify-center py-1 text-xs font-bold transition {{ request()->routeIs('store.account.*') ? 'text-purple-700' : 'text-slate-600 hover:text-purple-700' }}">
            @svg('heroicon-o-user', 'size-5')
            <span class="mt-0.5">{{ auth()->check() ? __('Account') : __('Login') }}</span>
        </a>
    </div>
</nav>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-newsletter-form]').forEach(form => {
            form.addEventListener('submit', async event => {
                event.preventDefault();
                const button = form.querySelector('button[type="submit"]');
                if (button) button.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Please check the email address and try again.');
                    window.alert(payload.message || form.dataset.successMessage);
                    form.reset();
                } catch (error) {
                    window.alert(error.message || 'Subscription could not be saved. Please try again.');
                } finally {
                    if (button) button.disabled = false;
                }
            });
        });

        document.querySelectorAll('[data-language-select]').forEach(select => {
            select.addEventListener('change', function() {
                this.form?.requestSubmit();
            });
        });

        // Mobile Drawer Toggle
        const drawer = document.getElementById('mobile-drawer');
        const backdrop = document.getElementById('mobile-drawer-backdrop');
        const menuButtons = document.querySelectorAll('[data-mobile-menu-button], #mobile-nav-category-btn');
        const closeButtons = document.querySelectorAll('[data-drawer-close]');

        function openDrawer() {
            if (drawer && backdrop) {
                drawer.classList.remove('-translate-x-full');
                backdrop.classList.remove('opacity-0', 'pointer-events-none');
                backdrop.classList.add('opacity-100', 'pointer-events-auto');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeDrawer() {
            if (drawer && backdrop) {
                drawer.classList.add('-translate-x-full');
                backdrop.classList.remove('opacity-100', 'pointer-events-auto');
                backdrop.classList.add('opacity-0', 'pointer-events-none');
                document.body.classList.remove('overflow-hidden');
            }
        }

        menuButtons.forEach(btn => btn.addEventListener('click', openDrawer));
        closeButtons.forEach(btn => btn.addEventListener('click', closeDrawer));

        // Subcategory Collapsible in Drawer
        const toggleButtons = document.querySelectorAll('[data-drawer-toggle]');
        toggleButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const parent = this.closest('[data-drawer-parent]');
                const children = parent ? parent.querySelector('[data-drawer-children]') : null;
                const icon = this.querySelector('svg');

                if (children) {
                    const isHidden = children.classList.contains('hidden');
                    if (isHidden) {
                        children.classList.remove('hidden');
                        if (icon) icon.classList.add('rotate-180');
                    } else {
                        children.classList.add('hidden');
                        if (icon) icon.classList.remove('rotate-180');
                    }
                }
            });
        });

        // Desktop category mega menu
        const categoryNavigation = document.querySelector('[data-storefront-category-navigation]');
        const categoryMenuButton = document.querySelector('[data-desktop-category-menu-button]');
        const categoryMenuPanel = document.querySelector('[data-desktop-category-menu-panel]');
        const categoryMenuChevron = document.querySelector('[data-desktop-category-menu-chevron]');

        function setDesktopCategoryMenu(open, restoreFocus = false) {
            if (!categoryMenuButton || !categoryMenuPanel) {
                return;
            }

            categoryMenuButton.setAttribute('aria-expanded', String(open));
            categoryMenuPanel.setAttribute('aria-hidden', String(!open));
            categoryMenuPanel.classList.toggle('invisible', !open);
            categoryMenuPanel.classList.toggle('pointer-events-none', !open);
            categoryMenuPanel.classList.toggle('translate-y-2', !open);
            categoryMenuPanel.classList.toggle('opacity-0', !open);
            categoryMenuPanel.classList.toggle('visible', open);
            categoryMenuPanel.classList.toggle('pointer-events-auto', open);
            categoryMenuPanel.classList.toggle('translate-y-0', open);
            categoryMenuPanel.classList.toggle('opacity-100', open);
            categoryMenuChevron?.classList.toggle('rotate-180', open);

            if (!open && restoreFocus) {
                categoryMenuButton.focus();
            }
        }

        categoryMenuButton?.addEventListener('click', function() {
            setDesktopCategoryMenu(this.getAttribute('aria-expanded') !== 'true');
        });

        document.querySelectorAll('[data-desktop-category-menu-close]').forEach(button => {
            button.addEventListener('click', () => setDesktopCategoryMenu(false, true));
        });

        categoryMenuPanel?.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => setDesktopCategoryMenu(false));
        });

        document.addEventListener('click', function(event) {
            if (categoryNavigation && !categoryNavigation.contains(event.target)) {
                setDesktopCategoryMenu(false);
            }
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && categoryMenuButton?.getAttribute('aria-expanded') === 'true') {
                setDesktopCategoryMenu(false, true);
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth < 768) {
                setDesktopCategoryMenu(false);
            }
        });
    });
</script>
@endpush

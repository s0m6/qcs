<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'نظام مقارنة العروض')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f8f6f2] text-[#0f0e0c]">
    @php
        $authUser = auth()->user();
        $sidebarCategories = $authUser ? $authUser->accessibleCategoriesQuery()->orderBy('name')->take(8)->get() : collect();
        $canManageUsers = $authUser && ($authUser->hasRole('super-admin') || $authUser->can('users.manage'));
        $canManageRoles = $authUser && ($authUser->hasRole('super-admin') || $authUser->can('roles.manage'));
    @endphp

    <div class="flex min-h-screen">
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" onclick="toggleSidebar(false)" class="no-print fixed inset-0 z-30 hidden bg-[#0f0e0c]/70 backdrop-blur-xs lg:hidden"></div>

        <!-- Sidebar -->
        <aside id="app-sidebar" class="no-print fixed inset-y-0 right-0 z-40 flex w-72 translate-x-full flex-col border-l border-[#c9a76e]/20 bg-[#0f0e0c] text-white shadow-2xl transition-transform duration-300 lg:static lg:translate-x-0">
            <!-- Brand -->
            <div class="flex items-center justify-between border-b border-white/10 px-5 py-5">
                <a href="{{ route('categories.index') }}" class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#c9a76e] text-[#0f0e0c] shadow-sm">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-base font-extrabold tracking-tight text-white">نظام مقارنة العروض</div>
                        <div class="text-xs text-[#c9a76e]">مقارنة واعتماد الأسعار</div>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar(false)" class="rounded-lg p-1.5 text-stone-300 hover:bg-white/10 lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6">
                <div>
                    <p class="mb-2 px-3 text-xs font-semibold tracking-wider text-[#c9a76e]/80">القائمة الرئيسية</p>
                    <ul class="space-y-1.5">
                        <li>
                            <a href="{{ route('categories.index') }}"
                               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('categories.index') || request()->routeIs('home') ? 'bg-[#c9a76e] text-[#0f0e0c]' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span>التصنيفات</span>
                            </a>
                        </li>
                    </ul>
                </div>

                @if ($sidebarCategories->isNotEmpty())
                    <div>
                        <p class="mb-2 px-3 text-xs font-semibold tracking-wider text-[#c9a76e]/80">التصنيفات المتاحة</p>
                        <ul class="space-y-1">
                            @foreach ($sidebarCategories as $sideCat)
                                @php
                                    $isActiveCat = request()->routeIs('categories.show') && request()->route('category')?->id === $sideCat->id;
                                @endphp
                                <li>
                                    <a href="{{ route('categories.show', $sideCat) }}"
                                       class="flex items-center justify-between rounded-xl px-3.5 py-2 text-sm transition {{ $isActiveCat ? 'bg-[#c9a76e]/20 font-bold text-[#c9a76e] border border-[#c9a76e]/40' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                                        <span class="flex items-center gap-2.5 truncate">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $sideCat->theme()['solid'] }}"></span>
                                            <span class="truncate">{{ $sideCat->name }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($canManageUsers || $canManageRoles)
                    <div>
                        <p class="mb-2 px-3 text-xs font-semibold tracking-wider text-[#c9a76e]/80">الإدارة والصلاحيات</p>
                        <ul class="space-y-1.5">
                            @if ($canManageUsers)
                                <li>
                                    <a href="{{ route('users.index') }}"
                                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('users.*') ? 'bg-[#c9a76e] text-[#0f0e0c]' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>قسم المستخدمين</span>
                                    </a>
                                </li>
                            @endif

                            @if ($canManageRoles)
                                <li>
                                    <a href="{{ route('roles.index') }}"
                                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-bold transition {{ request()->routeIs('roles.*') ? 'bg-[#c9a76e] text-[#0f0e0c]' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                        <span>قسم الصلاحيات</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif
            </nav>

            <!-- User Footer -->
            @if ($authUser)
                <div class="border-t border-white/10 p-4">
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-[#c9a76e]/20 bg-[#1a1814] p-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-white">{{ $authUser->name }}</p>
                            <p class="truncate text-xs text-[#c9a76e]">{{ $authUser->roles->first()?->name ?? 'مستخدم' }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" title="تسجيل الخروج" class="rounded-lg p-2 text-stone-300 transition hover:bg-rose-500/20 hover:text-rose-300">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Top Bar -->
            <header class="no-print sticky top-0 z-20 flex items-center justify-between border-b border-[#c9a76e]/25 bg-white px-4 py-3.5 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleSidebar(true)" class="rounded-xl border border-stone-200 p-2 text-[#0f0e0c] hover:bg-[#f7f2e8] lg:hidden">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div>
                        <h1 class="text-base font-extrabold text-[#0f0e0c] sm:text-lg">@yield('page_title', 'لوحة التحكم')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-3 text-xs text-stone-600">
                    @yield('header_actions')
                </div>
            </header>

            <!-- Flash Messages -->
            <div class="no-print px-4 pt-4 lg:px-8">
                @if (session('success'))
                    <div class="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-600 text-white">✓</span>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">✕</button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs">
                        <div class="mb-1 font-bold">يرجى الانتباه للأخطاء التالية:</div>
                        <ul class="list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Page Body -->
            <main class="flex-1 px-4 pb-10 pt-2 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        window.sanitizeEnglishDigits = function (input) {
            const arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫', '،'];
            const english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '.'];
            let val = input.value;
            arabic.forEach((ch, idx) => {
                val = val.split(ch).join(english[idx]);
            });
            val = val.replace(/[^0-9.]/g, '');
            const firstDot = val.indexOf('.');
            if (firstDot !== -1) {
                val = val.slice(0, firstDot + 1) + val.slice(firstDot + 1).replace(/\./g, '');
            }
            if (input.value !== val) {
                input.value = val;
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[type="number"]').forEach((el) => {
                el.setAttribute('type', 'text');
                el.setAttribute('lang', 'en');
                el.setAttribute('inputmode', 'decimal');
                el.classList.add('num-en');
                el.addEventListener('input', () => window.sanitizeEnglishDigits(el));
            });
        });

        function toggleSidebar(open) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            if (open) {
                sidebar.classList.remove('translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
    </script>
    @stack('scripts')
</body>
</html>

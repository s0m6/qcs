<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول - نظام مقارنة العروض</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#0f0e0c] p-4">
    <div class="w-full max-w-md space-y-6">
        <!-- Brand Header -->
        <div class="text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#c9a76e] text-[#0f0e0c] shadow-lg">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold text-white">نظام مقارنة العروض</h1>
            <p class="mt-1 text-sm text-[#c9a76e]">نظام إدارة ومقارنة واعتماد عروض الأسعار</p>
        </div>

        <!-- Login Card -->
        <div class="rounded-3xl border border-[#c9a76e]/30 bg-white p-7 shadow-2xl">
            <h2 class="mb-5 text-lg font-extrabold text-[#0f0e0c]">تسجيل الدخول</h2>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-xl border border-stone-200 bg-[#faf8f4] px-4 py-2.5 text-sm text-[#0f0e0c] outline-none transition focus:border-[#c9a76e] focus:bg-white focus:ring-4 focus:ring-[#c9a76e]/20"
                           placeholder="name@example.com">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold text-[#0f0e0c]">كلمة المرور</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-xl border border-stone-200 bg-[#faf8f4] px-4 py-2.5 text-sm text-[#0f0e0c] outline-none transition focus:border-[#c9a76e] focus:bg-white focus:ring-4 focus:ring-[#c9a76e]/20"
                           placeholder="••••••••">
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-stone-600">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-stone-300 text-[#c9a76e] focus:ring-[#c9a76e]">
                    <span>تذكرني على هذا الجهاز</span>
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-[#c9a76e] px-5 py-3 text-sm font-extrabold text-[#0f0e0c] shadow-sm transition hover:bg-[#b8955b] active:scale-[0.99]">
                    دخول للنظام
                </button>
            </form>
        </div>

        <!-- Quick Demo Accounts -->
        <!-- <div class="rounded-2xl border border-[#c9a76e]/25 bg-[#1a1814] p-4 text-xs text-stone-200">
            <div class="mb-2 font-bold text-[#c9a76e]">حسابات تجريبية جاهزة (كلمة المرور: <code class="rounded bg-white/10 px-1.5 py-0.5 text-white">password</code>):</div>
            <div class="grid gap-1.5">
                <button type="button" onclick="fillLogin('admin@example.com')" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-1.5 text-right transition hover:bg-[#c9a76e]/20">
                    <span>مدير النظام (كل الصلاحيات)</span>
                    <span class="font-mono text-[#c9a76e]">admin@example.com</span>
                </button>
                <button type="button" onclick="fillLogin('approver@example.com')" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-1.5 text-right transition hover:bg-[#c9a76e]/20">
                    <span>مدير المشتريات (إنشاء واعتماد)</span>
                    <span class="font-mono text-[#c9a76e]">approver@example.com</span>
                </button>
                <button type="button" onclick="fillLogin('plumbing@example.com')" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-1.5 text-right transition hover:bg-[#c9a76e]/20">
                    <span>مسؤول السباكة فقط (بدون اعتماد)</span>
                    <span class="font-mono text-[#c9a76e]">plumbing@example.com</span>
                </button>
            </div>
        </div> -->
    </div>

    <script>
        function fillLogin(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>

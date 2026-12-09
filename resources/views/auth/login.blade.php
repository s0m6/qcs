<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول - ميزان العروض</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-900 via-indigo-950 to-violet-950 flex items-center justify-center p-4">
    <div class="w-full max-w-md space-y-6">
        <!-- Brand Header -->
        <div class="text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 via-violet-500 to-fuchsia-500 shadow-xl shadow-indigo-500/30">
                <svg class="h-7 w-7 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold text-white">ميزان العروض</h1>
            <p class="mt-1 text-sm text-indigo-200/80">نظام إدارة ومقارنة واعتماد عروض الأسعار</p>
        </div>

        <!-- Login Card -->
        <div class="rounded-3xl border border-white/10 bg-white/95 p-7 shadow-2xl backdrop-blur-xl">
            <h2 class="mb-5 text-lg font-bold text-slate-900">تسجيل الدخول</h2>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">البريد الإلكتروني</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                           placeholder="name@example.com">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">كلمة المرور</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10"
                           placeholder="••••••••">
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>تذكرني على هذا الجهاز</span>
                </label>

                <button type="submit"
                        class="w-full rounded-xl bg-gradient-to-l from-indigo-600 via-blue-600 to-violet-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 transition hover:brightness-110 active:scale-[0.99]">
                    دخول للنظام
                </button>
            </form>
        </div>

        <!-- Quick Demo Accounts -->
        <div class="rounded-2xl border border-white/10 bg-white/10 p-4 text-xs text-indigo-100 backdrop-blur-md">
            <div class="mb-2 font-bold text-white">حسابات تجريبية جاهزة (كلمة المرور: <code class="rounded bg-white/15 px-1.5 py-0.5">password</code>):</div>
            <div class="grid gap-1.5">
                <button type="button" onclick="fillLogin('admin@example.com')" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-1.5 text-right transition hover:bg-white/15">
                    <span>مدير النظام (كل الصلاحيات)</span>
                    <span class="font-mono text-indigo-200">admin@example.com</span>
                </button>
                <button type="button" onclick="fillLogin('approver@example.com')" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-1.5 text-right transition hover:bg-white/15">
                    <span>مدير المشتريات (إنشاء واعتماد)</span>
                    <span class="font-mono text-indigo-200">approver@example.com</span>
                </button>
                <button type="button" onclick="fillLogin('plumbing@example.com')" class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-1.5 text-right transition hover:bg-white/15">
                    <span>مسؤول السباكة فقط (بدون اعتماد)</span>
                    <span class="font-mono text-indigo-200">plumbing@example.com</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        function fillLogin(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>

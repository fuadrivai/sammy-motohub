<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Sammy MotoHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="m-0 min-h-screen bg-white font-sans text-slate-800">
    <main class="grid min-h-screen lg:grid-cols-[58%_42%]">
        <section class="hidden min-h-screen p-5 lg:block">
            <img
                class="h-full w-full rounded-md object-cover"
                src="https://images.unsplash.com/photo-1558981806-ec527fa84c39?auto=format&fit=crop&w=1600&q=85"
                alt="Motorcycle"
            >
        </section>

        <section class="flex min-h-screen items-center justify-center bg-white px-6 py-10 sm:px-12">
            <form class="w-full max-w-lg" method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-10 flex items-center gap-3 text-orange-500">
                    <span class="grid h-11 w-11 grid-cols-2 place-content-center gap-1 rounded-full bg-orange-500">
                        <span class="h-2 w-2 rounded-full bg-white"></span>
                        <span class="h-2 w-2 rounded-full bg-white"></span>
                        <span class="h-2 w-2 rounded-full bg-white"></span>
                        <span class="h-2 w-2 rounded-full bg-white"></span>
                    </span>
                    <span class="text-3xl font-bold">Sammy<span class="text-slate-800">MotoHub</span></span>
                </div>

                <div class="mb-8">
                    <h1 class="text-2xl font-bold text-slate-900">Selamat Datang</h1>
                    <p class="mt-2 text-slate-500">Masuk untuk mengelola sistem dealer</p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <label class="block text-sm font-semibold text-slate-700" for="email">Email Address</label>
                <input
                    id="email"
                    class="mt-2 h-12 w-full rounded-md border border-slate-300 px-4 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >

                <label class="mt-5 block text-sm font-semibold text-slate-700" for="password">Password</label>
                <input
                    id="password"
                    class="mt-2 h-12 w-full rounded-md border border-slate-300 px-4 outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                    type="password"
                    name="password"
                    required
                >

                <label class="mt-5 flex items-center gap-3 text-sm text-slate-600">
                    <input class="h-4 w-4 rounded border-slate-300 text-orange-500 focus:ring-orange-500" type="checkbox" name="remember" value="1">
                    Remember my preference
                </label>

                <button class="mt-7 h-12 w-full rounded-md bg-orange-500 font-semibold text-white transition hover:bg-orange-600" type="submit">
                    Sign Me In
                </button>

                <div class="mt-8 flex items-center gap-4 text-sm text-slate-500">
                    <span class="h-px flex-1 bg-slate-200"></span>
                    <span>Continue With</span>
                    <span class="h-px flex-1 bg-slate-200"></span>
                </div>

                <div class="mt-5 grid grid-cols-3 gap-3">
                    <a class="flex h-11 items-center justify-center rounded-md border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50" href="#">Facebook</a>
                    <a class="flex h-11 items-center justify-center rounded-md border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50" href="#">Google</a>
                    <a class="flex h-11 items-center justify-center rounded-md border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50" href="#">LinkedIn</a>
                </div>

                <p class="mt-7 text-center text-sm text-slate-500">
                    Need help accessing your account?
                    <a class="font-medium text-orange-500 hover:text-orange-600" href="#">Contact administrator</a>
                </p>
            </form>
        </section>
    </main>
</body>
</html>

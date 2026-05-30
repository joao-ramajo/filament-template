<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Admin Template') }}</title>

        @fonts

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-[radial-gradient(circle_at_top,_#fef3c7,_#fffbeb_45%,_#f8fafc)] text-slate-900">
        <main class="flex min-h-screen items-center justify-center px-6 py-12">
            <section class="w-full max-w-2xl overflow-hidden rounded-[2rem] border border-amber-200/70 bg-white/85 shadow-[0_24px_80px_rgba(120,53,15,0.14)] backdrop-blur">
                <div class="p-8 md:p-12">
                    <div class="space-y-6">
                        <div class="inline-flex items-center rounded-full border border-amber-300 bg-amber-100 px-4 py-1 text-sm font-medium text-amber-900">
                            {{ config('app.name', 'Admin Template') }}
                        </div>

                        <div class="space-y-3">
                            <h1 class="text-4xl font-semibold tracking-tight text-slate-950 md:text-5xl">
                                Bem-vindo{{ auth()->check() ? ', '.auth()->user()->name : '' }}.
                            </h1>

                            <p class="text-base text-slate-600 md:text-lg">
                                Entre no painel administrador.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row">
                            <a
                                href="{{ url('/admin') }}"
                                class="inline-flex items-center justify-center rounded-2xl bg-amber-500 px-6 py-3 text-sm font-semibold text-white transition hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2"
                            >
                                Acessar painel administrador
                            </a>

                            @if (auth()->check())
                                <span class="inline-flex items-center justify-center rounded-2xl border border-slate-200 px-6 py-3 text-sm text-slate-600">
                                    Sessao ativa para {{ auth()->user()->email }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </body>
</html>

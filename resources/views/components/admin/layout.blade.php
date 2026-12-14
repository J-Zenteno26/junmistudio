@props(['title' => 'Resumen', 'navigation' => 'summary', 'icon' => null])

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0742a0">
    <title>{{ $title }} · JunmiStudios</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-junmi-cream font-sans text-junmi-blue antialiased">
    <a href="#main-content" class="sr-only fixed top-3 left-3 z-70 rounded-xl bg-white px-4 py-3 font-bold text-junmi-blue focus:not-sr-only">Ir al contenido</a>

    <div data-admin-shell>
        <button type="button" class="admin-sidebar-overlay" data-admin-overlay aria-label="Cerrar menú" aria-hidden="true" tabindex="-1" hidden></button>

        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Panel de navegación" data-admin-sidebar data-open="false">
            <div class="flex items-center justify-between gap-2 px-5 py-6">
                <a href="{{ route('admin.index') }}" class="min-w-0 rounded-lg focus-visible:outline-3 focus-visible:outline-junmi-coral" aria-label="JunmiStudios, ir al resumen">
                    <img src="{{ asset('brand/Logo_Junmi_02.png') }}" alt="JunmiStudios" class="w-36" width="2768" height="1038">
                </a>
                <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-white transition hover:bg-white/15 focus-visible:outline-3 focus-visible:outline-junmi-coral lg:hidden" data-admin-nav-close aria-label="Cerrar menú">
                    <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 5 19 19M19 5 5 19"/></svg>
                </button>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-8">
                <x-admin.navigation :active="$navigation" />
            </div>
        </aside>

        <div class="min-w-0 lg:pl-70" data-admin-workspace>
            <header class="sticky top-0 z-20 border-b border-junmi-blue/10 bg-white/95 backdrop-blur-sm">
                <div class="mx-auto flex min-h-17 max-w-6xl items-center justify-between gap-3 px-4 sm:px-7 lg:px-10">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-4">
                        <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-xl transition hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral lg:hidden" data-admin-nav-toggle aria-label="Abrir menú" aria-controls="admin-sidebar" aria-expanded="false">
                            <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <h1 class="flex min-w-0 items-center gap-2 truncate text-xl font-bold tracking-tight sm:text-2xl">
                            @if ($icon)<x-admin.icon :name="$icon" class="size-6" />@endif
                            <span class="truncate">{{ $title }}</span>
                        </h1>
                    </div>
                    <x-admin.user-menu />
                </div>
            </header>

            <main id="main-content" class="mx-auto min-h-[calc(100vh-4.25rem)] max-w-6xl min-w-0 px-4 py-6 sm:px-7 sm:py-8 lg:px-10 lg:py-10" tabindex="-1">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>

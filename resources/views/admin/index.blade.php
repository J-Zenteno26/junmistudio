<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administración · JunmiStudios</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-junmi-cream font-sans text-junmi-blue antialiased">
    <header class="border-b border-junmi-blue/10 bg-white px-5 py-4 sm:px-8">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4">
            <img src="{{ asset('brand/Logo_Junmi_01.png') }}" alt="JunmiStudios" class="w-36" width="2768" height="1038">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="min-h-11 rounded-xl px-4 text-sm font-bold transition hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral">Cerrar sesión</button>
            </form>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-5 py-10 sm:px-8">
        <h1 class="text-2xl font-bold">Administración</h1>
        <p class="mt-2 text-junmi-blue/70">Sesión iniciada.</p>
    </main>
</body>
</html>

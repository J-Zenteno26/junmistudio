<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0742a0">
    <title>Iniciar sesión · JunmiStudios</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-junmi-cream font-sans text-junmi-blue antialiased">
    <main class="grid min-h-screen grid-cols-1 lg:grid-cols-[minmax(320px,1fr)_minmax(420px,1.1fr)]">
        <section
            class="relative isolate flex min-h-[240px] items-center overflow-hidden bg-junmi-blue px-6 py-8 sm:min-h-[280px] sm:px-10 lg:min-h-screen lg:justify-center lg:px-14"
            aria-label="JunmiStudios"
        >
            <div class="pointer-events-none absolute -left-12 -top-20 size-44 rounded-full bg-junmi-coral sm:size-64 lg:-left-24 lg:-top-16 lg:size-80" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-18 right-4 size-36 rounded-full bg-junmi-yellow sm:size-48 lg:-bottom-24 lg:-right-20 lg:size-88" aria-hidden="true"></div>
            <div class="pointer-events-none absolute right-8 top-8 size-12 rounded-full border-8 border-junmi-cream/55 sm:right-20 lg:right-16 lg:top-18 lg:size-24 lg:border-12" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-10 left-[22%] size-20 rounded-full border-14 border-junmi-coral sm:size-28 lg:bottom-16 lg:left-12 lg:size-40 lg:border-20" aria-hidden="true"></div>

            <img
                src="{{ asset('brand/Logo_Junmi_02.png') }}"
                alt="JunmiStudios, ilustración y diseño"
                class="relative z-10 w-56 max-w-[78%] drop-shadow-lg sm:w-72 lg:w-full lg:max-w-xl"
                width="2768"
                height="1038"
            >
        </section>

        <section class="junmi-login-panel relative isolate flex items-center justify-center overflow-hidden px-4 py-8 sm:px-6 sm:py-10 lg:px-10 lg:py-12">
            {{-- Reemplaza este archivo por una imagen real del ZIP --}}
            <div
                class="absolute inset-0 bg-cover bg-center bg-no-repeat"
                style="background-image: url('{{ asset('brand/login-bg.jpg') }}');"
                aria-hidden="true"
            ></div>

            {{-- Overlay para bajar protagonismo de la imagen --}}
            <div class="absolute inset-0 bg-junmi-cream/88" aria-hidden="true"></div>
            <div class="absolute inset-0 bg-junmi-blue/8" aria-hidden="true"></div>

            <div class="relative z-10 w-full max-w-[480px] rounded-[2rem] bg-white/96 p-6 shadow-junmi sm:p-8 lg:p-10 backdrop-blur-[2px]">
                <div class="mb-8">
                    <span class="mb-4 inline-block h-2 w-12 rounded-full bg-junmi-coral" aria-hidden="true"></span>
                    <h1 class="text-[2rem] font-bold leading-tight tracking-tight sm:text-[2.5rem]">Iniciar sesión</h1>
                    <p class="mt-2 text-base text-junmi-blue/72">Accede al panel administrativo</p>
                </div>

                <form action="{{ route('login.store') }}" method="POST" class="space-y-5" data-login-form>
                    @csrf

                    <div class="space-y-2">
                        <label for="email" class="block text-sm font-bold sm:text-base">Correo electrónico</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            inputmode="email"
                            required
                            autofocus
                            class="junmi-input"
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            @if($errors->has('email')) aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p id="email-error" class="text-sm font-semibold text-junmi-brown" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <label for="password" class="block text-sm font-bold sm:text-base">Contraseña</label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                class="junmi-input pr-24"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                @if($errors->has('password')) aria-describedby="password-error" @endif
                            >
                            <button
                                type="button"
                                class="absolute inset-y-0 right-1 my-1 min-w-[76px] rounded-xl px-3 text-sm font-bold text-junmi-blue transition hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral"
                                data-password-toggle
                                aria-controls="password"
                                aria-pressed="false"
                            >
                                Mostrar
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="text-sm font-semibold text-junmi-brown" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="junmi-button" data-submit-button>
                        <span data-submit-label>Ingresar</span>
                    </button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
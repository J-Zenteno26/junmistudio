<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0742a0">
    <title>Iniciar sesión · JunmiStudios</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="junmi-login-body">
    <main class="junmi-login-shell">
        <section class="junmi-brand-panel" aria-label="JunmiStudios">
            <span class="junmi-shape junmi-shape--coral" aria-hidden="true"></span>
            <span class="junmi-shape junmi-shape--yellow" aria-hidden="true"></span>
            <span class="junmi-shape junmi-shape--ring-light" aria-hidden="true"></span>
            <span class="junmi-shape junmi-shape--ring-coral" aria-hidden="true"></span>
            <span class="junmi-sparkle junmi-sparkle--left" aria-hidden="true">✳</span>
            <span class="junmi-sparkle junmi-sparkle--right" aria-hidden="true">✦</span>
            <img
                class="junmi-brand-logo"
                src="{{ asset('brand/Logo_Junmi_02.png') }}"
                alt="Junmi · Ilustración y diseño"
                width="2768"
                height="1038"
            >
        </section>

        <section class="junmi-access-panel" aria-labelledby="junmi-login-title">
            <div class="junmi-login-card">
                <div class="junmi-login-heading">
                    <span class="junmi-login-accent" aria-hidden="true"></span>
                    <h1 id="junmi-login-title">Iniciar sesión</h1>
                    <p>Accede al panel administrativo</p>
                </div>

                <form action="{{ route('login.store') }}" method="POST" class="junmi-login-form" data-login-form>
                    @csrf
                    <div class="junmi-field">
                        <label for="email">Correo electrónico</label>
                        <input
                            id="email" name="email" type="email" value="{{ old('email') }}"
                            autocomplete="username" inputmode="email" autocapitalize="none"
                            spellcheck="false" required class="junmi-input"
                            aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                            @if($errors->has('email')) aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p id="email-error" class="junmi-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="junmi-field">
                        <label for="password">Contraseña</label>
                        <div class="junmi-password-wrap">
                            <input
                                id="password" name="password" type="password"
                                autocomplete="current-password" required class="junmi-input junmi-input--password"
                                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                @if($errors->has('password')) aria-describedby="password-error" @endif
                            >
                            <button type="button" class="junmi-password-toggle" data-password-toggle
                                aria-controls="password" aria-pressed="false">Mostrar</button>
                        </div>
                        @error('password')
                            <p id="password-error" class="junmi-field-error" role="alert">{{ $message }}</p>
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

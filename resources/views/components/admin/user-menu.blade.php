@php
    $user = auth()->user();
    $roleLabel = match ($user->role?->name) {
        \App\Models\Role::SuperAdmin => 'Superadministrador',
        \App\Models\Role::Admin => 'Administrador',
        \App\Models\Role::Operator => 'Operador',
        default => 'Usuario',
    };
@endphp

<details class="relative min-w-0" data-admin-user-menu>
    <summary class="flex min-h-11 max-w-48 cursor-pointer list-none items-center gap-2 rounded-2xl px-2 transition hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral sm:max-w-64 sm:gap-3" aria-label="Menú de usuario de {{ $user->name }}">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-junmi-coral font-bold text-junmi-blue" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
        <span class="hidden min-w-0 text-left sm:block">
            <span class="block truncate text-sm font-bold">{{ $user->name }}</span>
            <span class="hidden truncate text-xs text-junmi-blue/65 sm:block">{{ $roleLabel }}</span>
        </span>
        <svg aria-hidden="true" class="hidden size-4 shrink-0 sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </summary>

    <div class="absolute right-0 z-30 mt-2 w-64 max-w-[calc(100vw-2rem)] rounded-3xl border border-junmi-blue/10 bg-white p-4 shadow-junmi">
        <p class="truncate font-bold">{{ $user->name }}</p>
        <p class="truncate text-sm text-junmi-blue/65">{{ $user->email }}</p>
        <p class="mt-1 text-xs font-semibold text-junmi-brown">{{ $roleLabel }}</p>
        <form action="{{ route('logout') }}" method="POST" class="mt-4">
            @csrf
            <x-admin.button type="submit">Cerrar sesión</x-admin.button>
        </form>
    </div>
</details>

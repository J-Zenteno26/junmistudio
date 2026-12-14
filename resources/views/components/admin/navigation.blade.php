@props(['active' => 'summary'])

<nav aria-label="Navegación principal" class="flex flex-col gap-1">
    <a href="{{ route('admin.index') }}" @if($active === 'summary') aria-current="page" @endif @class(['flex min-h-12 items-center gap-3 rounded-2xl px-4 font-bold transition focus-visible:outline-3 focus-visible:outline-junmi-coral', 'bg-white text-junmi-blue shadow-sm hover:bg-junmi-cream' => $active === 'summary', 'text-white hover:bg-white/10' => $active !== 'summary'])>
        <x-admin.icon name="layout-dashboard" />
        <span>Resumen</span>
    </a>

    <a href="{{ route('admin.products.index') }}" @if($active === 'products') aria-current="page" @endif @class(['flex min-h-12 items-center gap-3 rounded-2xl px-4 font-bold transition focus-visible:outline-3 focus-visible:outline-junmi-coral', 'bg-white text-junmi-blue shadow-sm hover:bg-junmi-cream' => $active === 'products', 'text-white hover:bg-white/10' => $active !== 'products'])>
        <x-admin.icon name="package" />
        <span>Productos</span>
    </a>

    <a href="{{ route('admin.categories.index') }}" @if($active === 'categories') aria-current="page" @endif @class(['flex min-h-12 items-center gap-3 rounded-2xl px-4 font-bold transition focus-visible:outline-3 focus-visible:outline-junmi-coral', 'bg-white text-junmi-blue shadow-sm hover:bg-junmi-cream' => $active === 'categories', 'text-white hover:bg-white/10' => $active !== 'categories'])>
        <x-admin.icon name="folders" />
        <span>Categorías</span>
    </a>

    <p class="px-4 pt-7 pb-2 text-xs font-bold tracking-widest text-white/55 uppercase">Próximas secciones</p>
    @foreach (['Inventario' => 'boxes', 'Pedidos' => 'shopping-bag', 'Clientes' => 'users', 'Descuentos' => 'badge-percent', 'Configuración' => 'settings'] as $section => $icon)
        <span class="flex min-h-11 items-center justify-between gap-2 rounded-2xl px-4 text-sm text-white/65" aria-disabled="true">
            <span class="flex min-w-0 items-center gap-3"><x-admin.icon :name="$icon" /><span>{{ $section }}</span></span>
            <span class="text-xs font-bold tracking-wide text-white/65 uppercase">Pronto</span>
        </span>
    @endforeach
</nav>

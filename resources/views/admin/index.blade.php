<x-admin.layout title="Resumen">
    <div class="grid min-w-0 gap-6">
        <section class="min-w-0 overflow-hidden rounded-3xl border border-junmi-blue/10 bg-white p-6 shadow-junmi sm:p-8">
            <span class="mb-5 block h-2 w-12 rounded-full bg-junmi-coral" aria-hidden="true"></span>
            <p class="text-xs font-bold tracking-widest text-junmi-brown uppercase">Panel administrativo</p>
            <h2 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl">Bienvenido, {{ auth()->user()->name }}</h2>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-junmi-blue/70 sm:text-base">Este es el punto de partida para administrar tu tienda. Las secciones se incorporarán a medida que estén disponibles.</p>
        </section>

        <section aria-labelledby="overview-title" class="min-w-0">
            <div class="mb-4 flex items-center gap-3">
                <span class="size-3 rounded-full bg-junmi-yellow" aria-hidden="true"></span>
                <h2 id="overview-title" class="text-lg font-bold">Resumen general</h2>
            </div>
            <div class="rounded-3xl border border-dashed border-junmi-blue/20 bg-white/70 px-6 py-10 text-center sm:px-10 sm:py-14">
                <p class="font-bold">Aún no hay métricas disponibles</p>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-junmi-blue/65">Aquí verás el estado de tu tienda cuando se habiliten los módulos correspondientes.</p>
            </div>
        </section>
    </div>
</x-admin.layout>

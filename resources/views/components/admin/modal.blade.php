@props(['title', 'id' => 'admin-modal', 'model' => 'modalOpen', 'closeAction' => 'cancelModal'])

<dialog id="{{ $id }}" wire:ignore.self x-data="adminModal($el)" x-effect="sync($wire.{{ $model }})" x-on:close="onClose($wire, '{{ $model }}', '{{ $closeAction }}')" x-on:click.self="$wire.{{ $closeAction }}()" aria-modal="true" aria-labelledby="{{ $id }}-title" class="m-auto max-h-[calc(100dvh-1rem)] w-[calc(100vw-1rem)] max-w-lg overflow-y-auto rounded-3xl border border-junmi-blue/10 bg-white p-0 text-junmi-blue shadow-junmi backdrop:bg-junmi-blue/55 sm:w-[calc(100vw-2rem)]">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-junmi-blue/10 bg-white px-5 py-4 sm:px-6">
        <h2 id="{{ $id }}-title" class="min-w-0 text-lg font-bold">{{ $title }}</h2>
        <button type="button" wire:click="{{ $closeAction }}" class="flex size-11 shrink-0 items-center justify-center rounded-xl hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral" aria-label="Cerrar ventana">
            <x-admin.icon name="x" />
        </button>
    </div>
    <div class="min-w-0 px-5 py-5 sm:px-6">{{ $slot }}</div>
</dialog>

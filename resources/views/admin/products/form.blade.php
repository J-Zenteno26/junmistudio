<x-admin.layout :title="isset($product) ? 'Editar producto' : 'Nuevo producto'" navigation="products" icon="package">
    <livewire:admin.product-form :product-id="$product->id ?? null" />
</x-admin.layout>

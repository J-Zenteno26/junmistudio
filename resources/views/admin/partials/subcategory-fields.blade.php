<div class="junmi-field min-w-0">
    <label for="subcategory-name">Nombre</label>
    <input id="subcategory-name" type="text" wire:model="subcategoryForm.name" class="junmi-input" maxlength="120" aria-invalid="{{ $errors->has('subcategoryForm.name') ? 'true' : 'false' }}" @if ($errors->has('subcategoryForm.name')) aria-describedby="subcategory-name-error" @endif>
    @error('subcategoryForm.name') <p id="subcategory-name-error" class="junmi-field-error">{{ $message }}</p> @enderror
</div>
<div class="junmi-field min-w-0">
    <label for="subcategory-order">Orden</label>
    <input id="subcategory-order" type="number" wire:model="subcategoryForm.sort_order" class="junmi-input" min="0" max="65535" step="1" inputmode="numeric" aria-invalid="{{ $errors->has('subcategoryForm.sort_order') ? 'true' : 'false' }}" @if ($errors->has('subcategoryForm.sort_order')) aria-describedby="subcategory-order-error" @endif>
    @error('subcategoryForm.sort_order') <p id="subcategory-order-error" class="junmi-field-error">{{ $message }}</p> @enderror
</div>

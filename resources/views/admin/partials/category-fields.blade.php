<div class="junmi-field min-w-0">
    <label for="category-name">Nombre</label>
    <input id="category-name" type="text" wire:model="categoryForm.name" class="junmi-input" maxlength="120" aria-invalid="{{ $errors->has('categoryForm.name') ? 'true' : 'false' }}" @if ($errors->has('categoryForm.name')) aria-describedby="category-name-error" @endif>
    @error('categoryForm.name') <p id="category-name-error" class="junmi-field-error">{{ $message }}</p> @enderror
</div>
<div class="junmi-field min-w-0">
    <label for="category-order">Orden</label>
    <input id="category-order" type="number" wire:model="categoryForm.sort_order" class="junmi-input" min="0" max="65535" step="1" inputmode="numeric" aria-invalid="{{ $errors->has('categoryForm.sort_order') ? 'true' : 'false' }}" @if ($errors->has('categoryForm.sort_order')) aria-describedby="category-order-error" @endif>
    @error('categoryForm.sort_order') <p id="category-order-error" class="junmi-field-error">{{ $message }}</p> @enderror
</div>

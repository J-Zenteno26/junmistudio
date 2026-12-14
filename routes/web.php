<?php

use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/admin', 'admin.index')
    ->middleware(['auth', 'active', 'admin.role'])
    ->name('admin.index');

Route::view('/admin/categories', 'admin.categories')
    ->middleware(['auth', 'active', 'admin.role'])
    ->name('admin.categories.index');

Route::middleware(['auth', 'active', 'admin.role'])->prefix('admin/products')->name('admin.products.')->group(function (): void {
    Route::view('/', 'admin.products.index')->name('index');
    Route::view('/create', 'admin.products.form')->name('create');
    Route::get('/{product}/edit', fn (Product $product) => view('admin.products.form', ['product' => $product]))->name('edit');
});

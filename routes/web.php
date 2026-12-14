<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/admin', 'admin.index')
    ->middleware(['auth', 'active', 'admin.role'])
    ->name('admin.index');

Route::view('/admin/categories', 'admin.categories')
    ->middleware(['auth', 'active', 'admin.role'])
    ->name('admin.categories.index');

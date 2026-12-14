<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::view('/admin', 'admin.index')
    ->middleware(['auth', 'active', 'admin.role'])
    ->name('admin.index');

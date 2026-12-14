<?php

use Illuminate\Support\Facades\Route;
use Webkul\Peru\Http\Controllers\ComprobanteCompraController;

Route::redirect('/admin-login', '/admin/login')
    ->name('login');

Route::middleware(['web', 'auth'])
    ->get('/peru/comprobantes/{comprobante}', ComprobanteCompraController::class)
    ->name('peru.comprobantes.ver');

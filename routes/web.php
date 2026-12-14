<?php

use Illuminate\Support\Facades\Route;
use Webkul\Chatter\Http\Controllers\AttachmentController;
use Webkul\Peru\Http\Controllers\ComprobanteCompraController;

Route::redirect('/admin-login', '/admin/login')
    ->name('login');

Route::middleware(['web', 'auth'])
    ->get('/peru/comprobantes/{comprobante}', ComprobanteCompraController::class)
    ->name('peru.comprobantes.ver');

Route::middleware(['web', 'auth'])
    ->get('/chatter/adjuntos/{attachment}', AttachmentController::class)
    ->name('chatter.adjuntos.ver');

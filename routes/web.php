<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/struk/{sale}', ReceiptController::class)->middleware('auth')->name('sales.receipt');

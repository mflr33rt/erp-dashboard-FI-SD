<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BranchSwitchController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SalesOrderController;
use Illuminate\Support\Facades\Route;

// Route / langsung ke Dashboard ERP PT Megah Abadi
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Switch Filter Head Office / Cabang
Route::post('/switch-branch', BranchSwitchController::class)->name('branch.switch');

// Modul Sales & Distribution (SD) - Sales Orders
Route::prefix('sales')->name('sales.')->group(function () {
    Route::get('/', [SalesOrderController::class, 'index'])->name('index');
    Route::get('/create', [SalesOrderController::class, 'create'])->name('create');
    Route::post('/', [SalesOrderController::class, 'store'])->name('store');
    Route::get('/{salesOrder}', [SalesOrderController::class, 'show'])->name('show');
    Route::post('/{salesOrder}/confirm', [SalesOrderController::class, 'confirm'])->name('confirm');
    Route::post('/{salesOrder}/invoice', [SalesOrderController::class, 'generateInvoice'])->name('invoice');
});

// Modul Delivery & Barcode Scanner (SD - Inventory Integration)
Route::prefix('deliveries')->name('deliveries.')->group(function () {
    Route::get('/', [DeliveryController::class, 'index'])->name('index');
    Route::get('/{delivery}', [DeliveryController::class, 'show'])->name('show');
    Route::post('/{delivery}/scan', [DeliveryController::class, 'scan'])->name('scan');
});

// Modul Financial Accounting (FI) - Invoices, AR Journals, Payments
Route::prefix('accounting')->name('accounting.')->group(function () {
    Route::get('/', [AccountingController::class, 'index'])->name('index');
    Route::post('/invoices/{invoice}/pay', [AccountingController::class, 'registerPayment'])->name('invoices.pay');
});

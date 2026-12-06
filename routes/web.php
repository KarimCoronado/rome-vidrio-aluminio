<?php

use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\MaterialTypeController;
use App\Http\Controllers\Admin\QuoteController as AdminQuoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\QuotePhotoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'inicio'])->name('inicio');
Route::get('/tienda', [PublicController::class, 'tienda'])->name('tienda');
Route::get('/tienda/{categoria}', [PublicController::class, 'categoria'])
    ->where('categoria', '[a-z0-9-]+')
    ->name('tienda.categoria');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Cotizaciones del cliente: hay que haber iniciado sesión y confirmado el correo (User implementa MustVerifyEmail).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('cotizaciones', QuoteController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy'])
        ->parameters(['cotizaciones' => 'quote'])
        ->names('quotes');

    // Fotos de una cotización (disco privado). El detalle abre también las de cotizaciones canceladas:
    // QuotePolicy decide quién las ve (el administrador sí; el cliente que canceló, no).
    Route::controller(QuotePhotoController::class)
        ->prefix('cotizaciones/{quote}/fotos')
        ->name('quotes.photos.')
        ->scopeBindings()
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::get('{image}', 'show')->withTrashed()->name('show');
            Route::get('{image}/descargar', 'download')->withTrashed()->name('download');
            Route::delete('{image}', 'destroy')->name('destroy');
        });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware(['auth', 'verified', 'can:manage-catalog'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.index')->name('index');
        Route::resource('materials', MaterialController::class);
        Route::resource('tipos-de-material', MaterialTypeController::class)
            ->parameters(['tipos-de-material' => 'materialType'])
            ->names('material-types');

        // El taller revisa y responde las cotizaciones, pero no las borra: son el registro de lo que piden los clientes.
        // El detalle también abre las canceladas (solo lectura); revisar una cancelada da 404.
        Route::resource('cotizaciones', AdminQuoteController::class)
            ->only(['index', 'show', 'update'])
            ->withTrashed(['show'])
            ->parameters(['cotizaciones' => 'quote'])
            ->names('quotes');
    });

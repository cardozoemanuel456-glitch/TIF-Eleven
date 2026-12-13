<?php

use App\Http\Controllers\GestionTifController;
use App\Http\Controllers\TifController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del módulo 4 · Repositorio académico de TIF (Jira SCRUM-34 a SCRUM-40, HU 24 a HU 30)
|--------------------------------------------------------------------------
| La autorización fina está en TifPolicy.
*/

Route::middleware(['auth', 'activo', 'cambio.password'])
    ->prefix('tif')->name('tif.')->group(function () {
        // SCRUM-39 y SCRUM-40 · Gestión y revisión (antes de /{tif} para no chocar).
        Route::get('/gestion', [GestionTifController::class, 'index'])->name('gestion.index');
        Route::get('/mi-tif', [GestionTifController::class, 'miTif'])->name('mio');
        Route::get('/crear', [GestionTifController::class, 'create'])->name('create');
        Route::post('/', [GestionTifController::class, 'store'])->name('store');
        Route::get('/{tif}/editar', [GestionTifController::class, 'edit'])->whereNumber('tif')->name('edit');
        Route::put('/{tif}', [GestionTifController::class, 'update'])->whereNumber('tif')->name('update');
        Route::post('/{tif}/aprobar', [GestionTifController::class, 'aprobar'])->whereNumber('tif')->name('aprobar');
        Route::post('/{tif}/rechazar', [GestionTifController::class, 'rechazar'])->whereNumber('tif')->name('rechazar');

        // Pedido de edición de un TIF publicado: lo pide el alumno y lo responde un profesor.
        Route::post('/{tif}/solicitar-edicion', [GestionTifController::class, 'solicitarEdicion'])->whereNumber('tif')->name('solicitar-edicion');
        Route::post('/{tif}/aprobar-edicion', [GestionTifController::class, 'aprobarEdicion'])->whereNumber('tif')->name('aprobar-edicion');
        Route::post('/{tif}/rechazar-edicion', [GestionTifController::class, 'rechazarEdicion'])->whereNumber('tif')->name('rechazar-edicion');

        // SCRUM-34 a SCRUM-38 · Consulta.
        Route::get('/', [TifController::class, 'index'])->name('index');
        Route::get('/{tif}', [TifController::class, 'show'])->whereNumber('tif')->name('show');
    });

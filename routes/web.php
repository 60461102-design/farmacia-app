<?php

use App\Http\Controllers\AjusteController;
use App\Http\Controllers\CatalogTransferController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DenominacionComunInternacionalController;
use App\Http\Controllers\DenominacionController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\FormaFarmaceuticaController;
use App\Http\Controllers\LaboratorioController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SucursalController;
// CONTROLADOR DE CATEGORÍAS AGREGADO CORRECTAMENTE:
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

Auth::routes();

Route::get('/home', [DashboardController::class, 'index'])
    ->name('home')
    ->middleware('auth');
Route::get('/admin', [DashboardController::class, 'index'])
    ->name('admin.index')
    ->middleware('auth');

// Importar / exportar catálogos en CSV (todos los módulos del panel).
Route::middleware('auth')
    ->prefix('admin/transferencias')
    ->name('admin.transferencias.')
    ->controller(CatalogTransferController::class)
    ->group(function () {
        Route::get('/{modulo}/exportar', 'export')->name('export');
        Route::post('/{modulo}/importar', 'import')->name('import');
    });

// rutas para los ajustes
Route::get('/admin/ajustes', [AjusteController::class, 'index'])->name('admin.ajustes.index')->middleware('auth');
Route::post('/admin/ajustes/create', [AjusteController::class, 'store'])->name('admin.ajustes.store')->middleware('auth');

Route::middleware('auth')
    ->prefix('admin/roles')
    ->name('admin.roles.')
    ->controller(RoleController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{role}', 'update')->name('update');
        Route::delete('/{role}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/usuarios')
    ->name('admin.users.')
    ->controller(UserController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{user}', 'update')->name('update');
        Route::delete('/{user}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/sucursales')
    ->name('admin.sucursales.')
    ->controller(SucursalController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{sucursal}', 'update')->name('update');
        Route::delete('/{sucursal}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/empleados')
    ->name('admin.empleados.')
    ->controller(EmpleadoController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{empleado}', 'update')->name('update');
        Route::delete('/{empleado}', 'destroy')->name('destroy');
    });

/* ==========================================================================
   NUEVOS MÓDULOS SOLICITADOS Y CORREGIDOS
   ========================================================================== */

// 1. Módulo de Categorías (¡Corregido y bien estructurado!)
Route::middleware('auth')
    ->prefix('admin/categorias')
    ->name('admin.categorias.')
    ->controller(CategoriaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{categoria}', 'update')->name('update');
        Route::delete('/{categoria}', 'destroy')->name('destroy');
    });

// 2. Módulo de Denominaciones Comunes Internacionales (DCI) / Sinonimias
Route::middleware('auth')
    ->prefix('admin/sinonimias')
    ->name('admin.sinonimias.')
    ->controller(DenominacionController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{sinonimia}', 'update')->name('update');
        Route::delete('/{sinonimia}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/denominaciones')
    ->name('admin.denominaciones.')
    ->controller(DenominacionComunInternacionalController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{denominacion}', 'update')->name('update');
        Route::delete('/{denominacion}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/laboratorios')
    ->name('admin.laboratorios.')
    ->controller(LaboratorioController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{laboratorio}', 'update')->name('update');
        Route::delete('/{laboratorio}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/formas-farmaceuticas')
    ->name('admin.formas.')
    ->controller(FormaFarmaceuticaController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{forma}', 'update')->name('update');
        Route::delete('/{forma}', 'destroy')->name('destroy');
    });

Route::middleware('auth')
    ->prefix('admin/presentaciones')
    ->name('admin.presentaciones.')
    ->controller(PresentacionController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{presentacion}', 'update')->name('update');
        Route::delete('/{presentacion}', 'destroy')->name('destroy');
    });

// 3. Módulo de Productos (Gestión de Inventario, Códigos de barra, etc.)
Route::middleware('auth')
    ->prefix('admin/productos')
    ->name('admin.productos.')
    ->controller(ProductoController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{producto}/imagen', 'imagen')->name('imagen');
        Route::post('/', 'store')->name('store');
        Route::put('/{producto}', 'update')->name('update');
        Route::delete('/{producto}', 'destroy')->name('destroy');
    });
Route::get('/cargar-datos', function () {
    abort_unless(app()->environment('local'), 404);

    Artisan::call('db:seed', ['--force' => true]);

    return 'Listo, datos cargados';
});

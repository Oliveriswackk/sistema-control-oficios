<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\OficioController;
use App\Http\Controllers\TurnadoController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\OficioArchivoController;
use App\Http\Controllers\SugerenciasController;
use App\Models\Turnado;

/*
|--------------------------------------------------------------------------
| RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/
Route::get('logs', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index']);

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return view('auth.login'); 
});

Route::get('/turnados/{turnado}/atender-correo', [
    OficioController::class,
    'atenderDesdeCorreo'
])
->middleware('signed')
->name('turnados.atender.correo');

/*
|--------------------------------------------------------------------------
| AUTH
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| RUTAS AUTENTICADAS
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [OficioController::class, 'dashboard'])
        ->middleware('verified')
        ->name('dashboard');

    
    
    /*
    |--------------------------------------------------------------------------
    | HOME (Bandeja)
    |--------------------------------------------------------------------------
    */
    Route::get('/home', [OficioController::class, 'home'])
        ->name('home');
    
    
    /*
    |--------------------------------------------------------------------------
    | PERFIL
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');


    /*
    |--------------------------------------------------------------------------
    | FILTROS Y DATATABLES
    |--------------------------------------------------------------------------
    */

    // Consumo para tablas de oficos
    Route::get('/oficios/datatable', [OficioController::class, 'datatable'])
        ->name('oficios.datatable');

    
    /*
    |--------------------------------------------------------------------------
    | SUGERENCIAS (API Directorio - SCO)
    |--------------------------------------------------------------------------
    */
    Route::get('/api/sugerencias/personas', [SugerenciasController::class, 'personas'])
        ->name('api.sugerencias.personas');
    
    Route::get('/api/sugerencias/oficios', [SugerenciasController::class, 'oficios'])
        ->name('api.sugerencias.oficios');
        
        
    /*
    |--------------------------------------------------------------------------
    | OFICIOS
    |--------------------------------------------------------------------------
    */
    
    // LISTADO
    Route::get('/oficios', [OficioController::class, 'index'])
        ->name('oficios.index');

    // DETALLE HTML
    Route::get('/oficios/{oficio}/detalle', [OficioController::class, 'detalle'])
        ->name('oficios.detalle');

    // DETALLE JSON
    Route::get('/oficios/{oficio}/detalle-json', [OficioController::class, 'detalleJson'])
        ->name('oficios.detalle.json');

    // CREAR
    Route::post('/oficios', [OficioController::class, 'store'])
        ->middleware('permission:puede_registrar_oficios')
        ->name('oficios.store');

    // ACTUALIZAR
    Route::put('/oficios/{oficio}', [OficioController::class, 'update'])
        ->name('oficios.update');

    Route::post(
        '/oficios/{oficio}/marcar-enviado',
        [OficioController::class, 'marcarComoEnviado']
    )->name('oficios.marcar-enviado');

    // TURNAR
    Route::get('/oficios/{oficio}/turnar', [OficioController::class, 'turnarModal'])
        ->name('oficios.turnar.modal');
        
    Route::post('/oficios/{oficio}/turnar', [OficioController::class, 'turnar'])
        ->middleware('permission:puede_turnar')
        ->name('oficios.turnar');

    Route::post('/notificaciones/{notificacion}/reintentar', [OficioController::class, 'reintentarNotificacion'])
        ->name('notificaciones.reintentar');

    Route::post('/notificaciones/{notificacion}/copiar-aviso', [OficioController::class, 'copiarAvisoNotificacion'])
        ->name('notificaciones.copiar-aviso');

    // CARGAR ARCHIVO PDF
    Route::post('/oficios/{oficio}/archivos', [OficioArchivoController::class, 'store'])
        ->name('oficios.archivos.store');

    Route::get(
        '/oficios/{oficio}/archivos/{version}/descargar',
        [OficioArchivoController::class, 'download']
    )->name('oficios.archivos.download');

    // CANCELAR
    Route::post('/oficios/{oficio}/cancelar', 
        [OficioController::class, 'cancelar']
    )
    ->name('oficios.cancelar');

    // CONSECUTIVO
    Route::get('/proximo-consecutivo', [OficioController::class, 'proximoConsecutivo']);    

    Route::get('/coordinaciones/{coordinacion}/coordinador', [OficioController::class, 'coordinadorDeCoordinacion'])->name('coordinaciones.coordinador');

    // RESERVAR NO. OFICIO
    Route::post('/oficios/reservar-folios', [
        OficioController::class,
        'reservarFolios'
    ])
    ->middleware('permission:puede_registrar_oficios')
    ->name('oficios.reservar-folios');

    /*Route::post('/oficios/reservar-folios', [
        OficioController::class,
        'reservarFolios'
    ])->name('oficios.reservar-folios'); */

    

    /*
    |--------------------------------------------------------------------------
    | TAGS
    |--------------------------------------------------------------------------
    */
    Route::get(
        '/tags/buscar',
        [TagController::class, 'buscar']
    )->name('tags.buscar');

    Route::post(
        '/oficios/{oficio}/tags',
        [TagController::class, 'agregarTag']
    );

    Route::delete(
        '/oficios/{oficio}/tags/{tag}',
        [TagController::class, 'eliminarTag']
    );


    /*
    |--------------------------------------------------------------------------
    | TURNADOS
    |--------------------------------------------------------------------------
    */

    Route::post('/turnados/{turnado}/atender', [OficioController::class, 'atender'])
        ->name('turnados.atender');


    /*
    |--------------------------------------------------------------------------
    | PRUEBAS PERMISOS
    |--------------------------------------------------------------------------
    */

    Route::get('/sensibles', function () {
        return 'sensibles';
    })->middleware('permission:puede_ver_sensibles');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware([
            \App\Http\Middleware\EnsureCanManageReservations::class
        ])
        ->group(function () {

            Route::get('/reservados', [
                \App\Http\Controllers\Administracion\ReservadosController::class,
                'index'
            ])->name('reservados.index');

            // Validar la selección y calcular el resultado antes de confirmar.
            Route::post('/reservados/previsualizar', [
                \App\Http\Controllers\Administracion\ReservadosController::class,
                'previsualizar'
            ])->name('reservados.previsualizar');

            // Ejecutar la liberación.
            Route::post('/reservados/liberar', [
                \App\Http\Controllers\Administracion\ReservadosController::class,
                'liberar'
            ])->name('reservados.liberar');

        });

});
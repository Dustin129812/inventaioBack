<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BodegaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\IngresoController;
use App\Http\Controllers\EnvioController;
use App\Http\Controllers\ExcelController;
use App\Http\Controllers\MovimientosController;
use App\Http\Controllers\RolController;
use App\Http\Middleware\AuthenticateApiCookie;

Route::post('login', [AuthController::class, 'login']);

//Route::middleware([AuthenticateApiCookie::class])->group(function () {
Route::middleware(['auth:api'])->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    //Productos
    Route::get('productos', [ProductoController::class, 'index']);
    Route::post('producto', [ProductoController::class, 'store ']);
    Route::post('producto/{id}', [ProductoController::class, 'update ']);
    Route::delete('producto/{id}', [ProductoController::class, 'delete']);
    //ingresos
    Route::get('ingresos', [IngresoController::class, 'index']);
    Route::get('ingresos/{id}', [IngresoController::class, 'show']);
    Route::post('ingresos', [IngresoController::class, 'ingresar']);
    //envios
    Route::get('envios', [EnvioController::class, 'index']);
    Route::get('envios/{id}', [EnvioController::class, 'show']);
    Route::post('envios', [EnvioController::class, 'enviar']);
    //excel
    Route::get('expoExcel',[ExcelController::class,'exportExcel']);
    Route::post('/import-excel', [ExcelController::class, 'importFile']);
    //bodegas
    Route::get('bodegas',[BodegaController::class,'index']);
    Route::post('bodega/create',[BodegaController::class,'create']);
    Route::post('bodega/{id}',[BodegaController::class,'update']);
    Route::delete('bodega/delete/{id}',[BodegaController::class,'delete']);
    //roles
    Route::get('roles',[RolController::class,'index']);
    //usuarios
    Route::post('register', [AuthController::class, 'register']);
    Route::get('users', [AuthController::class, 'index']);
    //movimientos
    Route::get('kardex/{inicio}/{fin}/{userId}',[MovimientosController::class,'kardex']);


});

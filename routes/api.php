<?php
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\IngresoController;
use App\Http\Controllers\EnvioController;
use App\Http\Controllers\ExcelController;
use App\Http\Middleware\AuthenticateApiCookie;


Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware([AuthenticateApiCookie::class])->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('productos', [ProductoController::class, 'index']);
    Route::get('ingresos', [IngresoController::class, 'index']);
    Route::get('ingresos/{id}', [IngresoController::class, 'show']);
    Route::post('ingresos', [IngresoController::class, 'ingresar']);
    Route::get('envios', [EnvioController::class, 'index']);
    Route::get('envios/{id}', [EnvioController::class, 'show']);
    Route::post('envios', [EnvioController::class, 'enviar']);
    Route::get('expoExcel',[ExcelController::class,'exportExcel']);
    Route::post('/import-excel', [ExcelController::class, 'importFile']);

});

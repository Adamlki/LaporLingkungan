<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
// PERBAIKAN 1: Pakai Controller yang tadi kita edit (LaporanController), bukan ApiController
use App\Http\Controllers\LaporanController; 

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ===== RUTE PUBLIK (Bisa diakses tanpa login) =====
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// PENTING: Index & Show ditaruh di luar middleware biar Frontend bisa ambil data buat Home
Route::get('/laporan', [LaporanController::class, 'index']);
Route::get('/laporan/{id}', [LaporanController::class, 'show']);


// ===== RUTE PRIVATE (Harus pakai Token / Login) =====
Route::middleware('auth:sanctum')->group(function () {
    
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    Route::post('/logout', [AuthController::class, 'logout']); 
    
    // Create, Update, Delete kita taruh sini biar aman
    Route::post('/laporan', [LaporanController::class, 'store']);
    Route::put('/laporan/{id}', [LaporanController::class, 'update']);
    Route::delete('/laporan/{id}', [LaporanController::class, 'destroy']);
});
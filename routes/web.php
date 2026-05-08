<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Trang chủ - Dashboard
Route::get('/', [ImageController::class, 'index'])->name('home');

// Trang lịch sử
Route::get('/history', function () {
    return view('history');
})->name('history');

// Export kết quả (web route để trả file download)
Route::get('/export/txt/{id}', [ImageController::class, 'exportTxt'])->name('export.txt');

/*
|--------------------------------------------------------------------------
| API Routes (prefix /api)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {

    // Upload ảnh
    Route::post('/upload-image', [ImageController::class, 'upload'])->name('api.upload');

    // Phân tích ảnh (OCR + Landscape)
    Route::post('/analyze', [ImageController::class, 'analyze'])->name('api.analyze');

    // Lấy lịch sử
    Route::get('/history', [ImageController::class, 'history'])->name('api.history');

    // Chi tiết một bản ghi
    Route::get('/analysis/{id}', [ImageController::class, 'show'])->name('api.show');

    // Xoá bản ghi
    Route::delete('/analysis/{id}', [ImageController::class, 'destroy'])->name('api.destroy');
});

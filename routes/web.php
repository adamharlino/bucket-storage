<?php

use App\Http\Controllers\BucketStorageController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/storage/{path}', function (string $path) {
    if (!Storage::disk('public')->exists($path)) {
        abort(404);
    }

    $fullPath = Storage::disk('public')->path($path);
    $mimeType = Storage::disk('public')->mimeType($path) ?? 'application/octet-stream';

    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
    ]);
})->where('path', '.*')->name('storage.serve');

Route::get('/', [BucketStorageController::class, 'index'])->name('storage.index');
Route::post('/buckets', [BucketStorageController::class, 'storeBucket'])->name('buckets.store');
Route::put('/buckets/{bucket}', [BucketStorageController::class, 'updateBucket'])->name('buckets.update');
Route::delete('/buckets/{bucket}', [BucketStorageController::class, 'destroyBucket'])->name('buckets.destroy');

Route::post('/buckets/{bucket}/folders', [BucketStorageController::class, 'storeFolder'])->name('folders.store');
Route::put('/folders/{folder}', [BucketStorageController::class, 'updateFolder'])->name('folders.update');
Route::delete('/folders/{folder}', [BucketStorageController::class, 'destroyFolder'])->name('folders.destroy');

Route::post('/buckets/{bucket}/files', [BucketStorageController::class, 'uploadFile'])->name('files.upload');
Route::put('/files/{file}', [BucketStorageController::class, 'updateFile'])->name('files.update');
Route::delete('/files/{file}', [BucketStorageController::class, 'destroyFile'])->name('files.destroy');
<?php

use App\Http\Controllers\ClosedRoomController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::calendar')->name('dashboard');

    Route::prefix('admin/rooms')->name('admin.rooms.')->group(function () {
        Route::get('closed', [ClosedRoomController::class, 'index'])->name('closed');
        Route::post('close', [ClosedRoomController::class, 'store'])->name('close');
        Route::delete('{room}', [ClosedRoomController::class, 'destroy'])->name('reopen');
    });
});

require __DIR__.'/settings.php';

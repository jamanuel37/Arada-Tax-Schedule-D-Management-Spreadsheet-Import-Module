<?php

use App\Http\Controllers\ScheduleDController;
use App\Http\Middleware\EnsureScheduleDAccount;
use App\Http\Middleware\NoStoreScheduleD;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureScheduleDAccount::class, 'can:schedule-d.view', NoStoreScheduleD::class])->group(function () {
    // Register the literal paths before the resource parameter.
    Route::get('schedule-d/template', [ScheduleDController::class, 'template'])->name('schedule-d.template');
    Route::post('schedule-d/import', [ScheduleDController::class, 'importScheduleD'])
        ->middleware(['can:schedule-d.import', 'throttle:5,1'])->name('schedule-d.import');
    Route::resource('schedule-d', ScheduleDController::class)->parameters(['schedule-d' => 'scheduleD']);
    // Compatibility with the original sidebar.
    Route::get('scheduleD', fn () => redirect()->route('schedule-d.index'))->name('scheduleD.index');
});

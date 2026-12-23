<?php

use App\Http\Controllers\CalendarController;
use Illuminate\Support\Facades\Route;

Route::controller(CalendarController::class)->group(function (): void {
    Route::get('/', 'show')->name('calendar.show');
    Route::get('/background', 'background');
    Route::get('/door/{day}', 'door')->whereNumber('day');
    Route::get('/door/{day}/image', 'image')->whereNumber('day');
    Route::get('/door/{day}/audio', 'audio')->whereNumber('day');
});

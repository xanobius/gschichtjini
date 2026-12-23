<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminAudioController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CalendarPreviewController;
use App\Http\Controllers\ChapterAudioController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PlaybackPositionController;
use Illuminate\Support\Facades\Route;

Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/invitation/{token}', [PasswordController::class, 'invitation'])->name('invitation.show');
    Route::post('/invitation', [PasswordController::class, 'accept'])->middleware('throttle:10,1')->name('invitation.accept');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmPasswordController::class, 'store'])->middleware('throttle:6,1,confirm-password');
    Route::get('/account', AccountController::class)->middleware('password.confirm')->name('account');

    Route::get('/', [LibraryController::class, 'index'])->name('library');

    Route::middleware('can:view,audiobook')->group(function (): void {
        Route::get('/books/{audiobook:slug}', [LibraryController::class, 'show'])->name('books.show');
        Route::get('/books/{audiobook:slug}/cover', [LibraryController::class, 'cover'])->name('books.cover');
        Route::get('/books/{audiobook:slug}/position', [PlaybackPositionController::class, 'show'])->name('books.position');
        Route::post('/books/{audiobook:slug}/position', [PlaybackPositionController::class, 'store']);
    });

    Route::get('/chapters/{chapter}/audio', ChapterAudioController::class)->name('chapters.audio');

    Route::middleware('admin')->group(function (): void {
        Route::post('/admin-audio/chunks', [AdminAudioController::class, 'store'])->name('admin.audio.chunks');
        Route::get('/admin-audio', [AdminAudioController::class, 'show'])->name('admin.audio.show');

        Route::controller(CalendarPreviewController::class)->prefix('/preview/{calendar}')->group(function (): void {
            Route::get('/', 'show')->name('calendar.preview');
            Route::get('/background', 'background');
            Route::get('/door/{day}', 'door')->whereNumber('day');
            Route::get('/door/{day}/image', 'image')->whereNumber('day');
            Route::get('/door/{day}/audio', 'audio')->whereNumber('day');
        });
    });
});

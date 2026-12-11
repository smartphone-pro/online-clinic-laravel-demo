<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Doctor\ReservationController as DoctorReservationController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SlotController;
use Illuminate\Support\Facades\Route;

// トップは役割ごとの画面へ（未ログインならログイン画面へ）
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // 患者向け
    Route::middleware('role:patient')->group(function () {
        Route::get('slots', [SlotController::class, 'index'])->name('slots.index');
        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::patch('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])
            ->can('cancel', 'reservation')
            ->name('reservations.cancel');
        Route::get('reservations/{reservation}/questionnaire', [QuestionnaireController::class, 'edit'])
            ->can('updateQuestionnaire', 'reservation')
            ->name('reservations.questionnaire.edit');
        Route::put('reservations/{reservation}/questionnaire', [QuestionnaireController::class, 'update'])
            ->can('updateQuestionnaire', 'reservation')
            ->name('reservations.questionnaire.update');
    });

    // 医師向け
    Route::middleware('role:doctor')->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('reservations', [DoctorReservationController::class, 'index'])->name('reservations.index');
        Route::get('reservations/{reservation}', [DoctorReservationController::class, 'show'])
            ->can('viewAsDoctor', 'reservation')
            ->name('reservations.show');
        Route::patch('reservations/{reservation}/complete', [DoctorReservationController::class, 'complete'])
            ->can('complete', 'reservation')
            ->name('reservations.complete');
    });
});

require __DIR__.'/settings.php';

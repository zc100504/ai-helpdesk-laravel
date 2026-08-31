<?php

use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyReportsController;
use App\Http\Controllers\Pic\PicTicketController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// Homepage
Route::get('/', [HomeController::class, 'index'])->name('home');

// Chatbot — accessible without login; login is only needed to track tickets.
Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');
Route::get('/chat/reset', [ChatController::class, 'reset'])->name('chat.reset');

Route::get('/ticket/create', [TicketController::class, 'create'])->name('ticket.create');
Route::post('/ticket/store', [TicketController::class, 'store'])->name('ticket.store');

// Villager auth (public)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware(['auth', 'role:admin'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/approve', [AdminTicketController::class, 'approve'])->name('tickets.approve');
        Route::post('/tickets/{ticket}/override', [AdminTicketController::class, 'override'])->name('tickets.override');

        Route::post('/sync-drive', [AdminTicketController::class, 'syncDrive'])->name('sync.drive');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
    });
});

Route::middleware(['auth', 'role:pic,kepala_desa'])
    ->prefix('pic')
    ->name('pic.')
    ->group(function () {
        Route::get('/tickets', [PicTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [PicTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/resolve', [PicTicketController::class, 'resolve'])->name('tickets.resolve');
        Route::post('/tickets/{ticket}/status', [PicTicketController::class, 'updateStatus'])->name('tickets.status');
    });

Route::middleware(['auth', 'role:villager'])
    ->group(function () {
        Route::get('/my-reports', [MyReportsController::class, 'index'])->name('my.reports');
        Route::get('/my-reports/{ticket}', [MyReportsController::class, 'show'])->name('my.reports.show');
    });

<?php

use App\Http\Controllers\Admin\AdminCreateTicketController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMlController;
use App\Http\Controllers\Admin\AdminTicketController;
use App\Http\Controllers\Admin\TicketAccountController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MyReportsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pic\PicTicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// Homepage
Route::get('/', [HomeController::class, 'index'])->name('home');
// Public privacy policy — also the URL on Google's OAuth consent screen (DO12)
Route::view('/privasi', 'privacy')->name('privacy');

// UI language (EN/ID) — stored in session, applied by SetLocale middleware
Route::post('/language/{lang}', [LanguageController::class, 'switch'])
    ->where('lang', 'en|id')
    ->name('language.switch')
    ->middleware('throttle:30,1');

// Chatbot — accessible without login (guest chats are session-only and move
// to the account on sign-in). Sending a report needs a villager account:
// guests are sent to /login and come back to the form (redirect()->intended).
Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send')->middleware('throttle:30,1');
Route::get('/chat/reset', [ChatController::class, 'reset'])->name('chat.reset');
Route::get('/chat/c/{conversation}', [ChatController::class, 'open'])->name('chat.open');

Route::middleware(['auth', 'role:villager'])->group(function () {
    Route::get('/ticket/create', [TicketController::class, 'create'])->name('ticket.create');
    Route::post('/ticket/store', [TicketController::class, 'store'])->name('ticket.store')->middleware('throttle:10,1');
    Route::get('/ticket/{ticket}/sent', [TicketController::class, 'sent'])->name('ticket.sent');
});

// Villager auth (public)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    // Same limit as /login (O6, 2026-11-11 — register had none)
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

// Forgot password (phone OR email) — no login required
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])
        ->name('password.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetToken'])
        ->name('password.forgot.send')
        ->middleware('throttle:5,1');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset.form');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->name('password.reset.submit')
        ->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// In-system notifications — every logged-in role (admin, pic, kepala_desa, villager)
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/unread-count', [NotificationController::class, 'getUnreadCount'])
        ->name('notifications.count')
        ->middleware('throttle:60,1');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.attempt')->middleware('throttle:5,1');
    });

    // Staff portal logout — admin, PIC and Kepala Desa all return to /admin/login
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout')->middleware('auth');

    Route::middleware(['auth', 'role:admin'])->group(function () {

        Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        // Walk-in tickets — must stay above /tickets/{ticket} or "create-walkin" is taken as a ticket id
        Route::get('/tickets/create-walkin', [AdminCreateTicketController::class, 'create'])->name('tickets.create-walkin');
        Route::post('/tickets/create-walkin', [AdminCreateTicketController::class, 'store'])->name('tickets.store-walkin')->middleware('throttle:10,1');
        Route::get('/villagers/lookup', [AdminCreateTicketController::class, 'lookupVillager'])->name('villagers.lookup')->middleware('throttle:60,1');
        // CSV export of the filtered dashboard — also above /tickets/{ticket}
        Route::get('/tickets/export', [AdminTicketController::class, 'export'])->name('tickets.export')->middleware('throttle:10,1');
        Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/approve', [AdminTicketController::class, 'approve'])->name('tickets.approve');
        Route::post('/tickets/{ticket}/override', [AdminTicketController::class, 'override'])->name('tickets.override');
        Route::put('/tickets/{ticket}/sla', [AdminTicketController::class, 'updateSla'])->name('tickets.update-sla')->middleware('throttle:10,1');
        // Villager account that owns the ticket (tickets.user_id)
        Route::post('/tickets/{ticket}/account', [TicketAccountController::class, 'link'])->name('tickets.account.link')->middleware('throttle:10,1');
        Route::delete('/tickets/{ticket}/account', [TicketAccountController::class, 'unlink'])->name('tickets.account.unlink')->middleware('throttle:10,1');

        Route::post('/sync-drive', [AdminTicketController::class, 'syncDrive'])->name('sync.drive')->middleware('throttle:3,60');
        // Polled by Laporan Masuk after the button: the sync's result (UAT G09)
        Route::get('/sync-drive/status', [AdminTicketController::class, 'syncDriveStatus'])->name('sync.drive.status')->middleware('throttle:60,1');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        // No hard delete — accounts are deactivated (users.deactivated_at)
        Route::post('/staff/{user}/deactivate', [StaffController::class, 'deactivate'])->name('staff.deactivate');
        Route::post('/staff/{user}/reactivate', [StaffController::class, 'reactivate'])->name('staff.reactivate');
        Route::get('/staff/{user}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{user}/reset-password', [StaffController::class, 'resetPassword'])->name('staff.reset-password');

        // All accounts (villager, pic, kepala_desa, admin) — roles not editable here
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{user}/reactivate', [AdminUserController::class, 'reactivate'])->name('users.reactivate');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

        Route::get('/ml-settings', [AdminMlController::class, 'index'])->name('ml.index');
        Route::post('/ml-settings/retrain', [AdminMlController::class, 'retrain'])->name('ml.retrain')->middleware('throttle:3,60');
        Route::get('/ml-settings/status', [AdminMlController::class, 'status'])->name('ml.status');
    });
});

Route::middleware(['auth', 'role:pic,kepala_desa'])
    ->prefix('pic')
    ->name('pic.')
    ->group(function () {
        Route::get('/tickets', [PicTicketController::class, 'index'])->name('tickets.index');
        Route::get('/resolved', [PicTicketController::class, 'resolved'])->name('resolved');
        Route::get('/tickets/{ticket}', [PicTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/resolve', [PicTicketController::class, 'resolve'])->name('tickets.resolve');
        Route::post('/tickets/{ticket}/status', [PicTicketController::class, 'updateStatus'])->name('tickets.status');
        Route::post('/tickets/{ticket}/ai-reply', [PicTicketController::class, 'generateReply'])
            ->name('tickets.ai-reply')
            ->middleware('throttle:10,1');
    });

Route::middleware(['auth', 'role:villager'])
    ->group(function () {
        Route::get('/my-reports', [MyReportsController::class, 'index'])->name('my.reports');
        Route::get('/my-reports/{ticket}', [MyReportsController::class, 'show'])->name('my.reports.show');
        Route::post('/tickets/{ticket}/rate', [RatingController::class, 'store'])->name('tickets.rate')->middleware('throttle:10,1');

        // Account (chat sidebar → account menu)
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update')->middleware('throttle:10,1');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password')->middleware('throttle:5,1');
    });

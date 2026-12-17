<?php

use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\RetentionSettingController;
use App\Http\Controllers\Admin\StorageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Manage\ActivityLogController;
use App\Http\Controllers\Manage\AnnouncementController;
use App\Http\Controllers\Manage\DashboardController as ManageDashboardController;
use App\Http\Controllers\Manage\MeasurementController;
use App\Http\Controllers\Manage\MemberController;
use App\Http\Controllers\Manage\MemberTrainerController;
use App\Http\Controllers\Manage\PackageController;
use App\Http\Controllers\Manage\ProductController;
use App\Http\Controllers\Manage\PromoController;
use App\Http\Controllers\Manage\PtSessionController as ManagePtSessionController;
use App\Http\Controllers\Manage\ReportController;
use App\Http\Controllers\Manage\TrainerController;
use App\Http\Controllers\Manage\TransactionController as ManageTransactionController;
use App\Http\Controllers\Manage\UserController;
use App\Http\Controllers\Manage\WorkoutProgramController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\Pos\CheckInController;
use App\Http\Controllers\Pos\CheckoutController;
use App\Http\Controllers\Pos\PosController;
use App\Http\Controllers\Pos\ShiftController;
use App\Http\Controllers\Pos\TransactionController as PosTransactionController;
use App\Http\Controllers\Pt\DashboardController as TrainerDashboardController;
use App\Http\Controllers\Pt\MemberController as TrainerMemberController;
use App\Http\Controllers\Pt\SessionController as TrainerSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->middleware('force-password')->name('dashboard');
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordController::class, 'update']);
});

Route::middleware(['auth', 'active', 'force-password'])->group(function () {
    Route::prefix('manage')->name('manage.')->middleware('role:owner,super_admin')->group(function () {
        Route::get('/dashboard', ManageDashboardController::class)->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');

        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/create', [MemberController::class, 'create'])->name('members.create');
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::get('/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{member}/trainers', [MemberTrainerController::class, 'store'])->name('members.trainers.store');
        Route::delete('/members/{member}/trainers/{assignment}', [MemberTrainerController::class, 'end'])->name('members.trainers.end');
        Route::post('/members/{member}/measurements', [MeasurementController::class, 'store'])->name('members.measurements.store');
        Route::post('/members/{member}/programs', [WorkoutProgramController::class, 'store'])->name('programs.store');
        Route::put('/programs/{program}', [WorkoutProgramController::class, 'update'])->name('programs.update');
        Route::delete('/programs/{program}', [WorkoutProgramController::class, 'destroy'])->name('programs.destroy');

        Route::get('/trainers', [TrainerController::class, 'index'])->name('trainers.index');
        Route::get('/trainers/create', [TrainerController::class, 'create'])->name('trainers.create');
        Route::post('/trainers', [TrainerController::class, 'store'])->name('trainers.store');
        Route::get('/trainers/{trainer}/edit', [TrainerController::class, 'edit'])->name('trainers.edit');
        Route::put('/trainers/{trainer}', [TrainerController::class, 'update'])->name('trainers.update');
        Route::delete('/trainers/{trainer}', [TrainerController::class, 'destroy'])->name('trainers.destroy');

        Route::get('/promos', [PromoController::class, 'index'])->name('promos.index');
        Route::get('/promos/create', [PromoController::class, 'create'])->name('promos.create');
        Route::post('/promos', [PromoController::class, 'store'])->name('promos.store');
        Route::get('/promos/{promo}/edit', [PromoController::class, 'edit'])->name('promos.edit');
        Route::put('/promos/{promo}', [PromoController::class, 'update'])->name('promos.update');
        Route::delete('/promos/{promo}', [PromoController::class, 'destroy'])->name('promos.destroy');

        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

        Route::get('/pt-sessions', [ManagePtSessionController::class, 'index'])->name('pt-sessions.index');
        Route::post('/pt-sessions', [ManagePtSessionController::class, 'store'])->name('pt-sessions.store');
        Route::put('/pt-sessions/{ptSession}', [ManagePtSessionController::class, 'update'])->name('pt-sessions.update');
        Route::post('/pt-sessions/{ptSession}/cancel', [ManagePtSessionController::class, 'cancel'])->name('pt-sessions.cancel');
        Route::post('/pt-sessions/{ptSession}/done', [ManagePtSessionController::class, 'done'])->name('pt-sessions.done');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
        Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create');
        Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
        Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/transactions', [ManageTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [ManageTransactionController::class, 'show'])->name('transactions.show');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('/retention-settings', [RetentionSettingController::class, 'index'])->name('retention.index');
        Route::put('/retention-settings/{retentionSetting}', [RetentionSettingController::class, 'update'])->name('retention.update');
        Route::get('/storage', StorageController::class)->name('storage.index');
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups/run', [BackupController::class, 'run'])->name('backups.run');
        Route::get('/backups/{filename}', [BackupController::class, 'download'])->name('backups.download');
        Route::get('/archives/{filename}', [ArchiveController::class, 'download'])->name('archives.download');
    });

    Route::prefix('pos')->name('pos.')->middleware('role:cashier,owner,super_admin')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/members/search', [PosController::class, 'searchMembers'])->name('members.search');
        Route::get('/transactions', [PosTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [PosTransactionController::class, 'show'])->name('transactions.show');

        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');

        Route::middleware('pos.throttle')->group(function () {
            Route::post('/members/{member}/check-in', [CheckInController::class, 'store'])->name('check-in');
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout');
            Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
            Route::post('/shifts/close', [ShiftController::class, 'close'])->name('shifts.close');
            Route::post('/transactions/{transaction}/void', [PosTransactionController::class, 'void'])->name('transactions.void');
            Route::post('/visits/{visit}/convert', [PosController::class, 'convertVisit'])->name('visits.convert');
        });
    });

    Route::prefix('trainer')->name('trainer.')->middleware('role:trainer')->group(function () {
        Route::get('/dashboard', TrainerDashboardController::class)->name('dashboard');
        Route::get('/members/{member}', [TrainerMemberController::class, 'show'])->name('members.show');
        Route::get('/sessions', [TrainerSessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions', [TrainerSessionController::class, 'store'])->name('sessions.store');
        Route::put('/sessions/{ptSession}', [TrainerSessionController::class, 'update'])->name('sessions.update');
        Route::post('/sessions/{ptSession}/cancel', [TrainerSessionController::class, 'cancel'])->name('sessions.cancel');
        Route::post('/sessions/{ptSession}/done', [TrainerSessionController::class, 'done'])->name('sessions.done');
        Route::post('/members/{member}/programs', [TrainerMemberController::class, 'storeProgram'])->name('programs.store');
        Route::put('/programs/{program}', [TrainerMemberController::class, 'updateProgram'])->name('programs.update');
        Route::delete('/programs/{program}', [TrainerMemberController::class, 'destroyProgram'])->name('programs.destroy');
        Route::post('/members/{member}/measurements', [TrainerMemberController::class, 'storeMeasurement'])->name('measurements.store');
    });

    Route::prefix('member')->name('member.')->middleware('role:member')->group(function () {
        Route::get('/dashboard', MemberDashboardController::class)->name('dashboard');
    });
});

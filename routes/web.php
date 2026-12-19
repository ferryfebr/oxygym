<?php

use App\Http\Controllers\Admin\OwnerController as AdminOwnerController;
use App\Http\Controllers\Admin\RetentionSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Manage\AccountController as ManageAccountController;
use App\Http\Controllers\Manage\ActivityLogController;
use App\Http\Controllers\Manage\AnnouncementController;
use App\Http\Controllers\Manage\DashboardController as ManageDashboardController;
use App\Http\Controllers\Manage\MemberController;
use App\Http\Controllers\Manage\MemberRegistrationController as ManageMemberRegistrationController;
use App\Http\Controllers\Manage\MemberTrainerController;
use App\Http\Controllers\Manage\PackageController;
use App\Http\Controllers\Manage\ProductController;
use App\Http\Controllers\Manage\PromoController;
use App\Http\Controllers\Manage\ReportController;
use App\Http\Controllers\Manage\TrainerController;
use App\Http\Controllers\Manage\TrainerPtPackageController;
use App\Http\Controllers\Manage\TransactionController as ManageTransactionController;
use App\Http\Controllers\Manage\UserController;
use App\Http\Controllers\Member\CheckInController as MemberCheckInController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\MemberRegistrationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\Pos\CheckoutController;
use App\Http\Controllers\Pos\MemberAccountController;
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

$loginPath = trim((string) config('auth.login_path', 'o9x4k7m2v8q1c6f3'), '/');
$loginPath = $loginPath !== '' ? $loginPath : 'o9x4k7m2v8q1c6f3';

Route::middleware('guest')->group(function () use ($loginPath) {
    Route::get($loginPath, [AuthController::class, 'showLogin'])->name('login');
    Route::post($loginPath, [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/daftar', [MemberRegistrationController::class, 'create'])->name('register');
    Route::post('/daftar', [MemberRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
});

$approvalPath = trim((string) config('members.approval_path', 'k7m2x9p4v6n1q8t3'), '/');
$approvalPath = $approvalPath !== '' ? $approvalPath : 'k7m2x9p4v6n1q8t3';

Route::middleware(['auth', 'active', 'force-password', 'role:owner,cashier'])
    ->prefix($approvalPath)
    ->name('member-registrations.')
    ->group(function () {
        Route::get('/', [ManageMemberRegistrationController::class, 'index'])->name('index');
        Route::post('/{registration}/approve', [ManageMemberRegistrationController::class, 'approve'])->name('approve');
        Route::post('/{registration}/reject', [ManageMemberRegistrationController::class, 'reject'])->name('reject');
    });

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->middleware('force-password')->name('dashboard');
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordController::class, 'update'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active', 'force-password'])->group(function () {
    Route::prefix('manage')->name('manage.')->middleware('role:owner,cashier')->group(function () {
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::get('/members/{member}/edit', [MemberController::class, 'edit'])->name('members.edit');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
    });

    Route::prefix('manage')->name('manage.')->middleware('role:owner')->group(function () {
        Route::get('/dashboard', ManageDashboardController::class)->name('dashboard');

        Route::get('/account', [ManageAccountController::class, 'edit'])->name('account.edit');
        Route::put('/account', [ManageAccountController::class, 'update'])->name('account.update')->middleware('throttle:10,1');
        Route::put('/reminder-template', [MemberController::class, 'updateReminderTemplate'])
            ->name('members.reminder-template.update')
            ->middleware('throttle:10,1');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('logs.index');

        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{member}/trainers', [MemberTrainerController::class, 'store'])->name('members.trainers.store');
        Route::delete('/members/{member}/trainers/{assignment}', [MemberTrainerController::class, 'end'])->name('members.trainers.end');

        Route::get('/trainers', [TrainerController::class, 'index'])->name('trainers.index');
        Route::post('/trainers', [TrainerController::class, 'store'])->name('trainers.store');
        Route::put('/trainers/{trainer}', [TrainerController::class, 'update'])->name('trainers.update');
        Route::delete('/trainers/{trainer}', [TrainerController::class, 'destroy'])->name('trainers.destroy');
        Route::post('/trainers/{trainer}/pt-packages', [TrainerPtPackageController::class, 'store'])->name('trainers.pt-packages.store');
        Route::put('/pt-packages/{package}', [TrainerPtPackageController::class, 'update'])->name('pt-packages.update');
        Route::delete('/pt-packages/{package}', [TrainerPtPackageController::class, 'destroy'])->name('pt-packages.destroy');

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
        Route::put('/transactions/{transaction}/date', [ManageTransactionController::class, 'updateDate'])->name('transactions.update-date');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('/owners', [AdminOwnerController::class, 'index'])->name('owners.index');
        Route::get('/owners/create', [AdminOwnerController::class, 'create'])->name('owners.create');
        Route::post('/owners', [AdminOwnerController::class, 'store'])->name('owners.store');
        Route::get('/owners/{user}/edit', [AdminOwnerController::class, 'edit'])->name('owners.edit');
        Route::put('/owners/{user}', [AdminOwnerController::class, 'update'])->name('owners.update');
        Route::post('/owners/{user}/toggle-active', [AdminOwnerController::class, 'toggleActive'])->name('owners.toggle');
        Route::delete('/owners/{user}', [AdminOwnerController::class, 'destroy'])->name('owners.destroy');

        Route::get('/retention-settings', [RetentionSettingController::class, 'index'])->name('retention.index');
        Route::put('/retention-settings/{retentionSetting}', [RetentionSettingController::class, 'update'])->name('retention.update');
    });

    Route::prefix('pos')->name('pos.')->middleware('role:cashier,owner')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/members/search', [PosController::class, 'searchMembers'])->name('members.search');
        Route::get('/transactions', [PosTransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/{transaction}', [PosTransactionController::class, 'show'])->name('transactions.show');

        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');

        Route::middleware('pos.throttle')->group(function () {
            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout');
            Route::post('/transactions/{transaction}/member-account', [MemberAccountController::class, 'store'])->name('transactions.member-account');
            Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
            Route::post('/shifts/close', [ShiftController::class, 'close'])->name('shifts.close');
            Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
            Route::post('/transactions/{transaction}/void', [PosTransactionController::class, 'void'])->name('transactions.void');
        });
    });

    Route::prefix('trainer')->name('trainer.')->middleware('role:trainer')->group(function () {
        Route::get('/dashboard', TrainerDashboardController::class)->name('dashboard');
        Route::get('/members/{member}', [TrainerMemberController::class, 'show'])->name('members.show');
        Route::get('/sessions', [TrainerSessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions', [TrainerSessionController::class, 'store'])->name('sessions.store')->middleware('throttle:30,1');
    });

    Route::prefix('member')->name('member.')->middleware('role:member')->group(function () {
        Route::get('/dashboard', MemberDashboardController::class)->name('dashboard');
        Route::post('/check-in', [MemberCheckInController::class, 'store'])->name('check-in')->middleware('throttle:10,1');
    });
});

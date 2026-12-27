<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// 未ログイン時のみアクセス可能
Route::middleware('guest')->group(function () {
    // 一般ユーザー：会員登録・ログイン
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    // 管理者：ログイン
    Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login', [AdminAuthController::class, 'login']);
});

// ログイン済み（メール認証前でもアクセスが必要）
Route::middleware('auth')->group(function () {
    // 認証案内画面
    Route::get('/email/verify', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('attendance.index');
        }

        return view('auth.verify-email');
    })->name('verification.notice');

    // メール内リンククリック時の検証処理
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('attendance.index');
    })->middleware('signed')->name('verification.verify');

    // 確認メールの再送処理（1分間に6回まで）
    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('attendance.index');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    })->middleware('throttle:6,1')->name('verification.send');

    // ログアウト（共通）
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// 一般ユーザー用（ログイン済み・メール認証済み）
Route::middleware(['auth', 'verified'])
    ->prefix('attendance')
    ->name('attendance.')
    ->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::post('/clock-in', [AttendanceController::class, 'clockIn'])->name('clock_in');
        Route::post('/clock-out', [AttendanceController::class, 'clockOut'])->name('clock_out');
        Route::post('/break-start', [AttendanceController::class, 'breakStart'])->name('break_start');
        Route::post('/break-end', [AttendanceController::class, 'breakEnd'])->name('break_end');
    });
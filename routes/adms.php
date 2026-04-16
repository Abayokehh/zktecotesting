<?php

use App\Http\Controllers\Adms\CdataController;
use App\Http\Controllers\Adms\DashboardController;
use App\Http\Controllers\Adms\DeviceCmdController;
use App\Http\Controllers\Adms\GetRequestController;
use App\Http\Controllers\Adms\PingController;
use App\Http\Controllers\Adms\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['adms.device', 'adms.rawlog'])->prefix('iclock')->group(function (): void {
    Route::get('cdata', [CdataController::class, 'index']);
    Route::post('cdata', [CdataController::class, 'store']);
    Route::get('getrequest', GetRequestController::class);
    Route::post('devicecmd', DeviceCmdController::class);
    Route::get('ping', PingController::class);
});

Route::prefix('adms')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('adms.dashboard');
    Route::get('/users', [UserManagementController::class, 'index'])->name('adms.users.index');
    Route::get('/users/list', [UserManagementController::class, 'userList'])->name('adms.users.list');
    Route::get('/attendance/list', [UserManagementController::class, 'attendanceList'])->name('adms.attendance.list');
    Route::get('/commands/list', [UserManagementController::class, 'commandList'])->name('adms.commands.list');
    Route::post('/devices', [UserManagementController::class, 'storeDevice'])->name('adms.devices.store');
    Route::put('/devices/{device}', [UserManagementController::class, 'updateDevice'])->name('adms.devices.update');
    Route::post('/users', [UserManagementController::class, 'storeUser'])->name('adms.users.store');
    Route::put('/users', [UserManagementController::class, 'updateUser'])->name('adms.users.update');
    Route::delete('/users', [UserManagementController::class, 'deleteUser'])->name('adms.users.delete');
    Route::post('/users/upload-biometric-photo', [UserManagementController::class, 'uploadBiometricPhoto'])
        ->name('adms.users.upload-biometric-photo');
    Route::post('/users/upload-profile-photo', [UserManagementController::class, 'uploadProfilePhoto'])
        ->name('adms.users.upload-profile-photo');
    Route::post('/users/reactivate', [UserManagementController::class, 'reactivateUser'])->name('adms.users.reactivate');
    Route::post('/users/pull-users', [UserManagementController::class, 'pullUsers'])->name('adms.users.pull-users');
    Route::post('/users/pull-attendance', [UserManagementController::class, 'pullAttendanceLogs'])
        ->name('adms.users.pull-attendance');
    Route::post('/users/clear-attendance', [UserManagementController::class, 'clearAttendanceLogs'])
        ->name('adms.users.clear-attendance');
    Route::post('/users/enroll-fingerprint', [UserManagementController::class, 'enrollFingerprint'])
        ->name('adms.users.enroll-fingerprint');
    Route::post('/users/enroll-face', [UserManagementController::class, 'enrollFace'])
        ->name('adms.users.enroll-face');
    Route::post('/users/sync-user', [UserManagementController::class, 'syncUser'])
        ->name('adms.users.sync-user');
    Route::post('/users/resend-biometric-photo', [UserManagementController::class, 'resendBiometricPhoto'])
        ->name('adms.users.resend-biometric-photo');
    Route::post('/users/resend-profile-photo', [UserManagementController::class, 'resendProfilePhoto'])
        ->name('adms.users.resend-profile-photo');
    Route::post('/users/sync-time', [UserManagementController::class, 'syncTime'])
        ->name('adms.users.sync-time');
    Route::get('/raw-logs', [DashboardController::class, 'rawLogs'])->name('adms.raw-logs');
    Route::delete('/raw-logs', [DashboardController::class, 'clearRawLogs'])->name('adms.raw-logs.clear');
});

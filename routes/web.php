<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashbored\DashboradController;
use App\Http\Controllers\Dashbored\UserController;
use App\Http\Controllers\Dashbored\RoleController;

Auth::routes();

// Login + Captcha
Route::get('/', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/refreshcaptcha', [LoginController::class, 'refreshcaptcha'])->name('captcha.refresh');

Route::middleware('auth')->group(function () {
    Route::get('/home', [DashboradController::class, 'index'])->name('home');

    // Users
    Route::get('/users',                 [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create',          [UserController::class, 'create'])->name('users.create');
    Route::post('/users',                [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}',            [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{id}/edit',       [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}',            [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}',         [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/users/{id}/profile',    [UserController::class, 'profile'])->name('users.profile');
    Route::post('/users/upload-person-image', [UserController::class, 'ImageUploadStore'])->name('users.uploadPersonImage');

    Route::get('/change-password',       [UserController::class, 'changePassword'])->name('password.change');
    Route::post('/change-password',      [UserController::class, 'updatePassword'])->name('password.update');

    // Toggle User Active (POST for safety)
    Route::post('/users/{id}/toggle-status', [UserController::class, 'changeStatus'])->name('users.toggleStatus');

    // Roles
    Route::get('/roles',                 [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create',          [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles',                [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{id}',            [RoleController::class, 'show'])->name('roles.show');
    Route::get('/roles/{id}/edit',       [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{id}',            [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{id}',         [RoleController::class, 'destroy'])->name('roles.destroy');
});

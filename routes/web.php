<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GraduateController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/anggota/{nickname}', [HomeController::class, 'profile'])->name('profile');
Route::get('/posts/{post}', [HomeController::class, 'post'])->name('post.show');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
    ->middleware('auth')
    ->name('comments.store');
Route::middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/comments/{comment}/restore', [CommentController::class, 'restore'])->name('comments.restore');
});
Route::middleware('auth')->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/photo', [DashboardController::class, 'photo'])->name('dashboard.photo');
    Route::delete('/photo', [DashboardController::class, 'deletePhoto'])->name('dashboard.photo.delete');
    Route::post('/facts', [DashboardController::class, 'fact'])->name('dashboard.fact');
    Route::put('/facts/{fact}', [DashboardController::class, 'updateFact'])->name('dashboard.fact.update');
    Route::delete('/facts/{fact}', [DashboardController::class, 'deleteFact'])->name('dashboard.fact.delete');
    Route::get('/posts', [DashboardController::class, 'posts'])->name('dashboard.posts');
    Route::post('/posts', [DashboardController::class, 'post'])->name('dashboard.post');
    Route::put('/posts/{post}', [DashboardController::class, 'updatePost'])->name('dashboard.post.update');
    Route::delete('/posts/{post}', [DashboardController::class, 'deletePost'])->name('dashboard.post.delete');
    Route::put('/password', [DashboardController::class, 'password'])->name('dashboard.password');
});
Route::get('/skomuo-{slug}', [GraduateController::class, 'show'])->name('graduate.show');
Route::post('/skomuo-{slug}', [GraduateController::class, 'unlock'])->name('graduate.unlock');

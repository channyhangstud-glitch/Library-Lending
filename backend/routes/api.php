<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\AuthorController;
use App\Http\Controllers\API\BookController;
use App\Http\Controllers\API\BookCopyController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\LoanController;
use App\Http\Controllers\API\MemberController;
use App\Http\Controllers\API\PermissionController;
use App\Http\Controllers\API\PublisherController;
use App\Http\Controllers\API\RoleController;
use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login')->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

    Route::middleware('api.token')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::apiResource('books', BookController::class);
        Route::apiResource('authors', AuthorController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('publishers', PublisherController::class);
        Route::apiResource('book-copies', BookCopyController::class);
        Route::apiResource('members', MemberController::class);
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::apiResource('permissions', PermissionController::class)->only(['index', 'show']);

        Route::apiResource('loans', LoanController::class);
        Route::post('/loans/{loan}/return', [LoanController::class, 'returnLoan'])->name('loans.return');
        Route::post('/loans/{loan}/renew', [LoanController::class, 'renew'])->name('loans.renew');

        Route::post('/roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');
    });
});

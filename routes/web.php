<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CompleteProfileController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Citizen;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

// ---------------- Continue with Google (citizens) ----------------
Route::middleware('guest')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])
        ->middleware('throttle:10,1')->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::view('/profile', 'profile.edit')->name('profile.edit');
    Route::get('/profile/complete', [CompleteProfileController::class, 'show'])->name('profile.complete');
    Route::post('/profile/complete', [CompleteProfileController::class, 'store'])->name('profile.complete.store');

    Route::middleware(['verified', 'profile.complete'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        // ---------------- Citizen area ----------------
        Route::middleware('role:citizen')->prefix('complaints')->name('citizen.complaints.')->group(function () {
            Route::get('/', [Citizen\ComplaintController::class, 'index'])->name('index');
            Route::get('/create', [Citizen\ComplaintController::class, 'create'])->name('create');
            Route::post('/', [Citizen\ComplaintController::class, 'store'])
                ->middleware('throttle:complaints')->name('store');
            Route::post('/uploads', [Citizen\ComplaintUploadController::class, 'store'])
                ->middleware('throttle:complaint-uploads')->name('uploads.store');
            Route::post('/duplicates/check', Citizen\DuplicateCheckController::class)
                ->middleware('throttle:complaint-checks')->name('duplicates.check');
            Route::get('/{complaint}', [Citizen\ComplaintController::class, 'show'])
                ->whereNumber('complaint')->name('show');
            Route::post('/{complaint}/support', [Citizen\ComplaintSupportController::class, 'store'])
                ->whereNumber('complaint')->middleware('throttle:complaint-checks')->name('support');
        });

        // ---------------- Municipal area (staff + admin) ----------------
        Route::middleware('role:staff,admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/', Admin\DashboardController::class)->name('dashboard');
            Route::get('/complaints', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
            Route::get('/complaints/{complaint}', [Admin\ComplaintController::class, 'show'])
                ->whereNumber('complaint')->name('complaints.show');
            Route::patch('/complaints/{complaint}/status', [Admin\ComplaintStatusController::class, 'update'])
                ->whereNumber('complaint')->name('complaints.status');
            Route::patch('/complaints/{complaint}/assign', [Admin\ComplaintAssignmentController::class, 'update'])
                ->whereNumber('complaint')->name('complaints.assign');
            Route::get('/map', [Admin\MapController::class, 'index'])->name('map');
            Route::get('/map/data', [Admin\MapController::class, 'data'])->name('map.data');

            // Admin only
            Route::middleware('role:admin')->group(function () {
                Route::get('/duplicates', [Admin\DuplicateReviewController::class, 'index'])->name('duplicates.index');
                Route::post('/duplicates/{complaint}/merge', [Admin\DuplicateReviewController::class, 'merge'])
                    ->whereNumber('complaint')->name('duplicates.merge');
                Route::post('/duplicates/{complaint}/dismiss', [Admin\DuplicateReviewController::class, 'dismiss'])
                    ->whereNumber('complaint')->name('duplicates.dismiss');

                Route::resource('categories', Admin\CategoryController::class)->except(['show', 'destroy']);

                Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
                Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
                Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
                Route::patch('/users/{user}', [Admin\UserController::class, 'update'])
                    ->whereNumber('user')->name('users.update');
                Route::post('/users/{user}/invite', [Admin\UserController::class, 'invite'])
                    ->whereNumber('user')->name('users.invite');
            });
        });
    });
});

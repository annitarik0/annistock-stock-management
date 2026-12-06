<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\HandleAuthErrors;
use App\Http\Middleware\IsAdmin;
use Illuminate\Support\Facades\Route;

// Guests see the landing page; signed-in users go straight to their dashboard.
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');

require __DIR__.'/auth.php';

Route::middleware(['auth', HandleAuthErrors::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/update-image', [ProfileController::class, 'updateImage'])->name('profile.update-image');

    // Search (signed-in users only)
    Route::get('/search', [SearchController::class, 'search'])->name('search');
    Route::get('/api/search', [SearchController::class, 'apiSearch'])->middleware('throttle:60,1')->name('api.search');

    // Admin only
    Route::middleware(IsAdmin::class)->group(function () {
        // Activity feed (admin events)
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::get('/notifications/count', [NotificationController::class, 'getUnreadCount'])->name('notifications.count');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');

        // Creating, changing and deleting accounts (including admins) needs the
        // admin's password again, at most every AUTH_PASSWORD_TIMEOUT seconds.
        // Registered before users/{user} so that users/create is not read as a user.
        Route::resource('users', UserController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy'])
            ->middleware('password.confirm');
        Route::resource('users', UserController::class)->only(['index', 'show']);
        Route::resource('categories', CategoryController::class);

        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock.index');
        Route::get('/products/{product}/stock', [StockMovementController::class, 'create'])->name('stock.create');
        Route::post('/products/{product}/stock', [StockMovementController::class, 'store'])->name('stock.store');

        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    });

    // Products: everyone can browse
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/filter/{status}', [ProductController::class, 'filterByStock'])->name('products.filter');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

    // Orders: everyone can place orders and see their own; status rules live in the controller
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/my-orders', [OrderController::class, 'myOrders'])->name('orders.my');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::match(['put', 'patch'], '/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::get('/orders/{order}/purchase-order', [OrderController::class, 'generatePurchaseOrder'])->name('orders.purchase-order');
});

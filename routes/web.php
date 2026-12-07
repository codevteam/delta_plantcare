<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AppPageController;
use App\Http\Controllers\CareRuleController;
use App\Http\Controllers\CareTaskController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FertilizerController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TaskCsvController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::get('/', function (Request $request) {
    return redirect()->route('dashboard');
})->name('home');

Route::get('/dashboard', [AppPageController::class, 'dashboard'])->name('dashboard');
Route::get('/calendar/events', [CareTaskController::class, 'events'])->middleware('auth')->name('calendar.events');
Route::get('/calendar', [AppPageController::class, 'calendar'])->name('calendar.index');
Route::get('/plants', [AppPageController::class, 'plants'])->name('plants.index');
Route::get('/plants/local/{clientUuid}', [AppPageController::class, 'localPlant'])->name('plants.local.edit');
Route::get('/plants/local/{clientUuid}/care', [AppPageController::class, 'localPlantCare'])->name('plants.local.care');
Route::get('/inventory', [AppPageController::class, 'inventory'])->name('inventory.index');
Route::get('/inventory/create', [AppPageController::class, 'inventoryCreate'])->name('inventory.create');
Route::get('/fertilizers', fn () => redirect()->route('inventory.index', ['category' => 'fertilizer']))->name('fertilizers.index');
Route::get('/fertilizers/local/{clientUuid}', [AppPageController::class, 'localFertilizer'])->name('fertilizers.local.edit');
Route::get('/settings', [AppPageController::class, 'settings'])->name('settings.edit');
Route::get('/library', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/library/plants', [CatalogController::class, 'plants'])->name('catalog.plants');
Route::get('/library/plants/page', [CatalogController::class, 'plantsPage'])->name('catalog.plants.page');
Route::get('/api/v1/catalog/plants', [CatalogController::class, 'plantOptions'])->name('api.v1.catalog.plants');
Route::get('/library/plants/{catalogPlant}', [CatalogController::class, 'plant'])->name('catalog.plants.show');
Route::get('/library/fertilizers', [CatalogController::class, 'fertilizers'])->name('catalog.fertilizers');
Route::get('/library/fertilizers/page', [CatalogController::class, 'fertilizersPage'])->name('catalog.fertilizers.page');
Route::get('/library/fertilizers/{catalogFertilizer}', [CatalogController::class, 'fertilizer'])->name('catalog.fertilizers.show');
Route::get('/library/soils', [CatalogController::class, 'soils'])->name('catalog.soils');
Route::get('/library/soils/{catalogSoil}', [CatalogController::class, 'soil'])->name('catalog.soils.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/library/plants/{catalogPlant}', [CatalogController::class, 'addPlant'])->name('catalog.plants.add');
    Route::post('/library/fertilizers/{catalogFertilizer}', [CatalogController::class, 'addFertilizer'])->name('catalog.fertilizers.add');
    Route::post('/library/soils/{catalogSoil}', [CatalogController::class, 'addSoil'])->name('catalog.soils.add');
    Route::post('/tasks/{task}/complete', [CareTaskController::class, 'complete'])->name('tasks.complete');
    Route::post('/tasks/{task}/postpone', [CareTaskController::class, 'postpone'])->name('tasks.postpone');
    Route::post('/tasks/{task}/reject', [CareTaskController::class, 'reject'])->name('tasks.reject');
    Route::post('/tasks/{task}/restore', [CareTaskController::class, 'restore'])->name('tasks.restore');
    Route::get('/tasks/export.csv', [TaskCsvController::class, 'export'])->name('tasks.export');
    Route::post('/tasks/import.csv', [TaskCsvController::class, 'import'])->name('tasks.import');
    Route::get('/sync/tasks', [SyncController::class, 'pull'])->name('sync.tasks.pull');
    Route::post('/sync/tasks', [SyncController::class, 'push'])->name('sync.tasks.push');
    Route::prefix('api/v1')->name('api.v1.')->group(function () {
        Route::get('/calendar/events', [CareTaskController::class, 'events'])->name('calendar.events');
        Route::get('/library/plants/page', [CatalogController::class, 'plantsPage'])->name('catalog.plants.page');
        Route::get('/library/fertilizers/page', [CatalogController::class, 'fertilizersPage'])->name('catalog.fertilizers.page');
        Route::get('/sync/tasks', [SyncController::class, 'pull'])->name('sync.tasks.pull');
        Route::post('/sync/tasks', [SyncController::class, 'push'])->name('sync.tasks.push');
        Route::get('/sync/settings', [SyncController::class, 'pullSettings'])->name('sync.settings.pull');
        Route::post('/sync/settings', [SyncController::class, 'pushSettings'])->name('sync.settings.push');
        Route::get('/sync/plants', [SyncController::class, 'pullPlants'])->name('sync.plants.pull');
        Route::post('/sync/plants', [SyncController::class, 'pushPlants'])->name('sync.plants.push');
        Route::get('/sync/fertilizers', [SyncController::class, 'pullFertilizers'])->name('sync.fertilizers.pull');
        Route::post('/sync/fertilizers', [SyncController::class, 'pushFertilizers'])->name('sync.fertilizers.push');
        Route::post('/sync/plant-fertilizers', [SyncController::class, 'pushPlantFertilizers'])->name('sync.plant-fertilizers.push');
        Route::post('/sync/care-rules', [SyncController::class, 'pushCareRules'])->name('sync.care-rules.push');
        Route::get('/sync/bootstrap', [SyncController::class, 'bootstrap'])->name('sync.bootstrap');
        Route::get('/sync/pull', [SyncController::class, 'pullAll'])->name('sync.pull');
    });
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::resource('plants', PlantController::class)->except(['index']);
    Route::get('/plants/{plant}/care', [CareRuleController::class, 'index'])->name('plants.care');
    Route::post('/plants/{plant}/care-rules', [CareRuleController::class, 'store'])->name('plants.care-rules.store');
    Route::get('/plants/{plant}/care-rules/{careRule}/edit', [CareRuleController::class, 'edit'])->name('plants.care-rules.edit');
    Route::put('/plants/{plant}/care-rules/{careRule}', [CareRuleController::class, 'update'])->name('plants.care-rules.update');
    Route::delete('/plants/{plant}/care-rules/{careRule}', [CareRuleController::class, 'destroy'])->name('plants.care-rules.destroy');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{fertilizer}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
    Route::put('/inventory/{fertilizer}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{fertilizer}/stock-status', [InventoryController::class, 'updateStockStatus'])->name('inventory.stock-status');
    Route::delete('/inventory/{fertilizer}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::get('/fertilizers/create', fn () => redirect()->route('inventory.create', ['category' => 'fertilizer']))->name('fertilizers.create');
    Route::get('/fertilizers/{fertilizer}/edit', fn (int $fertilizer) => redirect()->route('inventory.edit', $fertilizer))->name('fertilizers.edit');
});

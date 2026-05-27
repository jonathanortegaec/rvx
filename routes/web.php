<?php

use App\Http\Controllers\ExcelImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Dashboard stats for AJAX refresh
    Route::get('/dashboard/stats', [\App\Http\Controllers\DashboardController::class, 'stats'])->name('dashboard.stats');

    // Excel Import Routes
    Route::post('/excel/upload-csv', [ExcelImportController::class, 'uploadCsv']);
    Route::post('/excel/columns', [ExcelImportController::class, 'getColumns']);
    Route::post('/excel/import', [ExcelImportController::class, 'import']);
    Route::get('/excel/import/{importId}/status',  [ExcelImportController::class, 'importStatus']);

    // Assigns CRUD
    Route::resource('assigns', \App\Http\Controllers\AssignController::class);
    Route::patch('/api/assigns/{assign}', [\App\Http\Controllers\AssignController::class, 'apiUpdate'])->name('assigns.api-update');
    Route::put('/api/assigns/{assign}', [\App\Http\Controllers\AssignController::class, 'apiUpdate'])->name('assigns.api-update-put');

    // Internal Assigns CRUD
    Route::get('/internal-assigns/check-duplicates', [\App\Http\Controllers\InternalAssignController::class, 'checkDuplicateSequences'])->name('internal-assigns.check-duplicates');
    Route::resource('internal-assigns', \App\Http\Controllers\InternalAssignController::class);

    // Reports
    Route::get('/reports/payments', [ReportController::class, 'payments'])->name('reports.payments');
    Route::get('/reports/payments/export', [ReportController::class, 'exportPayments'])->name('reports.payments.export');

    // Users management
    Route::resource('users', \App\Http\Controllers\UserController::class)->only(['index','create','store','edit','update','destroy']);
    Route::get('/excel-import', function () {
        return Inertia::render('ExcelImport');
    })->name('excel.import');
    // Admin routes
    Route::prefix('admin')->name('admin.')->group(function () {
        // Catalogs management
        Route::resource('catalogs', \App\Http\Controllers\CatalogController::class);
        Route::get('/catalogs/group/{group}', [\App\Http\Controllers\CatalogController::class, 'getByGroup'])->name('catalogs.by-group');
    });
});
Route::get('/phpinfo', function () {
    phpinfo();
});
require __DIR__.'/auth.php';

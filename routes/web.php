<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PublicProcurementController;
use App\Http\Controllers\AdminProcurementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;

/*
|==========================================================================
| PUBLIC ROUTES (Guest — No Authentication)
|==========================================================================
|
| Landing page, form submission, and tracking.
| Accessible by anyone (Karyawan Publik / Role 1).
|
*/

Route::controller(PublicProcurementController::class)->group(function () {

    Route::get('/', 'index')
        ->name('home');

    Route::post('/request', 'store')
        ->name('public.store');

    Route::get('/track', 'track')
        ->name('public.track');

});

/*
|==========================================================================
| AUTHENTICATED ROUTES (Admin + Verifier)
|==========================================================================
|
| All routes below require a logged-in user.
| HandleInertiaRequests is registered globally in bootstrap/app.php,
| so it does NOT need to be repeated here.
|
*/

Route::middleware('auth')->group(function () {

    /*
    |----------------------------------------------------------------------
    | DASHBOARD — both Admin and Verifier can access
    |----------------------------------------------------------------------
    |
    | The controller internally checks the user's role and returns
    | different data sets (Verifier = only Pending, Admin = everything).
    |
    */

    Route::get('/dashboard', [AdminProcurementController::class, 'index'])
        ->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | STATUS ACTIONS — both Admin and Verifier
    |----------------------------------------------------------------------
    |
    | Approve / Reject the status of a Pending procurement item.
    | The controller scopes to STATUS_PENDING so only valid items
    | can be acted upon.
    |
    */

    Route::post('/procurement/approve-status/{id}', [AdminProcurementController::class, 'approveStatus'])
        ->name('procurement.approve_status');

    Route::post('/procurement/reject-status/{id}', [AdminProcurementController::class, 'rejectStatus'])
        ->name('procurement.reject_status');

    /*
    |----------------------------------------------------------------------
    | ADMIN-ONLY ROUTES (role:admin)
    |----------------------------------------------------------------------
    |
    | Phase pages, CRUD, phase transitions — full Buyer access.
    |
    */

    Route::middleware('role:admin')->group(function () {

        // Phase pages
        Route::get('/request-purchasing', [AdminProcurementController::class, 'requestPurchasing'])
            ->name('request-purchasing');

        Route::get('/technical-evaluation', [AdminProcurementController::class, 'technicalEvaluation'])
            ->name('technical-evaluation');

        Route::get('/re-technical-evaluation', [AdminProcurementController::class, 'reTechnicalEvaluation'])
            ->name('re-technical-evaluation');

        Route::get('/purchase-order', [AdminProcurementController::class, 'purchaseOrder'])
            ->name('purchase-order');

        // CRUD
        Route::get('/procurement/create', [AdminProcurementController::class, 'create'])
            ->name('procurement.create');

        Route::post('/procurement/store', [AdminProcurementController::class, 'store'])
            ->name('procurement.store');

        Route::put('/procurement/update/{id}', [AdminProcurementController::class, 'update'])
            ->name('procurement.update');

        Route::post('/procurement/delete/{id}', [AdminProcurementController::class, 'destroy'])
            ->name('procurement.delete');

        // Phase transitions
        Route::post('/procurement/approve-phase/{id}', [AdminProcurementController::class, 'approvePhase'])
            ->name('procurement.approve_phase');

        Route::post('/procurement/reject-phase/{id}', [AdminProcurementController::class, 'rejectPhase'])
            ->name('procurement.reject_phase');

    });

    /*
    |----------------------------------------------------------------------
    | PROFILE — all authenticated users
    |----------------------------------------------------------------------
    */

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    /*
    |----------------------------------------------------------------------
    | REPORTS — Admin only
    |----------------------------------------------------------------------
    */

    Route::middleware('role:admin')->group(function () {

        Route::get('/laporan', [ReportController::class, 'index'])
            ->name('laporan.index');

        Route::prefix('report')->group(function () {

            Route::get('/', [ReportController::class, 'index'])
                ->name('report.index');

            Route::post('/import', [ReportController::class, 'import'])
                ->name('report.import');

            Route::get('/template', [ReportController::class, 'downloadTemplate'])
                ->name('report.template');

            Route::get('/export/excel', [ReportController::class, 'exportExcel'])
                ->name('report.export.excel');

            Route::get('/export/pdf', [ReportController::class, 'exportPdf'])
                ->name('report.export.pdf');

            Route::get('/error-log/{importLog}', [ReportController::class, 'downloadErrorLog'])
                ->name('report.errorlog');

        });

    });

});

/*
|==========================================================================
| AUTH SCAFFOLDING (Login, Logout, Password Reset, etc.)
|==========================================================================
*/

require __DIR__.'/auth.php';
<?php

use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AutomationRuleController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\ComplianceAlertController;
use App\Http\Controllers\Api\V1\DocumentChecklistController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\EmailDraftController;
use App\Http\Controllers\Api\V1\FilingPipelineController;
use App\Http\Controllers\Api\V1\LeadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /*
    |----------------------------------------------------------------------
    | Public Auth Routes
    |----------------------------------------------------------------------
    */
    Route::prefix('auth')->name('api.v1.auth.')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login',    [AuthController::class, 'login'])->name('login');
    });

    // Convenience aliases (per your spec)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);

    /*
    |----------------------------------------------------------------------
    | Protected Routes (Sanctum)
    |----------------------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout',   [AuthController::class, 'logout'])->name('api.v1.logout');
        Route::get('/profile',   [AuthController::class, 'profile'])->name('api.v1.profile');
        Route::put('/profile',   [AuthController::class, 'updateProfile'])->name('api.v1.profile.update');

        // User management (admin only)
        Route::middleware('role:admin')->group(function () {
            Route::get('/users',        [AuthController::class, 'listUsers'])->name('api.v1.users.index');
            Route::put('/users/{user}', [AuthController::class, 'updateUser'])->name('api.v1.users.update');
        });

        /*
        |------------------------------------------------------------------
        | Activity Log
        |------------------------------------------------------------------
        */
        Route::prefix('activities')->name('api.v1.activities.')->group(function () {
            Route::get('/',  [ActivityController::class, 'index'])->name('index');
            Route::post('/', [ActivityController::class, 'store'])->name('store');
        });

        // Lightweight file-only upload — returns { file_url } with no DB record
        Route::post('upload', [DocumentController::class, 'uploadFileOnly'])->name('api.v1.upload');

        Route::get('leads/{lead}/activities',     [ActivityController::class, 'leadTimeline'])
            ->name('api.v1.leads.activities');
        Route::get('clients/{client}/activities', [ActivityController::class, 'clientTimeline'])
            ->name('api.v1.clients.activities');

        /*
        |------------------------------------------------------------------
        | Leads
        |------------------------------------------------------------------
        */
        Route::prefix('leads')->name('api.v1.leads.')->group(function () {
            Route::get('/',                          [LeadController::class, 'index'])->name('index');
            Route::post('/',                         [LeadController::class, 'store'])->name('store');
            Route::get('/{lead}',                    [LeadController::class, 'show'])->name('show');
            Route::put('/{lead}',                    [LeadController::class, 'update'])->name('update');
            Route::patch('/{lead}/convert',          [LeadController::class, 'convert'])->name('convert');
            Route::post('/{lead}/notes',             [LeadController::class, 'addNote'])->name('notes.store');
            Route::delete('/{lead}',                 [LeadController::class, 'destroy'])->name('destroy');
        });

        /*
        |------------------------------------------------------------------
        | Clients
        |------------------------------------------------------------------
        */
        Route::prefix('clients')->name('api.v1.clients.')->group(function () {
            // Standard CRUD (no encrypted fields exposed)
            Route::get('/',                            [ClientController::class, 'index'])->name('index');
            Route::post('/',                           [ClientController::class, 'store'])->name('store');
            Route::post('/search',                     [ClientController::class, 'search'])->name('search');
            Route::get('/{client}',                    [ClientController::class, 'show'])->name('show');
            Route::put('/{client}',                    [ClientController::class, 'update'])->name('update');
            Route::patch('/{client}/status',           [ClientController::class, 'updateStatus'])->name('status');
            Route::delete('/{client}',                 [ClientController::class, 'destroy'])->name('destroy');

            // Secure endpoints — admin and accounting roles only
            Route::middleware('role:admin,accounting')->group(function () {
                Route::get('/{client}/secure',         [ClientController::class, 'showSecure'])->name('secure.show');
                Route::put('/{client}/secure',         [ClientController::class, 'updateSecure'])->name('secure.update');
            });
        });

        /*
        |------------------------------------------------------------------
        | Appointments
        |------------------------------------------------------------------
        */
        Route::prefix('appointments')->name('api.v1.appointments.')->group(function () {
            // Define non-wildcard routes first to avoid {id} swallowing them
            Route::get('/',                          [AppointmentController::class, 'index'])->name('index');
            Route::post('/',                         [AppointmentController::class, 'store'])->name('store');
            Route::post('/check-availability',       [AppointmentController::class, 'checkAvailability'])->name('check-availability');
            Route::get('/{appointment}',             [AppointmentController::class, 'show'])->name('show');
            Route::put('/{appointment}',             [AppointmentController::class, 'update'])->name('update');
            Route::patch('/{appointment}/status',    [AppointmentController::class, 'updateStatus'])->name('status');
            Route::delete('/{appointment}',          [AppointmentController::class, 'destroy'])->name('destroy');
        });

        /*
        |------------------------------------------------------------------
        | Filing Pipelines
        |------------------------------------------------------------------
        */
        Route::prefix('filing-pipelines')->name('api.v1.filing-pipelines.')->group(function () {
            Route::get('/',                              [FilingPipelineController::class, 'index'])->name('index');
            Route::post('/',                             [FilingPipelineController::class, 'store'])->name('store');
            Route::get('/{filing}',                      [FilingPipelineController::class, 'show'])->name('show');
            Route::patch('/{filing}/stage',              [FilingPipelineController::class, 'moveStage'])->name('stage');
            Route::put('/{filing}/manager-approval',     [FilingPipelineController::class, 'managerApproval'])->name('manager-approval');
            Route::delete('/{filing}',                   [FilingPipelineController::class, 'destroy'])->name('destroy');
        });

        // Nested client filings (defined alongside the client routes)
        Route::get('clients/{client}/filings', [FilingPipelineController::class, 'clientFilings'])
            ->name('api.v1.clients.filings');

        /*
        |------------------------------------------------------------------
        | Compliance Alerts
        |------------------------------------------------------------------
        */
        Route::prefix('compliance-alerts')->name('api.v1.compliance-alerts.')->group(function () {
            Route::get('/',                           [ComplianceAlertController::class, 'index'])->name('index');
            Route::patch('/{alert}/acknowledge',      [ComplianceAlertController::class, 'acknowledge'])->name('acknowledge');
            Route::patch('/{alert}/resolve',          [ComplianceAlertController::class, 'resolve'])->name('resolve');

            // Admin-only actions
            Route::middleware('role:admin')->group(function () {
                Route::post('/',              [ComplianceAlertController::class, 'store'])->name('store');
                Route::delete('/{alert}',     [ComplianceAlertController::class, 'destroy'])->name('destroy');
            });
        });

        // Nested under clients
        Route::get('clients/{client}/compliance-summary', [ComplianceAlertController::class, 'clientSummary'])
            ->name('api.v1.clients.compliance-summary');

        /*
        |------------------------------------------------------------------
        | Documents
        |------------------------------------------------------------------
        */
        Route::prefix('documents')->name('api.v1.documents.')->group(function () {
            Route::get('/',                      [DocumentController::class, 'index'])->name('index');
            Route::post('/',                     [DocumentController::class, 'store'])->name('store');
            Route::post('/upload',               [DocumentController::class, 'upload'])->name('upload');
            Route::get('/{document}',            [DocumentController::class, 'show'])->name('show');
            Route::put('/{document}',            [DocumentController::class, 'update'])->name('update');
            Route::delete('/{document}',         [DocumentController::class, 'destroy'])->name('destroy');
            Route::get('/{document}/signed-url', [DocumentController::class, 'signedUrl'])->name('signed-url');
        });

        /*
        |------------------------------------------------------------------
        | Document Checklists (nested under filing pipelines)
        |------------------------------------------------------------------
        */
        Route::prefix('filing-pipelines/{filing}/checklist')->name('api.v1.checklist.')->group(function () {
            Route::get('/',              [DocumentChecklistController::class, 'index'])->name('index');
            Route::post('/',             [DocumentChecklistController::class, 'store'])->name('store');
            Route::get('/completion',    [DocumentChecklistController::class, 'completion'])->name('completion');
            Route::put('/{item}',        [DocumentChecklistController::class, 'update'])->name('update');
            Route::delete('/{item}',     [DocumentChecklistController::class, 'destroy'])->name('destroy');
        });

        /*
        |------------------------------------------------------------------
        | Email Drafts
        |------------------------------------------------------------------
        */
        Route::prefix('email-drafts')->name('api.v1.email-drafts.')->group(function () {
            Route::get('/',              [EmailDraftController::class, 'index'])->name('index');
            Route::post('/',             [EmailDraftController::class, 'store'])->name('store');
            Route::put('/{draft}',       [EmailDraftController::class, 'update'])->name('update');
            Route::post('/{draft}/send', [EmailDraftController::class, 'send'])->name('send');
            Route::delete('/{draft}',    [EmailDraftController::class, 'destroy'])->name('destroy');
        });

        /*
        |------------------------------------------------------------------
        | Automation Rules (admin only)
        |------------------------------------------------------------------
        */
        Route::middleware('role:admin')->prefix('automation-rules')->name('api.v1.automation-rules.')->group(function () {
            Route::get('/',         [AutomationRuleController::class, 'index'])->name('index');
            Route::post('/',        [AutomationRuleController::class, 'store'])->name('store');
            Route::put('/{rule}',   [AutomationRuleController::class, 'update'])->name('update');
            Route::delete('/{rule}',[AutomationRuleController::class, 'destroy'])->name('destroy');
        });

        /*
        |------------------------------------------------------------------
        | Invoices
        |------------------------------------------------------------------
        */
        Route::prefix('invoices')->name('api.v1.invoices.')->group(function () {
            Route::get('/',                       [InvoiceController::class, 'index'])->name('index');
            Route::post('/',                      [InvoiceController::class, 'store'])->name('store');
            Route::get('/{invoice}',              [InvoiceController::class, 'show'])->name('show');
            Route::put('/{invoice}',              [InvoiceController::class, 'update'])->name('update');
            Route::post('/{invoice}/payment',     [InvoiceController::class, 'recordPayment'])->name('payment');
            Route::post('/{invoice}/send',        [InvoiceController::class, 'send'])->name('send');
            Route::get('/{invoice}/pdf',          [InvoiceController::class, 'downloadPdf'])->name('pdf');
            Route::delete('/{invoice}',           [InvoiceController::class, 'destroy'])->name('destroy');
        });

        // Nested under clients
        Route::get('clients/{client}/invoices-summary', [InvoiceController::class, 'clientSummary'])
            ->name('api.v1.clients.invoices-summary');

        /*
        |------------------------------------------------------------------
        | Future CRM Routes
        |------------------------------------------------------------------
        | Route::apiResource('deals', DealController::class);
        |------------------------------------------------------------------
        */
    });
});
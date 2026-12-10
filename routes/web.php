<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomCommentController;
use App\Http\Controllers\DealerController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VettingController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\WorkflowOrganogramController;
use App\Models\District;
use App\Models\License;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/clear-cache', function () {
    $exitCode = Artisan::call('cache:clear');

    return '<h1>Cache facade value cleared</h1>';
});

Route::get('/run-migrations', function () {
    try {
        Artisan::call('migrate', ['--force' => true]);
        $migrateOut = Artisan::output();
        Artisan::call('optimize:clear');
        $clearOut = Artisan::output();

        return response('<pre>MIGRATION SUCCESS:'.PHP_EOL.htmlspecialchars($migrateOut).PHP_EOL.htmlspecialchars($clearOut).'</pre>');
    } catch (Throwable $e) {
        return response('<pre>MIGRATION ERROR:'.PHP_EOL.htmlspecialchars($e->getMessage()).PHP_EOL.htmlspecialchars($e->getTraceAsString()).'</pre>', 500);
    }
});

// Secure deployment hook for FTP CI/CD deployments (runs migrations and caches)
Route::get('/deploy-run', function (Request $request) {
    $expectedSecret = config('app.deploy_secret') ?? env('DEPLOY_SECRET_KEY');
    if (empty($expectedSecret) || $request->query('key') !== $expectedSecret) {
        abort(403, 'Unauthorized deploy request.');
    }

    $outputs = [];
    Artisan::call('migrate', ['--force' => true]);
    $outputs['migrate'] = trim(Artisan::output());

    Artisan::call('optimize:clear');
    $outputs['optimize_clear'] = trim(Artisan::output());

    Artisan::call('config:cache');
    $outputs['config_cache'] = trim(Artisan::output());

    Artisan::call('route:cache');
    $outputs['route_cache'] = trim(Artisan::output());

    Artisan::call('view:cache');
    $outputs['view_cache'] = trim(Artisan::output());

    return response()->json([
        'status' => 'success',
        'message' => 'Post-deploy migrations and optimizations completed successfully.',
        'details' => $outputs,
    ]);
});

// Temporary: preview custom error pages
Route::prefix('error-preview')->middleware('auth')->group(function () {
    Route::get('/404', fn () => response()->view('errors.404', [], 404));
    Route::get('/403', fn () => response()->view('errors.403', [], 403));
    Route::get('/500', fn () => response()->view('errors.500', [], 500));
    Route::get('/419', fn () => response()->view('errors.419', [], 419));
});

// Reoptimized class loader:
Route::get('/optimize', function () {
    $exitCode = Artisan::call('optimize');

    return '<h1>Reoptimized class loader</h1>';
});
// Reoptimized class loader:
Route::get('/optimize-clear', function () {
    $exitCode = Artisan::call('optimize:clear');

    return '<h1>Reoptimized class loader</h1>';
});

// Route cache:
Route::get('/route-cache', function () {
    $exitCode = Artisan::call('route:cache');

    return '<h1>Routes cached</h1>';
});

// Clear Route cache:
Route::get('/route-clear', function () {
    $exitCode = Artisan::call('route:clear');

    return '<h1>Route cache cleared</h1>';
});

// Clear View cache:
Route::get('/view-clear', function () {
    $exitCode = Artisan::call('view:clear');

    return '<h1>View cache cleared</h1>';
});

// Public Welcome Page
Route::get('/', function () {
    $stats = [
        'total_licenses' => License::count(),
        'total_districts' => District::count(),
    ];

    $fees = Setting::getFees();

    return view('welcome', compact('stats', 'fees'));
});

// Public Verification Page
Route::get('/verify', function (Request $request) {
    if (auth()->check()) {
        return redirect()->route('dashboard.verify', $request->all());
    }

    $licenseNumber = trim($request->query('license_number', ''));
    $license = null;
    $status = null;

    if (! empty($licenseNumber)) {
        $license = License::with(['user', 'application.district'])->where('license_number', $licenseNumber)->first();
        if ($license) {
            $status = $license->status === 'active' ? 'valid' : $license->status;
        } else {
            $status = 'not_found';
        }
    }

    return view('verify', compact('license', 'status', 'licenseNumber'));
})->name('verify');

// Language Switcher
Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/office/login', [AuthController::class, 'showOfficeLogin'])->name('office.login');
Route::post('/office/login', [AuthController::class, 'officeLogin']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::get('/api/districts/{encryptedId}/upazilas', [AuthController::class, 'getUpazilas'])->name('api.upazilas');

Route::match(['get', 'post'], '/payment/callback', [PaymentController::class, 'callback'])->name('payment.callback');

// Authenticated Routes
Route::middleware(['auth'])->group(function () {

    // Dashboard Certificate Verification
    Route::get('/dashboard/verify', function (Request $request) {
        $licenseNumber = trim($request->query('license_number', ''));
        $license = null;
        $status = null;

        if (! empty($licenseNumber)) {
            $license = License::with(['user', 'application.district'])->where('license_number', $licenseNumber)->first();
            if ($license) {
                $status = $license->status === 'active' ? 'valid' : $license->status;
            } else {
                $status = 'not_found';
            }
        }

        return view('dashboard.verify', compact('license', 'status', 'licenseNumber'));
    })->name('dashboard.verify');

    // PayStation Checkout Actions
    Route::get('/payment/initiate/{encryptedId}', [PaymentController::class, 'initiate'])->name('payment.initiate');
    Route::get('/payment/check-status/{encryptedId}', [PaymentController::class, 'checkApplicationPaymentStatus'])->name('payment.check_status');

    // Profile — available to all logged-in users
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    // Document download
    Route::get('/document/download', [ApplicationController::class, 'downloadDocument'])->name('document.download');
    Route::get('/license/download/{encryptedId}', [ApplicationController::class, 'downloadLicense'])->name('license.download');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Unified Workflow Action & Detail
    Route::post('/office/workflow/action/{encryptedId}', [WorkflowController::class, 'workflowAction'])->name('workflow.action');
    Route::get('/office/workflow/applications/{encryptedId}', [WorkflowController::class, 'applicationDetail'])->name('workflow.show');

    // Citizen / Dealer Applicant
    Route::middleware(['role:citizen_applicant,dealer_applicant'])->group(function () {
        Route::get('/citizen/dashboard', [ApplicationController::class, 'index'])->name('citizen.dashboard');
        Route::get('/applicant/tracking', [ApplicationController::class, 'tracking'])->name('applicant.tracking');
        Route::get('/citizen/apply', [ApplicationController::class, 'create'])->name('citizen.apply');
        Route::post('/citizen/apply', [ApplicationController::class, 'store']);
        Route::get('/citizen/applications/{encryptedId}', [ApplicationController::class, 'show'])->name('citizen.show');
        Route::get('/citizen/renew', [ApplicationController::class, 'renewalGeneral'])->name('citizen.renew_general');
        Route::get('/citizen/licenses/{encryptedId}/renew', [ApplicationController::class, 'renewalForm'])->name('citizen.renew');
        Route::post('/citizen/licenses/{encryptedId}/renew', [ApplicationController::class, 'storeRenewal']);
    });

    // Dealer Portal — dedicated routes (no /citizen/* for dealers)
    Route::middleware(['role:dealer_applicant'])->group(function () {
        Route::get('/dealer/dashboard', [DealerController::class, 'dashboard'])->name('dealer.dashboard');
        Route::get('/dealer/apply', [DealerController::class, 'applyForm'])->name('dealer.apply');
        Route::post('/dealer/apply', [DealerController::class, 'applyStore'])->name('dealer.apply.store');
        Route::get('/dealer/applications/{encryptedId}', [ApplicationController::class, 'show'])->name('dealer.show');
        Route::get('/dealer/renew', [DealerController::class, 'renewForm'])->name('dealer.renew');
        Route::get('/dealer/stock-ledger', [DealerController::class, 'stockLedger'])->name('dealer.stock_ledger');
        Route::post('/dealer/stock-ledger', [DealerController::class, 'saveStock'])->name('dealer.stock_ledger.save');
        Route::delete('/dealer/stock-ledger/{encryptedId}', [DealerController::class, 'deleteStock'])->name('dealer.stock_ledger.delete');
    });

    // DC Front Desk
    Route::middleware(['role:dc_front_desk'])->group(function () {
        Route::get('/office/front-desk', [WorkflowController::class, 'frontDeskDashboard'])->name('front_desk.dashboard');
        Route::get('/office/front-desk/applications/{encryptedId}', [WorkflowController::class, 'applicationDetail'])->name('front_desk.show');
        Route::post('/office/front-desk/applications/{encryptedId}', [WorkflowController::class, 'frontDeskAction'])->name('front_desk.action');
    });

    // DC JM Branch
    Route::middleware(['role:dc_jm_branch'])->group(function () {
        Route::get('/office/jm-branch', [WorkflowController::class, 'jmBranchDashboard'])->name('jm_branch.dashboard');
        Route::get('/office/jm-branch/applications/{encryptedId}', [WorkflowController::class, 'applicationDetail'])->name('jm_branch.show');
        Route::post('/office/jm-branch/applications/{encryptedId}', [WorkflowController::class, 'jmBranchAction'])->name('jm_branch.action');
    });

    // District Commissioner
    Route::middleware(['role:district_commissioner'])->group(function () {
        Route::get('/office/dc', [WorkflowController::class, 'dcDashboard'])->name('dc.dashboard');
        Route::get('/office/dc/applications/{encryptedId}', [WorkflowController::class, 'applicationDetail'])->name('dc.show');
        Route::post('/office/dc/applications/{encryptedId}', [WorkflowController::class, 'dcAction'])->name('dc.action');
    });

    // Vetting Agencies (Police, SB, NSI, DGFI)
    Route::middleware(['role:police_officer,special_branch,nsi_officer,dgfi_officer'])->group(function () {
        Route::get('/office/vetting', [VettingController::class, 'index'])->name('vetting.dashboard');
        Route::get('/office/vetting/reports/{encryptedId}', [VettingController::class, 'show'])->name('vetting.show');
        Route::post('/office/vetting/reports/{encryptedId}', [VettingController::class, 'submit'])->name('vetting.submit');
    });

    // Senior Secretary Home Dashboard
    Route::middleware(['role:senior_secretary'])->group(function () {
        Route::get('/office/senior-secretary', [WorkflowController::class, 'seniorSecretaryDashboard'])->name('senior_secretary.dashboard');
    });

    // MoHA Desk & Committee
    Route::middleware(['role:moha_desk,joint_secretary,senior_secretary,national_screening_committee'])->group(function () {
        Route::get('/office/moha', [WorkflowController::class, 'mohaDashboard'])->name('moha.dashboard');
        Route::get('/office/moha/applications/{encryptedId}', [WorkflowController::class, 'applicationDetail'])->name('moha.show');
        Route::post('/office/moha/applications/{encryptedId}', [WorkflowController::class, 'mohaAction'])->name('moha.action');
    });

    // Executive Dashboard
    Route::middleware(['role:executive'])->group(function () {
        Route::get('/office/executive', [WorkflowController::class, 'executiveDashboard'])->name('executive.dashboard');
        Route::get('/office/executive/licenses', [WorkflowController::class, 'allLicenses'])->name('executive.licenses');
        Route::get('/office/executive/dealers', [DealerController::class, 'executiveDealers'])->name('executive.dealers');
        Route::get('/office/executive/dealing-central', [DealerController::class, 'dealingCentral'])->name('executive.dealing_central');
    });

    // Custom Comment Module (permission-based via ACL)
    Route::middleware(['auth'])->group(function () {
        Route::get('/custom-comments', [CustomCommentController::class, 'index'])->name('custom_comment.index');
        Route::get('/custom-comments/create', [CustomCommentController::class, 'create'])->name('custom_comment.create');
        Route::post('/custom-comments', [CustomCommentController::class, 'store'])->name('custom_comment.store');
        Route::get('/custom-comments/{encryptedId}', [CustomCommentController::class, 'show'])->name('custom_comment.show');
        Route::get('/custom-comments/{encryptedId}/edit', [CustomCommentController::class, 'edit'])->name('custom_comment.edit');
        Route::put('/custom-comments/{encryptedId}', [CustomCommentController::class, 'update'])->name('custom_comment.update');
        Route::delete('/custom-comments/{encryptedId}', [CustomCommentController::class, 'destroy'])->name('custom_comment.destroy');
    });

    // System Administrator
    Route::middleware(['role:system_admin'])->group(function () {
        Route::get('/admin', [AdminController::class, 'adminHome'])->name('admin.dashboard');
        Route::get('/admin/users', [AdminController::class, 'userManagement'])->name('admin.users');
        Route::post('/admin/users', [AdminController::class, 'storeUser'])->name('admin.users.store');
        Route::post('/admin/users/{encryptedId}/toggle', [AdminController::class, 'toggleUser'])->name('admin.users.toggle');
        Route::get('/admin/users/{encryptedId}/edit', [AdminController::class, 'editUser'])->name('admin.users.edit');
        Route::put('/admin/users/{encryptedId}', [AdminController::class, 'updateUser'])->name('admin.users.update');
        Route::delete('/admin/users/{encryptedId}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
        Route::post('/admin/acl', [AdminController::class, 'saveAcl'])->name('admin.acl.save');
        Route::post('/admin/acl/role', [AdminController::class, 'addCustomRole'])->name('admin.acl.role.store');
        Route::delete('/admin/acl/role', [AdminController::class, 'destroyCustomRole'])->name('admin.acl.role.destroy');

        // Dedicated Role Management
        Route::get('/admin/roles', [AdminController::class, 'roles'])->name('admin.roles');
        Route::post('/admin/roles', [AdminController::class, 'storeRole'])->name('admin.roles.store');
        Route::put('/admin/roles/{key}', [AdminController::class, 'updateRole'])->name('admin.roles.update');
        Route::delete('/admin/roles/{key}', [AdminController::class, 'destroyRole'])->name('admin.roles.destroy');
        Route::post('/admin/api-config', [AdminController::class, 'saveApiConfig'])->name('admin.api_config.save');
        Route::post('/admin/api-config/test', [AdminController::class, 'testApiConnection'])->name('admin.api_config.test');
        Route::get('/admin/fee-config', [AdminController::class, 'feeConfig'])->name('admin.fee_config');
        Route::post('/admin/fee-config', [AdminController::class, 'saveFeeConfig'])->name('admin.fee_config.save');
        Route::get('/admin/acl', [AdminController::class, 'acl'])->name('admin.acl');
        Route::get('/admin/api-config', [AdminController::class, 'apiConfig'])->name('admin.api_config');
        Route::get('/admin/audit-log', [AdminController::class, 'auditLog'])->name('admin.audit_log');

        // Workflow Organogram CRUD
        Route::get('/admin/workflow-organogram', [WorkflowOrganogramController::class, 'index'])->name('admin.workflow_organogram.index');
        Route::get('/admin/workflow-organogram/create', [WorkflowOrganogramController::class, 'create'])->name('admin.workflow_organogram.create');
        Route::post('/admin/workflow-organogram', [WorkflowOrganogramController::class, 'store'])->name('admin.workflow_organogram.store');
        Route::get('/admin/workflow-organogram/{encryptedId}', [WorkflowOrganogramController::class, 'show'])->name('admin.workflow_organogram.show');
        Route::get('/admin/workflow-organogram/{encryptedId}/edit', [WorkflowOrganogramController::class, 'edit'])->name('admin.workflow_organogram.edit');
        Route::delete('/admin/workflow-organogram/{encryptedId}', [WorkflowOrganogramController::class, 'destroy'])->name('admin.workflow_organogram.destroy');
        Route::put('/admin/workflow-organogram/{encryptedId}', [WorkflowOrganogramController::class, 'update'])->name('admin.workflow_organogram.update');
        Route::post('/admin/workflow-organogram/{encryptedId}/steps', [WorkflowOrganogramController::class, 'storeStep'])->name('admin.workflow_organogram.steps.store');
        Route::post('/admin/workflow-organogram/{encryptedId}/reorder', [WorkflowOrganogramController::class, 'reorderSteps'])->name('admin.workflow_organogram.steps.reorder');
        Route::get('/admin/workflow-organogram/{encryptedWfId}/steps/{encryptedStepId}/edit', [WorkflowOrganogramController::class, 'editStep'])->name('admin.workflow_organogram.steps.edit');
        Route::put('/admin/workflow-organogram/{encryptedWfId}/steps/{encryptedStepId}', [WorkflowOrganogramController::class, 'updateStep'])->name('admin.workflow_organogram.steps.update');
        Route::delete('/admin/workflow-organogram/{encryptedWfId}/steps/{encryptedStepId}', [WorkflowOrganogramController::class, 'destroyStep'])->name('admin.workflow_organogram.steps.destroy');
        Route::post('/admin/workflow-organogram/{encryptedWfId}/steps/{encryptedStepId}/move-up', [WorkflowOrganogramController::class, 'moveUp'])->name('admin.workflow_organogram.steps.move_up');
        Route::post('/admin/workflow-organogram/{encryptedWfId}/steps/{encryptedStepId}/move-down', [WorkflowOrganogramController::class, 'moveDown'])->name('admin.workflow_organogram.steps.move_down');
    });

    // Reports & Analytics (System Admin, Executive, Senior Secretary)
    Route::middleware(['role:system_admin,executive,senior_secretary'])->group(function () {
        Route::get('/admin/reports', [AdminController::class, 'reports'])->name('admin.reports');
        Route::get('/admin/reports/run/{id}', [AdminController::class, 'runReport'])->name('admin.reports.run');
        Route::get('/admin/reports/export/{id}/{format}', [AdminController::class, 'exportReport'])->name('admin.reports.export');
        Route::get('/admin/reports/export-all/{format}', [AdminController::class, 'exportAllReports'])->name('admin.reports.export_all');
    });

    // Firearms, Ammunition & Registry Overview (System Admin, Senior Secretary, MoHA)
    Route::middleware(['role:system_admin,senior_secretary,moha_desk,joint_secretary,national_screening_committee'])->group(function () {
        Route::get('/office/overview/licenses', [OverviewController::class, 'licensesList'])->name('overview.licenses');
        Route::get('/office/overview/licenses/approved', [OverviewController::class, 'approvedLicensesList'])->name('overview.licenses.approved');
        Route::get('/office/overview/licenses/pending', [OverviewController::class, 'pendingLicensesList'])->name('overview.licenses.pending');
        Route::get('/office/overview/licenses/suspended', [OverviewController::class, 'suspendedLicensesList'])->name('overview.licenses.suspended');
        Route::get('/office/overview/licenses/{id}', [OverviewController::class, 'licenseShow'])->name('overview.licenses.show')->whereNumber('id');
        Route::get('/office/overview/citizens', [OverviewController::class, 'citizensList'])->name('overview.citizens');
        Route::get('/office/overview/citizens/{id}', [OverviewController::class, 'citizenShow'])->name('overview.citizens.show')->whereNumber('id');
        Route::get('/office/overview/dealers', [OverviewController::class, 'dealersList'])->name('overview.dealers');
        Route::get('/office/overview/dealers/{id}', [OverviewController::class, 'dealerShow'])->name('overview.dealers.show')->whereNumber('id');
        Route::get('/office/overview/firearms', [OverviewController::class, 'firearmsList'])->name('overview.firearms');
        Route::get('/office/overview/ammunition', [OverviewController::class, 'ammunitionList'])->name('overview.ammunition');
    });
});

<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BillingNewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SaleInvoiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - DAVAHOME Pharmacy Management Software (India Edition)
|--------------------------------------------------------------------------
*/

// Authentication Routes (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1')->name('login.perform');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:5,1')->name('register.perform');
});

// Production System Health Monitoring Endpoint (Pure JSON, No Sensitive Exclusions)
Route::get('/health', function () {
    $dbOk = false;
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbOk = true;
    } catch (\Throwable $e) {
        $dbOk = false;
    }

    $cacheOk = false;
    try {
        \Illuminate\Support\Facades\Cache::put('health_check_ping', 'ok', 10);
        $cacheOk = \Illuminate\Support\Facades\Cache::get('health_check_ping') === 'ok';
    } catch (\Throwable $e) {
        $cacheOk = false;
    }

    $storageOk = is_writable(storage_path());

    $status = ($dbOk && $cacheOk && $storageOk) ? 'ok' : 'degraded';
    $code = $status === 'ok' ? 200 : 503;

    return response()->json([
        'status' => $status,
        'app' => 'DAVAHOME Pharmacy Management Software',
        'timestamp' => now()->toIso8601String(),
        'services' => [
            'database' => $dbOk ? 'up' : 'down',
            'cache' => $cacheOk ? 'up' : 'down',
            'storage' => $storageOk ? 'up' : 'down',
        ]
    ], $code);
})->name('system.health');

// Logout Routes (Authenticated Only)
Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');
Route::match(['get', 'post'], '/admin/logout', [LoginController::class, 'logout'])->middleware(['auth', 'role:admin'])->name('admin.logout');

// Main Desktop Software Routes (Authenticated Users)
Route::middleware(['auth', 'check-inactivity', 'prevent-back-history'])->group(function () {

    // Authenticated POS Terminal Search API Routes
    Route::match(['get', 'post'], '/billing/search/medicines', [SaleInvoiceController::class, 'searchMedicines'])->name('billing.search.medicines');
    Route::match(['get', 'post'], '/billing/search/customers', [SaleInvoiceController::class, 'searchCustomers'])->name('billing.search.customers');
    Route::match(['get', 'post'], '/billing/live-medicine-search', [SaleInvoiceController::class, 'searchMedicines'])->name('billing.live-medicine-search');
    Route::match(['get', 'post'], '/billing/live-customer-search', [SaleInvoiceController::class, 'searchCustomers'])->name('billing.live-customer-search');
    Route::match(['get', 'post'], '/billing/api/medicines', [SaleInvoiceController::class, 'searchMedicines'])->name('billing.api.medicines');
    Route::match(['get', 'post'], '/billing/api/customers', [SaleInvoiceController::class, 'searchCustomers'])->name('billing.api.customers');
    
    // NEW SALE INVOICE POS PIPELINE ROUTES
    Route::match(['get', 'post'], '/sale-invoice/search/medicines', [SaleInvoiceController::class, 'searchMedicines'])->name('sale-invoice.search.medicines');
    Route::match(['get', 'post'], '/sale-invoice/search/customers', [SaleInvoiceController::class, 'searchCustomers'])->name('sale-invoice.search.customers');
    Route::match(['get', 'post'], '/sale-invoice/search/doctors', [SaleInvoiceController::class, 'searchDoctors'])->name('sale-invoice.search.doctors');
    Route::get('/sale-invoice/search/batches/{product}', [SaleInvoiceController::class, 'getBatches'])->name('sale-invoice.search.batches');
    Route::get('/sale-invoice/api/next-number', [SaleInvoiceController::class, 'getNextInvoiceNumberApi'])->name('sale-invoice.api.next-number');
    Route::match(['get', 'post'], '/sale-invoice/customer-history', [SaleInvoiceController::class, 'getCustomerHistory'])->name('sale-invoice.customer-history');
    Route::match(['get', 'post'], '/sale-invoice/customer-medication-history', [SaleInvoiceController::class, 'getCustomerMedicationHistory'])->name('sale-invoice.customer-medication-history');
    Route::match(['get', 'post'], '/sale-invoice/api/check-offers', [SaleInvoiceController::class, 'checkOffersApi'])->name('sale-invoice.api.check-offers');

    Route::get('/billing/api/patient-history', [BillingController::class, 'getPatientHistory'])->name('billing.api.patient-history');
    Route::get('/billing/api/patient-medication-history', [BillingController::class, 'getPatientMedicationHistory'])->name('billing.api.patient-medication-history');
    Route::get('/billing/api/doctors', [BillingController::class, 'searchDoctors'])->name('billing.api.doctors');

    // Session Keep-Alive Ping Route
    Route::post('/session/keep-alive', function (Illuminate\Http\Request $request) {
        session(['last_activity_timestamp' => time()]);
        return response()->json(['status' => 'active', 'timestamp' => time()]);
    })->name('session.keepalive');

    // Redirect root to dashboard
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    // NOTIFICATIONS MODULE (Outlet & User Isolated)
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    // Dashboard - Accessible to Pharmacist (or Admin via switcher)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // INDEPENDENT ADMIN CONTROL CENTER ROUTES (Restricted via role:admin middleware)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/dashboard', [\App\Http\Controllers\Admin\AdminDashboardController::class, 'index']);

        // Admin Outlets & Stores Management Module V1
        Route::get('/admin/outlets', [\App\Http\Controllers\Admin\OutletController::class, 'index'])->name('admin.outlets.index');
        Route::post('/admin/outlets', [\App\Http\Controllers\Admin\OutletController::class, 'store'])->name('admin.outlets.store');
        Route::get('/admin/outlets/{id}', [\App\Http\Controllers\Admin\OutletController::class, 'show'])->name('admin.outlets.show');
        Route::put('/admin/outlets/{id}', [\App\Http\Controllers\Admin\OutletController::class, 'update'])->name('admin.outlets.update');
        Route::delete('/admin/outlets/{id}', [\App\Http\Controllers\Admin\OutletController::class, 'destroy'])->name('admin.outlets.destroy');
        Route::post('/admin/outlets/{id}/toggle-status', [\App\Http\Controllers\Admin\OutletController::class, 'toggleStatus'])->name('admin.outlets.toggle-status');
        Route::get('/admin/outlets/{id}/json', [\App\Http\Controllers\Admin\OutletController::class, 'showJson'])->name('admin.outlets.json');
        Route::post('/admin/outlets/{outletId}/staff', [\App\Http\Controllers\Admin\OutletController::class, 'storeStaff'])->name('admin.outlets.staff.store');
        Route::put('/admin/outlets/{outletId}/staff/{staffId}', [\App\Http\Controllers\Admin\OutletController::class, 'updateStaff'])->name('admin.outlets.staff.update');

        // ADMIN CASH APPROVALS & MANAGEMENT MODULE
        Route::get('/admin/cash-approvals', [\App\Http\Controllers\Admin\AdminCashController::class, 'approvals'])->name('admin.cash.approvals');
        Route::post('/admin/cash-approvals/{id}/approve', [\App\Http\Controllers\Admin\AdminCashController::class, 'approve'])->name('admin.cash.approve');
        Route::post('/admin/cash-approvals/{id}/reject', [\App\Http\Controllers\Admin\AdminCashController::class, 'reject'])->name('admin.cash.reject');
        Route::get('/admin/cash-approvals/{id}/receipt', [\App\Http\Controllers\Admin\AdminCashController::class, 'viewReceipt'])->name('admin.cash.receipt');
        Route::get('/admin/cash-overview', [\App\Http\Controllers\Admin\AdminCashController::class, 'overview'])->name('admin.cash.overview');
        Route::get('/admin/cash-overview/export', [\App\Http\Controllers\Admin\AdminCashController::class, 'exportOverviewCsv'])->name('admin.cash.overview.export');
        Route::get('/admin/outlets/{id}/cash', [\App\Http\Controllers\Admin\AdminCashController::class, 'outletCash'])->name('admin.outlets.cash');
        Route::get('/admin/outlets/{id}/cash/export', [\App\Http\Controllers\Admin\AdminCashController::class, 'exportExcel'])->name('admin.outlets.cash.export');
        Route::get('/admin/reports/approval-audit', [\App\Http\Controllers\Admin\AdminCashController::class, 'approvalAudit'])->name('admin.reports.approval-audit');
        Route::get('/admin/reports/approval-audit/export', [\App\Http\Controllers\Admin\AdminCashController::class, 'exportApprovalAuditCsv'])->name('admin.reports.approval-audit.export');

        // ADMIN MARKETING & OFFERS MANAGEMENT MODULE
        Route::get('/admin/offers', [\App\Http\Controllers\Admin\OfferController::class, 'index'])->name('admin.offers.index');
        Route::post('/admin/offers', [\App\Http\Controllers\Admin\OfferController::class, 'store'])->name('admin.offers.store');
        Route::post('/admin/offers/{id}/duplicate', [\App\Http\Controllers\Admin\OfferController::class, 'duplicate'])->name('admin.offers.duplicate');
        Route::post('/admin/offers/{id}/toggle-status', [\App\Http\Controllers\Admin\OfferController::class, 'toggleStatus'])->name('admin.offers.toggle-status');
        Route::get('/admin/offers/search-products', [\App\Http\Controllers\Admin\OfferController::class, 'searchProductsJson'])->name('admin.offers.search-products');
        Route::get('/admin/offers/export', [\App\Http\Controllers\Admin\OfferController::class, 'exportExcel'])->name('admin.offers.export');

        // ADMIN USERS & ROLES MODULE (STORE INCHARGE & PHARMACIST MANAGEMENT)
        Route::get('/admin/users', [\App\Http\Controllers\Admin\AdminUserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [\App\Http\Controllers\Admin\AdminUserController::class, 'store'])->name('admin.users.store');
        Route::put('/admin/users/{id}', [\App\Http\Controllers\Admin\AdminUserController::class, 'update'])->name('admin.users.update');
        Route::post('/admin/users/{id}/reset-password', [\App\Http\Controllers\Admin\AdminUserController::class, 'resetPassword'])->name('admin.users.reset-password');
        Route::post('/admin/users/{id}/toggle-status', [\App\Http\Controllers\Admin\AdminUserController::class, 'toggleStatus'])->name('admin.users.toggle-status');
        Route::get('/admin/users/{id}/json', [\App\Http\Controllers\Admin\AdminUserController::class, 'showJson'])->name('admin.users.json');

        // ADMIN STAFF MANAGEMENT MODULE
        Route::get('/admin/staff', [\App\Http\Controllers\Admin\AdminStaffController::class, 'index'])->name('admin.staff.index');
        Route::post('/admin/staff', [\App\Http\Controllers\Admin\AdminStaffController::class, 'store'])->name('admin.staff.store');
        Route::put('/admin/staff/{id}', [\App\Http\Controllers\Admin\AdminStaffController::class, 'update'])->name('admin.staff.update');
        Route::post('/admin/staff/{id}/toggle-status', [\App\Http\Controllers\Admin\AdminStaffController::class, 'toggleStatus'])->name('admin.staff.toggle-status');
        Route::get('/admin/staff/{id}/json', [\App\Http\Controllers\Admin\AdminStaffController::class, 'showJson'])->name('admin.staff.json');

        // ADMIN PRODUCT MASTER MODULE
        Route::get('/admin/products', [\App\Http\Controllers\Admin\AdminProductController::class, 'index'])->name('admin.products.index');
        Route::get('/admin/products/download-template', [\App\Http\Controllers\Admin\AdminProductController::class, 'downloadTemplate'])->name('admin.products.download-template');
        Route::post('/admin/products/import', [\App\Http\Controllers\Admin\AdminProductController::class, 'importCsv'])->name('admin.products.import');
        Route::post('/admin/products', [\App\Http\Controllers\Admin\AdminProductController::class, 'store'])->name('admin.products.store');
        Route::put('/admin/products/{id}', [\App\Http\Controllers\Admin\AdminProductController::class, 'update'])->name('admin.products.update');
        Route::post('/admin/products/{id}/toggle-status', [\App\Http\Controllers\Admin\AdminProductController::class, 'toggleStatus'])->name('admin.products.toggle-status');
        Route::get('/admin/products/{id}/json', [\App\Http\Controllers\Admin\AdminProductController::class, 'showJson'])->name('admin.products.json');

        // ADMIN TALLY XML ACCOUNTING EXPORT MODULE
        Route::get('/admin/accounting/tally', [\App\Http\Controllers\Admin\AdminTallyExportController::class, 'index'])->name('admin.tally.index');
        Route::post('/admin/accounting/tally/validate', [\App\Http\Controllers\Admin\AdminTallyExportController::class, 'validateExport'])->name('admin.tally.validate');
        Route::post('/admin/accounting/tally/generate', [\App\Http\Controllers\Admin\AdminTallyExportController::class, 'generate'])->name('admin.tally.generate');
        Route::get('/admin/accounting/tally/download/{id}', [\App\Http\Controllers\Admin\AdminTallyExportController::class, 'download'])->name('admin.tally.download');
        Route::get('/admin/accounting/tally/history', [\App\Http\Controllers\Admin\AdminTallyExportController::class, 'history'])->name('admin.tally.history');
        Route::post('/admin/accounting/tally/mappings', [\App\Http\Controllers\Admin\AdminTallyExportController::class, 'saveMappings'])->name('admin.tally.mappings');
    });

    // CLINICAL PRESCRIPTION WORKFLOW MODULE
    Route::get('/prescriptions', [\App\Http\Controllers\PrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::post('/prescriptions/store', [\App\Http\Controllers\PrescriptionController::class, 'store'])->name('prescriptions.store');
    Route::get('/prescriptions/{id}/file', [\App\Http\Controllers\PrescriptionController::class, 'viewFile'])->name('prescriptions.file');
    Route::post('/prescriptions/{id}/verify', [\App\Http\Controllers\PrescriptionController::class, 'verify'])->name('prescriptions.verify');
    Route::get('/prescriptions/api/search', [\App\Http\Controllers\PrescriptionController::class, 'searchApi'])->name('prescriptions.api.search');

    // POS GENERIC SALT SUBSTITUTES API
    Route::get('/sale-invoice/substitutes/{productId}', [\App\Http\Controllers\SaleInvoiceController::class, 'getSubstitutesApi'])->name('sale-invoice.substitutes');

    // PHARMACIST OUTLET CASH MANAGEMENT MODULE
    Route::get('/pharmacist/cash-management', [\App\Http\Controllers\PharmacistCashController::class, 'index'])->name('pharmacist.cash.index');
    Route::get('/pharmacist/cash-management/{id}/receipt', [\App\Http\Controllers\PharmacistCashController::class, 'viewReceipt'])->name('pharmacist.cash.receipt');
    Route::post('/pharmacist/cash-management/deposit', [\App\Http\Controllers\PharmacistCashController::class, 'storeDeposit'])->name('pharmacist.cash.deposit');
    Route::post('/pharmacist/cash-management/expense', [\App\Http\Controllers\PharmacistCashController::class, 'storeExpense'])->name('pharmacist.cash.expense');
    Route::post('/pharmacist/cash-management/closing', [\App\Http\Controllers\PharmacistCashController::class, 'storeDailyClosing'])->name('pharmacist.cash.closing');

    // OLD BILLING BACKUP ROUTE
    Route::get('/billing-old', [BillingController::class, 'index'])->name('billing.old');

    // NEW CLEAN-ROOM SALE INVOICE POS TERMINAL ROUTES (SERVER-RENDERED ARCHITECTURE)
    Route::get('/sale-invoice', [SaleInvoiceController::class, 'index'])->name('sale-invoice.index');
    Route::get('/sale-invoice/search/barcode-scan', [SaleInvoiceController::class, 'barcodeScan'])->name('sale-invoice.barcode-scan');
    Route::get('/sale-invoice/select-product/{productId}', [SaleInvoiceController::class, 'selectProduct'])->name('sale-invoice.select-product');
    Route::get('/sale-invoice/select-batch/{batchId}', [SaleInvoiceController::class, 'selectBatch'])->name('sale-invoice.select-batch');
    Route::get('/sale-invoice/select-customer/{customerId}', [SaleInvoiceController::class, 'selectCustomer'])->name('sale-invoice.select-customer');
    Route::post('/sale-invoice/add-item', [SaleInvoiceController::class, 'addItem'])->name('sale-invoice.add-item');
    Route::get('/sale-invoice/remove-item/{index}', [SaleInvoiceController::class, 'removeItem'])->name('sale-invoice.remove-item');
    Route::get('/sale-invoice/clear-cart', [SaleInvoiceController::class, 'clearCart'])->name('sale-invoice.clear-cart');
    Route::post('/sale-invoice/store', [SaleInvoiceController::class, 'store'])->name('sale-invoice.store');
    Route::post('/sale-invoice/hold', [SaleInvoiceController::class, 'hold'])->name('sale-invoice.hold');

    // NEW INDEPENDENT BILLING MODULE ROUTES (SaleInvoiceController)
    Route::get('/billing-new', [SaleInvoiceController::class, 'index'])->name('billing.new');
    Route::get('/billing-new/search/medicines', [SaleInvoiceController::class, 'searchMedicines'])->name('billing.new.search-medicines');
    Route::get('/billing-new/search/customers', [SaleInvoiceController::class, 'searchCustomers'])->name('billing.new.search-customers');
    Route::get('/billing/search/barcode-scan', [SaleInvoiceController::class, 'barcodeScan'])->name('billing.search.barcode-scan');
    Route::post('/billing-new/store', [SaleInvoiceController::class, 'store'])->name('billing.new.store');
    Route::post('/billing-new/hold', [SaleInvoiceController::class, 'hold'])->name('billing.new.hold');

    // ISOLATED DIAGNOSTIC AUTOCOMPLETE TEST ROUTE
    Route::get('/autocomplete-test', [BillingNewController::class, 'autocompleteTest'])->name('autocomplete.test');

    // PRIMARY POS BILLING MODULE (SWITCHED TO CLEAN SaleInvoiceController)
    Route::get('/billing', [SaleInvoiceController::class, 'index'])->name('billing.index');
    Route::post('/billing', [SaleInvoiceController::class, 'store'])->name('billing.store');
    Route::get('/billing/history', [BillingController::class, 'history'])->name('billing.history');
    Route::get('/billing/saved', [BillingController::class, 'saved'])->name('billing.saved');

    // TEMPORARY DEBUG ENDPOINTS FOR PHASES 1 & 2
    Route::get('/debug/billing-data', [BillingController::class, 'debugBillingData'])->name('debug.billing-data');
    Route::get('/debug/billing-search', [BillingController::class, 'debugBillingSearch'])->name('debug.billing-search');

    Route::get('/billing/api/active-bills', [BillingController::class, 'activeBillsApi'])->name('billing.api.active-bills');
    Route::get('/billing/api/active-count', [BillingController::class, 'activeBillsCountApi'])->name('billing.api.active-count');
    Route::post('/billing/api/active-bills/{id}/discard', [BillingController::class, 'discardActiveBill'])->name('billing.api.discard-active')->where('id', '[0-9]+');

    // Bill Details & Printing Routes
    Route::get('/billing/show/{id}', [BillingController::class, 'show'])->name('billing.show')->where('id', '[0-9]+');
    Route::get('/billing/{id}/print', [BillingController::class, 'printBill'])->name('billing.print')->where('id', '[0-9]+');
    Route::get('/billing/{id}/whatsapp-share', [BillingController::class, 'getWhatsAppShareData'])->name('billing.whatsapp-share')->where('id', '[0-9]+');

    // Customer Follow-Up Reminders Module Routes
    Route::get('/reminders', [\App\Http\Controllers\CustomerReminderController::class, 'index'])->name('reminders.index');
    Route::get('/reminders/api/due-count', [\App\Http\Controllers\CustomerReminderController::class, 'getDueCountApi'])->name('reminders.api.due-count');
    Route::post('/reminders/{id}/complete', [\App\Http\Controllers\CustomerReminderController::class, 'markComplete'])->name('reminders.complete')->where('id', '[0-9]+');
    Route::post('/reminders/{id}/cancel', [\App\Http\Controllers\CustomerReminderController::class, 'cancel'])->name('reminders.cancel')->where('id', '[0-9]+');

    // Sales Return Module Routes
    Route::get('/sales-return', [\App\Http\Controllers\SalesReturnController::class, 'index'])->name('sales-return.index');
    Route::get('/billing/sales-return', [\App\Http\Controllers\SalesReturnController::class, 'index'])->name('billing.sales-return');
    Route::get('/sales-return/fetch-invoice', [\App\Http\Controllers\SalesReturnController::class, 'fetchInvoice'])->name('sales-return.fetch-invoice');
    Route::post('/sales-return/process', [\App\Http\Controllers\SalesReturnController::class, 'processReturn'])->name('sales-return.process');
    Route::post('/billing/sales-return', [\App\Http\Controllers\SalesReturnController::class, 'processReturn'])->name('billing.sales-return.post');

    // Inventory Stock View - Accessible to both (Pharmacist Read Only)
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/export-excel', [InventoryController::class, 'exportExcel'])->name('inventory.export-excel');
    Route::post('/inventory/batch/{id}/update-rate', [InventoryController::class, 'updateBatchRate'])->name('inventory.batch.update-rate');


    // Shortbook Module - Accessible to both Admin & Pharmacist
    Route::get('/shortbook', [\App\Http\Controllers\ShortbookController::class, 'index'])->name('shortbook.index');
    Route::get('/shortbook/history', [\App\Http\Controllers\ShortbookController::class, 'history'])->name('shortbook.history');
    Route::get('/shortbook/export', [\App\Http\Controllers\ShortbookController::class, 'export'])->name('shortbook.export');
    Route::post('/shortbook/update-threshold', [\App\Http\Controllers\ShortbookController::class, 'updateThreshold'])->name('shortbook.update-threshold');

    // Doctor & Customer Masters - Both Admin & Pharmacist
    Route::get('/masters/doctors', [MasterController::class, 'doctors'])->name('masters.doctors');
    Route::post('/masters/doctors', [MasterController::class, 'storeDoctor'])->name('masters.store-doctor');
    Route::get('/masters/customers', [MasterController::class, 'customers'])->name('masters.customers');
    Route::post('/masters/customers', [MasterController::class, 'storeCustomer'])->name('masters.store-customer');
    Route::get('/masters/customers/detail/{id}', [MasterController::class, 'customerDetail'])->name('masters.customers.detail');

    // Reports & Activity Audit Trail - Accessible to both
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/schedule-h1', [ReportController::class, 'scheduleH1Report'])->name('reports.schedule-h1');
    Route::get('/reports/schedule-h1/export', [ReportController::class, 'exportScheduleH1Csv'])->name('reports.schedule-h1.export');
    Route::get('/reports/gst-hub', [ReportController::class, 'gstHub'])->name('reports.gst-hub');
    Route::get('/reports/customer-hub', [ReportController::class, 'customerHub'])->name('reports.customer-hub');
    Route::get('/reports/customer-segmentation', [ReportController::class, 'customerSegmentation'])->name('reports.customer-segmentation');
    Route::get('/reports/inactive-customers', [ReportController::class, 'inactiveCustomers'])->name('reports.inactive-customers');
    Route::get('/reports/inactive-customers/export', [ReportController::class, 'exportInactiveCustomers'])->name('reports.inactive-customers.export');
    Route::get('/reports/expiry', [ReportController::class, 'expiryReport'])->name('reports.expiry');
    Route::get('/reports/expiry/export', [ReportController::class, 'exportExpiryReport'])->name('reports.expiry.export');
    Route::get('/reports/stock', [ReportController::class, 'stockReport'])->name('reports.stock');
    Route::get('/reports/stock/export', [ReportController::class, 'exportStockReport'])->name('reports.stock.export');

    // Dedicated GST Reports Routes
    Route::get('/reports/sales-register', [ReportController::class, 'salesRegisterReport'])->name('reports.sales-register');
    Route::get('/reports/day-wise', [ReportController::class, 'dayWiseSummary'])->name('reports.day-wise');
    Route::get('/reports/gstr3b', [ReportController::class, 'gstr3bReport'])->name('reports.gstr3b');
    Route::get('/reports/gstr1', [ReportController::class, 'gstr1Report'])->name('reports.gstr1');
    Route::get('/reports/gstr2a', [ReportController::class, 'gstr2aReport'])->name('reports.gstr2a');
    Route::get('/reports/gstr2b', [ReportController::class, 'gstr2bReport'])->name('reports.gstr2b');
    Route::get('/reports/hsn-gst', [ReportController::class, 'hsnGstReport'])->name('reports.hsn-gst');
    Route::get('/reports/composition-gst', [ReportController::class, 'compositionGstReport'])->name('reports.composition-gst');
    Route::get('/reports/gst/export', [ReportController::class, 'exportGstReport'])->name('reports.gst.export');
    Route::get('/purchase/reports/gst', [PurchaseController::class, 'gstReport'])->name('purchase.reports.gst');
    Route::get('/purchase/reports/gst/export', [PurchaseController::class, 'exportGstReport'])->name('purchase.reports.gst.export');

    // Dedicated Stock Reports Module Routes
    Route::get('/reports/stock-hub', [ReportController::class, 'stockHub'])->name('reports.stock-hub');

    Route::get('/reports/stock/expiry', [ReportController::class, 'stockExpiryReport'])->name('reports.stock.expiry');
    Route::get('/reports/stock/expiry/export', [ReportController::class, 'exportStockExpiry'])->name('reports.stock.expiry.export');

    Route::get('/reports/stock/non-moving', [ReportController::class, 'nonMovingStockReport'])->name('reports.stock.non-moving');
    Route::get('/reports/stock/non-moving/export', [ReportController::class, 'exportNonMovingStock'])->name('reports.stock.non-moving.export');

    Route::get('/reports/stock/fast-moving', [ReportController::class, 'fastMovingStockReport'])->name('reports.stock.fast-moving');
    Route::get('/reports/stock/fast-moving/export', [ReportController::class, 'exportFastMovingStock'])->name('reports.stock.fast-moving.export');

    Route::get('/reports/stock/available', [ReportController::class, 'availableStockReport'])->name('reports.stock.available');
    Route::get('/reports/stock/available/export', [ReportController::class, 'exportAvailableStock'])->name('reports.stock.available.export');

    Route::get('/reports/stock/audit', [ReportController::class, 'stockAuditReport'])->name('reports.stock-audit');
    Route::get('/reports/stock/audit/export', [ReportController::class, 'exportStockAudit'])->name('reports.stock.audit.export');

    // Cashbook Register Module
    Route::get('/cashbook', [\App\Http\Controllers\CashbookController::class, 'index'])->name('cashbook.index');
    Route::post('/cashbook', [\App\Http\Controllers\CashbookController::class, 'store'])->name('cashbook.store');
    Route::get('/cashbook/export', [\App\Http\Controllers\CashbookController::class, 'export'])->name('cashbook.export');

    // ----------------------------------------------------------------------
    // OUTLET PURCHASE ORDER / STOCK REQUISITION MODULE ROUTES
    // ----------------------------------------------------------------------
    Route::get('/outlet/purchase-orders', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'index'])->name('outlet-po.index');
    Route::get('/outlet/purchase-orders/drafts', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'myDrafts'])->name('outlet-po.my-drafts');
    Route::post('/outlet/purchase-orders/drafts/{id}/delete', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'deleteDraft'])->name('outlet-po.delete-draft');
    Route::post('/outlet/purchase-orders/draft', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'saveDraft'])->name('outlet-po.save-draft');
    Route::post('/outlet/purchase-orders/send', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'sendOrder'])->name('outlet-po.send-order');
    Route::post('/outlet/purchase-orders/clear-draft', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'clearDraft'])->name('outlet-po.clear-draft');
    Route::get('/outlet/my-purchase-orders', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'myOrders'])->name('outlet-po.my-orders');
    Route::get('/purchase-orders/{id}', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'show'])->name('outlet-po.show');
    Route::get('/purchase-orders/{id}/print', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'printOrder'])->name('outlet-po.print');
    Route::get('/purchase-orders/{id}/export', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'exportExcel'])->name('outlet-po.export');
    Route::post('/purchase-orders/{id}/receive', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'receiveStock'])->name('outlet-po.receive');

    // ----------------------------------------------------------------------
    // CONTROLLED STOCK TRANSFERS & IN-TRANSIT LEDGER MODULE ROUTES
    // ----------------------------------------------------------------------
    Route::get('/admin/stock-transfers', [\App\Http\Controllers\Admin\StockTransferController::class, 'index'])->name('admin.stock-transfers.index');
    Route::get('/admin/stock-transfers/create', [\App\Http\Controllers\Admin\StockTransferController::class, 'create'])->name('admin.stock-transfers.create');
    Route::post('/admin/stock-transfers/store', [\App\Http\Controllers\Admin\StockTransferController::class, 'store'])->name('admin.stock-transfers.store');
    Route::get('/admin/stock-transfers/in-transit-report', [\App\Http\Controllers\Admin\StockTransferController::class, 'inTransitReport'])->name('admin.stock-transfers.in-transit-report');
    Route::get('/admin/stock-transfers/api/batches', [\App\Http\Controllers\Admin\StockTransferController::class, 'searchBatchesApi'])->name('admin.stock-transfers.api.batches');
    Route::get('/admin/stock-transfers/{id}', [\App\Http\Controllers\Admin\StockTransferController::class, 'show'])->name('admin.stock-transfers.show');
    Route::post('/admin/stock-transfers/{id}/dispatch', [\App\Http\Controllers\Admin\StockTransferController::class, 'dispatch'])->name('admin.stock-transfers.dispatch');
    Route::post('/admin/stock-transfers/{id}/receive', [\App\Http\Controllers\Admin\StockTransferController::class, 'receive'])->name('admin.stock-transfers.receive');
    Route::post('/admin/stock-transfers/{id}/cancel', [\App\Http\Controllers\Admin\StockTransferController::class, 'cancel'])->name('admin.stock-transfers.cancel');

    // ----------------------------------------------------------------------
    // PHARMACIST INCOMING STOCK & STOCK ACCEPTANCE MODULE ROUTES
    // ----------------------------------------------------------------------
    Route::get('/outlet/incoming-stock', [\App\Http\Controllers\OutletIncomingStockController::class, 'index'])->name('outlet.incoming-stock.index');
    Route::get('/outlet/incoming-stock/{id}', [\App\Http\Controllers\OutletIncomingStockController::class, 'show'])->name('outlet.incoming-stock.show');
    Route::post('/outlet/incoming-stock/{id}/accept', [\App\Http\Controllers\OutletIncomingStockController::class, 'acceptStock'])->name('outlet.incoming-stock.accept');
    Route::post('/outlet/incoming-stock/{id}/customer-hold', [\App\Http\Controllers\OutletIncomingStockController::class, 'reserveCustomerHold'])->name('outlet.incoming-stock.customer-hold');

    // ----------------------------------------------------------------------
    // ADMIN ONLY ROUTES (Restricted from Pharmacist via role:admin middleware)
    // ----------------------------------------------------------------------
    Route::middleware('role:admin')->group(function () {
        // Admin Outlet Purchase Order Management & Fulfillment
        Route::get('/admin/purchase-orders', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'adminIndex'])->name('outlet-po.admin-index');
        Route::post('/purchase-orders/{id}/approve', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'approve'])->name('outlet-po.approve');
        Route::post('/purchase-orders/{id}/reject', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'reject'])->name('outlet-po.reject');
        Route::post('/purchase-orders/{id}/fulfill', [\App\Http\Controllers\OutletPurchaseOrderController::class, 'fulfill'])->name('outlet-po.fulfill');

        // Admin Complete Returns Management Module
        Route::get('/admin/returns', [\App\Http\Controllers\Admin\AdminReturnController::class, 'index'])->name('admin.returns.index');
        Route::get('/admin/returns/stock-loss/create', [\App\Http\Controllers\Admin\AdminReturnController::class, 'createStockLoss'])->name('admin.returns.stock-loss.create');
        Route::post('/admin/returns/stock-loss/store', [\App\Http\Controllers\Admin\AdminReturnController::class, 'storeStockLoss'])->name('admin.returns.stock-loss.store');
        Route::get('/admin/returns/supplier-return/create', [\App\Http\Controllers\Admin\AdminReturnController::class, 'createSupplierReturn'])->name('admin.returns.supplier-return.create');
        Route::post('/admin/returns/supplier-return/store', [\App\Http\Controllers\Admin\AdminReturnController::class, 'storeSupplierReturn'])->name('admin.returns.supplier-return.store');
        Route::get('/admin/returns/export', [\App\Http\Controllers\Admin\AdminReturnController::class, 'exportCsv'])->name('admin.returns.export');
        Route::get('/admin/returns/api/batches', [\App\Http\Controllers\Admin\AdminReturnController::class, 'searchBatchesApi'])->name('admin.returns.api.batches');
        Route::get('/admin/returns/api/purchases', [\App\Http\Controllers\Admin\AdminReturnController::class, 'searchPurchasesApi'])->name('admin.returns.api.purchases');
        Route::get('/admin/returns/{id}', [\App\Http\Controllers\Admin\AdminReturnController::class, 'show'])->name('admin.returns.show');
        Route::post('/admin/returns/{id}/approve', [\App\Http\Controllers\Admin\AdminReturnController::class, 'approve'])->name('admin.returns.approve');
        Route::post('/admin/returns/{id}/reject', [\App\Http\Controllers\Admin\AdminReturnController::class, 'reject'])->name('admin.returns.reject');

        // Admin Central Batch & Pricing Control Workspace
        Route::get('/admin/inventory/batch-pricing', [InventoryController::class, 'batchPricing'])->name('admin.inventory.batch-pricing');
        Route::post('/admin/inventory/batch-pricing/{id}/update', [InventoryController::class, 'updateBatchDiscountPricing'])->name('admin.inventory.batch-pricing.update');
        Route::get('/admin/inventory/batch-pricing/{id}/outlets', [InventoryController::class, 'batchOutletsApi'])->name('admin.inventory.batch-pricing.outlets');
        Route::get('/admin/inventory/batch-pricing/{id}/history', [InventoryController::class, 'batchPriceHistoryApi'])->name('admin.inventory.batch-pricing.history');
        Route::post('/admin/inventory/batch/{id}/deactivate', [InventoryController::class, 'deactivateBatch'])->name('admin.inventory.batch.deactivate');
        Route::post('/admin/inventory/batch/{id}/reactivate', [InventoryController::class, 'reactivateBatch'])->name('admin.inventory.batch.reactivate');
        Route::get('/admin/inventory/batch/{id}/detail', [InventoryController::class, 'batchDetailApi'])->name('admin.inventory.batch.detail');

        // Admin Store-Wise Sales & GST Tax Reporting System
        Route::get('/reports/sales/store-wise', [\App\Http\Controllers\StoreSalesReportController::class, 'storeWiseSales'])->name('reports.sales.store-wise');
        Route::get('/reports/sales/gst-tax', [\App\Http\Controllers\StoreSalesReportController::class, 'salesGstTax'])->name('reports.sales.gst-tax');
        Route::get('/reports/sales/store-performance', [\App\Http\Controllers\StoreSalesReportController::class, 'storePerformance'])->name('reports.sales.store-performance');
        Route::get('/reports/sales/export-csv', [\App\Http\Controllers\StoreSalesReportController::class, 'exportCsv'])->name('reports.sales.export-csv');

        // Admin Dedicated Multi-Outlet GST Reporting Module
        Route::get('/admin/reports/gst', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'index'])->name('admin.reports.gst.index');
        Route::get('/admin/reports/gst/purchase-register', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'purchaseRegister'])->name('admin.reports.gst.purchase-register');
        Route::get('/admin/reports/gst/purchase-bills', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'purchaseBills'])->name('admin.reports.gst.purchase-bills');
        Route::get('/admin/reports/gst/sales-register', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'salesRegister'])->name('admin.reports.gst.sales-register');
        Route::get('/admin/reports/gst/sales-bills', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'salesBills'])->name('admin.reports.gst.sales-bills');
        Route::get('/admin/reports/gst/day-wise', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'dayWise'])->name('admin.reports.gst.day-wise');
        Route::get('/admin/reports/gst/gstr3b', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'gstr3b'])->name('admin.reports.gst.gstr3b');
        Route::get('/admin/reports/gst/gstr1', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'gstr1'])->name('admin.reports.gst.gstr1');
        Route::get('/admin/reports/gst/gstr2a', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'gstr2a'])->name('admin.reports.gst.gstr2a');
        Route::get('/admin/reports/gst/hsn', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'hsn'])->name('admin.reports.gst.hsn');
        Route::get('/admin/reports/gst/composition', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'composition'])->name('admin.reports.gst.composition');
        Route::get('/admin/reports/gst/gstr2b', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'gstr2b'])->name('admin.reports.gst.gstr2b');
        Route::get('/admin/reports/gst/outlet-summary', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'outletSummary'])->name('admin.reports.gst.outlet-summary');
        Route::get('/admin/reports/gst/export', [\App\Http\Controllers\Admin\AdminGstReportController::class, 'exportCsv'])->name('admin.reports.gst.export');

        // Authorized Admin Bill Editing & Audit Log
        Route::get('/billing/{id}/admin-edit', [BillingController::class, 'adminEditForm'])->name('billing.admin-edit');
        Route::post('/billing/{id}/admin-update', [BillingController::class, 'adminUpdateBill'])->name('billing.admin-update');

        // Central Warehouse Procurement Workspace (Step 82)
        Route::get('/admin/central-procurement', [\App\Http\Controllers\Admin\CentralProcurementController::class, 'index'])->name('admin.central_procurement.index');
        Route::post('/admin/central-procurement/create', [\App\Http\Controllers\Admin\CentralProcurementController::class, 'createRun'])->name('admin.central_procurement.create');
        Route::get('/admin/central-procurement/{id}', [\App\Http\Controllers\Admin\CentralProcurementController::class, 'show'])->name('admin.central_procurement.show');
        Route::post('/admin/central-procurement/{id}/approve', [\App\Http\Controllers\Admin\CentralProcurementController::class, 'approve'])->name('admin.central_procurement.approve');
        Route::post('/admin/central-procurement/receive/{purchaseId}', [\App\Http\Controllers\Admin\CentralProcurementController::class, 'receiveStock'])->name('admin.central_procurement.receive');

        // Automated Purchase Order Suggestions Workspace (Step 90)
        Route::get('/admin/procurement-suggestions', [\App\Http\Controllers\Admin\ProcurementSuggestionController::class, 'index'])->name('admin.procurement_suggestions.index');
        Route::post('/admin/procurement-suggestions/generate', [\App\Http\Controllers\Admin\ProcurementSuggestionController::class, 'generate'])->name('admin.procurement_suggestions.generate');
        Route::post('/admin/procurement-suggestions/create-draft-pos', [\App\Http\Controllers\Admin\ProcurementSuggestionController::class, 'createDraftPOs'])->name('admin.procurement_suggestions.create_draft_pos');
        Route::post('/admin/procurement-suggestions/{id}/dismiss', [\App\Http\Controllers\Admin\ProcurementSuggestionController::class, 'dismiss'])->name('admin.procurement_suggestions.dismiss');
        Route::post('/admin/procurement-suggestions/{id}/assign-supplier', [\App\Http\Controllers\Admin\ProcurementSuggestionController::class, 'assignSupplier'])->name('admin.procurement_suggestions.assign_supplier');

        // Communication Center & WhatsApp/SMS Messaging (Step 84)
        Route::get('/admin/communication', [\App\Http\Controllers\Admin\CommunicationCenterController::class, 'index'])->name('admin.communication.index');
        Route::post('/admin/communication/{id}/resend', [\App\Http\Controllers\Admin\CommunicationCenterController::class, 'resend'])->name('admin.communication.resend');
        Route::get('/admin/communication/templates', [\App\Http\Controllers\Admin\CommunicationCenterController::class, 'templates'])->name('admin.communication.templates');
        // Customer Loyalty & Membership System (Step 85)
        Route::get('/admin/loyalty', [\App\Http\Controllers\Admin\LoyaltyCenterController::class, 'index'])->name('admin.loyalty.index');
        Route::post('/admin/loyalty/settings', [\App\Http\Controllers\Admin\LoyaltyCenterController::class, 'updateSettings'])->name('admin.loyalty.settings.update');
        Route::post('/admin/loyalty/tiers', [\App\Http\Controllers\Admin\LoyaltyCenterController::class, 'saveTier'])->name('admin.loyalty.tiers.save');
        Route::post('/admin/loyalty/adjust', [\App\Http\Controllers\Admin\LoyaltyCenterController::class, 'adjustPoints'])->name('admin.loyalty.adjust');
        Route::get('/admin/loyalty/customer/{id}', [\App\Http\Controllers\Admin\LoyaltyCenterController::class, 'getCustomerLoyaltyApi'])->name('admin.loyalty.customer.api');
        Route::get('/billing/api/loyalty/{customerId}', [\App\Http\Controllers\Admin\LoyaltyCenterController::class, 'getCustomerLoyaltyApi'])->name('billing.api.loyalty');

        // Step 86 Franchise Control Center & Governance
        Route::get('/admin/franchise', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'index'])->name('admin.franchise.index');
        Route::post('/admin/franchise', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'store'])->name('admin.franchise.store');
        Route::post('/admin/franchise/{outlet}/status', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'updateStatus'])->name('admin.franchise.status.update');
        Route::post('/admin/franchise/{outlet}/royalty-rule', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'updateRoyaltyRule'])->name('admin.franchise.royalty-rule.update');
        Route::post('/admin/franchise/{outlet}/settlement/calculate', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'calculateSettlement'])->name('admin.franchise.settlement.calculate');
        Route::post('/admin/franchise/settlement/{settlement}/payment', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'recordPayment'])->name('admin.franchise.settlement.payment');
        Route::get('/admin/franchise/{outlet}/ledger', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'ledger'])->name('admin.franchise.ledger');
        Route::post('/admin/franchise/price-rules', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'storePriceRule'])->name('admin.franchise.price-rules.store');
        Route::post('/admin/franchise/territories', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'storeTerritory'])->name('admin.franchise.territories.store');
        Route::post('/admin/franchise/{outlet}/renew', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'renewAgreement'])->name('admin.franchise.renew');
        Route::post('/admin/franchise/settlement/{settlement}/recalculate', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'recalculateSettlement'])->name('admin.franchise.settlement.recalculate');
        Route::get('/admin/franchise/reports', [\App\Http\Controllers\Admin\FranchiseCenterController::class, 'reports'])->name('admin.franchise.reports');

        // Stock Adjustments & Add Batch
        Route::post('/inventory/batch', [InventoryController::class, 'storeBatch'])->name('inventory.store-batch');
        Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock'])->name('inventory.adjust');

        // Purchase Module (Admin Only)
        Route::get('/purchase', [PurchaseController::class, 'index'])->name('purchase.index');
        Route::get('/purchase/history', [PurchaseController::class, 'history'])->name('purchase.history');
        Route::get('/purchase/show/{id}', [PurchaseController::class, 'show'])->name('purchase.show');
        Route::get('/purchase/create', [PurchaseController::class, 'create'])->name('purchase.create');
        Route::get('/admin/purchase-entry', [PurchaseController::class, 'create'])->name('admin.purchase-entry');
        Route::post('/purchase', [PurchaseController::class, 'store'])->name('purchase.store');
        Route::post('/purchase/{id}/post', [PurchaseController::class, 'postPurchase'])->name('purchase.post');
        Route::post('/purchase/{id}/cancel', [PurchaseController::class, 'cancelPurchase'])->name('purchase.cancel');
        Route::get('/purchase/{id}/print', [PurchaseController::class, 'printOrder'])->name('purchase.print');
        Route::get('/purchase/{id}/export', [PurchaseController::class, 'exportExcel'])->name('purchase.export');
        Route::get('/purchase/return', [PurchaseController::class, 'returnIndex'])->name('purchase.return');
        Route::post('/purchase/return', [PurchaseController::class, 'storeReturn'])->name('purchase.store-return');
        Route::get('/purchase/distributors', [PurchaseController::class, 'distributors'])->name('purchase.distributors');
        Route::get('/purchase/distributors/{id}/ledger', [PurchaseController::class, 'distributorLedger'])->name('purchase.distributor-ledger');
        Route::get('/purchase/api/distributors', [PurchaseController::class, 'searchDistributors'])->name('purchase.api.distributors');
        Route::post('/purchase/api/distributors/store', [PurchaseController::class, 'storeDistributor'])->name('purchase.api.distributors.store');
        Route::get('/purchase/api/products', [PurchaseController::class, 'searchProducts'])->name('purchase.api.products');
        Route::post('/purchase/api/products/store', [PurchaseController::class, 'storeProductApi'])->name('purchase.api.products.store');

        // Admin Masters
        Route::get('/masters/products', [MasterController::class, 'products'])->name('masters.products');
        Route::post('/masters/products', [MasterController::class, 'storeProduct'])->name('masters.store-product');
        Route::post('/masters/products/{id}/update', [MasterController::class, 'updateProduct'])->name('masters.update-product');

        Route::get('/masters/companies', [MasterController::class, 'companies'])->name('masters.companies');
        Route::post('/masters/companies', [MasterController::class, 'storeCompany'])->name('masters.store-company');

        Route::get('/masters/suppliers', [MasterController::class, 'suppliers'])->name('masters.suppliers');
        Route::post('/masters/suppliers', [MasterController::class, 'storeSupplier'])->name('masters.store-supplier');

        // User Management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/{id}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');

        // System Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/remove-logo', [SettingController::class, 'removeLogo'])->name('settings.remove-logo');
    });

    // STEP 89 — HOME DELIVERY & RIDER ASSIGNMENT TRACKING MODULE
    // Operational Delivery Routes (Admin, Pharmacist, Store Incharge)
    Route::middleware('role:admin,pharmacist,store_incharge,store incharge')->group(function () {
        Route::get('/deliveries', [\App\Http\Controllers\DeliveryCenterController::class, 'index'])->name('deliveries.index');
        Route::get('/admin/deliveries', [\App\Http\Controllers\DeliveryCenterController::class, 'index'])->name('admin.deliveries.index');
        Route::post('/deliveries/create', [\App\Http\Controllers\DeliveryCenterController::class, 'store'])->name('deliveries.store');
        Route::post('/deliveries/fulfillment/pickup', [\App\Http\Controllers\DeliveryCenterController::class, 'storePickup'])->name('deliveries.fulfillment.pickup');
        Route::post('/deliveries/fulfillment/schedule', [\App\Http\Controllers\DeliveryCenterController::class, 'storeScheduled'])->name('deliveries.fulfillment.schedule');
        Route::post('/deliveries/{id}/assign', [\App\Http\Controllers\DeliveryCenterController::class, 'assignRider'])->name('deliveries.assign');
        Route::post('/deliveries/{id}/status', [\App\Http\Controllers\DeliveryCenterController::class, 'updateStatus'])->name('deliveries.status');
        Route::post('/deliveries/{id}/pickup-collected', [\App\Http\Controllers\DeliveryCenterController::class, 'markPickupCollected'])->name('deliveries.pickup-collected');
        Route::get('/deliveries/{id}/show', [\App\Http\Controllers\DeliveryCenterController::class, 'show'])->name('deliveries.show');

        Route::get('/deliveries/riders', [\App\Http\Controllers\RiderManagementController::class, 'index'])->name('deliveries.riders');
        Route::post('/deliveries/riders', [\App\Http\Controllers\RiderManagementController::class, 'store'])->name('deliveries.riders.store');
        Route::post('/deliveries/riders/{id}', [\App\Http\Controllers\RiderManagementController::class, 'update'])->name('deliveries.riders.update');
        Route::post('/deliveries/riders/{id}/toggle', [\App\Http\Controllers\RiderManagementController::class, 'toggleStatus'])->name('deliveries.riders.toggle');

        Route::get('/deliveries/reports', [\App\Http\Controllers\DeliveryReportController::class, 'index'])->name('deliveries.reports');

        // Step 91: Customer Segmentation Admin Workspace & Actions
        Route::get('/admin/customer-segmentation', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'index'])->name('admin.customer-segmentation.index');
        Route::post('/admin/customer-segmentation/groups', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'storeGroup'])->name('admin.customer-segmentation.groups.store');
        Route::post('/admin/customer-segmentation/groups/{id}', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'updateGroup'])->name('admin.customer-segmentation.groups.update');
        Route::post('/admin/customer-segmentation/tags', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'storeTag'])->name('admin.customer-segmentation.tags.store');
        Route::post('/admin/customer-segmentation/tags/{id}', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'updateTag'])->name('admin.customer-segmentation.tags.update');
        Route::post('/admin/customer-segmentation/assign-group/{customerId}', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'assignGroup'])->name('admin.customer-segmentation.assign-group');
        Route::post('/admin/customer-segmentation/attach-tag/{customerId}', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'attachTag'])->name('admin.customer-segmentation.attach-tag');
        Route::post('/admin/customer-segmentation/detach-tag/{customerId}/{tagId}', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'detachTag'])->name('admin.customer-segmentation.detach-tag');
        Route::get('/admin/customer-segmentation/members/{type}/{id}', [\App\Http\Controllers\Admin\CustomerSegmentationController::class, 'getMembers'])->name('admin.customer-segmentation.members');

        // Step 93: Admin / Pharmacist Online Order Center Workspace
        Route::get('/admin/orders', [\App\Http\Controllers\Admin\AdminOnlineOrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/admin/orders/{id}/json', [\App\Http\Controllers\Admin\AdminOnlineOrderController::class, 'showJson'])->name('admin.orders.show-json');
        Route::post('/admin/orders/{id}/approve', [\App\Http\Controllers\Admin\AdminOnlineOrderController::class, 'approve'])->name('admin.orders.approve');
        Route::post('/admin/orders/{id}/cancel', [\App\Http\Controllers\Admin\AdminOnlineOrderController::class, 'cancel'])->name('admin.orders.cancel');
    });

    // Dedicated Rider Mobile Workspace Routes
    Route::middleware('role:rider,admin')->group(function () {
        Route::get('/rider/deliveries', [\App\Http\Controllers\RiderWorkspaceController::class, 'index'])->name('rider.deliveries');
        Route::post('/rider/deliveries/{id}/start', [\App\Http\Controllers\RiderWorkspaceController::class, 'startDelivery'])->name('rider.deliveries.start');
        Route::post('/rider/deliveries/{id}/delivered', [\App\Http\Controllers\RiderWorkspaceController::class, 'markDelivered'])->name('rider.deliveries.delivered');
        Route::post('/rider/deliveries/{id}/failed', [\App\Http\Controllers\RiderWorkspaceController::class, 'markFailed'])->name('rider.deliveries.failed');
    });

});

// Step 93: Customer Online Ordering Storefront Routes (Public / Customer Access)
Route::get('/shop', [\App\Http\Controllers\StorefrontController::class, 'shop'])->name('storefront.shop');
Route::get('/shop/product/{id}', [\App\Http\Controllers\StorefrontController::class, 'productDetail'])->name('storefront.product');
Route::get('/cart', [\App\Http\Controllers\StorefrontController::class, 'cart'])->name('storefront.cart');
Route::post('/cart/add', [\App\Http\Controllers\StorefrontController::class, 'addToCart'])->name('storefront.cart.add');
Route::get('/checkout', [\App\Http\Controllers\StorefrontController::class, 'checkout'])->name('storefront.checkout');
Route::post('/checkout/place-order', [\App\Http\Controllers\StorefrontController::class, 'placeOrder'])->name('storefront.checkout.place-order');
Route::get('/orders', [\App\Http\Controllers\StorefrontController::class, 'orders'])->name('storefront.orders');
Route::get('/orders/{id}', [\App\Http\Controllers\StorefrontController::class, 'showOrder'])->name('storefront.orders.show');

// Step 93: Customer REST API Endpoints (Public / Customer Access)
Route::get('/api/v1/customer/catalogue', [\App\Http\Controllers\Api\CustomerApiController::class, 'catalogue']);
Route::get('/api/v1/customer/catalogue/{id}', [\App\Http\Controllers\Api\CustomerApiController::class, 'productDetail']);
Route::get('/api/v1/customer/cart', [\App\Http\Controllers\Api\CustomerApiController::class, 'cart']);
Route::post('/api/v1/customer/cart/add', [\App\Http\Controllers\Api\CustomerApiController::class, 'addToCart']);
Route::post('/api/v1/customer/checkout', [\App\Http\Controllers\Api\CustomerApiController::class, 'placeOrder']);
Route::get('/api/v1/customer/orders', [\App\Http\Controllers\Api\CustomerApiController::class, 'orders']);
Route::get('/api/v1/customer/orders/{id}', [\App\Http\Controllers\Api\CustomerApiController::class, 'showOrder']);

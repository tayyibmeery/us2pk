<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserDashboardController;
use App\Http\Controllers\Api\Admin\{
    AccountController,
    DashboardController,
    UserController,
    ShipmentController,
    ConsolidationController,
    WeightDiscountController,
    StatisticsController,
    InvoiceController,
    DebtorController,
    CityController,
    InternationalCourierController,
    LocalCourierController,
    JournalController,
    LedgerController,
    PaymentMethodController,
    ProfitLossController,
    ShipmentPaymentController,
    ShipmentStatusController,
    SiteController,
    TrialBalanceController,
    VoucherController,
    WarehouseController,
    HeroSlideController,
    AboutSectionController,
    ServiceController,
    TestimonialController,
    TeamMemberController,
    PricingPlanController,
    FaqController,
    BlogPostController,
    WhyUsSectionController,
    ContactSectionController,
    FooterSectionController,
    LandingSettingController,
    StatController,
    QuoteRequestController,
    ProhibitedItemController,
    OwnerController
};

use App\Http\Controllers\Api\Public\LandingController;
use App\Http\Controllers\Api\Public\LandingSettingPublicController;
use App\Http\Controllers\Api\Public\QuoteController;
use App\Http\Controllers\CityPublicController;

// ============================================================
// PUBLIC ROUTES
// ============================================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/public/cities', [CityPublicController::class, 'index']);

Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['auth:sanctum', 'signed'])
    ->name('verification.verify');

// ✅ Public quote request endpoint — DISTINCT from admin quote-requests
Route::post('/public/quotes', [QuoteController::class, 'store']);

// ============================================================
// LANDING PAGE PUBLIC ROUTES - DATA
// ============================================================
Route::prefix('landing')->group(function () {
    Route::get('/', [LandingController::class, 'index']);
    Route::get('/section/{type}', [LandingController::class, 'getSection']);
    Route::get('/hero', [LandingController::class, 'getHero']);
    Route::get('/services', [LandingController::class, 'getServices']);
    Route::get('/testimonials', [LandingController::class, 'getTestimonials']);
    Route::get('/team', [LandingController::class, 'getTeam']);
    Route::get('/pricing', [LandingController::class, 'getPricing']);
    Route::get('/about', [LandingController::class, 'getAbout']);
    Route::get('/faq', [LandingController::class, 'getFaq']);
    Route::get('/whyus', [LandingController::class, 'getWhyUs']);
    Route::get('/blog', [LandingController::class, 'getBlog']);
    Route::get('/contact', [LandingController::class, 'getContact']);
    Route::get('/footer', [LandingController::class, 'getFooter']);
    Route::get('/stats', [LandingController::class, 'getStats']);
    Route::get('/prohibited-items', [LandingController::class, 'getProhibitedItems']);
});

// ============================================================
// LANDING PAGE PUBLIC ROUTES - SETTINGS
// ============================================================
Route::prefix('landing-settings')->group(function () {
    Route::get('/', [LandingSettingPublicController::class, 'index']);
});

// ============================================================
// AUTHENTICATED ROUTES
// ============================================================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});

// ============================================================
// USER ROUTES
// ============================================================
Route::middleware(['auth:sanctum', 'verified'])->prefix('user')->group(function () {
    Route::get('/profile', [UserDashboardController::class, 'profile']);
    Route::put('/profile', [UserDashboardController::class, 'updateProfile']);
    Route::put('/avatar', [UserDashboardController::class, 'updateAvatar']);
    Route::post('/change-password', [UserDashboardController::class, 'changePassword']);
    Route::get('/dashboard/stats', [UserDashboardController::class, 'dashboardStats']);
    Route::get('/shipments', [UserDashboardController::class, 'shipments']);
    Route::get('/shipments/{id}', [UserDashboardController::class, 'shipmentDetails']);
    Route::get('/track/{trackingNumber}', [UserDashboardController::class, 'trackShipment']);
    Route::get('/prohibited-items', [UserDashboardController::class, 'prohibitedItems']);
});

// ============================================================
// ADMIN ROUTES
// ============================================================
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // ============================================================
    // USERS  — /users/search MUST come before /users/{user}
    // ============================================================
    Route::get('/users/search', [ShipmentController::class, 'searchUsers']);   // ✅ registered FIRST
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::post('/users/{user}/status', [UserController::class, 'updateStatus']);

    // ============================================================
    // SHIPMENTS
    // ============================================================
    Route::get('/shipments/generate-shipment-code', [ShipmentController::class, 'generateShipmentCode']);
    Route::get('/shipments/fetch-customer', [ShipmentController::class, 'fetchCustomer']);
    Route::post('/shipments/bulk-status', [ShipmentController::class, 'updateBulkStatus']);

    // ✅ Resync & diagnostics — MUST come before apiResource so /shipments/resync-all isn't swallowed
    Route::post('/shipments/resync-all', [ShipmentController::class, 'resyncAll']);
    Route::post('/shipments/{shipment}/resync', [ShipmentController::class, 'resyncVouchers']);
    Route::get('/shipments/{shipment}/diagnostics', [ShipmentController::class, 'diagnostics']);

    Route::post('/shipments/{shipment}/status', [ShipmentController::class, 'updateStatus']);
    Route::post('/shipments/{id}/restore', [ShipmentController::class, 'restore']);
    Route::apiResource('shipments', ShipmentController::class);
    
    // Shipment Payments
    Route::prefix('shipments/{shipment}')->group(function () {
        Route::get('payments', [ShipmentPaymentController::class, 'index']);
        Route::post('payments', [ShipmentPaymentController::class, 'store']);
    });
    Route::prefix('shipment-payments')->group(function () {
        Route::get('{payment}', [ShipmentPaymentController::class, 'show']);
        Route::put('{payment}', [ShipmentPaymentController::class, 'update']);
        Route::delete('{payment}', [ShipmentPaymentController::class, 'destroy']);
    });

    // ============================================================
    // CONSOLIDATIONS
    // ============================================================
    Route::get('consolidations/shipmentsJson', [ConsolidationController::class, 'shipmentsJson']);
    Route::get('consolidations/shipment', [ConsolidationController::class, 'shipmentDetails']);
    Route::apiResource('consolidations', ConsolidationController::class);

    // ============================================================
    // STATISTICS
    // ============================================================
    Route::get('statistics/top-cities', [StatisticsController::class, 'topCities']);
    Route::get('statistics/active-users', [StatisticsController::class, 'activeUsers']);
    Route::get('statistics/city-wise-business', [StatisticsController::class, 'cityWiseBusiness']);
    Route::get('statistics/shipments', [StatisticsController::class, 'shipmentsStats']);
    Route::get('statistics/delivery-time', [StatisticsController::class, 'deliveryTime']);
    Route::get('statistics/debtors-balance', [StatisticsController::class, 'debtorsBalance']);

    // ============================================================
    // FINANCIAL - ACCOUNTS  (single canonical block — no duplicates)
    // ============================================================
    Route::post('accounts/transfer', [AccountController::class, 'transfer']); // ✅ BEFORE apiResource so /accounts/transfer never gets shadowed
    Route::post('accounts/{account}/toggle-status', [AccountController::class, 'toggleStatus']);
    Route::apiResource('accounts', AccountController::class);

    // ============================================================
    // FINANCIAL - VOUCHERS
    // ============================================================
    Route::get('/vouchers/by-number/{voucher_no}', [VoucherController::class, 'showByNumber']);
    Route::post('vouchers/{voucher}/approve', [VoucherController::class, 'approve']);
    Route::post('vouchers/{id}/restore', [VoucherController::class, 'restore']);
    Route::apiResource('vouchers', VoucherController::class);

    // ============================================================
    // FINANCIAL - REPORTS
    // ============================================================
    Route::get('journal', [JournalController::class, 'index']);
    Route::get('/ledger', [LedgerController::class, 'index']);
    Route::get('trial-balance', [TrialBalanceController::class, 'index']);

    // ============================================================
    // FINANCIAL - P&L
    // ============================================================
    Route::prefix('pandl')->group(function () {
        Route::get('since-inception', [ProfitLossController::class, 'sinceInception']);
        Route::get('yearly', [ProfitLossController::class, 'yearly']);
        Route::get('quarterly', [ProfitLossController::class, 'quarterly']);
        Route::get('monthly', [ProfitLossController::class, 'monthly']);
        Route::get('balance-sheet', [ProfitLossController::class, 'balanceSheet']);
        Route::get('balance-sheet/today', [ProfitLossController::class, 'balanceSheetToday']);
        Route::get('balance-sheet/yearly', [ProfitLossController::class, 'balanceSheetYearly']);
    });

    // ============================================================
    // FINANCIAL - INVOICES
    // ============================================================
    Route::get('invoice-users', [InvoiceController::class, 'users']);
    Route::get('users/{user}/cod-shipments', [InvoiceController::class, 'userCodShipments']);
    Route::post('shipments/{shipment}/invoice', [InvoiceController::class, 'storeFromShipment']);

    Route::prefix('invoices')->group(function () {
        Route::get('/stats', [InvoiceController::class, 'stats']);
        Route::post('/{invoice}/mark-as-paid', [InvoiceController::class, 'markAsPaid']);
        Route::post('/{invoice}/cancel', [InvoiceController::class, 'cancel']);
        Route::get('/{invoice}/download', [InvoiceController::class, 'download']);
        Route::get('/{invoice}/print', [InvoiceController::class, 'print']);
        Route::get('/', [InvoiceController::class, 'index']);
        Route::post('/', [InvoiceController::class, 'store']);
        Route::get('/{invoice}', [InvoiceController::class, 'show']);
        Route::put('/{invoice}', [InvoiceController::class, 'update']);
        Route::delete('/{invoice}', [InvoiceController::class, 'destroy']);
    });

    // ============================================================
    // FINANCIAL - DEBTORS
    // ============================================================
    Route::get('debtors/stats', [DebtorController::class, 'stats']);
    Route::get('debtors/export', [DebtorController::class, 'export']);
    Route::post('debtors/sync', [DebtorController::class, 'syncFromInvoices']);
    Route::post('debtors/{id}/payment', [DebtorController::class, 'recordPayment']);
    Route::get('debtors', [DebtorController::class, 'index']);
    Route::get('debtors/{id}', [DebtorController::class, 'show']);

    // ============================================================
    // LOOKUP TABLES
    // ============================================================
    Route::apiResource('cities', CityController::class);
    Route::apiResource('warehouses', WarehouseController::class);
    Route::apiResource('international-couriers', InternationalCourierController::class);
    Route::apiResource('local-couriers', LocalCourierController::class);
    Route::apiResource('payment-methods', PaymentMethodController::class);
    Route::apiResource('sites', SiteController::class);
    Route::apiResource('shipment-statuses', ShipmentStatusController::class);
    Route::apiResource('weight-discounts', WeightDiscountController::class);

    // ============================================================
    // OWNERS
    // ============================================================
    Route::post('owners/distribute-profit', [OwnerController::class, 'distributeProfit']);  // ✅ BEFORE {owner}
    Route::get('owners/{owner}/transactions', [OwnerController::class, 'transactions']);
    Route::post('owners/{owner}/transactions', [OwnerController::class, 'storeTransaction']);
    Route::apiResource('owners', OwnerController::class);

    // ============================================================
    // APP SETTINGS
    // ============================================================
    Route::get('/settings', [\App\Http\Controllers\Api\Admin\AppSettingController::class, 'index']);
    Route::put('/settings', [\App\Http\Controllers\Api\Admin\AppSettingController::class, 'update']);

    // ============================================================
    // LANDING PAGES - 14 MODULES
    // ============================================================
    Route::prefix('hero-slides')->group(function () {
        Route::post('/reorder', [HeroSlideController::class, 'reorder']);
        Route::post('/bulk-status', [HeroSlideController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [HeroSlideController::class, 'bulkDelete']);
        Route::get('/', [HeroSlideController::class, 'index']);
        Route::post('/', [HeroSlideController::class, 'store']);
        Route::get('/{heroSlide}', [HeroSlideController::class, 'show']);
        Route::put('/{heroSlide}', [HeroSlideController::class, 'update']);
        Route::delete('/{heroSlide}', [HeroSlideController::class, 'destroy']);
    });

    Route::prefix('about-sections')->group(function () {
        Route::delete('/bulk-delete', [AboutSectionController::class, 'bulkDelete']);
        Route::get('/', [AboutSectionController::class, 'index']);
        Route::post('/', [AboutSectionController::class, 'store']);
        Route::get('/{aboutSection}', [AboutSectionController::class, 'show']);
        Route::put('/{aboutSection}', [AboutSectionController::class, 'update']);
        Route::delete('/{aboutSection}', [AboutSectionController::class, 'destroy']);
    });

    Route::prefix('services')->group(function () {
        Route::post('/reorder', [ServiceController::class, 'reorder']);
        Route::post('/bulk-status', [ServiceController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [ServiceController::class, 'bulkDelete']);
        Route::get('/', [ServiceController::class, 'index']);
        Route::post('/', [ServiceController::class, 'store']);
        Route::get('/{service}', [ServiceController::class, 'show']);
        Route::put('/{service}', [ServiceController::class, 'update']);
        Route::delete('/{service}', [ServiceController::class, 'destroy']);
    });

    Route::prefix('testimonials')->group(function () {
        Route::post('/reorder', [TestimonialController::class, 'reorder']);
        Route::post('/bulk-status', [TestimonialController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [TestimonialController::class, 'bulkDelete']);
        Route::get('/', [TestimonialController::class, 'index']);
        Route::post('/', [TestimonialController::class, 'store']);
        Route::get('/{testimonial}', [TestimonialController::class, 'show']);
        Route::put('/{testimonial}', [TestimonialController::class, 'update']);
        Route::delete('/{testimonial}', [TestimonialController::class, 'destroy']);
    });

    Route::prefix('team-members')->group(function () {
        Route::post('/reorder', [TeamMemberController::class, 'reorder']);
        Route::post('/bulk-status', [TeamMemberController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [TeamMemberController::class, 'bulkDelete']);
        Route::get('/', [TeamMemberController::class, 'index']);
        Route::post('/', [TeamMemberController::class, 'store']);
        Route::get('/{teamMember}', [TeamMemberController::class, 'show']);
        Route::put('/{teamMember}', [TeamMemberController::class, 'update']);
        Route::delete('/{teamMember}', [TeamMemberController::class, 'destroy']);
    });

    Route::prefix('pricing-plans')->group(function () {
        Route::post('/reorder', [PricingPlanController::class, 'reorder']);
        Route::post('/bulk-status', [PricingPlanController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [PricingPlanController::class, 'bulkDelete']);
        Route::get('/', [PricingPlanController::class, 'index']);
        Route::post('/', [PricingPlanController::class, 'store']);
        Route::get('/{pricingPlan}', [PricingPlanController::class, 'show']);
        Route::put('/{pricingPlan}', [PricingPlanController::class, 'update']);
        Route::delete('/{pricingPlan}', [PricingPlanController::class, 'destroy']);
    });

    Route::prefix('faqs')->group(function () {
        Route::post('/reorder', [FaqController::class, 'reorder']);
        Route::post('/bulk-status', [FaqController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [FaqController::class, 'bulkDelete']);
        Route::get('/', [FaqController::class, 'index']);
        Route::post('/', [FaqController::class, 'store']);
        Route::get('/{faq}', [FaqController::class, 'show']);
        Route::put('/{faq}', [FaqController::class, 'update']);
        Route::delete('/{faq}', [FaqController::class, 'destroy']);
    });

    Route::prefix('blog-posts')->group(function () {
        Route::post('/bulk-status', [BlogPostController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [BlogPostController::class, 'bulkDelete']);
        Route::get('/', [BlogPostController::class, 'index']);
        Route::post('/', [BlogPostController::class, 'store']);
        Route::get('/{blogPost}', [BlogPostController::class, 'show']);
        Route::put('/{blogPost}', [BlogPostController::class, 'update']);
        Route::delete('/{blogPost}', [BlogPostController::class, 'destroy']);
    });

    Route::prefix('why-us-sections')->group(function () {
        Route::get('/', [WhyUsSectionController::class, 'index']);
        Route::post('/', [WhyUsSectionController::class, 'store']);
        Route::get('/{whyUsSection}', [WhyUsSectionController::class, 'show']);
        Route::put('/{whyUsSection}', [WhyUsSectionController::class, 'update']);
        Route::delete('/{whyUsSection}', [WhyUsSectionController::class, 'destroy']);
    });

    Route::prefix('contact-sections')->group(function () {
        Route::get('/', [ContactSectionController::class, 'index']);
        Route::post('/', [ContactSectionController::class, 'store']);
        Route::get('/{contactSection}', [ContactSectionController::class, 'show']);
        Route::put('/{contactSection}', [ContactSectionController::class, 'update']);
        Route::delete('/{contactSection}', [ContactSectionController::class, 'destroy']);
    });

    Route::prefix('footer-sections')->group(function () {
        Route::get('/', [FooterSectionController::class, 'index']);
        Route::post('/', [FooterSectionController::class, 'store']);
        Route::get('/{footerSection}', [FooterSectionController::class, 'show']);
        Route::put('/{footerSection}', [FooterSectionController::class, 'update']);
        Route::delete('/{footerSection}', [FooterSectionController::class, 'destroy']);
    });

    Route::prefix('stats')->group(function () {
        Route::get('/', [StatController::class, 'index']);
        Route::post('/', [StatController::class, 'store']);
        Route::get('/{stat}', [StatController::class, 'show']);
        Route::put('/{stat}', [StatController::class, 'update']);
        Route::delete('/{stat}', [StatController::class, 'destroy']);
    });

    Route::prefix('quote-requests')->group(function () {
        Route::get('/stats', [QuoteRequestController::class, 'stats']);
        Route::get('/export', [QuoteRequestController::class, 'export']);
        Route::post('/{quoteRequest}/update-status', [QuoteRequestController::class, 'updateStatus']);
        Route::delete('/bulk-delete', [QuoteRequestController::class, 'bulkDelete']);
        Route::get('/', [QuoteRequestController::class, 'index']);
        Route::get('/{quoteRequest}', [QuoteRequestController::class, 'show']);
        Route::delete('/{quoteRequest}', [QuoteRequestController::class, 'destroy']);
    });

    Route::prefix('prohibited-items')->group(function () {
        Route::get('/categories', [ProhibitedItemController::class, 'getCategories']);
        Route::get('/severity-options', [ProhibitedItemController::class, 'getSeverityOptions']);
        Route::get('/export', [ProhibitedItemController::class, 'export']);
        Route::post('/reorder', [ProhibitedItemController::class, 'reorder']);
        Route::post('/bulk-status', [ProhibitedItemController::class, 'bulkStatus']);
        Route::delete('/bulk-delete', [ProhibitedItemController::class, 'bulkDelete']);
        Route::get('/', [ProhibitedItemController::class, 'index']);
        Route::post('/', [ProhibitedItemController::class, 'store']);
        Route::get('/{prohibitedItem}', [ProhibitedItemController::class, 'show']);
        Route::put('/{prohibitedItem}', [ProhibitedItemController::class, 'update']);
        Route::delete('/{prohibitedItem}', [ProhibitedItemController::class, 'destroy']);
    });

    // ============================================================
    // LANDING SETTINGS
    // ============================================================
    Route::prefix('landing-settings')->group(function () {
        Route::post('/bulk-update', [LandingSettingController::class, 'bulkUpdate']);
        Route::post('/reset', [LandingSettingController::class, 'reset']);
        Route::get('/', [LandingSettingController::class, 'index']);
        Route::get('/{landingSetting}', [LandingSettingController::class, 'show']);
        Route::put('/{landingSetting}', [LandingSettingController::class, 'update']);
    });
});

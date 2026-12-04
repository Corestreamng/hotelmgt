<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\CmsController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FrontDeskController;
use App\Http\Controllers\Api\V1\GuestPortalController;
use App\Http\Controllers\Api\V1\ManagementController;
use App\Http\Controllers\Api\V1\OperationsController;
use App\Http\Controllers\Api\V1\PublicHotelController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    // Public hotel showcase & direct online booking
    Route::prefix('public')->group(function () {
        Route::get('/overview', [PublicHotelController::class, 'overview']);
        Route::get('/room-types', [PublicHotelController::class, 'roomTypes']);
        Route::get('/availability', [PublicHotelController::class, 'availability']);
        Route::post('/bookings', [PublicHotelController::class, 'createBooking']);
        Route::post('/bookings/{uuid}/pay', [PublicHotelController::class, 'payBooking'])->middleware('throttle:payments');
        Route::post('/bookings/lookup', [PublicHotelController::class, 'lookupBooking']);
        Route::post('/kiosk/lookup', [PublicHotelController::class, 'kioskLookup']);
        Route::post('/kiosk/check-in', [PublicHotelController::class, 'kioskCheckIn']);
        Route::post('/services', [PublicHotelController::class, 'bookPublicService']);
        Route::get('/bookings/{uuid}/calendar.ics', [PublicHotelController::class, 'downloadCalendarIcs']);
        Route::get('/bookings/{bookingUuid}/receipts/{receiptUuid}/pdf', [PublicHotelController::class, 'downloadReceiptPdf']);
        Route::get('/media/{uuid}', [PublicHotelController::class, 'streamMedia']);
    });

    // Payment gateway webhooks
    Route::post('/webhooks/payments/{driver}', [BillingController::class, 'webhook']);

    // Authentication
    Route::prefix('auth')->middleware('throttle:auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
    });

    // Authenticated endpoints across portals
    Route::middleware(['auth:sanctum', 'session.active'])->group(function () {
        Route::prefix('auth')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::patch('/preferences', [AuthController::class, 'updatePreferences']);
            Route::post('/2fa/setup', [AuthController::class, 'setupTwoFactor']);
            Route::post('/2fa/confirm', [AuthController::class, 'confirmTwoFactor']);
            Route::delete('/2fa', [AuthController::class, 'disableTwoFactor']);
            Route::get('/gdpr/export', [AuthController::class, 'exportGdprData']);
            Route::delete('/gdpr/account', [AuthController::class, 'deleteAccount']);
        });

        // Unified role-aware property command dashboard & notifications centre
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/notifications', [OperationsController::class, 'notifications']);
        Route::post('/notifications/{uuid}/read', [OperationsController::class, 'markNotificationRead']);

        // Guest portal
        Route::prefix('guest')->group(function () {
            Route::get('/dashboard', [GuestPortalController::class, 'dashboard']);
            Route::get('/stays/{uuid}', [GuestPortalController::class, 'showStay']);
            Route::post('/stays/{uuid}/digital-checkin', [GuestPortalController::class, 'digitalCheckIn']);
            Route::post('/stays/{uuid}/pay', [GuestPortalController::class, 'payFolio'])->middleware('throttle:payments');
            Route::post('/stays/{uuid}/orders', [GuestPortalController::class, 'placeOrder']);
            Route::post('/stays/{uuid}/services', [GuestPortalController::class, 'bookService']);
            Route::post('/stays/{uuid}/housekeeping', [GuestPortalController::class, 'requestHousekeeping']);
            Route::post('/stays/{uuid}/maintenance', [GuestPortalController::class, 'reportMaintenance']);
            Route::post('/stays/{uuid}/concierge', [GuestPortalController::class, 'sendConciergeMessage']);
            Route::post('/stays/{uuid}/concierge/read', [GuestPortalController::class, 'markConciergeRead']);
            Route::post('/stays/{uuid}/review', [GuestPortalController::class, 'submitReview']);
        });

        // Staff global command palette search
        Route::get('/staff/search', [FrontDeskController::class, 'commandSearch']);

        // Front desk & reservations
        Route::prefix('front-desk')->group(function () {
            Route::get('/workspace', [FrontDeskController::class, 'workspace']);
            Route::post('/walk-in', [FrontDeskController::class, 'createWalkIn']);
            Route::post('/bookings/{uuid}/check-in', [FrontDeskController::class, 'checkIn']);
            Route::post('/bookings/{uuid}/move-room', [FrontDeskController::class, 'moveRoom']);
            Route::post('/bookings/{uuid}/extend', [FrontDeskController::class, 'extendStay']);
            Route::post('/bookings/{uuid}/check-out', [FrontDeskController::class, 'checkOut']);
            Route::post('/bookings/{uuid}/cancel', [FrontDeskController::class, 'cancel']);
            Route::post('/bookings/{uuid}/no-show', [FrontDeskController::class, 'noShow']);
            Route::post('/bookings/{uuid}/rate-override', [FrontDeskController::class, 'overrideRate']);
            Route::post('/bookings/{uuid}/concierge', [FrontDeskController::class, 'replyConcierge']);
            Route::post('/bookings/{uuid}/concierge/read', [FrontDeskController::class, 'markConciergeRead']);
            Route::get('/guests', [FrontDeskController::class, 'guests']);
            Route::patch('/guests/{uuid}', [FrontDeskController::class, 'updateGuest']);
            Route::get('/guests/{uuid}/id-document', [FrontDeskController::class, 'downloadGuestIdDocument']);
            Route::post('/group-blocks', [FrontDeskController::class, 'createGroupBlock']);
            Route::post('/group-blocks/{uuid}/pickup', [FrontDeskController::class, 'pickupGroupBlock']);
            Route::post('/waitlist', [FrontDeskController::class, 'createWaitlist']);
            Route::patch('/waitlist/{uuid}', [FrontDeskController::class, 'updateWaitlist']);
            Route::post('/bookings/{uuid}/issue-key', [FrontDeskController::class, 'issueDigitalKey']);
        });

        // Billing, folios, cashless payments & receipts
        Route::prefix('billing')->group(function () {
            Route::get('/folios/{uuid}', [BillingController::class, 'showFolio']);
            Route::post('/folios/{uuid}/charges', [BillingController::class, 'addCharge']);
            Route::post('/folios/{uuid}/discount', [BillingController::class, 'applyDiscount']);
            Route::post('/folios/{uuid}/items/{itemUuid}/void', [BillingController::class, 'voidItem']);
            Route::post('/folios/{uuid}/split', [BillingController::class, 'splitFolio']);
            Route::post('/folios/{uuid}/pay', [BillingController::class, 'initiatePayment'])->middleware('throttle:payments');
            Route::get('/transfers', [BillingController::class, 'pendingTransfers']);
            Route::post('/payments/{uuid}/verify-transfer', [BillingController::class, 'verifyTransfer']);
            Route::post('/payments/{uuid}/refund', [BillingController::class, 'refundPayment']);
            Route::get('/receipts/{uuid}/pdf', [BillingController::class, 'downloadReceiptPdf']);
        });

        // Operations: housekeeping, maintenance, dining, spa/events, inventory, shifts
        Route::prefix('operations')->group(function () {
            Route::get('/housekeeping', [OperationsController::class, 'housekeepingBoard']);
            Route::post('/housekeeping', [OperationsController::class, 'createHousekeepingTask']);
            Route::post('/housekeeping/generate-daily', [OperationsController::class, 'generateDailyHousekeepingTasks']);
            Route::post('/housekeeping/minibar-charge', [OperationsController::class, 'postMinibarCharge']);
            Route::patch('/housekeeping/{uuid}', [OperationsController::class, 'updateHousekeepingTask']);
            Route::patch('/rooms/{uuid}/status', [OperationsController::class, 'updateRoomStatus']);
            Route::post('/lost-and-found', [OperationsController::class, 'createLostAndFound']);
            Route::patch('/lost-and-found/{uuid}', [OperationsController::class, 'updateLostAndFound']);

            Route::get('/maintenance', [OperationsController::class, 'maintenanceTickets']);
            Route::post('/maintenance', [OperationsController::class, 'createMaintenanceTicket']);
            Route::patch('/maintenance/{uuid}', [OperationsController::class, 'updateMaintenanceTicket']);
            Route::get('/assets', [OperationsController::class, 'assetsIndex']);
            Route::post('/assets', [OperationsController::class, 'createAsset']);
            Route::patch('/assets/{uuid}', [OperationsController::class, 'updateAsset']);
            Route::get('/sustainability', [OperationsController::class, 'sustainabilityIndex']);
            Route::post('/sustainability', [OperationsController::class, 'logSustainability']);

            Route::get('/concierge-logistics', [OperationsController::class, 'conciergeLogisticsIndex']);
            Route::post('/concierge-logistics', [OperationsController::class, 'createConciergeService']);
            Route::patch('/concierge-logistics/{uuid}', [OperationsController::class, 'updateConciergeService']);

            Route::get('/dining', [OperationsController::class, 'restaurantQueue']);
            Route::post('/dining/orders', [OperationsController::class, 'createOrder']);
            Route::patch('/dining/orders/{uuid}/status', [OperationsController::class, 'updateOrderStatus']);

            Route::get('/services', [OperationsController::class, 'serviceBookings']);
            Route::post('/services', [OperationsController::class, 'createServiceBooking']);
            Route::patch('/services/{uuid}', [OperationsController::class, 'updateServiceBooking']);

            Route::get('/inventory', [OperationsController::class, 'inventoryIndex']);
            Route::post('/inventory/{uuid}/adjust', [OperationsController::class, 'adjustInventory']);
            Route::post('/purchase-orders', [OperationsController::class, 'createPurchaseOrder']);
            Route::post('/purchase-orders/{uuid}/receive', [OperationsController::class, 'receivePurchaseOrder']);
            Route::post('/suppliers', [OperationsController::class, 'createSupplier']);
            Route::patch('/suppliers/{uuid}', [OperationsController::class, 'updateSupplier']);

            Route::get('/shifts', [OperationsController::class, 'shifts']);
            Route::post('/shifts', [OperationsController::class, 'createShift']);
            Route::patch('/shifts/{uuid}', [OperationsController::class, 'updateShift']);
        });

        // Management & finance
        Route::prefix('management')->group(function () {
            Route::get('/dashboard', [ManagementController::class, 'dashboard']);
            Route::post('/night-audits', [ManagementController::class, 'runNightAudit']);
            Route::patch('/reviews/{uuid}', [ManagementController::class, 'moderateReview']);
            Route::post('/competitor-rates', [ManagementController::class, 'storeCompetitorRate']);
            Route::post('/budgets', [ManagementController::class, 'storeBudget']);
            Route::get('/custom-report', [ManagementController::class, 'customReport']);
            Route::get('/exports/csv', [ManagementController::class, 'exportCsv']);
            Route::get('/exports/pdf', [ManagementController::class, 'exportPdf']);
            Route::get('/exports/excel', [ManagementController::class, 'exportExcel']);
            Route::get('/exports/accounting', [ManagementController::class, 'exportAccounting']);
        });

        // Admin console
        Route::prefix('admin')->group(function () {
            Route::get('/overview', [AdminController::class, 'overview']);
            Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
            Route::post('/users', [AdminController::class, 'createUser']);
            Route::patch('/users/{uuid}/role', [AdminController::class, 'updateUserRole']);
            Route::patch('/roles/{id}/permissions', [AdminController::class, 'updateRolePermissions']);
            Route::post('/rate-plans', [AdminController::class, 'createRatePlan']);
            Route::patch('/rate-plans/{uuid}', [AdminController::class, 'updateRatePlan']);
            Route::post('/rates', [AdminController::class, 'createSeasonalRate']);
            Route::patch('/room-types/{uuid}/rate', [AdminController::class, 'updateRoomTypeRate']);
            Route::post('/menu-items', [AdminController::class, 'createMenuItem']);
            Route::patch('/menu-items/{uuid}', [AdminController::class, 'updateMenuItem']);
            Route::put('/settings', [AdminController::class, 'updateSetting']);
            Route::put('/integrations', [AdminController::class, 'updateIntegrationKeys']);
            Route::post('/backups', [AdminController::class, 'triggerBackup']);
            Route::post('/channel-manager/sync', [AdminController::class, 'syncChannelManager']);
            Route::post('/properties', [AdminController::class, 'createProperty']);

            Route::prefix('cms')->group(function () {
                Route::get('/', [CmsController::class, 'index']);
                Route::put('/blocks/{uuid}', [CmsController::class, 'updateBlock']);
                Route::post('/collections', [CmsController::class, 'storeCollection']);
                Route::put('/collections/{uuid}', [CmsController::class, 'updateCollection']);
                Route::delete('/collections/{uuid}', [CmsController::class, 'deleteCollection']);
                Route::post('/media', [CmsController::class, 'uploadMedia']);
                Route::delete('/media/{uuid}', [CmsController::class, 'deleteMedia']);
                Route::patch('/room-types/{uuid}', [CmsController::class, 'updateRoomTypeEditorial']);
                Route::patch('/outlets/{uuid}', [CmsController::class, 'updateOutletEditorial']);
            });
        });
    });
});

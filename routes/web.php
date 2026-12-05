<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::post('orders', [OperationsController::class, 'storeWorkOrder'])->name('work-orders.store');
        Route::post('work-order-statuses', [OperationsController::class, 'storeWorkOrderStatus'])->name('work-order-statuses.store');
        Route::patch('orders/{workOrder}', [OperationsController::class, 'updateWorkOrder'])->name('work-orders.update');
        Route::post('orders/{workOrder}/comments', [OperationsController::class, 'addComment'])->name('work-orders.comments.store');
        Route::post('orders/{workOrder}/attachments', [OperationsController::class, 'uploadWorkOrderAttachment'])->name('work-orders.attachments.store');
        Route::post('assets', [OperationsController::class, 'storeAsset'])->name('assets.store');
        Route::patch('assets/{asset}', [OperationsController::class, 'updateAsset'])->name('assets.update');
        Route::get('assets/{asset}/qr.svg', [OperationsController::class, 'assetQr'])->name('assets.qr');
        Route::post('assets/{asset}/attachments', [OperationsController::class, 'uploadAssetAttachment'])->name('assets.attachments.store');
        Route::post('locations', [OperationsController::class, 'storeLocation'])->name('locations.store');
        Route::post('maintenance', [OperationsController::class, 'storeMaintenancePlan'])->name('maintenance.store');
        Route::post('inventory/{inventoryItem}/movements', [OperationsController::class, 'moveStock'])->name('inventory.movements.store');
        Route::post('suppliers', [OperationsController::class, 'storeSupplier'])->name('suppliers.store');
        Route::post('roles', [OperationsController::class, 'storeRole'])->name('roles.store');
        Route::patch('members/{member}/role', [OperationsController::class, 'assignRole'])->name('members.role.update');
        Route::patch('subscription', [OperationsController::class, 'updateSubscription'])->name('subscription.update');
        Route::patch('notifications/read', [OperationsController::class, 'markNotificationsRead'])->name('notifications.read');
        Route::get('export/{type}', [OperationsController::class, 'export'])->name('exports.csv');
        Route::get('reports/operations.pdf', [OperationsController::class, 'exportPdf'])->name('exports.pdf');
        Route::get('attachments/{attachment}', [OperationsController::class, 'downloadAttachment'])->name('attachments.download');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';

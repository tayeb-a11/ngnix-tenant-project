<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Routes pour la vérification d'abonnement des tenants
Route::prefix('tenant')->group(function () {
    // NOUVELLES ROUTES : Vérification basée sur tenant_projects
    // API pour vérification par nom de tenant et nom de projet
    Route::post('/check-by-tenant-project', [\App\Http\Controllers\TenantSubscriptionController::class, 'checkSubscriptionByTenantAndProject']);
    
    // API pour mettre à jour l'expiration d'une association tenant-projet
    Route::post('/tenant-project/update-expiry', [\App\Http\Controllers\TenantSubscriptionController::class, 'updateTenantProjectExpiry']);
    
    // API pour prolonger l'abonnement d'une association tenant-projet
    Route::post('/tenant-project/extend-subscription', [\App\Http\Controllers\TenantSubscriptionController::class, 'extendTenantProjectSubscription']);
    
    // API pour obtenir toutes les associations tenant-projet
    Route::get('/tenant-projects/all-status', [\App\Http\Controllers\TenantSubscriptionController::class, 'getAllTenantProjectsStatus']);
    
    // ANCIENNES ROUTES : Maintenues pour la rétrocompatibilité
    // API pour vérification par subdomain (pour autres applications)
    Route::post('/check-by-subdomain', [\App\Http\Controllers\TenantSubscriptionController::class, 'checkSubscriptionBySubdomain']);
    
    // API pour vérification par ID (pour autres applications)
    Route::get('/check-by-id/{tenantId}', [\App\Http\Controllers\TenantSubscriptionController::class, 'checkSubscriptionById']);
    
    // API pour vérification basée sur l'URL (comme avant)
    Route::get('/check-subscription', [\App\Http\Controllers\TenantSubscriptionController::class, 'checkSubscription']);
    
    // API pour obtenir tous les tenants
    Route::get('/all-status', [\App\Http\Controllers\TenantSubscriptionController::class, 'getAllTenantsStatus']);
    
    // API pour gestion des abonnements (ancien système)
    Route::post('/{tenantId}/update-expiry', [\App\Http\Controllers\TenantSubscriptionController::class, 'updateExpiry']);
    Route::post('/{tenantId}/extend-subscription', [\App\Http\Controllers\TenantSubscriptionController::class, 'extendSubscription']);
});

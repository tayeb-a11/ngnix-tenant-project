<?php

namespace App\Http\Controllers;

use App\Services\TenantSubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Tenant;
use App\Models\Projet;
use Illuminate\Support\Facades\DB;

class TenantSubscriptionController extends Controller
{
    protected $subscriptionService;

    public function __construct(TenantSubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * API pour vérifier le statut d'abonnement basé sur le nom du tenant et du projet
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkSubscriptionByTenantAndProject(Request $request): JsonResponse
    {
        $request->validate([
            'tenant_name' => 'required|string|max:255',
            'project_name' => 'required|string|max:255'
        ]);

        $result = $this->subscriptionService->checkTenantProjectSubscription(
            $request->input('tenant_name'),
            $request->input('project_name')
        );

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'data' => null
            ], 404);
        }

        $tenant = $result['tenant'];
        $project = $result['project'];
        $tenantProject = $result['tenant_project'];
        $subscriptionExpireAt = $tenantProject->subscription_expire_at ? 
            \Carbon\Carbon::parse($tenantProject->subscription_expire_at) : null;

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'project_id' => $project->id,
                'project_name' => $project->name,
                'tenant_project_id' => $tenantProject->id,
                'is_expired' => $result['is_expired'],
                'subscription_expire_at' => $subscriptionExpireAt?->toISOString(),
                'days_until_expiry' => $subscriptionExpireAt ? 
                    now()->diffInDays($subscriptionExpireAt, false) : null,
                'status' => $result['is_expired'] ? 'expired' : 'active'
            ]
        ]);
    }

    /**
     * API pour vérifier le statut d'abonnement d'un tenant par subdomain
     * Consommable par d'autres applications
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkSubscriptionBySubdomain(Request $request): JsonResponse
    {
        $request->validate([
            'subdomain' => 'required|string|max:255'
        ]);

        $subdomain = $request->input('subdomain');
        $tenant = Tenant::where('subdomain', $subdomain)->first();

        if (!$tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant non trouvé',
                'data' => null
            ], 404);
        }

        $isExpired = $this->subscriptionService->isSubscriptionExpired($tenant);

        return response()->json([
            'success' => true,
            'message' => $isExpired ? 'Abonnement expiré' : 'Abonnement actif',
            'data' => [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'subdomain' => $tenant->subdomain,
                'is_expired' => $isExpired,
                'subscription_expire_at' => $tenant->subscription_expire_at?->toISOString(),
                'days_until_expiry' => $tenant->subscription_expire_at ? now()->diffInDays($tenant->subscription_expire_at, false) : null,
                'status' => $isExpired ? 'expired' : 'active'
            ]
        ]);
    }

    /**
     * API pour vérifier le statut d'abonnement d'un tenant par ID
     * Consommable par d'autres applications
     *
     * @param int $tenantId
     * @return JsonResponse
     */
    public function checkSubscriptionById(int $tenantId): JsonResponse
    {
        $tenant = Tenant::find($tenantId);

        if (!$tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant non trouvé',
                'data' => null
            ], 404);
        }

        $isExpired = $this->subscriptionService->isSubscriptionExpired($tenant);

        return response()->json([
            'success' => true,
            'message' => $isExpired ? 'Abonnement expiré' : 'Abonnement actif',
            'data' => [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'subdomain' => $tenant->subdomain,
                'is_expired' => $isExpired,
                'subscription_expire_at' => $tenant->subscription_expire_at?->toISOString(),
                'days_until_expiry' => $tenant->subscription_expire_at ? now()->diffInDays($tenant->subscription_expire_at, false) : null,
                'status' => $isExpired ? 'expired' : 'active'
            ]
        ]);
    }

    /**
     * API pour mettre à jour la date d'expiration d'une association tenant-projet
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateTenantProjectExpiry(Request $request): JsonResponse
    {
        $request->validate([
            'tenant_name' => 'required|string|max:255',
            'project_name' => 'required|string|max:255',
            'expire_date' => 'required|date'
        ]);

        $success = $this->subscriptionService->updateTenantProjectSubscriptionExpiry(
            $request->tenant_name,
            $request->project_name,
            $request->expire_date
        );

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant, projet non trouvé ou association inexistante'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Date d\'expiration mise à jour avec succès',
            'data' => [
                'tenant_name' => $request->tenant_name,
                'project_name' => $request->project_name,
                'expire_date' => $request->expire_date
            ]
        ]);
    }

    /**
     * API pour prolonger l'abonnement d'une association tenant-projet
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function extendTenantProjectSubscription(Request $request): JsonResponse
    {
        $request->validate([
            'tenant_name' => 'required|string|max:255',
            'project_name' => 'required|string|max:255',
            'days_to_add' => 'required|integer|min:1'
        ]);

        $success = $this->subscriptionService->extendTenantProjectSubscription(
            $request->tenant_name,
            $request->project_name,
            $request->days_to_add
        );

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant, projet non trouvé ou association inexistante'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Abonnement prolongé avec succès',
            'data' => [
                'tenant_name' => $request->tenant_name,
                'project_name' => $request->project_name,
                'days_added' => $request->days_to_add
            ]
        ]);
    }

    /**
     * API pour obtenir la liste de toutes les associations tenant-projet avec leur statut d'abonnement
     *
     * @return JsonResponse
     */
    public function getAllTenantProjectsStatus(): JsonResponse
    {
        $tenantProjects = $this->subscriptionService->getAllTenantProjectsWithStatus();

        return response()->json([
            'success' => true,
            'message' => 'Liste des associations tenant-projet récupérée avec succès',
            'data' => $tenantProjects
        ]);
    }

    // Garder les anciennes méthodes pour la rétrocompatibilité
    public function checkSubscription(Request $request): JsonResponse
    {
        $result = $this->subscriptionService->checkSubscriptionFromUrl($request);

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'data' => null
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => [
                'tenant_id' => $result['tenant']->id,
                'tenant_name' => $result['tenant_name'],
                'subdomain' => $result['tenant']->subdomain,
                'is_expired' => $result['is_expired'],
                'subscription_expire_at' => $result['tenant']->subscription_expire_at?->toISOString(),
                'days_until_expiry' => $result['tenant']->subscription_expire_at ? now()->diffInDays($result['tenant']->subscription_expire_at, false) : null,
                'status' => $result['is_expired'] ? 'expired' : 'active'
            ]
        ]);
    }

    public function updateExpiry(Request $request, int $tenantId): JsonResponse
    {
        $request->validate([
            'expire_date' => 'required|date'
        ]);

        $success = $this->subscriptionService->updateSubscriptionExpiry(
            $tenantId, 
            $request->expire_date
        );

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Date d\'expiration mise à jour avec succès',
            'data' => [
                'tenant_id' => $tenantId,
                'expire_date' => $request->expire_date
            ]
        ]);
    }

    public function extendSubscription(Request $request, int $tenantId): JsonResponse
    {
        $request->validate([
            'days_to_add' => 'required|integer|min:1'
        ]);

        $success = $this->subscriptionService->extendSubscription(
            $tenantId, 
            $request->days_to_add
        );

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant non trouvé'
            ], 404);
        }

        $tenant = Tenant::find($tenantId);

        return response()->json([
            'success' => true,
            'message' => 'Abonnement prolongé avec succès',
            'data' => [
                'tenant_id' => $tenantId,
                'days_added' => $request->days_to_add,
                'new_expire_date' => $tenant->subscription_expire_at?->toISOString()
            ]
        ]);
    }

    public function getAllTenantsStatus(): JsonResponse
    {
        $tenants = Tenant::all()->map(function ($tenant) {
            $isExpired = $this->subscriptionService->isSubscriptionExpired($tenant);
            
            return [
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->name,
                'subdomain' => $tenant->subdomain,
                'is_expired' => $isExpired,
                'subscription_expire_at' => $tenant->subscription_expire_at?->toISOString(),
                'days_until_expiry' => $tenant->subscription_expire_at ? now()->diffInDays($tenant->subscription_expire_at, false) : null,
                'status' => $isExpired ? 'expired' : 'active'
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Liste des tenants récupérée avec succès',
            'data' => $tenants
        ]);
    }
}

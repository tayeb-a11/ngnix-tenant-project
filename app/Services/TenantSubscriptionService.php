<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\Projet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantSubscriptionService
{
    /**
     * Vérifie si un tenant a un abonnement expiré basé sur l'URL
     *
     * @param Request $request
     * @return array
     */
    public function checkSubscriptionFromUrl(Request $request): array
    {
        $host = $request->getHost();
        
        // Extraire le nom du tenant depuis l'URL
        // Format attendu: tenant-name.domain.com ou tenant-name.localhost
        $tenantName = $this->extractTenantNameFromHost($host);
        
        if (!$tenantName) {
            return [
                'success' => false,
                'message' => 'Nom de tenant non trouvé dans l\'URL',
                'tenant' => null,
                'is_expired' => false
            ];
        }
        
        // Rechercher le tenant dans la base de données
        $tenant = Tenant::where('subdomain', $tenantName)->first();
        if (!$tenant) {
            return [
                'success' => false,
                'message' => 'Tenant non trouvé',
                'tenant' => null,
                'is_expired' => false
            ];
        }
        
        // Vérifier si l'abonnement est expiré
        $isExpired = $this->isSubscriptionExpired($tenant);
        
        return [
            'success' => true,
            'message' => $isExpired ? 'Abonnement expiré' : 'Abonnement actif',
            'tenant' => $tenant,
            'is_expired' => $isExpired,
            'tenant_name' => $tenantName
        ];
    }

    /**
     * Vérifie l'abonnement d'une association tenant-projet par noms
     *
     * @param string $tenantName
     * @param string $projectName
     * @return array
     */
    public function checkTenantProjectSubscription(string $tenantName, string $projectName): array
    {
        // Trouver le tenant
        $tenant = Tenant::where('name', $tenantName)->first();
        if (!$tenant) {
            return [
                'success' => false,
                'message' => 'Tenant non trouvé',
                'tenant' => null,
                'project' => null,
                'tenant_project' => null,
                'is_expired' => true
            ];
        }

        // Trouver le projet
        $project = Projet::where('nom_projet', $projectName)->first();
        if (!$project) {
            return [
                'success' => false,
                'message' => 'Projet non trouvé',
                'tenant' => $tenant,
                'project' => null,
                'tenant_project' => null,
                'is_expired' => true
            ];
        }

        // Trouver l'association tenant-projet
        $tenantProject = DB::table('tenant_projects')
            ->where('tenant_id', $tenant->id)
            ->where('projet_id', $project->id)
            ->first();

        if (!$tenantProject) {
            return [
                'success' => false,
                'message' => 'Association tenant-projet non trouvée',
                'tenant' => $tenant,
                'project' => $project,
                'tenant_project' => null,
                'is_expired' => true
            ];
        }

        // Vérifier si l'abonnement est expiré
        $isExpired = $this->isTenantProjectSubscriptionExpired($tenantProject);

        return [
            'success' => true,
            'message' => $isExpired ? 'Abonnement tenant-projet expiré' : 'Abonnement tenant-projet actif',
            'tenant' => $tenant,
            'project' => $project,
            'tenant_project' => $tenantProject,
            'is_expired' => $isExpired
        ];
    }

    /**
     * Extrait le nom du tenant depuis le host de l'URL
     *
     * @param string $host
     * @return string|null
     */
    private function extractTenantNameFromHost(string $host): ?string
    {
        // Supprimer le port si présent
        $host = preg_replace('/:\d+$/', '', $host);
        
        // Diviser par les points
        $parts = explode('.', $host);
        
        // Le premier élément devrait être le nom du tenant
        if (count($parts) >= 2) {
            return $parts[0];
        }
        
        return null;
    }

    /**
     * Vérifie si l'abonnement d'un tenant est expiré
     *
     * @param Tenant $tenant
     * @return bool
     */
    public function isSubscriptionExpired(Tenant $tenant): bool
    {
        // Si pas de date d'expiration, considérer comme actif
        if (!$tenant->subscription_expire_at) {
            return false;
        }
        
        // Vérifier si la date d'expiration est passée
        return Carbon::now()->isAfter($tenant->subscription_expire_at);
    }

    /**
     * Vérifie si l'abonnement d'une association tenant-projet est expiré
     *
     * @param object $tenantProject
     * @return bool
     */
    public function isTenantProjectSubscriptionExpired($tenantProject): bool
    {
        // Si pas de date d'expiration, considérer comme expiré
        if (!$tenantProject->subscription_expire_at) {
            return true;
        }
        
        // Vérifier si la date d'expiration est passée
        return Carbon::now()->isAfter(Carbon::parse($tenantProject->subscription_expire_at));
    }

    /**
     * Met à jour la date d'expiration d'un tenant
     *
     * @param int $tenantId
     * @param string $expireDate
     * @return bool
     */
    public function updateSubscriptionExpiry(int $tenantId, string $expireDate): bool
    {
        $tenant = Tenant::find($tenantId);
        
        if (!$tenant) {
            return false;
        }
        
        $tenant->subscription_expire_at = Carbon::parse($expireDate);
        return $tenant->save();
    }

    /**
     * Met à jour la date d'expiration d'une association tenant-projet
     *
     * @param string $tenantName
     * @param string $projectName
     * @param string $expireDate
     * @return bool
     */
    public function updateTenantProjectSubscriptionExpiry(string $tenantName, string $projectName, string $expireDate): bool
    {
        $tenant = Tenant::where('name', $tenantName)->first();
        $project = Projet::where('nom_projet', $projectName)->first();

        if (!$tenant || !$project) {
            return false;
        }

        $updated = DB::table('tenant_projects')
            ->where('tenant_id', $tenant->id)
            ->where('projet_id', $project->id)
            ->update(['subscription_expire_at' => Carbon::parse($expireDate)]);

        return $updated > 0;
    }

    /**
     * Prolonge l'abonnement d'un tenant
     *
     * @param int $tenantId
     * @param int $daysToAdd
     * @return bool
     */
    public function extendSubscription(int $tenantId, int $daysToAdd): bool
    {
        $tenant = Tenant::find($tenantId);
        
        if (!$tenant) {
            return false;
        }
        
        // Si pas de date d'expiration, partir de maintenant
        $currentExpiry = $tenant->subscription_expire_at ?? Carbon::now();
        $tenant->subscription_expire_at = $currentExpiry->addDays($daysToAdd);
        
        return $tenant->save();
    }

    /**
     * Prolonge l'abonnement d'une association tenant-projet
     *
     * @param string $tenantName
     * @param string $projectName
     * @param int $daysToAdd
     * @return bool
     */
    public function extendTenantProjectSubscription(string $tenantName, string $projectName, int $daysToAdd): bool
    {
        $tenant = Tenant::where('name', $tenantName)->first();
        $project = Projet::where('nom_projet', $projectName)->first();

        if (!$tenant || !$project) {
            return false;
        }

        $tenantProject = DB::table('tenant_projects')
            ->where('tenant_id', $tenant->id)
            ->where('projet_id', $project->id)
            ->first();

        if (!$tenantProject) {
            return false;
        }

        // Si pas de date d'expiration, partir de maintenant, sinon étendre
        $currentExpiry = $tenantProject->subscription_expire_at ? 
            Carbon::parse($tenantProject->subscription_expire_at) : 
            Carbon::now();
        
        $newExpiry = $currentExpiry->addDays($daysToAdd);

        $updated = DB::table('tenant_projects')
            ->where('tenant_id', $tenant->id)
            ->where('projet_id', $project->id)
            ->update(['subscription_expire_at' => $newExpiry]);

        return $updated > 0;
    }

    /**
     * Obtient tous les tenant-projets avec leur statut d'expiration
     *
     * @return array
     */
    public function getAllTenantProjectsWithStatus(): array
    {
        $tenantProjects = DB::table('tenant_projects')
            ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
            ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
            ->select(
                'tenant_projects.id as tenant_project_id',
                'tenant_projects.subscription_expire_at',
                'tenants.id as tenant_id',
                'tenants.name as tenant_name',
                'projets.id as project_id',
                'projets.nom_projet as project_name'
            )
            ->get();

        return $tenantProjects->map(function ($tenantProject) {
            $isExpired = $this->isTenantProjectSubscriptionExpired($tenantProject);
            
            return [
                'tenant_project_id' => $tenantProject->tenant_project_id,
                'tenant_id' => $tenantProject->tenant_id,
                'tenant_name' => $tenantProject->tenant_name,
                'project_id' => $tenantProject->project_id,
                'project_name' => $tenantProject->project_name,
                'subscription_expire_at' => $tenantProject->subscription_expire_at,
                'is_expired' => $isExpired,
                'status' => $isExpired ? 'expired' : 'active'
            ];
        })->toArray();
    }

    /**
     * Crée une nouvelle association tenant-projet avec date d'expiration
     *
     * @param string $tenantName
     * @param string $projectName
     * @param string|null $expireDate
     * @return bool
     */
    public function createTenantProjectSubscription(string $tenantName, string $projectName, ?string $expireDate = null): bool
    {
        $tenant = Tenant::where('name', $tenantName)->first();
        $project = Projet::where('nom_projet', $projectName)->first();

        if (!$tenant || !$project) {
            return false;
        }

        // Vérifier si l'association existe déjà
        $exists = DB::table('tenant_projects')
            ->where('tenant_id', $tenant->id)
            ->where('projet_id', $project->id)
            ->exists();

        if ($exists) {
            return false; // Association déjà existante
        }

        $data = [
            'tenant_id' => $tenant->id,
            'projet_id' => $project->id,
            'created_at' => now(),
            'updated_at' => now()
        ];

        if ($expireDate) {
            $data['subscription_expire_at'] = Carbon::parse($expireDate);
        }

        return DB::table('tenant_projects')->insert($data);
    }
}

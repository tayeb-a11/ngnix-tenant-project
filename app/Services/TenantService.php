<?php

namespace App\Services;

use Exception;
use App\Models\Tenant;
use App\Models\Projet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Auth\Events\Registered;
use App\Services\TenantDatabaseService;
use App\Services\TenantGitService;
use App\Services\TenantEnvService;
use App\Services\TenantSSHService;
use Illuminate\Support\Str;
use App\Services\GoogleSheetsService;

class TenantService
{
    protected $dbService;
    protected $gitService;
    protected $envService;
    protected $sshService;

    public function __construct(
        TenantDatabaseService $dbService,
        TenantGitService $gitService,
        TenantEnvService $envService,
        TenantSSHService $sshService
    ) {
        $this->dbService = $dbService;
        $this->gitService = $gitService;
        $this->envService = $envService;
        $this->sshService = $sshService;
    }

    public function createTenant(array $data)
    {
        // CORRECTION 1: S'assurer qu'il n'y a pas de transaction active au début
        $this->ensureNoActiveTransaction();

        // Générer le nom court à partir de company_name (mp)
        $mp = Str::slug($data['company_name'], '_');
        $subdomain = $mp;
        $databaseName = 'tenant_' . $mp;
        $databaseTestName = 'tenant_' . $mp . '_test';
        $projet = Projet::findOrFail($data['projet_id']);
        $domain = config('app.domain', 'localhost');

        $tenant = null;
        $sshInfo = null;
        $projectPath = null;

        try {
            \Log::info('Début création tenant', ['company' => $data['company_name'], 'subdomain' => $subdomain]);

            // === PHASE 1: INFRASTRUCTURE ===

            // 1. Création des bases de données
            \Log::info('Création des bases de données');
            $this->dbService->createDatabase($databaseName);
            $this->dbService->createDatabase($databaseTestName);

            // 2. Créer l'utilisateur SSH et l'environnement chroot
            \Log::info('Création utilisateur SSH');
            $sshInfo = $this->sshService->createSSHUser($data['company_name'], $subdomain);
            $chrootPath = $sshInfo['chroot_path'];

            // CORRECTION: Définir le chemin de base correctement
            $baseProjectPath = "$chrootPath/htdocs/www.$subdomain.localhost";

            // 3. Cloner le repository Git directement dans le chroot
            \Log::info('Clonage repository Git');
            $this->gitService->cloneRepository($projet->lien_git, $baseProjectPath,$projet->nom_projet);

            // CORRECTION: Le vrai chemin du projet après clonage (nom du projet depuis Git)
            $actualProjectPath = "$baseProjectPath/{$projet->nom_projet}";

           

            // 4. Configurer l'application Laravel clonée - UTILISER LE BON CHEMIN
            \Log::info('Configuration Laravel', ['project_path' => $actualProjectPath]);
            $this->envService->configureLaravelApp($actualProjectPath, $data['company_name'], $subdomain, $databaseName , $projet->nom_projet);



            // 6. Configurer Nginx/SSL
            \Log::info('Configuration Nginx/SSL');
            $this->provisionNginxSSL($subdomain);

            // CORRECTION 2: S'assurer qu'il n'y a pas de transaction avant création tenant
            $this->ensureNoActiveTransaction();

            // 7. Création du tenant dans la base principale
            \Log::info('Création tenant en base');
            $tenant = $this->createTenantRecord($data, $subdomain, $databaseName, $actualProjectPath, $projet);

            // NOUVEAU: Ajouter l'association tenant-projet dans la base globale
            \Log::info('Ajout de la relation tenant-projet dans la base globale');
            $this->addTenantProjectGlobal($tenant->id, $projet->id, $actualProjectPath, $projet);

            // === PHASE 2: CONFIGURATION TENANT ===
            \Log::info('Configuration base tenant');
            $user = $this->setupTenantDatabase($tenant, $data, $projet, $actualProjectPath);

            $loginUrl = "https://$subdomain.cokitana.ddnsfree.com";

            \Log::info('Création du tenant terminée avec succès', ['tenant_id' => $tenant->id]);

            return [
                'tenant_name' => $tenant->name,
                'login_url' => $loginUrl,
                'admin_email' => $user->email,
                'folder_path' => $actualProjectPath, // RETOURNER LE VRAI CHEMIN DU PROJET
                'subdomain' => $tenant->subdomain,
                'ssh_username' => $sshInfo['username'],
                'ssh_port' => $sshInfo['ssh_port'],
                'chroot_path' => $sshInfo['chroot_path'],
                'ssh_password' => $sshInfo['ssh_password'],
            ];

        } catch (\Exception $e) {

            \Log::error('Erreur lors de la création du tenant', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $data
            ]);
            throw $e;
        }
    }


   

  

    /**
     * NOUVEAU: Ajouter l'association tenant-projet dans la base de données globale
     */
    /**
 * NOUVEAU: Ajouter l'association tenant-projet dans la base de données globale
 */
private function addTenantProjectGlobal(int $tenantId, int $projetId, string $projectPath, Projet $projet): void
{
    try {
        // S'assurer qu'il n'y a pas de transaction active
        $this->ensureNoActiveTransaction();

        // Vérifier si l'association n'existe pas déjà
        $existingAssociation = DB::table('tenant_projects')
            ->where('tenant_id', $tenantId)
            ->where('projet_id', $projetId)
            ->exists();

        if ($existingAssociation) {
            \Log::warning('Association tenant-projet existe déjà dans la base globale', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId
            ]);
            return;
        }

        // Récupérer le hash du commit actuel du projet cloné
        \Log::info('Récupération du hash du commit pour le projet cloné', [
            'project_path' => $projectPath,
            'tenant_id' => $tenantId,
            'projet_id' => $projetId
        ]);

        $currentCommitHash = $this->getCurrentCommitHash($projectPath);
        
        // Optionnel : récupérer aussi le hash distant pour comparaison
        $remoteCommitHash = null;
        if ($projet->lien_git) {
            $remoteCommitHash = $this->getRemoteCommitHash($projet->lien_git);
        }

        // Insérer l'association dans la base globale avec le hash
        DB::table('tenant_projects')->insert([
            'tenant_id' => $tenantId,
            'projet_id' => $projetId,
            'current_commit_hash' => $currentCommitHash,
            'created_at' => now(),
            'updated_at' => now(),
            'subscription_expire_at' => now()->addDays(14),
        ]);

        \Log::info('Association tenant-projet ajoutée dans la base globale avec hash', [
            'tenant_id' => $tenantId,
            'projet_id' => $projetId,
            'current_commit_hash' => $currentCommitHash ? substr($currentCommitHash, 0, 8) . '...' : 'null',
            'remote_commit_hash' => $remoteCommitHash ? substr($remoteCommitHash, 0, 8) . '...' : 'null',
            'is_up_to_date' => $currentCommitHash && $remoteCommitHash ? ($currentCommitHash === $remoteCommitHash ? 'yes' : 'no') : 'unknown'
        ]);

    } catch (\Exception $e) {
        \Log::error('Erreur lors de l\'ajout de l\'association tenant-projet globale', [
            'tenant_id' => $tenantId,
            'projet_id' => $projetId,
            'project_path' => $projectPath,
            'error' => $e->getMessage()
        ]);
        throw $e;
    }
}
  

    /**
     * CORRECTION 3: Nouvelle méthode pour s'assurer qu'il n'y a pas de transaction active
     */
    private function ensureNoActiveTransaction(): void
    {
        // Si une transaction est active, la terminer proprement
        while (DB::transactionLevel() > 0) {
            \Log::warning('Transaction active détectée, rollback en cours', [
                'level' => DB::transactionLevel()
            ]);
            try {
                DB::rollback();
            } catch (\Exception $e) {
                \Log::error('Erreur lors du rollback de transaction', [
                    'error' => $e->getMessage()
                ]);
                break; // Éviter une boucle infinie
            }
        }

        \Log::info('Aucune transaction active, ready to proceed', [
            'transaction_level' => DB::transactionLevel()
        ]);
    }

    /**
     * Créer l'enregistrement tenant en base (SANS TRANSACTION)
     */
    private function createTenantRecord(array $data, string $subdomain, string $databaseName, string $projectPath, Projet $projet): Tenant
    {
        try {
            // CORRECTION 4: Vérification plus robuste des transactions
            if (DB::transactionLevel() > 0) {
                \Log::error('Transaction encore active lors de createTenantRecord', [
                    'level' => DB::transactionLevel()
                ]);
                // Forcer le rollback de toutes les transactions
                $this->ensureNoActiveTransaction();

                // Si on a encore une transaction après rollback, c'est un problème plus profond
                if (DB::transactionLevel() > 0) {
                    throw new \Exception('Impossible de fermer les transactions actives');
                }
            }

            \Log::info('Création du tenant record', [
                'subdomain' => $subdomain,
                'database' => $databaseName,
                'transaction_level_before' => DB::transactionLevel()
            ]);

            // CORRECTION 5: Utiliser une nouvelle connexion pour éviter les conflits
            $tenant = new Tenant();
            $tenant->name = $data['company_name'];
            $tenant->subdomain = $subdomain;
            $tenant->database = $databaseName;
            $tenant->folder_path = $projectPath;
            $tenant->is_active = true;
            $tenant->email = $data['admin_email'];
            $tenant->password = Hash::make($data['admin_password']);
            $tenant->subscription_expire_at = now()->addDays(14);
            // Sauvegarder sans transaction explicite
            $tenant->save();

            // Ajouter le tenant dans Google Sheets par projet
            $googleSheetsService = new GoogleSheetsService();
            $googleSheetsService->addUserToProjectSheet($tenant, $projet);
            \Log::info('Tenant record créé avec succès', [
                'tenant_id' => $tenant->id,
                'transaction_level_after' => DB::transactionLevel()
            ]);

            return $tenant;

        } catch (\Exception $e) {
            \Log::error('Erreur création tenant record', [
                'error' => $e->getMessage(),
                'transaction_level' => DB::transactionLevel(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }


    /**
     * Configuration Nginx/SSL
     */
    private function provisionNginxSSL(string $subdomain): void
    {
        $command = "sudo /usr/local/bin/provision_tenant.sh " . escapeshellarg($subdomain);
        \Log::info("Exécution du script de provisioning", ['command' => $command]);

        // Ajouter timeout et meilleur error handling
        $descriptorspec = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];

        $process = proc_open($command, $descriptorspec, $pipes);

        if (!is_resource($process)) {
            throw new \Exception("Impossible d'exécuter le script de provisioning");
        }

        // Fermer stdin
        fclose($pipes[0]);

        // Lire stdout et stderr
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $returnCode = proc_close($process);

        // Toujours logger la sortie pour le débogage
        \Log::info("Sortie du script de provisioning", [
            'subdomain' => $subdomain,
            'returnCode' => $returnCode,
            'output' => $output,
            'error' => $error
        ]);

        if ($returnCode !== 0) {
            \Log::error("Erreur lors de la création du certificat/config Nginx pour $subdomain", [
                'output' => $output,
                'error' => $error,
                'returnCode' => $returnCode,
                'command' => $command
            ]);

            $logFile = "/var/log/tenant-provision/{$subdomain}.log";
            if (file_exists($logFile)) {
                $logContent = $this->tail($logFile, 50);
                \Log::error("Contenu du log de provisioning", [
                    'subdomain' => $subdomain,
                    'log_file' => $logFile,
                    'log_content' => $logContent
                ]);
            }

            // Créer un message d'erreur plus détaillé
            $errorMessage = "Erreur lors de la configuration Nginx/SSL pour le domaine $subdomain";

            // Prioriser l'erreur stderr, puis stdout
            $errorDetail = !empty($error) ? $error : $output;
            if (!empty($errorDetail)) {
                $lines = explode("\n", trim($errorDetail));
                $lastLines = array_slice($lines, -5); // 5 dernières lignes
                $errorMessage .= ". Détails: " . implode(" | ", $lastLines);
            }

            throw new \Exception($errorMessage);
        }
    }

    /**
     * Lire les dernières lignes d'un fichier (comme la commande tail)
     */
    private function tail(string $filename, int $lines = 10): string
    {
        if (!file_exists($filename)) {
            return "Fichier non trouvé: $filename";
        }

        if (!is_readable($filename)) {
            return "Fichier non lisible: $filename";
        }

        $file = file($filename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($file === false) {
            return "Impossible de lire le fichier: $filename";
        }

        return implode("\n", array_slice($file, -$lines));
    }

/**
 * CORRIGÉ: Configuration de la base de données tenant - les migrations ont déjà été exécutées
 */
private function setupTenantDatabase(Tenant $tenant, array $data, Projet $projet, string $actualProjectPath)
{
    // S'assurer qu'il n'y a pas de transaction avant configuration tenant
    $this->ensureNoActiveTransaction();

    // Configurer la connexion tenant
    $this->configureTenantConnection($tenant->database);

    try {
        \Log::info('Début configuration base tenant', ['tenant_id' => $tenant->id]);

        // SUPPRIMÉ: L'exécution des migrations car elle se fait maintenant dans TenantEnvService
        // \Log::info('Exécution des migrations du projet avec préfixe automatique via database.php', ['project_path' => $actualProjectPath]);
        // $this->runOriginalProjectMigrations($actualProjectPath, $tenant->database);

        // Générer le préfixe pour vérifier l'existence de la table users
        $projectPrefix = Str::slug($projet->nom_projet, '_') . '_';
        $usersTableName = $projectPrefix . 'users';

        // Vérifier que les tables ont bien été créées avec le préfixe
        $tableExists = DB::connection('tenant')->getSchemaBuilder()->hasTable($usersTableName);
        if (!$tableExists) {
            throw new \Exception("La table {$usersTableName} n'a pas été créée. Les migrations ont peut-être échoué.");
        }
        \Log::info('Table users avec préfixe vérifiée', ['table_name' => $usersTableName]);

        // Création de l'admin dans la table avec préfixe (sans transaction)
        $userId = DB::connection('tenant')->table($usersTableName)->insertGetId([
            'name' => $data['admin_name'],
            'email' => $data['admin_email'],
            'password' => Hash::make($data['admin_password']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = DB::connection('tenant')->table($usersTableName)->where('id', $userId)->first();

        // Déclencher l'événement Registered
        event(new Registered($user));

        \Log::info('Tenant créé avec succès - projet avec préfixe automatique', [
            'tenant_id' => $tenant->id,
            'projet_id' => $projet->id,
            'user_id' => $userId,
            'users_table' => $usersTableName,
            'table_prefix' => $projectPrefix
        ]);

        return $user;

    } catch (\Exception $e) {
        \Log::error('Erreur lors de la configuration tenant database', [
            'tenant_id' => $tenant->id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        throw $e;
    }
}
    

    /**
     * Configurer la connexion tenant
     */
    private function configureTenantConnection(string $databaseName): void
    {
        Config::set('database.connections.tenant.database', $databaseName);
        DB::purge('tenant');

        // Test de la connexion
        try {
            DB::connection('tenant')->getPdo();
            \Log::info('Connexion tenant configurée', ['database' => $databaseName]);
        } catch (\Exception $e) {
            \Log::error('Erreur configuration connexion tenant', [
                'database' => $databaseName,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("Impossible de se connecter à la base tenant: {$databaseName}");
        }
    }

/**
 * Obtenir le hash du commit actuel d'un projet local
 */
private function getCurrentCommitHash(string $projectPath): ?string
{
    try {
        if (!is_dir($projectPath . '/.git')) {
            \Log::warning('Répertoire .git non trouvé', ['path' => $projectPath]);
            return null;
        }

        $command = "cd " . escapeshellarg($projectPath) . " && git rev-parse HEAD 2>/dev/null";
        $output = shell_exec($command);
        
        if ($output === null || $output === false) {
            \Log::warning('Impossible d\'exécuter git rev-parse HEAD', ['path' => $projectPath]);
            return null;
        }

        $hash = trim($output);
        if (strlen($hash) === 40 && ctype_xdigit($hash)) {
            \Log::info('Hash du commit récupéré avec succès', [
                'path' => $projectPath,
                'hash' => substr($hash, 0, 8) . '...'
            ]);
            return $hash;
        }

        \Log::warning('Hash invalide retourné par git', ['hash' => $hash]);
        return null;

    } catch (\Exception $e) {
        \Log::error('Erreur lors de la récupération du hash local', [
            'path' => $projectPath,
            'error' => $e->getMessage()
        ]);
        return null;
    }
}

/**
 * Obtenir le hash du dernier commit distant d'un dépôt Git
 */
private function getRemoteCommitHash(string $gitUrl): ?string
{
    try {
        $command = "git ls-remote " . escapeshellarg($gitUrl) . " HEAD 2>/dev/null";
        $output = shell_exec($command);
        
        if ($output === null || $output === false) {
            \Log::warning('Impossible d\'exécuter git ls-remote', ['url' => $gitUrl]);
            return null;
        }

        // Le format est : "hash\tHEAD"
        $parts = explode("\t", trim($output));
        $hash = $parts[0] ?? null;
        
        if ($hash && strlen($hash) === 40 && ctype_xdigit($hash)) {
            \Log::info('Hash distant récupéré avec succès', [
                'url' => $gitUrl,
                'hash' => substr($hash, 0, 8) . '...'
            ]);
            return $hash;
        }

        \Log::warning('Hash distant invalide', ['hash' => $hash]);
        return null;

    } catch (\Exception $e) {
        \Log::error('Erreur lors de la récupération du hash distant', [
            'url' => $gitUrl,
            'error' => $e->getMessage()
        ]);
        return null;
    }
}


  



 


}


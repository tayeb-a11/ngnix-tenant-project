<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class TenantEnvService
{
    public function configureLaravelApp(string $folderPath, string $companyName, string $subdomain, string $databaseName, string $projectName)
    {
        try {
            \Log::info('Début configuration Laravel', ['tenant' => $subdomain, 'folder' => $folderPath]);

            // Vérifications de base
            if (!file_exists($folderPath)) {
                throw new \Exception("Le dossier du projet n'existe pas : $folderPath");
            }

            if (!file_exists($folderPath . '/composer.json')) {
                throw new \Exception("Le fichier composer.json n'existe pas dans : $folderPath");
            }

            // Corriger les permissions
            exec("sudo chown -R www-data:www-data " . escapeshellarg($folderPath));
            exec("sudo chmod -R 775 " . escapeshellarg($folderPath));

            // Créer le fichier .env directement
            $envPath = "$folderPath/.env";
            $prefix = Str::slug($projectName, '_') . '_';
            $envContent = $this->generateEnvContent($companyName, $subdomain, $databaseName, $prefix);
            $this->writeEnvFile($envPath, $envContent);
            \Log::info("Fichier .env créé", ['folder' => $folderPath]);

            // Installer les dépendances Composer
            $this->runComposerInstall($folderPath);
            
            // Générer la clé Laravel
            $this->generateAppKey($folderPath);

            // NOUVEAU: Configurer le préfixe des tables dans config/database.php
            \Log::info('Configuration du préfixe des tables Laravel');
            $this->configureLaravelTablePrefix($folderPath, $projectName);

            // NOUVEAU: Exécuter les migrations du projet avec le préfixe configuré
            \Log::info('Exécution des migrations du projet');
            $this->runOriginalProjectMigrations($folderPath, $databaseName, $projectName);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la configuration Laravel', [
                'folder' => $folderPath,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function generateAppKey($tenantPath)
    {
        if (!file_exists($tenantPath . '/artisan')) {
            throw new \Exception("Le fichier artisan n'existe pas dans $tenantPath");
        }

        $envPath = "$tenantPath/.env";
        if (!file_exists($envPath)) {
            throw new \Exception("Le fichier .env n'existe pas dans $tenantPath");
        }

        // Générer une clé Laravel
        $key = 'base64:' . base64_encode(random_bytes(32));

        // Lire et modifier le .env
        $env = file_get_contents($envPath);
        $env = preg_replace('/^APP_KEY=.*$/m', '', $env);
        $env = ltrim($env);
        $env = "APP_KEY=$key\n" . $env;

        // Écrire le fichier
        $this->writeEnvFile($envPath, $env);

        // Nettoyer le cache
        exec('cd ' . escapeshellarg($tenantPath) . ' && php artisan config:clear 2>&1');

        // Vérifier que la clé a été écrite
        $envAfter = file_get_contents($envPath);
        if (!preg_match('/^APP_KEY=base64:/m', $envAfter)) {
            throw new \Exception('La clé d\'application n\'a pas été écrite correctement');
        }

        \Log::info('Clé générée avec succès', ['tenantPath' => $tenantPath]);
    }

    /**
     * DÉPLACÉ DEPUIS TenantService: Configurer le préfixe des tables dans le fichier config/database.php de Laravel SEULEMENT
     */
    private function configureLaravelTablePrefix(string $projectPath, string $projectName): void
    {
        try {
            \Log::info('Configuration du préfixe des tables Laravel pour le projet', [
                'project_path' => $projectPath,
                'project_name' => $projectName
            ]);

            $configDatabaseFile = $projectPath . '/config/database.php';
            $prefix = Str::slug($projectName, '_') . '_';

            if (file_exists($configDatabaseFile)) {
                \Log::info('Fichier config/database.php trouvé, configuration du préfixe');

                // Créer une sauvegarde
                $backupFile = $configDatabaseFile . '.backup.' . date('YmdHis');
                copy($configDatabaseFile, $backupFile);
                \Log::info('Sauvegarde créée', ['backup_file' => $backupFile]);

                // Lire le contenu du fichier
                $content = file_get_contents($configDatabaseFile);

                if ($content === false) {
                    throw new \Exception("Impossible de lire le fichier config/database.php");
                }

                // Modifier la configuration MySQL pour ajouter le préfixe
                if (strpos($content, "'prefix' => ''") !== false) {
                    // Remplacer le préfixe vide par le préfixe du projet
                    $content = str_replace(
                        "'prefix' => ''",
                        "'prefix' => env('DB_PREFIX', '{$prefix}')",
                        $content
                    );
                    \Log::info('Préfixe des tables configuré (remplacement)', ['prefix' => $prefix]);

                } elseif (preg_match("/'prefix'\s*=>\s*.+/", $content)) {
                    // Le préfixe existe déjà, le mettre à jour
                    $content = preg_replace(
                        "/'prefix'\s*=>\s*.+/",
                        "'prefix' => env('DB_PREFIX', '{$prefix}'),",
                        $content
                    );
                    \Log::info('Préfixe des tables mis à jour', ['prefix' => $prefix]);

                } else {
                    // Ajouter la ligne de préfixe dans la configuration mysql
                    $pattern = "/(mysql.*?=>\s*\[.*?'database'\s*=>\s*env\([^)]+\),)/s";
                    if (preg_match($pattern, $content)) {
                        $replacement = "$1\n            'prefix' => env('DB_PREFIX', '{$prefix}'),";
                        $content = preg_replace($pattern, $replacement, $content);
                        \Log::info('Ligne de préfixe ajoutée', ['prefix' => $prefix]);
                    } else {
                        // Fallback: ajouter après charset si database pattern non trouvé
                        $pattern = "/(mysql.*?=>\s*\[.*?'charset'\s*=>\s*[^,]+,)/s";
                        if (preg_match($pattern, $content)) {
                            $replacement = "$1\n            'prefix' => env('DB_PREFIX', '{$prefix}'),";
                            $content = preg_replace($pattern, $replacement, $content);
                            \Log::info('Ligne de préfixe ajoutée après charset', ['prefix' => $prefix]);
                        } else {
                            \Log::warning('Impossible de localiser la section mysql pour ajouter le préfixe');
                        }
                    }
                }

                // Sauvegarder le fichier modifié
                file_put_contents($configDatabaseFile, $content);
                \Log::info('Fichier config/database.php mis à jour avec le préfixe', ['prefix' => $prefix]);

            } else {
                \Log::warning('Fichier config/database.php non trouvé');
            }

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la configuration du préfixe des tables Laravel', [
                'project_path' => $projectPath,
                'project_name' => $projectName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('Impossible de configurer le préfixe des tables: ' . $e->getMessage());
        }
    }

    /**
     * DÉPLACÉ DEPUIS TenantService: Exécuter les migrations originales - Laravel appliquera automatiquement le préfixe
     */
    private function runOriginalProjectMigrations(string $projectPath, string $databaseName, string $projectName): void
    {
        try {
            // Chemin vers les migrations du projet cloné
            $migrationsPath = $projectPath . '/database/migrations';

            \Log::info('Vérification des migrations du projet cloné', [
                'migrations_path' => $migrationsPath,
                'exists' => file_exists($migrationsPath)
            ]);

            // Lister les fichiers de migration disponibles
            $migrationFiles = glob($migrationsPath . '/*.php');
            \Log::info('Fichiers de migration trouvés', [
                'count' => count($migrationFiles),
                'files' => array_map('basename', $migrationFiles)
            ]);

            // Le préfixe sera automatiquement appliqué par Laravel via la config database.php
            $projectPrefix = Str::slug($projectName, '_') . '_';
            \Log::info('Préfixe qui sera automatiquement appliqué par Laravel', ['prefix' => $projectPrefix]);

            // Utiliser exec() avec cd pour exécuter depuis le dossier du projet cloné
            $dbHost = config('database.connections.mysql.host');
            $dbPort = config('database.connections.mysql.port');
            $dbUsername = config('database.connections.mysql.username');
            $dbPassword = config('database.connections.mysql.password');

            // Construire la commande pour exécuter les migrations avec préfixe automatique
            $command = sprintf(
                'cd %s && DB_HOST=%s DB_PORT=%s DB_DATABASE=%s DB_USERNAME=%s DB_PASSWORD=%s DB_PREFIX=%s php artisan migrate --force 2>&1',
                escapeshellarg($projectPath),
                escapeshellarg($dbHost),
                escapeshellarg($dbPort),
                escapeshellarg($databaseName),
                escapeshellarg($dbUsername),
                escapeshellarg($dbPassword),
                escapeshellarg($projectPrefix)
            );

            \Log::info('Exécution des migrations originales avec préfixe automatique', [
                'command' => preg_replace('/DB_PASSWORD=[^ ]+/', 'DB_PASSWORD=***', $command),
                'project_path' => $projectPath,
                'table_prefix' => $projectPrefix
            ]);

            exec($command, $output, $returnCode);

            \Log::info('Migrations originales exécutées avec succès - préfixe appliqué automatiquement', [
                'output' => implode("\n", $output),
                'database' => $databaseName,
                'table_prefix' => $projectPrefix
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'exécution des migrations originales', [
                'project_path' => $projectPath,
                'database' => $databaseName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('Impossible d\'exécuter les migrations du projet: ' . $e->getMessage());
        }
    }

    private function generateEnvContent(string $companyName, string $subdomain, string $databaseName, string $prefix): string
    {
        return "APP_NAME=\"$companyName\"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://www.$subdomain.localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=$databaseName
DB_PREFIX=$prefix
DB_USERNAME=laravel
DB_PASSWORD=root

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
";
    }

    private function writeEnvFile(string $envPath, string $content)
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'env_');
        file_put_contents($tempFile, $content);
        
        $output = [];
        $returnCode = 0;
        exec("sudo cp " . escapeshellarg($tempFile) . " " . escapeshellarg($envPath), $output, $returnCode);
        unlink($tempFile);
        
        exec("sudo chown www-data:www-data " . escapeshellarg($envPath));
        exec("sudo chmod 664 " . escapeshellarg($envPath));
        
        if ($returnCode !== 0) {
            throw new \Exception("Impossible d'écrire le fichier .env : " . implode("\n", $output));
        }
    }

    private function runComposerInstall(string $folderPath)
    {
        $output = [];
        $returnCode = 0;
        exec("cd " . escapeshellarg($folderPath) . " && composer install --no-interaction 2>&1", $output, $returnCode);
        
        if ($returnCode !== 0) {
            \Log::warning('Impossible d\'installer les dépendances Composer', [
                'folder' => $folderPath,
                'output' => implode("\n", $output)
            ]);
        } else {
            \Log::info('Dépendances Composer installées', ['folder' => $folderPath]);
        }
    }
}

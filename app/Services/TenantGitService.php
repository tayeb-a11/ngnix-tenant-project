<?php
namespace App\Services;

class TenantGitService
{
    public function cloneRepository(string $gitUrl, string $destinationPath, string $projectName)
    {
        // Vérifier que Git est installé
        $gitVersion = shell_exec('git --version 2>&1');
        if (strpos($gitVersion, 'git version') === false) {
            throw new \Exception('Git n\'est pas installé sur le système.');
        }

        // Vérifier que le nom du projet est fourni et valide
        if (empty($projectName)) {
            throw new \Exception('Le nom du projet est requis pour le clonage.');
        }

        // CORRECTION: Nettoyer l'URL Git des caractères indésirables
        $gitUrl = $this->sanitizeGitUrl($gitUrl);

        // Nettoyer le nom du projet pour créer un nom de dossier valide
        $sanitizedProjectName = $this->sanitizeProjectName($projectName);
        
        // Créer le chemin complet avec le nom du projet
        $projectDestinationPath = rtrim($destinationPath, '/') . '/' . $sanitizedProjectName;

        \Log::info('Préparation du clonage Git', [
            'gitUrl' => $gitUrl, // URL déjà nettoyée à ce stade
            'destinationPath' => $destinationPath,
            'projectName' => $projectName,
            'sanitizedProjectName' => $sanitizedProjectName,
            'projectDestinationPath' => $projectDestinationPath
        ]);

        // Créer le dossier de destination parent s'il n'existe pas
        if (!file_exists($destinationPath)) {
            exec('sudo mkdir -p ' . escapeshellarg($destinationPath));
            exec('sudo chown -R www-data:www-data ' . escapeshellarg($destinationPath));
        }

        // Créer le dossier du projet s'il n'existe pas
        if (!file_exists($projectDestinationPath)) {
            exec('sudo mkdir -p ' . escapeshellarg($projectDestinationPath));
            exec('sudo chown -R www-data:www-data ' . escapeshellarg($projectDestinationPath));
        } else {
            // Vérifier si le dossier projet n'est pas vide
            $files = scandir($projectDestinationPath);
            if (count($files) > 2) { // Plus que . et ..
                \Log::warning('Le dossier projet existe et n\'est pas vide, suppression du contenu', [
                    'projectDestinationPath' => $projectDestinationPath
                ]);
                // Supprimer automatiquement le dossier du projet s'il n'est pas vide
                exec('sudo rm -rf ' . escapeshellarg($projectDestinationPath));
                exec('sudo mkdir -p ' . escapeshellarg($projectDestinationPath));
                exec('sudo chown -R www-data:www-data ' . escapeshellarg($projectDestinationPath));
            }
        }

        // Clonage Git sans sudo dans le dossier du projet
        \Log::info('Début du clonage Git', [
            'gitUrl' => $gitUrl, // URL déjà nettoyée
            'projectDestinationPath' => $projectDestinationPath
        ]);

        exec("git clone " . escapeshellarg($gitUrl) . " " . escapeshellarg($projectDestinationPath) . " 2>&1", $output, $returnCode);
        
        if ($returnCode !== 0) {
            \Log::error('Erreur lors du clonage Git', [
                'gitUrl' => $gitUrl,
                'projectDestinationPath' => $projectDestinationPath,
                'output' => implode("\n", $output),
                'returnCode' => $returnCode
            ]);
            throw new \Exception('Erreur lors du clonage du repository: ' . implode("\n", $output) . " (Code: $returnCode)");
        }

        // Correction des droits après clonage
        exec("sudo chown -R www-data:www-data " . escapeshellarg($projectDestinationPath));
        exec("sudo chmod -R 775 " . escapeshellarg($projectDestinationPath));

        // Vérifier que le clonage a réussi
        if (!file_exists($projectDestinationPath . '/.git')) {
            throw new \Exception('Le repository n\'a pas été cloné correctement. Dossier .git manquant dans : ' . $projectDestinationPath);
        }

        \Log::info('Clonage Git réussi', [
            'gitUrl' => $gitUrl, // URL nettoyée
            'projectDestinationPath' => $projectDestinationPath,
            'projectName' => $sanitizedProjectName
        ]);

        return $projectDestinationPath;
    }

    /**
     * Nettoyer l'URL Git des caractères indésirables
     */
    private function sanitizeGitUrl(string $gitUrl): string
    {
        // Supprimer les espaces en début et fin
        $gitUrl = trim($gitUrl);
        
        // Supprimer les caractères de nouvelle ligne, tabulations et retours chariot
        $gitUrl = str_replace(["\n", "\r", "\t"], '', $gitUrl);
        
        // Supprimer les espaces supplémentaires à l'intérieur de l'URL
        $gitUrl = preg_replace('/\s+/', '', $gitUrl);
        
        // Vérifier que l'URL est valide après nettoyage
        if (empty($gitUrl)) {
            throw new \Exception('URL Git vide après nettoyage');
        }
        
        // Validation basique du format URL Git
        if (!preg_match('/^https?:\/\/.+\.git$|^git@.+\.git$/', $gitUrl)) {
            // Si pas d'extension .git, l'ajouter pour les URLs GitHub/GitLab
            if (preg_match('/^https?:\/\/(github|gitlab)\.com\/.+$/', $gitUrl)) {
                $gitUrl = rtrim($gitUrl, '/') . '.git';
            }
        }
        
        \Log::info('URL Git nettoyée', [
            'original_length' => strlen($gitUrl . "\n\r\t"), // Simulation pour debug
            'cleaned_url' => $gitUrl,
            'cleaned_length' => strlen($gitUrl)
        ]);
        
        return $gitUrl;
    }

 
    /**
     * Nettoyer le nom du projet pour créer un nom de dossier valide
     */
    private function sanitizeProjectName(string $projectName): string
    {
        // Vérifier que le nom n'est pas vide
        if (empty(trim($projectName))) {
            return 'project_' . time();
        }

        // Remplacer les espaces par des underscores
        $projectName = str_replace(' ', '_', $projectName);
        
        // Supprimer les caractères spéciaux et garder seulement alphanumériques, underscores et tirets
        $projectName = preg_replace('/[^a-zA-Z0-9_-]/', '', $projectName);
        
        // Convertir en minuscules
        $projectName = strtolower($projectName);
        
        // Limiter la longueur
        $projectName = substr($projectName, 0, 50);
        
        // S'assurer qu'il ne commence pas par un tiret ou underscore
        $projectName = ltrim($projectName, '-_');
        
        // S'assurer qu'il y a au moins un caractère après nettoyage
        if (empty($projectName)) {
            $projectName = 'project_' . time();
        }
        
        return $projectName;
    }




}

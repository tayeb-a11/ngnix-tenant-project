<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TenantSSHService
{
    private const SSH_PORT = 22;
    private const MAX_USERNAME_LENGTH = 20;
    private const PASSWORD_LENGTH = 12;
    
    /**
     * Créer un utilisateur SSH et son environnement chroot pour un tenant
     */
    public function createSSHUser(string $tenantName, string $subdomain): array
    {
        $username = $this->sanitizeUsername($tenantName);
        
        Log::info('Création utilisateur SSH demandée', [
            'tenant' => $tenantName,
            'username' => $username,
            'subdomain' => $subdomain
        ]);

        try {
            $this->cleanupExistingUser($username);
            $this->ensureHomeDirectoryPermissions();
            
            $sshPassword = $this->setupSSHUser($username, $tenantName);
            $this->setupChrootEnvironment($username, $tenantName);
            $this->configureSSHAccess($username);
            
            Log::info('Utilisateur SSH créé avec succès', [
                'tenant' => $tenantName,
                'username' => $username,
                'chroot_path' => "/home/$username"
            ]);
            
            return $this->buildConnectionInfo($username, $tenantName, $subdomain, $sshPassword);
            
        } catch (Exception $e) {
            Log::error('Erreur création utilisateur SSH', [
                'tenant' => $tenantName,
                'username' => $username,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Supprimer un utilisateur SSH avec nettoyage complet
     */
    public function removeSSHUser(string $username): void
    {
        try {
            Log::info('Suppression utilisateur SSH', ['username' => $username]);
            
            $this->killUserProcesses($username);
            $this->deleteUserAccount($username);
            $this->removeSSHConfig($username);
            $this->forceCleanupDirectory($username);
            
            Log::info('Utilisateur SSH supprimé avec succès', ['username' => $username]);
            
        } catch (Exception $e) {
            Log::error('Erreur suppression utilisateur SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }

    // ========================================
    // MÉTHODES PRIVÉES - UTILITAIRES
    // ========================================

    private function sanitizeUsername(string $tenantName): string
    {
        $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $tenantName));
        
        if (strlen($username) > self::MAX_USERNAME_LENGTH) {
            $username = substr($username, 0, self::MAX_USERNAME_LENGTH);
        }
        
        if (!preg_match('/^[a-z]/', $username)) {
            $username = 'u_' . $username;
        }
        
        return rtrim($username, '_');
    }

    private function userExists(string $username): bool
    {
        exec("id {$username} 2>/dev/null", $output, $returnCode);
        return $returnCode === 0;
    }

    private function generateSecurePassword(): string
    {
        return Str::random(self::PASSWORD_LENGTH);
    }

    private function buildConnectionInfo(string $username, string $tenantName, string $subdomain, string $sshPassword): array
    {
        return [
            'username' => $username,
            'tenant_name' => $tenantName,
            'chroot_path' => "/home/$username",
            'ssh_port' => self::SSH_PORT,
            'ssh_password' => $sshPassword,
            'connection_info' => [
                'ssh_command' => "ssh {$username}@{$subdomain}",
                'sftp_command' => "sftp {$username}@{$subdomain}"
            ]
        ];
    }

    // ========================================
    // MÉTHODES PRIVÉES - SETUP UTILISATEUR
    // ========================================

    private function cleanupExistingUser(string $username): void
    {
        if ($this->userExists($username)) {
            Log::warning('Utilisateur SSH existe déjà, suppression en cours', ['username' => $username]);
            $this->removeSSHUser($username);
            sleep(2);
        }
    }

    private function ensureHomeDirectoryPermissions(): void
    {
        try {
            $homeOwner = posix_getpwuid(fileowner('/home'));
            if ($homeOwner['name'] !== 'root') {
                $this->executeCommand("chown root:root /home");
            }
            
            $homePerms = fileperms('/home') & 0777;
            if ($homePerms !== 0755) {
                $this->executeCommand("chmod 755 /home");
            }
            
            Log::info('Permissions /home vérifiées et corrigées');
            
        } catch (Exception $e) {
            Log::warning('Erreur vérification permissions /home', ['error' => $e->getMessage()]);
        }
    }

    private function setupSSHUser(string $username, string $tenantName): string
    {
        $this->createUserAccount($username);
        $this->setupSSHDirectory($username);
        
        $sshPassword = $this->generateSecurePassword();
        $this->setUserPassword($username, $sshPassword);
        
        return $sshPassword;
    }

    private function createUserAccount(string $username): void
    {
        $output = $this->executeCommand("useradd -m -s /bin/bash {$username}");
        Log::info('Compte utilisateur SSH créé', ['username' => $username]);
    }

    private function setupSSHDirectory(string $username): void
    {
        $commands = [
            "mkdir -p /home/{$username}/.ssh",
            "chown {$username}:{$username} /home/{$username}/.ssh",
            "chmod 700 /home/{$username}/.ssh"
        ];
        
        foreach ($commands as $command) {
            $this->executeCommand($command, false);
        }
    }

    private function setUserPassword(string $username, string $password): void
    {
        $tempFile = '/tmp/passwd_' . uniqid();
        file_put_contents($tempFile, "{$username}:{$password}");
        
        try {
            $this->executeCommand("chpasswd < {$tempFile}");
            Log::info('Mot de passe SSH défini avec succès', ['username' => $username]);
        } finally {
            unlink($tempFile);
        }
    }

    // ========================================
    // MÉTHODES PRIVÉES - ENVIRONNEMENT CHROOT
    // ========================================

    private function setupChrootEnvironment(string $username, string $tenantName): void
    {
        $chrootPath = "/home/$username";
        
        Log::info('Création environnement chroot', [
            'username' => $username,
            'chroot_path' => $chrootPath
        ]);
        
        $this->createChrootStructure($chrootPath);
        $this->installSystemBinaries($chrootPath);
        $this->createConfigFiles($chrootPath, $username, $tenantName);
        $this->setChrootPermissions($chrootPath, $username);
    }

    private function createChrootStructure(string $chrootPath): void
    {
        $directories = [
            'bin', 'etc', 'lib', 'lib64', 'usr/bin', 'usr/lib', 'usr/lib64',
            'tmp', 'htdocs', 'dev', 'proc', 'var/log'
        ];
        
        foreach ($directories as $dir) {
            $this->executeCommand("mkdir -p {$chrootPath}/{$dir}", false);
        }
        
        $this->createEssentialDevices($chrootPath);
        Log::info('Structure chroot créée', ['directories' => count($directories)]);
    }

    private function createEssentialDevices(string $chrootPath): void
    {
        $devices = [
            ['null', 'c', '1', '3'],
            ['zero', 'c', '1', '5'],
            ['random', 'c', '1', '8'],
            ['urandom', 'c', '1', '9']
        ];
        
        foreach ($devices as [$name, $type, $major, $minor]) {
            exec("sudo mknod {$chrootPath}/dev/{$name} {$type} {$major} {$minor} 2>/dev/null");
            exec("sudo chmod 666 {$chrootPath}/dev/{$name} 2>/dev/null");
        }
    }

    private function installSystemBinaries(string $chrootPath): void
    {
        $essentialBinaries = [
            '/bin/bash', '/bin/sh', '/bin/ls', '/bin/cat', '/bin/echo',
            '/bin/pwd', '/bin/mkdir', '/bin/rm', '/bin/cp', '/bin/mv',
            '/usr/bin/nano', '/usr/bin/vi'
        ];
        
        foreach ($essentialBinaries as $binary) {
            if (file_exists($binary)) {
                $this->copyBinaryWithDependencies($binary, $chrootPath);
            }
        }
        
        $this->copySystemConfigFiles($chrootPath);
        Log::info('Binaires système installés');
    }

    private function copyBinaryWithDependencies(string $binary, string $chrootPath): void
    {
        $targetDir = dirname($chrootPath . $binary);
        $this->executeCommand("mkdir -p {$targetDir}", false);
        $this->executeCommand("cp {$binary} {$chrootPath}{$binary}", false);
        
        $this->copyLibraryDependencies($binary, $chrootPath);
    }

    private function copyLibraryDependencies(string $binary, string $chrootPath): void
    {
        exec("ldd {$binary} 2>/dev/null", $output, $returnCode);
        
        if ($returnCode === 0) {
            foreach ($output as $line) {
                $libPath = $this->extractLibraryPath($line);
                if ($libPath && file_exists($libPath)) {
                    $targetDir = $chrootPath . dirname($libPath);
                    $this->executeCommand("mkdir -p {$targetDir}", false);
                    $this->executeCommand("cp {$libPath} {$targetDir}/", false);
                }
            }
        }
    }

    private function extractLibraryPath(string $line): ?string
    {
        if (preg_match('/=>\s+(.+?)\s+\(/', $line, $matches)) {
            return trim($matches[1]);
        }
        
        if (preg_match('/^\s*(.+?)\s+\(/', $line, $matches)) {
            $libPath = trim($matches[1]);
            return (strpos($libPath, '/') === 0) ? $libPath : null;
        }
        
        return null;
    }

    private function copySystemConfigFiles(string $chrootPath): void
    {
        $configFiles = ['/etc/passwd', '/etc/group', '/etc/hosts', '/etc/resolv.conf', '/etc/nsswitch.conf'];
        
        foreach ($configFiles as $configFile) {
            if (file_exists($configFile)) {
                $targetPath = $chrootPath . $configFile;
                $this->executeCommand("mkdir -p " . dirname($targetPath), false);
                $this->executeCommand("cp {$configFile} {$targetPath}", false);
            }
        }
    }

    private function createConfigFiles(string $chrootPath, string $username, string $tenantName): void
    {
        $userHomeInChroot = $chrootPath . '/home/' . $username;
        $this->executeCommand("mkdir -p {$userHomeInChroot}", false);
        
        $bashrcContent = $this->generateBashrcContent($username, $tenantName);
        $profileContent = $this->generateProfileContent();
        
        $this->writeConfigFiles($userHomeInChroot, $chrootPath, $username, $bashrcContent, $profileContent);
        
        Log::info('Fichiers de configuration créés', [
            'username' => $username,
            'user_home_chroot' => $userHomeInChroot
        ]);
    }

    private function generateBashrcContent(string $username, string $tenantName): string
    {
        return "#!/bin/bash
# Bashrc pour environnement chroot - Tenant: {$tenantName}

export PATH=/bin:/usr/bin
export HOME=/htdocs
export USER={$username}
export TENANT='{$tenantName}'
export SHELL=/bin/bash

export PS1='\\[\\033[01;32m\\]{$tenantName}\\[\\033[00m\\]@\\[\\033[01;34m\\]chroot\\[\\033[00m\\]:\\[\\033[01;34m\\]\\w\\[\\033[00m\\]$ '

show_welcome() {
    clear
    echo -e '\\033[1;36m================================\\033[0m'
    echo -e '\\033[1;32m  Bienvenue {$tenantName}!\\033[0m'
    echo -e '\\033[1;36m================================\\033[0m'
    echo -e '\\033[1;33mTenant:\\033[0m {$tenantName}'
    echo -e '\\033[1;33mUtilisateur:\\033[0m {$username}'
    echo -e '\\033[1;33mRépertoire:\\033[0m /htdocs'
    echo -e '\\033[1;36m================================\\033[0m'
    echo ''
}

case \$- in
    *i*) show_welcome && cd /htdocs ;;
esac

# Aliases utiles
alias ll='ls -la'
alias la='ls -A'
alias l='ls -CF'
alias ..='cd ..'
alias home='cd /htdocs'
";
    }

    private function generateProfileContent(): string
    {
        return "#!/bin/bash
# Profile pour environnement chroot

if [ -f ~/.bashrc ]; then
    source ~/.bashrc
fi
";
    }

    private function writeConfigFiles(string $userHomeInChroot, string $chrootPath, string $username, string $bashrcContent, string $profileContent): void
    {
        $tempFiles = [
            "/tmp/bashrc_{$username}" => $bashrcContent,
            "/tmp/profile_{$username}" => $profileContent,
            "/tmp/bash_profile_{$username}" => $profileContent
        ];
        
        foreach ($tempFiles as $tempFile => $content) {
            file_put_contents($tempFile, $content);
        }
        
        $commands = [
            "cp /tmp/bashrc_{$username} {$userHomeInChroot}/.bashrc",
            "cp /tmp/profile_{$username} {$userHomeInChroot}/.profile",
            "cp /tmp/bash_profile_{$username} {$userHomeInChroot}/.bash_profile",
            "cp /tmp/bashrc_{$username} {$chrootPath}/etc/bash.bashrc",
            "chown {$username}:{$username} {$userHomeInChroot}/.bashrc",
            "chown {$username}:{$username} {$userHomeInChroot}/.profile",
            "chown {$username}:{$username} {$userHomeInChroot}/.bash_profile",
            "chmod 644 {$userHomeInChroot}/.bashrc",
            "chmod 644 {$userHomeInChroot}/.profile",
            "chmod 644 {$userHomeInChroot}/.bash_profile"
        ];
        
        foreach ($commands as $command) {
            $this->executeCommand($command, false);
        }
        
        foreach (array_keys($tempFiles) as $tempFile) {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    private function setChrootPermissions(string $chrootPath, string $username): void
    {
        $commands = [
            "chown root:root {$chrootPath}",
            "chmod 755 {$chrootPath}",
            "chown {$username}:{$username} {$chrootPath}/htdocs",
            "chmod 755 {$chrootPath}/htdocs",
            "chmod 1777 {$chrootPath}/tmp",
            "chown -R {$username}:{$username} {$chrootPath}/home/{$username}",
            "chmod 755 {$chrootPath}/home/{$username}"
        ];
        
        foreach ($commands as $command) {
            $this->executeCommand($command, false);
        }
        
        Log::info('Permissions chroot configurées', ['username' => $username]);
    }

    // ========================================
    // MÉTHODES PRIVÉES - CONFIGURATION SSH
    // ========================================

    private function configureSSHAccess(string $username): void
    {
        $chrootPath = "/home/{$username}";
        $sshConfig = $this->generateSSHConfig($username, $chrootPath);
        
        if (!$this->isSSHConfigExists($username)) {
            $this->addSSHConfig($sshConfig);
            $this->reloadSSHService();
            
            Log::info('Configuration SSH ajoutée', [
                'username' => $username,
                'ssh_enabled' => true,
                'sftp_enabled' => true
            ]);
        } else {
            Log::info('Configuration SSH déjà présente', ['username' => $username]);
        }
    }

    private function generateSSHConfig(string $username, string $chrootPath): string
    {
        return "
# Configuration chroot pour {$username}
Match User {$username}
    ChrootDirectory {$chrootPath}
    AllowTcpForwarding no
    X11Forwarding no
    PasswordAuthentication yes
    PermitTTY yes

";
    }

    private function isSSHConfigExists(string $username): bool
    {
        $currentConfig = file_get_contents('/etc/ssh/sshd_config');
        return strpos($currentConfig, "Match User {$username}") !== false;
    }

    private function addSSHConfig(string $sshConfig): void
    {
        file_put_contents('/tmp/ssh_config_add', $sshConfig);
        $this->executeCommand("tee -a /etc/ssh/sshd_config < /tmp/ssh_config_add");
        unlink('/tmp/ssh_config_add');
    }

    private function reloadSSHService(): void
    {
        $this->executeCommand("systemctl reload ssh", false);
    }

    // ========================================
    // MÉTHODES PRIVÉES - SUPPRESSION
    // ========================================

    private function killUserProcesses(string $username): void
    {
        exec("sudo pkill -u {$username} 2>/dev/null");
        sleep(1);
    }

    private function deleteUserAccount(string $username): void
    {
        $this->executeCommand("userdel -r {$username}", false);
    }

    private function forceCleanupDirectory(string $username): void
    {
        exec("sudo rm -rf /home/{$username} 2>/dev/null");
    }

    private function removeSSHConfig(string $username): void
    {
        try {
            $sshdConfigPath = '/etc/ssh/sshd_config';
            $configContent = file_get_contents($sshdConfigPath);
            
            $pattern = "/\n# Configuration chroot pour {$username}\nMatch User {$username}.*?\n\n/s";
            $newContent = preg_replace($pattern, "", $configContent);
            
            if ($newContent !== $configContent) {
                file_put_contents($sshdConfigPath, $newContent);
                $this->reloadSSHService();
                Log::info('Configuration SSH supprimée', ['username' => $username]);
            }
            
        } catch (Exception $e) {
            Log::warning('Erreur suppression config SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }

    // ========================================
    // MÉTHODE UTILITAIRE - EXÉCUTION COMMANDES
    // ========================================

    private function executeCommand(string $command, bool $throwOnError = true): array
    {
        exec("sudo {$command} 2>&1", $output, $returnCode);
        
        if ($throwOnError && $returnCode !== 0) {
            $error = implode("\n", $output);
            throw new Exception("Erreur exécution commande '{$command}': {$error}");
        }
        
        if ($returnCode !== 0) {
            Log::warning('Commande échouée (non critique)', [
                'command' => $command,
                'output' => $output,
                'return_code' => $returnCode
            ]);
        }
        
        return $output;
    }
}

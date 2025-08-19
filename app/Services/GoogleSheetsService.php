<?php
namespace App\Services;

use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\ValueRange;
use Google\Service\Sheets\Request;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use App\Models\Tenant;
use App\Models\Projet;
use Carbon\Carbon;

class GoogleSheetsService
{
    protected $client;
    protected $service;
    protected $spreadsheetId;

    public function __construct()
    {
        $this->spreadsheetId = env('GOOGLE_SHEET_ID', '1t9oBsYwWsOiU8GxdLBwWsLQStAVQ2IbwzIZmKsRU58Q');
        
        if (empty($this->spreadsheetId)) {
            throw new \Exception('GOOGLE_SHEET_ID environment variable is required');
        }

        $this->client = new Client();
        $this->client->setApplicationName('Laravel Google Sheets Integration');
        $this->client->setScopes([Sheets::SPREADSHEETS]);
        $this->client->setAuthConfig(storage_path('app/google-credentials.json'));
        $this->service = new Sheets($this->client);
    }

    /**
     * Ajouter un utilisateur dans un sheet spécifique par projet
     */
    public function addUserToProjectSheet(Tenant $tenant, Projet $projet)
    {
        if (!$tenant || !$projet) {
            throw new \InvalidArgumentException('Tenant and Projet are required');
        }

        try {
            // Créer/vérifier le sheet
            $sheetName = $this->sanitizeSheetName($projet->nom_projet);
            $this->ensureSheetExists($sheetName);
            
            // Préparer et insérer les données
            $values = [[
                $tenant->name ?? '',
                $tenant->email ?? '',
                $tenant->subdomain ?? '',
                $this->formatDate($tenant->subscription_expire_at),
                $projet->nom_projet ?? '',
                $tenant->database ?? '',
                $tenant->folder_path ?? '',
                now()->format('d/m/Y H:i:s'),
            ]];

            $body = new ValueRange(['values' => $values]);
            $this->service->spreadsheets_values->append(
                $this->spreadsheetId,
                $sheetName . '!A:H',
                $body,
                ['valueInputOption' => 'RAW']
            );

            return true;

        } catch (\Exception $e) {
            \Log::error('Erreur ajout Google Sheets', [
                'tenant_id' => $tenant->id ?? null,
                'projet_id' => $projet->id ?? null,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Formater la date pour Google Sheets
     */
    private function formatDate($date)
    {
        if (!$date) return 'Non définie';
        
        try {
            if ($date instanceof Carbon || $date instanceof \DateTime) {
                return $date->format('d/m/Y H:i:s');
            }
            return Carbon::parse($date)->format('d/m/Y H:i:s');
        } catch (\Exception $e) {
            return 'Date invalide';
        }
    }

    /**
     * Nettoyer le nom du sheet
     */
    private function sanitizeSheetName($name)
    {
        if (empty($name)) return 'Projet_Default';
        
        $cleanName = preg_replace('/[\[\]*\/\\\?:]/', '_', $name);
        $cleanName = substr($cleanName, 0, 31);
        
        return empty(trim($cleanName)) ? 'Projet_Default' : trim($cleanName);
    }

    /**
     * Vérifier/créer le sheet avec headers
     */
    private function ensureSheetExists($sheetName)
    {
        $spreadsheet = $this->service->spreadsheets->get($this->spreadsheetId);
        $existingSheets = collect($spreadsheet->getSheets())->pluck('properties.title')->toArray();

        if (!in_array($sheetName, $existingSheets)) {
            // Créer le sheet
            $request = new Request([
                'addSheet' => [
                    'properties' => ['title' => $sheetName]
                ]
            ]);

            $batchRequest = new BatchUpdateSpreadsheetRequest(['requests' => [$request]]);
            $this->service->spreadsheets->batchUpdate($this->spreadsheetId, $batchRequest);

            // Ajouter les headers
            $headers = [[
                'Nom de l\'entreprise', 'Email Admin', 'Sous-domaine', 'Date d\'expiration',
                'Projet', 'Base de données', 'Dossier', 'Date de création'
            ]];

            $headerBody = new ValueRange(['values' => $headers]);
            $this->service->spreadsheets_values->update(
                $this->spreadsheetId,
                $sheetName . '!A1:H1',
                $headerBody,
                ['valueInputOption' => 'RAW']
            );
        }
    }
}

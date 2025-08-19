<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\Projet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use App\Mail\CustomVerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\URL;
use App\Services\TenantService;
use App\Mail\TenantSuccessMail;
use Illuminate\Support\Facades\Log;

class TenantRegistrationController extends Controller
{
    protected $tenantService;

    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    public function showRegistrationForm(Request $request)
    {
        try {
            \Log::info('Début showRegistrationForm');
            
            // Vérifier que le modèle existe
            if (!class_exists(\App\Models\Projet::class)) {
                throw new \Exception('Modèle Projet non trouvé');
            }
            
            $projets = Projet::all();
            \Log::info('Projets récupérés', ['count' => $projets->count()]);
            
            $selectedProjetId = $request->query('projet_id');
            
            // Validation du projet_id
            if ($selectedProjetId && !is_numeric($selectedProjetId)) {
                $selectedProjetId = null;
            }
            
            if ($selectedProjetId && !$projets->where('id', $selectedProjetId)->first()) {
                \Log::warning('Projet ID invalide', ['projet_id' => $selectedProjetId]);
                $selectedProjetId = null;
            }
            
            // Vérifier que la vue existe
            if (!view()->exists('auth.tenant-register')) {
                throw new \Exception('Vue auth.tenant-register non trouvée');
            }
            
            return view('auth.tenant-register', [
                'projets' => $projets,
                'projet_id' => $selectedProjetId
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Erreur showRegistrationForm', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->url(),
                'params' => $request->all()
            ]);
            
            // En mode debug, montrer l'erreur
            if (config('app.debug')) {
                throw $e;
            }
            
            // Sinon, rediriger avec erreur
            return redirect('/')->withErrors([
                'error' => 'Impossible de charger le formulaire d\'inscription.'
            ]);
        }
    }

    public function showSuccessPage()
    {
        try {
            // Check if session data is available
            if (!session('tenant_name') || !session('login_url')) {
                Log::warning('Success page accessed without session data');
                return redirect()->route('tenant.register')
                    ->with('info', 'Session expirée. Veuillez créer un nouvel espace.');
            }

            $subdomain = session('subdomain');
            $sshUser = $subdomain;
            $chrootPath = '/home/' . $sshUser;

            $tenant_name = $subdomain;
            $admin_email = session('admin_email');
            
            return view('auth.tenant-success', [
                'tenant_name'   => $tenant_name,
                'admin_email'   => $admin_email,
                'folder_path'   => session('folder_path'),
                'ssh_username'  => $sshUser,
                'chroot_path'   => $chrootPath,
                'subdomain'     => $subdomain,
                'login_url'     => session('login_url'),
                'ssh_port'      => 22,
                'ssh_password'  => session('ssh_password'),
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in showSuccessPage', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->route('tenant.register')
                ->with('error', 'Une erreur est survenue. Veuillez réessayer.');
        }
    }

    public function register(Request $request)
    {
        try {
            Log::info('Début de création tenant', [
                'company_name' => $request->input('company_name'),
                'admin_email' => $request->input('admin_email')
            ]);

            $validator = Validator::make($request->all(), [
                'company_name' => 'required|string|max:255',
                'admin_name' => 'required|string|max:255',
                'admin_email' => 'required|string|email|max:255',
                'admin_password' => ['required', 'confirmed', Password::min(8)],
                'projet_id' => 'required|exists:projets,id',
            ]);

            if ($validator->fails()) {
                Log::warning('Validation échouée', $validator->errors()->toArray());
                return redirect()->route('tenant.register', ['projet_id' => $request->input('projet_id')])
                            ->withErrors($validator)
                            ->withInput();
            }

            $validated = $validator->validated();
            
            $companyName = trim($validated['company_name']);
            $subdomain = Str::slug($companyName, '_');
            
            Log::info('Vérification existence tenant', [
                'company_name_original' => $companyName,
                'company_name_lower' => strtolower($companyName),
                'subdomain' => $subdomain
            ]);

            // Check if tenant exists
            if ($this->tenantExists($companyName, $subdomain)) {
                Log::warning('Tenant existant détecté avant création', [
                    'company_name' => $companyName,
                    'subdomain' => $subdomain
                ]);

                return redirect()->route('tenant.register', ['projet_id' => $request->input('projet_id')])
                    ->withErrors(['company_name' => 'Ce nom d\'entreprise existe déjà.'])
                    ->with('show_login_btn', true)
                    ->withInput();
            }

            $validated['subdomain'] = $subdomain;

            Log::info('Création tenant - données validées', [
                'company_name' => $companyName,
                'subdomain' => $subdomain,
                'admin_email' => $validated['admin_email']
            ]);

            // Create tenant through service
            Log::info('Appel du service de création tenant');
            $result = $this->tenantService->createTenant($validated);
            
            Log::info('Tenant créé avec succès', [
                'result_keys' => array_keys(is_array($result) ? $result : [])
            ]);

            // Process result
            if ($result instanceof \Illuminate\Http\JsonResponse) {
                $data = $result->getData(true);
            } else {
                $data = $result;
            }

            // Send success email
            try {
                Mail::to($data['admin_email'])->send(new TenantSuccessMail(
                    $data['tenant_name'] ?? $data['subdomain'] ?? '',
                    $validated['admin_name'] ?? '',
                    $data['admin_email'] ?? '',
                    $data['folder_path'] ?? '',
                    $data['subdomain'] ?? '',
                    $data['login_url'] ?? '',
                    $data['ssh_username'] ?? '',
                    $data['ssh_password'] ?? '',
                    $data['ssh_port'] ?? 22,
                    $data['chroot_path'] ?? ''
                ));
                
                Log::info('Email de succès envoyé', ['email' => $data['admin_email']]);
            } catch (\Exception $e) {
                Log::error('Erreur envoi email', ['message' => $e->getMessage()]);
                // Continue even if email fails
            }

            // Store information in flash session for success page
            return redirect()->route('tenant.register.success')->with([
                'tenant_name' => $data['tenant_name'] ?? $data['subdomain'] ?? '',
                'login_url' => $data['login_url'] ?? '',
                'admin_email' => $data['admin_email'] ?? '',
                'folder_path' => $data['folder_path'] ?? '',
                'subdomain' => $data['subdomain'] ?? '',
                'ssh_username' => $data['ssh_username'] ?? '',
                'ssh_password' => $data['ssh_password'] ?? '',
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur création tenant', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return redirect()->route('tenant.register', ['projet_id' => $request->input('projet_id')])
                ->withErrors(['error' => 'Une erreur est survenue lors de la création de votre espace: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Check if tenant exists without using transactions
     */
    private function tenantExists(string $companyName, string $subdomain): bool
    {
        try {
            // Exact match (case sensitive)
            $exactMatch = Tenant::where('name', $companyName)->exists();
            
            // Case insensitive match
            $caseInsensitiveMatch = Tenant::whereRaw('LOWER(name) = ?', [strtolower($companyName)])->exists();
            
            // Subdomain match
            $subdomainMatch = Tenant::where('subdomain', $subdomain)->exists();

            Log::info('Résultats vérifications existence', [
                'exact_match' => $exactMatch,
                'case_insensitive_match' => $caseInsensitiveMatch,
                'subdomain_match' => $subdomainMatch,
                'generated_subdomain' => $subdomain
            ]);

            return $exactMatch || $caseInsensitiveMatch || $subdomainMatch;

        } catch (\Exception $e) {
            Log::error('Erreur lors de la vérification existence tenant', [
                'error' => $e->getMessage(),
                'company_name' => $companyName,
                'subdomain' => $subdomain
            ]);
            
            // In case of error, assume it doesn't exist to not block creation
            return false;
        }
    }

    /**
     * Check tenant existence via AJAX - VERSION CORRIGÉE
     */
    public function checkTenantExists(Request $request)
    {
        try {
            // Log de debug pour voir ce qui arrive
            Log::info('Début checkTenantExists AJAX', [
                'method' => $request->method(),
                'content_type' => $request->header('Content-Type'),
                'raw_input' => $request->getContent(),
                'all_input' => $request->all()
            ]);

            // Validation du format de la requête
            if (!$request->isMethod('post')) {
                return response()->json([
                    'exists' => false,
                    'error' => 'Méthode non autorisée'
                ], 405);
            }

            // Vérifier le token CSRF
            if (!$request->hasValidSignature() && !$request->header('X-CSRF-TOKEN')) {
                Log::warning('Token CSRF manquant dans la requête AJAX');
            }

            // Validation et extraction du nom de l'entreprise
            $validator = Validator::make($request->all(), [
                'company_name' => 'required|string|min:1|max:255'
            ]);

            if ($validator->fails()) {
                Log::warning('Validation échouée pour checkTenantExists', [
                    'errors' => $validator->errors()->toArray(),
                    'input' => $request->all()
                ]);
                
                return response()->json([
                    'exists' => false,
                    'error' => 'Nom d\'entreprise invalide',
                    'validation_errors' => $validator->errors()
                ], 422);
            }

            $companyName = trim($validator->validated()['company_name']);
            
            // Générer le sous-domaine comme dans la méthode register
            $subdomain = Str::slug($companyName, '_');

            Log::info('Vérification existence tenant via AJAX', [
                'company_name_original' => $companyName,
                'company_name_cleaned' => $companyName,
                'subdomain_generated' => $subdomain,
                'company_name_length' => strlen($companyName)
            ]);

            // Vérifier si le nom est trop court
            if (strlen($companyName) < 2) {
                return response()->json([
                    'exists' => false,
                    'error' => 'Nom trop court'
                ]);
            }

            // Faire la vérification d'existence
            $exists = $this->tenantExists($companyName, $subdomain);
            
            Log::info('Résultat vérification existence AJAX', [
                'company_name' => $companyName,
                'subdomain' => $subdomain,
                'exists' => $exists
            ]);

            // Réponse JSON standardisée
            return response()->json([
                'exists' => $exists,
                'company_name' => $companyName,
                'subdomain' => $subdomain,
                'message' => $exists ? 'Ce nom d\'entreprise existe déjà' : 'Nom d\'entreprise disponible'
            ], 200);
            
        } catch (\Exception $e) {
            Log::error('Erreur dans checkTenantExists', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            
            // Retourner une réponse d'erreur JSON
            return response()->json([
                'exists' => false,
                'error' => 'Erreur serveur lors de la vérification',
                'debug_message' => config('app.debug') ? $e->getMessage() : 'Erreur interne'
            ], 500);
        }
    }
}

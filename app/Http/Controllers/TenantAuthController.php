<?php
// NOTE: Apply 'subscription.expired' middleware to protected tenant routes after login to enforce subscription checks.
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TenantAuthController extends Controller
{
    public function showLoginForm(Request $request)
    {
        $projet_id = $request->query('projet'); // pour pré-remplir si besoin
        return view('auth.tenant-login', compact('projet_id'));
    }
    
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);

            $email = $request->email;
            $password = $request->password;

            // ✅ CONDITION SPÉCIALE POUR L'ADMIN
            if ($email === 'contact@cokitana.com' && $password === 'cokitana123@!') {
                Log::info('Connexion administrateur détectée', ['email' => $email]);
                return redirect()->away('https://cokitana.ddnsfree.com/admin');
            }

            // ✅ PROCESSUS NORMAL - Recherche du tenant par email
            $tenant = Tenant::where('email', $email)->first();
            
            if (!$tenant) {
                return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.'])->withInput();
            }
            
            // Vérification du mot de passe
            if (!Hash::check($password, $tenant->password)) {
                return back()->withErrors(['password' => 'Mot de passe incorrect.'])->withInput();
            }
            
            // Vérification de l'expiration de l'abonnement
            if ($tenant->subscription_expire_at && $tenant->subscription_expire_at->isPast()) {
                Log::warning('Tentative de connexion avec abonnement expiré', ['tenant_id' => $tenant->id]);
                return redirect()->route('tenant.subscription.expired')->withErrors(['subscription' => 'Votre abonnement a expiré.']);
            }
            
            // Vérification que le subdomain existe
            if (!$tenant->subdomain) {
                return back()->withErrors(['general' => 'Configuration de l\'espace incomplète. Contactez le support.'])->withInput();
            }
            
            // Génération du token et redirection
            $subdomain = $tenant->subdomain;
            $token = Str::random(40);
            
            // Stocker le token temporairement avec les données du tenant (ex: 2 minutes)
            $tokenData = [
                'tenant_id' => $tenant->id,
                'subdomain' => $subdomain,
                'email' => $tenant->email
            ];
            Cache::put('dashboard_token_' . $token, $tokenData, now()->addMinutes(2));
            
            // Rediriger avec le token dans l'URL
            $dashboardUrl = "https://$subdomain.cokitana.ddnsfree.com/dashboard?token=$token";
            return redirect()->away($dashboardUrl);
            
        } catch (\Exception $e) {
            Log::error('Erreur lors de la connexion tenant', [
                'error' => $e->getMessage(),
                'email' => $request->email ?? 'N/A'
            ]);
            
            return back()->withErrors(['general' => 'Une erreur s\'est produite lors de la connexion. Veuillez réessayer.'])->withInput();
        }
    }
}

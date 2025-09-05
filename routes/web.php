<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TenantRegistrationController;
use App\Http\Controllers\TenantAuthController;
use App\Models\Projet;

// Route d'accueil
Route::get('/', function () {
    $projets = \App\Models\Projet::all();
    return view('welcome', compact('projets'));
});

// Routes d'inscription du locataire
Route::get('/register/tenant', [TenantRegistrationController::class, 'showRegistrationForm'])->name('tenant.register');
Route::post('/register/tenant', [TenantRegistrationController::class, 'register'])->name('tenant.register.submit');
Route::get('/register/tenant/success', [TenantRegistrationController::class, 'showSuccessPage'])->name('tenant.register.success');
Route::post('/check-tenant-exists', [TenantRegistrationController::class, 'checkTenantExists'])
    ->name('tenant.check.exists')
    ->middleware(['web']);

Route::get('/test-key', function () {
    return config('app.key');
});

Route::get('/log-test', function () {
    \Log::info('Test log route');
    return 'ok';
});

// Routes d'authentification tenant
Route::get('/tenant/login', [TenantAuthController::class, 'showLoginForm'])->name('tenant.login');
Route::post('/tenant/login', [TenantAuthController::class, 'login'])->name('tenant.login.submit');
Route::get('/tenant/subscription-expired', function () {
    return view('auth.tenant-subscription-expired');
})->name('tenant.subscription.expired');

// Route pour l'admin panel (redirection après authentification admin)
Route::get('/admin-panel', function () {
    // Redirection vers l'application admin Laravel séparée
    return redirect()->away('https://cokitana.ddnsfree.com/admin');
});

// À la fin de votre fichier web.php, ajoutez :
Route::get('/debug-tenant', function () {
    try {
        // Test connexion DB
        DB::connection()->getPdo();
        echo "✅ Connexion DB OK<br>";
        
        // Test modèles
        $projetsCount = \App\Models\Projet::count();
        echo "✅ Modèle Projet OK - {$projetsCount} projets<br>";
        
        $tenantsCount = \App\Models\Tenant::count();
        echo "✅ Modèle Tenant OK - {$tenantsCount} tenants<br>";
        
        // Test services
        app(\App\Services\TenantFolderService::class);
        echo "✅ TenantFolderService résolu<br>";
        
        app(\App\Services\TenantService::class);
        echo "✅ TenantService résolu<br>";
        
        // Test vue
        if (view()->exists('auth.tenant-register')) {
            echo "✅ Vue tenant-register existe<br>";
        } else {
            echo "❌ Vue tenant-register MANQUANTE<br>";
        }
        
        echo "<hr>";
        echo "APP_ENV: " . env('APP_ENV') . "<br>";
        echo "APP_DEBUG: " . env('APP_DEBUG') . "<br>";
        
    } catch (\Exception $e) {
        echo "❌ ERREUR: " . $e->getMessage() . "<br>";
        echo "Fichier: " . $e->getFile() . ":" . $e->getLine() . "<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
});

// Test spécifique de votre route
Route::get('/debug-registration-form', function (Request $request) {
    try {
        $folderService = app(\App\Services\TenantFolderService::class);
        $tenantService = app(\App\Services\TenantService::class);
        $controller = new \App\Http\Controllers\TenantRegistrationController($folderService, $tenantService);
        
        echo "Test appel méthode...<br>";
        $result = $controller->showRegistrationForm($request);
        echo "✅ Méthode OK - Type: " . get_class($result) . "<br>";
        
        return $result;
        
    } catch (\Exception $e) {
        echo "❌ ERREUR: " . $e->getMessage() . "<br>";
        echo "Fichier: " . $e->getFile() . ":" . $e->getLine() . "<br>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
});

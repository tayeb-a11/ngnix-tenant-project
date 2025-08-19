<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Cokitana</title>
    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tenant-login.css') }}">
</head>
<body>
    <!-- Page Container -->
    <div class="page-container">
        <!-- Formulaire -->
        <div class="form-container">
            <div class="main-container">
                <!-- Section Brand (Logo + Nom) -->
                <div class="brand-section">
                    <img src="https://cokitana.ddnsfree.com/logo.webp" alt="cokitana logo" class="logo">
                    <span class="company-name">Cokitana</span>
                </div>

                <h1>Connexion à votre espace</h1>
                <p class="subtitle">Accédez à votre environnement professionnel</p>

                <!-- Barre de progression -->
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%" id="progressBar"></div>
                </div>

                {{-- Affichage des erreurs --}}
                @if(session('error') || $errors->any())
                    <div class="alert alert-danger">
                        @if(session('error'))
                            <div class="error-item">{{ session('error') }}</div>
                        @endif
                        @if($errors->has('general'))
                            <div class="error-item">{{ $errors->first('general') }}</div>
                        @endif
                        @if($errors->has('subscription'))
                            <div class="error-item">{{ $errors->first('subscription') }}</div>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('tenant.login.submit') }}">
                    @csrf

                    <div class="form-group {{ $errors->has('email') ? 'has-error' : '' }}">
                        <label for="email" class="required">Adresse email</label>
                        <div class="input-wrapper">
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   class="form-control"
                                   placeholder="john@exemple.com" 
                                   value="{{ old('email') }}" 
                                   required>
                            <div class="input-icon">✉️</div>
                        </div>
                        @if($errors->has('email'))
                            <div class="field-error">{{ $errors->first('email') }}</div>
                        @endif
                    </div>

                    <div class="form-group {{ $errors->has('password') ? 'has-error' : '' }}">
                        <label for="password" class="required">Mot de passe</label>
                        <div class="input-wrapper">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control"
                                   placeholder="••••••••" 
                                   required>
                            <!-- Bouton fixe pour éviter d'être supprimé -->
                            <button type="button" 
                                    id="togglePassword" 
                                    title="Afficher le mot de passe" 
                                    aria-label="Afficher le mot de passe" 
                                    style="padding:0; margin:0; border:none; background:transparent;">
                                <svg xmlns="http://www.w3.org/2000/svg" 
                                     width="18" 
                                     height="18" 
                                     viewBox="0 0 24 24" 
                                     fill="none" 
                                     stroke="currentColor" 
                                     stroke-width="2" 
                                     stroke-linecap="round" 
                                     stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        @if($errors->has('password'))
                            <div class="field-error">{{ $errors->first('password') }}</div>
                        @endif
                    </div>

                    <!-- Remember Me Checkbox -->
                    <label class="remember-me">
                        <input type="checkbox" 
                               name="remember" 
                               id="remember" 
                               {{ old('remember') ? 'checked' : '' }}>
                        <span class="checkmark"></span>
                        <span class="remember-me-label">Se souvenir de moi</span>
                    </label>

                    <button type="submit">Se connecter</button>
                </form>

                <div>
                    <a href="{{ route('tenant.register') }}">Créer un compte</a>
                </div>
            </div>
        </div>

        <!-- Section visuelle -->
        <div class="visual-section">
            <div class="visual-bg"></div>
            <div class="floating-particles">
                <div class="particle" style="left: 10%; animation-delay: 0s;"></div>
                <div class="particle" style="left: 20%; animation-delay: 2s;"></div>
                <div class="particle" style="left: 30%; animation-delay: 4s;"></div>
                <div class="particle" style="left: 40%; animation-delay: 6s;"></div>
                <div class="particle" style="left: 50%; animation-delay: 8s;"></div>
                <div class="particle" style="left: 60%; animation-delay: 10s;"></div>
                <div class="particle" style="left: 70%; animation-delay: 12s;"></div>
                <div class="particle" style="left: 80%; animation-delay: 14s;"></div>
            </div>

            <div class="visual-content">
                <div class="visual-icon">🏢</div>
                <h2 class="visual-title">Votre Espace Professionnel</h2>
                <p class="visual-subtitle">Tout ce dont vous avez besoin pour réussir</p>

                <div class="features-list">
                    <div class="feature-item">
                        <div class="feature-icon">⚡</div>
                        <span>Déploiement rapide</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">🔧</div>
                        <span>Configuration automatique</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">📊</div>
                        <span>Tableau de bord intuitif</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">🔒</div>
                        <span>Sécurité avancée</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Debug mode --}}
    @if(config('app.debug') && $errors->any())
        <div style="margin-top: 20px; padding: 10px; background: #f5f5f5; border: 1px solid #ddd; font-family: monospace; font-size: 12px;">
            <strong>Debug - Toutes les erreurs :</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <script src="{{ asset('js/tenant-login.js') }}"></script>
</body>
</html>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer votre Espace Professionnel - Cokitana</title>
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,700&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
</head>
<body>
    <!-- Page Container -->
    <div class="page-container">
        <!-- Formulaire -->
        <div class="form-container">
            <div class="main-container">
                <!-- Section Brand (Logo + Nom) -->
                <div class="brand-section">
                    <img src="{{ asset('logo.webp') }}" alt="cokitana logo" class="logo">
                    <span class="company-name">Cokitana</span>
                </div>
                <h1>Créez votre Espace</h1>

                <!-- Barre de progression -->
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%" id="progressBar"></div>
                </div>

                <!-- Messages d'erreur -->
                @if($errors->any())
                <div class="error-alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Message si un projet est présélectionné -->
                @if(isset($projet_id) && $projet_id)
                    @php
                        $selectedProjet = $projets->firstWhere('id', $projet_id);
                    @endphp
                    @if($selectedProjet)
                    <div class="selected-project-info">
                        <div class="info-icon"></div>
                        <div class="info-content">
                            <strong>Projet sélectionné:</strong> {{ $selectedProjet->nom_projet }}
                            <p>{{ $selectedProjet->description ?? 'Projet prêt à être déployé dans votre espace.' }}</p>
                        </div>
                    </div>
                    @endif
                @endif

                <form method="POST" action="{{ route('tenant.register.submit') }}" id="registrationForm">
                    @csrf
                    
                    <div class="form-group">
                        <label for="company_name" class="required">Nom de votre entreprise</label>
                        <div class="input-wrapper">
                            <input type="text" id="company_name" name="company_name" class="form-control" 
                                   placeholder="Ma Super Entreprise" value="{{ old('company_name') }}" required>
                            <div class="input-icon"></div>
                        </div>
                        <div class="validation-message" id="companyValidation"></div>
                    </div>

                    <div class="form-group">
                        <label for="projet_id" class="required">Choisissez votre projet</label>
                        <div class="input-wrapper">
                            <select id="projet_id" name="projet_id" class="form-control" required>
                                <option value="">Sélectionnez un projet</option>
                                @foreach($projets as $projet)
                                    <option value="{{ $projet->id }}"
                                        @if(old('projet_id', $projet_id ?? null) == $projet->id) selected @endif>
                                        {{ $projet->nom_projet }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="input-icon"></div>
                            
                            @if(isset($projet_id) && $projet_id)
                                <input type="hidden" name="projet_id" value="{{ $projet_id }}">
                            @endif
                        </div>
                        
                        @if(isset($projet_id) && $projet_id)
                            <div class="form-help selected-project-help">
                                Projet présélectionné - Code source cloné automatiquement
                            </div>
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="admin_name" class="required">Votre nom complet</label>
                        <div class="input-wrapper">
                            <input type="text" id="admin_name" name="admin_name" class="form-control" 
                                   placeholder="John Doe" value="{{ old('admin_name') }}" required>
                            <div class="input-icon"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="admin_email" class="required">Adresse email</label>
                        <div class="input-wrapper">
                            <input type="email" id="admin_email" name="admin_email" class="form-control" 
                                   placeholder="john@example.com" value="{{ old('admin_email') }}" required>
                            <div class="input-icon"></div>
                        </div>
                    </div>

<!-- Champ Mot de passe -->
<div class="form-group">
    <label for="admin_password" class="required">Mot de passe</label>
    <div class="input-wrapper">
        <input type="password" id="admin_password" name="admin_password" class="form-control" 
               placeholder="••••••••" required>
        <button type="button" 
                id="togglePassword" 
                title="Afficher le mot de passe" 
                aria-label="Afficher le mot de passe"
                style="padding:0; margin:0; border:none; background:transparent; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #6c757d;">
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
    <div class="form-help">Min 8 caractères, majuscules, minuscules et chiffres</div>
</div>

<!-- Champ Confirmation mot de passe -->
<div class="form-group">
    <label for="admin_password_confirmation" class="required">Confirmez le mot de passe</label>
    <div class="input-wrapper">
        <input type="password" id="admin_password_confirmation" name="admin_password_confirmation" 
               class="form-control" placeholder="••••••••" required>
        <button type="button" 
                id="togglePasswordConfirm" 
                title="Afficher le mot de passe" 
                aria-label="Afficher le mot de passe"
                style="padding:0; margin:0; border:none; background:transparent; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #6c757d;">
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
    <div class="validation-message" id="passwordValidation"></div>
</div>
                    <button type="submit" id="submitBtn">
                        <div class="btn-content">
                            <span id="btnText">Créer mon Espace</span>
                            <div class="spinner" id="btnSpinner" style="display: none;"></div>
                        </div>
                    </button>

                    <!-- Bouton de connexion -->
                    <div class="login-actions">
                        <a href="{{ route('tenant.login') }}" class="login-btn">
                            <div class="btn-content">
                                <span> Se connecter</span>
                            </div>
                        </a>
                    </div>
                </form>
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

    <script src="{{ asset('js/register.js') }}"></script>
</body>
</html>

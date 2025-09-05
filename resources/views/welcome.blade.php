<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cokitana - Transformez Votre Entreprise</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo.webp') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
</head>
<body>
    <!-- Indicateur de statut réseau -->
    <div id="network-status" class="network-status"></div>

    <!-- En-tête -->
    <header class="header">
        <div class="header-content">
            <div class="logo-section">
                <img src="{{ asset('logo.webp') }}" alt="Logo Cokitana" class="logo-image">
                <span class="company-name">Cokitana</span>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="#home">Accueil</a></li>
                    <li><a href="#projects">Projets</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </nav>
            <div class="header-buttons">
                <button class="btn-login" onclick="window.location.href='/tenant/login'">Login</button>
                <button class="btn-subscribe" onclick="window.location.href='/register/tenant'">Subscribe</button>
            </div>
            <button class="menu-toggle" aria-label="Ouvrir le menu">
                <span class="menu-icon">☰</span>
                <span class="close-icon">✕</span>
            </button>
            <div class="mobile-menu">
                <nav>
                    <ul class="mobile-nav">
                        <li><a href="#home">Accueil</a></li>
                        <li><a href="#projects">Projets</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </nav>
                <div class="mobile-buttons">
                    <button class="btn-login" onclick="window.location.href='/tenant/login'">Login</button>
                    <button class="btn-subscribe" onclick="window.location.href='/register/tenant'">S'abonner</button>
                </div>
            </div>
        </div>
    </header>

    <!-- Section Hero -->
    <section class="hero-section" id="home">
        <div class="animated-mesh"></div>
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
        <div class="wave-background"></div>
        <div class="hero-content">
            <div class="hero-text">
                <h1 class="hero-title">Transformez Votre Entreprise Avec <span class="highlight">Des Solutions Modernes</span></h1>
                <p class="hero-subtitle">Élevez votre présence digitale avec une technologie de pointe et un design innovant qui évolue avec vos ambitions.</p>
                <!-- Boutons supprimés -->
            </div>
            <div class="hero-visual">
                <div class="hero-image">
                    <img src="https://cokitana.com/assets/img/portfolio/website%203.png" alt="Tableau de bord ERP" loading="lazy">
                </div>
                <div class="hero-image">
                    <img src="https://toutpourleresto.fr/wp-content/uploads/2023/05/demo-site-internet-professionnel.png" alt="Système POS Restaurant" loading="lazy">
                </div>
                <div class="hero-image">
                    <img src="https://www.divalto.com/app/uploads/2023/08/integration-mockup-stock-divalto-infinity-1600x900.webp" alt="Analytique E-commerce" loading="lazy">
                </div>
            </div>
        </div>
    </section>

    <!-- Section Projets -->
    <section class="projects-section fade-in" id="projects">
        <div class="section-container">
            <div class="section-header">
                <h2 class="section-title">Projets Disponible</h2>
                <p class="section-subtitle">Transformez votre vision en réalité avec nos solutions innovantes</p>
            </div>
            <div class="projects-grid">
                @foreach($projets as $index => $projet)
                <div class="project-card">
                    <div class="project-image">
                        @php
                            $imageUrls = [
                                'https://www.divalto.com/app/uploads/2023/08/integration-mockup-stock-divalto-infinity-1600x900.webp',
                                'https://cokitana.com/assets/img/portfolio/website%203.png',
                                'https://toutpourleresto.fr/wp-content/uploads/2023/05/demo-site-internet-professionnel.png'
                            ];
                            $url = $imageUrls[$index % 3];
                        @endphp
                        <img src="{{ $url }}" alt="{{ $projet->nom_projet }}" class="card-image" loading="lazy">
                    </div>
                    <div class="project-content">
                        <div class="project-tags">
                            @if($index == 0)
                                <span class="tag tag-saas">SaaS</span>
                                <span class="tag tag-ai">IA Intégrée</span>
                            @elseif($index == 1)
                                <span class="tag tag-mobile">Mobile</span>
                                <span class="tag tag-ecommerce">Commerce</span>
                            @else
                                <span class="tag tag-ecommerce">E-commerce</span>
                                <span class="tag tag-headless">Headless</span>
                            @endif
                        </div>
                        <h3 class="project-title">{{ $projet->nom_projet }}</h3>
                        <p class="project-description">{{ $projet->description ?? 'Découvrez cette solution innovante conçue pour faire croître votre entreprise.' }}</p>
                        <button class="project-button" 
                                onclick="window.location.href='{{ route('tenant.register', ['projet_id' => $projet->id]) }}'">
                            Essayer Gratuitement
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Section CTA -->
    <section class="cta-section">
        <div class="cta-container">
            <div class="cta-content">
                <div class="cta-badge">🚀 Rejoignez l'Innovation</div>
                <h2 class="cta-title">Prêt à <span class="gradient-text">Transformer</span> Votre Entreprise ?</h2>
                <p class="cta-subtitle">Rejoignez des milliers d'entreprises qui utilisent nos solutions pour croître plus vite.</p>
                <div class="cta-buttons">
                    <button class="btn-primary" onclick="window.location.href='/register/tenant'">Commencer Maintenant</button>
                    <a href="#contact" class="btn-outline">Nous Contacter</a>
                </div>
                <div class="cta-features">
                    <div class="cta-feature">Sans engagement</div>
                    <div class="cta-feature">Période d'essai gratuite</div>
                    <div class="cta-feature">Configuration instantanée</div>
                    <div class="cta-feature">Support 24/7</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Contact -->
    <section id="contact" class="contact-section">
        <div class="contact-container">
            <div class="contact-info">
                <h3>Informations de Contact</h3>
                <div class="info-item">
                    <div class="info-icon">📍</div>
                    <div class="info-content">
                        <h4>Adresse</h4>
                        <p>Route Mahdia, Sakiet Eddaier 3011<br>Sfax, Tunisie</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">📞</div>
                    <div class="info-content">
                        <h4>Téléphone</h4>
                        <p>+216 24 786 576</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">✉️</div>
                    <div class="info-content">
                        <h4>Email</h4>
                        <p><a href="mailto:contact@cokitana.com">contact@cokitana.com</a></p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon">⏰</div>
                    <div class="info-content">
                        <h4>Horaires</h4>
                        <p>Lun - Ven : 8h30 - 17h30</p>
                    </div>
                </div>
            </div>
            <div class="contact-form-container">
                <h3>Envoyez-nous un message</h3>
                <div class="success-message" id="success-message">✅ Votre message a été envoyé avec succès !</div>
                <div class="error-message" id="error-message">❌ Une erreur s'est produite. Veuillez réessayer.</div>
                <form id="contact-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="from_name">Nom complet *</label>
                            <input type="text" id="from_name" name="from_name" required>
                        </div>
                        <div class="form-group">
                            <label for="reply_to">Email *</label>
                            <input type="email" id="reply_to" name="reply_to" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Téléphone</label>
                            <input type="tel" id="phone" name="phone">
                        </div>
                        <div class="form-group">
                            <label for="subject">Sujet *</label>
                            <select id="subject" name="subject" required>
                                <option value="">Sélectionnez un sujet</option>
                                @if(isset($projets) && $projets->count() > 0)
                                    @foreach($projets as $projet)
                                        <option value="{{ $projet->nom_projet }}">{{ $projet->nom_projet }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" placeholder="Décrivez votre projet..." required></textarea>
                    </div>
                    <button type="submit" class="submit-button" id="submit-btn">
                        <span id="btn-text">Envoyer le Message</span>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Pied de page avec style CTA -->
    <footer class="footer cta-style">
        <div class="footer-background-effects"></div>
        <div class="footer-patterns"></div>
        <div class="footer-content">
            <div class="footer-brand">
                <div class="footer-logo">
                    <div class="footer-logo-icon">C</div>
                    <div class="footer-logo-text">Cokitana</div>
                </div>
                <p class="footer-description">Nous aidons les entreprises à innover, croître et réussir.</p>
                <div class="social-links">
                    <a href="#" class="social-link" aria-label="Facebook">📱</a>
                    <a href="#" class="social-link" aria-label="Twitter">📣</a>
                    <a href="#" class="social-link" aria-label="LinkedIn">💼</a>
                    <a href="#" class="social-link" aria-label="Instagram">📷</a>
                </div>
            </div>
            <div class="footer-section">
                <h4>Navigation</h4>
                <ul class="footer-links">
                    <li><a href="#home">Accueil</a></li>
                    <li><a href="#projects">Projets</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Solutions</h4>
                <ul class="footer-links">
                    <li><a href="#">Système ERP</a></li>
                    <li><a href="#">POS Restaurant</a></li>
                    <li><a href="#">Plateforme E-commerce</a></li>
                    <li><a href="#">Solutions Sur Mesure</a></li>
                    <li><a href="#">Conseil IT</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Contact & Localisation</h4>
                <div style="color: rgba(255, 255, 255, 0.9); font-size: 0.9rem; line-height: 1.6; margin-bottom: 1.5rem;">
                    <p><strong style="color: white;">📍 Adresse :</strong><br>Route Mahdia, Sakiet Eddaier 3011<br>Sfax, Tunisie</p>
                    <p><strong style="color: white;">✉️ Email :</strong> <a href="mailto:contact@cokitana.com" style="color: rgba(255, 255, 255, 0.9);">contact@cokitana.com</a></p>
                    <p><strong style="color: white;">📞 Téléphone :</strong> +216 24 786 576</p>
                </div>
                <div class="footer-map">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3283.2106814842777!2d10.760120976204928!3d34.74071047292051!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x13002cdc5a4b5c6b%3A0x3b5f4e5d1a4e9f7!2sSfax%2C%20Tunisia!5e0!3m2!1sfr!2stn!4v1647123456789!5m2!1sfr!2stn" 
                        width="100%" 
                        height="200" 
                        style="border:0; border-radius: 8px;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        title="Localisation à Sfax, Tunisie">
                    </iframe>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p class="footer-copyright">&copy; 2025 <a href="#">Cokitana</a>. Tous droits réservés.</p>
            <div class="footer-legal">
                <a href="#">Politique de confidentialité</a>
                <a href="#">Conditions d'utilisation</a>
                <a href="#">Mentions légales</a>
            </div>
        </div>
    </footer>

    <!-- Script EmailJS -->
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js"></script>
    <script src="{{ asset('js/home.js') }}"></script>
</body>
</html>

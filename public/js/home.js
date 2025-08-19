 // Configuration EmailJS amÃ©liorÃ©e avec gestion d'erreurs
        class EmailService {
            constructor() {
                this.isInitialized = false;
                this.fallbackEndpoints = [
                    'https://api.emailjs.com/api/v1.0/email/send',
                    'https://api.emailjs.com/api/v1.0/email/send-form'
                ];
                this.retryCount = 0;
                this.maxRetries = 3;
            }

            async init() {
                try {
                    if (typeof emailjs !== 'undefined') {
                        emailjs.init('Dc9N2IhVXX7YkJVxR');
                        this.isInitialized = true;
                        console.log('âœ… EmailJS initialisÃ© avec succÃ¨s');
                        return true;
                    }
                    await this.loadAlternativeEmailJS();
                    return this.isInitialized;
                } catch (error) {
                    console.error('âŒ Erreur lors de l\'initialisation d\'EmailJS:', error);
                    return false;
                }
            }

            async loadAlternativeEmailJS() {
                return new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://unpkg.com/@emailjs/browser@4/dist/email.min.js';
                    script.onload = () => {
                        if (typeof emailjs !== 'undefined') {
                            emailjs.init('Dc9N2IhVXX7YkJVxR');
                            this.isInitialized = true;
                            console.log('âœ… EmailJS chargÃ© depuis source alternative');
                            resolve();
                        } else {
                            reject(new Error('EmailJS non disponible aprÃ¨s chargement alternatif'));
                        }
                    };
                    script.onerror = () => {
                        reject(new Error('Ã‰chec du chargement d\'EmailJS depuis la source alternative'));
                    };
                    document.head.appendChild(script);
                });
            }

            async sendEmail(formData) {
                if (!this.isInitialized) {
                    throw new Error('Service email non initialisÃ©');
                }

                try {
                    const response = await emailjs.send(
                        'service_ad9vmhs',
                        'template_y5xfjiv', 
                        formData
                    );
                    return response;
                } catch (error) {
                    if (this.retryCount < this.maxRetries) {
                        this.retryCount++;
                        console.log(`ðŸ”„ Tentative ${this.retryCount}/${this.maxRetries}`);
                        await new Promise(resolve => setTimeout(resolve, 1000 * this.retryCount));
                        return this.sendEmail(formData);
                    }
                    throw error;
                }
            }

            async sendEmailFallback(formData) {
                const payload = {
                    service_id: 'service_ad9vmhs',
                    template_id: 'template_y5xfjiv',
                    user_id: 'Dc9N2IhVXX7YkJVxR',
                    template_params: formData
                };

                for (const endpoint of this.fallbackEndpoints) {
                    try {
                        const response = await fetch(endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify(payload)
                        });

                        if (response.ok) {
                            return { status: 200, text: 'OK' };
                        }
                    } catch (error) {
                        console.warn(`âŒ Endpoint ${endpoint} failed:`, error);
                        continue;
                    }
                }
                throw new Error('Tous les endpoints de fallback ont Ã©chouÃ©');
            }
        }


        // Surveillance de la connectivitÃƒÂ© rÃƒÂ©seau
 // Instance du service email
        const emailService = new EmailService();

        // Surveillance de la connectivitÃƒÂ© rÃƒÂ©seau
              // Surveillance de la connectivitÃƒÂ© rÃƒÂ©seau
        class NetworkMonitor {
            constructor() {
                this.isOnline = navigator.onLine;
                this.statusElement = document.getElementById('network-status');
                this.init();
            }

            init() {
                window.addEventListener('online', () => this.updateStatus(true));
                window.addEventListener('offline', () => this.updateStatus(false));
                this.updateStatus(this.isOnline);
            }
           updateStatus(online) {
    this.isOnline = online;
    if (!online) {
        this.statusElement.textContent = 'Pas de connexion internet';
        this.statusElement.className = 'network-status offline';
        this.statusElement.style.display = 'block';
    } else {
        // Masquer simplement l'indicateur quand on revient en ligne
        this.statusElement.style.display = 'none';
    }
}
        }

        // Gestionnaire de formulaire amÃ©liorÃ©
        class ContactFormManager {
            constructor() {
                this.form = document.getElementById('contact-form');
                this.submitBtn = document.getElementById('submit-btn');
                this.btnText = document.getElementById('btn-text');
                this.successMsg = document.getElementById('success-message');
                this.errorMsg = document.getElementById('error-message');
                this.isSubmitting = false;
                
                this.init();
            }

            init() {
                this.form.addEventListener('submit', (e) => this.handleSubmit(e));
                this.setupFormValidation();
                this.setupCharacterCounter();
                this.setupPhoneFormatting();
                this.setupEmailSuggestions();
            }

            async handleSubmit(event) {
                event.preventDefault();
                
                if (this.isSubmitting) return;
                
                if (!navigator.onLine) {
                    this.showError('âŒ Pas de connexion internet. VÃ©rifiez votre connexion et rÃ©essayez.');
                    return;
                }

                this.isSubmitting = true;
                this.resetMessages();
                this.setLoadingState(true);

                try {
                    if (!emailService.isInitialized) {
                        this.updateLoadingText('Initialisation du service...');
                        const initialized = await emailService.init();
                        if (!initialized) {
                            throw new Error('Impossible d\'initialiser le service email');
                        }
                    }

                    const formData = this.getFormData();
                    this.updateLoadingText('Envoi en cours...');

                    let response;
                    try {
                        response = await emailService.sendEmail(formData);
                        console.log('âœ… Email envoyÃ© avec succÃ¨s:', response);
                    } catch (emailError) {
                        console.warn('âš ï¸ MÃ©thode principale Ã©chouÃ©e, utilisation du fallback');
                        this.updateLoadingText('Tentative alternative...');
                        response = await emailService.sendEmailFallback(formData);
                    }

                    this.showSuccess();
                    this.form.reset();
                    this.updateCharCounter();
                    this.createConfetti();

                } catch (error) {
                    console.error('âŒ Erreur complÃ¨te:', error);
                    this.showError(this.getErrorMessage(error));
                } finally {
                    this.isSubmitting = false;
                    this.setLoadingState(false);
                }
            }

            getFormData() {
                return {
                    from_name: document.getElementById('from_name').value.trim(),
                    reply_to: document.getElementById('reply_to').value.trim(),
                    phone: document.getElementById('phone').value.trim(),
                    subject: document.getElementById('subject').value,
                    message: document.getElementById('message').value.trim(),
                    timestamp: new Date().toLocaleString('fr-FR', { 
                        timeZone: 'Africa/Tunis',
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit',
                        hour: '2-digit',
                        minute: '2-digit'
                    })
                };
            }

            getErrorMessage(error) {
                if (!navigator.onLine) {
                    return 'âŒ Pas de connexion internet. VÃ©rifiez votre connexion et rÃ©essayez.';
                }
                
                if (error.message && error.message.includes('fetch')) {
                    return 'âŒ Erreur de rÃ©seau. VÃ©rifiez votre connexion internet.';
                }
                
                if (error.status) {
                    return `âŒ Erreur ${error.status}: ${error.text || 'ProblÃ¨me avec le service'}`;
                }
                
                return 'âŒ Une erreur inattendue s\'est produite. Veuillez rÃ©essayer dans quelques instants.';
            }

            setLoadingState(loading) {
                this.submitBtn.disabled = loading;
                if (loading) {
                    this.btnText.innerHTML = '<span class="loading-spinner"></span>Envoi en cours...';
                } else {
                    this.btnText.innerHTML = 'Envoyer le Message';
                }
            }

            updateLoadingText(text) {
                this.btnText.innerHTML = `<span class="loading-spinner"></span>${text}`;
            }

            resetMessages() {
                this.successMsg.style.display = 'none';
                this.errorMsg.style.display = 'none';
            }

            showSuccess() {
                this.successMsg.style.display = 'block';
                this.successMsg.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            showError(message) {
                this.errorMsg.innerHTML = message;
                this.errorMsg.style.display = 'block';
                this.errorMsg.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            setupFormValidation() {
                const inputs = this.form.querySelectorAll('input[required], select[required], textarea[required]');
                
                inputs.forEach(input => {
                    input.addEventListener('blur', () => this.validateField(input));
                    input.addEventListener('input', () => {
                        if (input.classList.contains('error')) {
                            this.validateField(input);
                        }
                    });
                });
            }

            validateField(field) {
                const isValid = field.checkValidity() && field.value.trim() !== '';
                
                if (!isValid) {
                    field.classList.add('error');
                    field.classList.remove('success');
                } else {
                    field.classList.remove('error');
                    field.classList.add('success');
                }
            }

            setupCharacterCounter() {
                const messageTextarea = document.getElementById('message');
                const maxLength = 1000;
                
                const charCounter = document.createElement('div');
                charCounter.className = 'char-counter';
                charCounter.style.cssText = `
                    text-align: right;
                    font-size: 0.8rem;
                    font-weight: 600;
                    margin-top: 0.6rem;
                    padding: 0.4rem;
                    border-radius: 6px;
                    background: rgba(248, 250, 252, 0.8);
                    border: 1px solid rgba(226, 232, 240, 0.5);
                `;
                messageTextarea.parentNode.appendChild(charCounter);
                
                const updateCounter = () => {
                    const current = messageTextarea.value.length;
                    const remaining = maxLength - current;
                    const percentage = (current / maxLength) * 100;
                    
                    charCounter.innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span>${current}/${maxLength} caractÃ¨res</span>
                            <div style="width: 50px; height: 3px; background: #e5e7eb; border-radius: 2px; overflow: hidden;">
                                <div style="width: ${Math.min(percentage, 100)}%; height: 100%; background: ${
                                    percentage > 90 ? '#ef4444' : 
                                    percentage > 75 ? '#f59e0b' : '#10b981'
                                }; transition: all 0.3s ease; border-radius: 2px;"></div>
                            </div>
                        </div>
                    `;
                    
                    charCounter.style.color = percentage > 90 ? '#ef4444' : 
                                            percentage > 75 ? '#f59e0b' : '#64748b';
                };
                
                this.updateCharCounter = updateCounter;
                messageTextarea.setAttribute('maxlength', maxLength);
                messageTextarea.addEventListener('input', updateCounter);
                updateCounter();
            }

            setupPhoneFormatting() {
                const phoneInput = document.getElementById('phone');
                phoneInput.addEventListener('input', function() {
                    let value = this.value.replace(/[^\d\+\s\-\(\)]/g, '');
                    
                    if (value.startsWith('216') && value.length <= 11) {
                        value = '+216 ' + value.substring(3);
                    } else if (value.startsWith('+216')) {
                        value = '+216 ' + value.substring(4).replace(/\s/g, '');
                    }
                    
                    this.value = value;
                });
            }

            setupEmailSuggestions() {
                const emailInput = document.getElementById('reply_to');
                const commonDomains = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com'];
                
                emailInput.addEventListener('blur', function() {
                    const email = this.value.toLowerCase().trim();
                    if (!email || !email.includes('@')) return;
                    
                    const [, domain] = email.split('@');
                    if (!domain) return;
                    
                    const suggestion = commonDomains.find(d => 
                        d.startsWith(domain.substring(0, 3)) && d !== domain
                    );
                    
                    if (suggestion) {
                        formManager.showEmailSuggestion(email.split('@')[0] + '@' + suggestion, emailInput);
                    }
                });
            }

            showEmailSuggestion(suggestion, inputElement) {
                const existingSuggestion = document.querySelector('.email-suggestion');
                if (existingSuggestion) existingSuggestion.remove();
                
                const suggestionDiv = document.createElement('div');
                suggestionDiv.className = 'email-suggestion';
                suggestionDiv.style.cssText = `
                    margin-top: 0.4rem;
                    padding: 0.6rem;
                    background: rgba(59, 130, 246, 0.1);
                    border: 1px solid rgba(59, 130, 246, 0.3);
                    border-radius: 6px;
                    font-size: 0.85rem;
                    color: #3b82f6;
                    cursor: pointer;
                    transition: all 0.3s ease;
                `;
                suggestionDiv.innerHTML = `ðŸ’¡ Vouliez-vous dire: <strong>${suggestion}</strong> ?`;
                
                suggestionDiv.addEventListener('click', () => {
                    inputElement.value = suggestion;
                    this.validateField(inputElement);
                    suggestionDiv.remove();
                });
                
                inputElement.parentNode.appendChild(suggestionDiv);
                
                setTimeout(() => suggestionDiv.remove(), 10000);
            }

            createConfetti() {
                const colors = ['#3b82f6', '#8b5cf6', '#06b6d4', '#10b981', '#f59e0b'];
                const confettiCount = 30;
                
                for (let i = 0; i < confettiCount; i++) {
                    setTimeout(() => {
                        const confetti = document.createElement('div');
                        confetti.style.cssText = `
                            position: fixed;
                            top: -10px;
                            left: ${Math.random() * 100}vw;
                            width: 6px;
                            height: 6px;
                            background: ${colors[Math.floor(Math.random() * colors.length)]};
                            border-radius: 50%;
                            pointer-events: none;
                            z-index: 10000;
                            animation: confettiFall 2.5s linear forwards;
                        `;
                        
                        document.body.appendChild(confetti);
                        setTimeout(() => confetti.remove(), 2500);
                    }, i * 40);
                }
            }
        }

        // Initialisation au chargement de la page
        let networkMonitor, formManager;
        
        document.addEventListener('DOMContentLoaded', async function() {
            networkMonitor = new NetworkMonitor();
            formManager = new ContactFormManager();
            
            // Initialisation des fonctionnalitÃ©s principales
            initializeHeader();
            initializeAnimations();
            initializeSmoothScrolling();
            
            try {
                await emailService.init();
            } catch (error) {
                console.warn('âš ï¸ PrÃ©-initialisation EmailJS Ã©chouÃ©e, sera tentÃ©e lors de l\'envoi:', error);
            }
            
            // Indicateur de statut du service
        });

        // Fonctions d'initialisation
        function initializeHeader() {
            // Gestion du menu hamburger
            const menuToggle = document.querySelector('.menu-toggle');
            const mobileMenu = document.querySelector('.mobile-menu');
            
            menuToggle.addEventListener('click', function () {
                this.classList.toggle('active');
                mobileMenu.classList.toggle('active');
            });

            // Fermer le menu au clic sur un lien
            document.querySelectorAll('.mobile-nav a').forEach(link => {
                link.addEventListener('click', () => {
                    menuToggle.classList.remove('active');
                    mobileMenu.classList.remove('active');
                });
            });

            // Fermer le menu si clic en dehors
            document.addEventListener('click', (e) => {
                if (!menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                    menuToggle.classList.remove('active');
                    mobileMenu.classList.remove('active');
                }
            });

            // Header scroll effect
            let lastScrollTop = 0;
            let ticking = false;

            function updateHeader() {
                const header = document.querySelector('.header');
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                
                if (scrollTop <= 10) {
                    header.classList.remove('scrolled');
                } else {
                    header.classList.add('scrolled');
                }

                if (scrollTop > lastScrollTop && scrollTop > 150) {
                    header.classList.add('hidden');
                } else {
                    header.classList.remove('hidden');
                }
                
                lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
            }

            window.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(() => {
                        updateHeader();
                        ticking = false;
                    });
                    ticking = true;
                }
            });

            updateHeader();
        }

        function initializeAnimations() {
            // Animation fade-in au scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, observerOptions);

            // Observer tous les Ã©lÃ©ments avec la classe fade-in
            document.querySelectorAll('.fade-in').forEach(el => {
                observer.observe(el);
            });

            // Animation des statistiques au scroll
            const animateNumbers = () => {
                const statNumbers = document.querySelectorAll('.stat-number');
                statNumbers.forEach(stat => {
                    const finalNumber = stat.textContent;
                    const isPercentage = finalNumber.includes('%');
                    const isTime = finalNumber.includes('ms');
                    const isSupport = finalNumber.includes('/');
                    const isSSL = finalNumber === 'SSL';
                    
                    if (!isSSL && !isSupport) {
                        const numericValue = parseInt(finalNumber.replace(/[^\d]/g, ''));
                        let currentNumber = 0;
                        const increment = numericValue / 30;
                        
                        const timer = setInterval(() => {
                            currentNumber += increment;
                            if (currentNumber >= numericValue) {
                                currentNumber = numericValue;
                                clearInterval(timer);
                            }
                            
                            if (isPercentage) {
                                stat.textContent = Math.round(currentNumber * 10) / 10 + '%';
                            } else if (isTime) {
                                stat.textContent = Math.round(currentNumber) + 'ms';
                            } else {
                                stat.textContent = Math.round(currentNumber);
                            }
                        }, 50);
                    }
                });
            };

            // Observer pour les statistiques
            const statsSection = document.querySelector('.stats-section');
            if (statsSection) {
                const statsObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            animateNumbers();
                            statsObserver.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.3 });
                
                statsObserver.observe(statsSection);
            }

            // Effet parallax lÃ©ger sur les orbes du hero
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const parallaxElements = document.querySelectorAll('.orb');
                
                parallaxElements.forEach((element, index) => {
                    const speed = 0.5 + (index * 0.1);
                    const yPos = -(scrolled * speed);
                    element.style.transform = `translateY(${yPos}px)`;
                });
            });
        }

        function initializeSmoothScrolling() {
            // Smooth scroll pour les liens d'ancrage
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        const headerHeight = document.querySelector('.header').offsetHeight;
                        const targetPosition = target.getBoundingClientRect().top + window.pageYOffset - headerHeight;
                        
                        window.scrollTo({
                            top: targetPosition,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        }

        // Gestion des erreurs d'images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 200"%3E%3Crect width="400" height="200" fill="%23f1f5f9"/%3E%3Ctext x="200" y="100" text-anchor="middle" fill="%2364748b" font-family="Arial, sans-serif" font-size="14"%3EImage non disponible%3C/text%3E%3C/svg%3E';
            });
        });

        // AmÃ©lioration de l'accessibilitÃ©
        document.addEventListener('keydown', function(e) {
            const mobileMenu = document.querySelector('.mobile-menu');
            const menuToggle = document.querySelector('.menu-toggle');
            
            // Fermer le menu mobile avec Escape
            if (e.key === 'Escape' && mobileMenu.classList.contains('active')) {
                menuToggle.classList.remove('active');
                mobileMenu.classList.remove('active');
            }
        });

        // Focus management pour le menu mobile
        const menuToggle = document.querySelector('.menu-toggle');
        const mobileMenu = document.querySelector('.mobile-menu');
        const focusableElements = 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])';

        menuToggle.addEventListener('click', function() {
            if (mobileMenu.classList.contains('active')) {
                // Focus sur le premier Ã©lÃ©ment du menu
                const firstFocusable = mobileMenu.querySelector(focusableElements);
                if (firstFocusable) firstFocusable.focus();
            }
        });

        // Optimisation des performances avec lazy loading
        if ('loading' in HTMLImageElement.prototype) {
            const images = document.querySelectorAll('img[loading="lazy"]');
            images.forEach(img => {
                img.src = img.dataset.src || img.src;
            });
        }

        // PrÃ©chargement des images importantes
        const importantImages = [
            'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=400&h=400&fit=crop&auto=format&q=80',
            'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600&h=300&fit=crop&auto=format&q=80',
            'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800&h=400&fit=crop&auto=format&q=80'
        ];

        importantImages.forEach(src => {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'image';
            link.href = src;
            document.head.appendChild(link);
        });

        console.log('ðŸš€ Cokitana - Site web chargÃ© avec succÃ¨s!');

// public/js/register.js
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registrationForm');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btnText');
    const btnSpinner = document.getElementById('btnSpinner');
    const progressBar = document.getElementById('progressBar');
    const companyInput = document.getElementById('company_name');
    const companyValidation = document.getElementById('companyValidation');
    const passwordInput = document.getElementById('admin_password');
    const passwordConfirmInput = document.getElementById('admin_password_confirmation');
    const passwordValidation = document.getElementById('passwordValidation');

    let companyCheckTimeout;
    let isCompanyValid = false;
    let isCheckingCompany = false;

    const formFields = form.querySelectorAll('input[required], select[required]');
    const totalFields = formFields.length;

    function updateProgress() {
        let filled = 0;
        formFields.forEach(field => {
            if (field.value.trim() !== '') filled++;
        });
        const progress = (filled / totalFields) * 100;
        progressBar.style.width = progress + '%';
    }

    function updateSubmitButtonState() {
        const allFieldsFilled = Array.from(formFields).every(field => field.value.trim() !== '');
        const passwordsMatch = passwordInput.value === passwordConfirmInput.value && passwordInput.value.length >= 8;
        
        if (isCheckingCompany || (!isCompanyValid && companyInput.value.trim().length > 0)) {
            submitBtn.disabled = true;
        } else {
            submitBtn.disabled = !(allFieldsFilled && passwordsMatch && (isCompanyValid || companyInput.value.trim().length === 0));
        }
    }

    formFields.forEach(field => {
        field.addEventListener('input', () => {
            updateProgress();
            updateSubmitButtonState();
        });
        field.addEventListener('change', () => {
            updateProgress();
            updateSubmitButtonState();
        });
    });

    function resetCompanyValidation() {
        companyInput.classList.remove('error', 'success', 'checking');
        companyValidation.textContent = '';
        companyValidation.className = 'validation-message';
        isCompanyValid = false;
        isCheckingCompany = false;
    }

    companyInput.addEventListener('input', function() {
        const companyName = this.value.trim();
        clearTimeout(companyCheckTimeout);
        resetCompanyValidation();

        if (companyName.length === 0) {
            updateSubmitButtonState();
            return;
        }

        if (companyName.length < 2) {
            companyValidation.textContent = 'Le nom doit contenir au moins 2 caractères';
            companyValidation.className = 'validation-message error';
            this.classList.add('error');
            updateSubmitButtonState();
            return;
        }

        const validNameRegex = /^[a-zA-Z0-9\s\-_àáâãäåæçèéêëìíîïñòóôõöùúûüýÿ]+$/i;
        if (!validNameRegex.test(companyName)) {
            companyValidation.textContent = 'Nom invalide. Utilisez seulement des lettres, chiffres, espaces et tirets';
            companyValidation.className = 'validation-message error';
            this.classList.add('error');
            updateSubmitButtonState();
            return;
        }

        companyValidation.textContent = 'Vérification de la disponibilité...';
        companyValidation.className = 'validation-message checking';
        this.classList.add('checking');
        isCheckingCompany = true;
        updateSubmitButtonState();

        companyCheckTimeout = setTimeout(() => {
            checkTenantAvailability(companyName);
        }, 800);
    });

    function checkTenantAvailability(companyName) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (!csrfToken) {
            console.error('Token CSRF non trouvé');
            handleCompanyCheckError('Erreur de configuration');
            return;
        }

        fetch('/check-tenant-exists', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ company_name: companyName })
        })
        .then(response => {
            if (!response.ok) throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            return response.json();
        })
        .then(data => {
            isCheckingCompany = false;
            companyInput.classList.remove('checking');
            
            if (data.exists === true) {
                companyValidation.textContent = 'Ce nom d\'entreprise existe déjà';
                companyValidation.className = 'validation-message error';
                companyInput.classList.add('error');
                isCompanyValid = false;
            } else if (data.exists === false) {
                companyValidation.textContent = '✔️ Nom disponible';
                companyValidation.className = 'validation-message success';
                companyInput.classList.add('success');
                isCompanyValid = true;
            } else {
                handleCompanyCheckError('Réponse inattendue du serveur');
            }
            updateSubmitButtonState();
        })
        .catch(error => {
            console.error('Erreur lors de la vérification:', error);
            handleCompanyCheckError('Erreur de connexion');
        });
    }

    function handleCompanyCheckError(message) {
        isCheckingCompany = false;
        companyInput.classList.remove('checking');
        companyValidation.textContent = message + '. Veuillez réessayer.';
        companyValidation.className = 'validation-message error';
        companyInput.classList.add('error');
        isCompanyValid = false;
        updateSubmitButtonState();
    }

    function validatePasswords() {
        const password = passwordInput.value;
        const confirmPassword = passwordConfirmInput.value;
        
        passwordInput.classList.remove('error', 'success');
        passwordConfirmInput.classList.remove('error', 'success');
        
        if (password && confirmPassword) {
            if (password === confirmPassword) {
                if (password.length >= 8) {
                    passwordValidation.textContent = '✔️ Les mots de passe correspondent';
                    passwordValidation.className = 'validation-message success';
                    passwordInput.classList.add('success');
                    passwordConfirmInput.classList.add('success');
                } else {
                    passwordValidation.textContent = 'Le mot de passe doit contenir au moins 8 caractères';
                    passwordValidation.className = 'validation-message error';
                    passwordInput.classList.add('error');
                    passwordConfirmInput.classList.add('error');
                }
            } else {
                passwordValidation.textContent = 'Les mots de passe ne correspondent pas';
                passwordValidation.className = 'validation-message error';
                passwordInput.classList.add('error');
                passwordConfirmInput.classList.add('error');
            }
        } else {
            passwordValidation.textContent = '';
            passwordValidation.className = 'validation-message';
        }
        updateSubmitButtonState();
    }

    passwordInput.addEventListener('input', validatePasswords);
    passwordConfirmInput.addEventListener('input', validatePasswords);

    form.addEventListener('submit', function(e) {
        if (isCheckingCompany) {
            e.preventDefault();
            alert('Veuillez attendre la vérification du nom d\'entreprise.');
            return;
        }

        if (!isCompanyValid && companyInput.value.trim().length > 0) {
            e.preventDefault();
            alert('Veuillez choisir un nom d\'entreprise disponible.');
            return;
        }

        submitBtn.disabled = true;
        progressBar.style.width = '100%';
        btnText.textContent = 'Création en cours...';
        btnSpinner.style.display = 'inline-block';
    });

    formFields.forEach(field => {
        field.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
            this.parentElement.style.transition = 'transform 0.3s ease';
        });
        field.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    });

    function createParticles() {
        const particlesContainer = document.querySelector('.floating-particles');
        if (particlesContainer && window.innerWidth > 768) {
            const particleCount = 15;
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 15 + 's';
                particle.style.animationDuration = (Math.random() * 10 + 15) + 's';
                particlesContainer.appendChild(particle);
            }
        }
    }

    window.addEventListener('online', () => console.log('Connexion rétablie'));
    window.addEventListener('offline', () => console.log('Connexion perdue'));

    createParticles();
    updateProgress();
    updateSubmitButtonState();

    if (companyInput.value.trim().length > 0) {
        companyInput.dispatchEvent(new Event('input'));
    }
    if (passwordInput.value || passwordConfirmInput.value) {
        validatePasswords();
    }

    console.log('Formulaire d\'inscription tenant initialisé');
    console.log('CSRF Token:', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ? 'Présent' : 'Manquant');
});
// REMPLACER la section du toggle password dans votre register.js par ce code :

// ✅ Gestion du toggle mot de passe - CORRECTION
const togglePassword = document.getElementById('togglePassword');
const togglePasswordConfirm = document.getElementById('togglePasswordConfirm');
let isPasswordVisible = false;
let isPasswordConfirmVisible = false;

function setEyeOpen(svgElement) {
    svgElement.innerHTML = `
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2" fill="none"/>
        <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
    `;
}

function setEyeClosed(svgElement) {
    svgElement.innerHTML = `
        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" stroke="currentColor" stroke-width="2" fill="none"/>
        <line x1="1" y1="1" x2="23" y2="23" stroke="currentColor" stroke-width="2"/>
    `;
}

// Initialiser et gérer le toggle pour le mot de passe principal
if (togglePassword) {
    const svg = togglePassword.querySelector('svg');
    if (svg) {
        setEyeOpen(svg);
        console.log('Toggle password principal initialisé');

        togglePassword.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Click sur toggle password principal');
            
            // ✅ CORRECTION : Récupérer l'élément à chaque click
            const passwordField = document.getElementById('admin_password');
            if (passwordField) {
                isPasswordVisible = !isPasswordVisible;
                passwordField.type = isPasswordVisible ? 'text' : 'password';
                isPasswordVisible ? setEyeClosed(svg) : setEyeOpen(svg);
                passwordField.focus();
            } else {
                console.error('Champ admin_password non trouvé');
            }
        });
    } else {
        console.error('SVG non trouvé dans togglePassword');
    }
} else {
    console.error('togglePassword non trouvé');
}

// Initialiser et gérer le toggle pour la confirmation du mot de passe
if (togglePasswordConfirm) {
    const svgConfirm = togglePasswordConfirm.querySelector('svg');
    if (svgConfirm) {
        setEyeOpen(svgConfirm);
        console.log('Toggle password confirmation initialisé');

        togglePasswordConfirm.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Click sur toggle password confirmation');
            
            // ✅ CORRECTION : Récupérer l'élément à chaque click
            const passwordConfirmField = document.getElementById('admin_password_confirmation');
            if (passwordConfirmField) {
                isPasswordConfirmVisible = !isPasswordConfirmVisible;
                passwordConfirmField.type = isPasswordConfirmVisible ? 'text' : 'password';
                isPasswordConfirmVisible ? setEyeClosed(svgConfirm) : setEyeOpen(svgConfirm);
                passwordConfirmField.focus();
            } else {
                console.error('Champ admin_password_confirmation non trouvé');
            }
        });
    } else {
        console.error('SVG non trouvé dans togglePasswordConfirm');
    }
} else {
    console.error('togglePasswordConfirm non trouvé');
}

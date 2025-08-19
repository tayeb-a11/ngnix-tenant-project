 document.addEventListener('DOMContentLoaded', function() {
            const progressBar = document.getElementById('progressBar');
            const inputs = document.querySelectorAll('input[required]');
            const rememberCheckbox = document.querySelector('input[name="remember"]');

            setTimeout(() => {
                progressBar.style.width = '20%';
            }, 300);

            function updateProgress() {
                let progress = 20;

                inputs.forEach(input => {
                    if (input.value.trim() !== '') {
                        if (input.type === 'email' && input.validity.valid) {
                            progress += 30;
                        } else if (input.type === 'password' && input.value.length >= 6) {
                            progress += 30;
                        }
                    }
                });

                if (rememberCheckbox && rememberCheckbox.checked) {
                    progress += 10;
                }

                const emailField = document.getElementById('email');
                const passwordField = document.getElementById('password');
                if (emailField.value.trim() !== '' && emailField.validity.valid &&
                    passwordField.value.trim() !== '' && passwordField.value.length >= 6) {
                    progress += 10;
                }

                progress = Math.min(progress, 100);
                progressBar.style.width = progress + '%';

                if (progress >= 90) {
// Toujours garder le gradient bleu
progressBar.style.background = 'linear-gradient(90deg, #1677ff, #2f54eb)';
                } else if (progress >= 70) {
// Toujours garder le gradient bleu
progressBar.style.background = 'linear-gradient(90deg, #1677ff, #2f54eb)';
                } else if (progress >= 40) {
// Toujours garder le gradient bleu
progressBar.style.background = 'linear-gradient(90deg, #1677ff, #2f54eb)';
                } else {
// Toujours garder le gradient bleu
progressBar.style.background = 'linear-gradient(90deg, #1677ff, #2f54eb)';
                }
            }

            inputs.forEach(input => {
                input.addEventListener('input', updateProgress);
                input.addEventListener('blur', updateProgress);
                input.addEventListener('focus', updateProgress);

                if (input.type === 'email') {
                    input.addEventListener('input', function() {
                        const icon = this.parentNode.querySelector('.input-icon');
                        if (this.validity.valid && this.value.trim() !== '') {
                        } else {
                            icon.textContent = 'âœ‰ï¸';
                            this.style.borderColor = '#ced4da';
                        }
                    });
                }
            });

            if (rememberCheckbox) {
                rememberCheckbox.addEventListener('change', function() {
                    updateProgress();
                    const checkmark = this.nextElementSibling;
                    checkmark.style.transform = 'scale(1.1)';
                    setTimeout(() => { checkmark.style.transform = 'scale(1)'; }, 200);
                });
            }

            // âœ… Gestion du toggle mot de passe â€“ sans toucher au conteneur
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('togglePassword');
            const svg = togglePassword.querySelector('svg');
            let isPasswordVisible = false;

            function setEyeOpen() {
                svg.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2" fill="none"/>
                    <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                `;
            }

            function setEyeClosed() {
                svg.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" stroke="currentColor" stroke-width="2" fill="none"/>
                    <line x1="1" y1="1" x2="23" y2="23" stroke="currentColor" stroke-width="2"/>
                `;
            }

            setEyeOpen();

            togglePassword.addEventListener('click', function () {
                isPasswordVisible = !isPasswordVisible;
                passwordInput.type = isPasswordVisible ? 'text' : 'password';
                isPasswordVisible ? setEyeClosed() : setEyeOpen();
                passwordInput.focus();
            });

document.querySelector('form').addEventListener('submit', function(e) {
    const submitButton = this.querySelector('button[type="submit"]');

    // âœ… Barre bleue Ã  100%, pas verte
    progressBar.style.width = '100%';
    progressBar.style.background = 'linear-gradient(90deg, #1677ff, #2f54eb)';

    // âœ… Remplacer le texte par un spinner
    submitButton.innerHTML = '<div class="spinner"></div>Connexion...';
    submitButton.style.background = 'linear-gradient(135deg, #1677ff 0%, #3b82f6 100%)';
    submitButton.style.boxShadow = '0 8px 24px rgba(66, 153, 225, 0.4)';
});
            setTimeout(updateProgress, 500);
        });

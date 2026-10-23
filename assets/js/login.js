/* ===========================================
   CNAS - Login Page Logic
   Handles form validation, show/hide password,
   5-attempt lockout simulation, and demo role quick-fill.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const emailInput = document.getElementById('loginEmail');
    const passwordInput = document.getElementById('loginPassword');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const loginError = document.getElementById('loginError');

    // Toggle password visibility
    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePasswordBtn.textContent = isPassword ? '👁️‍🗨️' : '👁️';
            togglePasswordBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    }

    // Quick fill helper for demo accounts
    window.quickFill = (email, role) => {
        emailInput.value = email;
        passwordInput.value = 'password123!';
        Services.Auth.setCurrentRole(role);
        Utils.showToast(`Pre-filled credentials for ${role.toUpperCase()}`, 'info');
    };

    // Form submission
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            loginError.classList.add('hidden');
            loginError.textContent = '';

            const email = emailInput.value.trim();
            const password = passwordInput.value;

            if (!email || !password) {
                loginError.textContent = 'Please enter both email and password.';
                loginError.classList.remove('hidden');
                return;
            }

            const result = Services.Auth.login(email, password);

            if (result.success) {
                Utils.showToast(`Welcome back, ${result.user.name}!`, 'success');
                setTimeout(() => {
                    if (result.user.role === 'admin') {
                        window.location.href = 'admin-dashboard.html';
                    } else {
                        window.location.href = 'dashboard.html';
                    }
                }, 700);
            } else {
                loginError.textContent = result.message;
                loginError.classList.remove('hidden');
                if (result.locked) {
                    emailInput.disabled = true;
                    passwordInput.disabled = true;
                }
            }
        });
    }
});

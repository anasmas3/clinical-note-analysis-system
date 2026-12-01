/* ===========================================
   CNAS - Login Page Logic
   Handles form validation, show/hide password,
   5-attempt lockout simulation, and demo role quick-fill.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const usernameInput = document.getElementById('loginUsername');
    const passwordInput = document.getElementById('loginPassword');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const loginError = document.getElementById('loginError');

    if (new URLSearchParams(window.location.search).get('timeout') === '1') {
        Utils.showToast('You were logged out after a period of inactivity (FR-06).', 'info', 6000);
    }

    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePasswordBtn.textContent = isPassword ? '👁️‍🗨️' : '👁️';
            togglePasswordBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    }

    window.quickFill = (username, role) => {
        usernameInput.value = username;
        passwordInput.value = 'password123!';
        Services.Auth.setCurrentRole(role);
        Utils.showToast(`Pre-filled credentials for ${role.toUpperCase()}`, 'info');
    };

    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            loginError.classList.add('hidden');
            loginError.textContent = '';

            const username = usernameInput.value.trim();
            const password = passwordInput.value;

            if (!username || !password) {
                loginError.textContent = 'Please enter both username and password.';
                loginError.classList.remove('hidden');
                return;
            }

            const result = Services.Auth.login(username, password);

            if (result.success) {
                Utils.showToast(`Welcome back, ${result.user.name}!`, 'success');
                setTimeout(() => {
                    if (result.user.role === 'admin') {
                        window.location.href = 'admin-dashboard.html';
                    } else if (result.user.role === 'patient') {
                        window.location.href = 'user-dashboard.html';
                    } else {
                        window.location.href = 'dashboard.html';
                    }
                }, 700);
            } else {
                loginError.textContent = result.message;
                loginError.classList.remove('hidden');
                if (result.needsVerification) {
                    const link = document.createElement('a');
                    link.href = 'verify-email.html?user=' + encodeURIComponent(result.userId);
                    link.textContent = ' Open verification page (simulated email)';
                    loginError.appendChild(link);
                }
                if (result.locked) {
                    usernameInput.disabled = true;
                    passwordInput.disabled = true;
                }
            }
        });
    }
});

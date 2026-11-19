/* ===========================================
   CNAS - Administrator Registration Page Logic
   Validates 9+ character password with uppercase and digit,
   and handles admin-specific registration feedback.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const registerForm = document.getElementById('adminRegisterForm');
    const passwordInput = document.getElementById('adminPassword');
    const confirmPasswordInput = document.getElementById('adminConfirmPassword');
    const togglePasswordBtn = document.getElementById('toggleAdminPassword');
    const usernameInput = document.getElementById('adminUsername');

    const reqLength = document.getElementById('adminReqLength');
    const reqUpper = document.getElementById('adminReqUpper');
    const reqNumber = document.getElementById('adminReqNumber');
    const strengthBar = document.getElementById('adminStrengthBar');
    const regAlert = document.getElementById('adminRegAlert');

    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePasswordBtn.textContent = isPassword ? '👁️‍🗨️' : '👁️';
        });
    }

    if (passwordInput) {
        passwordInput.addEventListener('input', () => {
            const val = passwordInput.value;
            const evalResult = Utils.evaluatePasswordStrength(val);

            reqLength.className = 'password-req-item ' + (evalResult.length ? 'met' : '');
            reqUpper.className = 'password-req-item ' + (evalResult.hasUpper ? 'met' : '');
            reqNumber.className = 'password-req-item ' + (evalResult.hasNumber ? 'met' : '');
            strengthBar.className = 'password-strength-bar ' + evalResult.status;
        });
    }

    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            e.preventDefault();
            regAlert.classList.add('hidden');
            regAlert.className = 'alert hidden';

            const fullName = document.getElementById('adminFullName').value.trim();
            const username = usernameInput.value.trim();
            const email = document.getElementById('adminEmail').value.trim();
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;

            if (!fullName || !username || !email || !password || !confirmPassword) {
                regAlert.textContent = 'Please complete all required fields.';
                regAlert.className = 'alert alert-error';
                regAlert.classList.remove('hidden');
                return;
            }

            const strength = Utils.evaluatePasswordStrength(password);
            if (!strength.length || !strength.hasUpper || !strength.hasNumber) {
                regAlert.textContent = 'Password must be at least 9 characters long, contain an uppercase letter and a numeric digit.';
                regAlert.className = 'alert alert-error';
                regAlert.classList.remove('hidden');
                return;
            }

            if (password !== confirmPassword) {
                regAlert.textContent = 'Passwords do not match. Please verify both fields.';
                regAlert.className = 'alert alert-error';
                regAlert.classList.remove('hidden');
                return;
            }

            const result = Services.Auth.register({
                fullName,
                username,
                email,
                password,
                role: 'admin',
                licenseId: null,
                department: document.getElementById('adminDepartment').value
            });

            if (result.success) {
                regAlert.textContent = 'Administrator account created successfully!';
                regAlert.className = 'alert alert-success';
                regAlert.classList.remove('hidden');
                registerForm.reset();

                setTimeout(() => {
                    Utils.showToast('Redirecting to Login...', 'info');
                    window.location.href = 'login.html';
                }, 1800);
            } else {
                regAlert.textContent = result.message;
                regAlert.className = 'alert alert-error';
                regAlert.classList.remove('hidden');
            }
        });
    }
});

/* ===========================================
   CNAS - Registration Page Logic
   Validates 9+ character password with uppercase and digit,
   conditional medical license field, and registration feedback.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const registerForm = document.getElementById('registerForm');
    const roleSelect = document.getElementById('regRole');
    const licenseContainer = document.getElementById('licenseContainer');
    const licenseInput = document.getElementById('regLicense');
    const passwordInput = document.getElementById('regPassword');
    const confirmPasswordInput = document.getElementById('regConfirmPassword');
    const togglePasswordBtn = document.getElementById('toggleRegPassword');
    const usernameInput = document.getElementById('regUsername');

    const reqLength = document.getElementById('reqLength');
    const reqUpper = document.getElementById('reqUpper');
    const reqNumber = document.getElementById('reqNumber');
    const strengthBar = document.getElementById('strengthBar');
    const regAlert = document.getElementById('regAlert');

    const updateRoleFields = () => {
        if (!roleSelect || !licenseContainer) return;

        if (roleSelect.value === 'provider') {
            licenseContainer.classList.remove('hidden');
            if (licenseInput) licenseInput.setAttribute('required', 'required');
        } else {
            licenseContainer.classList.add('hidden');
            if (licenseInput) licenseInput.removeAttribute('required');
        }
    };

    if (roleSelect && licenseContainer) {
        updateRoleFields();
        roleSelect.addEventListener('change', updateRoleFields);
    }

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

            const fullName = document.getElementById('regFullName').value.trim();
            const username = usernameInput.value.trim();
            const email = document.getElementById('regEmail').value.trim();
            const role = roleSelect.value;
            const licenseId = licenseInput ? licenseInput.value.trim() : '';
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

            if (role === 'provider' && !licenseId) {
                regAlert.textContent = 'Medical License ID is mandatory for Healthcare Provider registration.';
                regAlert.className = 'alert alert-error';
                regAlert.classList.remove('hidden');
                return;
            }

            const result = Services.Auth.register({
                fullName,
                username,
                email,
                password,
                role,
                licenseId,
                department: document.getElementById('regDepartment').value
            });

            if (result.success) {
                regAlert.textContent = result.message;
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

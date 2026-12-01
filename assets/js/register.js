/* ===========================================
   CNAS - Registration Page Logic (SRS FR-01, FR-02, FR-46)
   One sign-up form with a role choice: Doctor, Nurse, Admin or Patient.
   Password: at least 8 characters with letters and digits (FR-01).
   Every new account must verify its email; Doctor, Nurse and Admin
   accounts then wait for administrator approval (FR-03).
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const registerForm = document.getElementById('registerForm');
    const roleSelect = document.getElementById('regRole');
    const roleHint = document.getElementById('roleHint');
    const staffFields = document.getElementById('staffFields');
    const patientFields = document.getElementById('patientFields');
    const passwordInput = document.getElementById('regPassword');
    const confirmPasswordInput = document.getElementById('regConfirmPassword');
    const togglePasswordBtn = document.getElementById('toggleRegPassword');
    const reqLength = document.getElementById('reqLength');
    const reqLetter = document.getElementById('reqLetter');
    const reqNumber = document.getElementById('reqNumber');
    const strengthBar = document.getElementById('strengthBar');
    const regAlert = document.getElementById('regAlert');

    const showError = (msg) => {
        regAlert.textContent = msg;
        regAlert.className = 'alert alert-error';
    };

    const updateRoleFields = () => {
        const isPatient = roleSelect.value === 'patient';
        patientFields.classList.toggle('hidden', !isPatient);
        staffFields.classList.toggle('hidden', isPatient);
        roleHint.textContent = isPatient
            ? 'Patient accounts are active after you verify your email. Your medical records appear after the clinic links your account at your visit.'
            : 'Doctor, Nurse and Admin accounts are activated by an administrator after you verify your email (FR-03).';
    };
    roleSelect.addEventListener('change', updateRoleFields);
    updateRoleFields();

    togglePasswordBtn.addEventListener('click', () => {
        const isPassword = passwordInput.type === 'password';
        passwordInput.type = isPassword ? 'text' : 'password';
        togglePasswordBtn.textContent = isPassword ? '👁️‍🗨️' : '👁️';
    });

    passwordInput.addEventListener('input', () => {
        const r = Utils.evaluatePasswordStrength(passwordInput.value);
        reqLength.className = 'password-req-item ' + (r.length ? 'met' : '');
        reqLetter.className = 'password-req-item ' + (r.hasLetter ? 'met' : '');
        reqNumber.className = 'password-req-item ' + (r.hasNumber ? 'met' : '');
        strengthBar.className = 'password-strength-bar ' + r.status;
    });

    registerForm.addEventListener('submit', (e) => {
        e.preventDefault();
        regAlert.className = 'alert hidden';

        const role = roleSelect.value;
        const fullName = document.getElementById('regFullName').value.trim();
        const email = document.getElementById('regEmail').value.trim();
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        const data = { fullName, email, password, role };

        if (!fullName || !email || !password || !confirmPassword) {
            return showError('Please complete all required fields.');
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return showError('Please enter a valid email address.');
        }
        if (role === 'patient') {
            data.phone = document.getElementById('regPhone').value.trim();
            data.nationalId = document.getElementById('regNationalId').value.trim();
            data.dateOfBirth = document.getElementById('regDob').value;
            if (!data.phone || !data.nationalId || !data.dateOfBirth) {
                return showError('Patients must enter phone, national ID and date of birth.');
            }
            if (!/^\d{14}$/.test(data.nationalId)) {
                return showError('National ID must be exactly 14 digits.');
            }
            if (new Date(data.dateOfBirth) > new Date()) {
                return showError('Date of birth cannot be in the future.');
            }
        } else {
            data.department = document.getElementById('regDepartment').value.trim();
        }
        if (!Utils.evaluatePasswordStrength(password).valid) {
            return showError('Password must be at least 8 characters long and contain letters and digits (FR-01).');
        }
        if (password !== confirmPassword) {
            return showError('Passwords do not match. Please verify both fields.');
        }

        const result = Services.Auth.register(data);
        if (!result.success) return showError(result.message);

        regAlert.textContent = result.message;
        regAlert.className = 'alert alert-success';
        registerForm.reset();
        setTimeout(() => {
            window.location.href = 'verify-email.html?user=' + encodeURIComponent(result.user.id);
        }, 1200);
    });
});

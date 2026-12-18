/* ===========================================
   CNAS - Settings Controller
   Display preferences, notification toggles,
   session security parameters, and profile summary.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const user = Services.Auth.getCurrentUser();
    const role = Services.Auth.getCurrentRole();

    // Populate Account Info
    if (user) {
        document.getElementById('profileName').textContent = user.name;
        document.getElementById('profileEmail').textContent = user.email;
        document.getElementById('profileRole').textContent = ({ provider: 'Doctor', staff: 'Nurse', admin: 'Admin', patient: 'Patient' })[user.role] || user.role;
        document.getElementById('profileDept').textContent = user.department || 'Clinical Practice';
        document.getElementById('profileLicense').textContent = user.department || '—';
        document.getElementById('profileMfa').textContent = user.mfaEnabled ? 'Enabled (Simulated)' : 'Disabled';
    }

    // Save Notifications
    const notifForm = document.getElementById('notifSettingsForm');
    if (notifForm) {
        notifForm.addEventListener('submit', (e) => {
            e.preventDefault();
            Utils.showToast('Notification preferences saved.', 'success');
        });
    }

    // Password Change Demo
    const passForm = document.getElementById('changePassForm');
    if (passForm) {
        passForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const p1 = document.getElementById('newPassInput').value;
            const p2 = document.getElementById('confirmNewPassInput').value;

            if (!Utils.evaluatePasswordStrength(p1).valid) {
                Utils.showToast('New password must be at least 8 characters with letters and digits (FR-01).', 'error');
                return;
            }

            if (p1 !== p2) {
                Utils.showToast('Passwords do not match.', 'error');
                return;
            }

            Utils.showToast('Password successfully updated (simulated).', 'success');
            passForm.reset();
        });
    }
});

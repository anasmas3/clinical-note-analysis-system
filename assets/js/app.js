/* ===========================================
   CNAS - Application Bootstrap
   Common initialization script across all authenticated pages.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    // Determine active filename
    const pathParts = window.location.pathname.split('/');
    let currentFileName = pathParts[pathParts.length - 1] || 'index.html';
    if (currentFileName === '') currentFileName = 'index.html';

    // List of public pages that do not require an active session
    const publicPages = ['index.html', 'login.html', 'register.html', 'forgot-password.html', 'reset-password.html', 'verify-email.html'];

    // Pages each role may open (SRS FR-07 and the permission matrix in SDD 8.2).
    // Prototype only: this check runs in the browser; the PHP version must check on the server.
    const ROLE_PAGES = {
        provider: ['dashboard.html', 'upload-note.html', 'notes.html', 'analysis.html', 'history.html', 'reports.html',
                   'forum.html', 'ehr-integration.html', 'feedback.html', 'appointments.html', 'settings.html', 'help.html'],
        staff: ['dashboard.html', 'upload-note.html', 'notes.html', 'analysis.html', 'history.html',
                'forum.html', 'feedback.html', 'settings.html', 'help.html'],
        admin: ['admin-dashboard.html', 'users.html', 'admin-submissions.html', 'admin-settings.html', 'admin-feedback.html',
                'admin-moderation.html', 'admin-audit-logs.html', 'reports.html', 'ehr-integration.html', 'forum.html', 'appointments.html',
                'settings.html', 'help.html'],
        patient: ['user-dashboard.html']
    };

    if (!publicPages.includes(currentFileName)) {
        // Authenticated page: a logged-in user is required
        let user = Services.Auth.getCurrentUser();
        if (!user) {
            window.location.replace('login.html');
            return;
        }

        const allowed = ROLE_PAGES[user.role] || [];
        if (!allowed.includes(currentFileName)) {
            document.body.innerHTML = `
                <div style="max-width:520px;margin:15vh auto;padding:32px;text-align:center;font-family:sans-serif;">
                    <h1 style="font-size:1.5rem;margin-bottom:8px;">Access denied</h1>
                    <p style="color:#718096;">Your role cannot open this page (FR-07).</p>
                    <p><a href="${window.Navigation ? Navigation.getDashboardForRole(user.role) : 'login.html'}">Go to your dashboard</a></p>
                </div>`;
            return;
        }

        // Initialize Navigation components
        if (window.Navigation) {
            Navigation.renderSidebar(currentFileName);
            
            // Set dynamic title if topbar exists
            const pageHeaderTitle = document.querySelector('.page-header h1');
            const pageTitle = pageHeaderTitle ? pageHeaderTitle.textContent.trim() : 'CNAS Portal';
            Navigation.renderTopbar(pageTitle, [
                { label: 'CNAS', url: 'dashboard.html' },
                { label: pageTitle, url: currentFileName }
            ]);

            Navigation.initInactivityWarning();
        }

    }

    // Global Modal dismiss on Backdrop click or Escape key
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                modal.classList.remove('active');
            });
            document.body.style.overflow = '';
        }
    });

    // Close mobile sidebar on backdrop click
    const mobileOverlay = document.querySelector('.sidebar-overlay');
    const sidebar = document.getElementById('sidebar');
    if (mobileOverlay && sidebar) {
        mobileOverlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            mobileOverlay.classList.remove('active');
        });
    }
});

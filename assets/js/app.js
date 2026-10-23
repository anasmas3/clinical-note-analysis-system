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

    if (!publicPages.includes(currentFileName)) {
        // Authenticated page: ensure user exists
        let user = Services.Auth.getCurrentUser();
        if (!user) {
            // Default to provider demo account
            user = Services.Auth.setCurrentRole('provider');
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

        // Inject Educational Prototype Watermark Banner if not present
        if (!document.querySelector('.demo-disclaimer-banner')) {
            const banner = document.createElement('div');
            banner.className = 'demo-disclaimer-banner';
            banner.style.cssText = 'background: #253247; color: #fff; font-size: 0.75rem; padding: 6px 16px; text-align: center; border-bottom: 2px solid #16A6A1; display: flex; align-items: center; justify-content: center; gap: 8px; z-index: 999;';
            banner.innerHTML = `
                <span>⚠️ <strong>EDUCATIONAL PROTOTYPE (PHASE 1):</strong> All clinical notes, patient identifiers, and NLP extraction results are synthetic demonstrations. No real clinical recommendations, backend database, or live EHR integration exist.</span>
            `;
            const mainContent = document.querySelector('.main-content');
            if (mainContent) {
                mainContent.insertBefore(banner, mainContent.firstChild);
            }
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

/* ===========================================
   CNAS - Shared Navigation
   Renders role-aware sidebar, topbar, mobile menu,
   and handles demo role switching via small blue button.
   =========================================== */

const Navigation = {
    /**
     * Navigation menu configurations per role according to SRS
     */
    menus: {
        patient: [
            {
                section: 'My Portal (final phase)',
                items: [
                    { label: 'Overview', url: 'user-dashboard.html', icon: '📊' },
                    { label: 'Book Appointment', url: 'user-dashboard.html#book', icon: '📅' },
                    { label: 'My Appointments', url: 'user-dashboard.html#appointments', icon: '🗓️' },
                    { label: 'My Records', url: 'user-dashboard.html#records', icon: '📋' }
                ]
            },
            {
                section: 'Account',
                items: [
                    { label: 'My Profile', url: 'user-dashboard.html#profile', icon: '👤' },
                    { label: 'Help', url: 'user-dashboard.html#help', icon: 'ℹ️' },
                    { label: 'Logout', url: 'login.html', icon: '🚪', isLogout: true }
                ]
            }
        ],
        provider: [
            {
                section: 'Clinical Workspace',
                items: [
                    { label: 'Dashboard', url: 'dashboard.html', icon: '📊' },
                    { label: 'Upload / New Analysis', url: 'upload-note.html', icon: '📤' },
                    { label: 'My Clinical Notes', url: 'notes.html', icon: '📋' },
                    { label: 'Analysis Workspace', url: 'analysis.html', icon: '🔬', badge: 'Active' },
                    { label: 'Analysis History', url: 'history.html', icon: '🕒' },
                    { label: 'Appointments', url: 'appointments.html', icon: '📅' }
                ]
            },
            {
                section: 'Reports & Collaboration',
                items: [
                    { label: 'Custom Reports', url: 'reports.html', icon: '📈' },
                    { label: 'Discussion Forum', url: 'forum.html', icon: '💬' },
                    { label: 'Mock EHR (simulated)', url: 'ehr-integration.html', icon: '🏥' },
                    { label: 'Rate Analyses', url: 'feedback.html', icon: '⭐' }
                ]
            },
            {
                section: 'System',
                items: [
                    { label: 'Settings', url: 'settings.html', icon: '⚙️' },
                    { label: 'Help / About', url: 'help.html', icon: 'ℹ️' },
                    { label: 'Logout', url: 'login.html', icon: '🚪', isLogout: true }
                ]
            }
        ],
        staff: [
            {
                section: 'Clinical Support',
                items: [
                    { label: 'Dashboard', url: 'dashboard.html', icon: '📊' },
                    { label: 'Upload / New Analysis', url: 'upload-note.html', icon: '📤' },
                    { label: 'Assigned Notes', url: 'notes.html', icon: '📋' },
                    { label: 'Analysis History', url: 'history.html', icon: '🕒' }
                ]
            },
            {
                section: 'Collaboration',
                items: [
                    { label: 'Discussion Forum', url: 'forum.html', icon: '💬' },
                    { label: 'Rate Analyses', url: 'feedback.html', icon: '⭐' }
                ]
            },
            {
                section: 'System',
                items: [
                    { label: 'Settings', url: 'settings.html', icon: '⚙️' },
                    { label: 'Help / About', url: 'help.html', icon: 'ℹ️' },
                    { label: 'Logout', url: 'login.html', icon: '🚪', isLogout: true }
                ]
            }
        ],
        admin: [
            {
                section: 'Administration',
                items: [
                    { label: 'Admin Dashboard', url: 'admin-dashboard.html', icon: '🛡️' },
                    { label: 'User Management', url: 'users.html', icon: '👥' },
                    { label: 'Note Submissions', url: 'admin-submissions.html', icon: '📑' },
                    { label: 'Appointments', url: 'appointments.html', icon: '📅' },
                    { label: 'System Settings', url: 'admin-settings.html', icon: '⚙️' }
                ]
            },
            {
                section: 'Analytics & Quality',
                items: [
                    { label: 'Analytics & Feedback Review', url: 'admin-feedback.html', icon: '🔬' },
                    { label: 'Reports', url: 'reports.html', icon: '📈' },
                    { label: 'Forum Moderation', url: 'admin-moderation.html', icon: '🛡️' },
                    { label: 'Mock EHR (simulated)', url: 'ehr-integration.html', icon: '🏥' },
                    { label: 'Audit Logs', url: 'admin-audit-logs.html', icon: '📜' }
                ]
            },
            {
                section: 'System',
                items: [
                    { label: 'Settings', url: 'settings.html', icon: '⚙️' },
                    { label: 'Help / About', url: 'help.html', icon: 'ℹ️' },
                    { label: 'Logout', url: 'login.html', icon: '🚪', isLogout: true }
                ]
            }
        ]
    },

    /**
     * Dashboard URL per role
     */
    getDashboardForRole(role) {
        if (role === 'admin') return 'admin-dashboard.html';
        if (role === 'patient') return 'user-dashboard.html';
        return 'dashboard.html';
    },

    /**
     * Display name per role
     */
    getRoleDisplayName(role) {
        const names = {
            patient: 'Patient',
            provider: 'Doctor',
            staff: 'Nurse',
            admin: 'Admin'
        };
        return names[role] || role;
    },

    /**
     * Dashboard title per role
     */
    getDashboardTitle(role) {
        const titles = {
            patient: 'Patient Portal',
            provider: 'Clinical Workspace Dashboard',
            staff: 'Clinical Workspace Dashboard',
            admin: 'System Administration'
        };
        return titles[role] || 'Dashboard';
    },

    /**
     * Render the sidebar navigation dynamically
     */
    renderSidebar(activePage = '') {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;

        const role = Services.Auth.getCurrentRole();
        const user = Services.Auth.getCurrentUser();
        const menuSections = this.menus[role] || this.menus.provider;

        let roleDisplay = 'Doctor (healthcare provider)';
        if (role === 'patient') roleDisplay = 'Patient';
        else if (role === 'staff') roleDisplay = 'Nurse (clinical staff)';
        else if (role === 'admin') roleDisplay = 'Admin';

        let navHtml = '';
        menuSections.forEach(section => {
            navHtml += `<div class="nav-section">`;
            navHtml += `<div class="nav-section-title">${section.section}</div>`;
            section.items.forEach(item => {
                // For hash-based links (user dashboard tabs), match by hash
                const curHash = window.location.hash;
                let isActive = (item.url === activePage) && !(curHash && curHash !== '#overview' && item.url.indexOf('#') === -1 && menuSections.some(sec => sec.items.some(i => i.url === activePage + curHash)));
                if (!isActive && item.url.includes('#')) {
                    const baseUrl = item.url.split('#')[0];
                    const hash = item.url.split('#')[1];
                    isActive = (baseUrl === activePage && window.location.hash === '#' + hash);
                }
                const clickHandler = item.isLogout ? `onclick="Services.Auth.logout()"` : '';
                navHtml += `
                    <a href="${item.url}" class="nav-link ${isActive ? 'active' : ''}" ${clickHandler}>
                        <span class="nav-link-icon">${item.icon}</span>
                        <span class="nav-link-text">${item.label}</span>
                        ${item.badge ? `<span class="nav-link-badge" style="background: var(--color-teal);">${item.badge}</span>` : ''}
                    </a>
                `;
            });
            navHtml += `</div>`;
        });

        sidebar.innerHTML = `
            <div class="sidebar-header">
                <div class="sidebar-logo">CN</div>
                <div>
                    <div class="sidebar-title">CNAS Portal</div>
                    <div class="sidebar-subtitle">Phase 1 Frontend Prototype</div>
                </div>
            </div>

            <nav class="sidebar-nav" aria-label="Main Navigation">
                ${navHtml}
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="sidebar-avatar">${user ? user.avatar : 'U'}</div>
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name">${user ? user.name : 'User'}</div>
                        <div class="sidebar-user-role">${roleDisplay}</div>
                    </div>
                </div>
            </div>
        `;
    },

    /**
     * Render topbar: breadcrumb on left, small blue Switch Role button on right
     */
    renderTopbar(title = 'Dashboard', breadcrumbs = []) {
        const topbar = document.getElementById('topbar');
        if (!topbar) return;

        const role = Services.Auth.getCurrentRole();
        const isInDemoMode = sessionStorage.getItem('CNAS_demoPreviewRole') !== null;
        const demoRole = sessionStorage.getItem('CNAS_demoPreviewRole');

        // Build breadcrumb HTML — "CNAS / Page Title"
        const dashboardUrl = this.getDashboardForRole(role);
        let breadcrumbHtml = `<a href="${dashboardUrl}" class="topbar-breadcrumb-link">CNAS</a>`;
        breadcrumbHtml += `<span class="topbar-breadcrumb-sep">/</span>`;
        breadcrumbHtml += `<span class="topbar-breadcrumb-current">${Utils.escapeHtml(title)}</span>`;

        // Demo preview text (small, inline)
        let demoIndicator = '';
        if (isInDemoMode) {
            demoIndicator = `<span class="demo-indicator">Demo Preview: ${this.getRoleDisplayName(demoRole)}</span>`;
        }

        topbar.innerHTML = `
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation menu">☰</button>
                <div class="topbar-breadcrumb">
                    ${breadcrumbHtml}
                </div>
                ${demoIndicator}
            </div>

            <div class="topbar-right">
                <!-- Small blue Switch Role button -->
                <div class="switch-role-wrapper">
                    <button class="switch-role-btn" id="switchRoleBtn" title="Switch demo role">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="17 1 21 5 17 9"></polyline>
                            <path d="M3 11V9a4 4 0 0 1 4-4h14"></path>
                            <polyline points="7 23 3 19 7 15"></polyline>
                            <path d="M21 13v2a4 4 0 0 1-4 4H3"></path>
                        </svg>
                        Demo: Switch Role
                    </button>
                    <div class="switch-role-dropdown" id="switchRoleDropdown">
                        ${isInDemoMode ? `
                            <button class="switch-role-option switch-role-return" data-action="return">
                                <span>↩</span> Return to My Dashboard
                            </button>
                            <div class="switch-role-divider"></div>
                        ` : ''}
                        <div class="text-xs text-secondary" style="padding: 6px 12px;">Demo only: not part of the real system</div>
                        <button class="switch-role-option ${role === 'patient' ? 'current' : ''}" data-role="patient">
                            <span>👤</span> Patient
                        </button>
                        <button class="switch-role-option ${role === 'provider' ? 'current' : ''}" data-role="provider">
                            <span>🩺</span> Doctor
                        </button>
                        <button class="switch-role-option ${role === 'staff' ? 'current' : ''}" data-role="staff">
                            <span>📋</span> Nurse
                        </button>
                        <button class="switch-role-option ${role === 'admin' ? 'current' : ''}" data-role="admin">
                            <span>🛡️</span> Admin
                        </button>
                    </div>
                </div>
                <!-- Notification Bell -->
                <button class="topbar-icon-btn" id="notificationBtn" aria-label="Notifications" title="System Notifications (Simulated)">
                    🔔
                    <span class="notification-dot"></span>
                </button>
            </div>
        `;

        // ---- Wire Switch Role button ----
        const switchBtn = document.getElementById('switchRoleBtn');
        const switchDropdown = document.getElementById('switchRoleDropdown');
        if (switchBtn && switchDropdown) {
            switchBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                switchDropdown.classList.toggle('open');
            });

            switchDropdown.querySelectorAll('.switch-role-option').forEach(option => {
                option.addEventListener('click', (e) => {
                    e.stopPropagation();
                    switchDropdown.classList.remove('open');

                    if (option.dataset.action === 'return') {
                        this._returnToOriginalDashboard();
                        return;
                    }

                    if (option.dataset.role) {
                        this._switchDemoRole(option.dataset.role);
                    }
                });
            });

            // Close on outside click
            document.addEventListener('click', () => {
                switchDropdown.classList.remove('open');
            });

            // Close on Escape
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') switchDropdown.classList.remove('open');
            });
        }

        // ---- Wire mobile menu button ----
        const mobileBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        if (mobileBtn && sidebar) {
            mobileBtn.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
        }

        // ---- Wire notification bell ----
        const notifBtn = document.getElementById('notificationBtn');
        if (notifBtn) {
            notifBtn.addEventListener('click', () => {
                Utils.showToast('Simulated notification: New note analysis ready for clinical review (NOTE-003).', 'info', 5000);
            });
        }
    },

    /**
     * Switch to a demo role (preserving original role)
     */
    _switchDemoRole(newRole) {
        const currentRole = Services.Auth.getCurrentRole();

        // Store original role on first switch
        if (!sessionStorage.getItem('CNAS_originalRole')) {
            sessionStorage.setItem('CNAS_originalRole', currentRole);
        }

        Services.Auth.setCurrentRole(newRole);
        sessionStorage.setItem('CNAS_demoPreviewRole', newRole);

        Utils.showToast(`Switched to Demo Preview: ${this.getRoleDisplayName(newRole)}`, 'info');
        window.location.href = this.getDashboardForRole(newRole);
    },

    /**
     * Return to the user's original dashboard
     */
    _returnToOriginalDashboard() {
        const originalRole = sessionStorage.getItem('CNAS_originalRole');
        if (originalRole) {
            Services.Auth.setCurrentRole(originalRole);
            sessionStorage.removeItem('CNAS_originalRole');
            sessionStorage.removeItem('CNAS_demoPreviewRole');
            Utils.showToast(`Returned to your ${this.getRoleDisplayName(originalRole)} dashboard.`, 'success');
            window.location.href = this.getDashboardForRole(originalRole);
        }
    },

    /**
     * Attach session inactivity warning simulator (FR-06: idle timeout, default 15 minutes)
     */
    initInactivityWarning() {
        // Reads the timeout from admin settings (FR-10). Warns 1 minute before, then logs out.
        const cfg = (window.Services && Services.Admin) ? Services.Admin.getConfig() : {};
        const minutes = cfg.sessionTimeout || 15;
        const limitMs = minutes * 60 * 1000;
        const warnMs = Math.max(limitMs - 60 * 1000, 30 * 1000);
        let warnTimer, logoutTimer;

        const reset = () => {
            clearTimeout(warnTimer);
            clearTimeout(logoutTimer);
            warnTimer = setTimeout(() => {
                Utils.showToast('You will be logged out in 1 minute because of inactivity (FR-06).', 'warning', 8000);
            }, warnMs);
            logoutTimer = setTimeout(() => {
                Services.Auth.logout();
                window.location.href = 'login.html?timeout=1';
            }, limitMs);
        };

        ['click', 'keydown', 'mousemove', 'scroll'].forEach(evt => {
            window.addEventListener(evt, reset, { passive: true });
        });
        reset();
    }
};

// Global export
if (typeof window !== 'undefined') {
    window.Navigation = Navigation;
}

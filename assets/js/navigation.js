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
        user: [
            {
                section: 'My Portal',
                items: [
                    { label: 'Dashboard', url: 'user-dashboard.html', icon: '📊' },
                    { label: 'Patient Intake Forms', url: 'user-dashboard.html#intake', icon: '📋' },
                    { label: 'My Requests', url: 'user-dashboard.html#requests', icon: '📨' },
                    { label: 'Appointment Requests', url: 'user-dashboard.html#appointments', icon: '📅' },
                    { label: 'Notifications', url: 'user-dashboard.html#notifications', icon: '🔔' }
                ]
            },
            {
                section: 'Account',
                items: [
                    { label: 'My Profile', url: 'user-dashboard.html#profile', icon: '👤' },
                    { label: 'Website Feedback', url: 'user-dashboard.html#feedback', icon: '💬' },
                    { label: 'Help & Support', url: 'user-dashboard.html#help', icon: 'ℹ️' },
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
                    { label: 'Analysis History', url: 'history.html', icon: '🕒' }
                ]
            },
            {
                section: 'Reports & Collaboration',
                items: [
                    { label: 'Custom Reports', url: 'reports.html', icon: '📈' },
                    { label: 'Discussion Forum', url: 'forum.html', icon: '💬' },
                    { label: 'EHR Integration', url: 'ehr-integration.html', icon: '🏥' },
                    { label: 'Model Feedback', url: 'feedback.html', icon: '⭐' }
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
                    { label: 'Clinical Reports (Limited)', url: 'reports.html', icon: '📈' },
                    { label: 'Discussion Forum', url: 'forum.html', icon: '💬' },
                    { label: 'Submit Feedback', url: 'feedback.html', icon: '⭐' }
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
                    { label: 'System Configuration', url: 'admin-settings.html', icon: '⚙️' }
                ]
            },
            {
                section: 'Analytics & Quality',
                items: [
                    { label: 'Feedback & Model Review', url: 'admin-feedback.html', icon: '🔬' },
                    { label: 'Forum Moderation', url: 'admin-moderation.html', icon: '🛡️' },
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
        if (role === 'user') return 'user-dashboard.html';
        return 'dashboard.html';
    },

    /**
     * Display name per role
     */
    getRoleDisplayName(role) {
        const names = {
            user: 'User',
            provider: 'Healthcare Provider',
            staff: 'Clinical Staff',
            admin: 'Administrator'
        };
        return names[role] || role;
    },

    /**
     * Dashboard title per role
     */
    getDashboardTitle(role) {
        const titles = {
            user: 'User Dashboard',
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

        let roleDisplay = 'Healthcare Provider';
        if (role === 'user') roleDisplay = 'Regular User';
        else if (role === 'staff') roleDisplay = 'Clinical Staff';
        else if (role === 'admin') roleDisplay = 'System Administrator';

        let navHtml = '';
        menuSections.forEach(section => {
            navHtml += `<div class="nav-section">`;
            navHtml += `<div class="nav-section-title">${section.section}</div>`;
            section.items.forEach(item => {
                // For hash-based links (user dashboard tabs), match by hash
                let isActive = (item.url === activePage);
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
                        Switch Role
                    </button>
                    <div class="switch-role-dropdown" id="switchRoleDropdown">
                        ${isInDemoMode ? `
                            <button class="switch-role-option switch-role-return" data-action="return">
                                <span>↩</span> Return to My Dashboard
                            </button>
                            <div class="switch-role-divider"></div>
                        ` : ''}
                        <button class="switch-role-option ${role === 'user' ? 'current' : ''}" data-role="user">
                            <span>👤</span> User
                        </button>
                        <button class="switch-role-option ${role === 'provider' ? 'current' : ''}" data-role="provider">
                            <span>🩺</span> Healthcare Provider
                        </button>
                        <button class="switch-role-option ${role === 'staff' ? 'current' : ''}" data-role="staff">
                            <span>📋</span> Clinical Staff
                        </button>
                        <button class="switch-role-option ${role === 'admin' ? 'current' : ''}" data-role="admin">
                            <span>🛡️</span> Administrator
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
     * Attach session inactivity warning simulator (SRS §3.1.1: 15-minute timeout)
     */
    initInactivityWarning() {
        let timeoutTimer = setTimeout(() => {
            Utils.showToast('Security Reminder: In production, session will terminate after 15 minutes of inactivity (SRS §3.1.1).', 'warning', 8000);
        }, 5 * 60 * 1000);

        ['click', 'keydown', 'mousemove'].forEach(evt => {
            window.addEventListener(evt, () => {
                clearTimeout(timeoutTimer);
                timeoutTimer = setTimeout(() => {
                    Utils.showToast('Security Reminder: In production, session will terminate after 15 minutes of inactivity (SRS §3.1.1).', 'warning', 8000);
                }, 5 * 60 * 1000);
            }, { passive: true });
        });
    }
};

// Global export
if (typeof window !== 'undefined') {
    window.Navigation = Navigation;
}

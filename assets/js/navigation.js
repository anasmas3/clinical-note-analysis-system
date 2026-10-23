/* ===========================================
   CNAS - Shared Navigation
   Renders role-aware sidebar, topbar, mobile menu,
   and handles demo role switching.
   =========================================== */

const Navigation = {
    /**
     * Navigation menu configurations per role according to SRS
     */
    menus: {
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
     * Render the sidebar navigation dynamically
     */
    renderSidebar(activePage = '') {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;

        const role = Services.Auth.getCurrentRole();
        const user = Services.Auth.getCurrentUser();
        const menuSections = this.menus[role] || this.menus.provider;

        let roleBadgeColor = 'badge-primary';
        let roleDisplay = 'Healthcare Provider';
        if (role === 'staff') {
            roleBadgeColor = 'badge-teal';
            roleDisplay = 'Clinical Staff';
        } else if (role === 'admin') {
            roleBadgeColor = 'badge-warning';
            roleDisplay = 'System Administrator';
        }

        let navHtml = '';
        menuSections.forEach(section => {
            navHtml += `<div class="nav-section">`;
            navHtml += `<div class="nav-section-title">${section.section}</div>`;
            section.items.forEach(item => {
                const isActive = (item.url === activePage) ? 'active' : '';
                const clickHandler = item.isLogout ? `onclick="Services.Auth.logout()"` : '';
                navHtml += `
                    <a href="${item.url}" class="nav-link ${isActive}" ${clickHandler}>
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
                    <div class="sidebar-avatar">${user ? user.avatar : 'DR'}</div>
                    <div class="sidebar-user-info">
                        <div class="sidebar-user-name">${user ? user.name : 'Dr. Sarah Mitchell'}</div>
                        <div class="sidebar-user-role">${roleDisplay}</div>
                    </div>
                </div>
            </div>
        `;
    },

    /**
     * Render topbar with role switcher, breadcrumb, and notification bell
     */
    renderTopbar(title = 'Dashboard', breadcrumbs = []) {
        const topbar = document.getElementById('topbar');
        if (!topbar) return;

        const role = Services.Auth.getCurrentRole();

        let breadcrumbHtml = `<span class="text-bold">${Utils.escapeHtml(title)}</span>`;
        if (breadcrumbs.length > 0) {
            breadcrumbHtml = breadcrumbs.map((b, i) => {
                if (i === breadcrumbs.length - 1) {
                    return `<span>${Utils.escapeHtml(b.label)}</span>`;
                }
                return `<a href="${b.url}">${Utils.escapeHtml(b.label)}</a> <span class="separator">/</span>`;
            }).join(' ');
        }

        topbar.innerHTML = `
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation menu">☰</button>
                <div class="topbar-breadcrumb">
                    ${breadcrumbHtml}
                </div>
            </div>

            <div class="topbar-right">
                <!-- Role Switcher for Demonstration (SRS Requirement §5) -->
                <div class="role-switcher" title="Demonstration Role Switcher (Does not replace Phase 2 backend auth)">
                    <label for="demoRoleSelect"><strong>Demo Role:</strong></label>
                    <select id="demoRoleSelect" aria-label="Demo Role Selection">
                        <option value="provider" ${role === 'provider' ? 'selected' : ''}>🩺 Healthcare Provider</option>
                        <option value="staff" ${role === 'staff' ? 'selected' : ''}>📋 Clinical Staff</option>
                        <option value="admin" ${role === 'admin' ? 'selected' : ''}>🛡️ Administrator</option>
                    </select>
                </div>

                <!-- Notification Bell -->
                <button class="topbar-icon-btn" id="notificationBtn" aria-label="Notifications" title="System Notifications (Simulated)">
                    🔔
                    <span class="notification-dot"></span>
                </button>
            </div>
        `;

        // Wire role switcher
        const select = document.getElementById('demoRoleSelect');
        if (select) {
            select.addEventListener('change', (e) => {
                const newRole = e.target.value;
                Services.Auth.setCurrentRole(newRole);
                Utils.showToast(`Switched interface to: ${newRole.toUpperCase()} mode`, 'info');

                // Redirect to relevant dashboard
                if (newRole === 'admin') {
                    window.location.href = 'admin-dashboard.html';
                } else {
                    window.location.href = 'dashboard.html';
                }
            });
        }

        // Wire mobile menu button
        const mobileBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        if (mobileBtn && sidebar) {
            mobileBtn.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
        }

        // Notification popup demonstration
        const notifBtn = document.getElementById('notificationBtn');
        if (notifBtn) {
            notifBtn.addEventListener('click', () => {
                Utils.showToast('Simulated notification: New note analysis ready for clinical review (NOTE-003).', 'info', 5000);
            });
        }
    },

    /**
     * Attach session inactivity warning simulator (SRS §3.1.1: 15-minute timeout)
     */
    initInactivityWarning() {
        // Show simulated timeout toast after 5 minutes of demo page viewing
        let timeoutTimer = setTimeout(() => {
            Utils.showToast('Security Reminder: In production, session will terminate after 15 minutes of inactivity (SRS §3.1.1).', 'warning', 8000);
        }, 5 * 60 * 1000);

        // Reset on interaction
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

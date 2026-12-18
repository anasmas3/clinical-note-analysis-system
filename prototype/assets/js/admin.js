/* ===========================================
   CNAS - Administrator Controller
   Powers user management, pending provider approval,
   system configuration, audit logs, and model comparison.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------------
    // 1. USER MANAGEMENT (users.html)
    // ------------------------------------------
    const userTableBody = document.getElementById('adminUsersTableBody');
    const userSearchInput = document.getElementById('userSearchInput');
    const userRoleFilter = document.getElementById('userRoleFilter');
    const userStatusFilter = document.getElementById('userStatusFilter');

    function renderUserTable() {
        if (!userTableBody) return;

        const users = Services.Admin.getUsers();
        const query = userSearchInput ? userSearchInput.value.toLowerCase().trim() : '';
        const selectedRole = userRoleFilter ? userRoleFilter.value : 'all';
        const selectedStatus = userStatusFilter ? userStatusFilter.value : 'all';

        let filtered = users.filter(u => {
            const matchesQuery = !query ||
                u.name.toLowerCase().includes(query) ||
                u.email.toLowerCase().includes(query) ||
                false;

            const matchesRole = (selectedRole === 'all') || (u.role === selectedRole);
            const matchesStatus = (selectedStatus === 'all') || (u.status === selectedStatus);

            return matchesQuery && matchesRole && matchesStatus;
        });

        const me = Services.Auth.getCurrentUser();
        const ROLE_BADGES = {
            provider: '<span class="badge badge-primary">Doctor</span>',
            staff: '<span class="badge badge-teal">Nurse</span>',
            admin: '<span class="badge badge-warning">Admin</span>',
            patient: '<span class="badge badge-info">Patient</span>'
        };

        userTableBody.innerHTML = filtered.map(u => {
            const statusBadge = Utils.getStatusBadge(u.status);
            const roleBadge = ROLE_BADGES[u.role] || Utils.escapeHtml(u.role);

            let actionBtns = '';
            if (u.status === 'pending') {
                actionBtns = `<button type="button" class="btn btn-sm btn-success" onclick="approveProviderAction('${u.id}')">Approve</button>
                              <button type="button" class="btn btn-sm btn-ghost text-error" onclick="rejectUserAction('${u.id}')">Reject</button>`;
            } else if (u.status === 'pending_email') {
                actionBtns = `<span class="text-xs text-secondary">Waiting for email verification</span>`;
            } else if (u.status === 'active' && (!me || u.id !== me.id)) {
                actionBtns = `<button type="button" class="btn btn-sm btn-ghost text-error" onclick="toggleUserStatus('${u.id}', 'suspended')">Suspend</button>`;
            } else if (u.status === 'suspended') {
                actionBtns = `<button type="button" class="btn btn-sm btn-teal" onclick="toggleUserStatus('${u.id}', 'active')">Reactivate</button>`;
            }

            return `
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="sidebar-avatar" style="width: 32px; height: 32px; font-size: 0.8rem;">${Utils.escapeHtml(u.avatar || 'U')}</div>
                            <div>
                                <strong>${Utils.escapeHtml(u.name)}</strong>
                                <div class="text-xs text-secondary">${Utils.escapeHtml(u.email)}</div>
                            </div>
                        </div>
                    </td>
                    <td>${roleBadge}</td>
                    <td>${Utils.escapeHtml(u.department || '—')}</td>
                    <td>${statusBadge}</td>
                    <td class="text-right">
                        ${actionBtns}
                    </td>
                </tr>
            `;
        }).join('') || '<tr><td colspan="5" class="text-center py-lg text-secondary">No accounts match these filters.</td></tr>';
        renderPatientLinkTable();
    }

    // Patient accounts that need linking at the clinic (FR-47, final phase)
    const patientLinkBody = document.getElementById('patientLinkTableBody');
    let linkingUserId = null;
    function renderPatientLinkTable() {
        if (!patientLinkBody) return;
        const patients = Services.Admin.getUsers().filter(u => u.role === 'patient' && u.status === 'active');
        patientLinkBody.innerHTML = patients.map(u => `
            <tr>
                <td><strong>${Utils.escapeHtml(u.name)}</strong><div class="text-xs text-secondary">${Utils.escapeHtml(u.email)}</div></td>
                <td><code>${Utils.escapeHtml(u.nationalId || '—')}</code></td>
                <td>${Utils.escapeHtml(u.dateOfBirth || '—')}</td>
                <td>${u.linkedPatientRef ? `<code>${Utils.escapeHtml(u.linkedPatientRef)}</code>` : '<span class="badge badge-neutral">Not linked</span>'}</td>
                <td class="text-right">${u.linkedPatientRef ? '' : `<button type="button" class="btn btn-sm btn-primary" onclick="openLinkPatient('${u.id}')">Link Account</button>`}</td>
            </tr>`).join('') || '<tr><td colspan="5" class="text-center py-lg text-secondary">No active patient accounts.</td></tr>';
    }

    window.openLinkPatient = (userId) => {
        const u = Services.Admin.getUsers().find(x => x.id === userId);
        if (!u) return;
        linkingUserId = userId;
        document.getElementById('linkPatientName').textContent = `${u.name} · National ID ${u.nationalId || '—'} · Born ${u.dateOfBirth || '—'}`;
        const sel = document.getElementById('linkRecordSelect');
        sel.innerHTML = Services.PatientRecords.getLinkableRecords()
            .map(r => `<option value="${Utils.escapeHtml(r)}">${Utils.escapeHtml(r)}</option>`).join('') +
            '<option value="">Create a new record (new MRN)</option>';
        document.getElementById('linkIdChecked').checked = false;
        document.getElementById('linkAlert').className = 'alert hidden';
        Utils.showModal('linkPatientModal');
    };

    window.confirmLinkPatient = () => {
        const ref = document.getElementById('linkRecordSelect').value || null;
        const checked = document.getElementById('linkIdChecked').checked;
        const r = Services.Admin.linkPatientAccount(linkingUserId, ref, checked);
        const box = document.getElementById('linkAlert');
        if (!r.success) {
            box.className = 'alert alert-error';
            box.textContent = r.message;
            return;
        }
        Utils.hideModal('linkPatientModal');
        renderUserTable();
        Utils.showToast(`Account linked to record ${r.patientRef}.`, 'success');
    };

    window.approveProviderAction = (userId) => {
        if (confirm(`Approve account ${userId}? The user will be able to log in.`)) {
            Services.Admin.approveProvider(userId);
            renderUserTable();
            Utils.showToast(`Account ${userId} approved.`, 'success');
        }
    };

    window.rejectUserAction = (userId) => {
        if (confirm(`Reject and remove the sign-up ${userId}?`)) {
            Services.Admin.rejectUser(userId);
            renderUserTable();
            Utils.showToast(`Sign-up ${userId} rejected.`, 'info');
        }
    };

    window.toggleUserStatus = (userId, newStatus) => {
        if (confirm(`Change status of user ${userId} to "${newStatus.toUpperCase()}"?`)) {
            Services.Admin.updateUserStatus(userId, newStatus);
            renderUserTable();
            Utils.showToast(`User status updated to ${newStatus}.`, 'info');
        }
    };

    if (userSearchInput) userSearchInput.addEventListener('input', renderUserTable);
    if (userRoleFilter) userRoleFilter.addEventListener('change', renderUserTable);
    if (userStatusFilter) userStatusFilter.addEventListener('change', renderUserTable);
    renderUserTable();

    // ------------------------------------------
    // 2. AUDIT LOGS (admin-audit-logs.html)
    // ------------------------------------------
    const auditTableBody = document.getElementById('adminAuditTableBody');
    const auditSearch = document.getElementById('auditSearchInput');
    const auditActionFilter = document.getElementById('auditActionFilter');

    function renderAuditTable() {
        if (!auditTableBody) return;

        const logs = Services.Admin.getAuditLogs();
        const query = auditSearch ? auditSearch.value.toLowerCase().trim() : '';
        const selectedAction = auditActionFilter ? auditActionFilter.value : 'all';

        let filtered = logs.filter(log => {
            const matchesQuery = !query ||
                log.action.toLowerCase().includes(query) ||
                log.userName.toLowerCase().includes(query) ||
                log.details.toLowerCase().includes(query) ||
                log.resource.toLowerCase().includes(query);

            const matchesAction = (selectedAction === 'all') || (log.action.includes(selectedAction));

            return matchesQuery && matchesAction;
        });

        auditTableBody.innerHTML = filtered.map(log => {
            let resultBadge = '<span class="badge badge-success">Success</span>';
            if (log.result === 'failure') resultBadge = '<span class="badge badge-error">Failure</span>';
            if (log.result === 'warning' || log.result === 'pending') resultBadge = '<span class="badge badge-warning">Flagged</span>';

            return `
                <tr>
                    <td><code>${log.id}</code></td>
                    <td>${Utils.formatDateTime(log.timestamp)}</td>
                    <td><strong>${Utils.escapeHtml(log.userName)}</strong></td>
                    <td><span class="badge badge-neutral uppercase">${log.action}</span></td>
                    <td><code>${Utils.escapeHtml(log.resource)}</code></td>
                    <td><code>${log.ip}</code></td>
                    <td>${resultBadge}</td>
                    <td class="text-xs text-secondary">${Utils.escapeHtml(log.details)}</td>
                </tr>
            `;
        }).join('');
    }

    if (auditSearch) auditSearch.addEventListener('input', renderAuditTable);
    if (auditActionFilter) auditActionFilter.addEventListener('change', renderAuditTable);
    renderAuditTable();

    // Pending approvals card on admin-dashboard.html (FR-03)
    const pendingBox = document.getElementById('pendingApprovalsList');
    if (pendingBox) {
        const ROLE_NAMES = { provider: 'Doctor', staff: 'Nurse', admin: 'Admin' };
        const pending = Services.Admin.getUsers().filter(u => u.status === 'pending');
        pendingBox.innerHTML = pending.map(u => `
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                <div>
                    <strong>${Utils.escapeHtml(u.name)}</strong>
                    <div class="text-xs text-secondary">${ROLE_NAMES[u.role] || u.role} · ${Utils.escapeHtml(u.email)}</div>
                </div>
                <a href="users.html" class="btn btn-sm btn-success">Review</a>
            </div>`).join('') || '<p class="text-sm text-secondary">No accounts waiting for approval.</p>';
    }

    // ------------------------------------------
    // 3. SYSTEM CONFIGURATION (admin-settings.html)
    // ------------------------------------------
    const configForm = document.getElementById('systemConfigForm');
    if (configForm) {
        const currentCfg = Services.Admin.getConfig();
        const $ = (id) => document.getElementById(id);
        $('cfgMaxFileSize').value = currentCfg.maxFileSize;
        $('cfgFileTypes').value = (currentCfg.acceptedFileTypes || []).join(', ');
        $('cfgSessionTimeout').value = currentCfg.sessionTimeout;
        $('cfgCriticalAlerts').checked = currentCfg.criticalAlertsEnabled !== false;
        $('cfgLowConfidence').value = currentCfg.lowConfidenceThreshold || 70;
        $('cfgOcrThreshold').value = currentCfg.ocrReviewThreshold;
        $('cfgOcrEnabled').checked = currentCfg.ocrEnabled !== false;
        $('cfgMlEnabled').checked = !!currentCfg.mlEnabled;
        $('cfgMlUrl').value = currentCfg.mlServiceUrl || '';

        configForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const types = $('cfgFileTypes').value.split(',').map(t => t.trim().toLowerCase().replace(/^\./, '')).filter(Boolean);
            if (types.length === 0) {
                Utils.showToast('Enter at least one allowed file type.', 'error');
                return;
            }
            Services.Admin.updateConfig({
                maxFileSize: parseInt($('cfgMaxFileSize').value, 10),
                acceptedFileTypes: types,
                sessionTimeout: parseInt($('cfgSessionTimeout').value, 10),
                criticalAlertsEnabled: $('cfgCriticalAlerts').checked,
                lowConfidenceThreshold: parseInt($('cfgLowConfidence').value, 10),
                ocrReviewThreshold: parseInt($('cfgOcrThreshold').value, 10),
                ocrEnabled: $('cfgOcrEnabled').checked,
                mlEnabled: $('cfgMlEnabled').checked,
                mlServiceUrl: $('cfgMlUrl').value.trim()
            });
            Utils.showToast('Settings saved and recorded in the audit log.', 'success');
        });
    }

    // ------------------------------------------
    // 4. ANALYTICS & FEEDBACK REVIEW (admin-feedback.html, FR-35)
    // ------------------------------------------
    const lowRatedBody = document.getElementById('lowRatedBody');
    function renderFeedbackReview() {
        if (!lowRatedBody) return;
        const sum = Services.Feedback.getSummary();
        document.getElementById('fbAvgAccuracy').textContent = sum.total ? sum.avgAccuracy.toFixed(1) + ' / 5' : '–';
        document.getElementById('fbAvgUsefulness').textContent = sum.total ? sum.avgUsefulness.toFixed(1) + ' / 5' : '–';
        document.getElementById('fbTotal').textContent = sum.total;
        document.getElementById('fbLowCount').textContent = sum.lowRated.length;

        lowRatedBody.innerHTML = sum.lowRated.map(f => `
            <tr>
                <td><a href="analysis.html?noteId=${encodeURIComponent(f.noteId)}"><code>${Utils.escapeHtml(f.noteId)}</code></a></td>
                <td>${Utils.escapeHtml(f.userName)}</td>
                <td>${f.rating}/5</td>
                <td>${Utils.escapeHtml(String(f.usefulness))}/5</td>
                <td class="text-xs">${Utils.escapeHtml(f.comment || '—')}</td>
                <td>${f.status === 'reviewed' ? '<span class="badge badge-success">Reviewed</span>' : '<span class="badge badge-warning">New</span>'}</td>
                <td class="text-right">${f.status === 'reviewed' ? '' : `<button type="button" class="btn btn-sm btn-secondary" onclick="markFeedbackReviewed('${f.id}')">Mark reviewed</button>`}</td>
            </tr>`).join('') || '<tr><td colspan="7" class="text-center py-lg text-secondary">No low-rated analyses.</td></tr>';

        const inDict = new Set(Services.Dictionary.getAdditions().map(t => t.term.toLowerCase()));
        document.getElementById('reportedTermsBody').innerHTML = sum.corrections.map((c, i) => `
            <tr>
                <td><strong>${Utils.escapeHtml(c.term)}</strong></td>
                <td>${Utils.escapeHtml(c.category)}</td>
                <td>${c.count}</td>
                <td class="text-right">${inDict.has(c.term.toLowerCase())
                    ? '<span class="badge badge-success">In dictionary</span>'
                    : `<button type="button" class="btn btn-sm btn-teal" data-term-index="${i}">Add to dictionary</button>`}</td>
            </tr>`).join('') || '<tr><td colspan="4" class="text-center py-lg text-secondary">No terms reported yet.</td></tr>';
        document.querySelectorAll('[data-term-index]').forEach(btn => {
            btn.addEventListener('click', () => {
                const c = sum.corrections[parseInt(btn.dataset.termIndex, 10)];
                const r = Services.Dictionary.addTerm(c.term, c.category, 'feedback review');
                Utils.showToast(r.success ? `"${c.term}" added to the dictionary.` : r.message, r.success ? 'success' : 'info');
                renderFeedbackReview();
            });
        });

        const dict = Services.Dictionary.getAdditions();
        document.getElementById('dictionaryList').innerHTML = dict.length
            ? `<ul style="list-style: disc; margin-left: 18px; line-height: 1.8;">${dict.map(t => `<li><strong>${Utils.escapeHtml(t.term)}</strong> <span class="text-xs text-secondary">(${Utils.escapeHtml(t.category)}, ${Utils.formatDate(t.addedAt)})</span></li>`).join('')}</ul>
               <p class="text-xs text-secondary">The rule-based analyser uses these terms for new analyses.</p>`
            : '<p class="text-secondary text-sm">No terms added yet.</p>';
    }

    window.markFeedbackReviewed = (id) => {
        Services.Feedback.markReviewed(id);
        renderFeedbackReview();
    };

    renderFeedbackReview();
});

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
                (u.licenseId && u.licenseId.toLowerCase().includes(query));

            const matchesRole = (selectedRole === 'all') || (u.role === selectedRole);
            const matchesStatus = (selectedStatus === 'all') || (u.status === selectedStatus);

            return matchesQuery && matchesRole && matchesStatus;
        });

        userTableBody.innerHTML = filtered.map(u => {
            const statusBadge = Utils.getStatusBadge(u.status);
            const roleBadge = u.role === 'provider' ? '<span class="badge badge-primary">Provider</span>' :
                              (u.role === 'staff' ? '<span class="badge badge-teal">Staff</span>' : '<span class="badge badge-warning">Admin</span>');

            let actionBtns = '';
            if (u.status === 'pending') {
                actionBtns = `<button type="button" class="btn btn-sm btn-success" onclick="approveProviderAction('${u.id}')">Approve License</button>`;
            } else if (u.status === 'active' && u.role !== 'admin') {
                actionBtns = `<button type="button" class="btn btn-sm btn-ghost text-error" onclick="toggleUserStatus('${u.id}', 'suspended')">Suspend</button>`;
            } else if (u.status === 'suspended') {
                actionBtns = `<button type="button" class="btn btn-sm btn-teal" onclick="toggleUserStatus('${u.id}', 'active')">Reactivate</button>`;
            }

            return `
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div class="sidebar-avatar" style="width: 32px; height: 32px; font-size: 0.8rem;">${u.avatar || 'U'}</div>
                            <div>
                                <strong>${Utils.escapeHtml(u.name)}</strong>
                                <div class="text-xs text-secondary">${Utils.escapeHtml(u.email)}</div>
                            </div>
                        </div>
                    </td>
                    <td>${roleBadge}</td>
                    <td><code>${u.licenseId || 'N/A'}</code></td>
                    <td>${Utils.escapeHtml(u.department || 'General')}</td>
                    <td>${statusBadge}</td>
                    <td class="text-right">
                        ${actionBtns}
                    </td>
                </tr>
            `;
        }).join('');
    }

    window.approveProviderAction = (userId) => {
        if (confirm(`Verify medical license and approve healthcare provider account for ${userId}?`)) {
            Services.Admin.approveProvider(userId);
            renderUserTable();
            Utils.showToast(`Provider credentials verified and approved for ${userId}.`, 'success');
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

    // ------------------------------------------
    // 3. SYSTEM CONFIGURATION (admin-settings.html)
    // ------------------------------------------
    const configForm = document.getElementById('systemConfigForm');
    if (configForm) {
        const currentCfg = Services.Admin.getConfig();
        document.getElementById('cfgMaxFileSize').value = currentCfg.maxFileSize;
        document.getElementById('cfgSessionTimeout').value = currentCfg.sessionTimeout;
        document.getElementById('cfgDataRetention').value = currentCfg.dataRetention;
        document.getElementById('cfgOcrThreshold').value = currentCfg.ocrReviewThreshold;
        document.getElementById('cfgNlpModel').value = currentCfg.currentNlpModel;

        configForm.addEventListener('submit', (e) => {
            e.preventDefault();
            Services.Admin.updateConfig({
                maxFileSize: parseInt(document.getElementById('cfgMaxFileSize').value, 10),
                sessionTimeout: parseInt(document.getElementById('cfgSessionTimeout').value, 10),
                dataRetention: parseInt(document.getElementById('cfgDataRetention').value, 10),
                ocrReviewThreshold: parseInt(document.getElementById('cfgOcrThreshold').value, 10),
                currentNlpModel: document.getElementById('cfgNlpModel').value
            });
            Utils.showToast('System configuration saved and recorded in audit log.', 'success');
        });
    }

    // ------------------------------------------
    // 4. MODEL REVIEW & ROLLBACK (admin-feedback.html)
    // ------------------------------------------
    window.rollbackModelDemo = (version) => {
        if (confirm(`Initiate safe rollback to NLP model ${version}? (Phase 1 Simulated Rollback)`)) {
            Services.Admin.updateConfig({ currentNlpModel: version });
            Utils.showToast(`Model rolled back to ${version}. Configuration updated.`, 'warning');
            setTimeout(() => location.reload(), 1200);
        }
    };

    window.exportLabeledDataset = () => {
        const text = `# CNAS SYNTHETIC LABELED DATASET (PHASE 1 DEMO)
# WARNING: Simulated dataset generated strictly from fictional encounters.
# All real clinical data must undergo full HIPAA Safe Harbor de-identification.
{"text": "Patient denies chest pain", "entities": [{"type": "symptom", "value": "chest pain", "negated": true}]}
{"text": "Lisinopril 20 mg PO daily", "entities": [{"type": "medication", "value": "Lisinopril", "dose": "20 mg", "frequency": "daily"}]}
`;
        const blob = new Blob([text], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `CNAS_Training_Corpus_Synthetic_${Date.now()}.jsonl`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        Utils.showToast('Synthetic de-identified training dataset exported.', 'success');
    };
});

/* ===========================================
   CNAS - Dashboard Controller
   Populates stat cards, recent notes, activity feed,
   and role-specific greeting.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const user = Services.Auth.getCurrentUser();
    const role = Services.Auth.getCurrentRole();

    // Populate Welcome Header
    const welcomeEl = document.getElementById('userGreeting');
    if (welcomeEl && user) {
        let roleBadge = '<span class="badge badge-primary">Healthcare Provider</span>';
        if (role === 'staff') roleBadge = '<span class="badge badge-teal">Clinical Staff</span>';
        if (role === 'admin') roleBadge = '<span class="badge badge-warning">System Administrator</span>';

        welcomeEl.innerHTML = `Welcome back, <strong>${Utils.escapeHtml(user.name)}</strong> ${roleBadge}`;
    }

    const notes = Services.Notes.getAllNotes();
    const analyses = window.MOCK_DATA.analysisResults;

    // Stat counters
    const totalNotesEl = document.getElementById('statTotalNotes');
    const pendingReviewEl = document.getElementById('statPendingReview');
    const analyzedEl = document.getElementById('statCompletedAnalyses');
    const highAlertsEl = document.getElementById('statHighAlerts');

    if (totalNotesEl) totalNotesEl.textContent = notes.length;
    if (pendingReviewEl) {
        const needsReviewCount = notes.filter(n => n.reviewStatus === 'needs-review' || n.status === 'needs-review').length;
        pendingReviewEl.textContent = needsReviewCount;
    }
    if (analyzedEl) {
        const analyzedCount = notes.filter(n => n.status === 'analyzed').length;
        analyzedEl.textContent = analyzedCount;
    }
    if (highAlertsEl) {
        let alertCount = 0;
        Object.values(analyses).forEach(anl => {
            if (anl.criticalAlerts) {
                alertCount += anl.criticalAlerts.filter(a => a.severity === 'high' || a.severity === 'critical').length;
            }
        });
        highAlertsEl.textContent = alertCount;
    }

    // Populate Recent Notes Table
    const tableBody = document.getElementById('recentNotesTableBody');
    if (tableBody) {
        const recent = notes.slice(0, 5);
        if (recent.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" class="text-center text-secondary py-md">No clinical notes recorded yet.</td></tr>`;
        } else {
            tableBody.innerHTML = recent.map(note => {
                const dateStr = Utils.formatDate(note.uploadDate);
                const statusBadge = Utils.getStatusBadge(note.status);
                const reviewBadge = Utils.getStatusBadge(note.reviewStatus);

                let actionBtn = '';
                if (note.status === 'analyzed') {
                    actionBtn = `<a href="analysis.html?noteId=${note.id}" class="btn btn-sm btn-teal">Review Analysis</a>`;
                } else if (note.status === 'uploaded') {
                    actionBtn = `<a href="analysis.html?noteId=${note.id}&run=true" class="btn btn-sm btn-primary">Run NLP</a>`;
                } else {
                    actionBtn = `<a href="notes.html?view=${note.id}" class="btn btn-sm btn-secondary">Details</a>`;
                }

                return `
                    <tr>
                        <td>
                            <strong><a href="notes.html?view=${note.id}">${Utils.escapeHtml(note.title)}</a></strong>
                            <div class="text-xs text-secondary">Patient Ref: <code>${Utils.escapeHtml(note.patientRef)}</code></div>
                        </td>
                        <td>${Utils.escapeHtml(note.authorName || 'Dr. Mitchell')}</td>
                        <td><span class="badge badge-neutral uppercase">${note.fileType}</span> (${note.fileSize})</td>
                        <td>${dateStr}</td>
                        <td>${statusBadge}</td>
                        <td class="text-right">${actionBtn}</td>
                    </tr>
                `;
            }).join('');
        }
    }

    // Populate Recent Activity Feed
    const activityFeed = document.getElementById('recentActivityFeed');
    if (activityFeed) {
        const logs = Services.Admin.getAuditLogs().slice(0, 6);
        activityFeed.innerHTML = logs.map(log => {
            const timeAgo = Utils.timeAgo(log.timestamp);
            let icon = '📝';
            if (log.action.includes('UPLOAD')) icon = '📤';
            if (log.action.includes('ANALYSIS')) icon = '🔬';
            if (log.action.includes('CORRECTION') || log.action.includes('REVIEW')) icon = '✓';
            if (log.action.includes('AUTH')) icon = '🔑';

            return `
                <div style="display: flex; gap: var(--space-sm); align-items: flex-start; padding: 10px 0; border-bottom: 1px solid var(--color-border-light);">
                    <div style="font-size: 1.2rem; background: var(--color-bg); padding: 6px; border-radius: var(--radius-sm);">${icon}</div>
                    <div style="flex: 1;">
                        <div style="font-size: 0.85rem; font-weight: 600; color: var(--color-dark-navy);">${Utils.escapeHtml(log.details)}</div>
                        <div class="text-xs text-secondary">${Utils.escapeHtml(log.userName)} • ${timeAgo}</div>
                    </div>
                </div>
            `;
        }).join('');
    }
});

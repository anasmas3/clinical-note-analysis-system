/* ===========================================
   CNAS - Analysis History Controller
   Search, sort, filter by review status, and direct
   navigation to the analysis workspace.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('historyTableBody');
    const searchInput = document.getElementById('historySearch');
    const reviewStatusFilter = document.getElementById('historyReviewFilter');
    const sortSelect = document.getElementById('historySort');
    const countDisplay = document.getElementById('historyCountDisplay');

    const allNotes = Services.Notes.getAllNotes();
    const allAnalyses = window.MOCK_DATA.analysisResults;

    function renderHistoryTable() {
        if (!tableBody) return;

        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const selectedReviewStatus = reviewStatusFilter ? reviewStatusFilter.value : 'all';
        const selectedSort = sortSelect ? sortSelect.value : 'date-desc';

        // Filter notes that have been analyzed or are under analysis
        let records = allNotes.map(note => {
            const anl = allAnalyses[note.id] || null;
            return {
                note,
                analysis: anl,
                entitiesCount: anl ? (anl.entities ? anl.entities.length : 0) : 0,
                confidence: anl ? anl.overallConfidence : null,
                alertsCount: anl && anl.criticalAlerts ? anl.criticalAlerts.length : 0
            };
        });

        // Filter
        records = records.filter(item => {
            const matchesQuery = !query ||
                item.note.title.toLowerCase().includes(query) ||
                item.note.patientRef.toLowerCase().includes(query) ||
                (item.note.authorName && item.note.authorName.toLowerCase().includes(query));

            const matchesStatus = (selectedReviewStatus === 'all') || (item.note.reviewStatus === selectedReviewStatus);

            return matchesQuery && matchesStatus;
        });

        // Sort
        records.sort((a, b) => {
            if (selectedSort === 'date-desc') return new Date(b.note.uploadDate) - new Date(a.note.uploadDate);
            if (selectedSort === 'date-asc') return new Date(a.note.uploadDate) - new Date(b.note.uploadDate);
            if (selectedSort === 'confidence') return (b.confidence || 0) - (a.confidence || 0);
            return 0;
        });

        if (countDisplay) {
            countDisplay.textContent = `Showing ${records.length} historical analyses`;
        }

        if (records.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-xl text-secondary">
                        <div style="font-size: 2rem; margin-bottom: 8px;">🔍</div>
                        <strong>No analysis history records matched your filters.</strong>
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = records.map(item => {
            const dateStr = Utils.formatDateTime(item.note.uploadDate);
            const reviewBadge = Utils.getStatusBadge(item.note.reviewStatus);
            const statusBadge = Utils.getStatusBadge(item.note.status);

            let confidenceHtml = '—';
            if (item.confidence !== null) {
                confidenceHtml = Utils.getConfidenceBadge(item.confidence);
            }

            return `
                <tr>
                    <td>
                        <strong><a href="analysis.html?noteId=${item.note.id}">${Utils.escapeHtml(item.note.title)}</a></strong>
                        <div class="text-xs text-secondary">Patient Ref: <code>${item.note.patientRef}</code></div>
                    </td>
                    <td>${Utils.escapeHtml(item.note.authorName || 'Dr. Mitchell')}</td>
                    <td>${dateStr}</td>
                    <td>${confidenceHtml}</td>
                    <td>
                        <span class="badge badge-primary">${item.entitiesCount} entities</span>
                        ${item.alertsCount > 0 ? `<span class="badge badge-error" style="margin-left: 4px;">${item.alertsCount} alerts</span>` : ''}
                    </td>
                    <td>${reviewBadge}</td>
                    <td class="text-right">
                        <a href="analysis.html?noteId=${item.note.id}" class="btn btn-sm btn-teal">
                            Review Workspace
                        </a>
                    </td>
                </tr>
            `;
        }).join('');
    }

    if (searchInput) searchInput.addEventListener('input', renderHistoryTable);
    if (reviewStatusFilter) reviewStatusFilter.addEventListener('change', renderHistoryTable);
    if (sortSelect) sortSelect.addEventListener('change', renderHistoryTable);

    renderHistoryTable();
});

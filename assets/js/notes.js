/* ===========================================
   CNAS - Notes Management Controller
   Search, status filtering, date filtering,
   note details modal, version history, and archiving.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('notesTableBody');
    const searchInput = document.getElementById('notesSearch');
    const statusFilter = document.getElementById('statusFilter');
    const sortFilter = document.getElementById('sortFilter');
    const noteModal = document.getElementById('noteDetailModal');
    const versionModal = document.getElementById('versionHistoryModal');

    let allNotes = Services.Notes.getAllNotes();

    function renderNotesTable() {
        if (!tableBody) return;

        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const selectedStatus = statusFilter ? statusFilter.value : 'all';
        const selectedSort = sortFilter ? sortFilter.value : 'date-desc';

        let filtered = allNotes.filter(note => {
            const matchesQuery = !query || 
                note.title.toLowerCase().includes(query) || 
                note.patientRef.toLowerCase().includes(query) ||
                (note.tags && note.tags.some(t => t.toLowerCase().includes(query)));

            const matchesStatus = (selectedStatus === 'all') || (note.status === selectedStatus);

            return matchesQuery && matchesStatus;
        });

        // Sorting
        filtered.sort((a, b) => {
            if (selectedSort === 'date-desc') return new Date(b.uploadDate) - new Date(a.uploadDate);
            if (selectedSort === 'date-asc') return new Date(a.uploadDate) - new Date(b.uploadDate);
            if (selectedSort === 'title') return a.title.localeCompare(b.title);
            return 0;
        });

        const totalCountEl = document.getElementById('notesCountDisplay');
        if (totalCountEl) totalCountEl.textContent = `Showing ${filtered.length} of ${allNotes.length} notes`;

        if (filtered.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-xl text-secondary">
                        <div style="font-size: 2rem; margin-bottom: 8px;">📂</div>
                        <strong>No clinical notes matched your filter criteria.</strong>
                        <div class="text-xs" style="margin-top: 4px;">Try clearing filters or uploading a new note.</div>
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = filtered.map(note => {
            const dateStr = Utils.formatDate(note.uploadDate);
            const statusBadge = Utils.getStatusBadge(note.status);
            const reviewBadge = Utils.getStatusBadge(note.reviewStatus);

            let primaryAction = '';
            if (note.status === 'analyzed') {
                primaryAction = `<a href="analysis.html?noteId=${note.id}" class="btn btn-sm btn-teal" title="Open NLP analysis workspace">Open Analysis</a>`;
            } else if (note.status === 'uploaded') {
                primaryAction = `<a href="analysis.html?noteId=${note.id}&run=true" class="btn btn-sm btn-primary" title="Execute demo NLP pipeline">Run NLP</a>`;
            } else if (note.status === 'needs-review') {
                primaryAction = `<a href="analysis.html?noteId=${note.id}" class="btn btn-sm btn-warning" title="Review OCR/Extraction">Review Needed</a>`;
            } else {
                primaryAction = `<button type="button" class="btn btn-sm btn-secondary" onclick="viewNoteDetails('${note.id}')">View</button>`;
            }

            return `
                <tr>
                    <td>
                        <strong>${Utils.escapeHtml(note.id)}</strong>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: var(--color-dark-navy); cursor: pointer;" onclick="viewNoteDetails('${note.id}')">
                            ${Utils.escapeHtml(note.title)}
                        </div>
                        <div class="text-xs text-secondary">
                            Patient ID: <code>${Utils.escapeHtml(note.patientRef)}</code>
                            ${note.ocrConfidence ? `<span class="badge ${note.ocrConfidence < 80 ? 'badge-warning' : 'badge-neutral'}" style="margin-left: 6px;">OCR: ${note.ocrConfidence}%</span>` : ''}
                        </div>
                    </td>
                    <td><span class="badge badge-neutral uppercase">${note.fileType}</span> (${note.fileSize})</td>
                    <td>${dateStr}</td>
                    <td>${statusBadge}</td>
                    <td>${reviewBadge}</td>
                    <td class="text-right">
                        <div class="table-actions" style="justify-content: flex-end;">
                            ${primaryAction}
                            <button type="button" class="btn btn-sm btn-ghost" onclick="showVersionHistory('${note.id}')" title="Version History">🕒</button>
                            <button type="button" class="btn btn-sm btn-ghost text-error" onclick="archiveNote('${note.id}')" title="Archive Note">🗄️</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    // View Note Details Modal
    window.viewNoteDetails = (noteId) => {
        const note = allNotes.find(n => n.id === noteId);
        if (!note) return;

        document.getElementById('modalNoteId').textContent = note.id;
        document.getElementById('modalNoteTitle').textContent = note.title;
        document.getElementById('modalPatientRef').textContent = note.patientRef;
        document.getElementById('modalUploadDate').textContent = Utils.formatDateTime(note.uploadDate);
        document.getElementById('modalStatus').innerHTML = Utils.getStatusBadge(note.status);
        document.getElementById('modalNoteContent').textContent = note.noteText || '[Empty or binary file]';

        const openAnalysisBtn = document.getElementById('modalOpenAnalysisBtn');
        if (openAnalysisBtn) {
            openAnalysisBtn.href = `analysis.html?noteId=${note.id}`;
            openAnalysisBtn.style.display = (note.status === 'analyzed' || note.status === 'needs-review') ? 'inline-flex' : 'none';
        }

        Utils.showModal('noteDetailModal');
    };

    // Show Version History Modal
    window.showVersionHistory = (noteId) => {
        const note = allNotes.find(n => n.id === noteId);
        if (!note) return;

        document.getElementById('historyNoteTitle').textContent = note.title;
        const listContainer = document.getElementById('versionTimelineList');

        if (note.versions && note.versions.length > 0) {
            listContainer.innerHTML = note.versions.map((ver, i) => `
                <div style="position: relative; padding-left: 24px; padding-bottom: 16px; border-left: 2px solid var(--color-primary-blue);">
                    <div style="position: absolute; left: -6px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: var(--color-primary-blue);"></div>
                    <div style="font-weight: 600; font-size: 0.875rem;">Version ${ver.version}: ${Utils.escapeHtml(ver.action)}</div>
                    <div class="text-xs text-secondary">${Utils.formatDateTime(ver.date)} • User: <strong>${Utils.escapeHtml(ver.user)}</strong></div>
                </div>
            `).join('');
        } else {
            listContainer.innerHTML = `<div class="text-secondary text-xs">No version revisions recorded.</div>`;
        }

        Utils.showModal('versionHistoryModal');
    };

    // Archive Note with confirmation
    window.archiveNote = (noteId) => {
        if (confirm(`Move clinical note ${noteId} to archive? (Can be restored by Administrator)`)) {
            Services.Notes.archiveNote(noteId);
            allNotes = Services.Notes.getAllNotes();
            renderNotesTable();
            Utils.showToast(`Note ${noteId} moved to archived records.`, 'info');
        }
    };

    // Event listeners for filters
    if (searchInput) searchInput.addEventListener('input', renderNotesTable);
    if (statusFilter) statusFilter.addEventListener('change', renderNotesTable);
    if (sortFilter) sortFilter.addEventListener('change', renderNotesTable);

    // Initial render
    renderNotesTable();

    // Check URL parameters for direct view modal
    const params = new URLSearchParams(window.location.search);
    const viewId = params.get('view');
    if (viewId) {
        window.viewNoteDetails(viewId);
    }
});

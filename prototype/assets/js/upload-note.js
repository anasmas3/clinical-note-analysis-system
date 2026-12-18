/* ===========================================
   CNAS - Upload Note Controller
   Handles drag & drop, file type & 25MB validation,
   TXT client-side reading, bulk file list (up to 50),
   and simulated NLP queue.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const selectedFilesList = document.getElementById('selectedFilesList');
    const uploadForm = document.getElementById('uploadNoteForm');
    const noteContentPreview = document.getElementById('noteContentPreview');
    const noteTextarea = document.getElementById('manualNoteText');
    const uploadProgressBar = document.getElementById('uploadProgressBar');
    const uploadProgressFill = document.getElementById('uploadProgressFill');
    const uploadStatusText = document.getElementById('uploadStatusText');

    // System constraints (FR-15, FR-10 settings)
    const CFG = Services.Admin.getConfig();
    const MAX_FILE_SIZE_MB = CFG.maxFileSize || 25;
    const MAX_FILES_COUNT = CFG.maxBulkUpload || 50;
    const ALLOWED_EXTENSIONS = CFG.acceptedFileTypes || ['txt', 'docx', 'pdf', 'jpg', 'png'];
    const OCR_THRESHOLD = CFG.ocrReviewThreshold || 80;

    let stagedFiles = [];

    // Drag and drop event handlers
    if (dropZone && fileInput) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropZone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                dropZone.classList.remove('dragover');
            });
        });

        dropZone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = Array.from(dt.files);
            handleIncomingFiles(files);
        });

        fileInput.addEventListener('change', () => {
            const files = Array.from(fileInput.files);
            handleIncomingFiles(files);
        });
    }

    function handleIncomingFiles(files) {
        if (stagedFiles.length + files.length > MAX_FILES_COUNT) {
            Utils.showToast(`Bulk upload limit exceeded: maximum ${MAX_FILES_COUNT} files allowed (FR-15).`, 'error');
            return;
        }

        files.forEach(file => {
            const ext = file.name.split('.').pop().toLowerCase();
            const sizeMB = file.size / (1024 * 1024);

            // Validation 1: Extension check
            if (!ALLOWED_EXTENSIONS.includes(ext)) {
                Utils.showToast(`Unsupported file type: .${ext}. Only TXT, DOCX, PDF, JPG, PNG supported.`, 'error');
                return;
            }

            // Validation 2: Size check (25 MB max)
            if (sizeMB > MAX_FILE_SIZE_MB) {
                Utils.showToast(`File "${file.name}" exceeds maximum allowed size of 25 MB (${sizeMB.toFixed(1)} MB).`, 'error');
                return;
            }

            // Add to staged list
            const fileItem = {
                id: 'FILE-' + Math.random().toString(36).substring(2, 9),
                file: file,
                name: file.name,
                size: Utils.formatFileSize(file.size),
                type: ext,
                content: '',
                isOcrSimulated: ['pdf', 'jpg', 'png'].includes(ext),
                ocrConfidence: ['pdf', 'jpg', 'png'].includes(ext) ? (file.name.toLowerCase().includes('scanned') ? 74 : 96) : null
            };

            // Read TXT files directly in browser
            if (ext === 'txt') {
                const reader = new FileReader();
                reader.onload = (e) => {
                    fileItem.content = e.target.result;
                    if (stagedFiles.length === 1 && noteTextarea) {
                        noteTextarea.value = fileItem.content;
                    }
                };
                reader.readAsText(file);
            } else {
                fileItem.content = `[${ext.toUpperCase()} document content extraction simulated in Phase 1 frontend prototype.]`;
            }

            stagedFiles.push(fileItem);
        });

        renderStagedFiles();
    }

    function renderStagedFiles() {
        if (!selectedFilesList) return;

        if (stagedFiles.length === 0) {
            selectedFilesList.innerHTML = `<div class="text-secondary text-xs text-center py-sm">No files selected yet.</div>`;
            return;
        }

        selectedFilesList.innerHTML = stagedFiles.map((item, index) => {
            let ocrBadge = '';
            if (item.ocrConfidence !== null) {
                if (item.ocrConfidence < OCR_THRESHOLD) {
                    ocrBadge = `<span class="badge badge-warning" title="OCR confidence below ${OCR_THRESHOLD}% — Requires Clinician Verification (FR-16)">OCR Review Needed (${item.ocrConfidence}%)</span>`;
                } else {
                    ocrBadge = `<span class="badge badge-success">OCR Good (${item.ocrConfidence}%)</span>`;
                }
            }

            return `
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; background: var(--color-white); border: 1px solid var(--color-border); border-radius: var(--radius-sm); margin-bottom: 6px;">
                    <div style="display: flex; align-items: center; gap: 8px; overflow: hidden;">
                        <span class="badge badge-primary uppercase">${item.type}</span>
                        <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <strong style="font-size: 0.85rem;">${Utils.escapeHtml(item.name)}</strong>
                            <span class="text-xs text-secondary" style="margin-left: 6px;">(${item.size})</span>
                        </div>
                        ${ocrBadge}
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm text-error" onclick="removeStagedFile(${index})" title="Remove file">&times;</button>
                </div>
            `;
        }).join('');
    }

    window.removeStagedFile = (idx) => {
        stagedFiles.splice(idx, 1);
        renderStagedFiles();
    };

    // Load sample text template into textarea
    window.loadSampleNote = (type) => {
        const titleInput = document.getElementById('noteTitle');
        const patientInput = document.getElementById('patientRef');

        if (type === 'physical') {
            titleInput.value = 'Annual Comprehensive Physical — Patient PT-0891';
            patientInput.value = 'PT-2024-0891';
            noteTextarea.value = window.MOCK_DATA.notes[0].noteText;
        } else if (type === 'cardiology') {
            titleInput.value = 'Cardiology Consultation — New Onset Exertional Dyspnea';
            patientInput.value = 'PT-2024-1234';
            noteTextarea.value = window.MOCK_DATA.notes[1].noteText;
        } else if (type === 'emergency') {
            titleInput.value = 'Emergency Department — Acute Abdominal Pain';
            patientInput.value = 'PT-2025-0056';
            noteTextarea.value = window.MOCK_DATA.notes[2].noteText;
        }
        Utils.showToast(`Loaded sample "${type}" clinical note`, 'info');
    };

    // Form submission
    if (uploadForm) {
        uploadForm.addEventListener('submit', (e) => {
            e.preventDefault();

            const title = document.getElementById('noteTitle').value.trim();
            const patientRef = document.getElementById('patientRef').value.trim();
            const noteText = noteTextarea ? noteTextarea.value.trim() : '';

            if (!title) {
                Utils.showToast('Please provide a note title or description.', 'error');
                return;
            }

            if (!patientRef) {
                Utils.showToast('Patient identifier is required.', 'error');
                return;
            }

            if (stagedFiles.length === 0 && !noteText) {
                Utils.showToast('Please select at least one clinical file or enter note text.', 'error');
                return;
            }

            // Simulate upload progress
            uploadProgressBar.classList.remove('hidden');
            let progress = 0;
            uploadStatusText.textContent = 'Uploading clinical encounter document(s)...';

            const interval = setInterval(() => {
                progress += 25;
                uploadProgressFill.style.width = progress + '%';

                if (progress >= 100) {
                    clearInterval(interval);
                    uploadStatusText.textContent = 'Document received. Creating record in repository...';

                    // Save new note to Services
                    const newNote = Services.Notes.createNote({
                        title: title,
                        patientRef: patientRef,
                        fileType: stagedFiles.length > 0 ? stagedFiles[0].type : 'txt',
                        fileSize: stagedFiles.length > 0 ? stagedFiles[0].size : '4.2 KB',
                        noteText: noteText || (stagedFiles.length > 0 ? stagedFiles[0].content : ''),
                        ocrConfidence: stagedFiles.length > 0 ? stagedFiles[0].ocrConfidence : null
                    });

                    Utils.showToast('Note uploaded successfully! Launching NLP analysis workspace...', 'success');

                    setTimeout(() => {
                        window.location.href = `analysis.html?noteId=${newNote.id}&run=true`;
                    }, 1200);
                }
            }, 250);
        });
    }
});

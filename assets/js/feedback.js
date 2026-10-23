/* ===========================================
   CNAS - User Feedback Controller
   1-5 star ratings, usefulness evaluation,
   entity correction recording, and feedback history.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const prefillNoteId = params.get('noteId') || 'NOTE-001';

    const noteSelect = document.getElementById('feedbackNoteSelect');
    const starContainer = document.getElementById('starRatingContainer');
    const ratingValueInput = document.getElementById('ratingValue');
    const feedbackForm = document.getElementById('analysisFeedbackForm');
    const existingFeedbackList = document.getElementById('userFeedbackHistory');

    // Populate note select options
    if (noteSelect) {
        const notes = Services.Notes.getAllNotes().filter(n => n.status === 'analyzed');
        noteSelect.innerHTML = notes.map(n => `
            <option value="${n.id}" ${n.id === prefillNoteId ? 'selected' : ''}>
                ${n.id} — ${Utils.escapeHtml(n.title)} (${n.patientRef})
            </option>
        `).join('');
    }

    // Star rating interaction
    let currentRating = 5;
    if (starContainer && ratingValueInput) {
        const stars = starContainer.querySelectorAll('.star');
        stars.forEach(star => {
            star.addEventListener('click', () => {
                currentRating = parseInt(star.getAttribute('data-value'), 10);
                ratingValueInput.value = currentRating;
                updateStarDisplay(currentRating);
            });
        });
    }

    function updateStarDisplay(rating) {
        if (!starContainer) return;
        const stars = starContainer.querySelectorAll('.star');
        stars.forEach(star => {
            const val = parseInt(star.getAttribute('data-value'), 10);
            if (val <= rating) {
                star.classList.add('filled');
            } else {
                star.classList.remove('filled');
            }
        });
    }

    // Initial stars
    updateStarDisplay(currentRating);

    // Render Past Submissions
    function renderFeedbackHistory() {
        if (!existingFeedbackList) return;
        const feedbacks = Services.Feedback.getAllFeedback();

        if (feedbacks.length === 0) {
            existingFeedbackList.innerHTML = `<div class="text-secondary text-xs text-center py-md">No evaluation feedback submitted yet.</div>`;
            return;
        }

        existingFeedbackList.innerHTML = feedbacks.map(fb => {
            const starsText = '⭐'.repeat(fb.rating);
            return `
                <div class="card mb-sm" style="border-left: 3px solid var(--color-teal);">
                    <div class="card-body" style="padding: var(--space-md);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <div>
                                <span style="font-size: 0.95rem;">${starsText}</span>
                                <strong style="font-size: 0.85rem; margin-left: 6px;">${Utils.escapeHtml(fb.userName)}</strong>
                            </div>
                            <span class="badge badge-neutral text-xs">${Utils.formatDate(fb.submittedDate)}</span>
                        </div>
                        <div class="text-xs text-secondary mb-xs">
                            Encounter: <code>${fb.noteId}</code> • Usefulness: <strong>${fb.usefulness}</strong> • Model: <code>${fb.modelVersion}</code>
                        </div>
                        <p style="font-size: 0.85rem; margin-bottom: 0;">"${Utils.escapeHtml(fb.comment)}"</p>
                    </div>
                </div>
            `;
        }).join('');
    }

    // Form Submission
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', (e) => {
            e.preventDefault();

            const noteId = noteSelect.value;
            const usefulness = document.querySelector('input[name="usefulness"]:checked').value;
            const comment = document.getElementById('feedbackComment').value.trim();
            const correctedEntity = document.getElementById('feedbackCorrection').value.trim();

            const corrections = [];
            if (correctedEntity) {
                corrections.push({
                    originalValue: 'Custom Correction',
                    correctedValue: correctedEntity,
                    action: 'suggested'
                });
            }

            Services.Feedback.submitFeedback({
                noteId: noteId,
                analysisId: 'ANL-' + noteId.replace('NOTE-', ''),
                rating: currentRating,
                usefulness: usefulness,
                comment: comment,
                corrections: corrections
            });

            feedbackForm.reset();
            updateStarDisplay(5);
            currentRating = 5;

            Utils.showToast('Validation feedback recorded in academic demonstration database!', 'success');
            renderFeedbackHistory();
        });
    }

    renderFeedbackHistory();
});

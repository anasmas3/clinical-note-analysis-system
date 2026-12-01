/* ===========================================
   CNAS - Clinical Note Analysis Controller
   Split-panel workspace, bidirectional source highlighting,
   entity review (accept/edit/reject), and clinical observations.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    let currentNoteId = params.get('noteId') || 'NOTE-001';
    const shouldRun = params.get('run') === 'true';

    let currentNote = Services.Notes.getNoteById(currentNoteId);
    if (!currentNote) {
        currentNote = Services.Notes.getAllNotes()[0];
        currentNoteId = currentNote ? currentNote.id : 'NOTE-001';
    }

    let currentAnalysis = Services.Analysis.getAnalysisByNoteId(currentNoteId);

    // Declared before the first renderWorkspace() call below; declaring it later
    // caused "Cannot access 'currentEntityFilter' before initialization" and the
    // entity list never rendered.
    let currentEntityFilter = 'all';

    // Initialize Note Selector in header
    const noteSelector = document.getElementById('workspaceNoteSelector');
    if (noteSelector) {
        const allNotes = Services.Notes.getAllNotes();
        noteSelector.innerHTML = allNotes.map(n => `
            <option value="${n.id}" ${n.id === currentNoteId ? 'selected' : ''}>
                ${n.id} — ${Utils.escapeHtml(n.title)} (${n.patientRef})
            </option>
        `).join('');

        noteSelector.addEventListener('change', (e) => {
            window.location.href = `analysis.html?noteId=${e.target.value}`;
        });
    }

    // Auto-run if requested or not analyzed
    if (shouldRun || !currentAnalysis) {
        runAnalysisSimulation();
    } else {
        renderWorkspace();
    }

    // Pipeline simulation
    function runAnalysisSimulation() {
        const resultsContainer = document.getElementById('analysisResultsContainer');
        const loadingContainer = document.getElementById('analysisLoadingContainer');

        if (resultsContainer) resultsContainer.classList.add('hidden');
        if (loadingContainer) loadingContainer.classList.remove('hidden');

        let step = 0;
        const steps = [
            'Tokenizing unstructured clinical text...',
            'Scoping linguistic negation patterns & hedges...',
            'Classifying RxNorm medications and ICD-10 concepts...',
            'Resolving family vs. patient attribution context...',
            'Finalizing confidence metrics and critical safety flags...'
        ];

        const stepEl = document.getElementById('nlpPipelineStep');
        const interval = setInterval(() => {
            if (stepEl && steps[step]) {
                stepEl.textContent = steps[step];
            }
            step++;
            if (step > steps.length) {
                clearInterval(interval);
                currentAnalysis = Services.Analysis.runSimulatedAnalysis(currentNoteId, currentNote.noteText);
                currentNote = Services.Notes.getNoteById(currentNoteId);

                if (loadingContainer) loadingContainer.classList.add('hidden');
                if (resultsContainer) resultsContainer.classList.remove('hidden');

                Utils.showToast('Simulated NLP analysis pipeline completed successfully!', 'success');
                renderWorkspace();
            }
        }, 350);
    }

    // Main workspace rendering
    function renderWorkspace() {
        renderLeftPanel();
        renderRightPanel();
    }

    // Left Panel: Original Text with Highlights
    function renderLeftPanel() {
        const titleEl = document.getElementById('originalNoteTitle');
        const metaEl = document.getElementById('originalNoteMeta');
        const textContainer = document.getElementById('originalNoteText');

        if (titleEl) titleEl.textContent = currentNote.title;
        if (metaEl) {
            metaEl.innerHTML = `
                <span>${currentNote.id}</span>, patient <code>${currentNote.patientRef}</code>, ${currentNote.fileType.toUpperCase()} file
            `;
        }

        if (textContainer) {
            // Note text with every finding marked in its type's highlighter colour (FR-30)
            renderMarkedNote(null);
        }
    }

    // ---------- Highlighted note (FR-30 source links) ----------
    // (function declarations are hoisted, so the first render can use them)
    function hlClass(type) {
        return 'hl-' + (['diagnosis', 'medication', 'allergy', 'symptom', 'lab', 'vital'].includes(type) ? type : 'other');
    }

    // Finds where each finding's source phrase is in the note (first match, no overlaps)
    function findMarks(text) {
        const lower = text.toLowerCase();
        const taken = [];
        const marks = [];
        ((currentAnalysis && currentAnalysis.entities) || []).forEach(e => {
            if (!e.sourceSnippet || e.status === 'rejected') return;
            const needle = e.sourceSnippet.toLowerCase().trim();
            if (!needle) return;
            let from = 0, idx;
            while ((idx = lower.indexOf(needle, from)) !== -1) {
                const end = idx + needle.length;
                if (!taken.some(([a, b]) => idx < b && end > a)) {
                    taken.push([idx, end]);
                    marks.push({ start: idx, end, entity: e });
                    break;
                }
                from = idx + 1;
            }
        });
        return marks.sort((a, b) => a.start - b.start);
    }

    function renderMarkedNote(activeEntityId) {
        const box = document.getElementById('originalNoteText');
        if (!box) return;
        const text = currentNote.noteText || '[No note text recorded]';
        let html = '', pos = 0;
        findMarks(text).forEach(m => {
            const e = m.entity;
            const cls = ['hl', hlClass(e.type)];
            if (e.negated) cls.push('is-negated');
            if (e.familyMember) cls.push('is-family');
            if (e.id === activeEntityId) cls.push('is-active');
            const label = `${e.type}: ${e.value}${e.negated ? ' (negated)' : ''}${e.familyMember ? ' (family: ' + e.familyMember + ')' : ''}`;
            html += Utils.escapeHtml(text.slice(pos, m.start)) +
                `<mark class="${cls.join(' ')}" data-entity="${e.id}" title="${Utils.escapeHtml(label)}" tabindex="0">` +
                Utils.escapeHtml(text.slice(m.start, m.end)) + '</mark>';
            pos = m.end;
        });
        box.innerHTML = html + Utils.escapeHtml(text.slice(pos));
        return box.querySelector('.hl.is-active');
    }

    // Clicking a mark in the note opens its finding on the right
    const noteBox = document.getElementById('originalNoteText');
    if (noteBox) {
        const openFinding = (target) => {
            const mark = target.closest && target.closest('.hl');
            if (!mark) return;
            const id = mark.dataset.entity;
            if (currentEntityFilter !== 'all') window.setEntityFilter('all');
            renderMarkedNote(id);
            const card = document.getElementById('card-' + id);
            if (card) {
                document.querySelectorAll('.entity-row.is-active').forEach(c => c.classList.remove('is-active'));
                card.classList.add('is-active');
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        };
        noteBox.addEventListener('click', (e) => openFinding(e.target));
        noteBox.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openFinding(e.target); } });
    }

    // Right Panel: Summary, Critical Alerts, Structured Entities
    function renderRightPanel() {
        if (!currentAnalysis) return;

        // Model badge
        const modelBadge = document.getElementById('analysisModelBadge');
        if (modelBadge) {
            modelBadge.textContent = `${currentAnalysis.modelVersion} (${currentAnalysis.processingTime})`;
        }

        // Summary Card
        const chiefComplaintEl = document.getElementById('summaryChiefComplaint');
        const keyFindingsEl = document.getElementById('summaryKeyFindings');
        const summaryDxEl = document.getElementById('summaryDiagnoses');
        const summaryMedsEl = document.getElementById('summaryMedications');
        const summaryPlanEl = document.getElementById('summaryTreatmentPlan');

        if (chiefComplaintEl) chiefComplaintEl.textContent = currentAnalysis.summary.chiefComplaint;
        if (summaryDxEl) summaryDxEl.textContent = currentAnalysis.summary.diagnoses;
        if (summaryMedsEl) summaryMedsEl.textContent = currentAnalysis.summary.medications;
        if (summaryPlanEl) summaryPlanEl.textContent = currentAnalysis.summary.treatmentPlan;

        if (keyFindingsEl && currentAnalysis.summary.keyFindings) {
            keyFindingsEl.innerHTML = currentAnalysis.summary.keyFindings.map(kf => `<li>${Utils.escapeHtml(kf)}</li>`).join('');
        }

        // Critical Information Panel (FR-28)
        const criticalBox = document.getElementById('criticalAlertsContainer');
        if (criticalBox) {
            if (currentAnalysis.criticalAlerts && currentAnalysis.criticalAlerts.length > 0) {
                criticalBox.classList.remove('hidden');
                criticalBox.innerHTML = `
                    <div class="critical-alerts-header">
                        <span>Check before acting: ${currentAnalysis.criticalAlerts.length} alert${currentAnalysis.criticalAlerts.length === 1 ? '' : 's'}</span>
                    </div>
                    ${currentAnalysis.criticalAlerts.map(alert => `
                        <div class="critical-alert-item severity-${alert.severity}">
                            <strong>${Utils.escapeHtml(alert.title || alert.type.toUpperCase())}:</strong> ${Utils.escapeHtml(alert.message)}
                        </div>
                    `).join('')}
                `;
            } else {
                criticalBox.classList.add('hidden');
            }
        }

        // Render Entities
        renderEntityList();
    }

    // Entity Filter tabs (All, Diagnoses, Medications, Allergies, Symptoms, Labs)
    // (currentEntityFilter is declared near the top of this file, before the first render)
    window.setEntityFilter = (filterType) => {
        currentEntityFilter = filterType;
        document.querySelectorAll('.tab[data-filter]').forEach(t => {
            t.classList.toggle('active', t.getAttribute('data-filter') === filterType);
        });
        renderEntityList();
    };

    function renderEntityList() {
        const entityListEl = document.getElementById('entityListContainer');
        if (!entityListEl || !currentAnalysis) return;

        let entities = currentAnalysis.entities || [];
        if (currentEntityFilter !== 'all') {
            entities = entities.filter(e => e.type === currentEntityFilter);
        }

        const countDisplay = document.getElementById('filteredEntitiesCount');
        if (countDisplay) {
            countDisplay.textContent = `(${entities.length} items)`;
        }

        if (entities.length === 0) {
            entityListEl.innerHTML = `<div class="text-secondary text-xs text-center py-md">No extracted entities in this classification category.</div>`;
            return;
        }

        entityListEl.innerHTML = entities.map(entity => {
            // Context badges (Negation, Uncertainty, Family history, Historical)
            let contextBadges = '';
            if (entity.negated) {
                contextBadges += `<span class="entity-context-badge negated" title="Negation detected: finding ruled out or absent">Negated: not present</span>`;
            }
            if (entity.uncertain) {
                contextBadges += `<span class="entity-context-badge uncertain" title="Hedge word detected: finding is possible/uncertain">Uncertain</span>`;
            }
            if (entity.familyMember) {
                contextBadges += `<span class="entity-context-badge family" title="Family Medical History: does NOT apply to primary patient">Family history: ${Utils.escapeHtml(entity.familyMember)}</span>`;
            }
            if (entity.context === 'historical') {
                contextBadges += `<span class="entity-context-badge historical">Past history</span>`;
            }

            // Medication detail breakdown
            let medDetail = '';
            if (entity.type === 'medication' && (entity.dose || entity.route || entity.frequency)) {
                medDetail = `
                    <div style="font-size: 0.8rem; color: var(--color-text-secondary); margin-top: 4px;">
                        <span>Dose: <strong>${entity.dose || '—'}</strong></span> • 
                        <span>Route: <strong>${entity.route || '—'}</strong></span> • 
                        <span>Freq: <strong>${entity.frequency || '—'}</strong></span>
                        ${entity.duration ? `• <span>Duration: <strong>${entity.duration}</strong></span>` : ''}
                    </div>
                `;
            }

            // Lab values detail
            let labDetail = '';
            if (entity.type === 'lab') {
                labDetail = `
                    <div style="font-size: 0.8rem; margin-top: 4px;">
                        <span>Result: <strong style="${entity.abnormal ? 'color: var(--color-error);' : ''}">${entity.result}</strong></span>
                        <span class="text-secondary" style="margin-left: 6px;">(Ref: ${entity.reference})</span>
                    </div>
                `;
            }

            // Allergies detail
            let allergyDetail = '';
            if (entity.type === 'allergy' && entity.reaction) {
                allergyDetail = `<div class="text-xs text-error" style="margin-top: 4px;">Reaction: ${Utils.escapeHtml(entity.reaction)}</div>`;
            }

            // Source snippet button
            let sourceButton = '';
            if (entity.sourceSnippet) {
                sourceButton = `
                    <button type="button" class="entity-source-badge" onclick="highlightInNote(${Utils.escapeHtml(JSON.stringify(entity.sourceSnippet))}, '${entity.id}')" title="Show this phrase in the note">
                        Show in note: “${Utils.escapeHtml(entity.sourceSnippet)}”
                    </button>
                `;
            }

            // Clinical observations list
            let obsHtml = '';
            if (entity.clinicalObservations && entity.clinicalObservations.length > 0) {
                obsHtml = `
                    <div style="margin-top: 6px; padding: 6px; background: #f7fafc; border-radius: var(--radius-sm); font-size: 0.75rem;">
                        <strong>Clinician Observations:</strong>
                        ${entity.clinicalObservations.map(o => `<div>• "${Utils.escapeHtml(o.text)}" — <span class="text-secondary">${o.author}</span></div>`).join('')}
                    </div>
                `;
            }

            const confidenceBadge = Utils.getConfidenceBadge(entity.confidence);

            return `
                <div class="entity-row status-${entity.status}" id="card-${entity.id}">
                    <div class="entity-top">
                        <div>
                            <span class="type-chip ${hlClass(entity.type)}">${Utils.escapeHtml(entity.type.charAt(0).toUpperCase() + entity.type.slice(1))}</span>
                            <span class="entity-title ${entity.negated ? 'entity-negated' : ''}" style="margin-left: 6px;">
                                ${Utils.escapeHtml(entity.value)}
                            </span>
                        </div>
                        <div>${confidenceBadge}</div>
                    </div>

                    <div class="entity-attributes">
                        ${contextBadges}
                    </div>

                    ${medDetail}
                    ${labDetail}
                    ${allergyDetail}
                    ${sourceButton}
                    ${obsHtml}

                    <div class="entity-actions-bar">
                        <button type="button" class="btn btn-sm ${entity.status === 'accepted' ? 'btn-success' : 'btn-ghost'}" onclick="setEntityStatus('${entity.id}', 'accepted')" title="Accept extracted entity">
                            Accept
                        </button>
                        <button type="button" class="btn btn-sm btn-ghost" onclick="openEditEntityModal('${entity.id}')" title="Correct entity value">
                            Edit
                        </button>
                        <button type="button" class="btn btn-sm ${entity.status === 'rejected' ? 'btn-danger' : 'btn-ghost'}" onclick="setEntityStatus('${entity.id}', 'rejected')" title="Reject entity (false positive)">
                            Reject
                        </button>
                        <button type="button" class="btn btn-sm btn-ghost" onclick="openObservationModal('${entity.id}')" title="Attach clinical observation">
                            Add note
                        </button>
                    </div>
                </div>
            `;
        }).join('');
        // keep the note marks in step with accept/reject/edit
        const active = document.querySelector('#originalNoteText .hl.is-active');
        renderMarkedNote(active ? active.dataset.entity : null);
    }

    // Bidirectional source text highlighter (FR-30)
    window.highlightInNote = (snippet, entityId) => {
        let id = entityId;
        if (!id && currentAnalysis) {
            const hit = currentAnalysis.entities.find(e => e.sourceSnippet === snippet);
            id = hit && hit.id;
        }
        const mark = renderMarkedNote(id);
        if (mark) {
            mark.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            Utils.showToast('This phrase could not be found in the note text.', 'warning', 3000);
        }
    };

    // Clear the active mark (colours stay)
    window.resetNoteHighlight = () => {
        renderMarkedNote(null);
        document.querySelectorAll('.entity-row.is-active').forEach(c => c.classList.remove('is-active'));
    };

    // Status toggle (Accept, Reject)
    window.setEntityStatus = (entityId, newStatus) => {
        Services.Analysis.updateEntityStatus(currentNoteId, entityId, newStatus);
        renderEntityList();
        Utils.showToast(`Entity ${entityId} marked as ${newStatus.toUpperCase()}`, 'success');
    };

    // Edit Entity Modal
    let editingEntityId = null;
    window.openEditEntityModal = (entityId) => {
        editingEntityId = entityId;
        const ent = currentAnalysis.entities.find(e => e.id === entityId);
        if (!ent) return;

        document.getElementById('editOriginalValue').textContent = ent.value;
        document.getElementById('editCorrectedValue').value = ent.value;
        Utils.showModal('editEntityModal');
    };

    window.saveEntityCorrection = () => {
        const newVal = document.getElementById('editCorrectedValue').value.trim();
        if (newVal && editingEntityId) {
            Services.Analysis.updateEntityStatus(currentNoteId, editingEntityId, 'accepted', newVal);
            Utils.hideModal('editEntityModal');
            renderEntityList();
            Utils.showToast('Entity correction recorded in revision log.', 'success');
        }
    };

    // Clinical Observation Modal
    let observingEntityId = null;
    window.openObservationModal = (entityId) => {
        observingEntityId = entityId;
        const ent = currentAnalysis.entities.find(e => e.id === entityId);
        if (!ent) return;

        document.getElementById('obsEntityName').textContent = ent.value;
        document.getElementById('obsText').value = '';
        Utils.showModal('observationModal');
    };

    window.saveClinicalObservation = () => {
        const text = document.getElementById('obsText').value.trim();
        if (text && observingEntityId) {
            Services.Analysis.addClinicalObservation(currentNoteId, observingEntityId, text);
            Utils.hideModal('observationModal');
            renderEntityList();
            Utils.showToast('Clinical observation linked to entity.', 'success');
        }
    };

    // Re-run pipeline manual trigger
    window.reRunAnalysis = () => {
        runAnalysisSimulation();
    };

    // Copy Results
    window.copyAnalysisSummary = () => {
        if (!currentAnalysis) return;
        const s = currentAnalysis.summary;
        const text = `CLINICAL NOTE ANALYSIS REPORT (${currentNote.patientRef})\nTitle: ${currentNote.title}\nChief Complaint: ${s.chiefComplaint}\nDiagnoses: ${s.diagnoses}\nMedications: ${s.medications}\nTreatment Plan: ${s.treatmentPlan}\n\nDisclaimer: DEMO ANALYSIS — Simulated Results for Educational Purposes.`;
        navigator.clipboard.writeText(text).then(() => {
            Utils.showToast('Analysis summary copied to clipboard!', 'success');
        });
    };

    // Client-side text report download
    window.downloadTextReport = () => {
        if (!currentAnalysis) return;
        const s = currentAnalysis.summary;
        const text = `========================================================
CLINICAL NOTE ANALYSIS SYSTEM (CNAS) — REPORT
DEMO ANALYSIS — AI-GENERATED OR SIMULATED RESULTS — REQUIRES CLINICIAN REVIEW
========================================================
Encounter Title: ${currentNote.title}
Patient Token: ${currentNote.patientRef}
Analyzed Date: ${currentAnalysis.analyzedDate}
Model: ${currentAnalysis.modelVersion}

A. CLINICAL SUMMARY
--------------------------------------------------------
Chief Complaint: ${s.chiefComplaint}
Key Findings:
${s.keyFindings.map(k => ' - ' + k).join('\n')}

Diagnoses Explicitly Mentioned:
${s.diagnoses}

Medications Explicitly Mentioned:
${s.medications}

Treatment Plan:
${s.treatmentPlan}

B. EXTRACTED CLINICAL ENTITIES
--------------------------------------------------------
${currentAnalysis.entities.map(e => `[${e.type.toUpperCase()}] ${e.value} (Confidence: ${Math.round(e.confidence * 100)}%, Status: ${e.status}${e.negated ? ', NEGATED' : ''}${e.familyMember ? `, Family: ${e.familyMember}` : ''})`).join('\n')}

C. CRITICAL SAFETY ALERTS
--------------------------------------------------------
${(currentAnalysis.criticalAlerts || []).map(a => `[${a.severity.toUpperCase()}] ${a.message}`).join('\n') || 'None'}
========================================================
Generated by CNAS Phase 1 Educational Prototype.
`;
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `CNAS-Report-${currentNote.id}.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        Utils.showToast('Clinical text report downloaded.', 'success');
    };
});

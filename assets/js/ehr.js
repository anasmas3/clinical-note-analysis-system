/* ===========================================
   CNAS - EHR Integration Controller
   Simulates HL7 FHIR R4 patient lookup, SMART on FHIR
   OAuth 2.0 handshake, and sync audit logs.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const ehrData = Services.EHR.getStatus();
    const lookupInput = document.getElementById('patientLookupId');
    const lookupBtn = document.getElementById('btnLookupPatient');
    const fhirResourceView = document.getElementById('fhirResourceContainer');
    const fhirJsonOutput = document.getElementById('fhirJsonOutput');

    // Populate Integration Logs
    const logTableBody = document.getElementById('ehrLogsTableBody');
    if (logTableBody && ehrData.connectionLogs) {
        logTableBody.innerHTML = ehrData.connectionLogs.map(log => `
            <tr>
                <td>${Utils.formatDateTime(log.timestamp)}</td>
                <td><strong>${Utils.escapeHtml(log.event)}</strong></td>
                <td><span class="badge ${log.status === 'info' ? 'badge-primary' : 'badge-warning'}">${log.status}</span></td>
                <td class="text-xs text-secondary">${Utils.escapeHtml(log.details)}</td>
            </tr>
        `).join('');
    }

    // Simulated Patient Lookup via FHIR R4
    if (lookupBtn && lookupInput) {
        lookupBtn.addEventListener('click', () => {
            const id = lookupInput.value.trim() || 'PT-2024-0891';
            Utils.showToast(`Simulating FHIR R4 GET /Patient/${id}...`, 'info');

            const fhirRecord = Services.EHR.lookupPatientDemo(id);
            if (fhirJsonOutput) {
                fhirJsonOutput.textContent = JSON.stringify(fhirRecord, null, 2);
            }
            if (fhirResourceView) {
                fhirResourceView.classList.remove('hidden');
            }
        });
    }

    // Connection Probe Test Simulation
    window.testEHRConnection = () => {
        Utils.showToast('Testing FHIR R4 endpoint: Simulated handshake successful. Endpoint waiting for Phase 2 backend bridge.', 'info', 5000);
    };

    // Sync Simulation
    window.triggerEHRWriteback = () => {
        Utils.showToast('Simulated Writeback: Encounters queued for FHIR DocumentReference export in Phase 2.', 'success');
    };
});

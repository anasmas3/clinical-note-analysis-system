/* ===========================================
   CNAS - Mock EHR page (FR-41, simulated)
   Calls the simulated FHIR API (FR-40) in Services.EHR and shows
   the result as JSON and as a simple readable list.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const patientSel = document.getElementById('ehrPatient');
    const typeSel = document.getElementById('ehrResource');
    const btn = document.getElementById('btnEhrFetch');
    const jsonOut = document.getElementById('fhirJsonOutput');
    const readable = document.getElementById('ehrReadable');
    const requestLine = document.getElementById('ehrRequestLine');
    if (!patientSel) return;

    patientSel.innerHTML = Services.EHR.getPatientRefs()
        .map(r => `<option value="${Utils.escapeHtml(r)}">${Utils.escapeHtml(r)}</option>`).join('');

    const describe = (r) => {
        switch (r.resourceType) {
            case 'Patient': return `MRN ${r.id}${r.birthDate ? ' · born ' + r.birthDate : ''}`;
            case 'Condition': return `${r.code.text} (${r.clinicalStatus.coding[0].code})`;
            case 'MedicationStatement': return `${r.medicationCodeableConcept.text}: ${r.dosage[0].text}`;
            case 'Observation': return `${r.code.text}: ${r.valueString || '—'}${r.referenceRange ? ' (ref ' + r.referenceRange[0].text + ')' : ''}${r.interpretation ? ' ⚠️ abnormal' : ''}`;
            default: return r.resourceType;
        }
    };

    const run = () => {
        const ref = patientSel.value;
        const type = typeSel.value;
        const res = Services.EHR.search(type, ref);
        requestLine.textContent = `GET /api/fhir/${type}?patient=${ref}`;
        jsonOut.textContent = JSON.stringify(res, null, 2);
        if (res.resourceType !== 'Bundle') {
            readable.innerHTML = `<div class="alert alert-error">${Utils.escapeHtml(res.issue[0].diagnostics)}</div>`;
            return;
        }
        readable.innerHTML = res.total === 0
            ? `<p class="text-secondary text-sm">No ${Utils.escapeHtml(type)} resources for this patient in the analysed notes.</p>`
            : `<ul style="list-style: disc; margin-left: 18px; line-height: 1.8;">${res.entry.map(e => `<li>${Utils.escapeHtml(describe(e.resource))}</li>`).join('')}</ul>`;
    };

    btn.addEventListener('click', run);
    run();
});

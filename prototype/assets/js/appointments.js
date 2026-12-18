/* ===========================================
   CNAS - Appointments for Doctors and Admin (FR-52)
   Doctor: own bookings. Admin: all bookings.
   Cancel any time; mark past visits completed or no-show.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const user = Services.Auth.getCurrentUser();
    const body = document.getElementById('staffApptBody');
    if (!user || !body) return;
    const esc = Utils.escapeHtml;
    const whenSel = document.getElementById('apptWhen');
    const statusSel = document.getElementById('apptStatus');
    const isAdmin = user.role === 'admin';
    if (!isAdmin) {
        document.getElementById('apptSubtitle').textContent = 'Your patient bookings (FR-52). Bookings are confirmed automatically when the patient books.';
        document.getElementById('apptDoctorCol').textContent = 'Department';
    }

    function render() {
        const now = new Date();
        const at = (a) => new Date(`${a.date}T${a.time}:00`);
        const users = Services.Admin.getUsers();
        let list = Services.Appointments.getForStaff();
        if (whenSel.value === 'upcoming') list = list.filter(a => at(a) > now);
        if (whenSel.value === 'past') list = list.filter(a => at(a) <= now).reverse();
        if (statusSel.value !== 'all') list = list.filter(a => a.status === statusSel.value);

        body.innerHTML = list.map(a => {
            let actions = '';
            if (a.status === 'confirmed') {
                actions = at(a) <= now
                    ? `<button type="button" class="btn btn-sm btn-success" onclick="setApptStatus('${a.id}','completed')">Completed</button>
                       <button type="button" class="btn btn-sm btn-ghost" onclick="setApptStatus('${a.id}','no_show')">No-show</button>`
                    : `<button type="button" class="btn btn-sm btn-ghost text-error" onclick="staffCancelAppt('${a.id}')">Cancel</button>`;
            }
            const pu = users.find(u => u.id === a.patientUserId);
            const linkCell = pu && !pu.linkedPatientRef
                ? `<div><button type="button" class="btn btn-sm btn-ghost" onclick="openLinkPatient('${pu.id}')">Link record</button></div>`
                : (pu ? `<div class="text-xs text-secondary">${esc(pu.linkedPatientRef)}</div>` : '');
            return `<tr>
                <td>${Utils.formatDate(a.date + 'T00:00:00')} ${esc(a.time)}</td>
                <td>${esc(a.patientName)}${linkCell}</td>
                <td>${esc(isAdmin ? a.doctorName : (a.department || '—'))}</td>
                <td>${esc(a.reason)}</td>
                <td>${Utils.getStatusBadge(a.status)}</td>
                <td class="text-right">${actions}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="6" class="text-center py-lg text-secondary">No appointments to show.</td></tr>';
    }

    window.staffCancelAppt = (id) => {
        if (!confirm('Cancel this appointment? Tell the patient by phone.')) return;
        const r = Services.Appointments.cancel(id);
        Utils.showToast(r.success ? 'Appointment cancelled.' : r.message, r.success ? 'info' : 'error');
        render();
    };
    window.setApptStatus = (id, status) => {
        const r = Services.Appointments.setStatus(id, status);
        Utils.showToast(r.success ? 'Status updated.' : r.message, r.success ? 'success' : 'error');
        render();
    };

    // Link the patient's account at the clinic after checking the national ID (FR-47)
    let linkingUserId = null;
    window.openLinkPatient = (userId) => {
        const u = Services.Admin.getUsers().find(x => x.id === userId);
        if (!u) return;
        linkingUserId = userId;
        document.getElementById('linkPatientName').textContent = `${u.name} · National ID ${u.nationalId || '—'} · Born ${u.dateOfBirth || '—'}`;
        document.getElementById('linkRecordSelect').innerHTML = Services.PatientRecords.getLinkableRecords()
            .map(r => `<option value="${esc(r)}">${esc(r)}</option>`).join('') + '<option value="">Create a new record (new MRN)</option>';
        document.getElementById('linkIdChecked').checked = false;
        document.getElementById('linkAlert').className = 'alert hidden';
        Utils.showModal('linkPatientModal');
    };
    window.confirmLinkPatient = () => {
        const r = Services.Admin.linkPatientAccount(linkingUserId, document.getElementById('linkRecordSelect').value || null,
            document.getElementById('linkIdChecked').checked);
        if (!r.success) {
            const box = document.getElementById('linkAlert');
            box.className = 'alert alert-error';
            box.textContent = r.message;
            return;
        }
        Utils.hideModal('linkPatientModal');
        Utils.showToast(`Account linked to record ${r.patientRef}.`, 'success');
        render();
    };

    whenSel.addEventListener('change', render);
    statusSel.addEventListener('change', render);
    render();
});

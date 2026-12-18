/* ===========================================
   CNAS - Patient Portal (final phase, FR-46 to FR-54)
   Tabs: Overview, Book, My Appointments, My Records, Profile, Help.
   Uses Services.Appointments and Services.PatientRecords (simulated in the browser).
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const session = Services.Auth.getCurrentUser();
    if (!session) return;
    // Always read the latest copy (the admin may have linked the account since login)
    const me = () => Services.Admin.getUsers().find(u => u.id === session.id) || session;
    const esc = Utils.escapeHtml;

    document.getElementById('userGreeting').textContent = `Welcome, ${me().name}.`;
    document.getElementById('headerAvatar').textContent = (me().avatar || me().name.split(' ').map(p => p[0]).join('').slice(0, 2)).toUpperCase();

    // ---------- Tabs (follow the #hash so sidebar links work) ----------
    const TABS = ['overview', 'book', 'appointments', 'records', 'profile', 'help'];
    function showTab(name) {
        if (!TABS.includes(name)) name = 'overview';
        document.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.dataset.tab === name));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.toggle('active', c.id === 'tab-' + name));
        if (name === 'overview') renderOverview();
        if (name === 'appointments') renderAppointments();
        if (name === 'records') renderRecords();
        if (name === 'profile') renderProfile();
        // keep the sidebar highlight in sync with the tab
        document.querySelectorAll('.sidebar .nav-link').forEach(a => {
            const href = a.getAttribute('href') || '';
            const tab = href.includes('#') ? href.split('#')[1] : (href === 'user-dashboard.html' ? 'overview' : null);
            if (tab) a.classList.toggle('active', tab === name);
        });
    }
    document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => {
        history.replaceState(null, '', '#' + t.dataset.tab);
        showTab(t.dataset.tab);
    }));
    window.addEventListener('hashchange', () => showTab(location.hash.slice(1)));

    const fmtAppt = (a) => `${Utils.formatDate(a.date + 'T00:00:00')} at ${a.time}`;
    const isUpcoming = (a) => a.status === 'confirmed' && new Date(`${a.date}T${a.time}:00`) > new Date();

    // ---------- Overview ----------
    function renderOverview() {
        const appts = Services.Appointments.getForPatient(me().id).filter(isUpcoming)
            .sort((a, b) => new Date(`${a.date}T${a.time}`) - new Date(`${b.date}T${b.time}`));
        document.getElementById('ovUpcoming').textContent = appts.length;
        document.getElementById('ovNext').textContent = appts[0] ? `${fmtAppt(appts[0])} · ${appts[0].doctorName}` : 'None';
        const ref = me().linkedPatientRef;
        document.getElementById('ovLinked').textContent = ref ? `Linked (${ref})` : 'Not linked yet';
        document.getElementById('ovLinkNotice').innerHTML = ref ? '' : `
            <div class="alert alert-info">
                <div><strong>Your medical record is not linked yet.</strong>
                On your first visit, show your national ID card at the clinic. A doctor or admin will link your account, then your records appear under <a href="#records">My Records</a>.</div>
            </div>`;
    }

    // ---------- Book ----------
    const doctorSel = document.getElementById('bookDoctor');
    const dateInput = document.getElementById('bookDate');
    const slotsBox = document.getElementById('bookSlots');
    const bookAlert = document.getElementById('bookAlert');
    let chosenTime = null;

    doctorSel.innerHTML = '<option value="">Choose a doctor</option>' + Services.Appointments.getDoctors()
        .map(d => `<option value="${d.id}">${esc(d.name)}${d.department ? ' — ' + esc(d.department) : ''}</option>`).join('');
    const today = new Date();
    const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    dateInput.min = iso(today);
    const max = new Date(today); max.setDate(max.getDate() + 60);
    dateInput.max = iso(max);

    function showBookAlert(msg, type) {
        bookAlert.className = `alert alert-${type}`;
        bookAlert.textContent = msg;
    }

    function renderSlots() {
        chosenTime = null;
        if (!doctorSel.value || !dateInput.value) {
            slotsBox.innerHTML = '<span class="text-secondary text-sm">Choose a doctor and a date.</span>';
            return;
        }
        const slots = Services.Appointments.getFreeSlots(doctorSel.value, dateInput.value);
        slotsBox.innerHTML = slots.length
            ? slots.map(t => `<button type="button" class="btn btn-sm btn-secondary slot-btn" data-time="${t}">${t}</button>`).join('')
            : '<span class="text-secondary text-sm">No free times on this day. The clinic works Sunday to Thursday; try another date.</span>';
        slotsBox.querySelectorAll('.slot-btn').forEach(b => b.addEventListener('click', () => {
            slotsBox.querySelectorAll('.slot-btn').forEach(x => { x.classList.remove('btn-primary'); x.classList.add('btn-secondary'); });
            b.classList.remove('btn-secondary'); b.classList.add('btn-primary');
            chosenTime = b.dataset.time;
        }));
    }
    doctorSel.addEventListener('change', renderSlots);
    dateInput.addEventListener('change', renderSlots);

    document.getElementById('bookForm').addEventListener('submit', (e) => {
        e.preventDefault();
        if (!doctorSel.value || !dateInput.value) return showBookAlert('Choose a doctor and a date.', 'error');
        if (!chosenTime) return showBookAlert('Choose a free time.', 'error');
        const r = Services.Appointments.book({
            doctorId: doctorSel.value, date: dateInput.value, time: chosenTime,
            reason: document.getElementById('bookReason').value
        });
        if (!r.success) {
            showBookAlert(r.message, 'error');
            renderSlots();
            return;
        }
        showBookAlert(`Confirmed: ${fmtAppt(r.appointment)} with ${r.appointment.doctorName}.`, 'success');
        Utils.showToast('Appointment confirmed.', 'success');
        document.getElementById('bookReason').value = '';
        renderSlots();
    });

    // ---------- My Appointments ----------
    function renderAppointments() {
        const list = Services.Appointments.getForPatient(me().id);
        document.getElementById('apptBody').innerHTML = list.map(a => {
            let action = '';
            if (a.status === 'confirmed' && isUpcoming(a)) {
                action = Services.Appointments.canPatientCancel(a)
                    ? `<button type="button" class="btn btn-sm btn-ghost text-error" onclick="cancelMyAppointment('${a.id}')">Cancel</button>`
                    : '<span class="text-xs text-secondary">Less than 24 h left: call the clinic</span>';
            }
            return `<tr>
                <td>${esc(fmtAppt(a))}</td>
                <td>${esc(a.doctorName)}<div class="text-xs text-secondary">${esc(a.department || '')}</div></td>
                <td>${esc(a.reason)}</td>
                <td>${Utils.getStatusBadge(a.status)}</td>
                <td class="text-right">${action}</td>
            </tr>`;
        }).join('') || '<tr><td colspan="5" class="text-center py-lg text-secondary">No appointments yet. <a href="#book">Book one</a>.</td></tr>';
    }

    window.cancelMyAppointment = (id) => {
        if (!confirm('Cancel this appointment?')) return;
        const r = Services.Appointments.cancel(id);
        Utils.showToast(r.success ? 'Appointment cancelled.' : r.message, r.success ? 'info' : 'error');
        renderAppointments();
    };

    // ---------- My Records ----------
    function renderRecords() {
        const box = document.getElementById('recordsContent');
        const ref = me().linkedPatientRef;
        if (!ref) {
            box.innerHTML = `<div class="card"><div class="card-body empty-state">
                <div class="empty-state-icon">🔒</div>
                <h3>Records are locked</h3>
                <p>Your account is not linked to a medical record yet. Show your national ID card at the clinic on your next visit.</p>
            </div></div>`;
            return;
        }
        const r = Services.PatientRecords.getRecords(ref);
        const list = (items, fmt, empty) => items.length
            ? `<ul style="list-style: disc; margin-left: 18px; line-height: 1.8;">${items.map(i => `<li>${fmt(i)}</li>`).join('')}</ul>`
            : `<p class="text-secondary text-sm">${empty}</p>`;
        const card = (title, body) => `<div class="card"><div class="card-header"><h3>${title}</h3></div><div class="card-body">${body}</div></div>`;
        const shown = (v) => v && !/not stated/i.test(v);
        box.innerHTML = `
            <div class="alert alert-info mb-lg"><div>Record <strong>${esc(ref)}</strong>. Only notes reviewed by your doctor are shown. Ask your doctor if anything is unclear.</div></div>
            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-lg);">
                ${card('⚠️ Allergies', list(r.allergies, a => `<strong>${esc(a.value)}</strong>${a.reaction ? ' — ' + esc(a.reaction) : ''}`, 'No allergies recorded.'))}
                ${card('💊 Medications', list(r.medications, m => `<strong>${esc(m.value)}</strong> ${[m.dose, m.frequency].filter(shown).map(esc).join(', ')}`, 'No medications recorded.'))}
                ${card('🩺 Diagnoses', list(r.diagnoses, d => esc(d.value), 'No diagnoses recorded.'))}
                ${card('🧪 Results', list(r.results, x => `${esc(x.value)}: <strong>${esc(x.result || '—')}</strong>${x.abnormal ? ' <span class="badge badge-warning">Outside normal range</span>' : ''}`, 'No results recorded.'))}
            </div>
            <div style="margin-top: var(--space-lg);">${card('📄 Visit notes', list(r.notes, n => `<strong>${esc(n.title)}</strong> <span class="text-xs text-secondary">${Utils.formatDate(n.date)}</span>${n.summary ? `<div class="text-sm text-secondary">${esc(n.summary)}</div>` : ''}`, 'No reviewed notes yet.'))}</div>`;
    }

    // ---------- Profile ----------
    function renderProfile() {
        const u = me();
        const row = (k, v) => `<div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--color-border);"><span class="text-secondary">${k}</span><strong>${esc(v || '—')}</strong></div>`;
        document.getElementById('profileContent').innerHTML =
            row('Name', u.name) + row('Email', u.email) + row('Phone', u.phone) +
            row('National ID', u.nationalId) + row('Date of birth', u.dateOfBirth) +
            row('Medical record', u.linkedPatientRef || 'Not linked yet') +
            `<p class="text-xs text-secondary" style="margin-top: var(--space-md);">To change your national ID or date of birth, ask the clinic. To change your password, log out and use <em>Forgot password</em> on the login page.</p>`;
    }

    showTab(location.hash.slice(1));
});

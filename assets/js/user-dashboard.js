/* ===========================================
   CNAS - User Dashboard Controller
   Full-featured dashboard for the Regular User role.
   Manages intake forms, requests, appointments,
   notifications, profile, and website feedback.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const user = Services.Auth.getCurrentUser();
    if (!user) return;

    // ============================================
    // STATE — stored in sessionStorage for demo
    // ============================================
    const stateKey = 'CNAS_userDashboard';
    const loadState = () => {
        try { return JSON.parse(sessionStorage.getItem(stateKey)) || getDefaultState(); }
        catch { return getDefaultState(); }
    };
    const saveState = () => sessionStorage.setItem(stateKey, JSON.stringify(state));

    function getDefaultState() {
        return {
            intakeForms: [
                { id: 'IF-001', reason: 'Annual physical checkup', symptoms: 'Occasional headaches, mild fatigue', medications: 'Multivitamin daily', allergies: 'None known', history: 'No significant history', notes: '', date: '2025-01-10T09:00:00', status: 'Reviewed' },
                { id: 'IF-002', reason: 'Follow-up after blood work', symptoms: 'No new symptoms', medications: 'Vitamin D supplement', allergies: 'Penicillin', history: 'Previous blood work showed low Vitamin D', notes: 'Requesting copy of results', date: '2025-01-13T14:30:00', status: 'Pending Review' }
            ],
            requests: [
                { id: 'REQ-001', type: 'follow-up', subject: 'Follow-up on blood test results', description: 'I would like to discuss my recent lab results with my physician.', date: '2025-01-12T10:00:00', status: 'Completed' },
                { id: 'REQ-002', type: 'clarification', subject: 'Medication dosage clarification', description: 'I need clarification on the dosage instructions for my new prescription.', date: '2025-01-13T11:30:00', status: 'In Review' },
                { id: 'REQ-003', type: 'inquiry', subject: 'Portal access for family member', description: 'Is it possible to grant portal access to a family member?', date: '2025-01-14T08:15:00', status: 'Pending' }
            ],
            appointments: [
                { id: 'APT-001', date: '2025-02-01', department: 'Internal Medicine', message: 'Annual physical examination', status: 'Confirmed', submittedDate: '2025-01-10T09:00:00' },
                { id: 'APT-002', date: '2025-02-15', department: 'General / Primary Care', message: 'Follow-up for lab results', status: 'Pending', submittedDate: '2025-01-13T14:00:00' }
            ],
            notifications: [
                { id: 'N-001', icon: '✅', text: 'Your intake form IF-001 has been reviewed.', time: '2025-01-14T09:00:00', read: false, type: 'success' },
                { id: 'N-002', icon: '📋', text: 'Intake form IF-002 submitted successfully.', time: '2025-01-13T14:30:00', read: false, type: 'info' },
                { id: 'N-003', icon: '📨', text: 'Your follow-up request REQ-001 has been completed.', time: '2025-01-13T10:00:00', read: false, type: 'success' },
                { id: 'N-004', icon: '📅', text: 'Appointment request APT-001 confirmed for Feb 1, 2025.', time: '2025-01-12T16:00:00', read: true, type: 'info' },
                { id: 'N-005', icon: '🔔', text: 'Request REQ-002 status updated to: In Review.', time: '2025-01-14T07:00:00', read: false, type: 'warning' },
                { id: 'N-006', icon: '📢', text: 'System maintenance scheduled for Saturday 2:00 AM – 4:00 AM.', time: '2025-01-11T08:00:00', read: true, type: 'info' }
            ],
            feedbacks: [],
            nextId: { intake: 3, request: 4, appointment: 3, feedback: 1 }
        };
    }

    let state = loadState();

    // ============================================
    // WELCOME GREETING
    // ============================================
    const greeting = document.getElementById('userGreeting');
    if (greeting) {
        const h = new Date().getHours();
        const g = h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
        greeting.textContent = `${g}, ${user.name}! Welcome to your CNAS Portal.`;
    }
    const headerAvatar = document.getElementById('headerAvatar');
    if (headerAvatar) headerAvatar.textContent = user.avatar || 'U';

    // ============================================
    // TAB NAVIGATION
    // ============================================
    const tabs = document.querySelectorAll('.ud-tab');
    const panels = document.querySelectorAll('.ud-panel');

    function switchTab(tabName) {
        tabs.forEach(t => t.classList.toggle('active', t.dataset.tab === tabName));
        panels.forEach(p => p.classList.toggle('active', p.id === `panel-${tabName}`));
        // Update sidebar active link
        document.querySelectorAll('.nav-link').forEach(link => {
            const href = link.getAttribute('href') || '';
            if (href.includes('#')) {
                link.classList.toggle('active', href.endsWith('#' + tabName));
            }
        });
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => switchTab(tab.dataset.tab));
    });

    // Quick action buttons
    document.querySelectorAll('.ud-quick-action').forEach(btn => {
        btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    // Handle hash navigation from sidebar
    if (window.location.hash) {
        const hashTab = window.location.hash.substring(1);
        if (document.getElementById(`panel-${hashTab}`)) {
            switchTab(hashTab);
        }
    }
    window.addEventListener('hashchange', () => {
        const hashTab = window.location.hash.substring(1);
        if (document.getElementById(`panel-${hashTab}`)) {
            switchTab(hashTab);
        }
    });

    // ============================================
    // UPDATE STAT CARDS
    // ============================================
    function updateStats() {
        setEl('statIntakeForms', state.intakeForms.length);
        setEl('statRequests', state.requests.filter(r => r.status !== 'Completed').length);
        setEl('statNotifications', state.notifications.filter(n => !n.read).length);
        setEl('statAppointments', state.appointments.length);
    }

    function setEl(id, val) {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
    }

    // ============================================
    // RECENT ACTIVITY
    // ============================================
    function renderRecentActivity() {
        const container = document.getElementById('recentActivityList');
        if (!container) return;

        // Gather all events and sort by date descending
        const events = [];
        state.intakeForms.forEach(f => events.push({ icon: '📋', text: `Intake form submitted: "${f.reason}"`, time: f.date }));
        state.requests.forEach(r => events.push({ icon: '📨', text: `Request: "${r.subject}" — ${r.status}`, time: r.date }));
        state.appointments.forEach(a => events.push({ icon: '📅', text: `Appointment requested for ${Utils.formatDate(a.date)}`, time: a.submittedDate }));
        state.feedbacks.forEach(f => events.push({ icon: '💬', text: `Website feedback submitted: ${f.category}`, time: f.date }));
        events.push({ icon: '🔑', text: 'Logged in to CNAS Portal', time: new Date().toISOString() });

        events.sort((a, b) => new Date(b.time) - new Date(a.time));
        const recent = events.slice(0, 8);

        container.innerHTML = recent.map(a => `
            <div class="ud-activity-item">
                <span class="ud-activity-icon">${a.icon}</span>
                <div class="ud-activity-content">
                    <div class="ud-activity-text">${Utils.escapeHtml(a.text)}</div>
                    <div class="ud-activity-time">${formatRelativeTime(a.time)}</div>
                </div>
            </div>
        `).join('');
    }

    function formatRelativeTime(isoStr) {
        const diff = Date.now() - new Date(isoStr).getTime();
        const mins = Math.floor(diff / 60000);
        if (mins < 1) return 'Just now';
        if (mins < 60) return `${mins} min ago`;
        const hrs = Math.floor(mins / 60);
        if (hrs < 24) return `${hrs} hour${hrs > 1 ? 's' : ''} ago`;
        const days = Math.floor(hrs / 24);
        if (days < 7) return `${days} day${days > 1 ? 's' : ''} ago`;
        return Utils.formatDate(isoStr);
    }

    // ============================================
    // PATIENT INTAKE FORMS
    // ============================================
    function renderIntakeForms() {
        const container = document.getElementById('intakeFormsList');
        if (!container) return;

        if (state.intakeForms.length === 0) {
            container.innerHTML = '<div class="text-center text-secondary text-sm" style="padding:var(--space-lg);">No intake forms submitted yet.</div>';
            return;
        }

        container.innerHTML = state.intakeForms.map(f => `
            <div class="ud-list-item">
                <div class="ud-list-item-header">
                    <strong>${Utils.escapeHtml(f.reason)}</strong>
                    <span class="badge ${statusBadge(f.status)}">${f.status}</span>
                </div>
                <div class="ud-list-item-meta">
                    <span>${f.id}</span>
                    <span>•</span>
                    <span>${Utils.formatDate(f.date)}</span>
                </div>
                ${f.symptoms ? `<div class="ud-list-item-detail"><span class="text-secondary">Symptoms:</span> ${Utils.escapeHtml(f.symptoms)}</div>` : ''}
            </div>
        `).join('');
    }

    const intakeForm = document.getElementById('intakeForm');
    if (intakeForm) {
        intakeForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const reason = document.getElementById('intakeReason').value.trim();
            if (!reason) { Utils.showToast('Please enter the reason for visit.', 'error'); return; }

            state.intakeForms.unshift({
                id: `IF-${String(state.nextId.intake++).padStart(3, '0')}`,
                reason,
                symptoms: document.getElementById('intakeSymptoms').value.trim(),
                medications: document.getElementById('intakeMedications').value.trim(),
                allergies: document.getElementById('intakeAllergies').value.trim(),
                history: document.getElementById('intakeHistory').value.trim(),
                notes: document.getElementById('intakeNotes').value.trim(),
                date: new Date().toISOString(),
                status: 'Submitted'
            });
            state.notifications.unshift({
                id: `N-${Date.now()}`, icon: '📋',
                text: `Intake form submitted: "${reason}"`,
                time: new Date().toISOString(), read: false, type: 'success'
            });
            saveState();
            intakeForm.reset();
            Utils.showToast('Patient intake form submitted successfully!', 'success');
            renderAll();
        });
    }

    // ============================================
    // MY REQUESTS
    // ============================================
    function renderRequests() {
        const container = document.getElementById('requestsList');
        if (!container) return;

        if (state.requests.length === 0) {
            container.innerHTML = '<div class="text-center text-secondary text-sm" style="padding:var(--space-lg);">No requests submitted yet.</div>';
            return;
        }

        const typeLabels = { 'follow-up': 'Follow-up', 'clarification': 'Clarification', 'appointment': 'Appointment', 'inquiry': 'General Inquiry' };

        container.innerHTML = state.requests.map(r => `
            <div class="ud-list-item">
                <div class="ud-list-item-header">
                    <strong>${Utils.escapeHtml(r.subject)}</strong>
                    <span class="badge ${statusBadge(r.status)}">${r.status}</span>
                </div>
                <div class="ud-list-item-meta">
                    <span>${r.id}</span>
                    <span>•</span>
                    <span class="badge badge-ghost">${typeLabels[r.type] || r.type}</span>
                    <span>•</span>
                    <span>${Utils.formatDate(r.date)}</span>
                </div>
                <div class="ud-list-item-detail">${Utils.escapeHtml(r.description)}</div>
            </div>
        `).join('');
    }

    const requestForm = document.getElementById('requestForm');
    if (requestForm) {
        requestForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const type = document.getElementById('requestType').value;
            const subject = document.getElementById('requestSubject').value.trim();
            const description = document.getElementById('requestDescription').value.trim();
            if (!type || !subject || !description) { Utils.showToast('Please fill in all required fields.', 'error'); return; }

            state.requests.unshift({
                id: `REQ-${String(state.nextId.request++).padStart(3, '0')}`,
                type, subject, description,
                date: new Date().toISOString(),
                status: 'Pending'
            });
            state.notifications.unshift({
                id: `N-${Date.now()}`, icon: '📨',
                text: `New request submitted: "${subject}"`,
                time: new Date().toISOString(), read: false, type: 'info'
            });
            saveState();
            requestForm.reset();
            Utils.showToast('Request submitted successfully!', 'success');
            renderAll();
        });
    }

    // ============================================
    // APPOINTMENT REQUESTS
    // ============================================
    function renderAppointments() {
        const container = document.getElementById('appointmentsList');
        if (!container) return;

        // Set min date to today
        const dateInput = document.getElementById('apptDate');
        if (dateInput) dateInput.min = new Date().toISOString().split('T')[0];

        if (state.appointments.length === 0) {
            container.innerHTML = '<div class="text-center text-secondary text-sm" style="padding:var(--space-lg);">No appointment requests yet.</div>';
            return;
        }

        container.innerHTML = state.appointments.map(a => `
            <div class="ud-list-item">
                <div class="ud-list-item-header">
                    <strong>📅 ${Utils.formatDate(a.date)}</strong>
                    <span class="badge ${statusBadge(a.status)}">${a.status}</span>
                </div>
                <div class="ud-list-item-meta">
                    <span>${a.id}</span>
                    <span>•</span>
                    <span>${a.department}</span>
                    <span>•</span>
                    <span>Submitted ${Utils.formatDate(a.submittedDate)}</span>
                </div>
                ${a.message ? `<div class="ud-list-item-detail">${Utils.escapeHtml(a.message)}</div>` : ''}
            </div>
        `).join('');
    }

    const appointmentForm = document.getElementById('appointmentForm');
    if (appointmentForm) {
        appointmentForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const date = document.getElementById('apptDate').value;
            if (!date) { Utils.showToast('Please select a preferred date.', 'error'); return; }

            const deptSelect = document.getElementById('apptDepartment');
            const department = deptSelect.options[deptSelect.selectedIndex].text;

            state.appointments.unshift({
                id: `APT-${String(state.nextId.appointment++).padStart(3, '0')}`,
                date,
                department,
                message: document.getElementById('apptMessage').value.trim(),
                status: 'Pending',
                submittedDate: new Date().toISOString()
            });
            state.notifications.unshift({
                id: `N-${Date.now()}`, icon: '📅',
                text: `Appointment request submitted for ${Utils.formatDate(date)}.`,
                time: new Date().toISOString(), read: false, type: 'info'
            });
            saveState();
            appointmentForm.reset();
            Utils.showToast('Appointment request submitted!', 'success');
            renderAll();
        });
    }

    // ============================================
    // NOTIFICATIONS
    // ============================================
    function renderNotifications() {
        const container = document.getElementById('notificationsList');
        if (!container) return;

        if (state.notifications.length === 0) {
            container.innerHTML = '<div class="text-center text-secondary text-sm" style="padding:var(--space-lg);">No notifications.</div>';
            return;
        }

        container.innerHTML = state.notifications.map(n => `
            <div class="ud-notification-item ud-notification-${n.type} ${n.read ? 'ud-notif-read' : ''}" data-id="${n.id}">
                <span class="ud-notification-icon">${n.icon}</span>
                <div class="ud-notification-content">
                    <div class="ud-notification-text">${Utils.escapeHtml(n.text)}</div>
                    <div class="ud-notification-time">${formatRelativeTime(n.time)}</div>
                </div>
                ${!n.read ? `<button class="btn btn-sm btn-ghost ud-mark-read" data-id="${n.id}" title="Mark as read">✓</button>` : '<span class="text-xs text-secondary">Read</span>'}
            </div>
        `).join('');

        // Wire mark-as-read buttons
        container.querySelectorAll('.ud-mark-read').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const nid = btn.dataset.id;
                const notif = state.notifications.find(n => n.id === nid);
                if (notif) { notif.read = true; saveState(); renderAll(); }
            });
        });
    }

    const markAllBtn = document.getElementById('markAllReadBtn');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', () => {
            state.notifications.forEach(n => n.read = true);
            saveState();
            Utils.showToast('All notifications marked as read.', 'success');
            renderAll();
        });
    }

    // ============================================
    // MY PROFILE
    // ============================================
    function renderProfile() {
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
        setVal('profileFullName', user.name);
        setVal('profileEmail', user.email);
        setVal('profilePhone', user.phone || '');
        setVal('profileDept', user.department);
        setVal('profileJoinDate', user.joinDate ? Utils.formatDate(user.joinDate) : '—');

        const avatarLg = document.getElementById('profileAvatarLarge');
        if (avatarLg) avatarLg.textContent = user.avatar || 'U';
        const dispName = document.getElementById('profileDisplayName');
        if (dispName) dispName.textContent = user.name;
    }

    const profileForm = document.getElementById('profileForm');
    if (profileForm) {
        profileForm.addEventListener('submit', (e) => {
            e.preventDefault();
            // Demo save
            const newName = document.getElementById('profileFullName').value.trim();
            if (newName) {
                user.name = newName;
                Utils.storage.set('currentUser', user);
            }
            state.notifications.unshift({
                id: `N-${Date.now()}`, icon: '👤',
                text: 'Your profile has been updated.',
                time: new Date().toISOString(), read: false, type: 'success'
            });
            saveState();
            Utils.showToast('Profile saved (demo mode).', 'success');
            renderAll();
        });
    }

    // ============================================
    // WEBSITE FEEDBACK
    // ============================================
    let selectedRating = 0;
    const stars = document.querySelectorAll('.ud-star');
    stars.forEach(star => {
        star.addEventListener('click', () => {
            selectedRating = parseInt(star.dataset.value);
            stars.forEach(s => s.classList.toggle('active', parseInt(s.dataset.value) <= selectedRating));
        });
    });

    function renderFeedback() {
        const container = document.getElementById('feedbackList');
        if (!container) return;

        if (state.feedbacks.length === 0) {
            container.innerHTML = '<div class="text-center text-secondary text-sm" style="padding:var(--space-lg);">No feedback submitted yet.</div>';
            return;
        }

        container.innerHTML = state.feedbacks.map(f => `
            <div class="ud-list-item">
                <div class="ud-list-item-header">
                    <strong>${Utils.escapeHtml(f.category)}</strong>
                    <span class="text-xs text-secondary">${Utils.formatDate(f.date)}</span>
                </div>
                <div class="ud-list-item-detail">${Utils.escapeHtml(f.message)}</div>
                ${f.rating ? `<div class="ud-list-item-meta"><span class="ud-stars-display">${'★'.repeat(f.rating)}${'☆'.repeat(5 - f.rating)}</span></div>` : ''}
            </div>
        `).join('');
    }

    const feedbackForm = document.getElementById('feedbackForm');
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const category = document.getElementById('feedbackCategory').value;
            const message = document.getElementById('feedbackMessage').value.trim();
            if (!category || !message) { Utils.showToast('Please fill in category and feedback message.', 'error'); return; }

            const catLabel = document.getElementById('feedbackCategory').options[document.getElementById('feedbackCategory').selectedIndex].text;
            state.feedbacks.unshift({
                id: `FB-${String(state.nextId.feedback++).padStart(3, '0')}`,
                category: catLabel, message, rating: selectedRating,
                date: new Date().toISOString()
            });
            state.notifications.unshift({
                id: `N-${Date.now()}`, icon: '💬',
                text: `Website feedback submitted: ${catLabel}`,
                time: new Date().toISOString(), read: false, type: 'success'
            });
            saveState();
            feedbackForm.reset();
            selectedRating = 0;
            stars.forEach(s => s.classList.remove('active'));
            Utils.showToast('Thank you for your feedback!', 'success');
            renderAll();
        });
    }

    // ============================================
    // HELP & SUPPORT (FAQ)
    // ============================================
    function renderFAQ() {
        const container = document.getElementById('faqList');
        if (!container) return;

        const faqs = [
            { q: 'What is CNAS?', a: 'The Clinical Note Analysis System (CNAS) is a platform for organizing and analyzing clinical notes using Natural Language Processing (NLP). It helps healthcare professionals extract structured medical data from unstructured clinical text.' },
            { q: 'What can I do as a Regular User?', a: 'As a Regular User, you can submit patient intake forms to provide pre-consultation information, submit follow-up requests, request appointments, view notifications, manage your profile, and provide feedback about the website.' },
            { q: 'How do I submit a Patient Intake Form?', a: 'Navigate to the "Patient Intake Forms" tab, fill in the required fields (reason for visit is mandatory), and click "Submit Intake Form". Your form will be reviewed by healthcare professionals.' },
            { q: 'What are the form statuses?', a: 'Intake forms go through these statuses: Submitted (just sent), Pending Review (awaiting healthcare professional review), and Reviewed (reviewed by a healthcare provider).' },
            { q: 'How do I submit a request?', a: 'Go to the "My Requests" tab. Select a request type (Follow-up, Clarification, Appointment, or General Inquiry), fill in the subject and description, and click "Submit Request".' },
            { q: 'How do I request an appointment?', a: 'Navigate to the "Appointment Requests" tab, select your preferred date and department, optionally add a message, and click "Submit Appointment Request". Your request will be reviewed by the scheduling team.' },
            { q: 'Can I edit my profile?', a: 'Yes. Go to the "My Profile" tab to view and update your basic information. In Phase 2 (backend integration), profile changes will be permanently saved.' },
            { q: 'Is my information secure?', a: 'CNAS follows healthcare data security guidelines. In production (Phase 2), all data is encrypted and access-controlled. This Phase 1 prototype uses demo data only.' }
        ];

        container.innerHTML = faqs.map((f, i) => `
            <div class="ud-faq-item">
                <button class="ud-faq-question" data-index="${i}">
                    <span>${Utils.escapeHtml(f.q)}</span>
                    <span class="ud-faq-toggle">+</span>
                </button>
                <div class="ud-faq-answer" id="faq-answer-${i}">
                    <p>${Utils.escapeHtml(f.a)}</p>
                </div>
            </div>
        `).join('');

        // Wire FAQ toggles
        container.querySelectorAll('.ud-faq-question').forEach(btn => {
            btn.addEventListener('click', () => {
                const answer = document.getElementById(`faq-answer-${btn.dataset.index}`);
                const toggle = btn.querySelector('.ud-faq-toggle');
                const isOpen = answer.classList.contains('open');
                answer.classList.toggle('open');
                toggle.textContent = isOpen ? '+' : '−';
            });
        });
    }

    // ============================================
    // HELPERS
    // ============================================
    function statusBadge(status) {
        const map = {
            'Submitted': 'badge-info', 'Pending Review': 'badge-warning', 'Reviewed': 'badge-success',
            'Pending': 'badge-warning', 'In Review': 'badge-info', 'Completed': 'badge-success',
            'Confirmed': 'badge-success'
        };
        return map[status] || 'badge-secondary';
    }

    // ============================================
    // RENDER ALL
    // ============================================
    function renderAll() {
        updateStats();
        renderRecentActivity();
        renderIntakeForms();
        renderRequests();
        renderAppointments();
        renderNotifications();
        renderProfile();
        renderFeedback();
        renderFAQ();
    }

    renderAll();
});

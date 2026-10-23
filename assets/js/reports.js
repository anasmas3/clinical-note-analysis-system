/* ===========================================
   CNAS - Customizable Reporting Controller
   Report builder, synthetic trend charts, template reuse,
   client-side CSV export, and sharing simulation.
   =========================================== */

document.addEventListener('DOMContentLoaded', () => {
    const role = Services.Auth.getCurrentRole();
    const templates = window.MOCK_DATA.reportTemplates;

    // Populate Templates Selector
    const templateSelect = document.getElementById('reportTemplateSelect');
    if (templateSelect) {
        templateSelect.innerHTML = `<option value="">-- Choose Predefined Template --</option>` +
            templates.map(t => `<option value="${t.id}">${Utils.escapeHtml(t.name)}</option>`).join('');

        templateSelect.addEventListener('change', (e) => {
            const selected = templates.find(t => t.id === e.target.value);
            if (selected) {
                document.getElementById('reportTitleInput').value = selected.name;
                Utils.showToast(`Applied template: ${selected.name}`, 'info');
                generateReportPreview();
            }
        });
    }

    // Role-based reporting adjustments
    const roleNotice = document.getElementById('reportRoleNotice');
    if (roleNotice && role === 'staff') {
        roleNotice.classList.remove('hidden');
        roleNotice.innerHTML = `<span>ℹ️ <strong>Clinical Staff View:</strong> Operational departmental summaries are enabled; individualized physician performance metrics require Healthcare Provider authorization.</span>`;
    }

    // Generate Preview Trigger
    window.generateReportPreview = () => {
        const title = document.getElementById('reportTitleInput').value || 'Clinical Analytics Summary';
        const dateRange = document.getElementById('reportDateRange').value;
        const includeDx = document.getElementById('paramDiagnoses').checked;
        const includeMeds = document.getElementById('paramMedications').checked;
        const includeAlerts = document.getElementById('paramAlerts').checked;

        document.getElementById('previewTitle').textContent = title;
        document.getElementById('previewDateRange').textContent = dateRange;

        // Render synthetic diagnosis trend bars
        const dxContainer = document.getElementById('previewDiagnosesChart');
        if (dxContainer) {
            if (includeDx) {
                dxContainer.style.display = 'block';
                dxContainer.innerHTML = `
                    <div style="margin-bottom: 12px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 4px;">
                            <span>Essential Hypertension</span>
                            <strong>42 cases (38%)</strong>
                        </div>
                        <div class="progress-bar"><div class="progress-bar-fill" style="width: 38%;"></div></div>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 4px;">
                            <span>Type 2 Diabetes Mellitus</span>
                            <strong>31 cases (28%)</strong>
                        </div>
                        <div class="progress-bar"><div class="progress-bar-fill teal" style="width: 28%;"></div></div>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 4px;">
                            <span>Hyperlipidemia</span>
                            <strong>26 cases (24%)</strong>
                        </div>
                        <div class="progress-bar"><div class="progress-bar-fill success" style="width: 24%;"></div></div>
                    </div>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 4px;">
                            <span>Acute Abdominal Conditions</span>
                            <strong>11 cases (10%)</strong>
                        </div>
                        <div class="progress-bar"><div class="progress-bar-fill warning" style="width: 10%;"></div></div>
                    </div>
                `;
            } else {
                dxContainer.style.display = 'none';
            }
        }

        // Render synthetic medication usage table
        const medsContainer = document.getElementById('previewMedsTable');
        if (medsContainer) {
            medsContainer.style.display = includeMeds ? 'block' : 'none';
        }

        Utils.showToast('Report preview updated.', 'info', 2000);
    };

    // Client-side CSV generation
    window.exportReportCSV = () => {
        const rows = [
            ['Metric Classification', 'Observed Entity', 'Frequency / Case Count', 'Percentage', 'Quality Threshold'],
            ['Diagnosis Trend', 'Essential Hypertension', '42', '38%', 'Controlled'],
            ['Diagnosis Trend', 'Type 2 Diabetes Mellitus', '31', '28%', 'Suboptimal'],
            ['Diagnosis Trend', 'Hyperlipidemia', '26', '24%', 'Monitored'],
            ['Diagnosis Trend', 'Acute Surgical Presentations', '11', '10%', 'Urgent'],
            ['Medication Usage', 'Lisinopril 20mg', '39', '35%', 'First-line'],
            ['Medication Usage', 'Metformin 1000mg', '29', '26%', 'First-line'],
            ['Medication Usage', 'Atorvastatin 40mg', '25', '22%', 'First-line'],
            ['Medication Usage', 'Aspirin 81mg', '20', '18%', 'Cardioprotective']
        ];

        let csvContent = "data:text/csv;charset=utf-8," + rows.map(e => e.join(",")).join("\n");
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", `CNAS_Clinical_Report_${Date.now()}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        Utils.showToast('Report exported as CSV successfully!', 'success');
    };

    // Simulated PDF / DOCX export messages (SRS §3.2 requirement)
    window.simulateExport = (format) => {
        Utils.showToast(`Simulated Export: ${format.toUpperCase()} generation requires Phase 2 backend template rendering service.`, 'warning', 4500);
    };

    // Template save
    window.saveAsTemplate = () => {
        const name = prompt('Enter a name for this custom report template:', 'My Departmental Quality Review');
        if (name) {
            Utils.showToast(`Saved template "${name}" to user preferences.`, 'success');
        }
    };

    // Sharing modal
    window.openShareModal = () => {
        Utils.showModal('shareReportModal');
    };

    window.confirmShare = () => {
        const recipient = document.getElementById('shareRecipientSelect').value;
        Utils.hideModal('shareReportModal');
        Utils.showToast(`Access granted to ${recipient}. Revoke controls active in Settings.`, 'success');
    };

    // Initial preview
    generateReportPreview();
});

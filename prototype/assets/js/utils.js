/* ===========================================
   CNAS - Utility Functions
   Reusable helpers across all pages and modules.
   =========================================== */

const Utils = {
    /**
     * Escape HTML special characters to prevent XSS
     */
    escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    /**
     * Format ISO date string into readable date (e.g., "Jan 12, 2025")
     */
    formatDate(isoString) {
        if (!isoString) return '—';
        const date = new Date(isoString);
        if (isNaN(date.getTime())) return isoString;
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    },

    /**
     * Format ISO date string into readable date and time
     */
    formatDateTime(isoString) {
        if (!isoString) return '—';
        const date = new Date(isoString);
        if (isNaN(date.getTime())) return isoString;
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    /**
     * Format time relative to now (e.g. "2 hours ago")
     */
    timeAgo(isoString) {
        if (!isoString) return '—';
        const date = new Date(isoString);
        const now = new Date('2025-01-14T12:00:00'); // Baseline simulated time
        const diffMs = now - date;
        const diffSec = Math.floor(diffMs / 1000);
        const diffMin = Math.floor(diffSec / 60);
        const diffHours = Math.floor(diffMin / 60);
        const diffDays = Math.floor(diffHours / 24);

        if (diffDays > 0) return `${diffDays}d ago`;
        if (diffHours > 0) return `${diffHours}h ago`;
        if (diffMin > 0) return `${diffMin}m ago`;
        return 'just now';
    },

    /**
     * Format file size in bytes to KB/MB
     */
    formatFileSize(bytes) {
        if (!bytes && bytes !== 0) return '0 KB';
        if (typeof bytes === 'string') return bytes;
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    },

    /**
     * Display a floating toast notification
     */
    showToast(message, type = 'info', duration = 4000) {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        let icon = 'ℹ️';
        if (type === 'success') icon = '✓';
        if (type === 'error') icon = '✕';
        if (type === 'warning') icon = '⚠';

        toast.innerHTML = `
            <span style="font-weight: bold; margin-right: 6px;">${icon}</span>
            <div style="flex: 1; font-size: 0.875rem;">${this.escapeHtml(message)}</div>
            <button class="toast-close" aria-label="Close notification">&times;</button>
        `;

        toast.querySelector('.toast-close').addEventListener('click', () => {
            toast.remove();
        });

        container.appendChild(toast);

        setTimeout(() => {
            if (toast.parentNode) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(100%)';
                toast.style.transition = 'all 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }
        }, duration);
    },

    /**
     * Show custom accessible modal
     */
    showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            const focusable = modal.querySelector('button, [href], input, select, textarea');
            if (focusable) focusable.focus();
        }
    },

    /**
     * Hide custom modal
     */
    hideModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    },

    /**
     * Check password rule from SRS FR-01: at least 8 characters, with letters and digits
     */
    evaluatePasswordStrength(password) {
        const result = {
            length: password.length >= 8,
            hasLetter: /[A-Za-z]/.test(password),
            hasNumber: /[0-9]/.test(password),
            score: 0,
            status: 'weak'
        };
        result.valid = result.length && result.hasLetter && result.hasNumber;

        if (result.length) result.score += 2;
        if (result.hasLetter) result.score += 1;
        if (result.hasNumber) result.score += 1;

        if (result.score >= 4 && result.length) {
            result.status = 'strong';
        } else if (result.score >= 3) {
            result.status = 'medium';
        } else {
            result.status = 'weak';
        }

        return result;
    },

    /**
     * Returns a colored status badge HTML
     */
    getStatusBadge(status) {
        const map = {
            'analyzed': { text: 'Analyzed', cls: 'badge-success' },
            'reviewed': { text: 'Reviewed', cls: 'badge-teal' },
            'needs-review': { text: 'Needs Review', cls: 'badge-warning' },
            'processing': { text: 'Processing...', cls: 'badge-info' },
            'uploaded': { text: 'Uploaded', cls: 'badge-primary' },
            'failed': { text: 'Failed', cls: 'badge-error' },
            'pending': { text: 'Pending Approval', cls: 'badge-warning' },
            'pending_email': { text: 'Email Not Verified', cls: 'badge-neutral' },
            'confirmed': { text: 'Confirmed', cls: 'badge-success' },
            'cancelled': { text: 'Cancelled', cls: 'badge-neutral' },
            'completed': { text: 'Completed', cls: 'badge-teal' },
            'no_show': { text: 'No-show', cls: 'badge-error' },
            'active': { text: 'Active', cls: 'badge-success' },
            'suspended': { text: 'Suspended', cls: 'badge-error' },
            'archived': { text: 'Archived', cls: 'badge-neutral' },
            'open': { text: 'Open', cls: 'badge-success' },
            'closed': { text: 'Closed', cls: 'badge-neutral' }
        };

        const item = map[status] || { text: status, cls: 'badge-neutral' };
        return `<span class="badge ${item.cls}">${this.escapeHtml(item.text)}</span>`;
    },

    /**
     * Returns confidence badge HTML
     */
    getConfidenceBadge(score) {
        if (score === null || score === undefined) return '—';
        const percent = Math.round(score * 100);
        let colorCls = 'confidence-high';
        let label = 'High';

        if (percent < 80) {
            colorCls = 'confidence-low';
            label = 'Low (Review Required)';
        } else if (percent < 90) {
            colorCls = 'confidence-medium';
            label = 'Moderate';
        }

        return `
            <div class="confidence-indicator ${colorCls}" title="Simulated Confidence: ${percent}%">
                <div class="confidence-bar">
                    <div class="confidence-bar-fill" style="width: ${percent}%;"></div>
                </div>
                <span><strong>${percent}%</strong> <span class="text-xs text-secondary">(${label})</span></span>
            </div>
        `;
    },

    /**
     * Client-side text highlighter for connecting extracted entities to note source
     */
    highlightSnippetInText(fullText, snippet) {
        if (!fullText || !snippet) return this.escapeHtml(fullText);
        const escapedFull = this.escapeHtml(fullText);
        const escapedSnippet = this.escapeHtml(snippet.trim());
        
        // Exact match or partial match
        if (escapedFull.includes(escapedSnippet)) {
            return escapedFull.replace(escapedSnippet, `<mark class="highlight active">${escapedSnippet}</mark>`);
        }
        return escapedFull;
    },

    /**
     * Local storage helper with memory fallback
     */
    storage: {
        get(key, defaultValue = null) {
            try {
                const item = localStorage.getItem('CNAS_' + key);
                return item ? JSON.parse(item) : defaultValue;
            } catch (e) {
                return defaultValue;
            }
        },
        set(key, value) {
            try {
                localStorage.setItem('CNAS_' + key, JSON.stringify(value));
                return true;
            } catch (e) {
                return false;
            }
        },
        remove(key) {
            try {
                localStorage.removeItem('CNAS_' + key);
            } catch (e) {}
        }
    }
};

// Global export
if (typeof window !== 'undefined') {
    window.Utils = Utils;
}

/* -------------------------------------------
   Theme helper: interface chrome (buttons, tabs, headings, alerts) is text-only.
   Removes decorative emoji from those elements, including ones rendered later.
   User content (notes, forum posts) is never touched.
   ------------------------------------------- */
(function () {
    if (typeof document === 'undefined') return;
    const EMOJI = /[\p{Extended_Pictographic}\u{1F1E6}-\u{1F1FF}️‍]+/gu;
    const SCOPE = '.btn, .tab, .card-header h3, .card-header h4, .page-header-actions, .critical-alerts-header, ' +
        '.alert-title, .entity-source-badge, .entity-context-badge, .stat-card-label, .demo-quick-btn, .form-check span';
    function clean(root) {
        if (!root || !root.querySelectorAll) return;
        const els = root.matches && root.matches(SCOPE) ? [root, ...root.querySelectorAll(SCOPE)] : root.querySelectorAll(SCOPE);
        els.forEach(el => {
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
            const nodes = [];
            while (walker.nextNode()) nodes.push(walker.currentNode);
            nodes.forEach(n => {
                if (!EMOJI.test(n.nodeValue)) return;
                EMOJI.lastIndex = 0;
                const out = n.nodeValue.replace(EMOJI, '').replace(/^\s+/, n.previousSibling ? ' ' : '');
                n.nodeValue = out;
            });
            // drop spans that are now empty
            el.querySelectorAll('span').forEach(s => { if (!s.textContent.trim() && !s.children.length) s.remove(); });
        });
    }
    function start() {
        clean(document.body);
        new MutationObserver(muts => muts.forEach(m => m.addedNodes.forEach(n => { if (n.nodeType === 1) clean(n); })))
            .observe(document.body, { childList: true, subtree: true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

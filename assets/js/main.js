// HQC Website - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {

    // ============================================================
    // SIDEBAR TOGGLE
    // ============================================================
    const sidebar = document.getElementById('sidebar');
    const mainWrapper = document.getElementById('mainWrapper');
    const mobileToggle = document.getElementById('mobileToggle');
    const sidebarToggle = document.getElementById('sidebarToggle');

    // Create overlay
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        });
    }

    overlay.addEventListener('click', function() {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
    });

    // ============================================================
    // CUSTOM CHECKBOXES & RADIOS
    // - Initialize existing items
    // - Add delegated handler so dynamically-inserted items also work
    // ============================================================
    function initCheckboxAndRadio(item) {
        if (!item) return;
        const checkbox = item.matches('.checkbox-item') ? item.querySelector('input[type="checkbox"]') : null;
        const radio = item.matches('.radio-item') ? item.querySelector('input[type="radio"]') : null;

        if (checkbox) {
            if (checkbox.checked) item.classList.add('checked');
            checkbox.addEventListener('change', function() {
                item.classList.toggle('checked', checkbox.checked);
            });
        }

        if (radio) {
            if (radio.checked) item.classList.add('checked');
            radio.addEventListener('change', function() {
                if (radio.name) {
                    document.querySelectorAll(`input[name="${radio.name}"]`).forEach(r => {
                        r.closest('.radio-item')?.classList.remove('checked');
                    });
                }
                item.classList.toggle('checked', radio.checked);
            });
        }
    }

    // initialize existing
    document.querySelectorAll('.checkbox-item, .radio-item').forEach(initCheckboxAndRadio);

    // delegated click handler: works even if items are added later or initialization missed
    document.addEventListener('click', function(e) {
        const label = e.target.closest('.checkbox-item, .radio-item');
        if (!label) return;
        // ignore clicks directly on interactive controls (inputs) to avoid double-toggle
        const input = label.querySelector('input[type="checkbox"], input[type="radio"]');
        if (!input) return;

        if (label.classList.contains('checkbox-item')) {
            if (e.target === input) return; // native toggle already happened
            input.checked = !input.checked;
            label.classList.toggle('checked', input.checked);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        } else if (label.classList.contains('radio-item')) {
            if (e.target === input) return;
            // uncheck others with same name
            if (input.name) {
                document.querySelectorAll(`input[name="${input.name}"]`).forEach(r => {
                    r.closest('.radio-item')?.classList.remove('checked');
                });
            }
            input.checked = true;
            label.classList.add('checked');
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    // ============================================================
    // DYNAMIC TABLE ROWS
    // ============================================================
    window.addTableRow = function(tableId, template) {
        const tbody = document.querySelector(`#${tableId} tbody`);
        if (!tbody) return;
        const rowCount = tbody.querySelectorAll('tr').length + 1;
        const row = document.createElement('tr');
        row.innerHTML = template.replace(/\{n\}/g, rowCount);
        tbody.appendChild(row);
        initRowControls(row);
    };

    window.removeTableRow = function(btn) {
        const row = btn.closest('tr');
        const tbody = row.parentElement;
        if (tbody.querySelectorAll('tr').length > 1) {
            row.remove();
            // Renumber rows
            tbody.querySelectorAll('tr').forEach((r, i) => {
                const numCell = r.querySelector('.row-number');
                if (numCell) numCell.textContent = i + 1;
            });
        }
    };

    function initRowControls(row) {
        row.querySelectorAll('.checkbox-item').forEach(item => {
            const input = item.querySelector('input[type="checkbox"]');
            if (input) {
                // rely on delegated document click handler for toggling
            }
        });

        row.querySelectorAll('.radio-item').forEach(item => {
            const input = item.querySelector('input[type="radio"]');
            if (input) {
                // rely on delegated document click handler for toggling
            }
        });
    }

    // ============================================================
    // PRINT FUNCTIONALITY
    // ============================================================
    window.printForm = function() {
        window.print();
    };

    // ============================================================
    // FORM VALIDATION
    // ============================================================
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function(e) {
            let valid = true;
            form.querySelectorAll('[required]').forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    valid = false;
                } else {
                    field.classList.remove('error');
                }
            });

            if (!valid) {
                e.preventDefault();
                const firstError = form.querySelector('.error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
                showNotification('Please fill in all required fields.', 'error');
            }
        });
    });

    // ============================================================
    // AUTO-DISMISS ALERTS
    // ============================================================
    const flashMessage = document.getElementById('flashMessage');
    if (flashMessage) {
        setTimeout(() => {
            flashMessage.style.opacity = '0';
            flashMessage.style.transition = 'opacity 0.5s';
            setTimeout(() => flashMessage.remove(), 500);
        }, 5000);
    }

    // ============================================================
    // NOTIFICATION SYSTEM
    // ============================================================
    window.showNotification = function(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;min-width:300px;max-width:400px;animation:slideIn 0.3s ease;';
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            ${message}
            <button onclick="this.parentElement.remove()" class="alert-close">&times;</button>
        `;
        document.body.appendChild(notification);
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transition = 'opacity 0.5s';
            setTimeout(() => notification.remove(), 500);
        }, 4000);
    };

    // ============================================================
    // CONFIRM DELETE
    // ============================================================
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // ============================================================
    // DATE FIELDS - set today as default if empty
    // ============================================================
    document.querySelectorAll('input[type="date"][data-today]').forEach(field => {
        if (!field.value) {
            field.value = new Date().toISOString().split('T')[0];
        }
    });

    // ============================================================
    // FINDING COUNTER
    // ============================================================
    window.updateFindingCounts = function() {
        let major = 0, minor = 0, obs = 0;
        document.querySelectorAll('input[name*="[classification]"]').forEach(radio => {
            if (radio.checked) {
                if (radio.value === 'major') major++;
                else if (radio.value === 'minor') minor++;
                else if (radio.value === 'obs') obs++;
            }
        });
        const majorEl = document.getElementById('totalMajor');
        const minorEl = document.getElementById('totalMinor');
        const obsEl = document.getElementById('totalObs');
        if (majorEl) majorEl.textContent = major;
        if (minorEl) minorEl.textContent = minor;
        if (obsEl) obsEl.textContent = obs;
    };

    document.addEventListener('change', function(e) {
        if (e.target.name && e.target.name.includes('[classification]')) {
            updateFindingCounts();
        }
    });

    // ============================================================
    // LIVE SEARCH / FILTER (works for tables and lists)
    // - Inputs should have `data-live-search` attribute.
    // - Optional `data-live-target` selector to pick target container (default: .searchable-table, .searchable-list).
    // - The script will filter <tbody> rows for tables, or direct children for lists.
    // ============================================================
    function debounce(fn, wait) {
        let t;
        return function(...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), wait);
        };
    }

    document.querySelectorAll('input[data-live-search], input#tableSearch').forEach(input => {
        const handler = debounce(function() {
            const q = (this.value || '').toLowerCase();
            const targetSel = this.dataset.liveTarget || '.searchable-table, .searchable-list';
            // try to find target inside the same card or container first
            let container = this.closest('.card') || this.closest('.filter-form') || document;
            let target = container.querySelector(targetSel);
            if (!target) target = document.querySelector(targetSel);
            if (!target) return;

            // If target is a table (has tbody), filter its rows
            if (target.matches('table') || target.querySelector('tbody')) {
                const rows = target.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = q === '' || text.includes(q) ? '' : 'none';
                });
            } else {
                // treat as list: filter direct child items (cards, divs, rows)
                const children = Array.from(target.children);
                children.forEach(child => {
                    const text = child.textContent.toLowerCase();
                    child.style.display = q === '' || text.includes(q) ? '' : 'none';
                });
            }
        }, 150);
        input.addEventListener('input', handler);
    });

    // ============================================================
    // TOPBAR DATE DOUBLE-CLICK -> open planner
    // ============================================================
    const topbarDate = document.querySelector('.topbar-date');
    if (topbarDate) {
        topbarDate.addEventListener('dblclick', function() {
            const href = this.dataset.dblhref;
            if (href) {
                window.location.href = href;
            } else {
                window.location.href = '/planner_app/index.php';
            }
        });
    }

    // ============================================================
    // INACTIVITY AUTO-LOGOUT (client-side)
    // Logs out after 30 minutes (1800s) of no user interaction
    // ============================================================
    (function() {
        const TIMEOUT_MS = (window.HQC && window.HQC.inactivityMs) || (30 * 60 * 1000); // 30 minutes
        let inactivityTimer;
        const base = (window.HQC && window.HQC.baseUrl) ? window.HQC.baseUrl : '';
        const logoutUrl = (base || '') + '/logout.php';

        function resetInactivityTimer() {
            if (inactivityTimer) clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                try { window.location.href = logoutUrl; } catch (e) { window.location.href = '/logout.php'; }
            }, TIMEOUT_MS);
        }

        ['click','mousemove','keydown','scroll','touchstart','mousedown'].forEach(evt => {
            document.addEventListener(evt, resetInactivityTimer, { passive: true });
        });

        // start timer on load
        resetInactivityTimer();
    })();

});

// Slide-in animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    .form-control.error {
        border-color: #dc2626 !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1) !important;
    }
`;
document.head.appendChild(style);


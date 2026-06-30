/**
 * VFJ Defence Production Management – Main Application JavaScript
 * Vehicle Factory Jabalpur | AVNL | Ministry of Defence
 */

'use strict';

/* =========================================================================
   Live Clock & Date Display
   ========================================================================= */
function updateClock() {
    const now = new Date();

    // Format time: HH:MM:SS
    const time = now.toLocaleTimeString('en-IN', { hour12: false });

    // Format date: DD Mon YYYY, Day
    const dateOpts = { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' };
    const dateStr  = now.toLocaleDateString('en-IN', dateOpts);

    document.querySelectorAll('.live-time').forEach(el => el.textContent = time);
    document.querySelectorAll('.live-date').forEach(el => el.textContent = dateStr);
}

setInterval(updateClock, 1000);
document.addEventListener('DOMContentLoaded', updateClock);

/* =========================================================================
   Sidebar Toggle
   ========================================================================= */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar       = document.getElementById('sidebar');
    const header        = document.getElementById('site-header');
    const mainContent   = document.getElementById('main-content');
    const footer        = document.getElementById('site-footer');
    const sidebarToggle = document.getElementById('sidebar-toggle');

    const SIDEBAR_KEY = 'vfj_sidebar_collapsed';

    function setSidebarState(collapsed) {
        if (!sidebar) return;
        if (collapsed) {
            sidebar.classList.add('collapsed');
            header    && header.classList.add('sidebar-collapsed');
            mainContent && mainContent.classList.add('sidebar-collapsed');
            footer    && footer.classList.add('sidebar-collapsed');
        } else {
            sidebar.classList.remove('collapsed');
            header    && header.classList.remove('sidebar-collapsed');
            mainContent && mainContent.classList.remove('sidebar-collapsed');
            footer    && footer.classList.remove('sidebar-collapsed');
        }
        localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
    }

    // Restore sidebar state from localStorage
    if (localStorage.getItem(SIDEBAR_KEY) === '1') {
        setSidebarState(true);
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            const isCollapsed = sidebar && sidebar.classList.contains('collapsed');
            setSidebarState(!isCollapsed);
        });
    }

    // Mobile sidebar overlay
    document.getElementById('mobile-sidebar-toggle')?.addEventListener('click', () => {
        sidebar && sidebar.classList.toggle('mobile-open');
    });

    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('mobile-open')) {
            if (!sidebar.contains(e.target) && e.target.id !== 'mobile-sidebar-toggle') {
                sidebar.classList.remove('mobile-open');
            }
        }
    });
});

/* =========================================================================
   Session Timeout Warning
   ========================================================================= */
let sessionWarningTimer;
const SESSION_WARN_MS = (30 * 60 * 1000) - (2 * 60 * 1000); // 28 min

function resetSessionTimer() {
    clearTimeout(sessionWarningTimer);
    sessionWarningTimer = setTimeout(() => {
        showSessionWarning();
    }, SESSION_WARN_MS);
}

function showSessionWarning() {
    const existing = document.getElementById('session-warning-bar');
    if (existing) return;

    const bar = document.createElement('div');
    bar.id = 'session-warning-bar';
    bar.style.cssText = `
        position:fixed; bottom:56px; left:0; right:0; z-index:9999;
        background:#C0392B; color:#fff; padding:10px 24px;
        display:flex; align-items:center; justify-content:space-between;
        font-size:0.82rem; font-weight:600;
        border-top:2px solid #8B0000;
        gap:12px;
    `;
    bar.innerHTML = `
        <span><i class="bi bi-exclamation-triangle-fill me-2"></i>
        Your session will expire in 2 minutes due to inactivity.</span>
        <button onclick="this.parentElement.remove(); resetSessionTimer();"
                style="background:#8B0000;border:none;color:#fff;padding:5px 14px;border-radius:4px;cursor:pointer;font-size:0.78rem;font-weight:600;">
            Stay Logged In
        </button>
    `;
    document.body.appendChild(bar);
}

// Reset timer on user activity
['click', 'keypress', 'mousemove', 'scroll'].forEach(event => {
    document.addEventListener(event, resetSessionTimer, { passive: true });
});
resetSessionTimer();

/* =========================================================================
   Flash Message Auto-dismiss
   ========================================================================= */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert-govt[data-auto-dismiss]').forEach(alert => {
        const delay = parseInt(alert.dataset.autoDismiss) || 4000;
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 400);
        }, delay);
    });
});

/* =========================================================================
   Notification Dropdown
   ========================================================================= */
document.addEventListener('DOMContentLoaded', () => {
    const notifBtn      = document.getElementById('notif-btn');
    const notifDropdown = document.getElementById('notif-dropdown');

    if (notifBtn && notifDropdown) {
        notifBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.style.display =
                notifDropdown.style.display === 'block' ? 'none' : 'block';
        });

        document.addEventListener('click', () => {
            if (notifDropdown) notifDropdown.style.display = 'none';
        });

        notifDropdown.addEventListener('click', e => e.stopPropagation());
    }
});

/* =========================================================================
   Progress Bar Animation on page load
   ========================================================================= */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.progress-bar').forEach(bar => {
        const targetWidth = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.width = targetWidth;
        }, 100);
    });
});

/* =========================================================================
   Confirmation Dialog
   ========================================================================= */
function confirmAction(message, onConfirm) {
    const modalId = 'confirmModal';
    let modal = document.getElementById(modalId);

    if (!modal) {
        modal = document.createElement('div');
        modal.innerHTML = `
            <div class="modal fade" id="${modalId}" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="background:var(--bg-card);border:1px solid var(--border-color);">
                        <div class="modal-header" style="background:var(--gunmetal);color:#D4AF37;border-bottom:1px solid var(--border-color);">
                            <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Action</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body fs-sm" id="${modalId}Body" style="color:var(--text-primary);"></div>
                        <div class="modal-footer" style="border-top:1px solid var(--border-color);">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn-govt btn-sm" id="${modalId}Confirm">Confirm</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal.firstElementChild);
        modal = document.getElementById(modalId);
    }

    document.getElementById(`${modalId}Body`).textContent = message;

    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();

    const confirmBtn = document.getElementById(`${modalId}Confirm`);
    confirmBtn.onclick = () => {
        bsModal.hide();
        onConfirm();
    };
}

/* =========================================================================
   Toast Notification
   ========================================================================= */
function showToast(message, type = 'success') {
    const iconMap = {
        success: 'bi-check-circle-fill',
        danger:  'bi-x-circle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info:    'bi-info-circle-fill',
    };

    const colorMap = {
        success: '#1E8449',
        danger:  '#C0392B',
        warning: '#E67E22',
        info:    '#2471A3',
    };

    const container = document.getElementById('toast-container') || (() => {
        const c = document.createElement('div');
        c.id = 'toast-container';
        c.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
        document.body.appendChild(c);
        return c;
    })();

    const toast = document.createElement('div');
    toast.style.cssText = `
        background:var(--bg-card); border-left:4px solid ${colorMap[type] || colorMap.info};
        border-radius:6px; padding:12px 16px; min-width:280px; max-width:380px;
        box-shadow:0 4px 20px rgba(0,0,0,0.15); display:flex; align-items:center;
        gap:10px; font-size:0.82rem; font-weight:500; color:var(--text-primary);
        animation:slideInRight 0.3s ease;
        border-top: 1px solid var(--border-color);
        border-right: 1px solid var(--border-color);
        border-bottom: 1px solid var(--border-color);
    `;
    toast.innerHTML = `
        <i class="bi ${iconMap[type] || iconMap.info}" style="color:${colorMap[type]};font-size:1rem;flex-shrink:0;"></i>
        <span style="flex:1;">${message}</span>
        <button onclick="this.parentElement.remove()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;padding:0;font-size:1rem;">&times;</button>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.transition = 'opacity 0.4s';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 400);
    }, 5000);
}

// CSS for toast animation
const toastStyle = document.createElement('style');
toastStyle.textContent = '@keyframes slideInRight { from { transform: translateX(100%); opacity:0; } to { transform: translateX(0); opacity:1; } }';
document.head.appendChild(toastStyle);

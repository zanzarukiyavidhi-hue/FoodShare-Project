/* ============================================================
   FoodShare — Client-Side Interactivity & Validation
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {
    // Public mobile navbar toggle
    const mobileToggle = document.getElementById('mobileNavToggle');
    const mainNav = document.getElementById('mainNav');
    if (mobileToggle && mainNav) {
        mobileToggle.addEventListener('click', () => {
            const isOpen = mainNav.classList.toggle('open');
            mobileToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Dashboard sidebar toggle (mobile)
    const sidebar = document.getElementById('dashboardSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    const closeSidebar = () => {
        if (sidebar) sidebar.classList.remove('open');
        if (sidebarBackdrop) sidebarBackdrop.classList.remove('show');
    };

    if (sidebar && sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.add('open');
            if (sidebarBackdrop) sidebarBackdrop.classList.add('show');
        });
    }
    if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);

    // Dismiss flash alerts manually or automatically after 6s
    document.querySelectorAll('.alert').forEach((alertEl) => {
        const closeBtn = alertEl.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => alertEl.remove());
        }
        if (alertEl.dataset.autoDismiss === 'true') {
            setTimeout(() => {
                if (alertEl.parentNode) {
                    alertEl.style.opacity = '0';
                    alertEl.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => alertEl.remove(), 300);
                }
            }, 6000);
        }
    });

    // Password visibility toggles
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Hide' : 'Show';
        });
    });

    // Confirmation dialogs for destructive or critical actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        const msg = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
        if (el.tagName === 'FORM') {
            el.addEventListener('submit', (e) => {
                if (!window.confirm(msg)) {
                    e.preventDefault();
                }
            });
        } else {
            el.addEventListener('click', (e) => {
                if (!window.confirm(msg)) {
                    e.preventDefault();
                }
            });
        }
    });

    // Set minimum datetime-local value on Add Donation form
    const availableUntil = document.getElementById('available_until');
    if (availableUntil && !availableUntil.value) {
        const now = new Date();
        now.setHours(now.getHours() + 4);
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        availableUntil.value = now.toISOString().slice(0, 16);
    }

    // Registration password match helper
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            const pass = document.getElementById('password');
            const confirmPass = document.getElementById('confirm_password');
            if (pass && confirmPass && pass.value !== confirmPass.value) {
                e.preventDefault();
                alert('Password and Confirm Password do not match.');
                confirmPass.focus();
            }
        });
    }
});

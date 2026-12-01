// Site-wide behaviour: mobile menu, dismissible alerts, delete confirmations, table search.
document.addEventListener('DOMContentLoaded', function () {

    // Live date and time in the footer
    const clock = document.getElementById('footer-clock');
    if (clock) {
        const tick = function () {
            clock.textContent = new Date().toLocaleString('en-GB', {
                weekday: 'short', day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
            });
        };
        tick();
        setInterval(tick, 1000);
    }

    // Mobile navigation
    const toggle = document.getElementById('nav-toggle');
    const links  = document.getElementById('nav-links');
    if (toggle && links) {
        toggle.addEventListener('click', function () {
            const open = links.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open);
        });
    }

    // Dismissible alerts (success messages fade out by themselves)
    document.querySelectorAll('.alert').forEach(function (alert) {
        const remove = function () {
            alert.classList.add('alert-hide');
            setTimeout(function () { alert.remove(); }, 300);
        };
        alert.querySelector('.alert-close').addEventListener('click', remove);
        if (alert.classList.contains('alert-success')) {
            setTimeout(remove, 6000);
        }
    });

    // Confirmation popup before any destructive form is submitted
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // Date pickers that reload the page when changed
    document.querySelectorAll('input[data-autosubmit]').forEach(function (input) {
        input.addEventListener('change', function () { input.form.submit(); });
    });

    // Registration: confirm-password must match
    const password = document.getElementById('password');
    const confirm  = document.getElementById('confirm_password');
    if (password && confirm) {
        const check = function () {
            confirm.setCustomValidity(confirm.value !== password.value ? 'Passwords do not match.' : '');
        };
        password.addEventListener('input', check);
        confirm.addEventListener('input', check);
    }

    // Live table search
    document.querySelectorAll('[data-filter-table]').forEach(function (input) {
        const rows = document.querySelectorAll('#' + input.dataset.filterTable + ' tbody tr');
        input.addEventListener('input', function () {
            const term = input.value.trim().toLowerCase();
            rows.forEach(function (row) {
                row.hidden = term !== '' && !row.textContent.toLowerCase().includes(term);
            });
        });
    });
});

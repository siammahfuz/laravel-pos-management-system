import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import TomSelect from 'tom-select';

window.bootstrap = bootstrap;
window.Chart = Chart;
window.TomSelect = TomSelect;
window.Alpine = Alpine;
window.posFormatMoney = (value) => {
    const symbol = document.body.dataset.currency || '$';
    const position = document.body.dataset.currencyPosition || 'before';
    const formatted = Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    return position === 'after' ? `${formatted} ${symbol}` : `${symbol}${formatted}`;
};

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    // Searchable dropdowns.
    document.querySelectorAll('.tom-select').forEach((el) => {
        if (!el.tomselect) {
            new TomSelect(el, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                maxOptions: 500,
                plugins: ['clear_button'],
            });
        }
    });

    // Bootstrap tooltips.
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

    // Auto-show flash toasts.
    document.querySelectorAll('.toast').forEach((el) => new bootstrap.Toast(el, { delay: 5000 }).show());

    // Global delete / dangerous action confirmation.
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    // Light / dark theme toggle.
    const root = document.documentElement;
    const stored = localStorage.getItem('pos-theme') || 'light';
    root.setAttribute('data-bs-theme', stored);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-bs-theme', next);
            localStorage.setItem('pos-theme', next);
            document.querySelectorAll('[data-theme-icon]').forEach((icon) => {
                icon.className = next === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
            });
        });
    });

    // Mobile sidebar.
    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => document.body.classList.toggle('sidebar-open'));
    });

    document.querySelectorAll('[data-sidebar-backdrop]').forEach((el) => {
        el.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
    });

    // Print buttons.
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    // Auto-dismiss loading state on navigation.
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('[type="submit"]');
            if (button) {
                button.disabled = true;
                const label = button.dataset.loadingText || 'Processing...';
                button.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${label}`;
            }
        });
    });
});

import './bootstrap';
import {
    applyDisplayPreferences,
    formatCurrency,
    formatDate,
    getDisplayPreferences,
    initializeDisplayPreferences,
    saveDisplayPreferences,
    translateText,
} from './display-preferences';

const initializeApp = () => {
    initializeDisplayPreferences();
    initializeLoadingButtons();
    initializeRoleFields();

    const form = document.querySelector('.contract-editor');
    if (form) {
        initializeContractEditor(form);
    }

    document.querySelectorAll('[data-settings-preferences]').forEach((preferencesForm) => {
        initializeSettingsPreferences(preferencesForm);
    });
};

function initializeRoleFields() {
    const roleSelect = document.querySelector('.register-form select[name="role"]');
    if (!roleSelect) return;

    const sync = () => {
        const isVendor = roleSelect.value === 'vendor';
        document.querySelectorAll('[data-role-vendor-field]').forEach((field) => {
            field.hidden = !isVendor;
            field.querySelectorAll('input').forEach((input) => {
                input.required = isVendor;
            });
        });
    };

    roleSelect.addEventListener('change', sync);
    sync();
}

function initializeLoadingButtons() {
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const button = event.submitter || form.querySelector('[data-loading-button]');
            if (!button || button.disabled) return;

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.classList.add('is-loading');
        }, { once: true });
    });

    document.addEventListener('click', (event) => {
        const closeButton = event.target.closest('[data-modal-close]');
        if (closeButton) {
            closeButton.closest('dialog')?.close();
            return;
        }

        const openButton = event.target.closest('[data-modal-open]');
        if (openButton) {
            document.getElementById(openButton.dataset.modalOpen)?.showModal();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeApp, { once: true });
} else {
    initializeApp();
}

function initializeContractEditor(form) {
    const items = form.querySelector('[data-contract-items]');
    const totalInput = form.querySelector('[data-contract-total]');
    const vendorInput = form.querySelector('[data-contract-vendor]');
    const itemTemplate = form.querySelector('[data-contract-item-template]');
    const existingIndices = [...items.querySelectorAll('[data-contract-item] input[name]')]
        .map((input) => Number(input.name.match(/^items\[(\d+)\]/)?.[1]))
        .filter(Number.isInteger);
    let nextIndex = existingIndices.length ? Math.max(...existingIndices) + 1 : 0;
    let totalWasCalculated = false;

    const refreshSummary = () => {
        const total = form.querySelector('[data-summary-total]');
        if (total && totalInput) {
            total.textContent = formatCurrency(Number(totalInput.value), getDisplayPreferences());
        }

        const vendorSummary = form.querySelector('[data-summary-vendor]');
        if (vendorSummary && vendorInput) {
            vendorSummary.textContent = vendorInput.selectedOptions[0]?.textContent.trim()
                || translateText('Select a vendor');
        }

        const periodSummary = form.querySelector('[data-summary-period]');
        if (periodSummary) {
            const preferences = getDisplayPreferences();
            const start = form.querySelector('[name="start_date"]')?.value;
            const end = form.querySelector('[name="end_date"]')?.value;
            const startLabel = start ? formatDate(start, preferences) : translateText('Start date');
            const endLabel = end ? formatDate(end, preferences) : translateText('End date');
            periodSummary.textContent = `${startLabel} – ${endLabel}`;
        }

        const paymentSummary = form.querySelector('[data-summary-payment]');
        const paymentSelect = form.querySelector('[name="payment_scheme"]');
        if (paymentSummary && paymentSelect) {
            paymentSummary.textContent = paymentSelect.selectedOptions[0]?.textContent || '';
        }
    };

    const recalculateTotal = () => {
        const rows = [...items.querySelectorAll('[data-contract-item]')];
        const populatedRows = rows.filter((row) => {
            return [...row.querySelectorAll('input')].some((input) => input.value.trim() !== '');
        });

        if (populatedRows.length === 0) {
            if (totalWasCalculated) totalInput.value = '';
            totalWasCalculated = false;
            refreshSummary();
            return;
        }

        const total = populatedRows.reduce((sum, row) => {
            const quantity = Number(row.querySelector('[data-item-quantity]')?.value || 0);
            const unitPrice = Number(row.querySelector('[data-item-price]')?.value || 0);
            return sum + (quantity * unitPrice);
        }, 0);

        if (Number.isFinite(total)) {
            totalInput.value = total.toFixed(2);
            totalWasCalculated = true;
        }
        refreshSummary();
    };

    const addItem = () => {
        if (!itemTemplate) throw new Error('Templat produk kontrak tidak tersedia.');

        const rowTemplate = document.createElement('template');
        rowTemplate.innerHTML = itemTemplate.innerHTML.replaceAll('__INDEX__', String(nextIndex)).trim();
        const row = rowTemplate.content.firstElementChild;
        if (!row) throw new Error('Templat produk kontrak tidak valid.');

        items.append(row);
        nextIndex += 1;
        applyDisplayPreferences();
    };

    form.querySelector('[data-add-contract-item]')?.addEventListener('click', addItem);
    if (vendorInput && window.location.pathname.endsWith('/contracts/create')) {
        vendorInput.addEventListener('change', () => {
            if (!vendorInput.value) return;
            const url = new URL(window.location.href);
            url.searchParams.set('vendor_id', vendorInput.value);
            window.location.assign(url.toString());
        });
    }
    items.addEventListener('input', recalculateTotal);
    items.addEventListener('click', (event) => {
        if (event.target.closest('.item-remove-button')) {
            event.target.closest('[data-contract-item]').remove();
            recalculateTotal();
        }
    });

    form.addEventListener('input', refreshSummary);
    form.addEventListener('change', refreshSummary);
    refreshSummary();
}

function initializeSettingsPreferences(form) {
    const userId = form.dataset.settingsUser;
    const isRegionalForm = form.dataset.settingsPreferences === 'regional';
    const preferenceKey = isRegionalForm
        ? 'sepakat.display-preferences'
        : `sepakat.preferences.${userId}.${form.dataset.settingsPreferences}`;
    const status = form.querySelector('[data-settings-save-status]');

    try {
        const savedPreferences = isRegionalForm
            ? JSON.stringify(getDisplayPreferences(userId))
            : window.localStorage.getItem(preferenceKey);
        if (savedPreferences) {
            const preferences = JSON.parse(savedPreferences);
            form.querySelectorAll('[name]').forEach((field) => {
                if (!(field.name in preferences)) return;
                if (field.type === 'checkbox') {
                    field.checked = preferences[field.name] === true;
                } else if (typeof preferences[field.name] === 'string') {
                    field.value = preferences[field.name];
                }
            });
        }
    } catch (error) {
        console.error('Unable to load local account preferences.', error);
        if (status) status.textContent = 'Preferensi lokal tidak dapat dibaca pada browser ini.';
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const preferences = {};
        form.querySelectorAll('[name]').forEach((field) => {
            preferences[field.name] = field.type === 'checkbox' ? field.checked : field.value;
        });

        try {
            const displayPreferences = isRegionalForm
                ? saveDisplayPreferences(preferences, userId)
                : getDisplayPreferences();
            if (!isRegionalForm) window.localStorage.setItem(preferenceKey, JSON.stringify(preferences));
            if (isRegionalForm) applyDisplayPreferences(displayPreferences);
            if (status) {
                status.textContent = translateText('Preferensi tersimpan di browser ini.', displayPreferences.language);
            }
        } catch (error) {
            console.error('Unable to save local account preferences.', error);
            if (status) {
                status.textContent = translateText(
                    'Preferensi gagal disimpan. Periksa izin penyimpanan browser.',
                    getDisplayPreferences().language,
                );
            }
        }
    });
}

const authRoot = document.querySelector('[data-auth-form]');

if (authRoot) {
    const tabs = [...authRoot.querySelectorAll('[data-auth-tab]')];
    const panels = [...authRoot.querySelectorAll('[data-auth-panel]')];
    const normalizeDigits = (value) => value.replace(/[۰-۹]/g, (digit) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))).replace(/[٠-٩]/g, (digit) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(digit))).replace(/[^0-9]/g, '');

    const activate = (method) => {
        tabs.forEach((tab) => {
            const active = tab.dataset.authTab === method;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.classList.toggle('border-emerald-700', active);
            tab.classList.toggle('bg-emerald-50', active);
            tab.classList.toggle('text-emerald-800', active);
            tab.classList.toggle('border-stone-300', !active);
        });
        panels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.authPanel !== method));
    };

    tabs.forEach((tab) => tab.addEventListener('click', () => activate(tab.dataset.authTab)));
    const first = tabs[0]?.dataset.authTab || 'mobile';
    activate(first);

    const requiredMessage = authRoot.dataset.requiredMessage || 'This field is required.';
    authRoot.querySelectorAll('form').forEach((form) => {
        form.addEventListener('invalid', (event) => {
            if (event.target.matches('[required]') && !event.target.value.trim()) {
                event.target.setCustomValidity(requiredMessage);
            }
        }, true);
        form.addEventListener('input', (event) => event.target.setCustomValidity(''));
        form.addEventListener('change', (event) => event.target.setCustomValidity(''));
    });

    const mobilePanel = authRoot.querySelector('[data-auth-panel="mobile"]');
    mobilePanel?.addEventListener('submit', (event) => {
        const number = normalizeDigits(mobilePanel.querySelector('[name="mobile_number"]')?.value || '');
        const prefix = mobilePanel.querySelector('[name="country_code"]')?.value || '';
        mobilePanel.querySelector('[name="identity"]').value = `${prefix}${number}`;
    });
}

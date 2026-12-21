(() => {
    const side = document.querySelector('#admin-side');
    const backdrop = document.querySelector('.admin-backdrop');
    const setDrawer = (open) => {
        if (!side) return;
        side.classList.toggle('is-open', open);
        if (backdrop) backdrop.hidden = !open;
    };
    document.querySelector('[data-drawer-open]')?.addEventListener('click', () => setDrawer(true));
    document.querySelector('[data-drawer-close]')?.addEventListener('click', () => setDrawer(false));

    const closePops = () => {
        document.querySelectorAll('[data-pop-panel]').forEach((panel) => { panel.hidden = true; });
        document.querySelectorAll('.card-menu-list').forEach((panel) => { panel.hidden = true; });
    };
    document.querySelectorAll('[data-pop]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            const panel = document.querySelector('[data-pop-panel="' + button.dataset.pop + '"]');
            const open = panel && panel.hidden;
            closePops();
            if (panel) panel.hidden = !open;
        });
    });
    document.querySelectorAll('[data-card-menu]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            const list = button.parentElement?.querySelector('.card-menu-list');
            const open = list && list.hidden;
            closePops();
            if (list) list.hidden = !open;
        });
    });
    document.addEventListener('click', closePops);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePops();
            setDrawer(false);
        }
    });

    document.querySelectorAll('[data-chart]').forEach((chart) => {
        const tip = chart.querySelector('.chart-tip');
        chart.querySelectorAll('[data-point]').forEach((point) => {
            point.addEventListener('mousemove', (event) => {
                if (!tip) return;
                tip.style.display = 'block';
                tip.textContent = point.dataset.point;
                const box = chart.getBoundingClientRect();
                tip.style.left = (event.clientX - box.left + 12) + 'px';
                tip.style.top = (event.clientY - box.top - 28) + 'px';
            });
            point.addEventListener('mouseleave', () => {
                if (tip) tip.style.display = 'none';
            });
        });
    });

    document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const group = button.closest('.nav-group');
            if (!group) return;
            const open = !group.classList.contains('is-open');
            group.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    const roleSelect = document.querySelector('[data-role-preset]');
    const permBoxes = [...document.querySelectorAll('[data-perm]')];
    const presets = window.ADMIN_ROLE_PRESETS || {};
    roleSelect?.addEventListener('change', () => {
        const keys = presets[roleSelect.value] || [];
        if (roleSelect.value === 'custom') return;
        permBoxes.forEach((box) => {
            box.checked = keys.includes(box.value);
        });
    });

    const typeSelect = document.querySelector('[data-product-type]');
    const presetsMap = window.PRODUCT_TYPE_PRESETS || {};
    const applyTypeFields = (updateLabels) => {
        if (!typeSelect) return;
        const preset = presetsMap[typeSelect.value];
        if (!preset) return;
        if (updateLabels) {
            const one = document.querySelector('[name="option1_label"]');
            const two = document.querySelector('[name="option2_label"]');
            if (one && !one.dataset.touched) one.value = preset.option1;
            if (two && !two.dataset.touched) two.value = preset.option2;
        }
        document.querySelectorAll('[data-type-field]').forEach((field) => {
            field.hidden = !preset.fields.includes(field.dataset.typeField);
        });
    };
    typeSelect?.addEventListener('change', () => applyTypeFields(true));
    applyTypeFields(false);
    document.querySelectorAll('[name="option1_label"], [name="option2_label"]').forEach((input) => {
        input.addEventListener('input', () => { input.dataset.touched = '1'; });
    });
})();

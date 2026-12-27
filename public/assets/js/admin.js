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
            const panel = button.parentElement?.querySelector('[data-pop-panel="' + button.dataset.pop + '"]')
                || document.querySelector('[data-pop-panel="' + button.dataset.pop + '"]');
            const open = panel && panel.hidden;
            closePops();
            if (panel) panel.hidden = !open;
        });
    });
    document.querySelectorAll('[data-pop-panel]').forEach((panel) => {
        panel.addEventListener('click', (event) => event.stopPropagation());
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
    document.querySelector('[data-notes-read]')?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        document.querySelectorAll('.note-item').forEach((item) => { item.hidden = true; });
        document.querySelector('.note-count')?.remove();
        const empty = document.querySelector('.notes-empty');
        if (empty) empty.hidden = false;
        else {
            const panel = document.querySelector('[data-pop-panel="notes"]');
            if (panel && !panel.querySelector('.notes-empty')) {
                const note = document.createElement('p');
                note.className = 'muted notes-empty';
                note.textContent = 'You are all caught up.';
                panel.appendChild(note);
            }
        }
        event.currentTarget.hidden = true;
    });
    document.addEventListener('click', closePops);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePops();
            setDrawer(false);
        }
    });

    document.querySelectorAll('[data-chart] > svg').forEach((svg) => {
        const chart = svg.parentElement;
        const viewBox = svg.viewBox.baseVal;
        const originalHeight = viewBox.height;
        const grid = svg.querySelector(':scope > line');
        if (!grid) return;
        const left = Number(grid.getAttribute('x1'));
        const right = Number(grid.getAttribute('x2'));
        const elements = [...svg.querySelectorAll(':scope > line, :scope > path, :scope > circle, :scope > text')].map((el) => ({
            el,
            tag: el.tagName.toLowerCase(),
            attrs: Object.fromEntries([...el.attributes].map((attr) => [attr.name, attr.value])),
        }));
        const yLabels = elements.filter((item) => item.tag === 'text' && item.attrs['text-anchor'] === 'end');
        const xLabels = elements.filter((item) => item.tag === 'text' && item.attrs['text-anchor'] !== 'end');
        const round = (value) => String(Math.round(value * 100) / 100);
        let lastSize = '';

        const render = (force = false) => {
            const style = getComputedStyle(chart);
            const width = chart.clientWidth - parseFloat(style.paddingLeft || 0) - parseFloat(style.paddingRight || 0);
            const height = parseFloat(getComputedStyle(svg).height);
            if (width <= 0 || height <= 0) return;
            const size = width + 'x' + height;
            if (!force && size === lastSize) return;
            lastSize = size;
            svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
            svg.setAttribute('preserveAspectRatio', 'none');

            const lengths = new Map();
            elements.filter((item) => item.tag === 'text').forEach((item) => {
                item.el.setAttribute('font-size', '11');
                item.el.style.display = '';
                lengths.set(item.el, item.el.getComputedTextLength());
            });
            const axisWidth = Math.max(0, ...yLabels.map((item) => lengths.get(item.el)));
            const firstWidth = xLabels.length ? lengths.get(xLabels[0].el) : 0;
            const endWidth = xLabels.length ? lengths.get(xLabels[xLabels.length - 1].el) : 0;
            const plotLeft = Math.max(yLabels.length ? axisWidth + 10 : 4, firstWidth / 2 + 2);
            const plotRight = width - Math.max(8, endWidth / 2 + 2);
            const mapX = (x) => plotLeft + ((Number(x) - left) / (right - left)) * Math.max(1, plotRight - plotLeft);
            const mapY = (y) => (Number(y) / originalHeight) * height;

            elements.forEach(({ el, tag, attrs }) => {
                if (tag === 'line') {
                    el.setAttribute('x1', round(mapX(attrs.x1)));
                    el.setAttribute('x2', round(mapX(attrs.x2)));
                    el.setAttribute('y1', round(mapY(attrs.y1)));
                    el.setAttribute('y2', round(mapY(attrs.y2)));
                } else if (tag === 'path') {
                    let index = 0;
                    const d = (attrs.d || '').replace(/[A-Za-z]|[-+]?(?:\d+\.?\d*|\.\d+)(?:e[-+]?\d+)?/gi, (token) => {
                        if (/[A-Za-z]/.test(token)) return token;
                        return round(index++ % 2 === 0 ? mapX(token) : mapY(token));
                    });
                    el.setAttribute('d', d);
                } else if (tag === 'circle') {
                    el.setAttribute('cx', round(mapX(attrs.cx)));
                    el.setAttribute('cy', round(mapY(attrs.cy)));
                } else if (tag === 'text') {
                    const half = lengths.get(el) / 2;
                    const x = attrs['text-anchor'] === 'end'
                        ? axisWidth
                        : Math.min(width - half - 1, Math.max(half + 1, mapX(attrs.x)));
                    el.setAttribute('x', round(x));
                    el.setAttribute('y', round(mapY(attrs.y)));
                }
            });

            if (xLabels.length > 2) {
                const bounds = (item) => {
                    const x = Number(item.el.getAttribute('x'));
                    const half = lengths.get(item.el) / 2;
                    return [x - half, x + half];
                };
                const last = bounds(xLabels[xLabels.length - 1]);
                let previousEnd = bounds(xLabels[0])[1];
                xLabels.slice(1, -1).forEach((item) => {
                    const [start, end] = bounds(item);
                    if (start < previousEnd + 8 || end > last[0] - 8) {
                        item.el.style.display = 'none';
                    } else {
                        previousEnd = end;
                    }
                });
            }
        };
        render(true);
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(() => render());
            observer.observe(chart);
            observer.observe(svg);
        } else {
            window.addEventListener('resize', () => render());
        }
        document.fonts?.ready.then(() => render(true));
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

    const themePref = () => {
        if (window.shoppaneThemes) return window.shoppaneThemes.preference();
        try { return localStorage.getItem('shoppane-theme') || 'light'; } catch (e) { return 'light'; }
    };
    const applyTheme = (pref) => {
        const dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        document.documentElement.dataset.themePref = pref;
        if (window.shoppaneThemes) window.shoppaneThemes.apply(pref);
        document.querySelectorAll('[data-theme-check]').forEach((mark) => {
            mark.hidden = mark.dataset.themeCheck !== pref;
        });
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            const label = dark ? 'Switch to light mode' : 'Switch to dark mode';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
        });
    };
    applyTheme(themePref());
    document.querySelectorAll('[data-theme-set]').forEach((button) => {
        button.addEventListener('click', () => {
            localStorage.setItem('shoppane-theme', button.dataset.themeSet);
            applyTheme(button.dataset.themeSet);
            if (document.body.dataset.themeUrl) {
                postForm(document.body.dataset.themeUrl, { theme: button.dataset.themeSet }).catch(() => {});
            }
        });
    });
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            let next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            if (window.shoppaneThemes) {
                if (next === 'dark') {
                    localStorage.setItem('shoppane-theme-before-dark', themePref());
                } else {
                    const previous = localStorage.getItem('shoppane-theme-before-dark');
                    next = ['light', 'lavender', 'monochrome'].includes(previous) ? previous : window.shoppaneThemes.default;
                }
            }
            localStorage.setItem('shoppane-theme', next);
            applyTheme(next);
            if (document.body.dataset.themeUrl) {
                postForm(document.body.dataset.themeUrl, { theme: next }).catch(() => {});
            }
        });
    });
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (themePref() === 'system') applyTheme('system');
    });

    const lockEl = document.getElementById('till-lock');
    const setLocked = (locked) => {
        if (!lockEl) return;
        lockEl.hidden = !locked;
        sessionStorage.setItem('shoppane-till-locked', locked ? '1' : '0');
    };
    if (sessionStorage.getItem('shoppane-till-locked') === '1') setLocked(true);
    document.querySelectorAll('[data-lock-till]').forEach((button) => {
        button.addEventListener('click', () => {
            closePops();
            setLocked(true);
        });
    });
    const csrf = document.body.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '';
    const postForm = (url, fields) => {
        const data = new FormData();
        data.append('_csrf', csrf);
        Object.entries(fields || {}).forEach(([key, value]) => data.append(key, value));
        return fetch(url, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then((res) => res.json());
    };
    const unlockButton = document.querySelector('[data-unlock-till]');
    const unlockInput = document.querySelector('[data-unlock-pin]');
    const redirectLockedAccount = (payload) => {
        if (!payload || !payload.locked || !payload.redirect) return false;
        sessionStorage.removeItem('shoppane-till-locked');
        window.location.href = payload.redirect;
        return true;
    };
    if (unlockInput && !unlockInput.hasAttribute('data-unlock-password')) {
        unlockInput.addEventListener('input', () => {
            unlockInput.value = unlockInput.value.replace(/[^0-9]/g, '').slice(0, 4);
        });
    }
    unlockInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            unlockButton?.click();
        }
    });
    unlockButton?.addEventListener('click', () => {
        if (unlockButton.disabled) return;
        const hasPin = document.body.dataset.hasPin === '1';
        const pin = unlockInput?.value || '';
        const error = document.querySelector('[data-unlock-error]');
        if (!hasPin) {
            setLocked(false);
            return;
        }
        const showError = (message) => {
            if (error) {
                error.hidden = false;
                error.textContent = message;
            }
        };
        if (!unlockInput?.hasAttribute('data-unlock-password') && !/^[0-9]{4}$/.test(pin)) {
            showError('Enter your 4-digit PIN.');
            return;
        }
        unlockButton.disabled = true;
        postForm(document.body.dataset.unlockUrl, { pin }).then((payload) => {
            if (redirectLockedAccount(payload)) return;
            if (!payload.ok) throw new Error(payload.error || 'That PIN did not match.');
            if (error) error.hidden = true;
            if (unlockInput) unlockInput.value = '';
            setLocked(false);
            if (payload.redirect) window.location.href = payload.redirect;
        }).catch((err) => {
            if (unlockInput) unlockInput.value = '';
            showError(err.message);
        }).finally(() => {
            unlockButton.disabled = false;
        });
    });
    let lockPref = document.body.dataset.autoLock || '5';
    {
        let idle;
        const arm = () => {
            clearTimeout(idle);
            if (lockPref !== 'never') {
                idle = setTimeout(() => setLocked(true), Number(lockPref) * 60 * 1000);
            }
        };
        ['click', 'keydown', 'mousemove', 'touchstart'].forEach((eventName) => {
            document.addEventListener(eventName, arm, { passive: true });
        });
        window.addEventListener('shoppane:autolock', (event) => {
            lockPref = String(event.detail || '5');
            arm();
        });
        arm();
    }
    if (document.body.dataset.heartbeatUrl) {
        setInterval(() => {
            postForm(document.body.dataset.heartbeatUrl, {}).then(redirectLockedAccount).catch(() => {});
        }, 60000);
    }

    const shortcuts = document.getElementById('admin-shortcuts');
    const shifts = document.getElementById('admin-shifts');
    const cashOut = document.getElementById('admin-cash-out');
    document.querySelectorAll('[data-open-shortcuts]').forEach((button) => {
        button.addEventListener('click', () => {
            closePops();
            if (shortcuts) shortcuts.hidden = false;
        });
    });
    document.querySelector('[data-close-shortcuts]')?.addEventListener('click', () => { if (shortcuts) shortcuts.hidden = true; });
    document.querySelectorAll('[data-open-shifts]').forEach((button) => {
        button.addEventListener('click', () => {
            closePops();
            if (shifts) shifts.hidden = false;
        });
    });
    document.querySelector('[data-close-shifts]')?.addEventListener('click', () => { if (shifts) shifts.hidden = true; });
    document.querySelector('[data-cash-out]')?.addEventListener('click', () => {
        closePops();
        if (cashOut) cashOut.hidden = false;
    });
    document.querySelector('[data-close-cash-out]')?.addEventListener('click', () => { if (cashOut) cashOut.hidden = true; });
    document.querySelector('[data-new-member]')?.addEventListener('click', (event) => {
        if (typeof window.shoppaneOpenMemberPicker === 'function') {
            event.preventDefault();
            closePops();
            window.shoppaneOpenMemberPicker();
        }
    });
    const topBar = document.querySelector('.admin-top');
    if (topBar) {
        const syncScroll = () => topBar.classList.toggle('is-scrolled', window.scrollY > 4);
        syncScroll();
        window.addEventListener('scroll', syncScroll, { passive: true });
    }

    const drawer = document.getElementById('pos-close-modal');
    const openDrawer = (event) => {
        if (!drawer) return;
        event.preventDefault();
        closePops();
        drawer.hidden = false;
        drawer.querySelector('input[name="closing_cash"]')?.focus();
    };
    document.querySelector('[data-count-drawer]')?.addEventListener('click', openDrawer);
    document.querySelectorAll('[data-count-drawer-open]').forEach((el) => {
        el.addEventListener('click', openDrawer);
        el.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') openDrawer(event);
        });
    });
    document.querySelector('[data-close-drawer]')?.addEventListener('click', () => { if (drawer) drawer.hidden = true; });
    const newProductModal = document.getElementById('catalogue-new-modal');
    const countModal = document.getElementById('catalogue-count-modal');
    document.querySelectorAll('[data-new-product-open]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!newProductModal) return;
            newProductModal.hidden = false;
            newProductModal.querySelector('input[name="name"]')?.focus();
        });
    });
    document.querySelectorAll('[data-new-product-close]').forEach((button) => {
        button.addEventListener('click', () => { if (newProductModal) newProductModal.hidden = true; });
    });
    document.querySelectorAll('[data-count-stock]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!countModal) return;
            countModal.hidden = false;
            const id = countModal.querySelector('[data-count-id]');
            const input = countModal.querySelector('[data-count-input]');
            const title = countModal.querySelector('[data-count-title]');
            if (id) id.value = button.dataset.countStock || '';
            if (input) input.value = button.dataset.countStockValue || '0';
            if (title) title.textContent = button.dataset.countName || 'Update the units on the shelf.';
            input?.focus();
        });
    });
    document.querySelectorAll('[data-count-close]').forEach((button) => {
        button.addEventListener('click', () => { if (countModal) countModal.hidden = true; });
    });
    document.querySelector('[data-insight-search]')?.addEventListener('input', (event) => {
        const q = event.target.value.trim().toLowerCase();
        document.querySelectorAll('[data-insight-table] tbody tr[data-search]').forEach((row) => {
            row.hidden = q !== '' && !(row.dataset.search || '').includes(q);
        });
    });
    document.querySelectorAll('[data-cat-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            const name = button.dataset.catFilter;
            const active = button.classList.contains('is-active');
            document.querySelectorAll('[data-cat-filter]').forEach((el) => el.classList.toggle('is-active', !active && el.dataset.catFilter === name));
            const legend = document.querySelector('.insight-legend .is-now')?.parentElement;
            if (legend) legend.lastChild.textContent = active ? ' All categories' : ' ' + name;
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (newProductModal) newProductModal.hidden = true;
            if (countModal) countModal.hidden = true;
        }
    });

    document.addEventListener('keydown', (event) => {
        const tag = (event.target && event.target.tagName) || '';
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;
        if (event.key === 'n' || event.key === 'N') {
            const sale = document.querySelector('.new-menu a[href*="admin/pos"]');
            if (sale) window.location.href = sale.href;
        }
        if (event.key === '/') {
            const search = document.querySelector('.admin-search input');
            if (search) {
                event.preventDefault();
                search.focus();
            }
        }
    });

    const moneyFmt = (n) => {
        const symbol = document.querySelector('#pos-app')?.dataset.currency || 'MK';
        return symbol + ' ' + Number(n || 0).toLocaleString('en');
    };
    const denomForm = document.querySelector('[data-denom-form]');
    const refreshDenom = () => {
        if (!denomForm) return;
        let counted = 0;
        const currency = denomForm.dataset.currency || 'MK';
        const format = (n) => currency + ' ' + Number(n || 0).toLocaleString('en');
        denomForm.querySelectorAll('[data-denom]').forEach((input) => {
            const denom = input.dataset.denom;
            const qty = Math.max(0, Math.floor(Number(input.value || 0)));
            const subtotal = Number(denom) * qty;
            counted += subtotal;
            const qtyEl = denomForm.querySelector(`[data-denom-qty="${denom}"]`);
            const totalEl = denomForm.querySelector(`[data-denom-total="${denom}"]`);
            if (qtyEl) qtyEl.textContent = String(qty);
            if (totalEl) totalEl.textContent = format(subtotal);
        });
        const expected = Number(denomForm.dataset.expected || 0);
        const variance = counted - expected;
        const countedEl = denomForm.querySelector('[data-counted]');
        const varianceEl = denomForm.querySelector('[data-variance]');
        if (countedEl) countedEl.textContent = format(counted);
        if (varianceEl) {
            varianceEl.textContent = counted === 0 ? '—' : (variance < 0 ? '−' : variance > 0 ? '+' : '') + format(Math.abs(variance));
            varianceEl.classList.toggle('po-negative', counted > 0 && variance !== 0);
            varianceEl.classList.toggle('po-positive', counted > 0 && variance === 0);
        }
        const scaleEl = denomForm.querySelector('[data-variance-scale]');
        const marker = denomForm.querySelector('[data-variance-marker]');
        if (scaleEl && marker) {
            const scale = Number(scaleEl.dataset.varianceScale) || 1;
            marker.style.left = Math.max(0, Math.min(100, 50 + variance / scale * 50)) + '%';
            marker.hidden = counted === 0;
        }
    };
    denomForm?.addEventListener('click', (event) => {
        const step = event.target.closest('[data-denom-step]');
        if (!step) return;
        const input = step.parentElement?.querySelector('[data-denom]');
        if (!input) return;
        input.value = String(Math.max(0, Math.floor(Number(input.value || 0)) + Number(step.dataset.denomStep)));
        refreshDenom();
    });
    document.querySelector('[data-denom-clear]')?.addEventListener('click', () => {
        denomForm?.querySelectorAll('[data-denom]').forEach((input) => { input.value = '0'; });
        refreshDenom();
    });
    denomForm?.addEventListener('input', refreshDenom);
    refreshDenom();

    const payModal = document.getElementById('pay-move-modal');
    const setPayDirection = (dir) => {
        if (!payModal) return;
        dir = dir === 'out' ? 'out' : 'in';
        payModal.querySelector('[data-pay-direction]').value = dir;
        payModal.querySelectorAll('[data-direction-choice]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.directionChoice === dir));
        });
        const submit = payModal.querySelector('[data-pay-submit]');
        if (submit) submit.textContent = dir === 'out' ? 'Pay out' : 'Pay in';
        const method = payModal.querySelector('[data-cash-method]');
        if (method) {
            if (dir === 'in') method.value = 'cash';
            method.disabled = dir === 'in';
        }
        const note = payModal.querySelector('[name="note"]');
        if (note) note.placeholder = dir === 'in' ? 'e.g. Change from the bank' : 'e.g. Window cleaner';
        payModal._updateFormPage?.();
    };
    document.querySelectorAll('[data-pay-open]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!payModal) return;
            setPayDirection(button.dataset.payOpen);
            payModal.hidden = false;
        });
    });
    payModal?.querySelectorAll('[data-direction-choice]').forEach((button) => {
        button.addEventListener('click', () => setPayDirection(button.dataset.directionChoice));
    });
    setPayDirection('in');

    document.querySelectorAll('[data-cash-category]').forEach((select) => {
        const form = select.closest('form');
        const field = form?.querySelector('[data-new-cash-category]');
        const input = field?.querySelector('input');
        const sync = () => {
            if (!field || !input) return;
            const adding = select.value === 'new';
            field.hidden = !adding;
            input.required = adding;
            input.disabled = !adding;
        };
        select.addEventListener('change', () => {
            sync();
            if (select.value === 'new') input?.focus();
        });
        form?.addEventListener('reset', () => setTimeout(sync, 0));
        sync();
    });
    const categoryModal = document.getElementById('cash-category-modal');
    document.querySelector('[data-category-open]')?.addEventListener('click', () => { if (categoryModal) categoryModal.hidden = false; });
    document.querySelector('[data-category-close]')?.addEventListener('click', () => { if (categoryModal) categoryModal.hidden = true; });

    document.querySelector('[data-pay-close]')?.addEventListener('click', () => { if (payModal) payModal.hidden = true; });
    const depositModal = document.getElementById('deposit-modal');
    document.querySelector('[data-deposit-open]')?.addEventListener('click', () => { if (depositModal) depositModal.hidden = false; });
    document.querySelector('[data-deposit-close]')?.addEventListener('click', () => { if (depositModal) depositModal.hidden = true; });
    const payoutModals = [...document.querySelectorAll('.po-modal')];
    payoutModals.forEach((modal) => {
        let previousFocus = null;
        let wasOpen = false;
        const focusable = () => [...modal.querySelectorAll('button, input, select, textarea, a[href]')]
            .filter((el) => !el.disabled && el.type !== 'hidden' && el.getClientRects().length > 0);
        const close = () => { modal.hidden = true; };
        document.body.append(modal);

        modal.querySelectorAll('[data-po-close]').forEach((button) => button.addEventListener('click', close));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) close();
        });
        new MutationObserver(() => {
            const open = !modal.hidden;
            if (open === wasOpen) return;
            wasOpen = open;
            document.body.classList.toggle('po-modal-open', payoutModals.some((item) => !item.hidden));
            if (open) {
                previousFocus = document.activeElement;
                const first = modal.querySelector('input:not([type="hidden"]):not([disabled])');
                (first || focusable()[0])?.focus({ preventScroll: true });
            } else if (previousFocus && document.contains(previousFocus)) {
                previousFocus.focus({ preventScroll: true });
            }
        }).observe(modal, { attributes: true, attributeFilter: ['hidden'] });

        document.addEventListener('keydown', (event) => {
            if (modal.hidden) return;
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            } else if (event.key === 'Tab') {
                const items = focusable();
                if (!items.length) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    });

    const memberModal = document.getElementById('member-modal');
    document.querySelector('[data-member-open]')?.addEventListener('click', () => { if (memberModal) memberModal.hidden = false; });
    document.querySelector('[data-member-close]')?.addEventListener('click', () => { if (memberModal) memberModal.hidden = true; });
    const exportModal = document.getElementById('export-modal');
    document.querySelector('[data-export-open]')?.addEventListener('click', () => { if (exportModal) exportModal.hidden = false; });
    document.querySelector('[data-export-close]')?.addEventListener('click', () => { if (exportModal) exportModal.hidden = true; });
    const securityPage = document.querySelector('.security-page');
    const securityToast = document.querySelector('[data-security-toast]');
    let securityToastTimer;
    const notifySecurity = (message, error = false) => {
        if (window.shoppaneToast) {
            // Successful requests already display the server's action toast.
            if (error || !document.getElementById('action-toasts')?.children.length) {
                window.shoppaneToast(message, {error});
            }
            return;
        }
        if (!securityToast) return;
        clearTimeout(securityToastTimer);
        securityToast.textContent = message;
        securityToast.classList.toggle('is-error', error);
        securityToast.hidden = false;
        securityToastTimer = setTimeout(() => { securityToast.hidden = true; }, error ? 5000 : 2200);
    };
    const sendSecurity = async (form, data) => {
        const response = await fetch(form.action, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        let result = null;
        try { result = await response.json(); } catch (e) {}
        if (!response.ok || !result || !result.ok) {
            throw new Error(result?.error || 'Could not save the change. Please try again.');
        }
        return result;
    };

    document.querySelectorAll('[data-role-select]').forEach((select) => {
        let previous = select.value;
        select.addEventListener('change', async () => {
            const form = select.closest('[data-role-form]');
            if (!form) return;
            const data = new FormData(form);
            select.disabled = true;
            try {
                await sendSecurity(form, data);
                previous = select.value;
                // Reload to keep role summaries and permission counts consistent.
                window.location.reload();
            } catch (error) {
                select.value = previous;
                notifySecurity(error.message || 'Could not save the role.', true);
                select.disabled = false;
            }
        });
    });

    if (securityPage) {
        const searchForm = securityPage.querySelector('.security-search');
        const search = searchForm?.querySelector('input[name="q"]');
        const filters = [...securityPage.querySelectorAll('[data-staff-filter]')];
        let activeFilter = '';
        const selectedEmployee = securityPage.querySelector('[data-access-employee]')?.value || '';
        const selectedRole = securityPage.querySelector('[data-access-role]')?.value || '';
        const filterStaff = () => {
            const query = (search?.value || '').trim().toLowerCase();
            let visible = 0;
            securityPage.querySelectorAll('[data-staff-row]').forEach((row) => {
                const matchesPerson = selectedEmployee
                    ? row.dataset.personId === selectedEmployee
                    : (!selectedRole || row.dataset.role === selectedRole);
                const show = matchesPerson && (!activeFilter || row.dataset.role === activeFilter) && (!query || row.dataset.search.includes(query));
                row.hidden = !show;
                if (show) visible++;
            });
            const empty = securityPage.querySelector('[data-staff-empty]');
            if (empty) empty.hidden = visible !== 0;
        };
        filters.forEach((button) => {
            button.addEventListener('click', () => {
                activeFilter = button.dataset.staffFilter;
                filters.forEach((item) => {
                    item.classList.toggle('is-active', item === button);
                    item.setAttribute('aria-pressed', String(item === button));
                });
                filterStaff();
            });
        });
        search?.addEventListener('input', filterStaff);
        searchForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            filterStaff();
        });
        if (search) filterStaff();

        const permissionForm = securityPage.querySelector('[data-permission-form]');
        let permissionQueue = Promise.resolve();
        permissionForm?.querySelectorAll('[data-permission]').forEach((check) => {
            check.addEventListener('change', () => {
                const enabled = check.checked;
                check.disabled = true;
                permissionQueue = permissionQueue.then(async () => {
                    const data = new FormData();
                    const csrf = permissionForm.querySelector('input[name="_csrf"]');
                    data.append('_csrf', csrf.value);
                    data.append('role', check.dataset.permissionRole);
                    data.append('permission', check.dataset.permission);
                    data.append('enabled', enabled ? '1' : '0');
                    try {
                        await sendSecurity(permissionForm, data);
                        const overview = [...securityPage.querySelectorAll('[data-overview-role]')].find((card) => card.dataset.overviewRole === check.dataset.permissionRole);
                        if (overview) {
                            overview.querySelectorAll('[data-overview-permission]').forEach((item) => {
                                if (item.dataset.overviewPermission === check.dataset.permission) item.hidden = !enabled;
                            });
                            overview.querySelectorAll('[data-overview-denied]').forEach((item) => {
                                if (item.dataset.overviewDenied === check.dataset.permission) item.hidden = enabled;
                            });
                            const empty = overview.querySelector('[data-overview-empty]');
                            if (empty) empty.hidden = [...overview.querySelectorAll('[data-overview-permission]')].some((item) => !item.hidden);
                        }
                        notifySecurity('Permissions saved.');
                    } catch (error) {
                        check.checked = !enabled;
                        notifySecurity(error.message || 'Could not save the permissions.', true);
                    } finally {
                        check.disabled = false;
                    }
                });
            });
        });
    }

    const accessFilter = document.querySelector('[data-access-filter]');
    if (accessFilter) {
        const employeeSelect = accessFilter.querySelector('[data-access-employee]');
        const roleSelect = accessFilter.querySelector('[data-access-role]');
        const searchInput = accessFilter.querySelector('[data-access-search]');
        const matches = document.querySelector('[data-access-matches]');
        const options = [...employeeSelect.options].filter((option) => option.value);
        const originalEmployee = employeeSelect.value;
        const submitFilter = () => {
            const target = new URL(accessFilter.action, window.location.href);
            const params = new URLSearchParams({ tab: 'staff' });
            if (employeeSelect.value) params.set('employee', employeeSelect.value);
            if (roleSelect.value) params.set('role', roleSelect.value);
            target.search = params.toString();
            target.hash = 'staff-roles';
            window.location.href = target.toString();
        };
        employeeSelect.addEventListener('change', () => {
            // Selecting a person shows that person's current role.
            if (employeeSelect.value) roleSelect.value = '';
            submitFilter();
        });
        roleSelect.addEventListener('change', () => {
            employeeSelect.value = '';
            submitFilter();
        });
        accessFilter.addEventListener('submit', (event) => {
            event.preventDefault();
            const query = searchInput.value.trim().toLowerCase();
            if (query && employeeSelect.value === originalEmployee) {
                const found = options.filter((option) => option.dataset.search.includes(query));
                if (found.length === 1) {
                    employeeSelect.value = found[0].value;
                    roleSelect.value = '';
                } else {
                    return;
                }
            }
            submitFilter();
        });
        searchInput.addEventListener('input', () => {
            const query = searchInput.value.trim().toLowerCase();
            matches.replaceChildren();
            matches.hidden = !query;
            options.forEach((option) => {
                const found = !query || option.dataset.search.includes(query);
                option.hidden = !found;
                option.disabled = !found;
                if (query && found) {
                    const link = document.createElement('a');
                    const target = new URL(accessFilter.action, window.location.href);
                    target.search = new URLSearchParams({ tab: 'staff', employee: option.value }).toString();
                    target.hash = 'staff-roles';
                    link.href = target.toString();
                    link.textContent = option.textContent.trim();
                    matches.appendChild(link);
                }
            });
            if (query && !matches.children.length) {
                const empty = document.createElement('span');
                empty.textContent = 'No employees or staff match your search.';
                matches.appendChild(empty);
            }
        });
    }

    const personAccess = document.querySelector('[data-person-access]');
    if (personAccess) {
        const role = personAccess.querySelector('[data-person-role]');
        const initialRole = role.value;
        const checks = [...personAccess.querySelectorAll('input[type="checkbox"][name="permissions[]"]')];
        const initial = checks.map((check) => check.checked);
        const presets = window.SECURITY_ROLE_PRESETS || {};
        role.addEventListener('change', () => {
            checks.forEach((check, index) => {
                if (check.dataset.locked === '1') return;
                check.checked = role.value === initialRole
                    ? initial[index]
                    : (role.value === 'custom' ? initial[index] : (presets[role.value]?.permissions || []).includes(check.value));
            });
            const description = personAccess.querySelector('[data-person-role-description]');
            if (description) description.textContent = presets[role.value]?.description || 'Access saved for this employee';
        });
    }

    const receiptForm = document.querySelector('[data-receipt-form]');
    const syncReceipt = () => {
        if (!receiptForm) return;
        const logo = document.querySelector('[data-preview-logo]');
        const points = document.querySelector('[data-preview-points]');
        const staff = document.querySelector('[data-preview-staff]');
        const footer = document.querySelector('[data-preview-footer]');
        const count = document.querySelector('[data-footer-count]');
        if (logo) logo.hidden = !receiptForm.querySelector('[data-receipt-logo]')?.checked;
        if (points) points.hidden = !receiptForm.querySelector('[data-receipt-points]')?.checked;
        if (staff) staff.hidden = !receiptForm.querySelector('[data-receipt-staff]')?.checked;
        const line = receiptForm.querySelector('[data-receipt-footer]')?.value || '';
        if (footer) footer.textContent = line || 'Thank you for shopping with us.';
        if (count) count.textContent = String(line.length);
    };
    receiptForm?.addEventListener('input', syncReceipt);
    receiptForm?.addEventListener('change', syncReceipt);

    document.querySelector('[data-help-body]')?.addEventListener('input', (event) => {
        const count = document.querySelector('[data-help-count]');
        if (count) count.textContent = String(event.target.value.length);
    });

    const paletteForm = document.querySelector('[data-palette-form]');
    const palettePreview = document.querySelector('[data-palette-preview]');
    if (paletteForm && palettePreview) {
        const fields = ['primary', 'secondary', 'accent', 'background', 'surface'];
        const normalizeHex = (value) => {
            let hex = String(value || '').trim().toLowerCase();
            if (hex && hex[0] !== '#') hex = '#' + hex;
            return /^#[0-9a-f]{6}$/.test(hex) ? hex : '';
        };
        const rgb = (hex) => [
            parseInt(hex.slice(1, 3), 16),
            parseInt(hex.slice(3, 5), 16),
            parseInt(hex.slice(5, 7), 16),
        ];
        const toHex = (r, g, b) => '#' + [r, g, b].map((n) => Math.max(0, Math.min(255, Math.round(n))).toString(16).padStart(2, '0')).join('');
        const mix = (from, to, weight) => {
            const a = rgb(from);
            const b = rgb(to);
            return toHex(a[0] + (b[0] - a[0]) * weight, a[1] + (b[1] - a[1]) * weight, a[2] + (b[2] - a[2]) * weight);
        };
        const luminance = (hex) => {
            const channels = rgb(hex).map((channel) => {
                const value = channel / 255;
                return value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
            });
            return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
        };
        const contrast = (a, b) => {
            const l1 = luminance(a);
            const l2 = luminance(b);
            return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
        };
        const onColor = (background) => contrast('#ffffff', background) >= contrast('#1d1a17', background) ? '#ffffff' : '#1d1a17';
        const readableInk = (background, surface) => {
            if (background === '#efedf8' && surface === '#fbf8ff') return '#25283d';
            if (background === '#f5f5f5' && surface === '#ffffff') return '#000000';
            const candidates = ['#2a241c', '#1d1a17', '#f4efe8', '#ffffff'];
            let best = candidates[0];
            let bestScore = 0;
            candidates.forEach((candidate) => {
                const score = Math.min(contrast(candidate, background), contrast(candidate, surface));
                if (score > bestScore) {
                    bestScore = score;
                    best = candidate;
                }
            });
            return best;
        };
        const currentPalette = () => {
            const palette = {};
            fields.forEach((field) => {
                palette[field] = normalizeHex(paletteForm.querySelector('[data-palette-hex="' + field + '"]')?.value);
            });
            return palette;
        };
        const applyPreview = () => {
            const palette = currentPalette();
            if (fields.some((field) => !palette[field])) return;
            const ink = readableInk(palette.background, palette.surface);
            const tokens = {
                primary: palette.primary,
                'primary-soft': mix(palette.primary, palette.surface, 0.82),
                'primary-ink': mix(palette.primary, ink, 0.28),
                'on-primary': onColor(palette.primary),
                secondary: palette.secondary,
                'on-secondary': onColor(palette.secondary),
                accent: palette.accent,
                'on-accent': onColor(palette.accent),
                background: palette.background,
                surface: palette.surface,
                ink,
                muted: mix(ink, palette.background, 0.42),
                line: mix(ink, palette.surface, 0.86),
                sidebar: mix(palette.background, palette.surface, 0.45),
            };
            Object.entries(tokens).forEach(([name, value]) => {
                palettePreview.style.setProperty('--preview-' + name, value);
            });
            const warning = paletteForm.querySelector('[data-palette-warning]');
            if (!warning) return;
            const messages = [];
            if (contrast(ink, palette.background) < 4.5) messages.push('Text may be hard to read on the background color.');
            if (contrast(ink, palette.surface) < 4.5) messages.push('Text may be hard to read on the surface color.');
            warning.hidden = messages.length === 0;
            warning.textContent = messages.join(' ');
        };
        const setField = (field, value) => {
            const hex = normalizeHex(value);
            const picker = paletteForm.querySelector('[data-palette-picker="' + field + '"]');
            const input = paletteForm.querySelector('[data-palette-hex="' + field + '"]');
            if (!hex || !picker || !input) return false;
            picker.value = hex;
            input.value = hex;
            return true;
        };
        paletteForm.querySelectorAll('[data-palette-picker]').forEach((picker) => {
            picker.addEventListener('input', () => {
                setField(picker.dataset.palettePicker, picker.value);
                applyPreview();
            });
        });
        paletteForm.querySelectorAll('[data-palette-hex]').forEach((input) => {
            input.addEventListener('input', () => {
                const hex = normalizeHex(input.value);
                if (!hex) return;
                const picker = paletteForm.querySelector('[data-palette-picker="' + input.dataset.paletteHex + '"]');
                if (picker) picker.value = hex;
                applyPreview();
            });
            input.addEventListener('blur', () => {
                const hex = normalizeHex(input.value);
                if (hex) input.value = hex;
            });
        });
        const selectPaletteMode = (mode) => {
            try {
                localStorage.setItem('shoppane-theme', mode);
                localStorage.removeItem('shoppane-theme-before-dark');
            } catch (e) {}
        };
        paletteForm.addEventListener('submit', () => {
            const colors = currentPalette();
            const presets = [...paletteForm.querySelectorAll('[data-palette-preset]')];
            const matching = presets.find((button) => {
                if (!['lavender', 'monochrome'].includes(button.dataset.palettePreset)) return false;
                try {
                    const preset = JSON.parse(button.dataset.paletteColors || '{}');
                    return fields.every((field) => preset[field] === colors[field]);
                } catch (e) { return false; }
            });
            selectPaletteMode(matching ? matching.dataset.palettePreset : 'light');
        });
        document.querySelector('.palette-reset')?.addEventListener('submit', () => selectPaletteMode('monochrome'));
        paletteForm.querySelectorAll('[data-palette-preset]').forEach((button) => {
            button.addEventListener('click', () => {
                let colors = {};
                try { colors = JSON.parse(button.dataset.paletteColors || '{}'); } catch (e) { colors = {}; }
                fields.forEach((field) => setField(field, colors[field]));
                applyPreview();
            });
        });
        applyPreview();
    }
    // Security devices and activity
    const devicesSection = document.querySelector('[data-devices]');
    const reportBattery = async () => {
        if (!navigator.getBattery || !document.body.dataset.heartbeatUrl) return;
        try {
            const battery = await navigator.getBattery();
            const send = () => postForm(document.body.dataset.heartbeatUrl, { battery: String(Math.round(battery.level * 100)) }).catch(() => {});
            await send();
            battery.addEventListener('levelchange', send);
        } catch (e) {}
    };
    reportBattery();

    if (devicesSection) {
        const cards = [...devicesSection.querySelectorAll('[data-device-card]')];
        const filters = [...devicesSection.querySelectorAll('[data-device-filter]')];
        let filter = 'all';
        const applyDeviceFilter = () => {
            let visible = 0;
            cards.forEach((card) => {
                const show = filter === 'all'
                    || (filter === 'online' && card.dataset.online === '1')
                    || (filter === 'offline' && card.dataset.online !== '1' && card.dataset.pending !== '1' && card.dataset.peripheral !== '1')
                    || (filter === 'low' && card.dataset.low === '1');
                card.hidden = !show;
                if (show) visible++;
            });
            const empty = devicesSection.querySelector('[data-devices-empty]');
            empty.hidden = visible > 0;
            empty.textContent = cards.length ? 'No devices match this filter.' : 'No devices registered yet.';
        };
        filters.forEach((button) => button.addEventListener('click', () => {
            filter = button.dataset.deviceFilter;
            filters.forEach((item) => {
                item.classList.toggle('is-active', item === button);
                item.setAttribute('aria-pressed', String(item === button));
            });
            applyDeviceFilter();
        }));

        const refreshDevices = async () => {
            const response = await fetch(devicesSection.dataset.statusUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (!response.ok) throw new Error('Could not check devices.');
            const result = await response.json();
            if (!result.ok) throw new Error('Could not check devices.');
            const byId = new Map(result.devices.map((device) => [String(device.id), device]));
            const connectionChanged = cards.some((card) => {
                const device = byId.get(card.dataset.deviceCard);
                return device && card.dataset.pending === '1' && !device.pending;
            });
            const formOpen = [...document.querySelectorAll('#device-add-modal, #device-rename-modal')].some((page) => !page.hidden);
            if (connectionChanged && !formOpen) {
                window.location.reload();
                return byId;
            }
            cards.forEach((card) => {
                const device = byId.get(card.dataset.deviceCard);
                if (!device) return;
                card.dataset.online = device.online ? '1' : '0';
                card.dataset.low = device.battery !== null && device.battery < 20 ? '1' : '0';
                card.classList.toggle('is-online', device.online);
                card.classList.toggle('is-offline', !device.online);
                card.querySelector('[data-device-status]').textContent = device.peripheral ? 'Registered' : (device.pending ? 'Waiting' : (device.online ? 'Online' : 'Offline'));
                card.querySelector('[data-device-seen]').textContent = device.seen;
                card.querySelector('[data-device-offline]').hidden = device.online || !!device.peripheral;
                card.querySelector('[data-device-offline-text]').textContent = device.pending ? 'Waiting for this device to connect.' : 'Offline since ' + device.seen;
                const reconnect = card.querySelector('.device-reconnect');
                if (reconnect) {
                    const target = reconnect.closest('form') || reconnect;
                    target.hidden = device.online;
                }
                const batteryBox = card.querySelector('.device-battery-value');
                batteryBox.replaceChildren();
                const value = document.createElement('strong');
                if (device.battery !== null) {
                    const track = document.createElement('span');
                    track.className = 'device-battery-track';
                    const bar = document.createElement('i');
                    bar.style.width = device.battery + '%';
                    bar.classList.toggle('is-low', device.battery < 20);
                    track.appendChild(bar);
                    batteryBox.appendChild(track);
                    value.textContent = device.battery + '%';
                } else {
                    value.textContent = device.battery_note || 'Not reported';
                }
                batteryBox.appendChild(value);
            });
            const online = result.devices.filter((d) => d.online).length;
            const counts = {
                all: result.devices.length,
                online,
                offline: result.devices.filter((d) => !d.online && !d.pending && !d.peripheral).length,
                low: result.devices.filter((d) => d.battery !== null && d.battery < 20).length,
            };
            Object.entries(counts).forEach(([key, count]) => {
                devicesSection.querySelector('[data-device-count="' + key + '"]').textContent = String(count);
            });
            devicesSection.querySelector('[data-devices-checked]').textContent = online + ' of ' + result.devices.length + ' answering · checked ' + result.checked;
            applyDeviceFilter();
            return byId;
        };

        devicesSection.querySelectorAll('[data-device-ping]').forEach((button) => {
            button.addEventListener('click', async () => {
                const card = button.closest('[data-device-card]');
                const message = card.querySelector('[data-device-result]');
                button.disabled = true;
                try {
                    if (card.dataset.current === '1' && document.body.dataset.heartbeatUrl) {
                        await postForm(document.body.dataset.heartbeatUrl, {});
                    }
                    const devices = await refreshDevices();
                    const device = devices.get(card.dataset.deviceCard);
                    if (!device) {
                        message.textContent = 'This device is no longer registered.';
                    } else if (device.online) {
                        message.textContent = 'Device is online and answering.';
                    } else {
                        message.textContent = 'Device is still offline. Open the shop on that device to reconnect it.';
                    }
                } catch (e) {
                    message.textContent = 'Could not check this device. Please try again.';
                } finally {
                    message.hidden = false;
                    button.disabled = false;
                }
            });
        });

        const addModal = document.getElementById('device-add-modal');
        const addButton = devicesSection.querySelector('[data-device-add-open]');
        const addForm = addModal.querySelector('form');
        const updateAddForm = () => {
            const type = addForm.elements.device_type.value;
            const peripheral = ['printer', 'scanner', 'card'].includes(type);
            addForm.querySelectorAll('[data-device-browser-field]').forEach((field) => {
                field.hidden = peripheral;
                field.style.display = peripheral ? 'none' : '';
                field.querySelectorAll('select').forEach((select) => { select.disabled = peripheral; });
            });
            const help = addForm.querySelector('[data-device-add-help]');
            if (peripheral) {
                help.textContent = 'This accessory will be saved to your device list.';
            } else if (addForm.elements.connection.value === 'current') {
                help.textContent = 'This updates the existing entry for the browser you are using now.';
            } else {
                help.textContent = 'After saving, open the connection link on the other device and sign in to this shop.';
            }
        };
        addButton.addEventListener('click', () => {
            addModal.hidden = false;
            updateAddForm();
            addForm.elements.label.focus();
        });
        addModal.querySelector('[data-device-add-close]').addEventListener('click', () => {
            addModal.hidden = true;
            addButton.focus();
        });
        addForm.addEventListener('change', updateAddForm);
        updateAddForm();
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !addModal.hidden) {
                addModal.hidden = true;
                addButton.focus();
            }
        });

        devicesSection.querySelectorAll('[data-device-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                const link = button.dataset.deviceCopy;
                const result = button.closest('.device-pairing').querySelector('[data-device-copy-result]');
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(link);
                    } else {
                        const input = document.createElement('textarea');
                        input.value = link;
                        input.style.position = 'fixed';
                        input.style.opacity = '0';
                        document.body.append(input);
                        input.select();
                        const copied = document.execCommand('copy');
                        input.remove();
                        button.focus();
                        if (!copied) throw new Error('Copy failed');
                    }
                    result.textContent = 'Connection link copied.';
                } catch (e) {
                    result.textContent = link;
                }
            });
        });

        const renameModal = document.getElementById('device-rename-modal');
        const renameForm = renameModal.querySelector('form');
        let renameTrigger = null;
        const closeRename = () => {
            renameModal.hidden = true;
            renameTrigger?.focus();
        };
        devicesSection.querySelectorAll('[data-device-rename]').forEach((button) => {
            button.addEventListener('click', () => {
                renameTrigger = button;
                renameForm.action = button.dataset.action;
                renameForm.elements.label.value = button.dataset.deviceName;
                renameModal.hidden = false;
                renameForm.elements.label.focus();
                renameForm.elements.label.select();
            });
        });
        renameModal.querySelector('[data-device-rename-close]').addEventListener('click', closeRename);
        renameModal.addEventListener('click', (event) => { if (event.target === renameModal) closeRename(); });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !renameModal.hidden) closeRename();
        });
        devicesSection.querySelectorAll('[data-device-forget]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const name = form.closest('[data-device-card]').querySelector('h2').textContent;
                if (!window.confirm('Forget ' + name + '?')) event.preventDefault();
            });
        });
        setInterval(() => { if (!document.hidden) refreshDevices().catch(() => {}); }, 60000);
    }

    // Settings
    document.querySelectorAll('[data-theme-set]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.themeSet === themePref()));
    });
    const systemThemeNote = document.querySelector('[data-system-theme]');
    const syncThemeCards = () => {
        document.querySelectorAll('[data-theme-set]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.themeSet === themePref()));
        });
        if (systemThemeNote) {
            systemThemeNote.textContent = 'The device is ' + (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') + ' right now.';
        }
    };
    syncThemeCards();
    new MutationObserver(syncThemeCards).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'data-theme-pref'] });

    const settingsForm = document.querySelector('[data-settings-form]');
    if (settingsForm) {
        const state = settingsForm.querySelector('[data-settings-state]');
        const serialize = () => JSON.stringify([...new FormData(settingsForm).entries()].map(([key, value]) => [
            key,
            value instanceof File ? (value.name ? [value.name, value.size, value.lastModified, value.type] : null) : value,
        ]));
        const logoField = settingsForm.querySelector('[data-logo-field]');
        if (logoField) {
            const input = logoField.querySelector('input[type="file"]');
            const preview = logoField.querySelector('[data-logo-preview]');
            const remove = logoField.querySelector('[data-logo-remove]');
            const removed = logoField.querySelector('[data-logo-removed]');
            const error = logoField.querySelector('[data-logo-error]');
            const originalPreview = preview.innerHTML;
            const savedUrl = logoField.dataset.logoUrl;
            let objectUrl = null;
            const showImage = (src) => {
                const img = document.createElement('img');
                img.src = src;
                img.alt = 'Store logo';
                preview.replaceChildren(img);
            };
            const showInitial = () => {
                preview.textContent = (settingsForm.elements.shop_name?.value.trim() || 'S').slice(0, 1).toUpperCase();
            };
            const clearObjectUrl = () => {
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            };
            const setError = (message) => {
                error.textContent = message;
                error.hidden = !message;
            };
            input.addEventListener('change', () => {
                clearObjectUrl();
                setError('');
                const file = input.files[0];
                if (!file) {
                    if (removed.value === '1') showInitial();
                    else preview.innerHTML = originalPreview;
                    return;
                }
                let message = '';
                if (!['image/png', 'image/jpeg', 'image/webp', 'image/gif'].includes(file.type)) {
                    message = 'Please upload a JPEG, PNG, WEBP, or GIF image.';
                } else if (file.size > 4 * 1024 * 1024) {
                    message = 'Logo is too large. Maximum size is 4 MB.';
                }
                if (message) {
                    input.value = '';
                    setError(message);
                    if (removed.value === '1') showInitial();
                    else preview.innerHTML = originalPreview;
                    return;
                }
                removed.value = '0';
                if (remove) {
                    remove.textContent = 'Remove logo';
                }
                objectUrl = URL.createObjectURL(file);
                showImage(objectUrl);
            });
            remove?.addEventListener('click', () => {
                clearObjectUrl();
                setError('');
                input.value = '';
                if (removed.value === '1') {
                    removed.value = '0';
                    showImage(savedUrl);
                    remove.textContent = 'Remove logo';
                } else {
                    removed.value = '1';
                    showInitial();
                    remove.textContent = 'Undo remove';
                }
                removed.dispatchEvent(new Event('change', { bubbles: true }));
            });
            settingsForm.addEventListener('reset', () => {
                setTimeout(() => {
                    clearObjectUrl();
                    setError('');
                    removed.value = '0';
                    preview.innerHTML = originalPreview;
                    if (remove) remove.textContent = 'Remove logo';
                }, 0);
            });
        }
        let saved = serialize();
        const syncSettings = () => {
            const alerts = [...settingsForm.querySelectorAll('[data-alert]')];
            if (settingsForm.dataset.settingsForm === 'alerts') {
                const count = alerts.filter((input) => input.checked).length;
                settingsForm.querySelector('[data-alerts-count]').textContent = String(count);
                settingsForm.querySelector('[data-alerts-all]').textContent = count === alerts.length ? 'Turn all off' : 'Turn all on';
                const digest = settingsForm.querySelector('[name="alert_digest"]');
                const digestStatus = digest?.closest('.setting-row').querySelector('.setting-row-status');
                if (digestStatus) digestStatus.textContent = digest.checked ? 'Enabled' : 'Off';
                const selected = settingsForm.querySelector('[name="auto_lock"]:checked')?.value || '5';
                settingsForm.querySelectorAll('.auto-lock-pills label').forEach((label) => {
                    label.classList.toggle('is-active', label.querySelector('input').checked);
                });
                const note = settingsForm.querySelector('[data-lock-note]');
                note.replaceChildren();
                if (selected === 'never') {
                    note.textContent = 'The till stays unlocked until you lock it yourself.';
                } else {
                    const strong = document.createElement('strong');
                    strong.textContent = selected + ' minutes';
                    note.append('After ', strong, ' idle the till asks for a 4-digit PIN.');
                }
            }
            const email = settingsForm.querySelector('[data-receipt-email]');
            if (email) {
                document.querySelector('[data-preview-email]').textContent = email.checked ? 'emailed' : 'paper';
                document.querySelector('[data-preview-email-badge]').hidden = !email.checked;
            }
        };

        if (!settingsForm.hasAttribute('data-settings-auto')) {
            const dirty = () => {
                const changed = serialize() !== saved;
                state.hidden = !changed;
                state.textContent = 'Unsaved';
            };
            settingsForm.addEventListener('input', dirty);
            settingsForm.addEventListener('change', dirty);
            settingsForm.addEventListener('reset', () => setTimeout(dirty, 0));
            settingsForm.querySelectorAll('input, select, textarea').forEach((input) => {
                input.addEventListener('invalid', () => {
                    const details = input.closest('details');
                    if (details) details.open = true;
                });
            });
        } else {
            let queue = Promise.resolve();
            let timer;
            const saveSettings = () => {
                clearTimeout(timer);
                const snapshot = serialize();
                const data = new FormData(settingsForm);
                queue = queue.then(async () => {
                    state.hidden = false;
                    state.classList.remove('is-error');
                    state.textContent = 'Saving…';
                    try {
                        const response = await fetch(settingsForm.action, {
                            method: 'POST',
                            body: data,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        const result = await response.json();
                        if (!response.ok || !result.ok) throw new Error('Save failed');
                        saved = snapshot;
                        state.textContent = serialize() === saved ? 'Saved' : 'Saving…';
                        if (settingsForm.dataset.settingsForm === 'alerts') {
                            const lock = data.get('auto_lock');
                            document.body.dataset.autoLock = lock;
                            window.dispatchEvent(new CustomEvent('shoppane:autolock', { detail: lock }));
                        }
                    } catch (e) {
                        state.classList.add('is-error');
                        state.textContent = 'Could not save. ';
                        const retry = document.createElement('button');
                        retry.type = 'button';
                        retry.className = 'settings-retry';
                        retry.textContent = 'Retry';
                        retry.addEventListener('click', saveSettings);
                        state.appendChild(retry);
                    }
                });
            };
            settingsForm.addEventListener('change', () => {
                syncSettings();
                saveSettings();
            });
            settingsForm.addEventListener('input', (event) => {
                if (event.target.matches('textarea')) {
                    clearTimeout(timer);
                    timer = setTimeout(saveSettings, 500);
                }
            });
            settingsForm.querySelector('[data-alerts-all]')?.addEventListener('click', () => {
                const alerts = [...settingsForm.querySelectorAll('[data-alert]')];
                const enable = !alerts.every((input) => input.checked);
                alerts.forEach((input) => { input.checked = enable; });
                syncSettings();
                saveSettings();
            });
            settingsForm.addEventListener('submit', (event) => {
                event.preventDefault();
                saveSettings();
            });
        }
    }

    // Full-page forms for actions outside the register ticket.
    const formPageContent = document.querySelector('.admin-content');
    if (formPageContent) {
        const formPageInfo = {
            'catalogue-new-modal': ['New product', 'Add a product to your catalogue and make it available on the register.', 'Product details', 'Catalogue'],
            'catalogue-count-modal': ['Count stock', 'Update the number of units currently on the shelf.', 'Stock count', 'Catalogue'],
            'pay-move-modal': ['Move cash', 'Logged against the current till and your name.', 'Cash movement', 'Payouts'],
            'cash-category-modal': ['Add category', 'Create a category for pay ins and pay outs.', 'Category details', 'Payouts'],
            'deposit-modal': ['New deposit', 'Record cash bagged for deposit.', 'Deposit details', 'Payouts'],
            'member-modal': ['New customer', 'Add a customer to track their purchases and points.', 'Customer details', 'Customers'],
            'export-modal': ['New export', 'Choose which shop records to export and how to download them.', 'Export options', 'Archive'],
            'device-add-modal': ['Add device', 'Register a computer, phone, tablet, or shop accessory.', 'Device details', 'Devices'],
            'device-rename-modal': ['Rename device', 'Give this device a name your team will recognize.', 'Device details', 'Devices'],
            'pos-close-modal': ['Close till', 'Count the cash in the drawer before closing this till.', 'Drawer count', 'Register'],
            'admin-cash-out': ['Pay cash out', 'Record cash taken out of the drawer.', 'Cash movement', ''],
            'admin-shortcuts': ['Keyboard shortcuts', 'Use these keys to move around the shop quickly.', 'Shortcuts', ''],
            'admin-shifts': ['Your shifts', 'See the current till session.', 'Current shift', ''],
        };
        const formPages = [...document.querySelectorAll('.admin-form-page')];
        const make = (tag, cls = '', text = '') => {
            const el = document.createElement(tag);
            if (cls) el.className = cls;
            if (text) el.textContent = text;
            return el;
        };
        let activeFormPage = null;
        let hiddenPageContent = [];
        let previousScroll = 0;
        let previousTitle = document.title;
        let previousCrumb = null;
        let baseUrl = location.href;
        const crumb = document.querySelector('.admin-crumb');

        const fieldLabel = (field) => {
            const label = field.closest('label');
            if (!label) return field.name || '';
            return [...label.childNodes].filter((n) => n.nodeType === Node.TEXT_NODE).map((n) => n.textContent).join(' ').trim()
                || field.name || '';
        };

        formPages.forEach((page, index) => {
            const info = formPageInfo[page.id] || ['Details', '', 'Details', ''];
            const oldCard = page.querySelector(':scope > .pay-card');
            if (!oldCard) return;
            const oldHead = oldCard.querySelector(':scope > .pay-head');
            const oldTitle = oldHead?.querySelector('h2');
            const oldDescription = oldHead?.querySelector('p');
            const originalClose = oldHead?.querySelector('button');

            const hero = make('header', 'board-hero');
            const heroText = make('div');
            const title = make('h1', '', oldTitle?.textContent.trim() || info[0]);
            const description = make('p', '', info[1]);
            heroText.append(title, description);
            const heroActions = make('div', 'board-hero-actions');
            const back = make('button', 'btn btn-ghost board-ghost', 'Back');
            back.type = 'button';
            heroActions.append(back);
            hero.append(heroText, heroActions);

            const form = oldCard.querySelector('form');
            const layout = form || make('div');
            layout.className = 'managed-form form-page-layout';
            const main = make('div', 'managed-form-main');
            const card = make('article', 'board-card');
            const cardHead = make('div', 'board-card-head');
            const cardHeadText = make('div');
            cardHeadText.append(make('h2', '', info[2]));
            cardHead.append(cardHeadText);
            const fields = make('div', 'managed-fields form-page-fields');
            card.append(cardHead, fields);
            main.append(card);

            const side = make('aside', 'managed-form-side');
            const preview = make('article', 'board-card discount-preview form-page-preview');
            const previewLabel = make('span', 'managed-sub', 'Preview');
            const previewTitle = make('h2');
            const previewList = make('dl', 'form-page-summary');
            preview.append(previewLabel, previewTitle, previewList);

            const actions = make('div', 'managed-form-actions');
            const cancel = make('button', 'btn btn-ghost board-ghost', form ? 'Cancel' : 'Back');
            cancel.type = 'button';
            actions.append(cancel);

            const source = form || oldCard;
            const extras = form ? [...oldCard.childNodes].filter((n) => n !== form && n !== oldHead) : [];
            const children = [...source.childNodes].filter((n) => n !== oldHead);
            const moveNode = (node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    if (node.textContent.trim()) fields.append(node);
                    return;
                }
                if (node.matches('input[type="hidden"]')) {
                    fields.prepend(node);
                } else if (node.matches('button[type="submit"], button:not([type])')) {
                    node.className = 'btn btn-terracotta';
                    actions.append(node);
                } else if (node.matches('button') && node.textContent.trim() === 'Cancel') {
                    node.remove();
                } else if (node.matches('.new-product-grid, .new-product-actions')) {
                    [...node.childNodes].forEach(moveNode);
                } else {
                    fields.append(node);
                }
            };
            extras.forEach((node) => {
                if (node.nodeType === Node.ELEMENT_NODE) {
                    node.classList.add('managed-full');
                    fields.append(node);
                }
            });
            children.forEach(moveNode);

            const controls = [...fields.querySelectorAll('input:not([type="hidden"]), select, textarea')];
            controls.forEach((control, i) => {
                const label = control.closest('label');
                if (label && (controls.length === 1 || (i === 0 && control.name === 'name'))) {
                    label.classList.add('managed-full');
                }
            });
            fields.querySelectorAll(':scope > p, :scope > ul, :scope > a').forEach((el) => el.classList.add('managed-full'));

            if (form) {
                if (!form.id) form.id = 'form-page-' + page.id;
                actions.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => button.setAttribute('form', form.id));
                side.append(preview);
            }
            side.append(actions);
            layout.replaceChildren(main, side);
            page.replaceChildren(hero, layout);
            formPageContent.append(page);

            const update = () => {
                const currentTitle = oldTitle?.textContent.trim() || info[0];
                title.textContent = currentTitle;
                if (activeFormPage === page) document.title = currentTitle + ' · ' + previousTitle.split(' · ').slice(1).join(' · ');
                previewList.replaceChildren();
                let heading = '';
                controls.forEach((control) => {
                    if (control.type === 'password' || control.disabled) return;
                    if (control.hasAttribute('data-cash-category') && control.value === '') return;
                    let value = control.value;
                    if (control.tagName === 'SELECT') value = control.selectedOptions[0]?.textContent.trim() || '';
                    if (!value) return;
                    if (!heading && ['name', 'label', 'amount'].includes(control.name)) heading = value;
                    const row = make('div');
                    row.append(make('dt', '', fieldLabel(control)), make('dd', '', value));
                    previewList.append(row);
                });
                if (page.id === 'pay-move-modal') {
                    const dir = page.querySelector('[data-pay-direction]')?.value;
                    const row = make('div');
                    row.append(make('dt', '', 'Direction'), make('dd', '', dir === 'out' ? 'Pay out' : 'Pay in'));
                    previewList.prepend(row);
                }
                if (page.id === 'catalogue-count-modal' || page.id === 'pin-modal') {
                    const context = fields.querySelector(':scope > p')?.textContent.trim();
                    if (context) heading = context;
                }
                if (page.id === 'pos-close-modal') {
                    const context = fields.querySelector(':scope > p')?.textContent.trim();
                    if (context) heading = context;
                }
                previewTitle.textContent = heading || currentTitle;
            };
            page._updateFormPage = update;
            page._closeButton = originalClose;
            page._back = back;
            page._backLabel = info[3];
            page._title = title;
            page._setTitle = (value) => {
                if (oldTitle) oldTitle.textContent = value;
                update();
            };

            if (oldTitle) new MutationObserver(update).observe(oldTitle, { childList: true, characterData: true, subtree: true });
            fields.querySelectorAll('[data-count-title], [data-pin-person]').forEach((el) => {
                new MutationObserver(update).observe(el, { childList: true, characterData: true, subtree: true });
            });
            layout.addEventListener('input', update);
            layout.addEventListener('change', update);
            layout.addEventListener('reset', () => setTimeout(update, 0));
            const close = () => { page.hidden = true; };
            back.addEventListener('click', close);
            cancel.addEventListener('click', close);
            originalClose?.addEventListener('click', close);
            update();
        });

        const cleanUrl = () => {
            const url = new URL(baseUrl);
            url.searchParams.delete('new');
            if (url.hash.startsWith('#form-')) url.hash = '';
            return url.pathname + url.search + url.hash;
        };

        const restorePage = () => {
            if (!activeFormPage) return;
            const closed = activeFormPage;
            activeFormPage = null;
            hiddenPageContent.forEach((el) => el.classList.remove('form-page-background'));
            hiddenPageContent = [];
            document.body.classList.remove('has-form-page');
            document.title = previousTitle;
            if (crumb && previousCrumb) crumb.replaceChildren(...previousCrumb);
            previousCrumb = null;
            window.scrollTo(0, previousScroll);
            return closed;
        };

        const syncFormPages = () => {
            const open = formPages.filter((page) => !page.hidden);
            let next = open.find((page) => page !== activeFormPage) || open[0] || null;
            if (activeFormPage && !activeFormPage.hidden && open.length === 1) next = activeFormPage;
            if (next === activeFormPage) {
                activeFormPage?._updateFormPage();
                return;
            }
            if (next) {
                formPages.forEach((page) => { if (page !== next && !page.hidden) page.hidden = true; });
            }
            const switching = Boolean(activeFormPage && next);
            if (!switching) restorePage();

            if (next) {
                if (!switching) {
                    previousScroll = window.scrollY;
                    previousTitle = document.title;
                    previousCrumb = crumb ? [...crumb.childNodes] : null;
                    baseUrl = location.href;
                }
                activeFormPage = next;
                hiddenPageContent = [...formPageContent.children].filter((el) => el !== next && !el.classList.contains('flashes') && !el.classList.contains('billing-banner') && el.tagName !== 'SCRIPT');
                [...formPageContent.children].forEach((el) => el.classList.remove('form-page-background'));
                hiddenPageContent.forEach((el) => el.classList.add('form-page-background'));
                document.body.classList.add('has-form-page');
                closePops();

                const currentCrumb = previousCrumb ? previousCrumb.map((n) => n.textContent.trim()).filter((t) => t && t !== '/').pop() : '';
                const backLabel = next._backLabel || currentCrumb || '';
                next._back.textContent = backLabel ? 'Back to ' + backLabel.toLowerCase().replace(/\b\w/, (c) => c.toUpperCase()) : 'Back';
                if (next._backLabel) next._back.textContent = 'Back to ' + next._backLabel.toLowerCase();
                next._updateFormPage();

                if (crumb) {
                    const link = make('a', '', currentCrumb || 'Back');
                    link.href = cleanUrl();
                    link.addEventListener('click', (event) => {
                        event.preventDefault();
                        next.hidden = true;
                    });
                    const nodes = [...crumb.childNodes];
                    // Replace the current breadcrumb with a link back to the previous view.
                    const last = nodes[nodes.length - 1];
                    if (last && last.nodeType === Node.TEXT_NODE) last.replaceWith(link);
                    crumb.append(make('span', '', '/'), document.createTextNode(next._title.textContent));
                }

                const url = new URL(cleanUrl(), location.origin);
                url.hash = 'form-' + next.id;
                if (!switching) {
                    history.pushState({ ...(history.state || {}), adminFormPage: next.id }, '', url.pathname + url.search + url.hash);
                } else {
                    history.replaceState({ ...(history.state || {}), adminFormPage: next.id }, '', url.pathname + url.search + url.hash);
                }
                window.scrollTo(0, 0);
                const first = next.querySelector('input:not([type="hidden"]), select, textarea');
                if (first && !next.contains(document.activeElement)) first.focus({ preventScroll: true });
            } else if (history.state?.adminFormPage) {
                history.back();
            }
        };

        const observer = new MutationObserver(syncFormPages);
        formPages.forEach((page) => observer.observe(page, { attributes: true, attributeFilter: ['hidden'] }));

        window.addEventListener('popstate', (event) => {
            const id = event.state?.adminFormPage;
            if (activeFormPage && activeFormPage.id !== id) {
                activeFormPage.hidden = true;
                observer.takeRecords();
                restorePage();
            }
            if (id && (!activeFormPage || activeFormPage.id !== id)) {
                const page = formPages.find((item) => item.id === id);
                if (page) {
                    page.hidden = false;
                    observer.takeRecords();
                    // Reuse the existing history entry when moving forward.
                    const push = history.pushState;
                    history.pushState = function (state, title, url) {
                        return history.replaceState(state, title, url);
                    };
                    try {
                        syncFormPages();
                    } finally {
                        history.pushState = push;
                    }
                }
            }
        });

        document.addEventListener('keydown', (event) => {
            if (!activeFormPage) return;
            if (event.key === 'Escape') {
                if (lockEl && !lockEl.hidden) return;
                activeFormPage.hidden = true;
            }
            const tag = event.target?.tagName || '';
            if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) && ['n', 'N'].includes(event.key)) {
                event.stopImmediatePropagation();
            }
        }, true);

        const initialUrl = new URL(location.href);
        if (formPages.some((page) => !page.hidden) && initialUrl.searchParams.has('new')) {
            initialUrl.searchParams.delete('new');
            history.replaceState(history.state, '', initialUrl.pathname + initialUrl.search + initialUrl.hash);
        }
        syncFormPages();
    }

})();

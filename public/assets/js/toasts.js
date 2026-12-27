(() => {
    const config = window.shoppaneToastConfig;
    const container = document.getElementById('action-toasts');
    if (!config || !container) return;

    const storageKey = 'shoppane-action-toast';
    let current = null;

    const hideContainer = () => {
        if (container.children.length) return;
        try {
            if (container.matches(':popover-open')) container.hidePopover();
        } catch (e) {}
    };

    const remove = (toast) => {
        if (!toast) return;
        clearTimeout(toast.timer);
        toast.element.remove();
        if (current === toast) current = null;
        try {
            const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
            if (saved && saved.id === toast.id) sessionStorage.removeItem(storageKey);
        } catch (e) {}
        hideContainer();
    };

    const show = (message, options = {}) => {
        if (!message) return;
        if (current) remove(current);
        const element = document.createElement('div');
        element.className = 'action-toast' + (options.error ? ' is-error' : '');
        element.setAttribute('role', options.error ? 'alert' : 'status');

        const text = document.createElement('span');
        text.className = 'action-toast-message';
        text.textContent = message;
        element.appendChild(text);

        const toast = {
            id: options.id || (Date.now().toString(36) + Math.random().toString(36).slice(2)),
            element,
            timer: null,
            expires: options.expires || Date.now() + 4000
        };

        if (options.undo) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'action-toast-undo';
            button.textContent = 'Undo';
            button.addEventListener('click', async () => {
                if (button.disabled) return;
                button.disabled = true;
                button.textContent = 'Undoing…';
                clearTimeout(toast.timer);
                try { sessionStorage.removeItem(storageKey); } catch (e) {}
                const data = new FormData();
                data.append('_csrf', config.csrf);
                data.append('token', options.undo);
                data.append('return', location.pathname + location.search);
                try {
                    const response = await originalFetch(config.undoUrl, {
                        method: 'POST',
                        body: data,
                        headers: {'X-Requested-With': 'XMLHttpRequest'}
                    });
                    const result = await response.json();
                    if (!response.ok || !result.ok) throw new Error(result.error || 'Could not undo this action.');
                    window.location.href = result.redirect || location.href;
                } catch (error) {
                    show(error.message || 'Could not undo this action.', {error: true});
                }
            });
            element.appendChild(button);
        }

        container.appendChild(element);
        current = toast;
        try {
            if (container.matches(':popover-open')) container.hidePopover();
            if (typeof container.showPopover === 'function') container.showPopover();
        } catch (e) {}

        const remaining = Math.max(0, toast.expires - Date.now());
        toast.timer = setTimeout(() => remove(toast), remaining);
        if (options.persist) {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify({
                    id: toast.id,
                    message,
                    undo: options.undo || null,
                    error: !!options.error,
                    expires: toast.expires
                }));
            } catch (e) {}
        }
    };

    const originalFetch = window.fetch.bind(window);
    window.fetch = async (...args) => {
        const response = await originalFetch(...args);
        try {
            let payload = response.headers.get('X-Action-Toast');
            const method = String(args[1]?.method || (args[0] instanceof Request ? args[0].method : 'GET')).toUpperCase();
            const cookie = document.cookie.split('; ').find(item => item.startsWith('shoppane_action_toast='));
            if (cookie && (method === 'POST' || payload)) {
                if (!payload) payload = cookie.slice('shoppane_action_toast='.length);
                document.cookie = 'shoppane_action_toast=; Max-Age=0; path=/; SameSite=Lax';
            }
            if (payload) {
                const data = JSON.parse(decodeURIComponent(payload));
                show(data.message, {undo: data.undo, persist: true});
            }
        } catch (e) {}
        return response;
    };

    window.shoppaneToast = show;

    let saved = null;
    try {
        saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
        sessionStorage.removeItem(storageKey);
    } catch (e) {}

    if (Array.isArray(config.initial) && config.initial.length) {
        // Show the latest notification; prioritize an error if both are present.
        const initial = config.initial;
        if (initial.length === 1) {
            show(initial[0].message, initial[0]);
        } else {
            initial.forEach((item, index) => {
                if (index === initial.length - 1) {
                    const previous = initial.slice(0, -1).map(entry => entry.message).join(' ');
                    show(previous + ' ' + item.message, item);
                }
            });
        }
    } else if (saved && saved.expires > Date.now()) {
        show(saved.message, saved);
    }
})();

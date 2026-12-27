<dialog class="staff-pin-dialog" id="staff-pin-dialog" aria-labelledby="staff-pin-title" data-pin-base="<?= e(url('admin/users')) ?>">
    <form method="post" action="" data-pin-form>
        <?= Csrf::field() ?>
        <input type="hidden" name="pin_copied" value="0" data-pin-copied>
        <div class="staff-pin-head">
            <h2 id="staff-pin-title">Reset PIN</h2>
            <button type="button" class="icon-btn" data-pin-close aria-label="Close">×</button>
        </div>
        <p class="staff-pin-description" data-pin-person></p>
        <div class="staff-pin-value">
            <span>New PIN</span>
            <output data-pin-value aria-live="polite">—</output>
        </div>
        <button type="button" class="btn btn-ghost board-ghost staff-pin-copy" data-pin-copy disabled>
            <?= admin_icon('copy') ?><span>Copy PIN</span>
        </button>
        <p class="staff-pin-message" data-pin-message role="status">Copy the PIN before confirming the reset.</p>
        <div class="staff-pin-actions">
            <button type="button" class="btn btn-ghost board-ghost" data-pin-close>Cancel</button>
            <button type="submit" class="btn btn-terracotta" data-pin-confirm disabled>Confirm reset</button>
        </div>
    </form>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('staff-pin-dialog');
    if (!dialog) return;
    const form = dialog.querySelector('[data-pin-form]');
    const value = dialog.querySelector('[data-pin-value]');
    const copy = dialog.querySelector('[data-pin-copy]');
    const confirmButton = dialog.querySelector('[data-pin-confirm]');
    const copied = dialog.querySelector('[data-pin-copied]');
    const message = dialog.querySelector('[data-pin-message]');
    let pin = '';
    let generation = 0;
    let opener = null;

    const clear = () => {
        generation++;
        pin = '';
        value.textContent = '—';
        copied.value = '0';
        confirmButton.disabled = true;
        copy.disabled = true;
        copy.querySelector('span').textContent = 'Copy PIN';
    };
    const close = () => {
        clear();
        dialog.close();
    };
    dialog.addEventListener('close', () => {
        if (!dialog.open) {
            clear();
            opener?.focus();
        }
    });
    dialog.querySelectorAll('[data-pin-close]').forEach(button => button.addEventListener('click', close));

    document.querySelectorAll('[data-pin-open]').forEach(button => {
        button.addEventListener('click', async () => {
            clear();
            const current = generation;
            opener = button;
            const base = dialog.dataset.pinBase + '/' + encodeURIComponent(button.dataset.pinOpen) + '/pin';
            form.action = base;
            dialog.querySelector('[data-pin-person]').textContent = button.dataset.pinLocked === '1'
                ? 'New 4-digit PIN for ' + button.dataset.pinName + '. Confirming will reset the PIN and unlock the account.'
                : 'New 4-digit PIN for ' + button.dataset.pinName + '. Their current PIN stays active until you confirm.';
            message.textContent = 'Generating PIN…';
            dialog.showModal();
            try {
                const response = await fetch(base + '/generate', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: new FormData(form)
                });
                const data = await response.json();
                if (!response.ok || !data.ok) throw new Error(data.error || 'Could not generate a PIN.');
                if (current !== generation || !dialog.open) return;
                pin = String(data.pin);
                value.textContent = pin;
                copy.disabled = false;
                message.textContent = 'Copy the PIN before confirming the reset.';
                copy.focus();
            } catch (error) {
                if (current === generation && dialog.open) {
                    message.textContent = error.message || 'Could not generate a PIN. Close this window and try again.';
                }
            }
        });
    });

    copy.addEventListener('click', async () => {
        if (!pin) return;
        const current = generation;
        let success = false;
        const area = document.createElement('textarea');
        area.value = pin;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        dialog.appendChild(area);
        area.focus();
        area.select();
        try { success = document.execCommand('copy'); } catch (error) {}
        area.remove();
        copy.focus();
        if (!success) {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(pin);
                    success = true;
                }
            } catch (error) {}
        }
        if (current !== generation || !dialog.open) return;
        if (success) {
            copied.value = '1';
            confirmButton.disabled = false;
            copy.querySelector('span').textContent = 'Copied';
            message.textContent = 'PIN copied. Confirm to reset the PIN.';
        } else {
            message.textContent = 'Could not copy the PIN. Try copying it again.';
        }
    });

    value.addEventListener('copy', event => {
        if (!pin || !event.clipboardData) return;
        event.preventDefault();
        event.clipboardData.setData('text/plain', pin);
        copied.value = '1';
        confirmButton.disabled = false;
        copy.querySelector('span').textContent = 'Copied';
        message.textContent = 'PIN copied. Confirm to reset the PIN.';
    });

    form.addEventListener('submit', event => {
        if (!pin || copied.value !== '1') {
            event.preventDefault();
            return;
        }
        confirmButton.disabled = true;
    });
})();
</script>

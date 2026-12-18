(() => {
    'use strict';

    // Quantity steppers on product cards and cart rows.
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-qty-step]');
        if (!button) return;
        const container = button.closest('[data-qty-stepper]');
        const input = container ? container.querySelector('input[type="number"]') : null;
        if (!input) return;
        const step = Number(button.dataset.qtyStep) || 0;
        const min = Number(input.min) || 1;
        const max = Number(input.max) || 99;
        const current = Number(input.value) || min;
        const next = Math.min(max, Math.max(min, current + step));
        input.value = String(next);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Live character counters for textareas (pickup notes, product descriptions).
    for (const field of document.querySelectorAll('[data-char-counter]')) {
        const counterId = field.dataset.charCounter;
        const output = counterId ? document.getElementById(counterId) : null;
        if (!output) continue;
        const max = Number(field.getAttribute('maxlength')) || 500;
        const sync = () => {
            output.textContent = `${field.value.length} / ${max}`;
        };
        field.addEventListener('input', sync);
        sync();
    }

    // Dismissible flash notices.
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-dismiss-notice]');
        if (!btn) return;
        const notice = btn.closest('.notice');
        if (notice) {
            const stack = notice.closest('.notice-stack');
            notice.remove();
            if (stack && stack.children.length === 0) {
                stack.remove();
            }
        }
    });

    // Shared accessible modal dialog for confirmations and compact admin detail views.
    const dialog = document.getElementById('tb-dialog');
    if (!dialog) return;

    const titleEl = document.getElementById('tb-dialog-title');
    const bodyEl = document.getElementById('tb-dialog-body');
    const footerEl = document.getElementById('tb-dialog-footer');
    let previousFocus = null;

    function focusableElements() {
        return Array.from(dialog.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        ));
    }

    function closeDialog() {
        if (dialog.hidden) return;
        dialog.hidden = true;
        document.body.classList.remove('has-open-modal');
        if (previousFocus && typeof previousFocus.focus === 'function') {
            previousFocus.focus();
        }
        previousFocus = null;
    }

    function openDialog(title, bodyNodes, footerNodes) {
        previousFocus = document.activeElement;
        titleEl.textContent = title;
        bodyEl.replaceChildren(...bodyNodes);
        footerEl.replaceChildren(...footerNodes);
        dialog.hidden = false;
        document.body.classList.add('has-open-modal');
        const items = focusableElements();
        const preferred = footerEl.querySelector('[data-dialog-initial-focus]') || items[0];
        if (preferred) preferred.focus();
    }

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-dialog-close]')) {
            closeDialog();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (dialog.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeDialog();
            return;
        }
        if (event.key === 'Tab') {
            const items = focusableElements();
            if (items.length === 0) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Accessible confirmation dialog for consequential forms (delete, cancel, deactivate, complete).
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;
            return;
        }
        event.preventDefault();

        const title = form.dataset.confirmTitle || 'Confirm action';
        const message = form.dataset.confirm;
        const confirmLabel = form.dataset.confirmLabel || 'Confirm';
        const tone = form.dataset.confirmTone || 'danger';

        const para = document.createElement('p');
        para.textContent = message;

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'button button--secondary';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.dataset.dialogInitialFocus = '1';
        cancelBtn.addEventListener('click', closeDialog);

        const okBtn = document.createElement('button');
        okBtn.type = 'button';
        okBtn.className = tone === 'primary' ? 'button button--primary' : 'button button--danger-solid';
        okBtn.textContent = confirmLabel;
        okBtn.addEventListener('click', () => {
            form.dataset.confirmed = '1';
            closeDialog();
            form.submit();
        });

        openDialog(title, [para], [cancelBtn, okBtn]);
    });

    // Compact product details modal on Admin Menu page.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-product-details]');
        if (!trigger) return;
        let data;
        try {
            data = JSON.parse(trigger.dataset.productDetails || '{}');
        } catch {
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'product-detail-modal';

        if (data.image) {
            const media = document.createElement('div');
            media.className = 'product-detail-media' + (data.isFeaturedArt ? ' is-featured-art' : '') + (data.isPlaceholder ? ' is-placeholder' : '');
            const img = document.createElement('img');
            img.src = data.image;
            img.alt = data.name || 'Menu item image';
            media.appendChild(img);
            wrap.appendChild(media);
        }

        const meta = document.createElement('div');
        meta.className = 'product-detail-meta';

        const badges = document.createElement('div');
        badges.className = 'detail-badges';
        const avail = document.createElement('span');
        avail.className = 'status ' + (data.available ? 'status--completed' : 'status--cancelled');
        avail.textContent = data.available ? 'Available' : 'Unavailable';
        badges.appendChild(avail);
        if (data.featured) {
            const feat = document.createElement('span');
            feat.className = 'status status--ready-for-pickup';
            feat.textContent = 'Featured';
            badges.appendChild(feat);
        }
        meta.appendChild(badges);

        const dl = document.createElement('dl');
        dl.className = 'detail-list';
        const rows = [
            ['Category', `${data.group || ''} / ${data.category || ''}`],
            ['Price', data.price || ''],
        ];
        for (const [label, value] of rows) {
            const dt = document.createElement('dt');
            dt.textContent = label;
            const dd = document.createElement('dd');
            dd.textContent = value;
            dl.append(dt, dd);
        }
        meta.appendChild(dl);

        const descHeading = document.createElement('h3');
        descHeading.textContent = 'Description';
        const desc = document.createElement('p');
        desc.textContent = data.description || 'No description provided.';
        meta.append(descHeading, desc);

        wrap.appendChild(meta);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'button button--secondary';
        closeBtn.textContent = 'Close';
        closeBtn.dataset.dialogInitialFocus = '1';
        closeBtn.addEventListener('click', closeDialog);

        const footerNodes = [closeBtn];
        if (data.editUrl) {
            const editLink = document.createElement('a');
            editLink.className = 'button button--primary';
            editLink.href = data.editUrl;
            editLink.textContent = 'Edit menu item';
            footerNodes.push(editLink);
        }

        openDialog(data.name || 'Menu item details', [wrap], footerNodes);
    });
})();

/**
 * Repeatable rows (ingredients, steps): add, remove, reorder, renumber.
 *
 * Markup contract:
 *   [data-repeater][data-repeater-noun]
 *     [data-repeater-list] > [data-repeater-item] (contains [data-repeater-input], [data-repeater-number])
 *     template[data-repeater-template]
 *     [data-repeater-add]
 */
function initRepeater(repeater) {
    const list = repeater.querySelector('[data-repeater-list]');
    const template = repeater.querySelector('template[data-repeater-template]');
    const noun = repeater.dataset.repeaterNoun ?? 'Item';

    const items = () => Array.from(list.querySelectorAll(':scope > [data-repeater-item]'));

    const renumber = () => {
        const all = items();
        all.forEach((item, index) => {
            const number = item.querySelector('[data-repeater-number]');
            if (number) {
                number.textContent = noun === 'Step' ? `${index + 1}` : `${index + 1}.`;
            }
            item.querySelector('[data-repeater-input]')?.setAttribute('aria-label', `${noun} ${index + 1}`);
            item.querySelector('[data-repeater-move="up"]').disabled = index === 0;
            item.querySelector('[data-repeater-move="down"]').disabled = index === all.length - 1;
        });
    };

    const addItem = (after = null) => {
        const fragment = template.content.cloneNode(true);
        const item = fragment.querySelector('[data-repeater-item]');
        if (after) {
            after.after(item);
        } else {
            list.append(item);
        }
        renumber();
        item.querySelector('[data-repeater-input]')?.focus();
        return item;
    };

    repeater.querySelector('[data-repeater-add]')?.addEventListener('click', () => addItem());

    list.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const item = button?.closest('[data-repeater-item]');
        if (!button || !item) {
            return;
        }

        if (button.hasAttribute('data-repeater-remove')) {
            if (items().length === 1) {
                const input = item.querySelector('[data-repeater-input]');
                input.value = '';
                input.focus();
                return;
            }
            const neighbour = item.nextElementSibling ?? item.previousElementSibling;
            item.remove();
            renumber();
            neighbour?.querySelector('[data-repeater-input]')?.focus();
        } else if (button.dataset.repeaterMove === 'up' && item.previousElementSibling) {
            item.previousElementSibling.before(item);
            renumber();
            button.disabled ? item.querySelector('[data-repeater-move="down"]').focus() : button.focus();
        } else if (button.dataset.repeaterMove === 'down' && item.nextElementSibling) {
            item.nextElementSibling.after(item);
            renumber();
            button.disabled ? item.querySelector('[data-repeater-move="up"]').focus() : button.focus();
        }
    });

    // Enter in a single-line input adds the next row instead of submitting the form.
    list.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.target.tagName !== 'INPUT' || event.isComposing) {
            return;
        }
        event.preventDefault();
        const item = event.target.closest('[data-repeater-item]');
        const next = item.nextElementSibling;
        const nextInput = next?.querySelector('[data-repeater-input]');
        if (nextInput && nextInput.value.trim() === '') {
            nextInput.focus();
        } else {
            addItem(item);
        }
    });

    renumber();
}

function initImagePreview(form) {
    const input = form.querySelector('[data-image-input]');
    const preview = form.querySelector('[data-image-preview]');
    const placeholder = form.querySelector('[data-image-placeholder]');
    if (!input || !preview) {
        return;
    }

    input.addEventListener('change', () => {
        const [file] = input.files;
        if (!file) {
            return;
        }
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
        placeholder?.classList.add('hidden');
    });

    // Artwork: report the chosen file's pixel size so artists can compare it with the specs.
    const dimensions = form.querySelector('[data-image-dimensions]');
    if (dimensions) {
        preview.addEventListener('load', () => {
            dimensions.textContent = `Selected file: ${preview.naturalWidth} × ${preview.naturalHeight} px`;
        });
    }
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-button]').forEach((button) => {
        const source = button.parentElement.querySelector('[data-copy-source]');
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(source.value);
            } catch {
                source.select();
                document.execCommand('copy');
            }
            const label = button.textContent;
            button.textContent = 'Copied!';
            setTimeout(() => (button.textContent = label), 2000);
        });
    });
}

function initConfirmForms() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}

/**
 * Close <details data-dropdown> menus on an outside click or Escape.
 */
function initDropdowns() {
    const dropdowns = document.querySelectorAll('details[data-dropdown]');

    document.addEventListener('click', (event) => {
        dropdowns.forEach((dropdown) => {
            if (dropdown.open && !dropdown.contains(event.target)) {
                dropdown.open = false;
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        dropdowns.forEach((dropdown) => {
            if (dropdown.open) {
                dropdown.open = false;
                dropdown.querySelector('summary')?.focus();
            }
        });
    });
}

document.querySelectorAll('[data-repeater]').forEach(initRepeater);
document.querySelectorAll('[data-recipe-form], [data-artwork-form]').forEach(initImagePreview);
initCopyButtons();
initConfirmForms();
initDropdowns();

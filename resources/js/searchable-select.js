/*
 * x-searchable: lets you type straight into a dropdown to find an option.
 *
 * The field shows the chosen option. Click or tap it and type part of a
 * name, and the list narrows as you type. The real <select> stays in the
 * form (hidden), so the submitted value, "required", x-model and @change
 * all work exactly as before. Options rendered later by x-for are picked
 * up automatically.
 *
 * Usage: <select x-searchable ...>
 */
export default function searchableSelect(Alpine) {
    Alpine.directive('searchable', (select, directive, { cleanup }) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'jlc-select';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        // Spacing and width classes stay on the outside, the look on the field.
        const layout = /^(m[trblxy]?-|w-|min-w-|max-w-|block$|inline-block$|flex-)/;
        const classes = select.className.split(/\s+/).filter(Boolean);
        wrapper.className += ' ' + classes.filter((name) => layout.test(name)).join(' ');

        select.classList.add('jlc-select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const field = document.createElement('input');
        field.type = 'text';
        field.autocomplete = 'off';
        field.spellcheck = false;
        field.className = classes.filter((name) => !layout.test(name)).join(' ') + ' jlc-select-input';
        field.setAttribute('role', 'combobox');
        field.setAttribute('aria-autocomplete', 'list');
        field.setAttribute('aria-expanded', 'false');
        if (select.getAttribute('aria-label')) {
            field.setAttribute('aria-label', select.getAttribute('aria-label'));
        }
        if (select.id) {
            // Keep <label for="..."> working: clicking the label focuses the field.
            field.id = `${select.id}-search`;
            document.querySelectorAll(`label[for="${select.id}"]`).forEach((label) => {
                label.htmlFor = field.id;
            });
        }
        wrapper.appendChild(field);

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.tabIndex = -1;
        toggle.className = 'jlc-select-toggle';
        toggle.setAttribute('aria-label', 'Show options');
        toggle.innerHTML = '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M6 8l4 4 4-4" /></svg>';
        wrapper.appendChild(toggle);

        const panel = document.createElement('div');
        panel.className = 'jlc-select-panel';
        panel.hidden = true;
        panel.innerHTML = '<ul class="jlc-select-list" role="listbox"></ul>'
            + '<p class="jlc-select-empty" hidden>No items match your search.</p>';
        document.body.appendChild(panel);

        const list = panel.querySelector('ul');
        const empty = panel.querySelector('p');

        let matches = [];
        let highlighted = -1;
        let typed = false;

        const chosenOption = () => {
            const option = select.selectedOptions[0];
            return option && option.value !== '' ? option : null;
        };

        const refresh = () => {
            const blank = Array.from(select.options).find((option) => option.value === '');
            field.placeholder = blank ? blank.textContent.trim() : 'Select';
            if (!typed) {
                field.value = chosenOption() ? chosenOption().textContent.trim() : '';
            }
            field.disabled = select.disabled;
            toggle.disabled = select.disabled;
            wrapper.classList.toggle('is-disabled', select.disabled);
        };

        const highlight = (index) => {
            highlighted = index;
            list.querySelectorAll('li').forEach((item, i) => {
                item.classList.toggle('is-highlighted', i === index);
                if (i === index) {
                    item.scrollIntoView({ block: 'nearest' });
                    field.setAttribute('aria-activedescendant', item.id);
                }
            });
        };

        const render = () => {
            // Until the person types, show every option, not only the chosen one.
            const term = typed ? field.value.trim().toLowerCase() : '';
            matches = Array.from(select.options).filter((option) => option.value !== ''
                && !option.disabled
                && option.textContent.toLowerCase().includes(term));

            list.innerHTML = '';
            matches.forEach((option, index) => {
                const item = document.createElement('li');
                item.id = `${field.id || 'jlc-select'}-option-${index}`;
                item.setAttribute('role', 'option');
                item.textContent = option.textContent.trim();
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.classList.toggle('is-selected', option.selected);
                item.addEventListener('mousedown', (event) => event.preventDefault());
                item.addEventListener('click', () => choose(option));
                item.addEventListener('mousemove', () => {
                    if (highlighted !== index) highlight(index);
                });
                list.appendChild(item);
            });

            empty.hidden = matches.length > 0;
            const current = matches.findIndex((option) => option.selected);
            highlight(current >= 0 ? current : (matches.length ? 0 : -1));
        };

        const place = () => {
            const box = wrapper.getBoundingClientRect();
            const below = window.innerHeight - box.bottom;
            panel.style.left = `${box.left}px`;
            panel.style.width = `${Math.max(box.width, 220)}px`;

            // Open upward when there is no room below (for example with a tablet keyboard up).
            if (below < 240 && box.top > below) {
                panel.style.top = '';
                panel.style.bottom = `${window.innerHeight - box.top + 4}px`;
            } else {
                panel.style.bottom = '';
                panel.style.top = `${box.bottom + 4}px`;
            }
        };

        const show = () => {
            if (select.disabled) return;
            if (panel.hidden) {
                render();
                panel.hidden = false;
                field.setAttribute('aria-expanded', 'true');
                wrapper.classList.add('is-open');
            }
            place();
        };

        const close = () => {
            if (!panel.hidden) {
                panel.hidden = true;
                field.setAttribute('aria-expanded', 'false');
                field.removeAttribute('aria-activedescendant');
                wrapper.classList.remove('is-open');
            }
            // Typing without picking leaves the choice as it was.
            typed = false;
            refresh();
        };

        const choose = (option) => {
            select.value = option.value;
            typed = false;
            // Tell x-model and @change handlers, just like a normal pick.
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            wrapper.classList.remove('is-invalid');
            close();
        };

        field.addEventListener('focus', () => {
            field.select();
            show();
        });
        field.addEventListener('click', show);
        field.addEventListener('input', () => {
            typed = true;
            if (panel.hidden) show();
            render();
        });
        field.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (panel.hidden) show();
                else highlight(Math.min(highlighted + 1, matches.length - 1));
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                highlight(Math.max(highlighted - 1, 0));
            } else if (event.key === 'Enter') {
                // Enter picks the highlighted option instead of sending the form.
                if (!panel.hidden) {
                    event.preventDefault();
                    if (matches[highlighted]) choose(matches[highlighted]);
                }
            } else if (event.key === 'Escape') {
                if (!panel.hidden) {
                    event.preventDefault();
                    close();
                    field.select();
                }
            }
        });
        field.addEventListener('blur', close);

        toggle.addEventListener('mousedown', (event) => event.preventDefault());
        toggle.addEventListener('click', () => {
            if (!panel.hidden) {
                close();
            } else {
                field.focus();
                show();
            }
        });

        // Follow the field when the page scrolls or a tablet keyboard opens.
        const onMove = (event) => {
            if (panel.hidden || (event && panel.contains(event.target))) return;
            place();
        };
        window.addEventListener('scroll', onMove, true);
        window.addEventListener('resize', onMove);

        // The browser's "required" check lands on the hidden select: show it on the field.
        select.addEventListener('invalid', () => wrapper.classList.add('is-invalid'));
        select.addEventListener('focus', () => field.focus());
        select.addEventListener('change', refresh);

        // Options added by x-for, or disabled/value changes made by Alpine.
        const observer = new MutationObserver(() => {
            refresh();
            if (!panel.hidden) render();
        });
        observer.observe(select, { childList: true, subtree: true, attributes: true, characterData: true });

        refresh();
        Alpine.nextTick(refresh);

        cleanup(() => {
            observer.disconnect();
            window.removeEventListener('scroll', onMove, true);
            window.removeEventListener('resize', onMove);
            panel.remove();
        });
    });
}

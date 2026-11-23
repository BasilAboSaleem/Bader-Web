/**
 * Orphan sponsorship form: [data-orphan-form].
 * - [data-orphan-type] radios show the matching [data-show-for-type] fieldset and disable the others,
 *   so hidden fields are neither required nor sent
 * - [data-orphan-count] grows or shrinks [data-orphan-list] using template[data-orphan-template],
 *   whose markup carries __INDEX__ / __NUMBER__ placeholders; [data-orphan-remove] drops one orphan
 * - file inputs with data-max-bytes block the submit while a chosen file is still too large
 * - submit buttons with data-sending-label lock while the upload is on its way, so a slow
 *   connection does not tempt a second tap
 */
const initOrphanForm = (root) => {
    const selectedType = () => root.querySelector('[data-orphan-type]:checked')?.value
        ?? root.querySelector('input[data-orphan-type][type="hidden"]')?.value;

    const context = () => {
        const lists = [...root.querySelectorAll('[data-orphan-list]')];
        const list = lists.find((node) => {
            const types = node.closest('[data-show-for-type]')?.dataset.showForType?.split(',') ?? [];

            return types.length === 0 || types.includes(selectedType());
        }) ?? lists[0];
        const wrap = list?.closest('[data-show-for-type]') ?? list?.parentElement;

        return {
            list,
            template: wrap?.querySelector('template[data-orphan-template]'),
            countInput: wrap?.querySelector('[data-orphan-count]'),
            maxCount: Number(wrap?.querySelector('[data-orphan-count]')?.max) || 15,
        };
    };

    let nextIndex = Math.max(-1, ...[...root.querySelectorAll('[name^="orphans["]')].map((input) => {
        const match = input.name.match(/^orphans\[(\d+)\]/);

        return match ? Number(match[1]) : -1;
    })) + 1;

    const syncType = () => {
        // Radios use :checked; locked public-update forms use a hidden [data-orphan-type] input.
        const selected = selectedType();
        root.querySelectorAll('[data-show-for-type]').forEach((fieldset) => {
            const isActive = fieldset.dataset.showForType.split(',').includes(selected);
            fieldset.hidden = !isActive;
            fieldset.disabled = !isActive;
        });
        root.querySelectorAll('[name*="[birth_place]"], [name*="[residence_area]"], [name="documents[mother_death_certificate]"]').forEach((control) => {
            control.required = selected === 'sole_survivor';
        });
        root.querySelectorAll('[data-show-for-type]:not(fieldset)').forEach((element) => {
            const isActive = element.dataset.showForType.split(',').includes(selected);
            element.hidden = !isActive;
            element.querySelectorAll('input, select, textarea').forEach((control) => { control.disabled = !isActive; });
        });

        if (selected === 'sole_survivor') {
            const current = items();
            while (current.length > 1) {
                current.pop().remove();
            }
            renumber();
        }
    };

    const items = () => [...(context().list?.querySelectorAll('[data-orphan-item]') ?? [])];

    const renumber = () => {
        const current = items();
        current.forEach((item, position) => {
            const number = item.querySelector('[data-orphan-number]');
            if (number) number.textContent = String(position + 1);
            const remove = item.querySelector('[data-orphan-remove]');
            if (remove) remove.hidden = current.length === 1;
        });
        const { countInput } = context();
        if (countInput) countInput.value = String(current.length);
    };

    const addItem = () => {
        const { list, template } = context();
        if (!list || !template) return;
        const markup = template.innerHTML.replaceAll('__INDEX__', String(nextIndex)).replaceAll('__NUMBER__', '');
        nextIndex += 1;
        list.insertAdjacentHTML('beforeend', markup);
    };

    const resizeTo = (wanted) => {
        const { maxCount } = context();
        const target = Math.min(maxCount, Math.max(1, Math.round(wanted) || 1));
        while (items().length < target) addItem();
        while (items().length > target) items().at(-1).remove();
        renumber();
    };

    root.querySelectorAll('[data-orphan-type]').forEach((radio) => radio.addEventListener('change', syncType));
    root.querySelectorAll('[data-orphan-count]').forEach((countInput) => {
        countInput.addEventListener('change', () => resizeTo(Number(countInput.value)));
    });
    root.querySelectorAll('[data-orphan-list]').forEach((list) => {
        list.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-orphan-remove]');
            if (!remove || items().length === 1) return;
            remove.closest('[data-orphan-item]').remove();
            renumber();
        });
    });

    const form = root.closest('form');
    const sendingButtons = form ? [...form.querySelectorAll('button[data-sending-label]')] : [];
    sendingButtons.forEach((button) => { button.dataset.idleLabel = button.textContent; });
    const setSending = (isSending) => sendingButtons.forEach((button) => {
        button.disabled = isSending;
        button.textContent = isSending ? button.dataset.sendingLabel : button.dataset.idleLabel;
    });

    form?.addEventListener('submit', (event) => {
        const tooLarge = [...root.querySelectorAll('input[type="file"][data-max-bytes]')]
            .find((input) => [...(input.files ?? [])].some((file) => file.size > Number(input.dataset.maxBytes)));
        if (!tooLarge) {
            setSending(true);
            return;
        }

        event.preventDefault();
        tooLarge.setCustomValidity(tooLarge.dataset.tooLargeMessage || root.dataset.tooLargeMessage || '');
        tooLarge.reportValidity();
        tooLarge.addEventListener('change', () => tooLarge.setCustomValidity(''), { once: true });
    });
    window.addEventListener('pageshow', (event) => { if (event.persisted) setSending(false); });

    syncType();
    if (context().list && context().template) renumber();
};

export const initOrphanForms = () => {
    document.querySelectorAll('[data-orphan-form]').forEach(initOrphanForm);
};

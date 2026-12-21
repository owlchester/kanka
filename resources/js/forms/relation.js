export function initRelationForms() {
    document.querySelectorAll('[data-relation-form]:not([data-ready])').forEach(root => {
        root.dataset.ready = '1';
        setupRelationForm(root, JSON.parse(root.dataset.relationForm));
    });
}

function selectedEntries(field, characters) {
    return Array.from(field.selectedOptions, option => {
        const entry = field.tomselect?.options[option.value];
        return {
            name: entry?.name ?? option.text,
            character: entry?.is_character ?? characters.includes(Number(option.value)),
        };
    });
}

function setupRelationForm(root, { strings, kinships, characters, owner, ownerCharacter, mirror }) {
    const find = selector => root.querySelector(selector);
    const source = find('select[name="owner_id"]');
    const target = find('.field-targets select');
    const family = find('[data-family]');
    const subtype = find('[name="kinship_subtype"]');
    const label = find('[name="relation"]');
    const customPlaceholder = label.placeholder;
    const twoWay = find('[name="two_way"][type="checkbox"]');
    const override = find('[data-override]');
    const inverse = find('[name="target_relation"]');
    const unlink = find('[name="unmirror"][type="checkbox"]');
    const preview = find('[data-preview]');
    const attitude = find('[name="attitude"]');
    const slider = find('[type="range"]');
    const initialOwner = source?.value;
    const initialTarget = target.value;
    const selectedKinship = () => kinships[find('[name="kinship"]:checked')?.value];

    slider.value = attitude.value || 0;
    slider.addEventListener('input', () => attitude.value = slider.value);
    attitude.addEventListener('input', () => slider.value = attitude.value || 0);

    function showDirection(from, to, text, kind) {
        const row = find('template[data-direction]').content.cloneNode(true);
        row.querySelector('[data-page]').textContent = strings.page.replace(':owner', () => from);
        const badge = row.querySelector('[data-badge]');
        badge.hidden = !kind;
        if (kind) {
            const parts = [kind.label, kind.subtypes[subtype.value]].filter(Boolean);
            badge.textContent = [...new Set(parts)].join(' · ');
        }
        const sentence = row.querySelector('[data-sentence]');
        const values = { ':owner': from, ':target': to };
        for (const part of strings.sentence.split(/(:owner|:target|:label)/)) {
            if (part === ':label') {
                const strong = document.createElement('strong');
                strong.textContent = text;
                sentence.append(strong);
            } else {
                sentence.append(values[part] ?? part);
            }
        }
        preview.append(row);
    }

    function render() {
        const origin = source ? selectedEntries(source, characters)[0] : { name: owner, character: ownerCharacter };
        const targets = selectedEntries(target, characters);
        const from = origin?.name || strings.owner;
        const to = targets[0]?.name || strings.target;
        const kind = selectedKinship();
        const reverse = kinships[kind?.inverse];
        find('[data-kinship]').hidden = !kind && !(origin?.character && targets.every(entry => entry.character));
        find('[data-subtype]').hidden = !kind;
        label.placeholder = kind?.label ?? customPlaceholder;
        label.required = !kind;
        find('[data-label-hint]').hidden = !kind;
        find('.field-relation label').parentElement.classList.toggle('required', !kind);
        find('.field-relation label span').textContent = strings.primary.replace(':owner', () => from);

        const primary = label.value.trim() || kind?.label || strings.label;
        const automatic = reverse && reverse !== kind ? reverse.label : primary;
        if (twoWay) {
            let mirrorLabel = strings.other_page;
            let inverseLabel = strings.other_label;
            if (targets.length === 1) {
                mirrorLabel = strings.mirror.replace(':owner', () => to);
                inverseLabel = strings.primary.replace(':owner', () => to);
            } else if (targets.length > 1) {
                mirrorLabel = strings.multiple;
                inverseLabel = strings.inverse_multiple;
            }
            find('[data-mirror-label]').textContent = mirrorLabel;
            override.hidden = !twoWay.checked;
            const expanded = override.getAttribute('aria-expanded') === 'true';
            override.textContent = expanded ? strings.automatic : strings.override;
            inverse.disabled = !twoWay.checked || !expanded;
            find('[data-override-field]').hidden = inverse.disabled;
            find('.field-target_relation label span').textContent = inverseLabel;
            inverse.placeholder = automatic;
        }
        const moved = initialOwner !== source?.value || initialTarget !== target.value;
        if (unlink) {
            unlink.setCustomValidity(moved && !unlink.checked ? strings.unlink : '');
            find('[data-sync]').textContent = moved ? strings.unlink : strings.sync;
            find('[data-sync]').hidden = unlink.checked;
        }

        preview.replaceChildren();
        if (!origin || (!targets.length && !kind && !label.value.trim())) {
            preview.append(strings.empty);
            return;
        }
        for (const entry of targets.length ? targets : [{ name: to }]) {
            showDirection(from, entry.name, primary, kind);
            if (twoWay?.checked) {
                showDirection(entry.name, from, (!inverse.disabled && inverse.value.trim()) || automatic, reverse);
            } else if (unlink && !unlink.checked && !moved) {
                if (mirror) {
                    showDirection(entry.name, from, mirror, reverse);
                } else {
                    preview.append(strings.hidden);
                }
            }
        }
    }

    family.addEventListener('change', () => {
        const kind = selectedKinship();
        const previous = subtype.value;
        subtype.length = 1;
        for (const [value, name] of Object.entries(kind?.subtypes ?? {})) {
            subtype.add(new Option(name, value, false, value === previous));
        }
        if (twoWay) {
            twoWay.checked = Boolean(kind);
        }
    });
    override?.addEventListener('click', () => {
        override.setAttribute('aria-expanded', String(override.getAttribute('aria-expanded') !== 'true'));
        render();
        if (!inverse.disabled) inverse.focus();
    });
    root.addEventListener('change', render);
    label.addEventListener('input', render);
    inverse?.addEventListener('input', render);
    render();
}

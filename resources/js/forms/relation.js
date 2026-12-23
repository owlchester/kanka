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

function setupRelationForm(root, {
    strings,
    kinships,
    characters,
    owner,
    ownerCharacter,
    mirror,
    presets: initialPresets = [],
    canManagePresets = false,
    presetStoreUrl = null,
    presetStrings = {},
}) {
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
    const visibility = find('select[name="visibility_id"]');
    const pinned = find('select[name="is_pinned"]');
    const colourPicker = find('[data-colour-picker]');
    const initialOwner = source?.value;
    const initialTarget = target.value;
    const selectedKinship = () => kinships[find('[name="kinship"]:checked')?.value];

    function syncSubtypes(desiredValue = subtype.value) {
        const kind = selectedKinship();
        subtype.length = 1;
        for (const [value, name] of Object.entries(kind?.subtypes ?? {})) {
            subtype.add(new Option(name, value, false, value === desiredValue));
        }
    }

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

    function applyPreset(preset) {
        const config = preset.config || {};
        const kinshipValue = config.kinship || '';
        const radio = find(`[name="kinship"][value="${kinshipValue}"]`) || find('[name="kinship"][value=""]');
        if (radio) {
            radio.checked = true;
        }
        syncSubtypes(config.kinship_subtype || '');

        label.value = config.relation || '';

        if (twoWay) {
            twoWay.checked = Boolean(config.two_way);
            const hasInverse = Boolean(config.two_way && config.target_relation);
            override.setAttribute('aria-expanded', String(hasInverse));
            inverse.value = hasInverse ? config.target_relation : '';
        }

        const att = config.attitude ?? 0;
        attitude.value = String(att);
        slider.value = String(att);

        if (visibility && config.visibility_id != null) {
            const desired = String(config.visibility_id);
            if (Array.from(visibility.options).some(opt => opt.value === desired)) {
                visibility.value = desired;
            }
        }

        colourPicker?.dispatchEvent(new CustomEvent('colour-picker:set', { detail: config.colour || '' }));

        if (pinned) {
            pinned.value = config.is_pinned ? '1' : '0';
        }

        render();
    }

    function collectPresetPayload(name) {
        const kinshipValue = find('[name="kinship"]:checked')?.value || null;
        const twoWayChecked = twoWay ? twoWay.checked : false;
        const colourInput = find('input[name="colour"]');

        return {
            name,
            kinship: kinshipValue,
            kinship_subtype: kinshipValue ? (subtype.value || null) : null,
            relation: label.value.trim() || null,
            two_way: twoWayChecked,
            target_relation: twoWayChecked && inverse && !inverse.disabled ? (inverse.value.trim() || null) : null,
            attitude: attitude.value === '' ? 0 : Number(attitude.value),
            colour: colourInput?.value || null,
            visibility_id: visibility?.value ? Number(visibility.value) : null,
            is_pinned: pinned ? pinned.value === '1' : false,
        };
    }

    function setupPresets() {
        const container = find('[data-relation-presets]');
        const list = find('[data-preset-list]');
        if (!container || !list) {
            return;
        }

        const manageBtn = find('[data-preset-manage]');
        const editor = find('[data-preset-editor]');
        const nameInput = find('[data-preset-name]');
        const presetFooter = find('[data-preset-footer]');
        const saveBtn = find('[data-preset-save]');
        const deleteBtn = find('[data-preset-delete]');
        const cancelBtn = find('[data-preset-cancel]');
        const errorBox = find('[data-preset-error]');
        const form = root.closest('form');
        const dialogFooter = form?.querySelector(':scope > footer');
        const dialogFooterItems = dialogFooter ? Array.from(dialogFooter.children) : [];
        const pageFooters = form ? Array.from(form.querySelectorAll('[data-form-footer]')) : [];

        if (dialogFooter && presetFooter) {
            presetFooter.classList.remove('pt-2');
            dialogFooter.append(presetFooter);
        }

        let presets = [...initialPresets];
        let manageMode = false;
        let editorOpen = false;
        let editingPreset = null;
        let activePresetId = null;
        let confirmingDelete = false;
        let busy = false;

        function setTemplateMode(open) {
            editorOpen = open;
            if (editor) editor.hidden = !open;
            if (presetFooter) presetFooter.hidden = !open;
            dialogFooterItems.forEach(item => { item.hidden = open; });
            pageFooters.forEach(footer => { footer.hidden = open; });
        }

        function setError(message) {
            if (!errorBox) return;
            errorBox.textContent = message || '';
            errorBox.hidden = !message;
        }

        function setBusy(state) {
            busy = state;
            if (saveBtn) saveBtn.disabled = state;
            if (deleteBtn) deleteBtn.disabled = state;
            if (cancelBtn) cancelBtn.disabled = state;
        }

        function closeEditor() {
            editingPreset = null;
            confirmingDelete = false;
            setError('');
            setTemplateMode(false);
            if (deleteBtn) {
                deleteBtn.hidden = true;
                deleteBtn.textContent = presetStrings.delete || 'Delete';
            }
            renderPills();
        }

        function openCreateEditor() {
            editingPreset = null;
            confirmingDelete = false;
            setError('');
            if (nameInput) {
                nameInput.value = label.value.trim() || selectedKinship()?.label || '';
            }
            if (saveBtn) saveBtn.textContent = presetStrings.create || 'Create template';
            if (deleteBtn) deleteBtn.hidden = true;
            setTemplateMode(true);
            nameInput?.focus();
            nameInput?.select();
        }

        function openEditEditor(preset) {
            editingPreset = preset;
            activePresetId = preset.id;
            confirmingDelete = false;
            setError('');
            applyPreset(preset);
            if (nameInput) nameInput.value = preset.name || '';
            if (saveBtn) saveBtn.textContent = presetStrings.save || 'Save template';
            if (deleteBtn) {
                deleteBtn.hidden = false;
                deleteBtn.textContent = presetStrings.delete || 'Delete';
            }
            setTemplateMode(true);
            renderPills();
            nameInput?.focus();
        }

        function sortPresets() {
            presets.sort((a, b) => a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }));
        }

        function renderPills() {
            list.replaceChildren();
            if (manageBtn) {
                manageBtn.hidden = presets.length === 0;
                manageBtn.textContent = manageMode
                    ? (presetStrings.done || 'Done')
                    : (presetStrings.manage || 'Manage');
            }
            if (presets.length === 0 && manageMode) {
                manageMode = false;
            }

            for (const preset of presets) {
                const btn = document.createElement('button');
                btn.type = 'button';
                const isActive = activePresetId === preset.id;
                btn.className = [
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs sm:text-sm border cursor-pointer max-w-48 transition-colors',
                    isActive
                        ? 'border-primary bg-primary/10 text-base-content'
                        : 'border-base-300 bg-base-100 hover:bg-base-200',
                ].join(' ');
                btn.dataset.presetId = String(preset.id);

                if (preset.config?.colour) {
                    const dot = document.createElement('span');
                    dot.className = 'w-2.5 h-2.5 rounded-full shrink-0';
                    dot.style.backgroundColor = preset.config.colour;
                    dot.setAttribute('aria-hidden', 'true');
                    btn.append(dot);
                }

                const text = document.createElement('span');
                text.className = 'truncate';
                text.textContent = preset.name;
                btn.append(text);

                if (manageMode) {
                    const icon = document.createElement('i');
                    icon.className = 'fa-solid fa-pen text-[10px] text-neutral-content shrink-0';
                    icon.setAttribute('aria-hidden', 'true');
                    btn.append(icon);
                }

                btn.addEventListener('click', () => {
                    if (manageMode) {
                        openEditEditor(preset);
                    } else {
                        activePresetId = preset.id;
                        applyPreset(preset);
                        renderPills();
                    }
                });

                list.append(btn);
            }

            if (canManagePresets && !manageMode) {
                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs sm:text-sm border border-dashed border-base-300 text-neutral-content hover:bg-base-200 hover:text-base-content cursor-pointer';
                addBtn.dataset.presetAdd = '1';

                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-plus text-[10px]';
                icon.setAttribute('aria-hidden', 'true');
                addBtn.append(icon);

                const text = document.createElement('span');
                text.textContent = presetStrings.save_current || 'Save current';
                addBtn.append(text);

                addBtn.addEventListener('click', openCreateEditor);
                list.append(addBtn);
            }
        }

        async function handleSave() {
            if (busy) return;
            const name = nameInput?.value.trim() || '';
            if (!name) {
                setError(presetStrings.name_required || 'Please enter a template name.');
                nameInput?.focus();
                return;
            }

            setBusy(true);
            setError('');
            try {
                const payload = collectPresetPayload(name);
                const response = editingPreset
                    ? await window.axios.patch(editingPreset.update_url, payload)
                    : await window.axios.post(presetStoreUrl, payload);

                const saved = response.data;
                if (editingPreset) {
                    presets = presets.map(p => (p.id === saved.id ? saved : p));
                } else {
                    presets.push(saved);
                }
                sortPresets();
                activePresetId = saved.id;
                closeEditor();
            } catch (error) {
                const message = error?.response?.data?.message
                    || presetStrings.save_error
                    || 'Could not save template.';
                setError(message);
            } finally {
                setBusy(false);
            }
        }

        async function handleDelete() {
            if (busy || !editingPreset) return;
            if (!confirmingDelete) {
                confirmingDelete = true;
                if (deleteBtn) deleteBtn.textContent = presetStrings.delete_confirm || 'Confirm delete?';
                return;
            }

            setBusy(true);
            setError('');
            try {
                await window.axios.delete(editingPreset.destroy_url);
                presets = presets.filter(p => p.id !== editingPreset.id);
                if (activePresetId === editingPreset.id) {
                    activePresetId = null;
                }
                closeEditor();
            } catch {
                confirmingDelete = false;
                if (deleteBtn) deleteBtn.textContent = presetStrings.delete || 'Delete';
                setError(presetStrings.delete_error || 'Could not delete template.');
            } finally {
                setBusy(false);
            }
        }

        manageBtn?.addEventListener('click', () => {
            manageMode = !manageMode;
            closeEditor();
        });
        saveBtn?.addEventListener('click', handleSave);
        deleteBtn?.addEventListener('click', handleDelete);
        cancelBtn?.addEventListener('click', closeEditor);
        nameInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                handleSave();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                closeEditor();
            }
        });
        form?.addEventListener('submit', (event) => {
            if (editorOpen) {
                event.preventDefault();
                handleSave();
            }
        });

        renderPills();
    }

    family.addEventListener('change', () => {
        const kind = selectedKinship();
        syncSubtypes();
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
    setupPresets();
    render();
}

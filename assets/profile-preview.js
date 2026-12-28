(() => {
    const { __, sprintf } = wp.i18n;

    const { createElement: el, useState } = wp.element;
    const { Button, ColorIndicator, ColorPalette, Dropdown, Popover, SlotFillProvider } = wp.components;
    const colourCleanup = new WeakMap();
    function bindDisplayFields(root) {
        root.querySelectorAll('.mj-format-control').forEach(control => {
            const input = control.querySelector('input');
            const button = control.querySelector('button');
            input.addEventListener('change', () => button.setAttribute('aria-pressed', String(input.value === '1')));
            button.addEventListener('click', () => {
                input.value = input.value === '1' ? '0' : '1';
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
        root.querySelectorAll('.mj-admin-colour').forEach(field => {
            const input = field.querySelector('input');
            const mount = field.querySelector('.mj-colour-mount');
            function ColourField() {
                const [value, setValue] = useState(input.value);
                wp.element.useEffect(() => {
                    const sync = () => setValue(input.value);
                    input.addEventListener('change', sync);
                    return () => input.removeEventListener('change', sync);
                }, []);
                return el(SlotFillProvider, null, el(Dropdown, {
                    renderToggle: ({ isOpen, onToggle }) => el(Button, {
                        variant: 'secondary', size: 'compact', onClick: onToggle, 'aria-expanded': isOpen,
                        'aria-label': field.dataset.label
                    }, el(ColorIndicator, { colorValue: value === 'transparent' ? undefined : value }), ' ', __('Colour', 'medijan-reviews-mosaic-for-google')),
                    renderContent: () => el(ColorPalette, {
                        colors: window.mjrmAdminPalette?.colours || [], value, clearable: true,
                        onChange: next => {
                            input.value = next || (input.name.endsWith('[backgroundColor]') ? 'transparent' : '');
                            setValue(input.value);
                            input.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    })
                }), el(Popover.Slot));
            }
            const component = wp.element.createRoot(mount);
            component.render(el(ColourField));
            colourCleanup.set(mount, () => component.unmount());
        });

        root.querySelectorAll('[data-mj-design-warning]').forEach(note => {
            const select = note.parentElement.querySelector('select');
            select.addEventListener('change', () => {
                note.hidden = (select.value || note.dataset.inheritedTemplate) !== 'custom';
            });
        });

        root.querySelectorAll('.mj-order-settings').forEach(group => {
            const inheritedOrder = JSON.parse(group.dataset.order);
            const labels = JSON.parse(group.dataset.labels);
            const fields = new Map(Array.from(group.querySelectorAll('[data-mj-part]'), input => [input.dataset.mjPart, input]));
            const rows = Array.from(group.querySelectorAll('tr'), row => ({
                position: row.querySelector('select'),
                toggle: row.querySelector('.mj-visibility-toggle'),
                reset: row.querySelector('.mj-visibility-reset')
            }));
            const notify = input => input.dispatchEvent(new Event('change', { bubbles: true }));

            function update() {
                const selected = rows.map(row => row.position.value);
                const parts = [...new Set([...inheritedOrder, ...fields.keys()])];
                const unused = parts.filter(part => !selected.includes(part));
                const seen = new Set();
                rows.forEach(({ position, toggle, reset }, index) => {
                    const choice = selected[index];
                    const part = choice && !seen.has(choice) ? choice : unused.shift();
                    if (part) seen.add(part);
                    const input = fields.get(part);
                    if (!input) return;
                    const visible = (input.value || input.dataset.visible) !== 'hide';
                    toggle.hidden = false;
                    toggle.setAttribute('aria-pressed', String(visible));
                    toggle.setAttribute('aria-label', sprintf(__('Visibility: %s', 'medijan-reviews-mosaic-for-google'), labels[part]));
                    toggle.title = toggle.getAttribute('aria-label');
                    toggle.firstElementChild.className = 'dashicons dashicons-' + (visible ? 'visibility' : 'hidden');

                    toggle.onclick = () => {
                        input.value = visible ? 'hide' : 'show';
                        update();
                        notify(input);
                    };
                    if (reset) {
                        position.options[0].textContent = sprintf(__('Inherit (%s)', 'medijan-reviews-mosaic-for-google'), labels[part]);
                        reset.hidden = input.value === '';
                        reset.setAttribute('aria-label', sprintf(__('Inherit visibility: %s', 'medijan-reviews-mosaic-for-google'), labels[part]));
                        reset.onclick = () => {
                            input.value = '';
                            update();
                            notify(input);
                            toggle.focus();
                        };
                    }
                });
            }

            rows.forEach(({ position }) => position.addEventListener('change', () => {
                const duplicate = position.value && rows.find(row => row.position !== position && row.position.value === position.value);
                if (duplicate) {
                    duplicate.position.value = duplicate.reset ? '' :
                        inheritedOrder.find(part => !rows.some(row => row.position.value === part));
                }
                update();
            }));
            update();
        });

        root.querySelectorAll('[data-mj-svg-file]').forEach(input => {
            input.addEventListener('change', async () => {
                input.setCustomValidity('');
                const file = input.files[0];
                if (!file) return;
                if (file.size > 16384) {
                    input.setCustomValidity(__('SVG files must be 16 KB or smaller.', 'medijan-reviews-mosaic-for-google'));
                    input.reportValidity();
                    return;
                }
                const svg = await file.text();
                if (input.files[0] !== file) return;
                const field = document.getElementById(input.dataset.mjSvgFile);
                field.value = svg;
                document.getElementById(field.id.replace(/-starSvg$/, '-starSymbol')).value = 'custom';
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        root.querySelectorAll('[data-mj-custom-font-row]').forEach(row => {
            const family = row.querySelector('input');
            const font = document.getElementById(family.id.replace(/-customFontFamily$/, '-font'));
            const higher = ['tablet', 'desktop']
                .slice(family.id.includes('-desktop-') ? 2 : family.id.includes('-tablet-') ? 1 : 0)
                .map(device => document.getElementById(font.id.replace(/-(mobile|tablet|desktop)-font$/, '-' + device + '-font')));
            const update = () => {
                const selected = font.value || higher.find(select => select?.value)?.value || row.dataset.mjCustomFontRow;
                row.hidden = selected !== 'custom';
            };
            [font, ...higher].forEach(select => select?.addEventListener('change', update));
            update();
        });

    }
    bindDisplayFields(document);

    document.querySelectorAll('.mj-logo-media-row').forEach(row => {
        const input = row.querySelector('input');
        const preview = row.querySelector('img');
        const pick = row.querySelector('.mj-logo-media-pick');
        const clear = row.querySelector('.mj-logo-media-clear');
        let frame;
        pick.addEventListener('click', () => {
            if (!frame) {
                frame = wp.media({
                    title: __('Select image', 'medijan-reviews-mosaic-for-google'),
                    button: { text: __('Link image', 'medijan-reviews-mosaic-for-google') },
                    library: { type: ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'] },
                    multiple: false
                });
                frame.on('open', () => {
                    const selection = frame.state().get('selection');
                    selection.reset();
                    const id = Number(input.value);
                    if (id > 0) {
                        const attachment = wp.media.attachment(id);
                        attachment.fetch();
                        selection.add(attachment);
                    }
                });
                frame.on('select', () => {
                    const chosen = frame.state().get('selection').first();
                    if (!chosen) return;
                    const image = chosen.toJSON();
                    input.value = image.id;
                    preview.src = image.sizes?.thumbnail?.url || image.url;
                    preview.hidden = false;
                    clear.hidden = false;
                });
            }
            frame.open();
        });
        clear.addEventListener('click', () => {
            input.value = '';
            preview.removeAttribute('src');
            preview.hidden = true;
            clear.hidden = true;
            pick.focus();
        });
    });

    document.querySelectorAll('.mj-template-card').forEach(card => {
        const devices = card.querySelectorAll('.mj-template-device');
        devices.forEach(button => button.addEventListener('click', () => {
            devices.forEach(control => control.setAttribute('aria-pressed', String(control === button)));
            card.querySelectorAll('[data-mj-template-device]').forEach(preview => {
                preview.hidden = preview.dataset.mjTemplateDevice !== button.dataset.device;
            });
        }));
        const reset = card.querySelector('.mj-template-confirm');
        reset?.form.addEventListener('submit', event => {
            if (!window.confirm(reset.dataset.confirm)) {
                event.preventDefault();
                return;
            }
            reset.form.elements.mjrm_reset_confirmed.value = '1';
        });

    });

    const gallery = document.querySelector('.mj-template-gallery');
    if (gallery && typeof ResizeObserver !== 'undefined') {
        const tiles = Array.from(gallery.querySelectorAll('.mj-template-tile'), tile => ({
            tile, thumbnail: tile.querySelector('.mj-template-thumbnail'), art: tile.querySelector('.mj-template-artwork')
        }));
        let galleryFrame;
        function fitThumbnails() {
            gallery.classList.add('mj-gallery-measured');
            const sizes = tiles.map(({ thumbnail, art }) => {
                const available = thumbnail.clientWidth - 16;
                return Math.max(.05, Math.min(1, available / Math.max(1, art.offsetWidth)));
            });
            tiles.forEach(({ art }, index) => art.style.setProperty('--mj-thumbnail-scale', sizes[index]));
            tiles.forEach(({ tile }) => {
                tile.style.gridRowEnd = 'span ' + Math.ceil((tile.offsetHeight + 10) / 2);
            });
        }
        const rescale = () => {
            cancelAnimationFrame(galleryFrame);
            galleryFrame = requestAnimationFrame(fitThumbnails);
        };
        const observer = new ResizeObserver(rescale);
        tiles.forEach(({ thumbnail, art }) => {
            observer.observe(thumbnail);
            observer.observe(art);
        });
        rescale();
    }

    function openTemplateTile(hash) {
        if (!/^#mj-template-\d+$/.test(hash)) return;
        const card = document.getElementById(hash.slice(1));
        if (!card) return;
        card.open = true;
        card.querySelector('summary').focus({ preventScroll: true });
        card.scrollIntoView({ block: 'nearest' });
    }
    document.querySelectorAll('.mj-template-tile').forEach(tile => {
        tile.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            history.replaceState(null, '', tile.hash);
            openTemplateTile(tile.hash);
        });
    });
    openTemplateTile(location.hash);

    const notice = document.querySelector('.mj-settings .mj-settings-message');
    if (notice) {
        const targetId = location.hash.slice(1);
        const target = /^(mj-profiles|mj-profile-\d+|mj-global-settings|mj-templates)$/.test(targetId)
            ? document.getElementById(targetId) : null;
        const heading = target?.matches('section, details') ? target.firstElementChild : target;
        if (heading) heading.after(notice);
    }

    document.querySelectorAll('.mj-source-picker select').forEach(picker => {
        const profile = picker.closest('.mj-profile');
        function updateSource() {
            profile.querySelectorAll('[data-mj-source]').forEach(panel => {
                panel.hidden = panel.dataset.mjSource !== picker.value;
                panel.querySelectorAll('input, button').forEach(control => {
                    control.disabled = panel.hidden;
                });
                if (panel.matches('details') && !panel.hidden) panel.open = true;
            });
        }
        picker.addEventListener('change', updateSource);
        updateSource();
    });

    const logoForm = document.getElementById('mj-logo-media-form');
    if (logoForm) {
        const save = logoForm.querySelector('[type="submit"]');
        const status = logoForm.closest('details').querySelector('.mj-logo-media-status');
        logoForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (save.disabled) return;
            const body = new FormData(logoForm);
            save.disabled = true;
            status.textContent = '';
            try {
                const response = await fetch(window.ajaxurl, { method: 'POST', body });
                const payload = await response.json();
                if (!response.ok || !payload.success) {
                    status.textContent = typeof payload.data === 'string' ? payload.data : status.dataset.error;
                    return;
                }
                const { message, labels } = payload.data;
                document.querySelectorAll('select[name="mjrm_display[desktop][logo]"] option').forEach(option => {
                    if (Object.hasOwn(labels, option.value)) {
                        option.textContent = labels[option.value];
                    }
                });
                status.textContent = message;
                document.dispatchEvent(new Event('mj-logo-slots-saved'));
            } catch {
                status.textContent = status.dataset.error;
            } finally {
                save.disabled = false;
            }
        });
    }

    document.querySelectorAll('.mj-profile-preview').forEach(preview => {
        const form = document.getElementById(preview.dataset.form);
        const deviceButtons = preview.querySelectorAll('.mj-live-preview-devices [data-device]');
        let device = 'desktop';
        function selectDevice(next) {
            const changed = device !== next;
            device = next;
            deviceButtons.forEach(control => control.setAttribute('aria-pressed', String(control.dataset.device === device)));
            form.querySelectorAll('.mj-global-design-fields > .mj-shortcode-display').forEach(panel => {
                panel.open = panel.dataset.mjDesignDevice === device;
            });
            if (changed) queue();
        }
        deviceButtons.forEach(button => button.addEventListener('click', () => selectDevice(button.dataset.device)));
        form.addEventListener('toggle', event => {
            const panel = event.target;
            if (panel.open && panel.matches('.mj-global-design-fields > details[data-mj-design-device]')) {
                selectDevice(panel.dataset.mjDesignDevice);
            }
        }, true);
        const rating = preview.querySelector('.mj-preview-rating');
        const sampleDate = preview.querySelector('.mj-preview-date');
        const sampleMaps = preview.querySelector('.mj-preview-maps');
        const pin = preview.querySelector('.mj-preview-sticky-toggle');
        if (pin) {
            const updatePin = () => preview.classList.toggle('is-sticky', pin.checked);
            pin.addEventListener('change', updatePin);
            updatePin();
        }
        const section = preview.closest('.mj-profile-section');
        const templatePicker = section.querySelector('select[name="mjrm_profile_template"]');
        const result = preview.querySelector('.mj-profile-preview-result');
        const status = preview.querySelector('.mj-profile-preview-status');
        let timer;
        let request;

        function queue() {
            request?.abort();
            clearTimeout(timer);
            if (templatePicker) {
                render();
            } else {
                timer = setTimeout(render, 300);
            }
        }

        document.addEventListener('mj-logo-slots-saved', () => {
            request?.abort();
            clearTimeout(timer);
            render(true);
        });

        function readDisplay() {
            const display = {};
            for (const [name, value] of new FormData(form)) {
                const match = /^mjrm_display\[(\w+)\]\[(\w+)\]$/.exec(name);
                if (match) (display[match[1]] ||= {})[match[2]] = value;
            }
            return display;
        }

        async function render(refreshLogo = false) {
            if (!refreshLogo && rating && !rating.validity.valid) return;
            const body = new URLSearchParams({
                action: 'mjrm_profile_preview',
                profile_id: preview.dataset.profile,
                _ajax_nonce: preview.dataset.nonce,
                display: templatePicker ? '{}' : JSON.stringify(readDisplay()),
                device,
                template_slot: templatePicker?.value ?? '',
                preview_rating: rating?.validity.valid ? rating.value : '',
                preview_date: sampleDate?.value ?? '',
                preview_maps: sampleMaps?.value ?? ''
            });
            request = new AbortController();
            const { signal } = request;
            try {
                const response = await fetch(window.ajaxurl, { method: 'POST', body, signal });
                const payload = await response.json();
                if (signal.aborted) return;
                if (!response.ok || !payload.success || typeof payload.data !== 'string') throw new Error();
                result.innerHTML = payload.data;
                status.textContent = '';
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = __('The preview could not be updated.', 'medijan-reviews-mosaic-for-google');
            }
        }

        if (templatePicker) {
            templatePicker.addEventListener('change', queue);
            return;
        }

        const transfer = form.querySelector('.mj-template-transfer');
        if (transfer) {
            const json = transfer.querySelector('textarea');
            const exportButton = transfer.querySelector('.mj-template-export');
            const importButton = transfer.querySelector('.mj-template-import');
            const transferStatus = transfer.querySelector('[role="status"]');
            let edited = false;

            function showCurrentDesign() {
                json.value = JSON.stringify({ format: 'mj-badge-designer-v1', ...readDisplay() }, null, 2);
            }

            function decodeTransfer() {
                const data = JSON.parse(json.value);
                if (data?.format === 'mj-badge-designer-v1') return data;
                // Older template exports contain display values instead of form fields.
                if (!data?.desktop || typeof data.desktop !== 'object' || Array.isArray(data.desktop)) throw new Error();
                const display = {};
                for (const device of ['desktop', 'tablet', 'mobile']) {
                    const fields = display[device] = {};
                    for (const [key, value] of Object.entries(data[device] || {})) {
                        if (key === 'visibility' && value && typeof value === 'object') {
                            for (const [part, state] of Object.entries(value)) fields['visible_' + part] = state;
                        } else if (key === 'order' && Array.isArray(value)) {
                            value.forEach((part, index) => { fields['position' + index] = part; });
                        } else if (key === 'lineBreaks' && Array.isArray(value)) {
                            fields.line_breaks_present = '1';
                            value.forEach(part => { fields['break_' + part] = '1'; });
                        } else if (typeof value === 'boolean') {
                            fields[key] = value ? '1' : '0';
                        } else if (typeof value === 'number' || typeof value === 'string') {
                            const measurement = /(?:Size|LineHeight)$/.test(key) && /^(\d+(?:\.\d+)?)(px|em|rem)$/.exec(value);
                            fields[key] = measurement ? measurement[1] : String(value);
                            if (measurement) fields[key + '_unit'] = measurement[2];
                        }
                    }
                }
                return display;
            }

            showCurrentDesign();
            json.addEventListener('input', () => { edited = true; });
            form.addEventListener('input', event => {
                if (!edited && event.target.name?.startsWith('mjrm_display[')) showCurrentDesign();
            });
            form.addEventListener('change', event => {
                if (!edited && event.target.name?.startsWith('mjrm_display[')) showCurrentDesign();
            });
            exportButton.addEventListener('click', async () => {
                showCurrentDesign();
                edited = false;
                try {
                    await navigator.clipboard.writeText(json.value);
                    transferStatus.textContent = __('Values copied to the clipboard!', 'medijan-reviews-mosaic-for-google');
                } catch {
                    json.focus();
                    json.select();
                    transferStatus.textContent = __('Template settings selected. Copy them to the clipboard.', 'medijan-reviews-mosaic-for-google');
                }
            });
            importButton.addEventListener('click', async () => {
                importButton.disabled = true;
                transferStatus.textContent = '';
                try {
                    const current = form.querySelector('.mj-global-design-fields');
                    const response = await fetch(window.ajaxurl, {
                        method: 'POST',
                        body: new URLSearchParams({
                            action: 'mjrm_transfer_template',
                            _ajax_nonce: preview.dataset.nonce,
                            display: JSON.stringify(decodeTransfer()),
                            profile_url: form.elements.profile_url.value,
                            profile_url_internal: form.elements.profile_url_internal.checked ? '1' : '0'
                        })
                    });
                    const payload = await response.json();
                    if (payload.data === 'link_invalid') {
                        transferStatus.textContent = __('Check the default link target before importing.', 'medijan-reviews-mosaic-for-google');
                        return;
                    }
                    if (!response.ok || !payload.success || typeof payload.data?.fields !== 'string') throw new Error();
                    const openPanels = Array.from(current.querySelectorAll('details'), panel => panel.open);
                    current.querySelectorAll('.mj-colour-mount').forEach(mount => colourCleanup.get(mount)?.());
                    current.innerHTML = payload.data.fields;
                    current.querySelectorAll('details').forEach((panel, index) => { panel.open = openPanels[index]; });
                    form.elements['mjrm_display[desktop][badgeTemplate]'].value = payload.data.preset;
                    bindDisplayFields(current);
                    edited = false;
                    showCurrentDesign();
                    queue();
                    transferStatus.textContent = __('Template settings imported and saved as a design draft.', 'medijan-reviews-mosaic-for-google');
                } catch {
                    transferStatus.textContent = __('Import failed. Check the template JSON and try again.', 'medijan-reviews-mosaic-for-google');
                } finally {
                    importButton.disabled = false;
                }
            });
        }
        ['input', 'change'].forEach(event => {
            section.addEventListener(event, change => {
                if (change.target === rating || change.target === sampleDate || change.target === sampleMaps || change.target.form === form || change.target.name?.startsWith('mjrm_display[')) queue();
            });
        });
    });
})();

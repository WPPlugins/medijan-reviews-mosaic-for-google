(() => {
    const { createElement: el, Fragment, useState } = wp.element;
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, SelectControl, ToggleControl, RangeControl, TextControl, TextareaControl, Button } = wp.components;
    const { __ } = wp.i18n;
    const ServerSideRender = wp.serverSideRender.ServerSideRender || wp.serverSideRender.default || wp.serverSideRender;
    const name = 'mjrm/google-reviews';
    const parts = {
        logo: __('Logo', 'medijan-reviews-mosaic-for-google'), stars: __('Stars', 'medijan-reviews-mosaic-for-google'),
        rating: __('Average rating', 'medijan-reviews-mosaic-for-google'), count: __('Count', 'medijan-reviews-mosaic-for-google'),
        source: __('Source text', 'medijan-reviews-mosaic-for-google'), date: __('Date label', 'medijan-reviews-mosaic-for-google'), review: __('Reviews link text', 'medijan-reviews-mosaic-for-google'), maps: __('Google Maps attribution', 'medijan-reviews-mosaic-for-google')
    };
    const align = [
        ['left', 'editor-alignleft', __('Left', 'medijan-reviews-mosaic-for-google')],
        ['center', 'editor-aligncenter', __('Centre', 'medijan-reviews-mosaic-for-google')],
        ['right', 'editor-alignright', __('Right', 'medijan-reviews-mosaic-for-google')]
    ];
    const flexAlign = [
        ['flex-start', '⇤', __('Start', 'medijan-reviews-mosaic-for-google')], ['center', '↔', __('Centre', 'medijan-reviews-mosaic-for-google')],
        ['flex-end', '⇥', __('End', 'medijan-reviews-mosaic-for-google')]
    ];
    const devices = [
        ['desktop', 'desktop', __('Desktop', 'medijan-reviews-mosaic-for-google')],
        ['tablet', 'tablet', __('Tablet', 'medijan-reviews-mosaic-for-google')],
        ['mobile', 'smartphone', __('Mobile', 'medijan-reviews-mosaic-for-google')]
    ];
    const bases = {
        layoutType: 'flex', columns: 2, flow: 'row', wrap: 'wrap', keepPartsTogether: false, cross: 'center', justify: 'flex-start',
        blockAlign: 'left', textAlign: 'left', fullWidth: false, gap: 8, logoSize: 32, starSize: 18, fontSize: 16
    };
    const presets = {
        compact: { order: ['logo', 'stars', 'rating', 'count', 'source', 'date'] },
        stacked: { order: ['logo', 'rating', 'stars', 'count', 'source', 'date'], flow: 'column',
            blockAlign: 'center', textAlign: 'center', gap: 6, logoSize: 42, starSize: 22 },
        spacious: { order: ['stars', 'rating', 'count', 'source', 'date', 'logo'],
            justify: 'space-between', fullWidth: true, gap: 12, logoSize: 40, starSize: 20 }
    };
    const choices = labels => Object.entries(labels).map(([value, label]) => ({ value, label }));

    function DisplayControls({ attributes, savedAttributes, ownResponsive, setAttributes }) {
        const [sampleDate, setSampleDate] = useState('');
        const [sampleMaps, setSampleMaps] = useState('');
        const [device, setDevice] = useState('desktop');
        const responsive = attributes.responsive || {};
        const inherited = device === 'mobile' ? { ...attributes, ...responsive.tablet } : attributes;
        const own = device === 'desktop' ? attributes : ownResponsive[device] || {};
        const value = key => device === 'desktop' ? attributes[key] : responsive[device]?.[key] ?? inherited[key];
        const set = key => next => setAttributes({ [key]: next });
        const setResponsive = next => {
            if (device === 'desktop') {
                setAttributes(next);
                return;
            }
            setAttributes({ responsive: { ...ownResponsive, [device]: { ...own, ...next } } });
        };
        const reset = key => {
            if (device === 'desktop') {
                set(key)(undefined);
                return;
            }
            const overrides = { ...own };
            delete overrides[key];
            setAttributes({ responsive: { ...ownResponsive, [device]: overrides } });
        };
        const deviceButtons = () => el('span', { className: 'mj-device-buttons', role: 'group', 'aria-label': __('Preview device', 'medijan-reviews-mosaic-for-google') },
            devices.map(([key, icon, label]) => el(Button, {
                key, icon, label, showTooltip: true, size: 'small', isPressed: device === key,
                onClick: () => setDevice(key)
            }))
        );
        const deviceControl = (key, label, control) => el('div', { className: 'mj-editor-control' },
            el('div', { className: 'mj-editor-label' }, el('span', null, label), deviceButtons()),
            control,
            device !== 'desktop' && Object.prototype.hasOwnProperty.call(own, key) && el(Button, {
                variant: 'link', onClick: () => reset(key)
            }, __('Inherit', 'medijan-reviews-mosaic-for-google'))
        );
        const segments = (key, label, options, help = '', useIcons = false) => deviceControl(key, label,
            el(Fragment, null, el('div', { className: 'mj-segments' + (useIcons ? ' mj-icon-segments' : ''), role: 'group', 'aria-label': label },
                options.map(([option, icon, title]) => el(Button, {
                    key: String(option), label: title, showTooltip: true, isPressed: value(key) === option,
                    onClick: () => setResponsive({ [key]: option }), icon: useIcons ? icon : undefined
                }, useIcons ? null : icon))),
            help && el('p', { className: 'mj-editor-help' }, help)
        ));
        const range = (key, label, min, max, fallback) => deviceControl(key, label, el(RangeControl, {
            label, hideLabelFromVision: true, min, max, value: value(key) ?? (fallback ? value(fallback) : undefined),
            onChange: next => setResponsive({ [key]: next })
        }));
        const spacingFields = (prefix, min, max, fallback) =>
            el('div', { className: 'mj-spacing-fields' }, ...Object.entries(window.mjrmBlockSettings?.spacingSides || {}).map(([side, sideLabel]) => {
                const key = prefix + side;
                return el(TextControl, { key, label: sideLabel, type: 'number', min, max,
                    value: value(key) ?? (fallback ? value(prefix) : undefined) ?? '',
                    onChange: next => next === '' ? reset(key) : setResponsive({ [key]: Number(next) }) });
            }));
        const select = (key, label, labels) => el(SelectControl, {
            label, options: choices(labels), value: attributes[key], onChange: set(key)
        });
        const text = (key, label, help, placeholder) => el(TextControl, {
            label, help, placeholder, value: attributes[key], onChange: set(key)
        });
        const colourPicker = (key, label) => el(wp.components.Dropdown, {
            renderToggle: ({ isOpen, onToggle }) => el(Button, {
                variant: 'secondary', size: 'small', onClick: onToggle, 'aria-expanded': isOpen,
                'aria-label': label
            }, el(wp.components.ColorIndicator, { colorValue: value(key) === 'transparent' ? undefined : value(key) }), ' ', label),
            renderContent: () => el(wp.components.ColorPalette, {
                colors: window.mjrmBlockSettings?.colourPalette || [], value: value(key), clearable: true,
                onChange: next => {
                    if (next || key === 'backgroundColor') setResponsive({ [key]: next || 'transparent' });
                    else if (device === 'desktop') set(key)(undefined);
                    else reset(key);
                }
            })
        });
        const colour = (key, label) => deviceControl(key, label, colourPicker(key, label));
        const order = [...new Set([...(attributes.order || []), ...Object.keys(parts)])];
        const hidden = attributes.hidden || [];
        const move = (index, step) => {
            const changed = order.slice();
            const item = changed.splice(index, 1)[0];
            changed.splice(index + step, 0, item);
            setAttributes({ order: changed });
        };

        return el(Fragment, null,
            el(InspectorControls, null,
                el(PanelBody, { title: __('Ratings and profile link', 'medijan-reviews-mosaic-for-google') },
                    el(SelectControl, {
                        label: __('Review profile', 'medijan-reviews-mosaic-for-google'),
                        options: window.mjrmBlockSettings?.profiles || [],
                        value: attributes.profileId, onChange: set('profileId')
                    }),
                    el(ToggleControl, {
                        label: __('Manual rating for this block', 'medijan-reviews-mosaic-for-google'),
                        checked: attributes.useManualRatings, onChange: set('useManualRatings')
                    }),
                    attributes.useManualRatings && el(Fragment, null,
                        el(TextControl, {
                            label: __('Review count', 'medijan-reviews-mosaic-for-google'), type: 'number', min: 0, step: 1,
                            value: attributes.manualCount, onChange: set('manualCount')
                        }),
                        el(TextControl, {
                            label: __('Average rating (1 to 5)', 'medijan-reviews-mosaic-for-google'), inputMode: 'decimal',
                            value: attributes.manualRating, onChange: set('manualRating'),
                            help: __('Leave blank for zero reviews.', 'medijan-reviews-mosaic-for-google')
                        })
                    ),
                    el(ToggleControl, {
                        label: __('Internal link target', 'medijan-reviews-mosaic-for-google'),
                        checked: attributes.profileUrlInternal, onChange: set('profileUrlInternal')
                    }),
                    text('profileUrl', __('Link target', 'medijan-reviews-mosaic-for-google'),
                        __('Leave blank to use the selected profile link.', 'medijan-reviews-mosaic-for-google'),
                        attributes.profileUrlInternal ? '#reviews' : 'https://…'),
                    select('profileLinkMode', __('Link elements', 'medijan-reviews-mosaic-for-google'), {
                        '': __('Use global setting', 'medijan-reviews-mosaic-for-google'),
                        none: __('No link', 'medijan-reviews-mosaic-for-google'), logo: __('Logo only', 'medijan-reviews-mosaic-for-google'),
                        block: __('Entire block', 'medijan-reviews-mosaic-for-google')
                    }),
                    text('profileLinkLabel', __('Screen reader link text', 'medijan-reviews-mosaic-for-google'),
                        __('Leave blank for the default. External links also announce that they open in a new tab.', 'medijan-reviews-mosaic-for-google'))
                ),
                el(PanelBody, { title: __('Layout', 'medijan-reviews-mosaic-for-google') },
                    el(SelectControl, {
                        label: __('Badge template', 'medijan-reviews-mosaic-for-google'),
                        options: [{ value: '', label: __('Inherit', 'medijan-reviews-mosaic-for-google') }, ...choices(window.mjrmBlockSettings?.badgeTemplates || {})],
                        value: window.mjrmBlockSettings?.badgeTemplates?.[savedAttributes.badgeTemplate] ? savedAttributes.badgeTemplate : '', onChange: next => setAttributes({ badgeTemplate: next || undefined, hidden: undefined })
                    }),
                    attributes.badgeTemplate === 'custom' && el('p', { className: 'mj-editor-help' },
                        __('You are responsible for checking that your design follows Google’s guidelines.', 'medijan-reviews-mosaic-for-google'), ' ',
                        el('a', { href: window.mjrmBlockSettings?.brandGuidelinesUrl, target: '_blank', rel: 'noopener noreferrer' },
                            __('Google guidelines for reviews', 'medijan-reviews-mosaic-for-google'))
                    ),
                    el(Button, { variant: 'secondary', onClick: () => setAttributes({
                        ...bases, layoutType: 'flex', columns: 2, logoMarginTop: 0, logoMarginRight: undefined, logoMarginBottom: undefined, logoMarginLeft: undefined, starMarginTop: 0, starMarginRight: undefined, starMarginBottom: undefined, starMarginLeft: undefined, logoAlign: 'left', uniformFontSize: false, font: 'theme',
                        backgroundColor: 'transparent', borderWidth: 0, borderRadius: 8,
                        order: Object.keys(parts), lineBreaks: [], containerMargin: undefined, containerPadding: undefined,
                        containerMarginTop: undefined, containerMarginRight: undefined, containerMarginBottom: undefined, containerMarginLeft: undefined, containerPaddingTop: undefined, containerPaddingRight: undefined, containerPaddingBottom: undefined, containerPaddingLeft: undefined, hidden: window.mjrmBlockSettings?.badgeTemplateHidden?.[attributes.badgeTemplate || 'review-link'] || [],
                        responsive: {}, ...Object.fromEntries(['rating','count','source','date','review','maps','trademark'].flatMap(part =>
                            [[part + 'Text', undefined], [part + 'Size', undefined], [part + 'LineHeight', undefined], [part + 'Bold', undefined], [part + 'Italic', undefined]]))
                    }) }, __('Reset template appearance', 'medijan-reviews-mosaic-for-google')),
                    segments('logoAlign', __('Logo alignment', 'medijan-reviews-mosaic-for-google'), align, '', true),
                    el('div', { className: 'mj-editor-spacing' },
                        el('div', { className: 'mj-editor-label' }, el('strong', null, __('Spacing', 'medijan-reviews-mosaic-for-google')), deviceButtons()),
                        ...[['Margin', __('Margin', 'medijan-reviews-mosaic-for-google')], ['Padding', __('Padding', 'medijan-reviews-mosaic-for-google')]].map(([kind, label]) =>
                            el('fieldset', { key: kind }, el('legend', null, label + ' (px)'),
                                spacingFields('container' + kind, 0, 128, true)
                            )
                        )
                    ),
                    colour('backgroundColor', __('Badge background', 'medijan-reviews-mosaic-for-google')),
                    colour('borderColor', __('Border colour', 'medijan-reviews-mosaic-for-google')),
                    range('borderWidth', __('Border width (px)', 'medijan-reviews-mosaic-for-google'), 0, 12),
                    range('borderRadius', __('Border radius (px)', 'medijan-reviews-mosaic-for-google'), 0, 64),
                    el(SelectControl, {
                        label: __('Starting layout', 'medijan-reviews-mosaic-for-google'), value: value('preset'),
                        options: choices({
                            compact: __('Compact row', 'medijan-reviews-mosaic-for-google'), stacked: __('Centred stack', 'medijan-reviews-mosaic-for-google'),
                            spacious: __('Wide with logo at the end', 'medijan-reviews-mosaic-for-google')
                        }),
                        onChange: preset => {
                            if (device === 'desktop') {
                                setAttributes({ ...bases, ...presets[preset], preset });
                            } else {
                                const { order: sharedOrder, ...layout } = presets[preset];
                                setResponsive({ ...bases, ...layout, preset });
                            }
                        }
                    }),
                    segments('layoutType', __('Layout type', 'medijan-reviews-mosaic-for-google'), [
                        ['flex', __('Flex', 'medijan-reviews-mosaic-for-google'), __('Flex', 'medijan-reviews-mosaic-for-google')],
                        ['grid', __('Grid', 'medijan-reviews-mosaic-for-google'), __('Grid', 'medijan-reviews-mosaic-for-google')]
                    ], __('Choose a row or stack with Flex, or equal columns with Grid.', 'medijan-reviews-mosaic-for-google')),
                    value('layoutType') === 'grid' ? range('columns', __('Grid columns', 'medijan-reviews-mosaic-for-google'), 1, 6) :
                        el(Fragment, null,
                            segments('flow', __('Direction', 'medijan-reviews-mosaic-for-google'), [
                                ['row', '→', __('Horizontal', 'medijan-reviews-mosaic-for-google')], ['column', '↓', __('Vertical', 'medijan-reviews-mosaic-for-google')],
                                ['row-reverse', '←', __('Reverse horizontal', 'medijan-reviews-mosaic-for-google')],
                                ['column-reverse', '↑', __('Reverse vertical', 'medijan-reviews-mosaic-for-google')]
                            ]),
                            segments('wrap', __('Wrap', 'medijan-reviews-mosaic-for-google'), [
                                ['nowrap', '→', __('No wrap', 'medijan-reviews-mosaic-for-google')],
                                ['wrap', '↳', __('Wrap to next line', 'medijan-reviews-mosaic-for-google')],
                                ['wrap-reverse', '↱', __('Reverse wrap', 'medijan-reviews-mosaic-for-google')]
                            ])
                        ),
                    segments('fullWidth', __('Content width', 'medijan-reviews-mosaic-for-google'), [
                        [false, __('Auto', 'medijan-reviews-mosaic-for-google'), __('Automatic width', 'medijan-reviews-mosaic-for-google')],
                        [true, __('Full', 'medijan-reviews-mosaic-for-google'), __('Full width', 'medijan-reviews-mosaic-for-google')]
                    ]),
                    value('layoutType') !== 'grid' && ['row', 'row-reverse'].includes(value('flow')) &&
                        deviceControl('keepPartsTogether', __('Keep text within each element together', 'medijan-reviews-mosaic-for-google'), el(ToggleControl, {
                            label: __('Keep text within each element together', 'medijan-reviews-mosaic-for-google'),
                            checked: Boolean(value('keepPartsTogether')), onChange: next => setResponsive({ keepPartsTogether: next })
                        })),
                    segments('cross', __('Align items', 'medijan-reviews-mosaic-for-google'), [
                        ...flexAlign, ['stretch', '⟷', __('Stretch', 'medijan-reviews-mosaic-for-google')]
                    ]),
                    segments('justify', __('Justify content', 'medijan-reviews-mosaic-for-google'), [
                        ...flexAlign, ['space-between', '•  •', __('Space between', 'medijan-reviews-mosaic-for-google')],
                        ['space-around', '· • ·', __('Space around', 'medijan-reviews-mosaic-for-google')],
                        ['space-evenly', '· · ·', __('Space evenly', 'medijan-reviews-mosaic-for-google')]
                    ]),
                    segments('blockAlign', __('Block alignment', 'medijan-reviews-mosaic-for-google'), align, '', true),
                    segments('textAlign', __('Text alignment', 'medijan-reviews-mosaic-for-google'), align, '', true),
                    range('gap', __('Spacing between elements (px)', 'medijan-reviews-mosaic-for-google'), 0, 64),
                    device !== 'desktop' && el(Button, {
                        variant: 'secondary', onClick: () => setAttributes({ responsive: { ...ownResponsive, [device]: {} } })
                    }, __('Reset device overrides', 'medijan-reviews-mosaic-for-google'))
                ),
                el(PanelBody, { title: __('Visibility and order', 'medijan-reviews-mosaic-for-google'), initialOpen: false },
                    deviceButtons(),
                    ...order.filter(part => parts[part]).map(part => {
                        const index = order.indexOf(part);
                        const breaks = value('lineBreaks') || [];
                        return el('div', { key: part, className: 'mj-editor-order' },
                            el(ToggleControl, {
                                label: parts[part], checked: !hidden.includes(part),
                                onChange: visible => setAttributes({ hidden: visible ? hidden.filter(item => item !== part) : [...hidden, part] })
                            }),
                            el('span', { className: 'mj-order-actions' },
                                el(Button, {
                                    icon: 'editor-break', isPressed: breaks.includes(part),
                                    label: __('Start a new line after', 'medijan-reviews-mosaic-for-google') + ' ' + parts[part],
                                    onClick: () => setResponsive({ lineBreaks: breaks.includes(part) ? breaks.filter(item => item !== part) : [...breaks, part] })
                                }),
                                el(Button, { icon: 'arrow-up-alt2', label: __('Move up', 'medijan-reviews-mosaic-for-google') + ': ' + parts[part], disabled: index === 0, onClick: () => move(index, -1) }),
                                el(Button, { icon: 'arrow-down-alt2', label: __('Move down', 'medijan-reviews-mosaic-for-google') + ': ' + parts[part], disabled: index === order.length - 1, onClick: () => move(index, 1) })
                            )
                        );
                    })
                ),
                el(PanelBody, { title: __('Logo, stars and typography', 'medijan-reviews-mosaic-for-google'), initialOpen: false },
                    el(SelectControl, {
                        label: __('Logo', 'medijan-reviews-mosaic-for-google'),
                        help: __('Link images under Global settings → Logos from the Media Library.', 'medijan-reviews-mosaic-for-google'),
                        options: [{ value: 'global', label: __('Use global setting', 'medijan-reviews-mosaic-for-google') }, ...(window.mjrmBlockSettings?.logos || [])],
                        value: attributes.logo, onChange: next => setAttributes({ logo: next === 'global' ? undefined : next })
                    }),
                    range('logoSize', __('Logo size (px)', 'medijan-reviews-mosaic-for-google'), 12, 160),
                    deviceControl('logoMargin', __('Logo margin (px)', 'medijan-reviews-mosaic-for-google'), spacingFields('logoMargin', -32, 32)),
                    select('starSymbol', __('Star symbol', 'medijan-reviews-mosaic-for-google'), {
                        '': __('Use global setting', 'medijan-reviews-mosaic-for-google'),
                        standard: __('Standard star', 'medijan-reviews-mosaic-for-google'), unicode: __('Character ★', 'medijan-reviews-mosaic-for-google'),
                        custom: __('Custom SVG', 'medijan-reviews-mosaic-for-google')
                    }),
                    attributes.starSymbol === 'custom' && el(Fragment, null,
                        el('label', null, __('Select SVG file', 'medijan-reviews-mosaic-for-google'), ' ', el('input', {
                            type: 'file', accept: '.svg,image/svg+xml',
                            onChange: async ({ currentTarget: input }) => {
                                const file = input.files[0];
                                if (!file) return;
                                if (file.size > 16384) {
                                    input.setCustomValidity(__('SVG files must be 16 KB or smaller.', 'medijan-reviews-mosaic-for-google'));
                                    input.reportValidity();
                                    return;
                                }
                                input.setCustomValidity('');
                                setAttributes({ starSvg: await file.text() });
                            }
                        })),
                        el(TextareaControl, {
                            label: __('Custom SVG code', 'medijan-reviews-mosaic-for-google'),
                            help: __('Use simple SVG vector shapes and a viewBox.', 'medijan-reviews-mosaic-for-google'),
                            value: attributes.starSvg, onChange: set('starSvg')
                        })
                    ),
                    range('starSize', __('Star size (px)', 'medijan-reviews-mosaic-for-google'), 10, 72),
                    deviceControl('starMargin', __('Star margin (px)', 'medijan-reviews-mosaic-for-google'), spacingFields('starMargin', -32, 32)),
                    colour('starColor', __('Star colour', 'medijan-reviews-mosaic-for-google')),
                    deviceControl('font', __('Font family', 'medijan-reviews-mosaic-for-google'), el(SelectControl, {
                        label: __('Font family', 'medijan-reviews-mosaic-for-google'), hideLabelFromVision: true,
                        options: choices({ theme: __('Theme font', 'medijan-reviews-mosaic-for-google'), system: __('System font', 'medijan-reviews-mosaic-for-google'),
                            sans: 'Arial', serif: 'Georgia', mono: __('Monospace', 'medijan-reviews-mosaic-for-google'), custom: __('Custom font', 'medijan-reviews-mosaic-for-google') }),
                        value: value('font'), onChange: next => setResponsive({ font: next })
                    })),
                    value('font') === 'custom' && deviceControl('customFontFamily', __('Custom font family', 'medijan-reviews-mosaic-for-google'), el(TextControl, {
                        label: __('Custom font family', 'medijan-reviews-mosaic-for-google'), hideLabelFromVision: true,
                        help: __('Enter font names separated by commas, for example Josefin Sans, Helvetica, sans-serif. Fonts must already be available on the site or device.', 'medijan-reviews-mosaic-for-google'),
                        maxLength: 512, value: value('customFontFamily') || '',
                        onChange: next => {
                            if (!next && device !== 'desktop') reset('customFontFamily');
                            else setResponsive({ customFontFamily: next || undefined });
                        }
                    })),
                    deviceControl('uniformFontSize', __('Use one font size for all texts', 'medijan-reviews-mosaic-for-google'), el(ToggleControl, {
                        label: __('Use one font size for all texts', 'medijan-reviews-mosaic-for-google'), checked: Boolean(value('uniformFontSize')),
                        onChange: next => setResponsive({ uniformFontSize: next })
                    })),
                    value('uniformFontSize') && range('fontSize', __('Font size (px) for all texts', 'medijan-reviews-mosaic-for-google'), 10, 48),
                    colour('logoColor', __('Logo text colour', 'medijan-reviews-mosaic-for-google'))
                ),
                el(PanelBody, { title: __('Text', 'medijan-reviews-mosaic-for-google'), initialOpen: false },
                    text('ratingText', __('Average rating', 'medijan-reviews-mosaic-for-google'), __('Placeholder: {rating}', 'medijan-reviews-mosaic-for-google'), __('{rating} out of 5', 'medijan-reviews-mosaic-for-google')),
                    text('countText', __('Review count', 'medijan-reviews-mosaic-for-google'), __('Placeholder: {count}', 'medijan-reviews-mosaic-for-google'), __('{count} reviews', 'medijan-reviews-mosaic-for-google')),
                    text('reviewText', __('Reviews link text', 'medijan-reviews-mosaic-for-google'), '', __('View reviews', 'medijan-reviews-mosaic-for-google')),
                    el(TextControl, { label: __('Sample as-of date', 'medijan-reviews-mosaic-for-google'), type: 'date', value: sampleDate, onChange: setSampleDate }),
                    el(TextControl, { label: __('Sample Google Maps text', 'medijan-reviews-mosaic-for-google'), value: sampleMaps, onChange: setSampleMaps, maxLength: 160 }),
                    el('p', { className: 'mj-editor-help' }, __('Sample values are used only in the preview.', 'medijan-reviews-mosaic-for-google')),
                    text('mapsText', __('Google Maps attribution', 'medijan-reviews-mosaic-for-google'), '', 'Google Maps'),
                    text('sourceText', __('Source text', 'medijan-reviews-mosaic-for-google'), '', __('Reviews on Google', 'medijan-reviews-mosaic-for-google')),
                    el(ToggleControl, {
                        label: __('Show trademark notice', 'medijan-reviews-mosaic-for-google'),
                        checked: attributes.showTrademarkNotice ?? Boolean(window.mjrmBlockSettings?.showTrademarkNotice),
                        onChange: set('showTrademarkNotice')
                    }),
                    attributes.showTrademarkNotice !== undefined && el(Button, { variant: 'secondary',
                        onClick: () => setAttributes({ showTrademarkNotice: undefined })
                    }, __('Use global visibility', 'medijan-reviews-mosaic-for-google')),
                    text('trademarkNotice', __('Trademark notice', 'medijan-reviews-mosaic-for-google'), __('Leave blank to use the global text.', 'medijan-reviews-mosaic-for-google')),
                    text('dateText', __('Date label', 'medijan-reviews-mosaic-for-google'), __('Placeholder: {date}', 'medijan-reviews-mosaic-for-google'), __('As of {date}', 'medijan-reviews-mosaic-for-google'))
                ),
                el(PanelBody, { title: __('Size, colours, formatting', 'medijan-reviews-mosaic-for-google'), initialOpen: false },
                    el('div', { className: 'mj-editor-format-device' }, deviceButtons()),
                    ...Object.entries(window.mjrmBlockSettings?.textSizes || {}).map(([part, label]) => {
                        const measurement = (key, title, initialUnit, initialValue) => {
                            const [, amount = '', unit = initialUnit] = /^(\d+(?:\.\d+)?)(px|em|rem)$/.exec(value(key) || '') || [];
                            return el('div', { className: 'mj-editor-measurement' },
                                el('span', { className: 'mj-field-caption' }, title),
                                el('div', { className: 'mj-editor-measurement-inputs' },
                                    el(TextControl, { label: title, hideLabelFromVision: true, type: 'number', min: 0.01, max: 200, step: 0.01, value: amount,
                                        onChange: next => next ? setResponsive({ [key]: next + unit }) : reset(key) }),
                                    el(SelectControl, { label: __('Unit', 'medijan-reviews-mosaic-for-google'), hideLabelFromVision: true, value: unit,
                                        options: choices({ px: 'px', em: 'em', rem: 'rem' }),
                                        onChange: next => setResponsive({ [key]: (amount || (next === 'px' ? '16' : initialValue)) + next }) })
                                )
                            );
                        };
                        const format = (key, buttonLabel, symbol) => el(Button, {
                            variant: 'secondary', size: 'small', isPressed: Boolean(value(key)), label: buttonLabel, showTooltip: true,
                            onClick: () => setResponsive({ [key]: !value(key) })
                        }, symbol);
                        return el('fieldset', { className: 'mj-editor-element-layout', key: part },
                            el('legend', null, label),
                            el('div', { className: 'mj-editor-text-layout' },
                                measurement(part + 'Size', __('Font size', 'medijan-reviews-mosaic-for-google'), 'px', '1'),
                                measurement(part + 'LineHeight', __('Line height', 'medijan-reviews-mosaic-for-google'), 'em', '1.2'),
                                el('div', { className: 'mj-editor-format-actions' },
                                    format(part + 'Bold', __('Bold', 'medijan-reviews-mosaic-for-google'), el('strong', null, 'B')),
                                    format(part + 'Italic', __('Italic', 'medijan-reviews-mosaic-for-google'), el('em', null, 'I')),
                                    colourPicker(part + 'Color', __('Colour', 'medijan-reviews-mosaic-for-google'))
                                )
                            )
                        );
                    })
                )
            ),
            el('div', null, el('div', { className: 'mj-editor-preview mj-editor-preview-' + device }, el(ServerSideRender, {
                block: name,
                attributes: { ...savedAttributes, profileLinkMode: 'none', editorViewport: device, previewDate: sampleDate, previewMapsText: sampleMaps },
                httpMethod: 'POST'
            })))
        );
    }

    function legacyColours(values = {}) {
        const result = { ...values };
        for (const part of ['rating','count','source','date','review','trademark','logo']) {
            const old = ['rating','count'].includes(part) ? values.mainTextColor : values.metaTextColor;
            if (!result[part + 'Color'] && old) result[part + 'Color'] = old;
        }
        if (!result.backgroundColor && values.badgeBackground && values.badgeBackground !== 'transparent') {
            result.backgroundColor = { light: '#ffffff', dark: '#1f1f1f' }[values.badgeBackground] || 'transparent';
        }
        return result;
    }

    function edit(props) {
        const { attributes, setAttributes } = props;
        const profile = window.mjrmBlockSettings?.profileDisplays?.[attributes.profileId] || {};
        const template = window.mjrmBlockSettings?.templateDisplays?.[attributes.badgeTemplate];
        const display = template ? { profileUrl: profile.profileUrl, profileUrlInternal: profile.profileUrlInternal, ...template } : profile;
        const schema = wp.blocks.getBlockType(name)?.attributes || {};
        const explicit = attributes.displayOverrideKeys || [];
        const effective = legacyColours(attributes);
        Object.entries(display).forEach(([key, value]) => {
            if (!explicit.includes(key) && JSON.stringify(effective[key]) === JSON.stringify(schema[key]?.default)) {
                effective[key] = value;
            }
        });
        if (template) effective.badgeTemplate = template.badgeTemplate;
        effective.responsive = {};
        for (const device of ['tablet', 'mobile']) {
            effective.responsive[device] = { ...display.responsive?.[device], ...legacyColours(attributes.responsive?.[device]) };
        }
        if (!explicit.includes('hidden') && JSON.stringify(attributes.hidden) === JSON.stringify(schema.hidden?.default)) {
            const hidden = new Set([...(window.mjrmBlockSettings?.badgeTemplateHidden?.[effective.badgeTemplate || 'review-link'] || []), ...(effective.hidden || [])]);
            for (const [part, state] of Object.entries(display.visibility || {})) {
                if (state === 'hide') hidden.add(part);
                else hidden.delete(part);
            }
            effective.hidden = [...hidden];
        }
        const update = changes => {
            const keys = new Set(explicit);
            Object.entries(changes).forEach(([key, value]) => {
                if (key === 'profileId') return;
                if (value === undefined) keys.delete(key);
                else keys.add(key);
            });
            setAttributes({ ...changes, displayOverrideKeys: [...keys] });
        };
        return el('div', useBlockProps(), el(DisplayControls, { attributes: effective, savedAttributes: attributes, ownResponsive: attributes.responsive || {}, setAttributes: update }));
    }

    const block = { title: __('medijan Reviews Mosaic for Google', 'medijan-reviews-mosaic-for-google'),
        description: __('Display local google review ratings', 'medijan-reviews-mosaic-for-google'), edit, save: () => null };
    wp.blocks.registerBlockType(name, block);
    for (const alias of window.mjrmBlockSettings?.aliases || []) {
        if (!wp.blocks.getBlockType(alias)) {
            wp.blocks.registerBlockType(alias, { ...block, supports: { inserter: false, html: false } });
        }
    }
})();

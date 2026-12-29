(() => {
    'use strict';

    const manager = document.querySelector('[data-social-manager]');
    if (!manager) return;

    const list = manager.querySelector('[data-social-list]');
    const emptyNotice = manager.querySelector('[data-social-empty]');
    const addButton = manager.querySelector('[data-social-add]');
    const template = document.getElementById('kh-social-row-template');
    const config = window.khaghaniSocialAdmin || {};
    const i18n = config.i18n || {};
    const previews = config.builtinPreviews || {};

    if (!list || !template) return;

    const setStatus = (row, text, isError = false) => {
        const box = row.querySelector('[data-social-status]');
        if (!box) return;
        if (!text) {
            box.textContent = '';
            box.hidden = true;
            box.classList.remove('is-error', 'is-success');
            return;
        }
        box.textContent = text;
        box.hidden = false;
        box.classList.toggle('is-error', isError);
        box.classList.toggle('is-success', !isError);
    };

    const renderSvgPreview = (container, svgMarkup) => {
        if (!container || typeof svgMarkup !== 'string' || !svgMarkup.trim()) return;
        const parser = new DOMParser();
        const doc = parser.parseFromString(svgMarkup, 'image/svg+xml');
        const svg = doc.documentElement;
        if (!svg || svg.nodeName.toLowerCase() !== 'svg' || doc.querySelector('parsererror')) return;
        container.replaceChildren(document.importNode(svg, true));
    };

    const renderImagePreview = (container, url) => {
        if (!container || !url) return;
        const img = document.createElement('img');
        img.src = url;
        img.alt = '';
        img.className = 'contact-social-image';
        container.replaceChildren(img);
    };

    const updateRowSvgPreviews = (row, svgMarkup) => {
        row.querySelectorAll('[data-social-preview]').forEach(container => {
            renderSvgPreview(container, svgMarkup);
        });
    };

    const updateRowImagePreviews = (row, url) => {
        row.querySelectorAll('[data-social-preview]').forEach(container => {
            renderImagePreview(container, url);
        });
    };

    const updateBuiltinPreview = (row) => {
        const select = row.querySelector('[data-field="icon_key"]');
        if (!select) return;
        const markup = previews[select.value] || previews.globe || '';
        updateRowSvgPreviews(row, markup);
    };

    const syncIconPanels = (row) => {
        const typeSelect = row.querySelector('[data-field="icon_type"]');
        if (!typeSelect) return;
        const activeType = typeSelect.value;
        row.querySelectorAll('[data-icon-panel]').forEach(panel => {
            panel.hidden = panel.dataset.iconPanel !== activeType;
        });

        const iconIdInput = row.querySelector('[data-field="icon_id"]');
        const hasId = Boolean(iconIdInput && iconIdInput.value);
        row.querySelectorAll('[data-social-clear-icon]').forEach(btn => {
            const panel = btn.closest('[data-icon-panel]');
            btn.hidden = !(hasId && panel && panel.dataset.iconPanel === activeType);
        });

        if (activeType === 'builtin') {
            updateBuiltinPreview(row);
        }
    };

    const reindexRows = () => {
        const rows = Array.from(list.querySelectorAll('[data-social-item]'));
        rows.forEach((row, index) => {
            row.querySelectorAll('[data-field]').forEach(field => {
                const key = field.dataset.field;
                field.name = `khaghani_options[header_1][social_networks][${index}][${key}]`;
            });
            const upBtn = row.querySelector('[data-social-move="up"]');
            const downBtn = row.querySelector('[data-social-move="down"]');
            if (upBtn) upBtn.disabled = index === 0;
            if (downBtn) downBtn.disabled = index === rows.length - 1;
        });
        if (emptyNotice) {
            emptyNotice.hidden = rows.length > 0;
        }
    };

    const clearCustomIcon = (row) => {
        const iconIdInput = row.querySelector('[data-field="icon_id"]');
        const svgFilename = row.querySelector('[data-social-filename]');
        const mediaFilename = row.querySelector('[data-social-media-filename]');
        const fileInput = row.querySelector('[data-social-svg-file]');
        if (iconIdInput) iconIdInput.value = '';
        if (svgFilename) svgFilename.textContent = i18n.noSvg || 'فایلی انتخاب نشده';
        if (mediaFilename) mediaFilename.textContent = i18n.noMedia || 'تصویری انتخاب نشده';
        if (fileInput) fileInput.value = '';
        updateBuiltinPreview(row);
        syncIconPanels(row);
        setStatus(row, '');
    };

    const handleSvgUpload = async (row, file) => {
        if (!file) return;
        const name = (file.name || '').toLowerCase();
        if (!name.endsWith('.svg')) {
            setStatus(row, i18n.svgOnly || 'فقط فایل با پسوند .svg مجاز است.', true);
            return;
        }
        if (file.size > 131072) {
            setStatus(row, i18n.svgTooLarge || 'حجم فایل SVG باید کمتر از ۱۲۸ کیلوبایت باشد.', true);
            return;
        }

        const uploadBtn = row.querySelector('[data-social-upload-svg]');
        if (uploadBtn) uploadBtn.disabled = true;
        setStatus(row, i18n.uploading || 'در حال بررسی امنیتی و بارگذاری SVG...');

        try {
            const formData = new FormData();
            formData.append('action', 'khaghani_upload_social_svg');
            formData.append('nonce', config.nonce || '');
            formData.append('svg_file', file);

            const response = await fetch(config.ajaxUrl || window.ajaxurl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            });
            const payload = await response.json();

            if (!response.ok || !payload || !payload.success || !payload.data) {
                const msg = payload && payload.data && payload.data.message
                    ? payload.data.message
                    : (i18n.uploadError || 'بارگذاری فایل SVG ناموفق بود.');
                setStatus(row, msg, true);
                return;
            }

            const iconIdInput = row.querySelector('[data-field="icon_id"]');
            const filenameEl = row.querySelector('[data-social-filename]');
            if (iconIdInput) iconIdInput.value = String(payload.data.attachment_id || '');
            if (filenameEl) filenameEl.textContent = payload.data.filename || file.name;
            if (payload.data.svg) updateRowSvgPreviews(row, payload.data.svg);
            syncIconPanels(row);
            setStatus(row, i18n.uploadSuccess || 'آیکون SVG پس از پاک‌سازی امنیتی ذخیره شد.', false);
        } catch (_err) {
            setStatus(row, i18n.uploadError || 'بارگذاری فایل SVG ناموفق بود.', true);
        } finally {
            if (uploadBtn) uploadBtn.disabled = false;
            const fileInput = row.querySelector('[data-social-svg-file]');
            if (fileInput) fileInput.value = '';
        }
    };

    const handleMediaPicker = (row) => {
        if (!window.wp || !window.wp.media) {
            setStatus(row, i18n.mediaUnavailable || 'کتابخانه رسانه وردپرس در دسترس نیست.', true);
            return;
        }
        const frame = window.wp.media({
            title: i18n.mediaTitle || 'انتخاب آیکون یا تصویر شبکه اجتماعی',
            button: { text: i18n.mediaButton || 'استفاده از این تصویر' },
            multiple: false,
            library: { type: 'image' }
        });

        frame.on('select', () => {
            const selection = frame.state().get('selection').first();
            if (!selection) return;
            const attachment = selection.toJSON();
            const iconIdInput = row.querySelector('[data-field="icon_id"]');
            const filenameEl = row.querySelector('[data-social-media-filename]');
            const thumbUrl = attachment.sizes && attachment.sizes.thumbnail
                ? attachment.sizes.thumbnail.url
                : attachment.url;

            if (iconIdInput) iconIdInput.value = String(attachment.id || '');
            if (filenameEl) filenameEl.textContent = attachment.filename || attachment.title || ('#' + attachment.id);
            if (thumbUrl) updateRowImagePreviews(row, thumbUrl);
            syncIconPanels(row);
            setStatus(row, '');
        });

        frame.open();
    };

    if (addButton) {
        addButton.addEventListener('click', () => {
            const fragment = template.content.cloneNode(true);
            list.appendChild(fragment);
            const newRow = list.lastElementChild;
            reindexRows();
            if (newRow) {
                syncIconPanels(newRow);
                const labelInput = newRow.querySelector('[data-field="label"]');
                if (labelInput) labelInput.focus();
            }
        });
    }

    list.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const row = target.closest('[data-social-item]');
        if (!row) return;

        const moveBtn = target.closest('[data-social-move]');
        if (moveBtn) {
            const dir = moveBtn.getAttribute('data-social-move');
            if (dir === 'up' && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
                reindexRows();
            } else if (dir === 'down' && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
                reindexRows();
            }
            return;
        }

        if (target.closest('[data-social-remove]')) {
            row.remove();
            reindexRows();
            return;
        }

        if (target.closest('[data-social-upload-svg]')) {
            const fileInput = row.querySelector('[data-social-svg-file]');
            if (fileInput) fileInput.click();
            return;
        }

        if (target.closest('[data-social-pick-media]')) {
            handleMediaPicker(row);
            return;
        }

        if (target.closest('[data-social-clear-icon]')) {
            clearCustomIcon(row);
        }
    });

    list.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        const row = target.closest('[data-social-item]');
        if (!row) return;

        if (target.matches('[data-field="icon_type"]')) {
            setStatus(row, '');
            syncIconPanels(row);
            return;
        }

        if (target.matches('[data-field="icon_key"]')) {
            updateBuiltinPreview(row);
            return;
        }

        if (target.matches('[data-field="enabled"]') && target instanceof HTMLInputElement) {
            row.classList.toggle('is-disabled', !target.checked);
            return;
        }

        if (target.matches('[data-social-svg-file]') && target instanceof HTMLInputElement && target.files && target.files[0]) {
            handleSvgUpload(row, target.files[0]);
        }
    });

    list.addEventListener('input', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || !target.matches('[data-field="label"]')) return;
        const row = target.closest('[data-social-item]');
        if (!row) return;
        const heading = row.querySelector('[data-social-heading]');
        if (heading) {
            heading.textContent = target.value.trim() || i18n.defaultTitle || 'شبکه اجتماعی جدید';
        }
    });

    Array.from(list.querySelectorAll('[data-social-item]')).forEach(syncIconPanels);
    reindexRows();
})();

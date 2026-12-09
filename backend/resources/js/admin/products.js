/**
 * resources/js/admin/products.js
 *
 * Product create / edit form JS:
 *   - FilePond image upload (custom server config)
 *   - Category → variant attributes AJAX
 *   - GTIN duplicate check
 *   - Generate variant combinations
 *   - Variant row add / remove
 *   - Character counters
 *   - Countries enable / disable all
 *   - SEO preview live update
 *   - AJAX PUT submit for edit mode
 */

import $ from 'jquery';
import Sortable from 'sortablejs';
window.Sortable = Sortable;
import FilePond, { registerPlugin } from 'filepond';
import filepondLabels from '../shared/filepond-labels.js';
import FilePondPluginImagePreview from 'filepond-plugin-image-preview';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';
// Safe re-registration (file-upload.js may already have registered some plugins)
try { registerPlugin(FilePondPluginImagePreview, FilePondPluginFileValidateType, FilePondPluginFileValidateSize); } catch (_) { }

// ─── Helpers ──────────────────────────────────────────────────────────────────

function esc(str) {
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(String(str ?? '')));
    return d.innerHTML;
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function isEditMode() {
    return $('#form-mode').val() === 'edit';
}

function parseUploadServerId(response) {
    let payload = response;


    if (typeof response === 'string') {
        try {
            payload = JSON.parse(response);
        } catch (_) {
            payload = response;
        }
    }

    if (payload && typeof payload === 'object') {
        if (typeof payload.id === 'string' && payload.id.length > 0) {
            return payload.id;
        }

        if (Array.isArray(payload.ids) && payload.ids.length > 0 && typeof payload.ids[0] === 'string') {
            return payload.ids[0];
        }

        if (payload.data && typeof payload.data.id === 'string' && payload.data.id.length > 0) {
            return payload.data.id;
        }
    }

    return typeof response === 'string' ? response.trim() : '';
}

// ─── Init ─────────────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', function () {
    window.__variantRowAttributes = Object.assign({}, window.__initialVariantAttributes || {});

    initCharCounters();
    initGtinCheck();
    initCategoryAttributes();
    initGenerateVariants();
    initVariantTableEvents();
    initPrefillVariants();
    initBulkUploadModal();
    initVariantNameModal();
    initCountryToggles();
    initSeoPreview();
    initFilePond();
    initVariantsRequiredGuard();
    initFormSubmit();
    initHighlightRows();
    initSpecificationRows();
});

// ─── Character counters ───────────────────────────────────────────────────────

function initCharCounters() {
    document.querySelectorAll('[data-char-counter]').forEach(function (counter) {
        const fieldId = counter.dataset.charCounter;
        const max = parseInt(counter.dataset.max, 10) || 0;
        const field = document.getElementById(fieldId);
        if (!field) return;

        function update() {
            const len = field.value.length;
            counter.textContent = len + ' / ' + max;
            counter.classList.toggle('text-red-600', max > 0 && len > max * 0.9);
        }

        field.addEventListener('input', update);
        update();
    });
}

// ─── GTIN duplicate check ─────────────────────────────────────────────────────

function initGtinCheck() {
    let gtinTimer;
    $(document).on('input', '#gtin-input', function () {
        clearTimeout(gtinTimer);
        const gtin = $(this).val().trim();
        $('#gtin-warning').addClass('hidden').empty();

        if (gtin.length !== 13) return;

        gtinTimer = setTimeout(function () {
            $.ajax({
                url: document.querySelector('meta[name="check-duplicate-url"]')?.content
                    || window.location.pathname.replace(/\/(create|[^/]+\/edit).*/, '') + '/check-duplicate',
                data: { gtin },
            }).done(function (res) {
                const data = res.data;
                if (!data.exists) return;

                const product = data.product;

                // Show inline warning
                const T = window.TRANSLATIONS || {};
                const $warn = $('#gtin-warning');
                $warn.html(
                    '<strong>' + esc(T.duplicateBarcodePrefix || 'Duplicate barcode:') + '</strong> ' + esc(product.name_en) +
                    ' <span class="text-xs opacity-70">(' + esc(product.status) + ')</span> — ' +
                    '<a href="' + esc(product.url) + '" target="_blank" class="underline font-medium">' + esc(T.viewProduct || 'View product') + '</a>'
                ).removeClass('hidden');

                // Also show Alpine modal
                const root = document.querySelector('[x-data]');
                if (root && root._x_dataStack) {
                    root._x_dataStack[0].duplicateProduct = product;
                    root._x_dataStack[0].showDuplicate = true;
                }
            });
        }, 600);
    });
}

// ─── Category → variant attributes ───────────────────────────────────────────

function initCategoryAttributes() {
    // Use Select2 change event bubbled to hidden input
    $(document).on('change', '[name="category_id"]', function () {
        const catId = $(this).val();
        const $container = $('#variant-attributes-container');

        if (!catId) {
            $container.find('[data-select2-init]').each(function () {
                try { $(this).select2('destroy'); } catch (_) { /* not initialized */ }
            });
            $container.empty();
            return;
        }

        // Seller panels (client item 14) expose their own endpoint with a placeholder id.
        const url = window.__categoryAttributesUrl
            ? window.__categoryAttributesUrl.replace('00000000-0000-0000-0000-000000000000', encodeURIComponent(catId))
            : '/categories/' + encodeURIComponent(catId) + '/attributes';

        $.get(url).done(function (res) {
            const attrs = res.data ?? [];

            $container.find('[data-select2-init]').each(function () {
                try { $(this).select2('destroy'); } catch (_) { /* not initialized */ }
            });
            $container.empty();

            if (attrs.length === 0) {
                const msg = (window.TRANSLATIONS || {}).noVariantAttrsForCategory || 'No variant attributes for this category.';
                $container.html('<p class="text-sm text-gray-400 italic col-span-3">' + esc(msg) + '</p>');
                return;
            }

            attrs.forEach(function (attr) {
                const options = (attr.values || []).map(function (v) {
                    return '<option value="' + esc(v.id) + '">' + esc(v.value || v.value_en) + '</option>';
                }).join('');

                $container.append(
                    '<div class="variant-attr-group" data-attr-id="' + esc(attr.id) + '">' +
                    '<label class="block text-xs font-medium text-gray-500 mb-1">' + esc(attr.name || attr.name_en) + '</label>' +
                    '<select multiple data-select2-init class="variant-attr-values w-full" data-attr-id="' + esc(attr.id) + '">' +
                    options +
                    '</select>' +
                    '</div>'
                );
            });

            if (window.initSelect2) {
                window.initSelect2($container);
            }
        });
    });
}

// ─── Generate variant combinations ───────────────────────────────────────────

function initGenerateVariants() {
    $(document).on('click', '#generate-variants-btn', function () {
        const T = window.TRANSLATIONS || {};
        const valueIds = [];
        document.querySelectorAll('.variant-attr-values').forEach(function (sel) {
            ($(sel).val() || []).forEach(function (v) {
                valueIds.push(v);
            });
        });

        if (valueIds.length === 0) {
            window.Toast && window.Toast.warning(T.selectVariantAttributeFirst || 'Select at least one attribute value first.');
            return;
        }

        const $btn = $(this).prop('disabled', true).text(T.generatingEllipsis || 'Generating…');

        $.ajax({
            url: window.location.pathname.replace(/\/(create|[^/]+\/edit).*/, '') + '/generate-variants',
            method: 'POST',
            data: { value_ids: valueIds },
        })
            .done(function (res) {
                renderVariantRows(res.data ?? []);
            })
            .fail(function () {
                window.Toast && window.Toast.error(T.generateVariantsFailed || 'Failed to generate variants.');
            })
            .always(function () {
                $btn.prop('disabled', false).text(T.generateCombinations || 'Generate combinations');
            });
    });
}

function variantComboKey(v) {
    return (v.attributes || [])
        .map(function (a) { return a.value_id; })
        .slice()
        .sort()
        .join('|');
}

function productNameEn() {
    return ($('#name_en').val() || '').trim();
}

function productNameAr() {
    return ($('#name_ar').val() || '').trim();
}

function buildVariantRowHtml(i, key, v) {
    const T = window.TRANSLATIONS || {};
    const skuPlaceholder = esc(T.skuAutoGeneratePlaceholder || 'Auto-generate');
    const removeLabel = esc(T.removeLabel || 'Remove');
    const nameEn = productNameEn();
    const nameAr = productNameAr();
    const detailEn = v.name || '';
    const detailAr = v.name_ar || '';

    const displayName = esc((nameEn + ' ' + detailEn).trim());

    return `
<tr class="variant-row hover:bg-gray-50" data-row-index="${i}" data-combo-key="${esc(key)}">
  <td class="px-4 py-3 font-medium text-gray-800 min-w-[220px]">
    <div class="space-y-1">
      <button type="button" class="edit-variant-name-btn hover:underline hover:text-primary-700 text-start"
        data-product-name-en="${esc(nameEn)}" data-product-name-ar="${esc(nameAr)}"
        title="${esc(T.editVariantName || 'Click to edit variant name')}">
        <span class="variant-name-display">${displayName}</span>
      </button>
    </div>
    <input type="hidden" name="variants[${i}][variant_name]" value="${esc(detailEn)}" class="variant-name-en-input" />
    <input type="hidden" name="variants[${i}][variant_name_ar]" value="${esc(detailAr)}" class="variant-name-ar-input" />
  </td>
  <td class="px-4 py-3"><input type="text" name="variants[${i}][sku]" value="${esc(v.sku)}" placeholder="${skuPlaceholder}" class="form-input text-sm py-1.5 w-full" /></td>
  <td class="px-4 py-3"><input type="text" name="variants[${i}][slug]" value="${esc(v.slug || '')}" maxlength="255" class="form-input text-sm py-1.5 w-full variant-slug-input" /></td>
  <td class="px-4 py-3"><input type="text" name="variants[${i}][barcode]" value="${esc(v.barcode)}" class="form-input text-sm py-1.5 w-full" /></td>
  <td class="px-4 py-3"><input type="number" name="variants[${i}][weight_grams]" value="${esc(v.weight_grams)}" min="0" class="form-input text-sm py-1.5 w-full" /></td>
  <td class="px-4 py-3">
    <span class="text-xs text-gray-400 italic">${esc(T.pendingUrlHint || 'Save the product to generate a URL')}</span>
  </td>
  <td class="px-4 py-3 text-center">
    <input type="radio" name="variants_default" value="${i}" class="text-primary-600 border-gray-300 variant-default-radio" ${v.is_default ? 'checked' : ''} />
    <input type="hidden" name="variants[${i}][is_default]" value="${v.is_default ? '1' : '0'}" class="default-flag" />
  </td>
  <td class="px-4 py-3 text-center">
    <input type="checkbox" name="variants[${i}][is_active]" value="1" class="rounded text-primary-600 border-gray-300" ${v.is_active ? 'checked' : ''} />
  </td>
  <td class="px-4 py-3 text-center">
    <button type="button" class="manage-variant-images inline-flex items-center gap-1.5 px-2 py-1 rounded-lg border border-gray-200 text-xs text-gray-600 hover:border-primary-300 hover:text-primary-700 transition-colors"
      data-pending="1" data-variant-index="${i}" data-variant-name="${esc((nameEn + ' ' + detailEn).trim())}">
      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3 12v-3a3 3 0 0 1 3-3h3m12 0v3m0-3h-3m-9 0h3m6 0v3m0-3h-3M3 15v3a3 3 0 0 0 3 3h3m12-6v3a3 3 0 0 1-3 3h-3"/>
      </svg>
      <span class="variant-images-count">0</span>
    </button>
    <div class="variant-image-ids-container hidden" data-index="${i}"></div>
  </td>
  <td class="px-4 py-3">
    <button type="button" class="remove-variant-row text-gray-400 hover:text-red-600 transition-colors" title="${removeLabel}">
      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
      </svg>
    </button>
  </td>
</tr>`;
}

// Syncs the variants table against a freshly generated combination set: rows whose
// combination is no longer selected are removed, rows whose combination is still
// selected are left untouched (keeping any entered SKU/barcode/pending images), and
// only genuinely new combinations get appended as new rows.
function renderVariantRows(variants) {
    const $tbody = $('#variants-tbody');

    const incoming = new Map();
    variants.forEach(function (v) {
        incoming.set(variantComboKey(v), v);
    });

    let nextIndex = 0;
    $tbody.find('tr.variant-row[data-row-index]').each(function () {
        const idx = parseInt($(this).attr('data-row-index'), 10);
        if (!isNaN(idx) && idx >= nextIndex) nextIndex = idx + 1;
    });

    $tbody.find('tr.variant-row').each(function () {
        const $row = $(this);
        const key = $row.attr('data-combo-key');

        // Rows with no tracked combination key (e.g. server-rendered saved variants
        // on the edit page) are always replaced on regenerate — unchanged behavior.
        if (key === undefined || !incoming.has(key)) {
            const idx = parseInt($row.attr('data-row-index'), 10);
            if (!isNaN(idx) && window.__pendingVariantImages) {
                delete window.__pendingVariantImages[idx];
            }
            if (!isNaN(idx) && window.__variantRowAttributes) {
                delete window.__variantRowAttributes[idx];
            }
            $row.remove();
            return;
        }

        incoming.delete(key);
    });

    const hadNoRows = $tbody.find('tr.variant-row').length === 0;
    let isFirstAppended = hadNoRows;

    incoming.forEach(function (v) {
        const i = nextIndex++;
        const key = variantComboKey(v);
        $tbody.append(buildVariantRowHtml(i, key, Object.assign({}, v, { is_default: isFirstAppended })));
        window.__variantRowAttributes = window.__variantRowAttributes || {};
        window.__variantRowAttributes[i] = v.attributes || [];
        isFirstAppended = false;
    });

    if ($tbody.find('tr.variant-row').length === 0) {
        $('#no-variants-msg').removeClass('hidden');
    } else {
        $('#no-variants-msg').addClass('hidden');
    }
}

// ─── Prefilled variant rows (seller product request edit, client item 14) ────

function initPrefillVariants() {
    const variants = window.__prefillVariants || [];
    if (variants.length === 0) return;

    const $tbody = $('#variants-tbody');
    window.__pendingVariantImages = window.__pendingVariantImages || {};

    variants.forEach(function (v, i) {
        $tbody.append(buildVariantRowHtml(i, '', v));
        window.__pendingVariantImages[i] = v.images || [];
        if (typeof window.syncPendingVariantImageInputs === 'function') {
            window.syncPendingVariantImageInputs(i);
        }
    });

    $('#no-variants-msg').addClass('hidden');
}

// ─── Variant table: row remove + default radio sync ──────────────────────────

function initVariantTableEvents() {
    // Remove row
    $(document).on('click', '.remove-variant-row', async function () {
        const $btn = $(this);
        const $row = $btn.closest('tr.variant-row');
        const idx = $row.attr('data-row-index');
        const deleteUrl = $btn.data('delete-url');

        const removeRow = function () {
            if (idx !== undefined) {
                if (window.__pendingVariantImages) delete window.__pendingVariantImages[idx];
                if (window.__variantRowAttributes) delete window.__variantRowAttributes[idx];
            }

            $row.remove();
            reindexVariantRows();
            if ($('#variants-tbody tr.variant-row').length === 0) {
                $('#no-variants-msg').removeClass('hidden');
            }
        };

        // Unsaved/new rows have no delete-url (not yet persisted) — remove locally.
        if (!deleteUrl) {
            removeRow();
            return;
        }

        const confirmed = window.confirmDelete
            ? await window.confirmDelete(window.TRANSLATIONS?.deleteVariantQuestion || 'Delete this variant?', { title: window.TRANSLATIONS?.deleteVariantTitle })
            : confirm('Delete this variant?');
        if (!confirmed) return;

        $.ajax({ url: deleteUrl, method: 'DELETE' })
            .done(function (res) {
                window.Toast && window.Toast.success(res.message);
                removeRow();
            })
            .fail(async function (xhr) {
                const data = xhr.responseJSON || {};

                if (xhr.status === 409 && data.has_listings) {
                    const hideConfirmed = window.confirmDialog
                        ? await window.confirmDialog({ title: window.TRANSLATIONS?.deleteVariantTitle, text: data.message, icon: 'warning', confirmButtonText: window.TRANSLATIONS?.hideInstead || 'Hide instead' })
                        : confirm(data.message);

                    if (hideConfirmed) {
                        $.ajax({ url: $btn.data('hide-url'), method: 'PATCH' })
                            .done(function (res) {
                                window.Toast && window.Toast.success(res.message);
                                window.location.reload();
                            })
                            .fail(function (hxhr) {
                                window.Toast && window.Toast.error(hxhr.responseJSON?.message);
                            });
                    }
                    return;
                }

                window.Toast && window.Toast.error(data.message || 'Delete failed.');
            });
    });

    // Unhide a hidden variant
    $(document).on('click', '.unhide-variant-row', function () {
        $.ajax({ url: $(this).data('hide-url'), method: 'PATCH' })
            .done(function (res) {
                window.Toast && window.Toast.success(res.message);
                window.location.reload();
            })
            .fail(function (xhr) {
                window.Toast && window.Toast.error(xhr.responseJSON?.message);
            });
    });

    // Sync default radio → hidden is_default flags
    $(document).on('change', '.variant-default-radio', function () {
        $('#variants-tbody .default-flag').val('0');
        $(this).closest('tr').find('.default-flag').val('1');
    });

    // Regenerate slug (AJAX)
    $(document).on('click', '.regenerate-variant-slug', function () {
        const T = window.TRANSLATIONS || {};
        const $btn = $(this).prop('disabled', true);
        const variantId = $btn.data('variant-id');
        const $slugInput = $btn.closest('tr').find('.variant-slug-input');

        if (!variantId) {
            $btn.prop('disabled', false);
            return;
        }

        $.ajax({
            url: $btn.data('regenerate-url'),
            method: 'PATCH',
        })
            .done(function (res) {
                if (res.success) {
                    $slugInput.val(res.new_slug);
                    window.Toast && window.Toast.success(T.regenerateSlugSuccess || 'Slug regenerated.');
                }
            })
            .fail(function () {
                window.Toast && window.Toast.error(T.regenerateSlugFailed || 'Failed to regenerate slug.');
            })
            .always(function () {
                $btn.prop('disabled', false);
            });
    });
}

function reindexVariantRows() {
    const remappedImages = {};
    const remappedAttrs = {};

    $('#variants-tbody tr.variant-row').each(function (i) {
        const $row = $(this);
        const oldIndex = $row.attr('data-row-index');

        $row.find('input[name^="variants["]').each(function () {
            this.name = this.name.replace(/variants\[\d+\]/, 'variants[' + i + ']');
        });
        $row.find('[name="variants_default"]').val(i);

        $row.attr('data-row-index', i);
        $row.find('.manage-variant-images').attr('data-variant-index', i);
        $row.find('.variant-image-ids-container').attr('data-index', i);

        if (oldIndex !== undefined && window.__pendingVariantImages && window.__pendingVariantImages[oldIndex]) {
            remappedImages[i] = window.__pendingVariantImages[oldIndex];
        }
        if (oldIndex !== undefined && window.__variantRowAttributes && window.__variantRowAttributes[oldIndex]) {
            remappedAttrs[i] = window.__variantRowAttributes[oldIndex];
        }
    });

    if (window.__pendingVariantImages) {
        window.__pendingVariantImages = remappedImages;
    }
    if (window.__variantRowAttributes) {
        window.__variantRowAttributes = remappedAttrs;
    }
}

// ─── Edit variant name modal ──────────────────────────────────────────────────

let $activeVariantNameRow = null;

function initVariantNameModal() {
    $(document).on('click', '.edit-variant-name-btn', function () {
        openVariantNameModal($(this).closest('tr.variant-row'));
    });

    $(document).on('click', '#variant-name-close, #variant-name-cancel, #variant-name-backdrop', function () {
        closeVariantNameModal();
    });

    $(document).on('click', '#variant-name-save', function () {
        saveVariantNameModal();
    });

    // Enter key submits, Escape closes
    $(document).on('keydown', '#variant-name-modal-en, #variant-name-modal-ar', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            saveVariantNameModal();
        }
    });
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && !$('#variant-name-modal').hasClass('hidden')) {
            closeVariantNameModal();
        }
    });
}

function openVariantNameModal($row) {
    const $btn = $row.find('.edit-variant-name-btn');
    const nameEn = $btn.data('product-name-en') || '';
    const nameAr = $btn.data('product-name-ar') || '';

    $activeVariantNameRow = $row;

    $('#variant-name-modal-prefix-en').text(nameEn).attr('title', nameEn);
    $('#variant-name-modal-prefix-ar').text(nameAr).attr('title', nameAr);
    $('#variant-name-modal-en').val($row.find('.variant-name-en-input').val() || '');
    $('#variant-name-modal-ar').val($row.find('.variant-name-ar-input').val() || '');

    $('#variant-name-modal').removeClass('hidden').addClass('flex');
    $('#variant-name-modal-en').trigger('focus');
}

function closeVariantNameModal() {
    $('#variant-name-modal').addClass('hidden').removeClass('flex');
    $activeVariantNameRow = null;
}

function saveVariantNameModal() {
    if (!$activeVariantNameRow) {
        closeVariantNameModal();
        return;
    }

    const $row = $activeVariantNameRow;
    const $btn = $row.find('.edit-variant-name-btn');
    const nameEn = ($btn.data('product-name-en') || '').toString();
    const detailEn = ($('#variant-name-modal-en').val() || '').trim();
    const detailAr = ($('#variant-name-modal-ar').val() || '').trim();

    $row.find('.variant-name-en-input').val(detailEn);
    $row.find('.variant-name-ar-input').val(detailAr);
    $row.find('.variant-name-display').text([nameEn, detailEn].filter(Boolean).join(' '));
    $row.find('.manage-variant-images').attr('data-variant-name', [nameEn, detailEn].filter(Boolean).join(' '));

    closeVariantNameModal();
}

// ─── Bulk upload variant images ──────────────────────────────────────────────

function initBulkUploadModal() {
    $(document).on('click', '#bulk-upload-variant-images-btn', function () {
        openBulkUploadModal();
    });

    $(document).on('click', '#bulk-upload-close, #bulk-upload-cancel, #bulk-upload-backdrop', function () {
        closeBulkUploadModal();
    });

    $(document).on('click', '#bulk-upload-apply', function () {
        applyBulkUpload($(this));
    });
}

function openBulkUploadModal() {
    const $target = $('#bulk-upload-target');
    $target.find('option:not([value="all"])').remove();

    const seen = new Set();
    $('#variants-tbody tr.variant-row').each(function () {
        const idx = $(this).attr('data-row-index');
        const attrs = (window.__variantRowAttributes && window.__variantRowAttributes[idx]) || [];
        attrs.forEach(function (a) {
            if (seen.has(a.value_id)) return;
            seen.add(a.value_id);
            $target.append(
                '<option value="' + esc(a.value_id) + '">' + esc(a.attr_name) + ': ' + esc(a.value_name) + '</option>'
            );
        });
    });

    $('#bulk-upload-files').val('');
    $('#bulk-upload-status').addClass('hidden').text('');
    $('#bulk-upload-apply').prop('disabled', false);
    $('#bulk-upload-modal').removeClass('hidden').addClass('flex');
}

function closeBulkUploadModal() {
    $('#bulk-upload-modal').addClass('hidden').removeClass('flex');
}

function applyBulkUpload($btn) {
    const T = window.TRANSLATIONS || {};
    const files = document.getElementById('bulk-upload-files').files;

    if (!files || files.length === 0) {
        window.Toast && window.Toast.warning(T.selectImagesFirst || 'Choose at least one image first.');
        return;
    }

    const target = $('#bulk-upload-target').val();

    const $rows = $('#variants-tbody tr.variant-row').filter(function () {
        if (target === 'all') return true;
        const idx = $(this).attr('data-row-index');
        const attrs = (window.__variantRowAttributes && window.__variantRowAttributes[idx]) || [];
        return attrs.some(function (a) { return String(a.value_id) === String(target); });
    });

    if ($rows.length === 0) {
        window.Toast && window.Toast.warning(T.noMatchingVariants || 'No variants match that selection.');
        return;
    }

    const $status = $('#bulk-upload-status').removeClass('hidden');
    const total = $rows.length;
    let completed = 0;

    const progressText = function () {
        return (T.bulkUploadProgress || 'Uploading images… ({done}/{total})')
            .replace('{done}', completed)
            .replace('{total}', total);
    };

    $btn.prop('disabled', true);
    $status.text(progressText());

    const uploadForRow = function ($row) {
        const $imgBtn = $row.find('.manage-variant-images');
        const isPending = !!$imgBtn.data('pending');
        const formData = new FormData();
        Array.from(files).forEach(function (file) { formData.append('images[]', file); });

        if (!isPending) {
            formData.append('variant_id', $imgBtn.data('variant-id'));
        }

        return $.ajax({
            url: window.__productImagesUploadUrl,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        }).done(function (res) {
            const ids = res.ids || [];
            const urls = res.urls || [];

            if (isPending) {
                const idx = $imgBtn.data('variant-index');
                window.__pendingVariantImages = window.__pendingVariantImages || {};
                window.__pendingVariantImages[idx] = window.__pendingVariantImages[idx] || [];
                ids.forEach(function (id, i) {
                    window.__pendingVariantImages[idx].push({ id: id, url: urls[i], is_primary: false });
                });
                syncPendingVariantImageInputs(idx);
            } else {
                const $count = $imgBtn.find('.variant-images-count');
                $count.text((parseInt($count.text(), 10) || 0) + ids.length);
            }
        }).always(function () {
            completed++;
            $status.text(progressText());
        });
    };

    // Sequential (not parallel) so upload progress stays readable and the server
    // isn't hit with N × files.length simultaneous multipart requests.
    let chain = $.Deferred().resolve().promise();
    $rows.each(function () {
        const $row = $(this);
        chain = chain.then(function () {
            return uploadForRow($row);
        });
    });

    chain
        .done(function () {
            window.Toast && window.Toast.success(T.bulkUploadSuccess || 'Images applied to the selected variants.');
            closeBulkUploadModal();
        })
        .fail(function () {
            window.Toast && window.Toast.error(T.bulkUploadFailed || 'Some images failed to upload.');
        })
        .always(function () {
            $btn.prop('disabled', false);
        });
}

// ─── Highlights repeater ──────────────────────────────────────────────────────

function initHighlightRows() {
    $(document).on('click', '#add-highlight-row', function () {
        const i = $('#highlights-rows .highlight-row').length;
        const removeLabel = esc((window.TRANSLATIONS || {}).removeLabel || 'Remove');
        const specT = window.TRANSLATIONS || {};
        const enLabel = esc((window.TRANSLATIONS || {}).highlightEnLabel || 'Highlight (EN)');
        const arLabel = esc((window.TRANSLATIONS || {}).highlightArLabel || 'Highlight (AR)');
        const enPlaceholder = esc((window.TRANSLATIONS || {}).highlightEnPlaceholder || 'e.g. Water resistant up to 50 meters');
        const arPlaceholder = esc((window.TRANSLATIONS || {}).highlightArPlaceholder || 'مثال: مقاوم للماء حتى 50 متر');
        const row = `
<div class="highlight-row flex gap-3 items-start">
  <input type="hidden" name="highlights[${i}][id]" value="">
  <div class="flex-1">
    <label class="block text-xs text-gray-500 mb-1">${enLabel}</label>
    <input type="text" name="highlights[${i}][text_en]" placeholder="${enPlaceholder}" dir="ltr" maxlength="500" class="form-input text-sm py-1.5 w-full" />
  </div>
  <div class="flex-1">
    <label class="block text-xs text-gray-500 mb-1">${arLabel}</label>
    <input type="text" name="highlights[${i}][text_ar]" placeholder="${arPlaceholder}" dir="rtl" maxlength="500" class="form-input text-sm py-1.5 w-full" />
  </div>
  <button type="button" class="remove-highlight-row mt-5 shrink-0 text-gray-400 hover:text-red-600 transition-colors p-2" title="${removeLabel}">
    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
      <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
    </svg>
  </button>
</div>`;
        $('#highlights-rows').append(row);
    });

    $(document).on('click', '.remove-highlight-row', function () {
        $(this).closest('.highlight-row').remove();
        reindexRows('#highlights-rows', '.highlight-row', 'highlights');
    });
}

// ─── Specifications repeater ─────────────────────────────────────────────────

function initSpecificationRows() {
    $(document).on('click', '#add-specification-row', function () {
        const i = $('#specifications-rows .specification-row').length;
        const removeLabel = esc((window.TRANSLATIONS || {}).removeLabel || 'Remove');
        const row = `
<div class="flex gap-3 items-start specification-row">
  <input type="hidden" name="specifications[${i}][id]" value="">
  <div class="flex-1">
    <label class="block text-xs text-gray-500 mb-1">${esc(specT.specKeyEn || 'Key (EN)')}</label>
    <input type="text" name="specifications[${i}][key_en]" dir="ltr" maxlength="255" placeholder="e.g. Material" class="w-full border-gray-300 rounded-md text-sm" />
  </div>
  <div class="flex-1">
    <label class="block text-xs text-gray-500 mb-1">${esc(specT.specKeyAr || 'Key (AR)')}</label>
    <input type="text" name="specifications[${i}][key_ar]" dir="rtl" maxlength="255" placeholder="مثال: المادة" class="w-full border-gray-300 rounded-md text-sm" />
  </div>
  <div class="flex-1">
    <label class="block text-xs text-gray-500 mb-1">${esc(specT.specValueEn || 'Value (EN)')}</label>
    <input type="text" name="specifications[${i}][value_en]" dir="ltr" maxlength="500" placeholder="e.g. 100% Cotton" class="w-full border-gray-300 rounded-md text-sm" />
  </div>
  <div class="flex-1">
    <label class="block text-xs text-gray-500 mb-1">${esc(specT.specValueAr || 'Value (AR)')}</label>
    <input type="text" name="specifications[${i}][value_ar]" dir="rtl" maxlength="500" placeholder="مثال: قطن 100%" class="w-full border-gray-300 rounded-md text-sm" />
  </div>
  <button type="button" class="remove-specification-row mt-5 shrink-0 text-gray-400 hover:text-red-600 transition-colors p-2" title="${removeLabel}">
    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
      <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
    </svg>
  </button>
</div>`;
        $('#specifications-rows').append(row);
    });

    $(document).on('click', '.remove-specification-row', function () {
        $(this).closest('.specification-row').remove();
        reindexRows('#specifications-rows', '.specification-row', 'specifications');
    });
}

function reindexRows(containerSelector, rowSelector, fieldPrefix) {
    $(containerSelector).find(rowSelector).each(function (i) {
        $(this).find('input[name^="' + fieldPrefix + '["]').each(function () {
            this.name = this.name.replace(new RegExp(fieldPrefix.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\[\\d+\\]'), fieldPrefix + '[' + i + ']');
        });
    });
}

// ─── Country enable / disable all ────────────────────────────────────────────

function initCountryToggles() {
    $('#enable-all-countries').on('click', function () {
        setAllCountries(true);
    });

    $('#disable-all-countries').on('click', function () {
        setAllCountries(false);
    });
}

function setAllCountries(enable) {
    document.querySelectorAll('.country-avail-cb').forEach(function (cb) {
        cb.checked = enable;

        // Sync Alpine x-model
        cb.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

// ─── SEO preview live update ──────────────────────────────────────────────────

function initSeoPreview() {
    const T = window.TRANSLATIONS || {};
    const titlePlaceholder = T.productTitlePlaceholder || 'Product title';
    const slugPlaceholder = T.productSlugPlaceholder || 'product-slug';
    const descPlaceholder = T.seoSearchPreviewPlaceholder || 'Add a meta description to improve search engine visibility.';

    $(document).on('input', '#seo_title', function () {
        const val = $(this).val().trim();
        $('#seo-preview-title').text(val || $('[name="name_en"]').val() || titlePlaceholder);
    });

    $(document).on('input', '#seo_description', function () {
        const val = $(this).val().trim();
        $('#seo-preview-desc').text(val || descPlaceholder);
    });

    $(document).on('input', '[name="name_en"]', function () {
        const title = $('#seo_title').val().trim();
        if (!title) {
            $('#seo-preview-title').text($(this).val() || titlePlaceholder);
        }
    });

    // Update slug preview from the slug-input component's hidden field
    $(document).on('input', '[name="slug"]', function () {
        $('#seo-preview-slug').text($(this).val() || slugPlaceholder);
    });
}

// ─── FilePond image upload ────────────────────────────────────────────────────

function initFilePond() {

    const inputEl = document.getElementById('product-images-filepond');
    if (!inputEl) return;

    const uploadUrl = inputEl.dataset.uploadUrl || buildAdminUrl('upload-image');
    const revertBase = inputEl.dataset.revertBase || buildAdminUrl('delete-image');
    const processField = inputEl.dataset.processField || 'file';
    const existing = window.existingProductImages ?? [];
    const existingMap = new Map(existing.map(function (img) {
        return [String(img.id), img];
    }));


    const T = window.TRANSLATIONS || {};

    const pond = FilePond.create(inputEl, {
        ...filepondLabels(),
        allowMultiple: true,
        allowReorder: true,
        maxFiles: 20,
        acceptedFileTypes: [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml', 'image/avif',
            'video/mp4', 'video/quicktime', 'video/webm',
        ],
        maxFileSize: '50MB',
        labelIdle: T.filepondLabelIdle || 'Drag &amp; drop images or <span class="filepond--label-action">Browse</span>',

        server: {
            process: {
                url: uploadUrl,
                method: 'POST',
                name: processField,
                headers: { 'X-CSRF-TOKEN': csrfToken() },
                onload: function (response) {
                    return parseUploadServerId(response);
                },
            },
            load: function (source, load, error, progress, abort) {

                const existingImage = existingMap.get(String(source));
                if (!existingImage || !existingImage.url) {
                    error(T.imageUrlNotFound || 'Image URL not found.');
                    return { abort: function () { abort(); } };
                }

                const request = new XMLHttpRequest();
                request.open('GET', existingImage.url);
                request.responseType = 'blob';

                request.onload = function () {
                    if (request.status >= 200 && request.status < 300) {
                        load(request.response);
                    } else {
                        error(T.imagePreviewLoadFailed || 'Failed to load image preview.');
                    }
                };

                request.onerror = function () {
                    error(T.imagePreviewLoadFailed || 'Failed to load image preview.');
                };

                request.onprogress = function (e) {
                    progress(e.lengthComputable, e.loaded, e.total);
                };

                request.send();

                return {
                    abort: function () {
                        request.abort();
                        abort();
                    },
                };
            },
            revert: function (uniqueFileId, load, error) {
                $.ajax({
                    url: revertBase + '/' + encodeURIComponent(uniqueFileId),
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrfToken() },
                }).done(load).fail(function () { error(T.imageRevertFailed || 'Failed to revert upload.'); });
            },
        },
    });

    // Load existing images in edit mode
    if (existing.length > 0) {

        pond.addFiles(existing.map(function (img) {
            return {
                source: img.id,
                options: {
                    type: 'local',
                    file: {
                        name: img.name || 'image',
                        size: Number(img.size) || 0,
                        type: img.mime_type || 'image/jpeg',
                    },
                    metadata: { url: img.url },
                },
            };
        }));
    }

    // Expose pond instance for debugging / external access
    window.productImagePond = pond;
}

/** Build the admin products URL base from current pathname. */
function buildAdminUrl(segment) {
    return window.location.pathname.replace(/\/(create|[^/]+\/edit).*/, '') + '/' + segment;
}

// ─── "Has Variant" requires at least one variant row ─────────────────────────

function initVariantsRequiredGuard() {
    const $form = $('#product-form');
    const T = window.TRANSLATIONS || {};

    $form.on('submit', function (e) {
        const hasVariants = $('#has_variants').is(':checked');
        const variantCount = $('#variants-tbody tr.variant-row').length;

        if (hasVariants && variantCount === 0) {
            e.preventDefault();
            e.stopImmediatePropagation();

            $('[x-data]').each(function () {
                const alpineData = window.Alpine?.$data?.(this);
                if (alpineData) alpineData.activeTab = 'variants';
            });

            window.Toast && window.Toast.error(
                T.hasVariantsRequiresVariant || 'Please add at least one variant, or turn off "Has Variant".'
            );
        }
    });
}

// ─── Form submit (AJAX validate-before-submit, then AJAX PUT for edit) ───────

function showValidationErrors(xhr, T) {
    if (xhr.status === 422) {
        const errors = xhr.responseJSON?.errors ?? {};
        const msgs = Object.values(errors).flat();
        window.Toast && window.Toast.error(msgs[0] || T.validationError || 'Validation error.');
        // Also show every error inline above the submit button so none is missed.
        $('#product-form-errors').remove();
        $('#submit-btn').before(`<div id="product-form-errors" class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700 space-y-1">${msgs.map((m) => `<p>${$('<div>').text(m).html()}</p>`).join('')}</div>`);
    } else {
        window.Toast && window.Toast.error(xhr.responseJSON?.message || T.saveFailedRetry || 'Save failed. Please try again.');
    }
}

function initFormSubmit() {
    const $form = $('#product-form');
    const validateUrl = $form.data('validate-url');
    let validated = false; // set once the AJAX validation call has passed

    $form.on('submit', function (e) {
        if (validated) return; // already validated — let the real submit through

        e.preventDefault();

        const T = window.TRANSLATIONS || {};
        const $btn = $('#submit-btn').data('label', $('#submit-btn').text().trim()).prop('disabled', true).text(T.validatingEllipsis || 'Validating…');
        const validateData = new FormData(this);
        validateData.append('_method', 'POST'); // ensure it's POST for validation
        $.ajax({
            url: validateUrl,
            method: 'POST',
            data: validateData,
            processData: false,
            contentType: false,
        })
            .done(function () {
                if (isEditMode()) {
                    submitEditViaAjax($form, $btn, T);
                    return;
                }

                validated = true;
                $btn.prop('disabled', false).text($btn.data('label'));
                $form.trigger('submit');
            })
            .fail(function (xhr) {
                $btn.prop('disabled', false).text($btn.data('label'));
                showValidationErrors(xhr, T);
            });
    });
}

function submitEditViaAjax($form, $btn, T) {
    $btn.prop('disabled', true).text(T.savingEllipsis || 'Saving…');
    const formData = new FormData($form[0]);
    formData.set('_method', 'PUT');

    $.ajax({
        url: $form.attr('action'),
        method: 'POST', // tunnelled via _method=PUT
        data: formData,
        processData: false,
        contentType: false,
    })
        .done(function (res) {
            window.Toast && window.Toast.success(res.message || T.productSaved || 'Product saved.');
        })
        .fail(function (xhr) {
            showValidationErrors(xhr, T);
        })
        .always(function () {
            $btn.prop('disabled', false).text(T.saveChangesBtn || 'Save changes');
        });
}

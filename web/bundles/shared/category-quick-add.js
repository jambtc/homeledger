(function () {
    'use strict';

    // Inline quick-add for categories/subcategories.
    // Each toggle button carries:
    //   data-qac-mode="category|subcategory"
    //   data-qac-category-sel="#sel-id"
    //   data-qac-subcategory-sel="#sel-id"
    //   data-qac-type-sel="#sel-id"        (optional, for category mode)
    //   data-qac-inline="#inline-div-id"   (the inline form div to show/hide)
    //   data-ajax-url="..."
    //   data-csrf-param="..."
    //   data-csrf-token="..."

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.btn-qac-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var inlineId = btn.dataset.qacInline;
                if (!inlineId) return;
                var inlineDiv = document.querySelector(inlineId);
                if (!inlineDiv) return;

                var isVisible = inlineDiv.style.display !== 'none';
                if (isVisible) {
                    hideInline(inlineDiv);
                } else {
                    var mode = btn.dataset.qacMode || 'category';
                    var catSel = btn.dataset.qacCategorySel ? document.querySelector(btn.dataset.qacCategorySel) : null;
                    if (mode === 'subcategory' && (!catSel || !catSel.value)) {
                        alert('Seleziona prima una categoria.');
                        return;
                    }
                    showInline(inlineDiv, btn);
                }
            });
        });
    });

    function showInline(inlineDiv, btn) {
        inlineDiv.style.display = 'block';
        inlineDiv.dataset.qacMode            = btn.dataset.qacMode || 'category';
        inlineDiv.dataset.qacCategorySel     = btn.dataset.qacCategorySel || '';
        inlineDiv.dataset.qacSubcategorySel  = btn.dataset.qacSubcategorySel || '';
        inlineDiv.dataset.qacTypeSel         = btn.dataset.qacTypeSel || '';
        inlineDiv.dataset.ajaxUrl            = btn.dataset.ajaxUrl || '';
        inlineDiv.dataset.csrfParam          = btn.dataset.csrfParam || '_csrf';
        inlineDiv.dataset.csrfToken          = btn.dataset.csrfToken || '';

        var nameInput = inlineDiv.querySelector('.qac-name-input');
        var errorDiv  = inlineDiv.querySelector('.qac-error');
        if (nameInput) { nameInput.value = ''; nameInput.focus(); }
        if (errorDiv)  { errorDiv.style.display = 'none'; errorDiv.textContent = ''; }

        var confirmBtn = inlineDiv.querySelector('.qac-confirm-btn');
        var cancelBtn  = inlineDiv.querySelector('.qac-cancel-btn');

        // Re-attach listeners (clone to remove old ones)
        if (confirmBtn) {
            var newConfirm = confirmBtn.cloneNode(true);
            confirmBtn.parentNode.replaceChild(newConfirm, confirmBtn);
            newConfirm.addEventListener('click', function () { doSubmit(inlineDiv); });
        }
        if (cancelBtn) {
            var newCancel = cancelBtn.cloneNode(true);
            cancelBtn.parentNode.replaceChild(newCancel, cancelBtn);
            newCancel.addEventListener('click', function () { hideInline(inlineDiv); });
        }
        if (nameInput) {
            var newInput = nameInput.cloneNode(true);
            nameInput.parentNode.replaceChild(newInput, nameInput);
            newInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); doSubmit(inlineDiv); }
                if (e.key === 'Escape') { hideInline(inlineDiv); }
            });
            newInput.focus();
        }
    }

    function hideInline(inlineDiv) {
        inlineDiv.style.display = 'none';
    }

    function doSubmit(inlineDiv) {
        var nameInput  = inlineDiv.querySelector('.qac-name-input');
        var errorDiv   = inlineDiv.querySelector('.qac-error');
        var confirmBtn = inlineDiv.querySelector('.qac-confirm-btn');

        var name = nameInput ? nameInput.value.trim() : '';
        if (!name) {
            showError(errorDiv, 'Il nome non può essere vuoto.');
            return;
        }

        var mode        = inlineDiv.dataset.qacMode || 'category';
        var catSel      = inlineDiv.dataset.qacCategorySel    ? document.querySelector(inlineDiv.dataset.qacCategorySel)    : null;
        var subSel      = inlineDiv.dataset.qacSubcategorySel ? document.querySelector(inlineDiv.dataset.qacSubcategorySel) : null;
        var typeSel     = inlineDiv.dataset.qacTypeSel        ? document.querySelector(inlineDiv.dataset.qacTypeSel)        : null;
        var ajaxUrl     = inlineDiv.dataset.ajaxUrl;
        var csrfParam   = inlineDiv.dataset.csrfParam;
        var csrfToken   = inlineDiv.dataset.csrfToken;

        if (confirmBtn) confirmBtn.disabled = true;

        var body = new FormData();
        body.append('name', name);
        body.append(csrfParam, csrfToken);

        if (mode === 'category') {
            body.append('type', typeSel ? typeSel.value : 'expense');
        } else {
            body.append('parent_id', catSel ? catSel.value : '');
        }

        fetch(ajaxUrl, { method: 'POST', body: body })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (confirmBtn) confirmBtn.disabled = false;
                if (data.success) {
                    if (mode === 'category' && catSel) {
                        catSel.add(new Option(data.name, data.id, true, true));
                        catSel.value = String(data.id);
                        catSel.dispatchEvent(new Event('change'));
                    } else if (mode === 'subcategory' && subSel) {
                        subSel.add(new Option(data.name, data.id, true, true));
                        subSel.value = String(data.id);
                        subSel.disabled = false;
                    }
                    hideInline(inlineDiv);
                } else {
                    var msgs = [];
                    Object.values(data.errors || {}).forEach(function (arr) { msgs = msgs.concat(arr); });
                    showError(errorDiv, msgs.join(' '));
                }
            })
            .catch(function () {
                if (confirmBtn) confirmBtn.disabled = false;
                showError(errorDiv, 'Errore di rete. Riprova.');
            });
    }

    function showError(errorDiv, msg) {
        if (!errorDiv) return;
        errorDiv.textContent = msg;
        errorDiv.style.display = 'block';
    }
}());

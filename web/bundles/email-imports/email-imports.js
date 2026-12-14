(function () {
    'use strict';

    var root, categoryByType, subcategoryByParent, catSel;

    document.addEventListener('DOMContentLoaded', function () {
        root = document.getElementById('email-imports-root');
        if (!root) return;

        categoryByType      = JSON.parse(root.dataset.categoryByType      || '{}');
        subcategoryByParent = JSON.parse(root.dataset.subcategoryByParent || '{}');

        var typeSel = document.getElementById('modal-type');
        catSel      = document.getElementById('modal-category');
        var subSel  = document.getElementById('modal-subcategory');

        // Tipo → categoria (reset selezione, richiedi nuova scelta)
        if (typeSel && catSel) {
            typeSel.addEventListener('change', function () {
                fillCategories(typeSel.value, null);
                fillSubcategories(null);
                catSel.classList.add('is-invalid');
            });
        }

        // Categoria → sottocategoria
        if (catSel && subSel) {
            catSel.addEventListener('change', function () {
                catSel.classList.remove('is-invalid');
                fillSubcategories(null);
            });
        }

        // Modal open → popola campi dalla card
        var modalEl = document.getElementById('confirmDraftModal');
        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', function (e) {
                var btn = e.relatedTarget;
                if (btn && btn.dataset.draftId) {
                    populateModal(btn.dataset.draftId);
                }
            });
        }

        // Card click → dettaglio email; azioni interne restano indipendenti
        root.addEventListener('click', function (e) {
            var btn = e.target.closest('.btn-reject-draft');
            if (btn) {
                e.preventDefault();
                e.stopPropagation();
                submitReject(btn.dataset.draftId, btn.dataset.confirmMessage);
                return;
            }

            var card = e.target.closest('.draft-card');
            if (!card || !root.contains(card) || isInteractiveTarget(e.target)) return;
            openCard(card);
        });

        root.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            if (isInteractiveTarget(e.target)) return;

            var card = e.target.closest('.draft-card');
            if (!card || !root.contains(card)) return;

            e.preventDefault();
            openCard(card);
        });
    });

    // ----------------------------------------------------------------

    // keepCatId: string/number to try to preserve, null to force-clear selection
    function fillCategories(typeVal, keepCatId) {
        var catSel = document.getElementById('modal-category');
        if (!catSel) return;

        var allowed;
        if (!typeVal) {
            var seen = {};
            allowed = [].concat(
                categoryByType['income']  || [],
                categoryByType['expense'] || [],
                categoryByType['both']    || []
            ).filter(function (c) {
                if (seen[c.id]) return false;
                seen[c.id] = true;
                return true;
            });
        } else {
            allowed = [].concat(
                categoryByType[typeVal] || [],
                categoryByType['both']  || []
            );
        }
        allowed.sort(function (a, b) { return a.name.localeCompare(b.name); });

        // null = reset; string/number = try to keep
        var prev = keepCatId !== null ? String(keepCatId || '') : null;
        while (catSel.options.length > 1) catSel.remove(1);
        allowed.forEach(function (c) {
            var selected = prev !== null && String(c.id) === prev;
            catSel.add(new Option(c.name, c.id, false, selected));
        });
    }

    // keepSubId: string/number to try to preserve, null to force-clear
    function fillSubcategories(keepSubId) {
        var catSel = document.getElementById('modal-category');
        var subSel = document.getElementById('modal-subcategory');
        if (!catSel || !subSel) return;

        var catId = catSel.value;
        var subs  = subcategoryByParent[catId] || subcategoryByParent[parseInt(catId, 10)] || [];

        while (subSel.options.length > 1) subSel.remove(1);
        subSel.disabled = subs.length === 0;
        subs.forEach(function (s) {
            var selected = keepSubId !== null && String(s.id) === String(keepSubId);
            subSel.add(new Option(s.name, s.id, false, selected));
        });
    }

    function populateModal(draftId) {
        var card = root.querySelector('.draft-card[data-id="' + draftId + '"]');
        if (!card) return;

        var idInput = document.getElementById('confirm-draft-id');
        if (idInput) idInput.value = draftId;

        var fromEl = card.querySelector('.text-muted.small.mt-1');
        var infoEl = document.getElementById('modal-email-info');
        if (infoEl) infoEl.textContent = fromEl ? fromEl.textContent.trim() : '';

        setVal('modal-date',        card.dataset.date        || '');
        setVal('modal-description', card.dataset.description || '');

        var amountEl = document.getElementById('modal-amount');
        amountEl.value = card.dataset.amount || '';
        amountEl.classList.toggle('is-invalid', !card.dataset.amount);
        if (!card.dataset.amount) {
            setTimeout(function () { amountEl.focus(); }, 350);
        }

        // Tipo → fill categorie → subcategorie
        var draftType = card.dataset.type        || 'expense';
        var draftCat  = card.dataset.category    || '';
        var draftSub  = card.dataset.subcategory || '';

        setVal('modal-type', draftType);
        fillCategories(draftType, draftCat);
        fillSubcategories(draftSub);
        catSel.classList.remove('is-invalid');
    }

    function submitReject(draftId, message) {
        var submit = function () {
            var idInput = document.getElementById('reject-draft-id');
            if (idInput) idInput.value = draftId;
            document.getElementById('rejectDraftForm').submit();
        };

        message = message || 'Rifiutare questa bozza?';
        if (window.yii && typeof window.yii.confirm === 'function') {
            window.yii.confirm(message, submit);
            return;
        }

        if (confirm(message)) submit();
    }

    function openCard(card) {
        var url = card.dataset.viewUrl;
        if (url) {
            window.location.href = url;
        }
    }

    function isInteractiveTarget(target) {
        return !!target.closest('a, button, input, select, textarea, label, form, [data-bs-toggle], .modal, details, summary');
    }

    function setVal(id, val) {
        var el = document.getElementById(id);
        if (el) el.value = val;
    }
}());

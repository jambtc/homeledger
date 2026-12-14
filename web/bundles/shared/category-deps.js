/**
 * CategoryDeps — tipo→categoria→sottocategoria
 *
 * Uso:
 *   var deps = CategoryDeps.init({
 *     categoryByType:      { income:[{id,name}], expense:[...], both:[...] },
 *     subcategoryByParent: { parentId:[{id,name}] },
 *     typeSel:    HTMLSelectElement,
 *     catSel:     HTMLSelectElement,
 *     subSel:     HTMLSelectElement,
 *     initCatId:  '5',   // valore pre-selezionato (opzionale)
 *     initSubId:  '12',  // valore pre-selezionato (opzionale)
 *   });
 *
 *   // Per ripopolare (es. apertura modale):
 *   deps.populate('expense', '5', '12');
 */
window.CategoryDeps = (function () {
    'use strict';

    function init(opts) {
        var categoryByType      = opts.categoryByType      || {};
        var subcategoryByParent = opts.subcategoryByParent || {};
        var typeSel   = opts.typeSel;
        var catSel    = opts.catSel;
        var subSel    = opts.subSel;
        var initCatId = opts.initCatId !== undefined ? String(opts.initCatId) : '';
        var initSubId = opts.initSubId !== undefined ? String(opts.initSubId) : '';

        if (!catSel || !subSel) return { populate: function () {} };

        // Tipo → categoria
        if (typeSel) {
            typeSel.addEventListener('change', function () {
                fillCategories(typeSel.value, '');
                fillSubcategories('');
            });
        }
        fillCategories(typeSel ? typeSel.value : '', initCatId || catSel.value);

        // Categoria → sottocategoria
        catSel.addEventListener('change', function () {
            fillSubcategories('');
        });
        fillSubcategories(initSubId || subSel.value);

        // ----------------------------------------------------------------

        function fillCategories(typeVal, keepCatId) {
            var allowed;
            if (!typeVal) {
                allowed = [].concat(
                    categoryByType['income']  || [],
                    categoryByType['expense'] || [],
                    categoryByType['both']    || []
                );
                var seen = {};
                allowed = allowed.filter(function (c) {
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

            var prev = keepCatId !== undefined ? keepCatId : catSel.value;
            while (catSel.options.length > 1) catSel.remove(1);

            allowed.forEach(function (c) {
                var opt = new Option(c.name, c.id, false, String(c.id) === String(prev));
                catSel.add(opt);
            });
        }

        function fillSubcategories(keepSubId) {
            var catId = catSel.value;
            var subs  = subcategoryByParent[catId] || subcategoryByParent[parseInt(catId, 10)] || [];

            while (subSel.options.length > 1) subSel.remove(1);
            subSel.disabled = subs.length === 0;

            subs.forEach(function (s) {
                var opt = new Option(s.name, s.id, false, String(s.id) === String(keepSubId));
                subSel.add(opt);
            });
        }

        function populate(typeVal, catId, subId) {
            if (typeSel && typeVal !== undefined) typeSel.value = typeVal;
            fillCategories(typeSel ? typeSel.value : '', catId !== undefined ? String(catId) : '');
            fillSubcategories(subId !== undefined ? String(subId) : '');
        }

        return { populate: populate };
    }

    return { init: init };
}());

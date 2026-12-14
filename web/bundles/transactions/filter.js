document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('tx-filter-form');
    if (!form) return;

    if (typeof CategoryDeps !== 'undefined') {
        CategoryDeps.init({
            categoryByType:      JSON.parse(form.dataset.categoryByType      || '{}'),
            subcategoryByParent: JSON.parse(form.dataset.subcategoryByParent || '{}'),
            typeSel: document.getElementById('tx-filter-type'),
            catSel:  document.getElementById('tx-filter-category'),
            subSel:  document.getElementById('tx-filter-subcategory'),
            initCatId: form.dataset.selectedCategory   || '',
            initSubId: form.dataset.selectedSubcategory || '',
        });
    }

    // Year select: submit immediately on change
    var yearSel = document.getElementById('tx-year-select');
    if (yearSel) {
        yearSel.addEventListener('change', function () {
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'apply_year';
            hidden.value = '1';
            form.appendChild(hidden);
            form.submit();
        });
    }

    // "Set range" button: toggle date range inputs
    var rangeToggle = document.getElementById('tx-range-toggle');
    var dateRange   = document.getElementById('tx-date-range');
    if (rangeToggle && dateRange) {
        rangeToggle.addEventListener('click', function () {
            var hidden = dateRange.classList.contains('d-none');
            dateRange.classList.toggle('d-none', !hidden);
            rangeToggle.classList.toggle('active', hidden);
            if (!hidden) {
                // clearing date range when collapsing
                dateRange.querySelectorAll('input[type=date]').forEach(function (el) { el.value = ''; });
            }
        });
    }
});

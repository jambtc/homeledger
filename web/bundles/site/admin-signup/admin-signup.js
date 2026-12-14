(function () {
    function applyStep(root, step) {
        var slides = root.querySelector('[data-signup-slides]');
        var indicators = root.querySelectorAll('[data-signup-step]');
        var connector = root.querySelector('[data-signup-connector]');

        if (slides) {
            slides.style.transform = step === 2 ? 'translateX(-50%)' : 'translateX(0)';
        }

        indicators.forEach(function (indicator) {
            var indicatorStep = Number(indicator.getAttribute('data-signup-step'));
            indicator.classList.toggle('is-active', indicatorStep === step);
            indicator.classList.toggle('is-done', indicatorStep < step);
        });

        if (connector) {
            connector.classList.toggle('is-done', step === 2);
        }

        root.setAttribute('data-current-step', String(step));
    }

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.querySelector('[data-admin-signup-wizard]');
        if (!root) {
            return;
        }

        var initialStep = Number(root.getAttribute('data-initial-step') || '1');
        applyStep(root, initialStep);

        var nextButton = root.querySelector('[data-signup-next]');
        var prevButton = root.querySelector('[data-signup-prev]');

        if (nextButton) {
            nextButton.addEventListener('click', function () {
                applyStep(root, 2);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        if (prevButton) {
            prevButton.addEventListener('click', function () {
                applyStep(root, 1);
            });
        }
    });
})();

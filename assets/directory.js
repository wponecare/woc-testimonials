/* WPOneCare Electric Testimonials Directory v0.1.1 — isolated search and filters */
(function () {
    'use strict';

    function init(root) {
        if (root.dataset.ready) return;
        root.dataset.ready = '1';

        const cards = Array.from(root.querySelectorAll('.woctd-card'));
        const filters = Array.from(root.querySelectorAll('.woctd-filter'));
        const search = root.querySelector('.woctd-search');
        const load = root.querySelector('.woctd-load');
        const reset = root.querySelector('.woctd-reset');
        const visibleCount = root.querySelector('[data-visible]');
        const matchedCount = root.querySelector('[data-matched]');
        const inCategory = root.querySelector('[data-in-category]');
        const categoryName = root.querySelector('[data-category-name]');
        const empty = root.querySelector('.woctd-empty');
        const initial = Math.max(1, Number.parseInt(root.dataset.initial || '6', 10) || 6);

        let limit = initial;
        let selected = 'all';

        function matches(card) {
            const categories = (card.dataset.categories || '').split(' ');
            const term = search.value.trim().toLocaleLowerCase();
            const categoryMatches = selected === 'all' || categories.includes(selected);
            const textMatches = !term || (card.dataset.search || '').includes(term);
            return categoryMatches && textMatches;
        }

        function render() {
            const matching = cards.filter(matches);
            const shown = matching.slice(0, limit);

            cards.forEach(function (card) { card.hidden = true; });
            shown.forEach(function (card) { card.hidden = false; });

            visibleCount.textContent = String(shown.length);
            matchedCount.textContent = String(matching.length);
            empty.hidden = matching.length !== 0;
            load.hidden = matching.length <= limit;
            reset.hidden = selected === 'all' && !search.value.trim();

            const chosen = filters.find(function (button) {
                return button.dataset.filter === selected;
            });
            inCategory.hidden = selected === 'all';
            categoryName.textContent = chosen ? (chosen.querySelector('.woctd-filter-name')?.textContent || '').trim() : '';

            filters.forEach(function (button) {
                const active = button.dataset.filter === selected;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', String(active));
            });
        }

        filters.forEach(function (button) {
            button.addEventListener('click', function () {
                selected = button.dataset.filter;
                limit = initial;
                render();
            });
        });

        search.addEventListener('input', function () {
            limit = initial;
            render();
        });

        load.addEventListener('click', function () {
            limit += initial;
            render();
        });

        reset.addEventListener('click', function () {
            selected = 'all';
            search.value = '';
            limit = initial;
            render();
        });

        render();
    }

    function boot() {
        document.querySelectorAll('[data-woctd]').forEach(init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();

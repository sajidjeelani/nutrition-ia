const blankChoice = () => ({food_id: null, grams: null, amount_text: null});

export function planFoodMatches(root, $) {
    const {choices: initial, labels, searchUrl, compositionUrl} = JSON.parse(root.dataset.planMatches);
    const choices = new Map(Object.entries(initial));
    const template = root.querySelector('[data-match-template]');
    const result = root.querySelector('[data-composition-result]');
    const status = root.querySelector('[data-composition-status]');
    const baseline = result.firstElementChild.cloneNode(true);
    let previewTimer, previewRequest, lastPreview;

    function matches(plan) {
        const entries = plan.meal_days.flatMap(day => day.meals.flatMap(meal => meal.ingredients))
            .filter(item => choices.has(item._id))
            .map(item => {
                const {food_id, grams, amount_text} = choices.get(item._id);
                return [item._id, {food_id, grams, amount_text}];
            });
        return Object.fromEntries(entries);
    }

    function refresh(payload, saved) {
        const signature = JSON.stringify([saved, payload.plan.meal_days, payload.matches]);
        if (signature === lastPreview) return;
        lastPreview = signature;
        clearTimeout(previewTimer);
        previewRequest?.abort();
        if (saved) {
            result.replaceChildren(baseline.cloneNode(true));
            result.hidden = false;
            status.textContent = '';
            return;
        }

        result.hidden = true;
        status.textContent = labels.pending;
        previewTimer = setTimeout(() => {
            previewRequest = $.ajax({
                url: compositionUrl,
                method: 'POST',
                contentType: 'application/json',
                dataType: 'html',
                headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json'},
                data: JSON.stringify(payload),
            }).done(html => {
                const body = new DOMParser().parseFromString(html, 'text/html');
                const composition = body.querySelector('[data-plan-composition]');
                if (!composition) {
                    status.textContent = labels.error;
                    return;
                }
                result.replaceChildren(composition);
                result.hidden = false;
                status.textContent = labels.unsaved;
            }).fail((xhr, state) => {
                if (state !== 'abort') status.textContent = xhr.status === 422 ? labels.preview_unavailable : labels.error;
            });
        }, 400);
    }

    function render(row, ingredient, changed) {
        const match = template.content.firstElementChild.cloneNode(true);
        const field = name => match.querySelector('[data-match-' + name + ']');
        const query = field('query'), grams = field('grams'), amount = field('amount');
        const results = field('results'), searchStatus = field('search-status'), searchButton = field('search');
        let choice = choices.get(ingredient._id) ?? blankChoice();
        let pending;
        row.append(match);

        function display() {
            field('selected').hidden = !choice.food_id;
            field('state').textContent = choice.food_id ? (choice.grams ? labels.matched : labels.review_required) : labels.unmatched;
            field('name').textContent = choice.food_id
                ? [choice.label, choice.group, labels.reference.replace(':version', choice.version).replace(':code', choice.code)].filter(Boolean).join(' · ')
                : '';
            amount.value = choice.amount_text ?? '';
            grams.value = choice.grams ?? '';
        }

        function update() {
            choices.set(ingredient._id, choice);
            changed();
        }

        grams.addEventListener('input', () => {
            choice.grams = grams.value.trim() || null;
            validateGrams();
            field('state').textContent = grams.validity.valid && choice.grams ? labels.matched : labels.review_required;
            update();
        });
        amount.addEventListener('input', () => {
            choice.amount_text = amount.value.trim() || null;
            update();
        });
        field('remove').addEventListener('click', () => {
            choice = {...blankChoice(), amount_text: choice.amount_text};
            grams.setCustomValidity('');
            display();
            query.focus();
            update();
        });

        function validateGrams() {
            const valid = !choice.grams || (/^[0-9]{1,4}(?:[.,][0-9]{1,3})?$/.test(choice.grams) && /[1-9]/.test(choice.grams));
            grams.setCustomValidity(valid ? '' : labels.invalid_match);
        }

        function search() {
            pending?.abort();
            results.replaceChildren();
            if (!query.value.trim()) {
                searchStatus.textContent = labels.empty;
                return;
            }
            searchStatus.textContent = labels.searching;
            pending = $.getJSON(searchUrl, {q: query.value.trim()}).done(data => {
                searchStatus.textContent = data.available ? (data.results.length ? '' : labels.empty) : labels.no_catalog;
                for (const food of data.results) {
                    const item = document.createElement('li');
                    item.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2 border-top py-2';
                    const info = document.createElement('span');
                    info.className = 'text-break small';
                    info.textContent = [food.label, food.group, labels.reference.replace(':version', food.version).replace(':code', food.code)].join(' · ');
                    const select = document.createElement('button');
                    select.type = 'button';
                    select.className = 'btn btn-outline-primary btn-sm';
                    select.textContent = labels.choose;
                    select.setAttribute('aria-label', labels.choose + ' ' + food.label + ' · ' + food.code);
                    select.addEventListener('click', () => {
                        choice = {...food, grams: choice.food_id === food.food_id ? choice.grams : null, amount_text: choice.amount_text};
                        results.replaceChildren();
                        display();
                        validateGrams();
                        grams.focus();
                        update();
                    });
                    item.append(info, select);
                    results.append(item);
                }
            }).fail((_, state) => {
                if (state !== 'abort') searchStatus.textContent = labels.error;
            });
        }
        searchButton.addEventListener('click', search);
        query.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                search();
            }
        });
        display();
        validateGrams();
    }

    return {matches, refresh, render};
}

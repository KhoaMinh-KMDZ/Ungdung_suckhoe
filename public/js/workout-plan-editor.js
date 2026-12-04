const planEditor = document.querySelector('#workout-plan-editor');

if (planEditor) {
    const daysContainer = planEditor.querySelector('[data-plan-days]');
    const dayTemplate = planEditor.querySelector('[data-day-template]');
    const itemTemplate = planEditor.querySelector('[data-item-template]');

    function addItem(day, values = {}) {
        const item = itemTemplate.content.firstElementChild.cloneNode(true);

        item.querySelectorAll('[data-field]').forEach((field) => {
            field.value = values?.[field.dataset.field] ?? '';
        });

        day.querySelector('[data-plan-items]').append(item);
    }

    function addDay(items = [{}]) {
        const day = dayTemplate.content.firstElementChild.cloneNode(true);

        items.forEach((item) => addItem(day, item));
        daysContainer.append(day);
    }

    function renumber() {
        const days = [...daysContainer.querySelectorAll('[data-plan-day]')];
        planEditor.querySelector('[data-add-day]').disabled = days.length >= 255;

        days.forEach((day, dayIndex) => {
            day.querySelector('[data-day-label]').textContent = `Buổi ${dayIndex + 1}`;
            day.querySelector('[data-remove-day]').disabled = days.length === 1;

            const items = [...day.querySelectorAll('[data-plan-item]')];
            day.querySelector('[data-add-item]').disabled = items.length >= 255;

            items.forEach((item, itemIndex) => {
                item.querySelector('[data-remove-item]').disabled = items.length === 1;

                item.querySelectorAll('[data-field]').forEach((field) => {
                    field.name = `days[${dayIndex}][items][${itemIndex}][${field.dataset.field}]`;
                });
            });
        });
    }

    const oldDays = JSON.parse(planEditor.dataset.initialDays);

    if (Array.isArray(oldDays) && oldDays.length > 0) {
        oldDays.forEach((day) => addDay(Array.isArray(day?.items) && day.items.length > 0 ? day.items : [{}]));
    } else {
        addDay();
    }

    planEditor.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (!button || button.disabled) {
            return;
        }

        const day = button.closest('[data-plan-day]');

        if (button.matches('[data-add-day]')) {
            addDay();
        } else if (button.matches('[data-remove-day]')) {
            day.remove();
        } else if (button.matches('[data-add-item]')) {
            addItem(day);
        } else if (button.matches('[data-remove-item]')) {
            button.closest('[data-plan-item]').remove();
        } else {
            return;
        }

        renumber();
    });

    renumber();
}
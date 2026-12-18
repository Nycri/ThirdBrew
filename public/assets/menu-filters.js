for (const form of document.querySelectorAll('[data-menu-filters]')) {
    const group = form.elements.namedItem('group');
    const category = form.elements.namedItem('category');
    const options = Array.from(category.options);

    function updateCategories() {
        const previous = category.value;
        const available = options.filter(option =>
            !option.value || !group.value || option.dataset.group === group.value
        );
        category.replaceChildren(...available);
        category.value = available.some(option => option.value === previous) ? previous : '';
    }

    group.addEventListener('change', updateCategories);
    window.addEventListener('pageshow', updateCategories);
    updateCategories();
}

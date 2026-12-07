window.esMenuKey = (event) => {
    const root = event.currentTarget;
    const state = window.Alpine?.$data(root);

    if (!state || state.open !== true) {
        return;
    }

    const items = [...root.querySelectorAll('[role="menuitem"]')].filter((item) => item.getClientRects().length > 0);

    if (event.key === 'Escape') {
        event.preventDefault();
        state.open = false;
        root.querySelector('[aria-haspopup="menu"]')?.focus();

        return;
    }

    if (items.length === 0 || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        return;
    }

    event.preventDefault();
    const current = items.indexOf(document.activeElement);
    let next = 0;

    if (event.key === 'ArrowDown') {
        next = (current + 1) % items.length;
    } else if (event.key === 'ArrowUp') {
        next = current <= 0 ? items.length - 1 : current - 1;
    } else if (event.key === 'End') {
        next = items.length - 1;
    }

    items[next].focus();
};

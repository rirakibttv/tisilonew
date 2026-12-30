const inactiveTabClasses = ['text-slate-600', 'hover:bg-orange-50', 'hover:text-orange-600'];

document.querySelectorAll('[data-product-information-tabs]').forEach((tabGroup) => {
    const tabs = [...tabGroup.querySelectorAll('[data-product-tab]')];
    const panels = [...tabGroup.querySelectorAll('[data-product-panel]')];

    if (tabs.length === 0 || panels.length === 0) {
        return;
    }

    const activate = (tab, focus = false) => {
        const activeName = tab.dataset.productTab;

        tabs.forEach((item) => {
            const isActive = item === tab;

            item.setAttribute('aria-selected', String(isActive));
            item.tabIndex = isActive ? 0 : -1;
            item.classList.toggle('bg-orange-500', isActive);
            item.classList.toggle('text-white', isActive);
            inactiveTabClasses.forEach((className) => item.classList.toggle(className, ! isActive));
        });

        panels.forEach((panel) => {
            panel.hidden = panel.dataset.productPanel !== activeName;
        });

        if (focus) {
            tab.focus();
        }
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(tab));
        tab.addEventListener('keydown', (event) => {
            let nextIndex = null;

            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            }

            if (nextIndex !== null) {
                event.preventDefault();
                activate(tabs[nextIndex], true);
            }
        });
    });

    tabGroup.querySelectorAll('[data-product-tab-link]').forEach((link) => {
        link.addEventListener('click', () => {
            const tab = tabs.find((item) => item.dataset.productTab === link.dataset.productTabLink);

            if (tab) {
                activate(tab);
            }
        });
    });

    activate(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);
});

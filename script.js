document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('vector-mobile-header');
    if (!header) return;

    const toggle = header.querySelector('.mobile-hamburger');
    const jump = header.querySelector('a[href="#vector-navigation"]');
    const search = header.querySelector('.mobile-search');
    const field = document.getElementById('qsearch__in');
    const searchKey = field?.accessKey;
    const searchBox = document.getElementById('p-search');
    const searchParent = searchBox?.parentElement;
    let opener = toggle;
    const navigation = document.getElementById('vector-navigation');
    const logo = document.getElementById('p-logo');
    const panel = document.getElementById('panel');
    const mobile = window.matchMedia('screen and (max-width: 750px)');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let slide;

    function isOpen() {
        return toggle.getAttribute('aria-expanded') === 'true';
    }

    function setOpen(open) {
        if (open === isOpen()) return;
        slide?.cancel();
        toggle.setAttribute('aria-expanded', String(open));
        navigation.hidden = !open;
        navigation.inert = false;
        if (reducedMotion.matches || !navigation.animate) return;

        // Keep the closing panel visible but out of the tab order.
        navigation.hidden = false;
        navigation.inert = !open;
        const offset = document.documentElement.dir === 'rtl' ? '-100%' : '100%';
        const closed = { transform: 'translateX(' + offset + ')', opacity: 0 };
        const shown = { transform: 'translateX(0)', opacity: 1 };
        slide = navigation.animate(open ? [closed, shown] : [shown, closed], {
            duration: open ? 200 : 150,
            easing: open ? 'ease-out' : 'ease-in'
        });
        slide.onfinish = function () {
            navigation.hidden = !open;
            navigation.inert = false;
            slide = null;
        };
    }

    function updateLayout() {
        slide?.cancel();
        slide = null;
        navigation.inert = false;
        toggle.setAttribute('aria-expanded', 'false');
        // Moving a focused element between parents clears browser focus.
        const active = document.activeElement;
        const inMenu = navigation.contains(active) && !logo.contains(active);
        if (search && searchKey) {
            // The browser cannot activate a shortcut inside the collapsed menu.
            const [target, other] = mobile.matches ? [search, field] : [field, search];
            other.removeAttribute('accesskey');
            target.accessKey = searchKey;
        }
        if (mobile.matches) {
            header.prepend(logo);
            // Keep the search field above the on-screen keyboard and long plugin menus.
            if (searchBox) navigation.prepend(searchBox);
            if (inMenu) toggle.focus();
            navigation.hidden = true;
        } else {
            panel.prepend(logo);
            if (searchBox) searchParent.append(searchBox);
            navigation.hidden = false;
            if (searchBox?.contains(active)) active.focus();
            if (header.contains(active)) logo.querySelector('a').focus();
        }
        if (logo.contains(active)) active.focus();
    }

    toggle.addEventListener('click', function () {
        opener = toggle;
        const open = !isOpen();
        setOpen(open);
        if (open) {
            navigation.scrollTop = 0;
            navigation.focus({ preventScroll: true });
        }
    });
    if (search && field) {
        search.hidden = false;
        search.addEventListener('click', function () {
            opener = search;
            setOpen(true);
            navigation.scrollTop = 0;
            field.focus({ preventScroll: true });
        });
    }
    navigation.addEventListener('keydown', function (event) {
        if (!isOpen() || event.defaultPrevented) return;
        // The article precedes the menu in the DOM. Backwards tabbing from
        // the first control would otherwise jump to the end of the article.
        if (event.key === 'Tab' && event.shiftKey) {
            const first = navigation.querySelector('a[href], button:enabled, input:enabled:not([type=hidden])');
            if (event.target !== navigation && event.target !== first) return;
        } else if (event.key !== 'Escape') {
            return;
        }
        event.preventDefault();
        setOpen(false);
        opener.focus();
    });
    function closeWhenOutside(event) {
        if (mobile.matches && isOpen() && !navigation.contains(event.target) &&
            !toggle.contains(event.target) && !search?.contains(event.target)) {
            setOpen(false);
        }
    }
    document.addEventListener('click', closeWhenOutside);
    document.addEventListener('focusin', closeWhenOutside);

    jump.hidden = true;
    toggle.hidden = false;
    navigation.classList.add('mobile-menu');
    mobile.addEventListener('change', updateLayout);
    updateLayout();
});

// DokuWiki handles clicks and keeps the heading's open/closed classes in sync.
jQuery(function () {
    const heading = document.querySelector('#dw__toc h3.toggle');
    if (!heading || !heading.setState || heading.querySelector('button')) return;

    const button = document.createElement('button');
    button.type = 'button';
    heading.querySelector('strong')?.setAttribute('aria-hidden', 'true');
    button.append(...heading.childNodes);
    heading.append(button);

    function updateExpanded() {
        button.setAttribute('aria-expanded', String(heading.classList.contains('open')));
    }
    new MutationObserver(updateExpanded).observe(heading, {attributeFilter: ['class']});
    updateExpanded();
});

// DokuWiki keeps pixel widths after a panel drag. Restore the proportional
// layout when the manager changes width so the panels stay in the same row.
document.addEventListener('DOMContentLoaded', function () {
    const manager = document.getElementById('mediamanager__page');
    if (!manager) return;

    let width = manager.clientWidth;
    new ResizeObserver(function () {
        if (manager.clientWidth === width) return;
        width = manager.clientWidth;
        manager.querySelectorAll(':scope > .panel').forEach(function (panel) {
            panel.style.removeProperty('width');
        });
    }).observe(manager);
});

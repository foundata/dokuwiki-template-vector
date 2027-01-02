document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('vector-mobile-header');
    if (!header) return;

    const toggle = header.querySelector('button');
    const jump = header.querySelector('a');
    const navigation = document.getElementById('vector-navigation');
    const logo = document.getElementById('p-logo');
    const panel = document.getElementById('panel');
    const mobile = window.matchMedia('screen and (max-width: 750px)');

    function setOpen(open) {
        navigation.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    }

    function updateLayout() {
        if (mobile.matches) {
            header.prepend(logo);
            if (navigation.contains(document.activeElement)) toggle.focus();
            setOpen(false);
        } else {
            panel.prepend(logo);
            navigation.hidden = false;
            toggle.setAttribute('aria-expanded', 'false');
        }
    }

    toggle.addEventListener('click', function () {
        const open = navigation.hidden;
        setOpen(open);
        if (open) navigation.focus();
    });
    navigation.addEventListener('keydown', function (event) {
        if (mobile.matches && event.key === 'Escape' && !event.defaultPrevented) {
            setOpen(false);
            toggle.focus();
        }
    });
    function closeWhenOutside(event) {
        if (mobile.matches && !navigation.hidden && !navigation.contains(event.target) && !toggle.contains(event.target)) {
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

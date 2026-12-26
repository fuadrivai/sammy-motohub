const sidebar = document.querySelector('#sidebar');
const sidebarOpen = document.querySelector('#sidebar-open');
const sidebarClose = document.querySelector('#sidebar-close');
const sidebarBackdrop = document.querySelector('#sidebar-backdrop');
const sidebarCollapse = document.querySelector('#sidebar-collapse');
const sidebarCollapseIcon = document.querySelector('#sidebar-collapse-icon');
const appShell = document.querySelector('#app-shell');
const submenuAnimations = new WeakMap();

function animateSubmenu(details, summary) {
    const panel = summary.nextElementSibling;
    const opening = !details.open;

    if (!panel || window.matchMedia('(prefers-reduced-motion: reduce)').matches || typeof panel.animate !== 'function') {
        details.open = opening;

        return;
    }

    if (submenuAnimations.has(details)) {
        return;
    }

    let startHeight;
    let endHeight;
    let startOpacity;
    let endOpacity;

    if (opening) {
        panel.style.height = '0px';
        panel.style.overflow = 'hidden';
        panel.style.opacity = '0';
        details.open = true;
        startHeight = 0;
        endHeight = panel.scrollHeight;
        startOpacity = 0;
        endOpacity = 1;
    } else {
        startHeight = panel.getBoundingClientRect().height;
        endHeight = 0;
        startOpacity = 1;
        endOpacity = 0;
        panel.style.height = `${startHeight}px`;
        panel.style.overflow = 'hidden';
    }

    const animation = panel.animate(
        [
            { height: `${startHeight}px`, opacity: startOpacity },
            { height: `${endHeight}px`, opacity: endOpacity },
        ],
        { duration: 220, easing: 'ease-in-out' },
    );

    submenuAnimations.set(details, animation);
    animation.onfinish = () => {
        if (!opening) {
            details.open = false;
        }

        panel.style.removeProperty('height');
        panel.style.removeProperty('overflow');
        panel.style.removeProperty('opacity');
        submenuAnimations.delete(details);
    };
}

function openMobileSidebar() {
    if (!sidebar || window.innerWidth >= 1024) {
        return;
    }

    sidebar.classList.remove('-translate-x-full');
    sidebar.classList.add('translate-x-0');
    sidebarBackdrop?.classList.remove('hidden');
    document.body.classList.add('sidebar-mobile-open');
    sidebarOpen?.setAttribute('aria-expanded', 'true');
}

function closeMobileSidebar() {
    if (!sidebar) {
        return;
    }

    sidebar.classList.add('-translate-x-full');
    sidebar.classList.remove('translate-x-0');
    sidebarBackdrop?.classList.add('hidden');
    document.body.classList.remove('sidebar-mobile-open');
    sidebarOpen?.setAttribute('aria-expanded', 'false');
}

function applyDesktopSidebarState(collapsed) {
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    appShell?.classList.toggle('lg:grid-cols-[264px_1fr]', !collapsed);
    appShell?.classList.toggle('lg:grid-cols-[80px_1fr]', collapsed);
    sidebarCollapse?.setAttribute('aria-expanded', String(!collapsed));
    sidebarCollapse?.setAttribute('aria-label', collapsed ? 'Perluas sidebar' : 'Persempit sidebar');
    sidebarCollapseIcon?.classList.toggle('rotate-180', collapsed);
}

sidebarOpen?.addEventListener('click', openMobileSidebar);
sidebarClose?.addEventListener('click', closeMobileSidebar);
sidebarBackdrop?.addEventListener('click', closeMobileSidebar);

sidebarCollapse?.addEventListener('click', () => {
    const collapsed = !document.body.classList.contains('sidebar-collapsed');
    localStorage.setItem('sidebar-collapsed', String(collapsed));
    applyDesktopSidebarState(collapsed);
});

window.addEventListener('resize', () => {
    if (window.innerWidth >= 1024) {
        closeMobileSidebar();
    }
});

applyDesktopSidebarState(localStorage.getItem('sidebar-collapsed') === 'true');

document.querySelectorAll('#sidebar nav details > summary').forEach((summary) => {
    summary.addEventListener('click', (event) => {
        event.preventDefault();
        animateSubmenu(summary.parentElement, summary);
    });
});

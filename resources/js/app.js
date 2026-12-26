const sidebar = document.querySelector('#sidebar');
const sidebarOpen = document.querySelector('#sidebar-open');
const sidebarClose = document.querySelector('#sidebar-close');
const sidebarBackdrop = document.querySelector('#sidebar-backdrop');
const sidebarCollapse = document.querySelector('#sidebar-collapse');
const sidebarCollapseIcon = document.querySelector('#sidebar-collapse-icon');
const appShell = document.querySelector('#app-shell');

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

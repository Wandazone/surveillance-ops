import Alpine from 'alpinejs';
import { createForensicPlayerController, formatForensicTimestamp } from './forensic-player';

window.Alpine = Alpine;
window.createForensicPlayerController = createForensicPlayerController;
window.formatForensicTimestamp = formatForensicTimestamp;
Alpine.start();

const sidebar = document.querySelector('#app-sidebar');
const overlay = document.querySelector('#sidebar-overlay');

const setSidebarOpen = (isOpen) => {
    sidebar?.classList.toggle('-translate-x-full', !isOpen);
    overlay?.classList.toggle('hidden', !isOpen);
    document.body.classList.toggle('overflow-hidden', isOpen);
};

document.querySelector('[data-sidebar-open]')?.addEventListener('click', () => setSidebarOpen(true));
document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => setSidebarOpen(false));
overlay?.addEventListener('click', () => setSidebarOpen(false));

const syncSidebarCollapseState = (isCollapsed) => {
    document.documentElement.classList.toggle('sidebar-collapsed', isCollapsed);
    document.querySelectorAll('[data-sidebar-collapse]').forEach((btn) => {
        btn.setAttribute('aria-expanded', String(!isCollapsed));
    });
};

syncSidebarCollapseState(localStorage.getItem('srv_sidebar_collapsed') === 'true');

document.querySelectorAll('[data-sidebar-collapse]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const nextCollapsed = !document.documentElement.classList.contains('sidebar-collapsed');
        localStorage.setItem('srv_sidebar_collapsed', String(nextCollapsed));
        syncSidebarCollapseState(nextCollapsed);
    });
});

const syncThemeState = (isDark) => {
    document.documentElement.classList.toggle('dark', isDark);
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', String(isDark));
    });
};

document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const nextDark = !document.documentElement.classList.contains('dark');
        localStorage.setItem('srv_theme', nextDark ? 'dark' : 'light');
        syncThemeState(nextDark);
    });
});

window.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setSidebarOpen(false);
    }
});

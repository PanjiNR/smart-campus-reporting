const activeCharts = new Set();
const pageCache = new Map();
const inflightPrefetches = new Map();
const CACHE_TTL_MS = 15000;

let chartModulePromise = null;
const loadChartJs = () => {
    if (!chartModulePromise) {
        chartModulePromise = import('chart.js/auto').then((mod) => {
            window.Chart = mod.default;
            return mod.default;
        });
    }
    return chartModulePromise;
};

const escapeHtml = (value) => String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

const destroyCharts = () => {
    activeCharts.forEach((chart) => {
        try {
            chart.destroy();
        } catch {
            // Ignore cleanup errors
        }
    });
    activeCharts.clear();
};

const initCharts = async (root = document) => {
    const canvases = root.querySelectorAll('canvas[data-chart]');
    if (!canvases.length) return;

    const Chart = await loadChartJs();
    canvases.forEach((canvas) => {
        const type = canvas.dataset.type || 'bar';
        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const values = JSON.parse(canvas.dataset.values || '[]');
        const label = canvas.dataset.label || 'Total';
        const palette = ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'];
        const isDoughnut = type === 'doughnut' || type === 'pie';

        const chart = new Chart(canvas, {
            type,
            data: {
                labels,
                datasets: [{
                    label,
                    data: values,
                    backgroundColor: isDoughnut ? palette : (type === 'line' ? 'rgba(79,70,229,.12)' : 'rgba(79,70,229,.85)'),
                    borderColor: isDoughnut ? '#ffffff' : '#4f46e5',
                    borderWidth: type === 'line' ? 3 : 1,
                    borderRadius: type === 'bar' ? 8 : 0,
                    fill: type === 'line',
                    tension: 0.35,
                    pointBackgroundColor: '#4f46e5',
                    pointRadius: 3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: isDoughnut,
                        position: 'bottom',
                        labels: { usePointStyle: true, boxWidth: 8, padding: 16, font: { size: 11 } },
                    },
                    tooltip: { intersect: false, mode: 'index' },
                },
                scales: isDoughnut ? {} : {
                    x: { grid: { display: false }, ticks: { color: '#64748b', font: { size: 11 } } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#64748b', font: { size: 11 } }, grid: { color: '#e2e8f0' } },
                },
            },
        });
        activeCharts.add(chart);
    });
};

const initPageFeatures = (root = document) => {
    destroyCharts();
    initCharts(root);

    const photoInput = root.querySelector('input[type="file"][data-preview]');
    photoInput?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        const preview = root.querySelector('#photo-preview') || document.getElementById('photo-preview');
        if (!file || !preview) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });

    root.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                const old = button.textContent;
                button.textContent = 'Tersalin!';
                setTimeout(() => { button.textContent = old; }, 1500);
            } catch {
                // Clipboard tidak tersedia.
            }
        });
    });

    // Pelapor create-report form character counter & submit guard
    const description = root.querySelector('#description');
    const counter = root.querySelector('#desc-count');
    if (description && counter) {
        const updateCounter = () => { counter.textContent = String(description.value.length); };
        description.addEventListener('input', updateCounter);
        updateCounter();
    }

    const reportForm = root.querySelector('#report-form');
    const reportSubmit = root.querySelector('#submit-button');
    reportForm?.addEventListener('submit', () => {
        pageCache.clear();
        if (reportSubmit) {
            reportSubmit.disabled = true;
            reportSubmit.textContent = 'Memeriksa laporan…';
        }
    });

    // Sarpras duplicate review decision form guard
    const decisionForm = root.querySelector('#decision-form');
    const confirmMerge = root.querySelector('#confirm-merge');
    decisionForm?.addEventListener('submit', (event) => {
        if (event.submitter?.value === 'merge' && confirmMerge && !confirmMerge.checked) {
            event.preventDefault();
            confirmMerge.reportValidity();
            confirmMerge.focus();
            return;
        }
        pageCache.clear();
        if (event.submitter) {
            event.submitter.disabled = true;
            event.submitter.textContent = 'Menyimpan keputusan…';
        }
    });

    // Clear prefetch cache on any mutating form submit
    root.querySelectorAll('form').forEach((form) => {
        if ((form.method || 'get').toLowerCase() !== 'get') {
            form.addEventListener('submit', () => pageCache.clear());
        }
    });
};

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const toggle = document.getElementById('sidebar-toggle');
    const close = document.getElementById('sidebar-close');

    const setSidebar = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay?.classList.toggle('hidden', !open);
    };

    toggle?.addEventListener('click', () => {
        setSidebar(sidebar?.classList.contains('-translate-x-full'));
    });
    close?.addEventListener('click', () => setSidebar(false));
    overlay?.addEventListener('click', () => setSidebar(false));

    // Notifications: rely on server-rendered badge initially, lazy-load dropdown on click, poll periodically when visible
    const badge = document.getElementById('notification-badge');
    const dropdown = document.getElementById('notification-dropdown');
    let notificationsLoaded = false;

    const updateBadges = (unread) => {
        if (badge) {
            if (unread > 0) {
                badge.textContent = unread > 9 ? '9+' : String(unread);
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }
        const sidebarBadge = document.getElementById('sidebar-notification-badge');
        if (sidebarBadge) {
            if (unread > 0) {
                sidebarBadge.textContent = String(unread);
                sidebarBadge.classList.remove('hidden');
            } else {
                sidebarBadge.classList.add('hidden');
            }
        }
    };

    const refreshNotifications = async () => {
        if (!badge) return;
        try {
            const response = await fetch('/notifications/poll', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            const data = await response.json();
            notificationsLoaded = true;

            updateBadges(data.unread ?? 0);

            if (dropdown) {
                dropdown.innerHTML = '';
                if (!data.items.length) {
                    dropdown.innerHTML = '<p class="px-4 py-6 text-center text-sm text-slate-500">Belum ada notifikasi.</p>';
                }
                data.items.forEach((item) => {
                    const link = document.createElement('a');
                    link.href = '/notifications';
                    link.className = `block border-b border-slate-100 px-4 py-3 text-sm transition hover:bg-slate-50 ${item.read ? '' : 'bg-indigo-50/40'}`;
                    link.innerHTML = `
                        <div class="flex items-start gap-2">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full ${item.read ? 'bg-slate-300' : 'bg-indigo-500'}"></span>
                            <div>
                                <p class="font-semibold text-slate-800">${escapeHtml(item.title)}</p>
                                <p class="mt-0.5 text-xs text-slate-500">${escapeHtml(item.body)}</p>
                                <p class="mt-1 text-[11px] font-medium uppercase tracking-wide text-indigo-600">${escapeHtml(item.created_at ?? '')}</p>
                            </div>
                        </div>`;
                    dropdown.appendChild(link);
                });
            }
        } catch {
            // Polling bersifat opsional; abaikan kegagalan jaringan.
        }
    };

    if (badge) {
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                refreshNotifications();
            }
        }, 60000);
    }

    const bell = document.getElementById('notification-bell');
    bell?.addEventListener('click', () => {
        if (!dropdown) return;
        const willOpen = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden');
        if (willOpen && !notificationsLoaded) {
            dropdown.innerHTML = '<p class="px-4 py-6 text-center text-xs text-slate-400">Memuat notifikasi…</p>';
            refreshNotifications();
        }
    });
    document.addEventListener('click', (event) => {
        if (!dropdown || dropdown.classList.contains('hidden')) return;
        if (!event.target.closest('#notification-wrap')) {
            dropdown.classList.add('hidden');
        }
    });

    // Fast SPA-like navigation + hover prefetching for authenticated app layout
    const appMain = document.getElementById('app-main');
    const progressBar = document.getElementById('app-nav-progress');

    if (appMain) {
        const isEligibleLink = (anchor) => {
            if (!anchor || !anchor.href) return false;
            if (anchor.target && anchor.target !== '_self') return false;
            if (anchor.hasAttribute('download') || anchor.dataset.noSpa !== undefined) return false;
            const url = new URL(anchor.href, window.location.origin);
            if (url.origin !== window.location.origin) return false;
            if (url.pathname.endsWith('/photo') || url.pathname === '/logout') return false;
            if (url.hash && url.pathname === window.location.pathname && url.search === window.location.search) return false;
            return true;
        };

        const fetchPageHtml = (url, useCache = true) => {
            const cached = pageCache.get(url);
            if (useCache && cached && Date.now() - cached.ts < CACHE_TTL_MS) {
                return Promise.resolve(cached);
            }
            if (inflightPrefetches.has(url)) {
                return inflightPrefetches.get(url);
            }
            const promise = fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            })
                .then(async (res) => {
                    const contentType = res.headers.get('content-type') || '';
                    if (!res.ok || !contentType.includes('text/html')) {
                        return null;
                    }
                    const entry = { html: await res.text(), finalUrl: res.url, ts: Date.now() };
                    pageCache.set(url, entry);
                    if (res.url !== url) {
                        pageCache.set(res.url, entry);
                    }
                    return entry;
                })
                .catch(() => null)
                .finally(() => {
                    inflightPrefetches.delete(url);
                });

            inflightPrefetches.set(url, promise);
            return promise;
        };

        const setProgress = (state) => {
            if (!progressBar) return;
            if (state === 'start') {
                progressBar.classList.remove('opacity-0', 'scale-x-0', 'scale-x-100');
                progressBar.classList.add('opacity-100', 'scale-x-75');
            } else {
                progressBar.classList.remove('scale-x-75');
                progressBar.classList.add('scale-x-100');
                setTimeout(() => {
                    progressBar.classList.add('opacity-0');
                    setTimeout(() => {
                        progressBar.classList.remove('scale-x-100');
                        progressBar.classList.add('scale-x-0');
                    }, 180);
                }, 120);
            }
        };

        let activeNavigationId = 0;

        const navigateTo = async (url, { pushState = true } = {}) => {
            const navId = ++activeNavigationId;
            setProgress('start');
            appMain.classList.add('opacity-60');

            const entry = await fetchPageHtml(url, true);
            if (navId !== activeNavigationId) return;

            if (!entry) {
                window.location.href = url;
                return;
            }

            const doc = new DOMParser().parseFromString(entry.html, 'text/html');
            const nextMain = doc.getElementById('app-main');
            if (!nextMain) {
                // Target page uses a different layout (e.g. public or login page)
                window.location.href = entry.finalUrl || url;
                return;
            }

            const nextHeaderMeta = doc.getElementById('app-header-meta');
            const currHeaderMeta = document.getElementById('app-header-meta');
            if (nextHeaderMeta && currHeaderMeta) {
                currHeaderMeta.innerHTML = nextHeaderMeta.innerHTML;
            }

            const nextHeaderActions = doc.getElementById('app-header-actions');
            const currHeaderActions = document.getElementById('app-header-actions');
            if (nextHeaderActions && currHeaderActions) {
                currHeaderActions.innerHTML = nextHeaderActions.innerHTML;
            }

            const nextSidebarNav = doc.querySelector('#app-sidebar nav');
            const currSidebarNav = document.querySelector('#app-sidebar nav');
            if (nextSidebarNav && currSidebarNav) {
                currSidebarNav.innerHTML = nextSidebarNav.innerHTML;
            }

            const nextCsrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const currCsrf = document.querySelector('meta[name="csrf-token"]');
            if (nextCsrf && currCsrf) {
                currCsrf.setAttribute('content', nextCsrf);
            }

            document.title = doc.title;
            appMain.innerHTML = nextMain.innerHTML;
            appMain.classList.remove('opacity-60');

            if (pushState) {
                window.history.pushState({ spa: true }, '', entry.finalUrl || url);
            }

            setSidebar(false);
            dropdown?.classList.add('hidden');
            window.scrollTo({ top: 0, behavior: 'instant' });
            initPageFeatures(appMain);
            setProgress('done');
        };

        // Prefetch sidebar links on hover/focus/touchstart with tiny debounce
        let hoverTimer = null;
        const schedulePrefetch = (event) => {
            const anchor = event.target?.closest?.('a');
            if (!isEligibleLink(anchor)) return;
            if (!anchor.closest('#app-sidebar')) return;
            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => {
                fetchPageHtml(anchor.href, true);
            }, 60);
        };

        sidebar?.addEventListener('mouseover', schedulePrefetch, { passive: true });
        sidebar?.addEventListener('focusin', schedulePrefetch, { passive: true });
        sidebar?.addEventListener('touchstart', schedulePrefetch, { passive: true });

        document.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            const anchor = event.target?.closest?.('a');
            if (!isEligibleLink(anchor)) return;
            if (!anchor.closest('#app-sidebar') && !anchor.closest('#app-main') && !anchor.closest('#app-header-actions')) {
                return;
            }
            event.preventDefault();
            navigateTo(anchor.href, { pushState: true });
        });

        window.addEventListener('popstate', () => {
            navigateTo(window.location.href, { pushState: false });
        });
    }

    initPageFeatures(document);
});

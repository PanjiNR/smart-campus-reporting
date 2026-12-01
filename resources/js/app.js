import Chart from 'chart.js/auto';

window.Chart = Chart;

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

    const badge = document.getElementById('notification-badge');
    const dropdown = document.getElementById('notification-dropdown');

    const refreshNotifications = async () => {
        if (!badge) return;
        try {
            const response = await fetch('/notifications/poll', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) return;
            const data = await response.json();

            if (data.unread > 0) {
                badge.textContent = data.unread > 9 ? '9+' : String(data.unread);
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }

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
        } catch (error) {
            // Polling bersifat opsional; abaikan kegagalan jaringan.
        }
    };

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    refreshNotifications();
    if (badge) {
        setInterval(refreshNotifications, 30000);
    }

    const bell = document.getElementById('notification-bell');
    bell?.addEventListener('click', () => {
        dropdown?.classList.toggle('hidden');
    });
    document.addEventListener('click', (event) => {
        if (!dropdown || dropdown.classList.contains('hidden')) return;
        if (!event.target.closest('#notification-wrap')) {
            dropdown.classList.add('hidden');
        }
    });

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const type = canvas.dataset.type || 'bar';
        const labels = JSON.parse(canvas.dataset.labels || '[]');
        const values = JSON.parse(canvas.dataset.values || '[]');
        const label = canvas.dataset.label || 'Total';
        const palette = ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'];
        const isDoughnut = type === 'doughnut' || type === 'pie';

        new Chart(canvas, {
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
    });

    const photoInput = document.querySelector('input[type="file"][data-preview]');
    photoInput?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        const preview = document.getElementById('photo-preview');
        if (!file || !preview) return;
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });

    const copyButtons = document.querySelectorAll('[data-copy]');
    copyButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                const old = button.textContent;
                button.textContent = 'Tersalin!';
                setTimeout(() => { button.textContent = old; }, 1500);
            } catch (error) {
                // Clipboard tidak tersedia.
            }
        });
    });
});

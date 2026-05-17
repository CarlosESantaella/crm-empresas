// Callback reminders: polls /callbacks/upcoming every 60s and fires a native
// browser Notification ~15 min before each scheduled call. All synchronous —
// no queue/scheduler/cron needed; works while at least one tab is open.

const POLL_INTERVAL_MS = 60_000;
const UPCOMING_URL = '/callbacks/upcoming';
const REMIND_URL = (id) => `/callbacks/${id}/remind`;

const notifiedThisTab = new Set();

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function refreshEnableButton() {
    const btn = document.querySelector('[data-callbacks-enable]');
    if (!btn) {
        return;
    }
    if (!('Notification' in window)) {
        btn.textContent = '⚠ Sin soporte';
        btn.title = 'Este navegador no soporta notificaciones';
        btn.disabled = true;
        btn.classList.remove('hidden');
        return;
    }
    btn.classList.remove('hidden');
    if (Notification.permission === 'granted') {
        btn.textContent = '✓ Avisos activados';
        btn.title = 'Las notificaciones están habilitadas';
        btn.disabled = true;
    } else if (Notification.permission === 'denied') {
        btn.textContent = '🔕 Avisos bloqueados';
        btn.title = 'Bloqueados por el navegador. Click en el candado de la URL → Notificaciones → Permitir, y recarga la página.';
        btn.disabled = true;
    } else {
        btn.textContent = '🔔 Activar avisos';
        btn.title = 'Activar notificaciones del navegador para callbacks';
        btn.disabled = false;
    }
}

function setupEnableButton() {
    const btn = document.querySelector('[data-callbacks-enable]');
    if (!btn || !('Notification' in window)) {
        return;
    }
    btn.addEventListener('click', async () => {
        if (Notification.permission !== 'default') {
            return;
        }
        await Notification.requestPermission();
        refreshEnableButton();
    });
    refreshEnableButton();
}

function showFeedback(level, lines) {
    const box = document.querySelector('[data-callbacks-feedback]');
    if (!box) {
        return;
    }
    const palette = {
        info: 'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-900 dark:bg-blue-950 dark:text-blue-200',
        ok: 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
        warn: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200',
        error: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
    };
    box.className = `mb-4 rounded-md border px-4 py-3 text-sm ${palette[level] ?? palette.info}`;
    box.innerHTML = lines.map((l) => `<div>${l}</div>`).join('');
}

function setupTestButton() {
    const btn = document.querySelector('[data-callbacks-test]');
    if (!btn || !('Notification' in window)) {
        return;
    }
    btn.classList.remove('hidden');
    btn.addEventListener('click', async () => {
        console.log('[callbacks] Probar aviso · permission=', Notification.permission);

        if (Notification.permission === 'default') {
            showFeedback('info', ['Solicitando permiso de notificaciones del navegador…']);
            try {
                await Notification.requestPermission();
            } catch (err) {
                console.error('[callbacks] requestPermission error', err);
            }
            refreshEnableButton();
        }

        if (Notification.permission === 'denied') {
            showFeedback('error', [
                '🔕 <b>Notificaciones bloqueadas en este navegador.</b>',
                'Click el candado/icono junto a la URL → Notificaciones → Permitir → recarga la página.',
            ]);
            return;
        }

        if (Notification.permission !== 'granted') {
            showFeedback('warn', ['Permiso indefinido. Vuelve a hacer click en "Probar aviso".']);
            return;
        }

        let n;
        try {
            n = new Notification('🧪 Aviso de prueba', {
                body: 'Si ves esto, las notificaciones funcionan.',
                tag: 'callback-test',
                requireInteraction: false,
            });
        } catch (err) {
            console.error('[callbacks] new Notification() lanzó error:', err);
            showFeedback('error', [
                `❌ <b>Error al crear la notificación:</b> ${err.message}`,
                'En Chrome esto suele significar que necesitas un Service Worker. Avisa al equipo.',
            ]);
            return;
        }

        showFeedback('info', [
            '⏳ Notificación enviada al sistema operativo. Esperando confirmación…',
            `Permiso del navegador: <b>granted</b>. Si no la ves en pantalla, el bloqueador es del SO/Chrome.`,
        ]);

        let shown = false;
        n.onshow = () => {
            shown = true;
            console.log('[callbacks] Notification onshow');
            showFeedback('ok', [
                '✅ <b>La notificación se mostró correctamente.</b>',
                'Los avisos reales de callback llegarán 15 min antes de cada hora programada.',
            ]);
        };
        n.onerror = (e) => {
            console.error('[callbacks] Notification onerror', e);
            showFeedback('error', [
                '❌ <b>El SO rechazó la notificación.</b> Revisa permisos del SO para tu navegador.',
            ]);
        };

        // Si en 1.5 s no llegó onshow, asumimos que el SO está silenciando
        setTimeout(() => {
            if (shown) return;
            showFeedback('warn', [
                '⚠ <b>Notificación creada pero no se mostró en pantalla.</b>',
                'Causa típica: el sistema operativo o el navegador la silenció.',
                '<b>Windows:</b> Configuración → Sistema → Notificaciones → tu navegador <b>activado</b>.',
                '<b>Windows:</b> "Asistente de concentración" en <b>Desactivado</b> (o que permita Chrome).',
                '<b>Chrome:</b> chrome://settings/content/notifications → confirma que <code>localhost:8000</code> esté en "Permitido".',
                '<b>Brave/Edge/Firefox:</b> revisa la sección equivalente de notificaciones del sitio.',
            ]);
        }, 1500);
    });
}

async function claimRemind(id) {
    try {
        const response = await fetch(REMIND_URL(id), {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            return false;
        }
        const data = await response.json();
        return data.ok === true;
    } catch {
        return false;
    }
}

function fireNotification(item) {
    const time = new Date(item.scheduled_at).toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit',
    });
    const title = `📞 Llamar a ${item.contact_name ?? 'contacto'}`;
    const lines = [
        `${item.company_name ?? ''} · ${item.phone_number}`,
        `Programado a las ${time}`,
    ];
    if (item.notes) {
        lines.push(item.notes);
    }
    new Notification(title, {
        body: lines.join('\n'),
        tag: `callback-${item.id}`,
        requireInteraction: true,
    });
}

async function pollOnce() {
    if (Notification.permission !== 'granted') {
        return;
    }
    let payload;
    try {
        const response = await fetch(UPCOMING_URL, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            return;
        }
        payload = await response.json();
    } catch {
        return;
    }

    for (const item of payload.callbacks ?? []) {
        if (notifiedThisTab.has(item.id)) {
            continue;
        }
        notifiedThisTab.add(item.id);

        const winRace = await claimRemind(item.id);
        if (winRace) {
            fireNotification(item);
        }
    }
}

function startPolling() {
    if (!('Notification' in window)) {
        return;
    }
    pollOnce();
    setInterval(pollOnce, POLL_INTERVAL_MS);
}

function init() {
    setupEnableButton();
    setupTestButton();
    startPolling();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

// ---------------------------------------------------------------------------
// Bell dropdown (Alpine component) — exposed globally so x-data="callbacksBell()" works.
// Polls /callbacks/summary every 60s, exposes count + next 8 pending callbacks.
// ---------------------------------------------------------------------------

const SUMMARY_URL = '/callbacks/summary';
const COMPLETE_URL = (id) => `/callbacks/${id}/complete`;

function formatWhen(iso) {
    const date = new Date(iso);
    const now = new Date();
    const diffMs = date.getTime() - now.getTime();
    const time = date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    const sameDay = (a, b) =>
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate();

    const tomorrow = new Date(now);
    tomorrow.setDate(now.getDate() + 1);

    if (diffMs < 0) {
        const mins = Math.round(-diffMs / 60_000);
        if (mins < 60) return `Vencido hace ${mins} min`;
        const hrs = Math.round(mins / 60);
        if (hrs < 24) return `Vencido hace ${hrs} h`;
        return `Vencido el ${date.toLocaleDateString([], { day: '2-digit', month: 'short' })} ${time}`;
    }
    if (sameDay(date, now)) return `Hoy ${time}`;
    if (sameDay(date, tomorrow)) return `Mañana ${time}`;
    return `${date.toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short' })} ${time}`;
}

async function fetchSummary() {
    const res = await fetch(SUMMARY_URL, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
    if (!res.ok) return null;
    return res.json();
}

async function markCallbackDone(id) {
    return fetch(COMPLETE_URL(id), {
        method: 'PATCH',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    });
}

window.callbacksBell = function () {
    return {
        open: false,
        count: 0,
        next: [],
        async init() {
            await this.refresh();
            setInterval(() => this.refresh(), 60_000);
        },
        async refresh() {
            try {
                const data = await fetchSummary();
                if (!data) return;
                this.count = data.total_pending ?? 0;
                this.next = (data.next ?? []).map((cb) => ({
                    ...cb,
                    label_when: formatWhen(cb.scheduled_at),
                }));
            } catch (err) {
                console.warn('[callbacks] bell refresh failed', err);
            }
        },
        async markDone(id) {
            try {
                await markCallbackDone(id);
            } catch (err) {
                console.warn('[callbacks] markDone failed', err);
            }
            await this.refresh();
        },
    };
};

window.callbacksBanner = function () {
    return {
        active: [],
        async init() {
            await this.refresh();
            setInterval(() => this.refresh(), 30_000);
        },
        async refresh() {
            try {
                const data = await fetchSummary();
                if (!data) return;
                this.active = (data.active ?? []).map((cb) => ({
                    ...cb,
                    label_when: formatWhen(cb.scheduled_at),
                }));
            } catch (err) {
                console.warn('[callbacks] banner refresh failed', err);
            }
        },
        async markDone(id) {
            try {
                await markCallbackDone(id);
            } catch (err) {
                console.warn('[callbacks] banner markDone failed', err);
            }
            await this.refresh();
        },
    };
};

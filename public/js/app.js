const form = document.getElementById('inn-form');
const input = document.getElementById('inn-input');
const submitBtn = form.querySelector('button[type="submit"]');
const refreshBtn = document.getElementById('refresh');
const enablePushBtn = document.getElementById('enable-push');
const result = document.getElementById('result');
const status = document.getElementById('status');
const errorBox = document.getElementById('error');

const fields = {
    inn: result.querySelector('[data-field="inn"]'),
    name: result.querySelector('[data-field="name"]'),
    active: result.querySelector('[data-field="active"]'),
    okved: result.querySelector('[data-field="okved"]'),
};

let realtime = null;
let lastInn = null;

const updateRefreshState = () => {
    if (!lastInn) {
        refreshBtn.disabled = true;
        refreshBtn.textContent = 'Обновить асинхронно';
        refreshBtn.removeAttribute('title');
        return;
    }

    const stale = input.value.trim() !== lastInn;
    refreshBtn.disabled = stale;
    refreshBtn.textContent = `Обновить ${lastInn}`;
    refreshBtn.title = stale ? 'Поле изменилось — сначала нажмите «Проверить»' : '';
};

const showError = (message) => {
    errorBox.textContent = message;
    errorBox.hidden = false;
    status.hidden = true;
    result.hidden = true;
};

const showStatus = (message) => {
    status.textContent = message;
    status.hidden = false;
    errorBox.hidden = true;
};

const formatTime = (date) => date.toLocaleTimeString('ru-RU');

const showResult = (data, options = {}) => {
    fields.inn.textContent = data.inn;
    fields.name.textContent = data.name;
    fields.active.textContent = data.active ? 'Активна' : 'Не активна';
    fields.active.className = data.active ? 'badge-active' : 'badge-inactive';
    fields.okved.textContent = data.okved ?? '—';
    errorBox.hidden = true;
    result.hidden = false;
    lastInn = data.inn;
    updateRefreshState();

    if (options.realtime) {
        showStatus(`Обновлено по WebSocket в ${formatTime(new Date())}`);
        result.classList.remove('flash');
        void result.offsetWidth;
        result.classList.add('flash');
    } else {
        status.hidden = true;
    }
};

const subscribeToRealtime = (inn) => {
    if (realtime) {
        realtime.close();
    }

    if (!window.MERCURE_PUBLIC_URL) {
        return;
    }

    const url = new URL(window.MERCURE_PUBLIC_URL);
    url.searchParams.append('topic', `inn/${inn}`);

    realtime = new EventSource(url.toString());
    realtime.onopen = () => console.info(`[mercure] subscribed: inn/${inn}`);
    realtime.onmessage = (event) => {
        console.info('[mercure] message', event.data);
        const payload = JSON.parse(event.data);
        if (payload.event === 'lookup.completed') {
            showResult(payload.data, { realtime: true });
        } else if (payload.event === 'lookup.failed') {
            showError(payload.message);
        }
    };
    realtime.onerror = (e) => console.warn('[mercure] error', e);
};

const fetchJson = async (url, init = {}) => {
    const response = await fetch(url, {
        ...init,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', ...(init.headers ?? {}) },
    });
    const payload = await response.json();
    return { ok: response.ok, status: response.status, payload };
};

form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const inn = input.value.trim();
    if (!/^\d{10}$|^\d{12}$/.test(inn)) {
        showError('ИНН должен содержать 10 или 12 цифр.');
        return;
    }

    submitBtn.disabled = true;
    try {
        const { ok, payload } = await fetchJson(`/api/inn/${encodeURIComponent(inn)}`);
        if (!ok) {
            showError(payload?.error?.message ?? 'Не удалось получить данные.');
            return;
        }
        subscribeToRealtime(inn);
        showResult(payload.data);
    } catch (e) {
        showError('Ошибка сети. Попробуйте позже.');
    } finally {
        submitBtn.disabled = false;
    }
});

refreshBtn.addEventListener('click', async () => {
    if (!lastInn || input.value.trim() !== lastInn) {
        return;
    }

    refreshBtn.disabled = true;
    showStatus(`Запрос на обновление ${lastInn} отправлен в очередь, ждём апдейта по WebSocket...`);
    try {
        const { ok, payload } = await fetchJson(`/api/inn/${encodeURIComponent(lastInn)}/refresh`, { method: 'POST' });
        if (!ok) {
            showError(payload?.error?.message ?? 'Не удалось поставить в очередь.');
        }
    } catch (e) {
        showError('Ошибка сети. Попробуйте позже.');
    } finally {
        updateRefreshState();
    }
});

input.addEventListener('input', updateRefreshState);

const urlBase64ToUint8Array = (base64String) => {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = atob(base64);
    return Uint8Array.from(rawData, (c) => c.charCodeAt(0));
};

const enablePush = async () => {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        return;
    }

    const { payload } = await fetchJson('/api/push/key');
    const publicKey = payload?.data?.publicKey;
    if (!publicKey) {
        showError('Push-уведомления не настроены на сервере.');
        return;
    }

    const registration = await navigator.serviceWorker.register('/sw.js');
    await navigator.serviceWorker.ready;

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
        return;
    }

    const subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(publicKey),
    });

    await fetchJson('/api/push/subscribe', {
        method: 'POST',
        body: JSON.stringify(subscription.toJSON()),
    });

    enablePushBtn.hidden = true;
};

const initPushButton = async () => {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || Notification.permission === 'denied') {
        return;
    }

    const { payload } = await fetchJson('/api/push/key').catch(() => ({ payload: {} }));
    if (!payload?.data?.publicKey) {
        return;
    }

    enablePushBtn.hidden = Notification.permission === 'granted';
    enablePushBtn.addEventListener('click', enablePush);
};

initPushButton();

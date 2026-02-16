/**
 * App entry point — wires views, state, and API together.
 */
import { ApiClient } from './api.js';
import { store } from './state.js';
import { initLogin, tryRestoreSession } from './views/login.js';
import { initGroups, startGroupPolling, stopGroupPolling } from './views/groups.js';
import { initChat } from './views/chat.js';
import { initNotifications } from './utils/notify.js';

// ── Configuration ────────────────────────────────────────
const API_BASE_URL = window.CHAT_API_URL || 'http://localhost:8080';
const api = new ApiClient(API_BASE_URL);

// ── Screen switching ─────────────────────────────────────
const loginScreen = document.getElementById('login-screen');
const appScreen   = document.getElementById('app-screen');

function showLogin() {
    loginScreen.classList.remove('hidden');
    appScreen.classList.add('hidden');
    stopGroupPolling();
}

function showApp() {
    loginScreen.classList.add('hidden');
    appScreen.classList.remove('hidden');

    // Set username in sidebar
    document.getElementById('sidebar-username').textContent = `@${store.user?.username || ''}`;

    // Start loading groups
    startGroupPolling();
}

// ── State listeners ──────────────────────────────────────
store.on('auth-changed', () => {
    if (store.isAuthenticated) {
        api.setToken(store.token);
        showApp();
    } else {
        api.clearToken();
        showLogin();
    }
});

// ── Logout ───────────────────────────────────────────────
document.getElementById('logout-btn').addEventListener('click', () => {
    if (confirm('Sign out? You will need your token to sign back in.')) {
        store.clearAuth();
    }
});

// ── Initialize views ─────────────────────────────────────
initLogin(api);
initGroups(api);
initChat(api);
initNotifications();

// ── Bootstrap ────────────────────────────────────────────
(async () => {
    const restored = await tryRestoreSession(api);
    if (!restored) {
        showLogin();
    }
})();

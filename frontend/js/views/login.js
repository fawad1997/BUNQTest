/**
 * Login / account creation view.
 */
import { store } from '../state.js';
import { ApiError } from '../api.js';

let api;

export function initLogin(apiClient) {
    api = apiClient;

    const tabCreate   = document.getElementById('tab-create');
    const tabToken    = document.getElementById('tab-token');
    const createForm  = document.getElementById('create-form');
    const tokenForm   = document.getElementById('token-form');
    const loginError  = document.getElementById('login-error');
    const tokenReveal = document.getElementById('token-reveal');

    // ── Tab switching ────────────────────────────────────
    tabCreate.addEventListener('click', () => {
        tabCreate.classList.add('tab-active');
        tabToken.classList.remove('tab-active');
        tabToken.classList.add('text-dark-400');
        tabCreate.classList.remove('text-dark-400');
        createForm.classList.remove('hidden');
        tokenForm.classList.add('hidden');
        tokenReveal.classList.add('hidden');
        hideError();
    });

    tabToken.addEventListener('click', () => {
        tabToken.classList.add('tab-active');
        tabCreate.classList.remove('tab-active');
        tabCreate.classList.add('text-dark-400');
        tabToken.classList.remove('text-dark-400');
        tokenForm.classList.remove('hidden');
        createForm.classList.add('hidden');
        tokenReveal.classList.add('hidden');
        hideError();
    });

    // ── Create account ───────────────────────────────────
    createForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideError();

        const input    = document.getElementById('username-input');
        const username = input.value.trim();

        if (!username) return showError('Username is required.');
        if (!/^[a-zA-Z0-9_\-]+$/.test(username)) return showError('Only letters, numbers, _ and - are allowed.');

        try {
            const res = await api.createUser(username);
            const userData = res.data;

            // Show token reveal
            document.getElementById('token-display').textContent = userData.token;
            tokenReveal.classList.remove('hidden');
            createForm.classList.add('hidden');

            // Copy button
            document.getElementById('copy-token-btn').onclick = () => {
                navigator.clipboard.writeText(userData.token).then(() => {
                    document.getElementById('copy-token-btn').textContent = 'Copied!';
                    setTimeout(() => document.getElementById('copy-token-btn').textContent = 'Copy', 2000);
                });
            };

            // Continue button
            document.getElementById('continue-btn').onclick = () => {
                api.setToken(userData.token);
                // Store user without the token field for state
                const { token, ...user } = userData;
                store.setAuth(user, userData.token);
            };
        } catch (err) {
            showError(err instanceof ApiError ? err.message : 'Something went wrong.');
        }
    });

    // ── Sign in with token ───────────────────────────────
    tokenForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideError();

        const input = document.getElementById('token-input');
        const token = input.value.trim();

        if (!token) return showError('Token is required.');

        try {
            api.setToken(token);
            const res = await api.getMe();
            store.setAuth(res.data, token);
        } catch (err) {
            api.clearToken();
            showError(err instanceof ApiError ? err.message : 'Something went wrong.');
        }
    });

    function showError(msg) {
        loginError.textContent = msg;
        loginError.classList.remove('hidden');
    }

    function hideError() {
        loginError.classList.add('hidden');
    }
}

/**
 * Try to restore session from stored token.
 * Returns true if session was restored.
 */
export async function tryRestoreSession(apiClient) {
    if (!store.token) return false;

    try {
        apiClient.setToken(store.token);
        const res = await apiClient.getMe();
        store.setAuth(res.data, store.token);
        return true;
    } catch {
        store.clearAuth();
        apiClient.clearToken();
        return false;
    }
}

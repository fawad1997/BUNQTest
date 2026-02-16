/**
 * API client — wraps all backend HTTP calls.
 */

const DEFAULT_BASE_URL = 'http://localhost:8080';

export class ApiError extends Error {
    constructor(status, message) {
        super(message);
        this.status = status;
    }
}

export class ApiClient {
    #baseUrl;
    #token;

    constructor(baseUrl = DEFAULT_BASE_URL) {
        this.#baseUrl = baseUrl.replace(/\/+$/, '');
        this.#token = null;
    }

    setToken(token) {
        this.#token = token;
    }

    clearToken() {
        this.#token = null;
    }

    // ── Users ────────────────────────────────────────────

    async createUser(username) {
        return this.#post('/users', { username }, false);
    }

    async getMe() {
        return this.#get('/users/me');
    }

    // ── Groups ───────────────────────────────────────────

    async createGroup(name) {
        return this.#post('/groups', { name });
    }

    async listGroups() {
        return this.#get('/groups');
    }

    async getGroup(id) {
        return this.#get(`/groups/${id}`);
    }

    async joinGroup(id) {
        return this.#post(`/groups/${id}/join`);
    }

    async leaveGroup(id) {
        return this.#delete(`/groups/${id}/leave`);
    }

    // ── Messages ─────────────────────────────────────────

    async sendMessage(groupId, content) {
        return this.#post(`/groups/${groupId}/messages`, { content });
    }

    async listMessages(groupId, sinceId = null, limit = null) {
        const params = new URLSearchParams();
        if (sinceId != null) params.set('since_id', String(sinceId));
        if (limit != null) params.set('limit', String(limit));
        const qs = params.toString();
        return this.#get(`/groups/${groupId}/messages${qs ? '?' + qs : ''}`);
    }

    // ── Internal ─────────────────────────────────────────

    async #get(path) {
        return this.#request('GET', path);
    }

    async #post(path, body = null, auth = true) {
        return this.#request('POST', path, body, auth);
    }

    async #delete(path) {
        return this.#request('DELETE', path);
    }

    async #request(method, path, body = null, auth = true) {
        const headers = { 'Accept': 'application/json' };

        if (auth && this.#token) {
            headers['Authorization'] = `Bearer ${this.#token}`;
        }

        const options = { method, headers };

        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        let res;
        try {
            res = await fetch(`${this.#baseUrl}${path}`, options);
        } catch (err) {
            throw new ApiError(0, 'Network error — is the server running?');
        }

        // No content
        if (res.status === 204) return null;

        const json = await res.json().catch(() => null);

        if (!res.ok) {
            const msg = json?.error?.message || `HTTP ${res.status}`;
            throw new ApiError(res.status, msg);
        }

        return json;
    }
}

/**
 * Simple reactive state store with event-based change notification.
 */

const STORAGE_KEY = 'chat_app_state';

class Store extends EventTarget {
    #state;

    constructor() {
        super();
        this.#state = {
            user: null,      // { id, username, created_at }
            token: null,     // bearer token string
            groups: [],      // array of group objects (with is_member flag)
            activeGroupId: null,
            messages: {},    // { [groupId]: { items: [], lastSeenId: 0 } }
            unreadCounts: {},// { [groupId]: number }
        };

        this.#loadFromStorage();
    }

    // ── Getters ──────────────────────────────────────────

    get user() { return this.#state.user; }
    get token() { return this.#state.token; }
    get groups() { return this.#state.groups; }
    get activeGroupId() { return this.#state.activeGroupId; }

    get isAuthenticated() { return !!this.#state.token; }

    getMessages(groupId) {
        return this.#state.messages[groupId]?.items || [];
    }

    getLastSeenId(groupId) {
        return this.#state.messages[groupId]?.lastSeenId || 0;
    }

    getUnreadCount(groupId) {
        return this.#state.unreadCounts[groupId] || 0;
    }

    get totalUnread() {
        return Object.values(this.#state.unreadCounts).reduce((a, b) => a + b, 0);
    }

    getActiveGroup() {
        return this.#state.groups.find(g => g.id === this.#state.activeGroupId) || null;
    }

    isGroupMember(groupId) {
        const g = this.#state.groups.find(g => g.id === groupId);
        return g?.is_member === true;
    }

    // ── Setters ──────────────────────────────────────────

    setAuth(user, token) {
        this.#state.user = user;
        this.#state.token = token;
        this.#saveToStorage();
        this.#emit('auth-changed');
    }

    clearAuth() {
        this.#state.user = null;
        this.#state.token = null;
        this.#state.groups = [];
        this.#state.activeGroupId = null;
        this.#state.messages = {};
        this.#state.unreadCounts = {};
        this.#clearStorage();
        this.#emit('auth-changed');
    }

    setGroups(groups) {
        this.#state.groups = groups;
        this.#emit('groups-updated');
    }

    setActiveGroup(groupId) {
        this.#state.activeGroupId = groupId;

        // Clear unread for this group
        if (groupId && this.#state.unreadCounts[groupId]) {
            this.#state.unreadCounts[groupId] = 0;
            this.#emit('unread-changed');
        }

        this.#emit('active-group-changed');
    }

    /**
     * Set or replace all messages for a group (initial load).
     */
    setMessages(groupId, messages) {
        const lastId = messages.length > 0 ? messages[messages.length - 1].id : 0;
        this.#state.messages[groupId] = { items: messages, lastSeenId: lastId };
        this.#emit('messages-updated', { groupId });
    }

    /**
     * Append new messages from polling.
     * Returns the count of new messages added.
     */
    appendMessages(groupId, newMessages) {
        if (newMessages.length === 0) return 0;

        if (!this.#state.messages[groupId]) {
            this.#state.messages[groupId] = { items: [], lastSeenId: 0 };
        }

        const bucket = this.#state.messages[groupId];
        bucket.items.push(...newMessages);
        bucket.lastSeenId = newMessages[newMessages.length - 1].id;

        // Track unread for non-active groups
        if (groupId !== this.#state.activeGroupId) {
            this.#state.unreadCounts[groupId] = (this.#state.unreadCounts[groupId] || 0) + newMessages.length;
            this.#emit('unread-changed');
        }

        this.#emit('messages-updated', { groupId });
        return newMessages.length;
    }

    clearMessages(groupId) {
        delete this.#state.messages[groupId];
    }

    // ── Persistence ──────────────────────────────────────

    #saveToStorage() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({
                user: this.#state.user,
                token: this.#state.token,
            }));
        } catch { /* storage full / unavailable */ }
    }

    #loadFromStorage() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const { user, token } = JSON.parse(raw);
                this.#state.user = user || null;
                this.#state.token = token || null;
            }
        } catch { /* corrupt data */ }
    }

    #clearStorage() {
        try { localStorage.removeItem(STORAGE_KEY); } catch { /* noop */ }
    }

    // ── Events ───────────────────────────────────────────

    #emit(type, detail = null) {
        this.dispatchEvent(new CustomEvent(type, { detail }));
    }

    on(type, handler) {
        this.addEventListener(type, handler);
    }

    off(type, handler) {
        this.removeEventListener(type, handler);
    }
}

export const store = new Store();

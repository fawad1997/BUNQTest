/**
 * Chat view — message list, send form, polling.
 */
import { store } from '../state.js';
import { ApiError } from '../api.js';
import { startPolling, stopPolling } from '../utils/polling.js';
import { playNotificationBeep } from '../utils/notify.js';
import { loadGroups } from './groups.js';

let api;

export function initChat(apiClient) {
    api = apiClient;

    // ── Send message ─────────────────────────────────────
    document.getElementById('message-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('message-input');
        const content = input.value.trim();
        if (!content) return;

        const groupId = store.activeGroupId;
        if (!groupId) return;

        const sendBtn = document.getElementById('send-btn');
        sendBtn.disabled = true;
        sendBtn.textContent = '...';

        try {
            const res = await api.sendMessage(groupId, content);
            // Append the sent message immediately
            store.appendMessages(groupId, [res.data]);
            input.value = '';
            updateCharCount('');
        } catch (err) {
            showToast(err instanceof ApiError ? err.message : 'Failed to send message.');
        } finally {
            sendBtn.disabled = false;
            sendBtn.textContent = 'Send';
            input.focus();
        }
    });

    // ── Character counter ────────────────────────────────
    document.getElementById('message-input').addEventListener('input', (e) => {
        updateCharCount(e.target.value);
    });

    // ── Back button (mobile) ─────────────────────────────
    document.getElementById('back-btn').addEventListener('click', () => {
        store.setActiveGroup(null);
        document.getElementById('sidebar').classList.remove('hidden');
        document.getElementById('chat-area').classList.add('hidden', 'md:flex');
        stopPolling();
    });

    // ── Leave group ──────────────────────────────────────
    document.getElementById('leave-group-btn').addEventListener('click', async () => {
        const group = store.getActiveGroup();
        if (!group) return;

        if (!confirm(`Leave "${group.name}"?`)) return;

        try {
            await api.leaveGroup(group.id);
            stopPolling();
            store.clearMessages(group.id);
            store.setActiveGroup(null);
            await loadGroups();
            showToast('Left the group.');
        } catch (err) {
            showToast(err instanceof ApiError ? err.message : 'Failed to leave group.');
        }
    });

    // ── Join from chat area  ─────────────────────────────
    document.getElementById('join-from-chat-btn').addEventListener('click', async () => {
        const groupId = store.activeGroupId;
        if (!groupId) return;

        try {
            await api.joinGroup(groupId);
            await loadGroups();
            showActiveChat(groupId);
            showToast('Joined the group!');
        } catch (err) {
            showToast(err instanceof ApiError ? err.message : 'Failed to join.');
        }
    });

    // ── State listeners ──────────────────────────────────
    store.on('active-group-changed', onActiveGroupChanged);
    store.on('messages-updated', onMessagesUpdated);
}

async function onActiveGroupChanged() {
    const groupId = store.activeGroupId;

    stopPolling();

    // Show/hide panels
    const noGroup  = document.getElementById('no-group');
    const active   = document.getElementById('active-chat');
    const notMember = document.getElementById('not-member');
    const chatArea  = document.getElementById('chat-area');

    if (!groupId) {
        noGroup.classList.remove('hidden');
        active.classList.add('hidden');
        notMember.classList.add('hidden');
        return;
    }

    // Ensure chat area visible
    chatArea.classList.remove('hidden');
    chatArea.classList.add('md:flex');

    const group = store.getActiveGroup();
    if (group) {
        document.getElementById('chat-group-name').textContent = group.name;
        document.getElementById('chat-group-meta').textContent = `Created ${formatDate(group.created_at)}`;
    }

    if (!store.isGroupMember(groupId)) {
        noGroup.classList.add('hidden');
        active.classList.add('hidden');
        notMember.classList.remove('hidden');
        return;
    }

    showActiveChat(groupId);
}

async function showActiveChat(groupId) {
    const noGroup   = document.getElementById('no-group');
    const active    = document.getElementById('active-chat');
    const notMember = document.getElementById('not-member');

    noGroup.classList.add('hidden');
    notMember.classList.add('hidden');
    active.classList.remove('hidden');

    // Load initial messages
    try {
        const res = await api.listMessages(groupId);
        store.setMessages(groupId, res.data);
    } catch (err) {
        if (err instanceof ApiError && err.status === 403) {
            active.classList.add('hidden');
            notMember.classList.remove('hidden');
            return;
        }
    }

    // Start polling
    startPolling(api, groupId);

    // Focus input
    document.getElementById('message-input').focus();
}

function onMessagesUpdated(e) {
    const { groupId } = e.detail || {};

    // Only re-render if it's the active group
    if (groupId !== store.activeGroupId) return;

    renderMessages(groupId);
}

function renderMessages(groupId) {
    const container = document.getElementById('message-list');
    const messages = store.getMessages(groupId);
    const currentUserId = store.user?.id;

    if (messages.length === 0) {
        container.innerHTML = `
            <div class="flex-1 flex items-center justify-center h-full">
                <div class="text-center text-dark-500">
                    <p class="text-lg">No messages yet</p>
                    <p class="text-sm">Say hello! 👋</p>
                </div>
            </div>`;
        return;
    }

    const wasAtBottom = isScrolledToBottom(container);

    container.innerHTML = messages.map((msg, i) => {
        const isMine = msg.user_id == currentUserId;
        const showAuthor = !isMine && (i === 0 || messages[i - 1].user_id !== msg.user_id);
        const color = getUserColor(msg.username || `user-${msg.user_id}`);

        return `
            <div class="flex ${isMine ? 'justify-end' : 'justify-start'} msg-appear">
                <div class="max-w-[75%] ${isMine ? 'bg-blue-600 text-white' : 'bg-dark-800 text-dark-100'} rounded-2xl px-4 py-2 ${isMine ? 'rounded-br-md' : 'rounded-bl-md'}">
                    ${showAuthor ? `<p class="text-xs font-semibold mb-0.5" style="color: ${color}">${escapeHtml(msg.username || 'Unknown')}</p>` : ''}
                    <p class="text-sm break-words whitespace-pre-wrap">${escapeHtml(msg.content)}</p>
                    <p class="text-[10px] mt-1 ${isMine ? 'text-blue-200' : 'text-dark-500'} text-right">${formatTime(msg.created_at)}</p>
                </div>
            </div>`;
    }).join('');

    // Auto-scroll to bottom if user was already at the bottom
    if (wasAtBottom) {
        scrollToBottom(container);
    }
}

// ── Helpers ──────────────────────────────────────────────

function isScrolledToBottom(el) {
    return el.scrollHeight - el.scrollTop - el.clientHeight < 60;
}

function scrollToBottom(el) {
    requestAnimationFrame(() => {
        el.scrollTop = el.scrollHeight;
    });
}

function updateCharCount(value) {
    const counter = document.getElementById('char-count');
    if (value.length > 9000) {
        counter.classList.remove('hidden');
        counter.textContent = `${value.length.toLocaleString()} / 10,000`;
        counter.classList.toggle('text-red-400', value.length > 9900);
    } else {
        counter.classList.add('hidden');
    }
}

function formatTime(isoString) {
    try {
        const d = new Date(isoString);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch {
        return '';
    }
}

function formatDate(isoString) {
    try {
        const d = new Date(isoString);
        return d.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
    } catch {
        return '';
    }
}

function getUserColor(username) {
    let hash = 0;
    for (let i = 0; i < username.length; i++) {
        hash = username.charCodeAt(i) + ((hash << 5) - hash);
    }
    const hue = Math.abs(hash) % 360;
    return `hsl(${hue}, 70%, 65%)`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showToast(msg) {
    const toast = document.getElementById('toast');
    document.getElementById('toast-message').textContent = msg;
    toast.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
    setTimeout(() => {
        toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
    }, 3000);
}

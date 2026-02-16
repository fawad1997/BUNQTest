/**
 * Groups sidebar view — list, create, join, leave groups.
 */
import { store } from '../state.js';
import { ApiError } from '../api.js';

let api;
let refreshInterval = null;

export function initGroups(apiClient) {
    api = apiClient;

    const createBtn   = document.getElementById('create-group-btn');
    const createPanel = document.getElementById('create-group-form');
    const cancelBtn   = document.getElementById('cancel-create-group');
    const newGroupForm = document.getElementById('new-group-form');

    // Toggle create form
    createBtn.addEventListener('click', () => {
        createPanel.classList.toggle('hidden');
        if (!createPanel.classList.contains('hidden')) {
            document.getElementById('group-name-input').focus();
        }
    });

    cancelBtn.addEventListener('click', () => {
        createPanel.classList.add('hidden');
        document.getElementById('group-name-input').value = '';
    });

    // Create group
    newGroupForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('group-name-input');
        const name = input.value.trim();
        if (!name) return;

        try {
            await api.createGroup(name);
            input.value = '';
            createPanel.classList.add('hidden');
            await loadGroups();
        } catch (err) {
            showToast(err instanceof ApiError ? err.message : 'Failed to create group.');
        }
    });

    // Listen for state changes
    store.on('groups-updated', renderGroupList);
    store.on('active-group-changed', renderGroupList);
    store.on('unread-changed', renderGroupList);
}

export async function loadGroups() {
    try {
        const res = await api.listGroups();
        store.setGroups(res.data);
    } catch (err) {
        console.error('Failed to load groups:', err);
    }
}

export function startGroupPolling() {
    stopGroupPolling();
    loadGroups();
    refreshInterval = setInterval(loadGroups, 10_000);
}

export function stopGroupPolling() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

function renderGroupList() {
    const container = document.getElementById('group-list');
    const groups = store.groups;

    if (groups.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8 text-dark-500">
                <p class="text-lg mb-1">No groups yet</p>
                <p class="text-sm">Create one to get started!</p>
            </div>`;
        return;
    }

    container.innerHTML = groups.map(group => {
        const isActive = group.id === store.activeGroupId;
        const isMember = group.is_member;
        const unread = store.getUnreadCount(group.id);

        return `
            <div class="group-item flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer transition-colors
                        ${isActive ? 'bg-blue-600/20 border border-blue-500/30' : 'hover:bg-dark-800 border border-transparent'}"
                 data-group-id="${group.id}">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-medium text-sm truncate ${isActive ? 'text-white' : 'text-dark-200'}">${escapeHtml(group.name)}</span>
                        ${unread > 0 ? `<span class="bg-blue-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full">${unread}</span>` : ''}
                    </div>
                    <span class="text-xs ${isMember ? 'text-green-500' : 'text-dark-500'}">${isMember ? 'Joined' : 'Not joined'}</span>
                </div>
                ${!isMember ? `<button class="join-btn shrink-0 text-xs bg-blue-600 hover:bg-blue-500 text-white px-2.5 py-1 rounded transition-colors" data-group-id="${group.id}">Join</button>` : ''}
            </div>`;
    }).join('');

    // Click handlers
    container.querySelectorAll('.group-item').forEach(el => {
        el.addEventListener('click', (e) => {
            // Don't navigate if clicking the join button
            if (e.target.closest('.join-btn')) return;
            const groupId = parseInt(el.dataset.groupId);
            selectGroup(groupId);
        });
    });

    container.querySelectorAll('.join-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();
            const groupId = parseInt(btn.dataset.groupId);
            try {
                await api.joinGroup(groupId);
                await loadGroups();
                showToast('Joined the group!');
            } catch (err) {
                if (err instanceof ApiError && err.status === 409) {
                    await loadGroups(); // Refresh state
                } else {
                    showToast(err instanceof ApiError ? err.message : 'Failed to join group.');
                }
            }
        });
    });
}

function selectGroup(groupId) {
    store.setActiveGroup(groupId);

    // On mobile, show the chat area and hide sidebar
    if (window.innerWidth < 768) {
        document.getElementById('sidebar').classList.add('hidden');
        document.getElementById('chat-area').classList.remove('hidden');
    }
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

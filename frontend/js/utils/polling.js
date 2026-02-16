/**
 * Polling manager — periodically fetches new messages for the active group.
 */
import { store } from '../state.js';
import { playNotificationBeep } from './notify.js';

let pollTimer = null;
const POLL_INTERVAL = 3_000; // 3 seconds

export function startPolling(api, groupId) {
    stopPolling();

    const poll = async () => {
        try {
            const sinceId = store.getLastSeenId(groupId);
            const res = await api.listMessages(groupId, sinceId || null);
            const newMsgs = res.data;

            if (newMsgs.length > 0) {
                // Deduplicate — only add messages with IDs we haven't seen
                const existing = store.getMessages(groupId);
                const existingIds = new Set(existing.map(m => m.id));
                const truly_new = newMsgs.filter(m => !existingIds.has(m.id));

                if (truly_new.length > 0) {
                    const added = store.appendMessages(groupId, truly_new);

                    // Play sound for messages from other users in the active group
                    const currentUserId = store.user?.id;
                    const hasOtherUserMsg = truly_new.some(m => m.user_id != currentUserId);

                    if (hasOtherUserMsg && groupId === store.activeGroupId) {
                        playNotificationBeep();
                    }
                }
            }
        } catch (err) {
            // Silently swallow polling errors (e.g., network blip)
            console.warn('Polling error:', err.message);
        }
    };

    // Initial poll (might be redundant with initial load, but ensures freshness)
    pollTimer = setInterval(poll, POLL_INTERVAL);
}

export function stopPolling() {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
}

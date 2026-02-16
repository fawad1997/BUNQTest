/**
 * Notification utilities — sound beep + tab title unread count.
 */
import { store } from '../state.js';

let audioCtx = null;

/**
 * Play a short notification beep using Web Audio API (no external file needed).
 */
export function playNotificationBeep() {
    try {
        if (!audioCtx) {
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }

        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();

        osc.connect(gain);
        gain.connect(audioCtx.destination);

        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, audioCtx.currentTime);     // A5
        osc.frequency.setValueAtTime(1100, audioCtx.currentTime + 0.05); // slight chirp

        gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.15);

        osc.start(audioCtx.currentTime);
        osc.stop(audioCtx.currentTime + 0.15);
    } catch {
        // Audio not available — silently ignore
    }
}

/**
 * Initialize tab title updater that shows unread count.
 */
export function initNotifications() {
    const baseTitle = document.title;

    store.on('unread-changed', () => {
        const total = store.totalUnread;
        document.title = total > 0 ? `(${total}) ${baseTitle}` : baseTitle;
    });

    store.on('active-group-changed', () => {
        const total = store.totalUnread;
        document.title = total > 0 ? `(${total}) ${baseTitle}` : baseTitle;
    });
}

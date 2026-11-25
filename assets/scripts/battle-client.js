/**
 * Utilitaires temps réel partagés pour les écrans de Battle (Toasts, Compte à rebours, SSE Mercure).
 */

export function showBattleToast(message, isSolo = false) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'pixel-toast' + (isSolo ? ' solo' : '');
    toast.textContent = message;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px)';
        setTimeout(() => toast.remove(), 500);
    }, 5000);
}

export function initBattleCountdown({ initialSeconds, badgeIds, urgentThreshold = 60, onExpire }) {
    let secondsLeft = Number(initialSeconds) || 0;

    function tick() {
        const badges = badgeIds.map((id) => document.getElementById(id)).filter(Boolean);
        if (badges.length === 0) return;

        const minutes = Math.floor(secondsLeft / 60).toString().padStart(2, '0');
        const seconds = (secondsLeft % 60).toString().padStart(2, '0');

        badges.forEach((badge) => {
            badge.textContent = `Temps : ${minutes}:${seconds}`;
            if (secondsLeft <= urgentThreshold) {
                badge.classList.add('urgent');
            }
        });

        if (secondsLeft <= 0) {
            clearInterval(intervalId);
            badges.forEach((badge) => {
                badge.textContent = 'Temps : 00:00 (Fini)';
            });
            if (typeof onExpire === 'function') {
                onExpire();
            }
            return;
        }

        secondsLeft--;
    }

    const intervalId = setInterval(tick, 1000);
    tick();

    return intervalId;
}

export function subscribeBattleMercure(battleCode, handlers = {}) {
    const hubUrl = new URL('/.well-known/mercure', window.location.origin);
    hubUrl.searchParams.append('topic', `battle_${battleCode}`);

    const eventSource = new EventSource(hubUrl);

    eventSource.onmessage = (event) => {
        try {
            const data = JSON.parse(event.data);

            if (data.type === 'step_changed' && data.redirectUrl) {
                window.location.href = data.redirectUrl;
                return;
            }

            if (data.type === 'battle_stopped') {
                window.location.href = data.redirectUrl || handlers.fallbackLobbyUrl || '/battle';
                return;
            }

            if (data.type === 'player_left') {
                const leftPlayerName = typeof data.player === 'object' && data.player !== null
                    ? (data.player.name || '')
                    : String(data.player || '');

                if (leftPlayerName) {
                    showBattleToast(`Le joueur ${leftPlayerName} a quitté la battle.`);
                }
                if (data.isSolo && handlers.notifySolo !== false) {
                    showBattleToast('Vous êtes désormais seul dans la battle (Mode Solo).', true);
                }
                if (typeof handlers.onPlayerLeft === 'function') {
                    handlers.onPlayerLeft(data, leftPlayerName);
                }
            }

            if (typeof handlers.onMessage === 'function') {
                handlers.onMessage(data);
            }
        } catch (err) {
            console.error('Erreur SSE Mercure battle :', err);
        }
    };

    eventSource.onerror = (err) => {
        console.warn('Reconnexion Mercure...', err);
    };

    return eventSource;
}

window.PythonUIBattle = {
    showToast: showBattleToast,
    initCountdown: initBattleCountdown,
    subscribeMercure: subscribeBattleMercure,
};

import './styles/app.css';
import { initTorusScene, initBackgroundScene } from './scripts/three-scenes.js';
import './scripts/battle-client.js';

/**
 * Gestionnaire interactif de la barre de navigation
 */
function initNavbar() {
    const userBtn = document.getElementById('userMenuBtnDesktop');
    const userDropdown = document.getElementById('userDropdownDesktop');
    const userContainer = document.getElementById('userMenuContainerDesktop');

    if (userBtn && userDropdown && !userBtn.dataset.bound) {
        userBtn.dataset.bound = 'true';
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = userDropdown.classList.contains('hidden');
            userDropdown.classList.toggle('hidden', !willOpen);
            userBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        document.addEventListener('click', (e) => {
            if (userContainer && !userContainer.contains(e.target)) {
                userDropdown.classList.add('hidden');
                userBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    if (!document.body.dataset.navbarKeydownBound) {
        document.body.dataset.navbarKeydownBound = 'true';
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (userDropdown && !userDropdown.classList.contains('hidden')) {
                    userDropdown.classList.add('hidden');
                    if (userBtn) {
                        userBtn.setAttribute('aria-expanded', 'false');
                        userBtn.focus();
                    }
                }
            }
        });
    }
}

function initVisualScenes() {
    if (document.getElementById('bgScene')) {
        initBackgroundScene('bgScene');
    }
    if (document.getElementById('torusCanvas')) {
        initTorusScene('torusCanvas');
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initNavbar();
        initVisualScenes();
    });
} else {
    initNavbar();
    initVisualScenes();
}

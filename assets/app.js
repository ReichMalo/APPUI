import './styles/app.css';

/**
 * Gestionnaire interactif de la barre de navigation (burger mobile + dropdown profil)
 */
function initNavbar() {
    const burgerBtn = document.getElementById('navbarBurgerBtn');
    const mobileMenu = document.getElementById('navbarMenuMobile');
    const iconOpen = document.getElementById('navbarIconOpen');
    const iconClose = document.getElementById('navbarIconClose');

    if (burgerBtn && mobileMenu && !burgerBtn.dataset.bound) {
        burgerBtn.dataset.bound = 'true';
        burgerBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = mobileMenu.classList.contains('hidden');
            mobileMenu.classList.toggle('hidden', !willOpen);
            burgerBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (iconOpen) iconOpen.classList.toggle('hidden', willOpen);
            if (iconClose) iconClose.classList.toggle('hidden', !willOpen);
        });
    }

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

    // Gestion de la touche Échap pour fermer les menus (accessible à tous, connectés ou non)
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
                if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                    mobileMenu.classList.add('hidden');
                    if (burgerBtn) {
                        burgerBtn.setAttribute('aria-expanded', 'false');
                        burgerBtn.focus();
                    }
                    if (iconOpen) iconOpen.classList.remove('hidden');
                    if (iconClose) iconClose.classList.add('hidden');
                }
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNavbar);
} else {
    initNavbar();
}

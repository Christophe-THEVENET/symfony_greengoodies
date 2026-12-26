import { prefersReducedMotion } from './motion.js';

const sectionOf = (url) => (url.hash ? document.getElementById(url.hash.slice(1)) : null);

/**
 * Lien vers une section de la page affichée : défilement doux, sans dièse dans l'adresse. Le focus suit, pour le clavier
 * et les lecteurs d'écran.
 */
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href*="#"]');
    const section = link?.pathname === window.location.pathname ? sectionOf(link) : null;
    if (!section) {
        return;
    }

    event.preventDefault();
    section.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    section.focus({ preventScroll: true });
});

/** Arrivée depuis une autre page (« /#histoire ») : le navigateur a déjà défilé, reste à retirer le dièse de l'adresse. */
export function followAnchors() {
    if (sectionOf(window.location)) {
        // L'état est conservé : Turbo y range de quoi faire marcher le bouton « Retour »
        window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
    }
}

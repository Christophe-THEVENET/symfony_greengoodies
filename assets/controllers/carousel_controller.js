import { Controller } from '@hotwired/stimulus';
import { prefersReducedMotion } from '../lib/motion.js';

/**
 * Avis des clients : le navigateur fait défiler la liste (scroll-snap), au doigt comme au clavier. Le contrôleur ajoute
 * les flèches et l'avance automatique, arrêtée par le bouton « pause », le survol ou le focus.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['track'];
    static values = { interval: { type: Number, default: 4000 } };

    connect() {
        if (!prefersReducedMotion()) {
            this.timer = setInterval(() => this.advance(), this.intervalValue);
        }
    }

    disconnect() {
        clearInterval(this.timer);
    }

    advance() {
        if (!this.element.matches('[data-paused], :hover, :focus-within')) {
            this.next();
        }
    }

    next() {
        const { scrollLeft, scrollWidth, clientWidth } = this.trackTarget;
        const isAtEnd = scrollLeft + clientWidth >= scrollWidth - 1;
        this.scrollTo(isAtEnd ? 0 : scrollLeft + this.step);
    }

    previous() {
        const { scrollLeft, scrollWidth } = this.trackTarget;
        this.scrollTo(scrollLeft <= 1 ? scrollWidth : scrollLeft - this.step);
    }

    scrollTo(left) {
        this.trackTarget.scrollTo({ left, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    }

    /** Largeur d'un avis, espace compris. */
    get step() {
        const [first, second] = this.trackTarget.children;

        return second.offsetLeft - first.offsetLeft;
    }
}

import { Controller } from '@hotwired/stimulus';

/** Bouton qui arrête ou relance un mouvement automatique. L'attribut data-paused le dit aux styles et aux scripts. */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['button'];

    toggle() {
        const isPaused = this.element.toggleAttribute('data-paused');
        this.buttonTarget.setAttribute('aria-pressed', String(isPaused));
    }
}

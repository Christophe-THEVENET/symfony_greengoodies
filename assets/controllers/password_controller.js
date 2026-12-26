import { Controller } from '@hotwired/stimulus';

/** Affiche ou masque un mot de passe saisi (templates/form/theme.html.twig). */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['input', 'toggle'];

    toggle() {
        const isVisible = this.inputTarget.type === 'password';
        this.inputTarget.type = isVisible ? 'text' : 'password';
        this.toggleTarget.setAttribute('aria-pressed', String(isVisible));
    }
}

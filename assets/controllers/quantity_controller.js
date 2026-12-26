import { Controller } from '@hotwired/stimulus';

/** Boutons − et + d'une quantité, dans les limites du champ (templates/_partials/_quantity.html.twig). */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['input'];

    decrement() {
        this.change((input) => input.stepDown());
    }

    increment() {
        this.change((input) => input.stepUp());
    }

    change(step) {
        const before = this.inputTarget.value;
        step(this.inputTarget);
        if (this.inputTarget.value !== before) {
            // Le navigateur n'annonce pas un changement fait par un script
            this.inputTarget.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
}

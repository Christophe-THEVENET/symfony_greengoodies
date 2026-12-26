import { Controller } from '@hotwired/stimulus';
import { send } from '../lib/http.js';
import { errorMessage, showToast } from '../lib/toast.js';

/** Bouton « Ajouter au panier », avec ou sans choix de la quantité. */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['quantity'];
    static values = { url: String };

    async add() {
        // Un double clic n'ajoute pas deux fois
        if (this.isPending) {
            return;
        }
        this.isPending = true;

        try {
            const quantity = this.hasQuantityTarget ? this.quantityTarget.valueAsNumber : 1;
            const { message, cart } = await send('POST', this.urlValue, { quantity });
            this.dispatch('updated', { prefix: 'cart', target: document, detail: cart });
            showToast(message);
        } catch (error) {
            showToast(errorMessage(error), 'error');
        } finally {
            this.isPending = false;
        }
    }
}

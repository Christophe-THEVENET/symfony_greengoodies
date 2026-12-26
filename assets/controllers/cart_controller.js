import { Controller } from '@hotwired/stimulus';
import { send } from '../lib/http.js';
import { formatPrice } from '../lib/price.js';
import { errorMessage, showToast } from '../lib/toast.js';

/** Page du panier. Tous les montants viennent du serveur (App\Cart\CartOutput) : ici, on ne fait que les afficher. */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = [
        'line', 'empty', 'subtotal', 'shipping', 'shippingFree', 'discount', 'total',
        'missing', 'shippingMissing', 'shippingOffered',
    ];

    requests = 0;

    async update({ target, params: { url } }) {
        const { value } = target;
        if (await this.send('PUT', url, { quantity: target.valueAsNumber })) {
            target.defaultValue = value;
        } else {
            // Refusée : le champ reprend la dernière quantité acceptée
            target.value = target.defaultValue;
        }
    }

    async remove({ params: { url } }) {
        if (await this.send('DELETE', url)) {
            showToast(this.message);
        }
    }

    async clear({ params: { url } }) {
        if (await this.send('POST', url)) {
            showToast(this.message);
        }
    }

    /** Rend faux si le serveur a refusé : le visiteur en est déjà prévenu. */
    async send(method, url, data) {
        const request = ++this.requests;
        try {
            const { message, cart } = await send(method, url, data);
            this.message = message;
            // Plusieurs clics rapides : seule la dernière réponse compte, elles peuvent arriver dans le désordre
            if (request === this.requests) {
                this.render(cart);
            }

            return true;
        } catch (error) {
            showToast(errorMessage(error), 'error');

            return false;
        }
    }

    render(cart) {
        this.dispatch('updated', { target: document, detail: cart });
        if (cart.count === 0) {
            this.element.replaceChildren(this.emptyTarget.content.cloneNode(true));

            return;
        }

        for (const line of this.lineTargets) {
            const cents = cart.lines[line.dataset.productId];
            if (cents === undefined) {
                line.remove();
            } else {
                line.querySelector('[data-cart-line-price]').textContent = formatPrice(cents);
            }
        }
        this.subtotalTarget.textContent = formatPrice(cart.subtotalCents);
        this.shippingTarget.textContent = formatPrice(cart.shippingCents);
        this.shippingTarget.hidden = cart.shippingCents === 0;
        this.shippingFreeTarget.hidden = cart.shippingCents > 0;
        this.discountTarget.textContent = formatPrice(-cart.discountCents);
        this.totalTarget.textContent = formatPrice(cart.totalCents);
        this.missingTarget.textContent = formatPrice(cart.missingForFreeShippingCents);
        this.shippingMissingTarget.hidden = cart.missingForFreeShippingCents === 0;
        this.shippingOfferedTarget.hidden = cart.missingForFreeShippingCents > 0;
    }
}

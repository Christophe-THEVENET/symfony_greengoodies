import { Controller } from '@hotwired/stimulus';
import { send } from '../lib/http.js';
import { errorMessage } from '../lib/toast.js';

/**
 * Paiement par Stripe. Le serveur prépare le paiement et en fixe le montant ; la carte est saisie dans un cadre de
 * Stripe, que le site ne peut pas lire ; Stripe renvoie ensuite le visiteur vers la page de confirmation.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['frame', 'error', 'submit'];
    static values = { publicKey: String, intentUrl: String, returnUrl: String };

    async connect() {
        try {
            const { clientSecret } = await send('POST', this.intentUrlValue);
            this.stripe = window.Stripe(this.publicKeyValue);
            this.elements = this.stripe.elements({ clientSecret, appearance: this.appearance });
            this.elements.create('payment', { wallets: { applePay: 'never', googlePay: 'never' } }).mount(this.frameTarget);
            this.submitTarget.disabled = false;
        } catch (error) {
            this.errorTarget.textContent = errorMessage(error);
        }
    }

    /** Retour depuis PayPal ou Klarna par le bouton « Précédent » : la page gardée en mémoire a un paiement périmé. */
    refresh({ persisted }) {
        if (persisted) {
            window.location.reload();
        }
    }

    async submit(event) {
        event.preventDefault();
        this.submitTarget.disabled = true;
        this.errorTarget.textContent = '';

        // Si tout va bien, Stripe change de page : la suite ne concerne qu'un refus ou une saisie incomplète
        const { error } = await this.stripe.confirmPayment({
            elements: this.elements,
            confirmParams: { return_url: this.returnUrlValue },
        });
        this.errorTarget.textContent = error.message;
        this.submitTarget.disabled = false;
    }

    /** Couleurs et rayons du site, lus dans ses styles (base/_root.scss) : le cadre de Stripe s'y accorde. */
    get appearance() {
        const styles = getComputedStyle(document.documentElement);
        const token = (name) => styles.getPropertyValue(`--payment-${name}`).trim();

        return {
            theme: 'flat',
            variables: {
                fontFamily: token('font'),
                colorPrimary: token('accent'),
                colorText: token('text'),
                colorTextSecondary: token('text-soft'),
                colorDanger: token('danger'),
                colorBackground: token('field'),
                borderRadius: token('radius'),
            },
        };
    }
}

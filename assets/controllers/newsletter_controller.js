import { Controller } from '@hotwired/stimulus';
import { send } from '../lib/http.js';
import { errorMessage } from '../lib/toast.js';

/** Inscription à la newsletter, sans quitter la page. */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static targets = ['email', 'message'];
    static values = { url: String };

    async subscribe(event) {
        event.preventDefault();
        if (this.isPending) {
            return;
        }
        this.isPending = true;

        try {
            const { message } = await send('POST', this.urlValue, { email: this.emailTarget.value });
            this.messageTarget.textContent = message;
            this.emailTarget.value = '';
        } catch (error) {
            this.messageTarget.textContent = errorMessage(error);
        } finally {
            this.isPending = false;
        }
    }
}

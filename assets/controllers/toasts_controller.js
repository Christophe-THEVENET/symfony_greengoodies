import { Controller } from '@hotwired/stimulus';

/** Retire les messages passagers au bout d'un moment, ceux du serveur comme ceux des scripts. */
export default class extends Controller {
    static targets = ['toast'];
    static values = { duration: { type: Number, default: 6000 } };

    toastTargetConnected(toast) {
        setTimeout(() => this.dismiss(toast), this.durationValue);
    }

    async dismiss(toast) {
        toast.classList.add('is-leaving');
        await Promise.allSettled(toast.getAnimations().map((animation) => animation.finished));
        toast.remove();
    }
}

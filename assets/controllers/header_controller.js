import { Controller } from '@hotwired/stimulus';

const SCROLLED_FROM = 24;

/** En-tête du site : fond au défilement, menu du téléphone et menu du compte. */
export default class extends Controller {
    static targets = ['burger', 'menu', 'accountMenu', 'accountButton'];

    connect() {
        this.onScroll = () => this.element.classList.toggle('is-scrolled', window.scrollY > SCROLLED_FROM);
        window.addEventListener('scroll', this.onScroll, { passive: true });
        this.onScroll();
    }

    disconnect() {
        window.removeEventListener('scroll', this.onScroll);
        this.closeAll();
    }

    toggleMenu() {
        this.setMenu(!this.menuTarget.classList.contains('is-open'));
    }

    toggleAccount() {
        this.setAccount(this.accountButtonTarget.getAttribute('aria-expanded') !== 'true');
    }

    closeAll() {
        this.setMenu(false);
        this.setAccount(false);
    }

    closeOutside(event) {
        if (this.hasAccountMenuTarget && !this.accountMenuTarget.contains(event.target)) {
            this.setAccount(false);
        }
    }

    setMenu(isOpen) {
        this.menuTarget.classList.toggle('is-open', isOpen);
        this.burgerTarget.setAttribute('aria-expanded', String(isOpen));
        // La page ne défile pas derrière le menu
        document.documentElement.classList.toggle('is-locked', isOpen);
    }

    setAccount(isOpen) {
        if (this.hasAccountButtonTarget) {
            this.accountButtonTarget.setAttribute('aria-expanded', String(isOpen));
        }
    }
}

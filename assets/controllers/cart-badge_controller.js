import { Controller } from '@hotwired/stimulus';

/** Nombre d'articles, dans l'en-tête : suit l'événement « cart:updated ». */
export default class extends Controller {
    update({ detail: { count } }) {
        this.element.textContent = count;
        this.element.hidden = count === 0;
    }
}

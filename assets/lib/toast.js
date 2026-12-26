import { HttpError } from './http.js';

const container = () => document.querySelector('[data-controller~="toasts"]');

/** Message d'une erreur : celui du serveur, ou un message général si la connexion a échoué. */
export const errorMessage = (error) => (error instanceof HttpError ? error.message : container().dataset.unexpectedError);

/** Affiche un message passager. Le contrôleur « toasts » le retire. */
export function showToast(message, type = 'success') {
    const toast = document.createElement('p');
    toast.className = `toast toast--${type}`;
    toast.dataset.toastsTarget = 'toast';
    toast.textContent = message;
    container().append(toast);
}

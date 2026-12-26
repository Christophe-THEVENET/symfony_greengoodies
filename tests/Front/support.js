import { Application } from '@hotwired/stimulus';
import { vi } from 'vitest';

// Gardée ici, car un test peut remplacer l'horloge
const nextTurn = globalThis.setImmediate;

let applications = [];

/** Pose un morceau de page et démarre ses contrôleurs. La pile des messages passagers est toujours là. */
export async function mount(html, controllers) {
    document.body.innerHTML = `${html}<div data-controller="toasts" data-unexpected-error="Une erreur est survenue."></div>`;
    const application = Application.start();
    Object.entries(controllers).forEach(([name, controller]) => application.register(name, controller));
    applications.push(application);
    await settle();
}

export async function stopApplications() {
    // La page vidée, Stimulus déconnecte ses contrôleurs (minuteries, écouteurs)
    document.body.replaceChildren();
    await settle();
    applications.forEach((application) => application.stop());
    applications = [];
}

/** Laisse finir ce qui est en cours : promesses, lecture d'une réponse, observateurs de Stimulus. */
export const settle = async () => {
    for (let turn = 0; turn < 5; turn++) {
        await new Promise((resolve) => nextTurn(resolve));
    }
};

export const jsonResponse = (body, status = 200) => new Response(JSON.stringify(body), { status });

/** Faux serveur : rend les réponses données, dans l'ordre. */
export function stubServer(...responses) {
    const fetch = vi.fn();
    responses.forEach((response) => fetch.mockImplementationOnce(async () => response));
    vi.stubGlobal('fetch', fetch);

    return fetch;
}

export const find = (selector) => document.querySelector(selector);
export const toasts = () => [...document.querySelectorAll('[data-toasts-target="toast"]')].map((toast) => toast.textContent);

/** Refus du serveur, avec un message à montrer au visiteur (format « Problem Details », RFC 9457). */
export class HttpError extends Error {}

/**
 * Appelle une adresse du site et rend sa réponse JSON.
 *
 * Le navigateur joint l'origine de la page (en-tête « Origin »), que le serveur vérifie ; l'en-tête X-CSRF-Token ajoute
 * une preuve : un autre site ne peut pas le poser.
 */
export async function send(method, url, data) {
    const response = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': 'csrf-token' },
        body: data === undefined ? undefined : JSON.stringify(data),
    });
    const body = await response.json();
    if (!response.ok) {
        throw new HttpError(body.detail);
    }

    return body;
}

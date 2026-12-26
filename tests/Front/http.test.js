import { expect, test, vi } from 'vitest';
import { HttpError, send } from '../../assets/lib/http.js';
import { jsonResponse, stubServer } from './support.js';

test('envoie du JSON avec la preuve anti-fraude, et rend la réponse', async () => {
    const fetch = stubServer(jsonResponse({ message: 'Ajouté' }));

    await expect(send('POST', '/cart/add/1', { quantity: 2 })).resolves.toEqual({ message: 'Ajouté' });

    const [url, options] = fetch.mock.calls[0];
    expect(url).toBe('/cart/add/1');
    expect(options.method).toBe('POST');
    expect(options.body).toBe('{"quantity":2}');
    expect(options.headers).toMatchObject({ 'Content-Type': 'application/json', 'X-CSRF-Token': 'csrf-token' });
});

test('transforme un refus du serveur en erreur à montrer au visiteur', async () => {
    stubServer(jsonResponse({ status: 422, detail: 'Quantité invalide.' }, 422));

    const refusal = send('PUT', '/cart/update/1', { quantity: 0 });

    await expect(refusal).rejects.toBeInstanceOf(HttpError);
    await expect(refusal).rejects.toThrow('Quantité invalide.');
});

test('laisse passer une panne de réseau, qui n’est pas un refus', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')));

    await expect(send('GET', '/')).rejects.not.toBeInstanceOf(HttpError);
});

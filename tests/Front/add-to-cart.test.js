import { beforeEach, expect, test } from 'vitest';
import AddToCartController from '../../assets/controllers/add-to-cart_controller.js';
import CartBadgeController from '../../assets/controllers/cart-badge_controller.js';
import { find, jsonResponse, mount, settle, stubServer, toasts } from './support.js';

beforeEach(() => mount(`
    <span data-controller="cart-badge" data-action="cart:updated@document->cart-badge#update" hidden>0</span>
    <div data-controller="add-to-cart" data-add-to-cart-url-value="/cart/add/7">
        <input type="number" value="3" data-add-to-cart-target="quantity">
        <button data-action="add-to-cart#add"></button>
    </div>`, { 'add-to-cart': AddToCartController, 'cart-badge': CartBadgeController }));

test('ajoute la quantité choisie et met à jour le nombre d’articles de l’en-tête', async () => {
    const fetch = stubServer(jsonResponse({ message: 'Ajouté au panier', cart: { count: 3 } }));

    find('button').click();
    await settle();

    expect(fetch).toHaveBeenCalledWith('/cart/add/7', expect.objectContaining({ method: 'POST', body: '{"quantity":3}' }));
    expect(find('span').textContent).toBe('3');
    expect(find('span').hidden).toBe(false);
    expect(toasts()).toEqual(['Ajouté au panier']);
});

test('un double clic n’ajoute pas deux fois', async () => {
    const fetch = stubServer(jsonResponse({ message: 'Ajouté', cart: { count: 3 } }), jsonResponse({ message: 'Ajouté', cart: { count: 6 } }));

    find('button').click();
    find('button').click();
    await settle();
    expect(fetch).toHaveBeenCalledOnce();

    find('button').click();
    await settle();
    expect(fetch).toHaveBeenCalledTimes(2);
});

test('un refus du serveur s’affiche, sans toucher au nombre d’articles', async () => {
    stubServer(jsonResponse({ detail: 'Quantité maximale atteinte.' }, 422));

    find('button').click();
    await settle();

    expect(toasts()).toEqual(['Quantité maximale atteinte.']);
    expect(find('span').hidden).toBe(true);
});

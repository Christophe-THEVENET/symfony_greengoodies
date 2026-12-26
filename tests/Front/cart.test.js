import { beforeEach, expect, test } from 'vitest';
import CartController from '../../assets/controllers/cart_controller.js';
import { find, jsonResponse, mount, settle, stubServer, toasts } from './support.js';

const line = (id) => `
    <li data-cart-target="line" data-product-id="${id}">
        <input type="number" value="1" min="1" max="99" data-action="change->cart#update" data-cart-url-param="/cart/update/${id}">
        <button data-action="cart#remove" data-cart-url-param="/cart/remove/${id}"></button>
        <span data-cart-line-price></span>
    </li>`;

const cart = (changes = {}) => ({
    count: 3, lines: { 1: 2000, 2: 1500 }, subtotalCents: 3500, shippingCents: 490, discountCents: 350, totalCents: 3640,
    missingForFreeShippingCents: 1500, ...changes,
});

const text = (target) => find(`[data-cart-target="${target}"]`).textContent.replace(/\s/g, ' ');
const isHidden = (target) => find(`[data-cart-target="${target}"]`).hidden;
const setQuantity = (id, value) => {
    const input = find(`[data-product-id="${id}"] input`);
    input.value = value;
    input.dispatchEvent(new Event('change', { bubbles: true }));

    return input;
};

beforeEach(() => mount(`
    <section data-controller="cart">
        <ul>${line(1)}${line(2)}</ul>
        ${['subtotal', 'shipping', 'shippingFree', 'discount', 'total', 'missing', 'shippingMissing', 'shippingOffered']
        .map((target) => `<span data-cart-target="${target}"></span>`).join('')}
        <button data-action="cart#clear" data-cart-url-param="/cart/clear" data-clear></button>
        <template data-cart-target="empty"><p data-empty>Votre panier est vide</p></template>
    </section>`, { cart: CartController }));

test('affiche les montants calculés par le serveur', async () => {
    const fetch = stubServer(jsonResponse({ message: 'Mis à jour', cart: cart() }));

    setQuantity(1, '2');
    await settle();

    expect(fetch).toHaveBeenCalledWith('/cart/update/1', expect.objectContaining({ method: 'PUT', body: '{"quantity":2}' }));
    expect(find('[data-product-id="1"] [data-cart-line-price]').textContent.replace(/\s/g, ' ')).toBe('20,00 €');
    expect([text('subtotal'), text('shipping'), text('discount'), text('total'), text('missing')])
        .toEqual(['35,00 €', '4,90 €', '-3,50 €', '36,40 €', '15,00 €']);
    expect([isHidden('shipping'), isHidden('shippingFree'), isHidden('shippingMissing'), isHidden('shippingOffered')])
        .toEqual([false, true, false, true]);
});

test('annonce la livraison offerte', async () => {
    stubServer(jsonResponse({ message: 'Mis à jour', cart: cart({ shippingCents: 0, missingForFreeShippingCents: 0 }) }));

    setQuantity(1, '9');
    await settle();

    expect([isHidden('shipping'), isHidden('shippingFree'), isHidden('shippingMissing'), isHidden('shippingOffered')])
        .toEqual([true, false, true, false]);
});

test('plusieurs changements rapides : la réponse la plus récente gagne, même arrivée la première', async () => {
    let answerFirst;
    const first = new Promise((resolve) => {
        answerFirst = () => resolve(jsonResponse({ message: '', cart: cart({ totalCents: 1000 }) }));
    });
    stubServer(first, jsonResponse({ message: '', cart: cart({ totalCents: 9900 }) }));

    setQuantity(1, '2');
    setQuantity(1, '3');
    await settle();
    answerFirst();
    await settle();

    expect(text('total')).toBe('99,00 €');
});

test('une quantité refusée est remplacée par la dernière acceptée', async () => {
    stubServer(
        jsonResponse({ message: 'Mis à jour', cart: cart() }),
        jsonResponse({ detail: 'La quantité va de 1 à 99.' }, 422),
    );

    const input = setQuantity(1, '4');
    await settle();
    setQuantity(1, '500');
    await settle();

    expect(input.value).toBe('4');
    expect(toasts()).toEqual(['La quantité va de 1 à 99.']);
});

test('retire un produit sans toucher aux autres', async () => {
    stubServer(jsonResponse({ message: 'Produit retiré', cart: cart({ lines: { 2: 1500 } }) }));

    find('[data-product-id="1"] button').click();
    await settle();

    expect(find('[data-product-id="1"]')).toBeNull();
    expect(find('[data-product-id="2"]')).not.toBeNull();
    expect(toasts()).toEqual(['Produit retiré']);
});

test('vidé, le panier laisse place au message prévu', async () => {
    stubServer(jsonResponse({ message: 'Panier vidé', cart: cart({ count: 0, lines: {} }) }));

    find('[data-clear]').click();
    await settle();

    expect(find('[data-empty]')).not.toBeNull();
    expect(find('[data-product-id]')).toBeNull();
});

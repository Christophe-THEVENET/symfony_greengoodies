import { expect, test, vi } from 'vitest';
import PaymentController from '../../assets/controllers/payment_controller.js';
import { find, jsonResponse, mount, settle, stubServer } from './support.js';

const mountPayment = () => mount(`
    <div data-controller="payment" data-payment-public-key-value="pk_test" data-payment-intent-url-value="/checkout/intent"
         data-payment-return-url-value="https://greengoodies.eu/checkout/confirmation">
        <form data-action="payment#submit">
            <div data-payment-target="frame"></div>
            <p data-payment-target="error"></p>
            <button data-payment-target="submit" disabled></button>
        </form>
    </div>`, { payment: PaymentController });

/** Faux Stripe : le cadre de la carte, et la réponse donnée au moment de payer. */
function stubStripe(confirmPayment) {
    const mountFrame = vi.fn();
    const stripe = vi.fn(() => ({ elements: () => ({ create: () => ({ mount: mountFrame }) }), confirmPayment }));
    vi.stubGlobal('Stripe', stripe);

    return { stripe, mountFrame };
}

test('le bouton « Payer » attend que le cadre de Stripe soit prêt', async () => {
    const { stripe, mountFrame } = stubStripe();
    stubServer(jsonResponse({ clientSecret: 'pi_1_secret' }));

    await mountPayment();
    await settle();

    expect(stripe).toHaveBeenCalledWith('pk_test');
    expect(mountFrame).toHaveBeenCalledWith(find('[data-payment-target="frame"]'));
    expect(find('button').disabled).toBe(false);
});

test('sans prestataire joignable, le visiteur est prévenu et ne peut pas payer', async () => {
    stubStripe();
    stubServer(jsonResponse({ detail: 'Le paiement est indisponible.' }, 502));

    await mountPayment();
    await settle();

    expect(find('p').textContent).toBe('Le paiement est indisponible.');
    expect(find('button').disabled).toBe(true);
});

test('une carte refusée s’affiche, et le visiteur peut réessayer', async () => {
    let refuse;
    const confirmPayment = vi.fn(() => new Promise((resolve) => {
        refuse = () => resolve({ error: { message: 'Votre carte a été refusée.' } });
    }));
    stubStripe(confirmPayment);
    stubServer(jsonResponse({ clientSecret: 'pi_1_secret' }));
    await mountPayment();
    await settle();

    find('form').requestSubmit();
    expect(find('button').disabled).toBe(true);
    refuse();
    await settle();

    expect(confirmPayment).toHaveBeenCalledWith(expect.objectContaining({
        confirmParams: { return_url: 'https://greengoodies.eu/checkout/confirmation' },
    }));
    expect(find('p').textContent).toBe('Votre carte a été refusée.');
    expect(find('button').disabled).toBe(false);
});

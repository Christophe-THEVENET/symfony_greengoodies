import { beforeEach, expect, test, vi } from 'vitest';
import QuantityController from '../../assets/controllers/quantity_controller.js';
import { find, mount } from './support.js';

const onChange = vi.fn();

beforeEach(async () => {
    await mount(`
        <div data-controller="quantity">
            <button data-action="quantity#decrement" data-less></button>
            <input type="number" value="2" min="1" max="3" data-quantity-target="input">
            <button data-action="quantity#increment" data-more></button>
        </div>`, { quantity: QuantityController });
    find('input').addEventListener('change', onChange);
});

test('annonce chaque changement, comme une saisie au clavier', () => {
    find('[data-more]').click();

    expect(find('input').value).toBe('3');
    expect(onChange).toHaveBeenCalledOnce();
});

test('s’arrête aux limites, sans rien annoncer', () => {
    find('[data-more]').click();
    find('[data-more]').click();
    expect(find('input').value).toBe('3');
    expect(onChange).toHaveBeenCalledOnce();

    find('[data-less]').click();
    find('[data-less]').click();
    find('[data-less]').click();
    expect(find('input').value).toBe('1');
    expect(onChange).toHaveBeenCalledTimes(3);
});

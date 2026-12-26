import { beforeEach, expect, test, vi } from 'vitest';
import { followAnchors } from '../../assets/lib/anchors.js';
import { find, mount } from './support.js';

beforeEach(async () => {
    window.history.replaceState({ turbo: 1 }, '', '/');
    await mount('<a href="/#histoire" data-here></a><a href="/contact#histoire" data-away></a><section id="histoire" tabindex="-1"></section>', {});
});

test('un lien vers une section de la page y mène, focus compris, sans dièse dans l’adresse', () => {
    const scroll = vi.spyOn(Element.prototype, 'scrollIntoView');

    find('[data-here]').click();

    expect(scroll).toHaveBeenCalledOnce();
    expect(document.activeElement).toBe(find('#histoire'));
    expect(window.location.hash).toBe('');
});

test('un lien vers une autre page reste au navigateur', () => {
    const click = new MouseEvent('click', { bubbles: true, cancelable: true });
    find('[data-away]').addEventListener('click', (event) => expect(event.defaultPrevented).toBe(false));
    document.body.addEventListener('click', (event) => event.preventDefault(), { once: true });

    find('[data-away]').dispatchEvent(click);

    expect(document.activeElement).not.toBe(find('#histoire'));
});

test('arrivé depuis une autre page, le dièse disparaît et l’état de Turbo reste', () => {
    window.history.replaceState({ turbo: 1 }, '', '/?a=1#histoire');

    followAnchors();

    expect(window.location.href).toMatch(/\/\?a=1$/);
    expect(window.history.state).toEqual({ turbo: 1 });
});

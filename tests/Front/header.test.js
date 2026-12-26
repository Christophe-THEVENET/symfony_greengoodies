import { beforeEach, expect, test } from 'vitest';
import HeaderController from '../../assets/controllers/header_controller.js';
import { find, mount } from './support.js';

const isOpen = (button) => find(button).getAttribute('aria-expanded');

beforeEach(() => mount(`
    <header data-controller="header" data-action="keydown.esc->header#closeAll click@document->header#closeOutside">
        <div data-header-target="accountMenu">
            <button aria-expanded="false" data-header-target="accountButton" data-action="header#toggleAccount" data-account></button>
        </div>
        <button aria-expanded="false" data-header-target="burger" data-action="header#toggleMenu" data-burger></button>
        <nav data-header-target="menu"></nav>
    </header>
    <main></main>`, { header: HeaderController }));

test('le menu du téléphone s’ouvre, bloque la page derrière lui, et se ferme par Échap', () => {
    find('[data-burger]').click();
    expect(isOpen('[data-burger]')).toBe('true');
    expect(document.documentElement.classList.contains('is-locked')).toBe(true);

    find('[data-burger]').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(isOpen('[data-burger]')).toBe('false');
    expect(document.documentElement.classList.contains('is-locked')).toBe(false);
});

test('le menu du compte se ferme par un clic ailleurs dans la page', () => {
    find('[data-account]').click();
    expect(isOpen('[data-account]')).toBe('true');

    find('main').click();
    expect(isOpen('[data-account]')).toBe('false');
});

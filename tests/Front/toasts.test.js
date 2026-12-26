import { beforeEach, expect, test, vi } from 'vitest';
import ToastsController from '../../assets/controllers/toasts_controller.js';
import { HttpError } from '../../assets/lib/http.js';
import { errorMessage, showToast } from '../../assets/lib/toast.js';
import { find, mount, settle, toasts } from './support.js';

beforeEach(async () => {
    await mount('', { toasts: ToastsController });
    vi.useFakeTimers();

    return () => vi.useRealTimers();
});

test('un message s’affiche, puis se retire seul', async () => {
    showToast('Ajouté au panier');
    await settle();
    expect(toasts()).toEqual(['Ajouté au panier']);

    vi.advanceTimersByTime(5999);
    await settle();
    expect(toasts()).toHaveLength(1);

    vi.advanceTimersByTime(1);
    await settle();
    expect(toasts()).toEqual([]);
});

test('un message n’est jamais lu comme du HTML', () => {
    showToast('<img src=x onerror=alert(1)>');

    expect(find('img')).toBeNull();
    expect(toasts()).toEqual(['<img src=x onerror=alert(1)>']);
});

test('une panne donne un message général, un refus donne celui du serveur', () => {
    expect(errorMessage(new HttpError('Produit introuvable.'))).toBe('Produit introuvable.');
    expect(errorMessage(new TypeError('Failed to fetch'))).toBe('Une erreur est survenue.');
});

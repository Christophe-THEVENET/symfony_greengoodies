import { expect, test } from 'vitest';
import { formatPrice } from '../../assets/lib/price.js';

// Mêmes écritures que le filtre Twig « price » (tests/Unit/Twig/AppExtensionTest.php)
test.each([
    ['fr', 1290, '12,90 €'],
    ['fr', -500, '-5,00 €'],
    ['fr', 123456, '1 234,56 €'],
    ['en', 1290, '€12.90'],
    ['en', -500, '-€5.00'],
])('en %s, %i centimes s’écrivent %s', (language, cents, expected) => {
    document.documentElement.lang = language;

    // Espaces insécables ramenées à des espaces simples
    expect(formatPrice(cents).replace(/\s/g, ' ')).toBe(expected);
});

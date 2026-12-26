import { afterEach, beforeEach } from 'vitest';
import { stopApplications } from './support.js';

// Ce que jsdom ne sait pas faire : mesurer, défiler, animer, connaître les réglages de l'appareil
Element.prototype.getAnimations = () => [];
Element.prototype.scrollIntoView = () => {};
window.matchMedia = () => ({ matches: false });

beforeEach(() => {
    document.documentElement.lang = 'fr';
});

afterEach(stopApplications);

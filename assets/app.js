import './bootstrap.js';
import { followAnchors } from './lib/anchors.js';
import { revealOnScroll } from './lib/reveal.js';

// « turbo:load » : à la première page, puis après chaque navigation
document.addEventListener('turbo:load', () => {
    revealOnScroll();
    followAnchors();
});

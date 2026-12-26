/** Le visiteur a demandé à son appareil de limiter les animations. */
export const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

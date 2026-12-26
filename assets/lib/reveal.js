/**
 * Fait apparaître les éléments [data-reveal] quand ils entrent dans l'écran, avec un retard facultatif en millisecondes
 * (data-reveal-delay). Styles : base/_motion.scss.
 */
export function revealOnScroll() {
    const observer = new IntersectionObserver((entries) => {
        for (const { isIntersecting, target } of entries) {
            if (isIntersecting) {
                observer.unobserve(target);
                setTimeout(() => target.classList.add('is-in'), Number(target.dataset.revealDelay ?? 0));
            }
        }
    }, { threshold: 0.1, rootMargin: '0px 0px -40px' });

    document.querySelectorAll('[data-reveal]:not(.is-in)').forEach((element) => observer.observe(element));
}

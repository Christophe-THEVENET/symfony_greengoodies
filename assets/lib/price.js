/** Montant en centimes, écrit dans la langue de la page : même norme que le filtre Twig « price ». */
export const formatPrice = (cents) => new Intl.NumberFormat(document.documentElement.lang, {
    style: 'currency',
    currency: 'EUR',
}).format(cents / 100);

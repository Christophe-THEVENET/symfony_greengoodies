/**
 * Règles du design, vérifiées à chaque envoi (docs/adr/0001-styles.md). Sans « extends » : chaque règle protège un
 * choix du projet, aucune n'est là pour la forme.
 */
const token = (name) => `Valeur en dur : employer ${name} (assets/styles/abstracts/).`;

export default {
    customSyntax: 'postcss-scss',
    plugins: ['./scripts/stylelint-block-scope.js'],

    rules: {
        // Une feuille ne nomme que les classes de son bloc, écrites en BEM
        'greengoodies/block-scope': true,

        // Tout vient d'un jeton
        'color-no-hex': [true, { message: token('une couleur de _tokens.scss') }],
        'color-named': ['never', { message: token('une couleur de _tokens.scss') }],
        'function-disallowed-list': [['/^rgb/', '/^hsl/', '/^color/', 'cubic-bezier'], {
            message: token('une couleur, tint() ou une courbe de _tokens.scss'),
        }],
        'declaration-property-value-allowed-list': [{
            '/^border(-[a-z]+){0,2}-radius$/': ['/^radius\\(/', 'inherit', '50%', '/ \\/ /'],
            '/^box-shadow$/': ['/^shadow\\(/', 'none'],
            '/^font-family$/': ['/^\\$font-/', 'inherit'],
            '/^font-size$/': ['/^text\\(/', 'inherit'],
            '/^z-index$/': ['/^z\\(/'],
        }, { message: token('radius(), shadow(), $font-*, text() ou z()') }],
        'declaration-property-value-disallowed-list': [{
            '/^(margin|padding|gap|row-gap|column-gap|inset)/': ['/\\d(px|rem|em)/'],
            '/^(transition|animation)/': ['/\\d(ms|s)\\b/'],
        }, { message: token('sp() pour un espacement, dur() pour une durée') }],
        'at-rule-disallowed-list': [['media', 'import', 'extend'], {
            message: 'Employer un mixin (until, motion, reduced-motion), ou @use.',
        }],

        // La cascade se règle par l'ordre de app.scss, jamais de force
        'declaration-no-important': true,
        'selector-max-id': 0,
        'no-duplicate-selectors': true,
        'declaration-block-no-duplicate-properties': true,
        'block-no-empty': true,
    },

    overrides: [
        {
            // Les seuls endroits où une valeur s'écrit en clair
            files: ['assets/styles/abstracts/*.scss'],
            rules: { 'at-rule-disallowed-list': null, 'function-disallowed-list': null, 'color-no-hex': null },
        },
        {
            // Règles du document entier, qui ne sont pas des blocs
            files: ['assets/styles/base/*.scss'],
            rules: {
                'greengoodies/block-scope': null,
                'at-rule-disallowed-list': [['import', 'extend']],
                'declaration-no-important': null,
                'declaration-property-value-allowed-list': null,
            },
        },
    ],
};

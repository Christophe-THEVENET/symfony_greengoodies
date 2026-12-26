import { basename } from 'node:path';
import stylelint from 'stylelint';

const { createPlugin, utils: { report, ruleMessages } } = stylelint;

const ruleName = 'greengoodies/block-scope';
const messages = ruleMessages(ruleName, {
    foreign: (name, block) => `« .${name} » n'appartient pas au bloc « ${block} » : une feuille ne règle que son bloc. Passer par une variante posée dans le gabarit, ou par une propriété personnalisée.`,
    parent: (block) => `Le bloc « ${block} » se règle d'après un ancêtre : passer par une variante ou une propriété personnalisée.`,
});

const WORD = '[a-z0-9]+(?:-[a-z0-9]+)*';

/** Sélecteur complet d'une règle imbriquée : « & » remplacé par celui de ses parents. */
function resolve(rule) {
    const parents = [];
    for (let node = rule.parent; node; node = node.parent) {
        if (node.type === 'rule') {
            parents.push(node.selector);
        }
    }

    return parents.reduce((selector, parent) => (selector.includes('&') ? selector.replaceAll('&', parent) : `${parent} ${selector}`), rule.selector);
}

/**
 * Une feuille porte le nom de son bloc et ne nomme que ses classes : .bloc, .bloc__element, .bloc--variante, ou un état
 * « is-* » accolé à l'une d'elles.
 */
const rule = () => (root, result) => {
    const block = basename(root.source.input.file, '.scss').replace(/^_/, '');
    if (block === 'app') {
        return;
    }
    const isOwn = new RegExp(`^${block}(?:__${WORD})?(?:--${WORD})?$|^is-${WORD}$`);

    root.walkRules((node) => {
        // Étapes d'une animation (from, to)
        if (node.parent.type === 'atrule' && node.parent.name.endsWith('keyframes')) {
            return;
        }

        const selector = resolve(node);
        for (const [, name] of selector.matchAll(/\.([\w-]+)/g)) {
            if (!isOwn.test(name)) {
                report({ result, ruleName, node, message: messages.foreign(name, block) });
            }
        }
        // Les virgules de « :where(p, ul) » ne séparent pas des sélecteurs
        if (!selector.replace(/\([^)]*\)/g, '').split(',').every((part) => part.trim().startsWith(`.${block}`))) {
            report({ result, ruleName, node, message: messages.parent(block) });
        }
    });
};

rule.ruleName = ruleName;
rule.messages = messages;
rule.meta = {};

export default createPlugin(ruleName, rule);

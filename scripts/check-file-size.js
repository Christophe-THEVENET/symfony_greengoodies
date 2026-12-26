import { globSync, readFileSync } from 'node:fs';

/** Nombre de lignes au-delà duquel un fichier porte plusieurs sujets : il se découpe, le plafond ne se relève pas. */
const LIMITS = {
    'assets/styles/**/*.scss': 150,
    'assets/{controllers,lib}/*.js': 150,
    'src/**/*.php': 300,
    'templates/**/*.twig': 200,
    'CLAUDE.md': 150,
    'docs/todo.md': 300,
    'docs/actions_prod.md': 150,
    'docs/journal/*.md': 400,
};

const tooLong = Object.entries(LIMITS).flatMap(([pattern, limit]) => globSync(pattern)
    .map((file) => ({ file, limit, lines: readFileSync(file, 'utf8').trimEnd().split('\n').length }))
    .filter(({ lines }) => lines > limit));

for (const { file, limit, lines } of tooLong) {
    process.stderr.write(`${file} : ${lines} lignes, ${limit} au plus.\n`);
}
process.exitCode = tooLong.length > 0 ? 1 : 0;

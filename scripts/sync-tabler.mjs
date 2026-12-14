import { copyFile, mkdir, readFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = fileURLToPath(new URL('../', import.meta.url));
const source = path.join(root, 'node_modules/@tabler/core');
const manifest = JSON.parse(await readFile(path.join(source, 'package.json'), 'utf8'));
if (manifest.version !== '1.7.3') throw new Error('Unexpected Tabler version');
const destination = path.join(root, 'web/bundles/tabler');
await mkdir(destination, { recursive: true });
for (const file of ['tabler.min.css', 'tabler.min.css.map']) {
    await copyFile(path.join(source, 'dist/css', file), path.join(destination, file));
}

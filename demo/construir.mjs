/* Arma la demo en demo/salida/, lista para la rama gh-pages.
   Uso: cd demo && npm install && npm run construir */
import { build } from 'esbuild';
import { createHash } from 'node:crypto';
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

const RUTA = '/atoallae/';
const URL_DEMO = 'https://mariohcl.github.io' + RUTA;
const REPO = 'https://github.com/mariohcl/atoallae';
const SALIDA = 'salida/';

rmSync(SALIDA, { recursive: true, force: true });
mkdirSync(SALIDA);
const listar = (dir) => readdirSync('../' + dir, { withFileTypes: true }).flatMap((f) => (f.isDirectory() ? listar(`${dir}${f.name}/`) : [dir + f.name]));

/* Archivos que sirve Pages tal cual */
for (const carpeta of ['images', 'js']) cpSync('../' + carpeta, SALIDA + carpeta, { recursive: true, filter: (f) => !f.includes('images/muro') });
mkdirSync(SALIDA + 'css');
cpSync('../css/style.min.css', SALIDA + 'css/style.min.css');
cpSync('../css/fonts', SALIDA + 'css/fonts', { recursive: true });

/* Lo que PHP necesita: los .php completos y el comienzo de cada foto, que es donde dice cuánto mide */
const archivos = {};
const agregar = (f, contenido) => { archivos[f] = contenido.toString('base64'); };
readdirSync('..').filter((f) => f.endsWith('.php')).forEach((f) => agregar(f, readFileSync('../' + f)));
listar('inc/').forEach((f) => agregar(f, readFileSync('../' + f)));
listar('images/').filter((f) => /\.webp$/.test(f) && !f.startsWith('images/muro/')).forEach((f) => agregar(f, readFileSync('../' + f).subarray(0, 512)));
['css/style.min.css', 'js/main.js'].forEach((f) => agregar(f, Buffer.from(' ')));

const PHP = 'node_modules/@php-wasm/web-8-3/';
const binario = PHP + 'asyncify/8_3_33/php_8_3.wasm';
if (!existsSync(binario)) throw new Error('Falta PHP. Corre npm install.');
const wasm = gzipSync(readFileSync(binario), { level: 9 });
writeFileSync(SALIDA + 'php.wasm.gz', wasm);

const huella = createHash('sha1');
for (const f of ['sw.js', '../css/style.min.css', '../js/main.js']) huella.update(readFileSync(f));
const version = huella.update(JSON.stringify(archivos)).update(wasm).digest('hex').slice(0, 10);
writeFileSync(SALIDA + 'sitio.json', JSON.stringify({ fecha: parseInt(version.slice(0, 7), 16), archivos }));

await build({
    entryPoints: ['sw.js'],
    outfile: SALIDA + 'sw.js',
    bundle: true,
    minify: true,
    format: 'iife',
    platform: 'browser',
    legalComments: 'none',
    loader: { '.wasm': 'empty', '.js': 'js' },
    external: ['events', 'fs', 'path', 'crypto', 'worker_threads', 'util', 'url', 'http', 'os', 'child_process', 'ws', 'net', 'tls'],
    define: { __VERSION__: JSON.stringify(version), __PESO__: String(wasm.length), 'import.meta.url': '""' },
});

/* La misma página de carga sirve para la portada y para cualquier otra dirección */
const carga = readFileSync('carga.html', 'utf8').replaceAll('__BASE__', RUTA).replaceAll('__URL__', URL_DEMO).replaceAll('__REPO__', REPO);
writeFileSync(SALIDA + 'index.html', carga);
writeFileSync(SALIDA + '404.html', carga);
writeFileSync(SALIDA + '.nojekyll', '');
cpSync(PHP + 'LICENSE', SALIDA + 'LICENCIA-PHP-WASM.txt');
console.log('Listo:', version, (statSync(SALIDA + 'sw.js').size / 1024).toFixed(0) + ' KB de worker,', (wasm.length / 1048576).toFixed(1) + ' MB de PHP');

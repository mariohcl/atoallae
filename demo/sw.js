/* Demo de Atoallae para GitHub Pages.
   Pages no ejecuta PHP, así que este service worker lo corre dentro del navegador:
   recibe cada página que pide el visitante y la responde con el PHP real del sitio.
   Todo (carro, cuentas, muro) queda guardado solo en el navegador de esa persona. */
import { PHP, loadPHPRuntime, setPhpIniEntries } from '@php-wasm/universal';
import * as motor from './node_modules/@php-wasm/web-8-3/asyncify/php_8_3.js';

const VERSION = __VERSION__; // la pone construir.mjs
const BASE = new URL('./', self.location).pathname;
const RAIZ = '/www' + BASE.replace(/\/$/, '');
const CACHE = 'atoallae-' + VERSION;
const GUARDAR = ['/tmp/sesiones', RAIZ + '/datos', RAIZ + '/images/muro'];

/* ---------- Instalación: baja PHP una sola vez y avisa el avance ---------- */
self.addEventListener('install', (e) => e.waitUntil(instalar()));
self.addEventListener('activate', (e) => e.waitUntil((async () => {
    for (const nombre of await caches.keys()) if (nombre.startsWith('atoallae-') && nombre !== CACHE) await caches.delete(nombre);
    await self.clients.claim();
})()));

async function instalar() {
    const cache = await caches.open(CACHE);
    const r = await fetch('php.wasm.gz?v=' + VERSION);
    if (!r.ok) throw new Error('No se pudo bajar PHP');
    const total = __PESO__;
    const partes = [];
    let van = 0;
    for (const lector = r.body.getReader(); ;) {
        const { done, value } = await lector.read();
        if (done) break;
        partes.push(value);
        van += value.length;
        avisarAvance(Math.min(1, van / total));
    }
    await cache.put('php', new Response(new Blob(partes)));
    const sitio = await fetch('sitio.json?v=' + VERSION);
    if (!sitio.ok) throw new Error('No se pudo bajar el sitio');
    await cache.put('sitio', sitio);
    await self.skipWaiting();
}
async function avisarAvance(avance) {
    for (const c of await self.clients.matchAll({ includeUncontrolled: true })) c.postMessage({ avance });
}

/* ---------- Lo que cambia se guarda en IndexedDB: el navegador apaga el worker cuando quiere ---------- */
const base = () => new Promise((listo, error) => {
    const p = indexedDB.open('atoallae', 1);
    p.onupgradeneeded = () => p.result.createObjectStore('estado');
    p.onsuccess = () => listo(p.result);
    p.onerror = () => error(p.error);
});
async function almacen(modo, accion) {
    const db = await base();
    try {
        return await new Promise((listo, error) => {
            const t = db.transaction('estado', modo);
            const pedido = accion(t.objectStore('estado'));
            t.oncomplete = () => listo(pedido.result);
            t.onerror = () => error(t.error);
        });
    } finally {
        db.close();
    }
}

/* ---------- PHP ---------- */
const bytes = (b64) => Uint8Array.from(atob(b64), (c) => c.charCodeAt(0));
let galletas = {};
let php;

async function arrancar() {
    const cache = await caches.open(CACHE);
    if (!(await cache.match('sitio'))) await instalar();
    const comprimido = (await cache.match('php')).body.pipeThrough(new DecompressionStream('gzip'));
    const wasmBinary = await new Response(comprimido).arrayBuffer();
    const p = new PHP(await loadPHPRuntime(motor, { wasmBinary }));
    await setPhpIniEntries(p, {
        'session.save_path': '/tmp/sesiones',
        'session.gc_probability': 0,
        upload_max_filesize: '8M',
        post_max_size: '9M',
        display_errors: 0,
        'date.timezone': 'America/Santiago',
    });
    GUARDAR.forEach((d) => p.mkdir(d));
    const { archivos, fecha } = await (await cache.match('sitio')).json();
    for (const [ruta, b64] of Object.entries(archivos)) {
        const destino = `${RAIZ}/${ruta}`;
        p.mkdir(destino.slice(0, destino.lastIndexOf('/')));
        p.writeFile(destino, bytes(b64));
    }
    // misma fecha siempre, para que el ?v= del CSS y el JS no cambie en cada arranque
    await p.run({ code: `<?php foreach (['css/style.min.css', 'js/main.js'] as $f) touch('${RAIZ}/' . $f, ${fecha});` });

    const estado = await almacen('readonly', (s) => s.get('todo'));
    if (estado) {
        galletas = estado.galletas;
        for (const [ruta, datos] of Object.entries(estado.archivos)) p.writeFile(ruta, datos);
    }
    return p;
}

async function guardar(p) {
    const archivos = {};
    for (const carpeta of GUARDAR) {
        for (const ruta of p.listFiles(carpeta, { prependPath: true })) {
            if (!p.isDir(ruta)) archivos[ruta] = p.readFileAsBuffer(ruta);
        }
    }
    await almacen('readwrite', (s) => s.put({ galletas, archivos }, 'todo'));
}

/* Una página a la vez, como en una sesión normal de PHP */
let fila = Promise.resolve();
function responder(pedido, url, archivo) {
    const turno = fila.then(() => ejecutar(pedido, url, archivo));
    fila = turno.catch(() => {});
    return turno;
}
async function ejecutar(pedido, url, archivo) {
    php ??= arrancar();
    let p;
    try {
        p = await php;
    } catch (error) {
        php = null;
        throw error;
    }
    if (!p.fileExists(`${RAIZ}/${archivo}`)) archivo = '404.php';

    const headers = Object.fromEntries(pedido.headers);
    headers.host = url.host;
    headers.cookie = Object.entries(galletas).map(([n, v]) => `${n}=${v}`).join('; ');
    const r = await p.run({
        scriptPath: `${RAIZ}/${archivo}`,
        relativeUri: url.pathname + url.search,
        method: pedido.method,
        protocol: url.protocol.slice(0, -1),
        headers,
        body: pedido.method === 'POST' ? new Uint8Array(await pedido.arrayBuffer()) : undefined,
        $_SERVER: { DOCUMENT_ROOT: '/www', SCRIPT_NAME: BASE + archivo, PHP_SELF: BASE + archivo, REMOTE_ADDR: '127.0.0.1' },
    });
    for (const linea of r.headers['set-cookie'] || []) {
        const [, nombre, valor] = linea.match(/^([^=]+)=([^;]*)/) || [];
        if (nombre) galletas[nombre] = valor;
    }
    await guardar(p);

    const destino = r.headers.location?.[0];
    if (destino) return Response.redirect(new URL(destino, url), r.httpStatusCode);
    return new Response(r.bytes, {
        status: r.httpStatusCode,
        headers: { 'Content-Type': r.headers['content-type']?.[0] || 'text/html; charset=UTF-8', 'Cache-Control': 'no-store' },
    });
}

/* Las fotos que alguien sube al muro viven dentro de PHP, no en el servidor */
async function fotoDelMuro(url) {
    php ??= arrancar();
    const p = await php;
    const ruta = RAIZ + '/images/muro/' + url.pathname.split('/').pop();
    return p.fileExists(ruta) ? new Response(p.readFileAsBuffer(ruta), { headers: { 'Content-Type': 'image/webp' } }) : new Response('', { status: 404 });
}

/* ---------- Pedidos ---------- */
self.addEventListener('fetch', (e) => {
    const url = new URL(e.request.url);
    if (url.origin !== self.location.origin || !url.pathname.startsWith(BASE)) return;
    const ruta = decodeURIComponent(url.pathname.slice(BASE.length));
    if (ruta.startsWith('images/muro/')) return e.respondWith(fotoDelMuro(url));

    const esPagina = ruta === '' || ruta.endsWith('.php') || e.request.mode === 'navigate';
    if (!esPagina || /^(inc|datos)\//.test(ruta)) return;
    const archivo = ruta === '' || ruta === 'index.html' ? 'index.php' : ruta;
    e.respondWith(responder(e.request, url, archivo).catch((error) => {
        console.error(error);
        return new Response('<!doctype html><meta charset="utf-8"><title>Atoallae</title><body style="background:#000;color:#fff;font:18px sans-serif;padding:40px">No se pudo mostrar esta página. <a style="color:#ffe141" href="">Probar de nuevo</a>', { status: 500, headers: { 'Content-Type': 'text/html; charset=UTF-8' } });
    }));
});

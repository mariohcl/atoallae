/* Atoallae. JavaScript sin librerías; el sitio funciona igual si no carga. */

const $ = (selector, base = document) => base.querySelector(selector);
const $$ = (selector, base = document) => [...base.querySelectorAll(selector)];
const sinMovimiento = matchMedia('(prefers-reduced-motion: reduce)').matches;
const icono = (n) => `<svg class="icono" aria-hidden="true"><use href="images/iconos.svg#${n}"></use></svg>`;
const pesos = (n) => '$' + String(n).replace(/\B(?=(\d{3})+$)/g, '.');

document.documentElement.classList.add('con-js');

/* ---------- Preloader ----------
   Se va cuando la página terminó de cargar, y a los 3 segundos aunque falte alguna foto */
const raiz = document.documentElement;
if (raiz.classList.contains('cargando')) {
    const espera = (ms) => new Promise((listo) => setTimeout(listo, ms));
    const carga = new Promise((listo) => (document.readyState === 'complete' ? listo() : addEventListener('load', listo)));
    Promise.all([espera(900), Promise.race([carga, espera(3000)])]).then(async () => {
        raiz.classList.add('cargado');
        await espera(1000);
        raiz.classList.remove('cargando', 'cargado');
    });
}

/* ---------- Header y menú móvil ---------- */
const header = $('.main-header');
const marcarHeader = () => header.classList.toggle('wrap-menu-stick', scrollY > 80);
addEventListener('scroll', marcarHeader, { passive: true });
marcarHeader();

/* Volver arriba, con el avance de la página en el aro. En el teléfono el header se esconde al bajar */
const subir = $('.subir');
let scrollAntes = scrollY;
const alBajar = () => {
    const largo = raiz.scrollHeight - innerHeight;
    subir.classList.toggle('subir-visible', scrollY > innerHeight * 0.8);
    subir.style.setProperty('--avance', largo > 0 ? Math.min(1, scrollY / largo).toFixed(3) : 0);
    if (Math.abs(scrollY - scrollAntes) < 8) return;
    document.body.classList.toggle('header-oculto', scrollY > scrollAntes && scrollY > 200 && !document.body.classList.contains('menu-abierto'));
    scrollAntes = scrollY;
};
addEventListener('scroll', alBajar, { passive: true });
addEventListener('resize', alBajar);
alBajar();
subir.addEventListener('click', () => {
    scrollTo({ top: 0, behavior: sinMovimiento ? 'auto' : 'smooth' });
    $('.main-logo').focus({ preventScroll: true });
});

const burger = $('.burger');
function abrirMenu(abierto) {
    document.body.classList.toggle('menu-abierto', abierto);
    burger.setAttribute('aria-expanded', abierto);
    burger.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
}
burger.addEventListener('click', () => abrirMenu(burger.getAttribute('aria-expanded') !== 'true'));
matchMedia('(min-width: 901px)').addEventListener('change', () => abrirMenu(false));

/* Menú de la cuenta: se cierra al hacer clic fuera o con Escape */
const menuCuenta = $('.menu-cuenta details');
if (menuCuenta) {
    document.addEventListener('click', (e) => { if (!menuCuenta.contains(e.target)) menuCuenta.open = false; });
    menuCuenta.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !menuCuenta.open) return;
        e.stopPropagation();
        menuCuenta.open = false;
        $('summary', menuCuenta).focus();
    });
}

/* ---------- Avisos ---------- */
const aviso = $('[data-aviso]');
let relojAviso;
function ocultarAviso() {
    clearTimeout(relojAviso);
    relojAviso = setTimeout(() => aviso.classList.remove('aviso-visible'), 6000);
}
function mostrarAviso(texto, enlace) {
    const p = document.createElement('p');
    p.textContent = texto + ' ';
    if (enlace) {
        const a = document.createElement('a');
        a.href = enlace.url;
        a.textContent = enlace.texto;
        p.append(a);
    }
    aviso.replaceChildren(p);
    aviso.classList.add('aviso-visible');
    ocultarAviso();
}
if (aviso.classList.contains('aviso-visible')) ocultarAviso();

function ponerUnidades(n) {
    const numero = $('[data-unidades]');
    if (numero.textContent !== String(n) && Number(n)) {
        numero.classList.remove('salta');
        numero.offsetWidth; // reinicia la animación
        numero.classList.add('salta');
    }
    numero.textContent = n;
    numero.hidden = !Number(n);
}

/* ---------- Cambiar un bloque de la página sin recargarla ----------
   Lo usan los filtros y la paginación de la tienda, el carro y el contacto.
   La dirección se actualiza igual, así que se puede compartir o volver atrás. */
let pedidoActual = 0;
async function cambiarBloque(id, url, { cuerpo = null, historia = false, subir = false } = {}) {
    const turno = ++pedidoActual;
    const bloque = document.getElementById(id);
    const foco = document.activeElement?.id;
    bloque.setAttribute('aria-busy', 'true');
    try {
        const r = await fetch(url, cuerpo ? { method: 'POST', body: cuerpo } : {});
        const nuevaPagina = new DOMParser().parseFromString(await r.text(), 'text/html');
        if (turno !== pedidoActual) return;
        const nuevo = nuevaPagina.getElementById(id);
        if (!nuevo) return location.assign(r.url);

        const cambio = () => {
            bloque.replaceWith(nuevo);
            prepararCampos(nuevo);
            ponerUnidades($('[data-unidades]', nuevaPagina).textContent);
            if (foco) document.getElementById(foco)?.focus({ preventScroll: true });
        };
        if (document.startViewTransition && !sinMovimiento) await document.startViewTransition(cambio).updateCallbackDone;
        else cambio();

        if (historia) {
            history.pushState({ bloque: id }, '', url);
            document.title = nuevaPagina.title;
        }
        if (subir) nuevo.scrollIntoView({ behavior: sinMovimiento ? 'auto' : 'smooth' });
        return nuevo;
    } catch {
        if (cuerpo) bloque.removeAttribute('aria-busy'), mostrarAviso('No se pudo conectar. Inténtalo de nuevo.');
        else location.assign(url);
    }
}
addEventListener('popstate', () => {
    const id = ['productos', 'muro', 'ayuda'].find((n) => document.getElementById(n));
    if (id && history.state?.bloque !== false) cambiarBloque(id, location.href);
});

/* ---------- Carro ---------- */
async function agregarAlCarro(form, boton) {
    const datos = new FormData(form);
    if (boton?.name) datos.set(boton.name, boton.value);
    if (boton) boton.disabled = true;
    try {
        const r = await fetch('cart.php', { method: 'POST', body: datos, headers: { 'X-Requested-With': 'fetch' } });
        const { mensaje, unidades } = await r.json();
        ponerUnidades(unidades);
        mostrarAviso(mensaje, r.ok ? { url: 'cart.php', texto: 'Ver carro' } : null);
        if (r.ok && boton?.matches('.boton')) confirmarAgregado(boton);
    } catch {
        mostrarAviso('No se pudo conectar. Inténtalo de nuevo.');
    } finally {
        if (boton) boton.disabled = false;
        cerrarTallas();
    }
}
/* El botón responde "Agregado" por un momento */
function confirmarAgregado(boton) {
    boton.dataset.antes ??= boton.innerHTML;
    boton.style.minWidth = boton.offsetWidth + 'px';
    boton.innerHTML = icono('listo') + ' Agregado';
    boton.classList.add('agregado');
    clearTimeout(boton.reloj);
    boton.reloj = setTimeout(() => {
        boton.innerHTML = boton.dataset.antes;
        boton.classList.remove('agregado');
        delete boton.dataset.antes;
        boton.style.minWidth = '';
    }, 1800);
}
function cerrarTallas(menos) {
    $$('[data-tallas][aria-expanded="true"]').forEach((b) => {
        if (b === menos) return;
        b.setAttribute('aria-expanded', 'false');
        document.getElementById(b.getAttribute('aria-controls')).classList.remove('abierto');
    });
}

/* Menú de compartir del teléfono; en computador copia el enlace */
async function compartirProducto(boton) {
    const url = new URL(boton.dataset.compartir, location.href).href;
    try {
        if (navigator.share && matchMedia('(pointer: coarse)').matches) await navigator.share({ title: boton.dataset.titulo, url });
        else {
            await navigator.clipboard.writeText(url);
            mostrarAviso(`Enlace de ${boton.dataset.titulo} copiado.`);
        }
    } catch (error) {
        if (error.name !== 'AbortError') mostrarAviso('No se pudo copiar el enlace.');
    }
}

/* ---------- Clics ---------- */
document.addEventListener('click', (e) => {
    const tallas = e.target.closest('[data-tallas]');
    if (tallas) {
        const panel = document.getElementById(tallas.getAttribute('aria-controls'));
        const abierto = panel.classList.toggle('abierto');
        tallas.setAttribute('aria-expanded', abierto);
        if (abierto) $('button', panel).focus({ preventScroll: true });
    }
    if (!e.target.closest('.producto-tallas')) cerrarTallas(tallas);

    const parcial = e.target.closest('a[data-parcial]');
    if (parcial && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
        e.preventDefault();
        cambiarBloque(parcial.dataset.parcial, parcial.href, { historia: !('sinHistoria' in parcial.dataset), subir: 'subir' in parcial.dataset });
    }

    const compartir = e.target.closest('[data-compartir]');
    if (compartir) compartirProducto(compartir);

    const paso = e.target.closest('[data-paso]');
    if (paso) {
        const input = $('input', paso.parentElement);
        const antes = input.value;
        paso.dataset.paso > 0 ? input.stepUp() : input.stepDown();
        if (input.value !== antes) input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    const foto = e.target.closest('.bullets button');
    if (foto) {
        $('[data-principal]').src = foto.dataset.imagen;
        $$('.bullets button').forEach((b) => b.setAttribute('aria-pressed', b === foto));
    }
});
addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const abierta = $('[data-tallas][aria-expanded="true"]');
    if (abierta) {
        cerrarTallas();
        abierta.focus();
    } else if (document.body.classList.contains('menu-abierto')) {
        abrirMenu(false);
        burger.focus();
    }
});

/* ---------- Formularios ---------- */
function textoError(campo) {
    const v = campo.validity;
    if (v.valueMissing) return campo.tagName === 'SELECT' ? 'Elige una opción.' : 'Completa este campo.';
    if (v.typeMismatch) return 'Escribe un correo válido, por ejemplo nombre@correo.cl.';
    if (v.tooShort) return `Escribe al menos ${campo.minLength} caracteres.`;
    return campo.dataset.mensaje || 'Revisa este campo.';
}
function revisar(campo) {
    const caja = campo.closest('.campo');
    if (!caja || !campo.offsetParent) return true;
    $('.campo-error', caja)?.remove();
    campo.removeAttribute('aria-invalid');
    campo.removeAttribute('aria-describedby');
    if (campo.checkValidity()) return true;
    const p = document.createElement('p');
    p.className = 'campo-error';
    p.id = 'error-' + campo.id;
    p.textContent = textoError(campo);
    caja.insertBefore(p, $('.contador', caja));
    campo.setAttribute('aria-invalid', 'true');
    campo.setAttribute('aria-describedby', p.id);
    return false;
}

document.addEventListener('submit', async (e) => {
    const form = e.target;
    const boton = e.submitter;
    if (boton && 'salud' in boton.dataset) {
        e.preventDefault();
        return darSalud(form, boton);
    }
    if (boton?.dataset.confirmar && !boton.dataset.seguro) {
        e.preventDefault();
        if (await preguntar(boton.dataset.confirmar, boton.getAttribute('aria-label')?.split(' ')[0] || boton.textContent)) {
            boton.dataset.seguro = 1;
            form.requestSubmit(boton);
        }
        return;
    }
    if ('validar' in form.dataset) {
        const malos = $$('.campo :is(input, textarea, select)', form).filter((c) => !revisar(c));
        if (malos.length) {
            e.preventDefault();
            return malos[0].focus();
        }
    }
    if ('agregar' in form.dataset) {
        e.preventDefault();
        return agregarAlCarro(form, e.submitter);
    }
    if (form.dataset.parcial) {
        e.preventDefault();
        const datos = new FormData(form);
        if (e.submitter?.name) datos.set(e.submitter.name, e.submitter.value);
        if (form.method === 'get') {
            const busqueda = new URLSearchParams([...datos].filter(([, v]) => v !== ''));
            return cambiarBloque(form.dataset.parcial, form.getAttribute('action') + (String(busqueda) ? '?' + busqueda : ''), { historia: true });
        }
        const nuevo = await cambiarBloque(form.dataset.parcial, form.getAttribute('action'), { cuerpo: datos });
        if (nuevo && 'validar' in form.dataset) nuevo.focus({ preventScroll: true });
    }
});
document.addEventListener('change', (e) => {
    const form = e.target.form;
    if (!form || !('autoenviar' in form.dataset)) return;
    if (!e.target.checkValidity()) e.target.value = e.target.defaultValue;
    form.requestSubmit($('[value="actualizar"]', form));
});
document.addEventListener('input', (e) => {
    if (e.target.getAttribute('aria-invalid') === 'true') revisar(e.target);
});

/* ---------- El muro ---------- */
async function darSalud(form, boton) {
    if (boton.disabled) return;
    const datos = new FormData(form);
    datos.set('accion', 'salud');
    boton.disabled = true;
    try {
        const r = await fetch('wall.php', { method: 'POST', body: datos, headers: { 'X-Requested-With': 'fetch' } });
        const { mensaje, saludes, dado } = await r.json();
        if (!r.ok) return mostrarAviso(mensaje);
        const meta = Number(boton.dataset.meta);
        const post = boton.closest('.post');
        const antes = post.classList.contains('post-lleno');
        boton.setAttribute('aria-pressed', dado);
        $('.salud-numero', boton).textContent = saludes;
        $('.trago', boton).style.setProperty('--lleno', Math.min(100, saludes / meta * 100) + '%');
        post.classList.toggle('post-lleno', saludes >= meta);
        if (dado) salpicar($('.trago', boton));
        if (!antes && saludes >= meta) mostrarAviso('¡Se llenó el vaso!');
    } catch {
        mostrarAviso('No se pudo conectar. Inténtalo de nuevo.');
    } finally {
        boton.disabled = false;
        boton.focus({ preventScroll: true });
    }
}

/* Gotas que saltan del trago, como las del logo */
function salpicar(trago) {
    trago.classList.add('agitado');
    setTimeout(() => trago.classList.remove('agitado'), 1200);
    if (sinMovimiento) return;
    for (let i = 0; i < 7; i++) {
        const gota = document.createElement('i');
        const angulo = -Math.PI / 2 + (i - 3) * 0.32;
        const lejos = 30 + Math.random() * 26;
        trago.append(gota);
        gota.animate([
            { transform: 'translate(-50%, -50%) scale(1)', opacity: 1 },
            { transform: `translate(${Math.cos(angulo) * lejos}px, ${Math.sin(angulo) * lejos}px) scale(${0.5 + Math.random()})`, opacity: 1, offset: 0.55 },
            { transform: `translate(${Math.cos(angulo) * lejos * 1.4}px, ${Math.sin(angulo) * lejos * 0.4 + 16}px) scale(0)`, opacity: 0 },
        ], { duration: 700, easing: 'ease-out' }).finished.finally(() => gota.remove());
    }
}

/* Confirmación propia, en vez del cuadro del navegador */
function preguntar(texto, accion) {
    const caja = document.createElement('dialog');
    caja.className = 'pregunta';
    caja.innerHTML = '<form method="dialog"><p></p><div class="botones"><button class="boton" value="si"></button><button class="boton boton-linea" value="">Cancelar</button></div></form>';
    $('p', caja).textContent = texto;
    $('[value="si"]', caja).textContent = accion.trim();
    document.body.append(caja);
    caja.showModal();
    return new Promise((listo) => caja.addEventListener('close', () => {
        listo(caja.returnValue === 'si');
        caja.remove();
    }));
}

/* Vista previa de la foto. Se achica antes de subirla: es más rápido y no lleva la ubicación */
document.addEventListener('change', async (e) => {
    const caja = e.target.closest('[data-subir-foto]');
    if (!caja) return;
    $('.subir-previa', caja)?.remove();
    const foto = e.target.files[0];
    if (!foto) return;
    try {
        const mapa = await createImageBitmap(foto);
        const s = Math.min(1, 1400 / Math.max(mapa.width, mapa.height));
        const lienzo = document.createElement('canvas');
        lienzo.width = Math.round(mapa.width * s);
        lienzo.height = Math.round(mapa.height * s);
        const ctx = lienzo.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, lienzo.width, lienzo.height);
        ctx.drawImage(mapa, 0, 0, lienzo.width, lienzo.height);
        const chica = await new Promise((listo) => lienzo.toBlob(listo, 'image/jpeg', 0.85));
        const archivos = new DataTransfer();
        archivos.items.add(new File([chica], 'foto.jpg', { type: 'image/jpeg' }));
        e.target.files = archivos.files;

        const previa = document.createElement('span');
        previa.className = 'subir-previa';
        previa.innerHTML = '<img alt="Vista previa de tu foto"><span class="boton boton-chico">Cambiar foto</span>';
        $('img', previa).src = URL.createObjectURL(chica);
        caja.append(previa);
        aviso.classList.remove('aviso-visible');
    } catch {
        e.target.value = '';
        mostrarAviso('Ese archivo no se pudo leer como foto. Prueba con un JPG, PNG o WebP.');
    }
});

/* Detalles de cada campo: ver contraseña, qué tan segura es y contador de caracteres */
function prepararCampos(base) {
    $$('[data-validar]', base).forEach((f) => { f.noValidate = true; });

    $$('[type="password"]', base).forEach((input) => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'ver-clave';
        const pintar = () => {
            const oculta = input.type === 'password';
            boton.innerHTML = icono(oculta ? 'ojo' : 'ojo-no');
            boton.setAttribute('aria-label', oculta ? 'Mostrar contraseña' : 'Ocultar contraseña');
        };
        boton.addEventListener('click', () => {
            input.type = input.type === 'password' ? 'text' : 'password';
            pintar();
        });
        pintar();
        input.after(boton);
    });

    $$('[data-fuerza]', base).forEach((input) => {
        const caja = document.createElement('p');
        caja.className = 'fuerza';
        const pintar = () => {
            const v = input.value;
            const faltan = 8 - v.length;
            const nivel = !v ? 0 : faltan > 0 ? 1 : 2 + (v.length >= 12 || (/\d/.test(v) && /[^\w\s]|[A-ZÑ]/.test(v)) ? 1 : 0);
            caja.dataset.nivel = nivel;
            caja.textContent = ['Usa al menos 8 caracteres', `Te faltan ${faltan}`, 'Contraseña aceptable', 'Contraseña segura'][nivel];
        };
        input.addEventListener('input', pintar);
        pintar();
        input.closest('.campo').after(caja);
    });

    $$('[data-contar]', base).forEach((input) => {
        const cuenta = document.createElement('span');
        cuenta.className = 'contador';
        const pintar = () => { cuenta.textContent = `${input.value.length} de ${input.maxLength}`; };
        input.addEventListener('input', pintar);
        pintar();
        input.closest('.campo').append(cuenta);
    });
}
prepararCampos(document);

/* ---------- Checkout: el total cambia según la entrega ---------- */
$('[data-checkout]')?.addEventListener('change', (e) => {
    if (e.target.name !== 'entrega') return;
    const costo = Number(e.target.dataset.costo);
    const total = $('[data-total]');
    $('[data-despacho]').textContent = costo ? pesos(costo) : 'Gratis';
    total.textContent = pesos(Number(total.dataset.total) + costo);
});

/* ---------- Ficha: stock de la talla y guía de tallas ---------- */
const avisoStock = $('[data-aviso-stock]');
if (avisoStock) {
    const verStock = (radio) => {
        const hay = Number(radio.dataset.stock);
        avisoStock.textContent = hay <= Number(avisoStock.dataset.poco) ? (hay === 1 ? 'Queda 1 en esta talla.' : `Quedan ${hay} en esta talla.`) : '';
        const cuantos = $('#cantidad');
        cuantos.max = Math.min(10, hay);
        if (Number(cuantos.value) > cuantos.max) cuantos.value = cuantos.max;
    };
    $$('[data-stock]').forEach((radio) => {
        radio.addEventListener('change', () => verStock(radio));
        if (radio.checked) verStock(radio);
    });
}
/* Si falta la talla, lo dice ahí mismo y lleva hasta ella */
const comprar = $('#comprar');
if (comprar) {
    comprar.addEventListener('invalid', (e) => {
        if (e.target.name !== 'talla') return;
        e.preventDefault();
        avisoStock.textContent = 'Elige tu talla.';
        const tallas = $('.tallas', comprar);
        tallas.scrollIntoView({ behavior: sinMovimiento ? 'auto' : 'smooth', block: 'center' });
        $('input:not(:disabled)', tallas).focus({ preventScroll: true });
    }, true);
}

/* Barra de compra: aparece cuando el botón de la ficha no está a la vista */
const barra = $('.compra-fija');
if (barra) {
    comprar.addEventListener('change', (e) => {
        const texto = $('[data-texto-compra]', barra);
        if (e.target.name === 'talla' && texto) texto.textContent = 'Agregar talla ' + e.target.value;
    });
    new IntersectionObserver(([x]) => {
        barra.classList.toggle('compra-fija-visible', !x.isIntersecting);
        document.body.classList.toggle('con-compra', !x.isIntersecting);
    }).observe($('.ficha-compra .boton'));
}

$$('[data-dialogo]').forEach((enlace) => enlace.addEventListener('click', (e) => {
    e.preventDefault();
    document.getElementById(enlace.dataset.dialogo).showModal();
}));

/* ---------- Mi cuenta: la contraseña se pide solo si cambia el correo ---------- */
const correo = $('[data-email-original]');
if (correo) {
    const extra = $('[data-si-cambia-email]');
    const revisarCorreo = () => { extra.hidden = correo.value.trim().toLowerCase() === correo.dataset.emailOriginal && !$('.campo-error', extra); };
    correo.addEventListener('input', revisarCorreo);
    revisarCorreo();
}

/* ---------- Acerca de ---------- */
/* La respuesta se llena como un vaso a medida que se baja */
const llenar = $('[data-llenar]');
if (llenar && !sinMovimiento) {
    const nivel = () => {
        const caja = llenar.getBoundingClientRect();
        const avance = (innerHeight * 0.88 - caja.top) / (innerHeight * 0.55);
        llenar.style.setProperty('--lleno', Math.max(0, Math.min(1, avance)).toFixed(3));
    };
    addEventListener('scroll', nivel, { passive: true });
    addEventListener('resize', nivel);
    nivel();
}
/* Marca en la columna fija la etapa que se está leyendo */
const recorrido = $('[data-recorrido]');
if (recorrido) {
    const enlaces = $$('.acerca-fijo a', recorrido);
    const activar = (id) => {
        enlaces.forEach((a) => a.toggleAttribute('data-activa', a.hash === '#' + id));
        $$('article', recorrido).forEach((a) => a.classList.toggle('activa', a.id === id));
    };
    const vigia = new IntersectionObserver((lista) => lista.forEach((x) => { if (x.isIntersecting) activar(x.target.id); }), { rootMargin: '-45% 0px -50% 0px' });
    $$('article', recorrido).forEach((a) => vigia.observe(a));
    activar($('article', recorrido).id);
}

/* ---------- Login: cambia de formulario sin recargar ---------- */
const login = $('[data-login]');
if (login) {
    const titulos = { entrar: 'Iniciar sesión', registro: 'Crear cuenta', recuperar: 'Recuperar contraseña' };
    const poner = (modo) => {
        login.dataset.login = modo;
        $$('.login-form', login).forEach((f) => { f.inert = f.dataset.modo !== modo; });
        document.title = titulos[modo] + ' | Atoallae';
    };
    poner(login.dataset.login);
    login.addEventListener('click', (e) => {
        const enlace = e.target.closest('[data-ir-modo]');
        if (!enlace) return;
        e.preventDefault();
        const correo = $('.login-form:not([inert]) [type="email"]').value;
        poner(enlace.dataset.irModo);
        history.replaceState(null, '', enlace.href);
        const form = $('.login-form:not([inert])');
        $('[type="email"]', form).value ||= correo;
        $('.campo input', form).focus({ preventScroll: true });
    });
}

/* ---------- Tiras de fotos: avanzan con el scroll y se arrastran ---------- */
$$('[data-tira]').forEach((tira, i) => {
    const alReves = i % 2 === 1;
    const recorrido = () => Math.min(tira.scrollWidth - tira.clientWidth, innerWidth * 0.45);
    const partida = () => (alReves ? recorrido() : 0);
    let suelta = false;
    tira.scrollLeft = partida();

    if (!sinMovimiento) {
        const avanzar = () => {
            const caja = tira.getBoundingClientRect();
            if (suelta || caja.bottom < 0 || caja.top > innerHeight) return;
            const avance = (innerHeight - caja.top) / (innerHeight + caja.height);
            tira.scrollLeft = recorrido() * (alReves ? 1 - avance : avance);
        };
        addEventListener('scroll', avanzar, { passive: true });
        avanzar();
    }
    // desde que la persona la mueve, manda ella
    ['touchstart', 'wheel', 'focusin'].forEach((tipo) => tira.addEventListener(tipo, (e) => {
        if (tipo !== 'wheel' || Math.abs(e.deltaX) > Math.abs(e.deltaY)) suelta = true;
    }, { passive: true }));

    let desde = null;
    tira.addEventListener('pointerdown', (e) => {
        if (e.pointerType === 'mouse' && e.button === 0) desde = { x: e.clientX, scroll: tira.scrollLeft };
    });
    addEventListener('pointermove', (e) => {
        if (!desde) return;
        const d = e.clientX - desde.x;
        if (Math.abs(d) > 5) {
            suelta = true;
            tira.classList.add('arrastrando');
        }
        if (tira.classList.contains('arrastrando')) tira.scrollLeft = desde.scroll - d;
    });
    addEventListener('pointerup', () => {
        desde = null;
        setTimeout(() => tira.classList.remove('arrastrando'));
    });
    tira.addEventListener('dragstart', (e) => e.preventDefault());
});

/* ---------- Galería: la foto se abre desde su lugar en la grilla ---------- */
let fotos = $$('[data-foto]');
if (fotos.length) {
    const visor = document.createElement('dialog');
    visor.className = 'visor';
    visor.setAttribute('aria-label', 'Galería de fotos');
    visor.innerHTML = `
        <img class="visor-ambiente" alt="">
        <div class="visor-escena"><img class="visor-foto" alt=""></div>
        <p class="visor-texto"><span data-numero></span> <span data-texto></span></p>
        <button class="visor-antes" data-ir="-1" aria-label="Foto anterior">${icono('antes')}</button>
        <button class="visor-despues" data-ir="1" aria-label="Foto siguiente">${icono('despues')}</button>
        <button class="visor-cerrar" aria-label="Cerrar">${icono('cerrar')}</button>
        <div class="visor-tira"></div>`;
    document.body.append(visor);

    const foto = $('.visor-foto', visor);
    const curva = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
    const animar = (el, cuadros, ms) => el.animate(cuadros, { duration: sinMovimiento ? 0 : ms, easing: curva, fill: 'backwards' }).finished.catch(() => {});
    let actual = 0;

    /* Transformación que calza la foto grande justo sobre su miniatura */
    const comoMiniatura = () => {
        const m = fotos[actual].getBoundingClientRect();
        const f = foto.getBoundingClientRect();
        const s = Math.max(m.width / f.width, m.height / f.height);
        const x = (f.width - m.width / s) / 2;
        const y = (f.height - m.height / s) / 2;
        return {
            transform: `translate(${m.left + m.width / 2 - f.left - f.width / 2}px, ${m.top + m.height / 2 - f.top - f.height / 2}px) scale(${s})`,
            clipPath: `inset(${y}px ${x}px round 0px)`,
        };
    };
    const enPantalla = () => {
        const m = fotos[actual].getBoundingClientRect();
        return m.bottom > 0 && m.top < innerHeight && m.right > 0 && m.left < innerWidth;
    };
    const poner = async (n) => {
        actual = (n + fotos.length) % fotos.length;
        const mini = $('img', fotos[actual]);
        foto.src = fotos[actual].href;
        foto.alt = mini.alt;
        $('.visor-ambiente', visor).src = mini.src;
        $('[data-numero]', visor).textContent = `${actual + 1}/${fotos.length}`;
        $('[data-texto]', visor).textContent = fotos[actual].dataset.texto || mini.alt;
        $$('.visor-tira button', visor).forEach((b, i) => {
            b.toggleAttribute('aria-current', i === actual);
            if (i === actual) {
                const tira = b.parentElement;
                tira.scrollTo({ left: b.offsetLeft - tira.clientWidth / 2 + b.offsetWidth / 2, behavior: sinMovimiento ? 'auto' : 'smooth' });
            }
        });
        [1, -1].forEach((d) => { new Image().src = fotos[(actual + d + fotos.length) % fotos.length].href; });
        await foto.decode().catch(() => {});
    };
    const ir = async (n, lado = Math.sign(n - actual)) => {
        if (n === actual) return;
        await animar(foto, [{ transform: 'none', opacity: 1 }, { transform: `translateX(${-lado * 60}px)`, opacity: 0 }], 130);
        foto.style.opacity = 0;
        await poner(n);
        foto.style.opacity = '';
        animar(foto, [{ transform: `translateX(${lado * 90}px) scale(0.97)`, opacity: 0 }, { transform: 'none', opacity: 1 }], 380);
    };
    const cerrar = async () => {
        if (visor.classList.contains('saliendo')) return;
        visor.classList.add('saliendo');
        const fin = enPantalla() ? comoMiniatura() : { transform: 'scale(0.9)', opacity: 0 };
        await animar(foto, [{ transform: 'none', clipPath: 'inset(0px round 0px)' }, fin], 340);
        visor.close();
        visor.classList.remove('saliendo');
        fotos[actual].focus({ preventScroll: true });
    };

    document.addEventListener('click', async (e) => {
        const a = e.target.closest('[data-foto]');
        if (!a) return;
        e.preventDefault();
        // cada galería se recorre por separado: Instagram, el muro
        const grupo = a.closest('section');
        fotos = $$('[data-foto]', grupo);
        const n = fotos.indexOf(a);
        $('.visor-tira', visor).innerHTML = fotos.map((f, i) => `<button data-n="${i}" aria-label="Ver foto ${i + 1}"><img src="${$('img', f).src}" alt="" loading="lazy"></button>`).join('');
        visor.showModal();
        foto.style.opacity = 0;
        await poner(n);
        foto.style.opacity = '';
        animar(foto, [comoMiniatura(), { transform: 'none', clipPath: 'inset(0px round 0px)' }], 480);
    });
    visor.addEventListener('cancel', (e) => { e.preventDefault(); cerrar(); });
    visor.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') ir(actual - 1, -1);
        if (e.key === 'ArrowRight') ir(actual + 1, 1);
    });

    /* Arrastrar o deslizar con el dedo */
    let inicio = null, arrastro = false;
    const escena = $('.visor-escena', visor);
    escena.addEventListener('pointerdown', (e) => {
        inicio = e.clientX;
        arrastro = false;
        escena.setPointerCapture(e.pointerId);
    });
    escena.addEventListener('pointermove', (e) => {
        if (inicio === null) return;
        const d = e.clientX - inicio;
        if (Math.abs(d) > 6) arrastro = true;
        foto.style.transform = `translateX(${d}px) rotate(${d / 90}deg)`;
    });
    const soltar = (e) => {
        if (inicio === null) return;
        const d = e.clientX - inicio;
        inicio = null;
        foto.style.transform = '';
        if (Math.abs(d) > 70) ir(actual - Math.sign(d), -Math.sign(d));
        else if (arrastro) animar(foto, [{ transform: `translateX(${d}px)` }, { transform: 'none' }], 250);
    };
    escena.addEventListener('pointerup', soltar);
    escena.addEventListener('pointercancel', soltar);

    visor.addEventListener('click', (e) => {
        const boton = e.target.closest('button');
        if (boton?.dataset.ir) ir(actual + Number(boton.dataset.ir), Number(boton.dataset.ir));
        else if (boton?.dataset.n) ir(Number(boton.dataset.n));
        else if (boton || (e.target === escena && !arrastro)) cerrar();
    });
}

/* ---------- Hero: profundidad según el mouse y el scroll ---------- */
const hero = $('[data-hero]');
if (hero && !sinMovimiento) {
    let meta = [0, 0], pos = [0, 0], corriendo = false;
    const paso = () => {
        pos = pos.map((p, i) => p + (meta[i] - p) * 0.07);
        hero.style.setProperty('--mx', pos[0].toFixed(4));
        hero.style.setProperty('--my', pos[1].toFixed(4));
        corriendo = Math.abs(meta[0] - pos[0]) + Math.abs(meta[1] - pos[1]) > 0.002;
        if (corriendo) requestAnimationFrame(paso);
    };
    (login || hero).addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        meta = [e.clientX / innerWidth * 2 - 1, e.clientY / innerHeight * 2 - 1];
        if (!corriendo) { corriendo = true; requestAnimationFrame(paso); }
    });
    addEventListener('scroll', () => {
        hero.style.setProperty('--sc', Math.min(1, scrollY / hero.offsetHeight).toFixed(3));
    }, { passive: true });
}

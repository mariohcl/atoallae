<?php
/* Datos generales del sitio. Lo que cambia, se cambia acá. */

const SITIO_NOMBRE    = 'Atoallae';
const SITIO_URL       = 'https://www.atoallae.cl';

/* Reemplazar por las cuentas reales */
const SITIO_INSTAGRAM = 'https://www.instagram.com/';
const SITIO_FACEBOOK  = 'https://www.facebook.com/';

const CORREO_INFO     = 'info@atoallae.cl';
const CORREO_TIENDA   = 'shop@atoallae.cl';
const CORREO_TRABAJO  = 'work@atoallae.cl';

/* Menú principal: archivo => texto. Lo usan el header, el menú móvil y el footer */
const MENU = [
    'index.php' => 'Inicio',
    'about.php' => 'Acerca de',
    'store.php' => 'Tienda',
    'wall.php'  => 'El muro',
];

const CATEGORIAS = [
    'poleras'   => 'Poleras',
    'polerones' => 'Polerones',
    'jockeys'   => 'Jockeys',
];

/* Tienda */
const PRODUCTOS_POR_PAGINA = 6;
const COLORES = [
    'negro'  => '#1c1c1c',
    'blanco' => '#ffffff',
    'gris'   => '#9b9b9b',
    'rosado' => '#f2a9cf',
    'rojo'   => '#d0202b',
];
const ORDENES = [
    ''       => 'Destacados primero',
    'menor'  => 'Menor precio',
    'mayor'  => 'Mayor precio',
    'nombre' => 'Nombre, A a Z',
];

/* Compra. Los montos, plazos y medidas son de ejemplo: cámbialos por los reales antes de vender */
const COSTO_DESPACHO = 3990;
const PLAZO_DESPACHO = '3 a 7 días hábiles';
const DIAS_CAMBIO    = 30;   // cambio de talla, política propia
const DIAS_RETRACTO  = 10;   // mínimo legal en compras por internet
const MESES_GARANTIA = 6;    // garantía legal
const STOCK_POCO     = 3;    // desde cuántas unidades se avisa "quedan pocas"
const EMPRESA        = '[Razón social y RUT por completar]';

/* Medidas en cm de la prenda estirada: ancho de axila a axila y largo */
const MEDIDAS = [
    'poleras'   => ['S' => [48, 70], 'M' => [51, 72], 'L' => [54, 74], 'XL' => [57, 76]],
    'polerones' => ['S' => [53, 66], 'M' => [56, 69], 'L' => [59, 72], 'XL' => [62, 75]],
];
const MEDIDA_JOCKEY = '56 a 60 cm de contorno de cabeza';

const AYUDA = [
    'tallas'     => 'Guía de tallas',
    'despacho'   => 'Despacho y retiro',
    'cambios'    => 'Cambios y devoluciones',
    'terminos'   => 'Términos y reglas',
    'privacidad' => 'Privacidad',
];
const REGIONES = [
    'Arica y Parinacota', 'Tarapacá', 'Antofagasta', 'Atacama', 'Coquimbo', 'Valparaíso', 'Metropolitana de Santiago', "O'Higgins",
    'Maule', 'Ñuble', 'Biobío', 'La Araucanía', 'Los Ríos', 'Los Lagos', 'Aysén', 'Magallanes',
];
const MEDIOS_PAGO = [
    'webpay'        => ['Webpay', 'Débito, crédito o prepago', 'tarjeta'],
    'transferencia' => ['Transferencia', 'Te mostramos los datos al confirmar', 'banco'],
];

/* El muro */
const MURO_CONSIGNA   = '¿Qué fue lo último que hiciste atoallae?';
const MURO_LLENO      = 10;   // saludes para llenar el vaso de una publicación
const MURO_POR_PAGINA = 9;
const MURO_MAX_FRASE  = 140;
/* Clave de wall-admin.php. Mientras sea esta, solo funciona en localhost: cámbiala antes de publicar el sitio */
const MURO_CLAVE      = 'atoallae';

/* Páginas a las que login.php puede devolver */
const VOLVER = ['checkout' => 'checkout.php', 'muro' => 'wall.php#publicar'];

/* Motivos del formulario de contacto */
const MOTIVOS = ['Preguntas generales', 'Contacto tienda', 'Ideas y colaboraciones'];

/* Atributos del campo teléfono, iguales en contacto y checkout */
const CAMPO_TELEFONO = 'autocomplete="tel" inputmode="tel" pattern="\+?[0-9 ]{8,15}" data-mensaje="Escribe un teléfono de al menos 8 dígitos, solo números."';

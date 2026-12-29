<?php
require_once __DIR__ . '/inc/funciones.php';
require_once __DIR__ . '/inc/muro.php';

/* La publicación del muro elegida para la portada; si no hay, la más saludada */
$publicadas = muro_publicadas(muro_leer(), 'saludes');
$del_muro = array_filter($publicadas, fn ($p) => $p['portada']) ?: array_slice($publicadas, 0, 1, true);

/* ---------- Formulario de contacto ---------- */
$errores = [];
$datos = ['nombre' => '', 'email' => '', 'telefono' => '', 'asunto' => '', 'mensaje' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = array_map('texto_post', array_combine(array_keys($datos), array_keys($datos)));

    $errores = array_filter([
        'general'  => token_valido() ? '' : 'La página estuvo abierta mucho rato. Vuelve a enviar el formulario.',
        'nombre'   => mb_strlen($datos['nombre']) >= 3 ? '' : 'Escribe tu nombre y apellido.',
        'email'    => revisar_correo($datos['email']),
        'telefono' => revisar_telefono($datos['telefono']),
        'asunto'   => in_array($datos['asunto'], MOTIVOS, true) ? '' : 'Elige una opción.',
        'mensaje'  => mb_strlen($datos['mensaje']) >= 10 ? '' : 'Escribe un mensaje de al menos 10 caracteres.',
    ]);

    if (!$errores) {
        /* Acá va el envío real: mail(), PHPMailer o lo que use el servidor */
        $_SESSION['contacto'] = $datos['nombre'];
        redirigir('index.php#contacto');
    }
}

$enviado = $_SESSION['contacto'] ?? '';
unset($_SESSION['contacto']);

$titulo = 'Atoallae | Poleras, polerones y jockeys';
$descripcion = 'Poleras, polerones y jockeys Atoallae desde ' . precio_desde($productos) . '. Con despacho a domicilio o retiro en tienda. Y un muro para subir tus fotos.';
$canonica = '';
$clase_body = 'pagina-inicio';
$esquemas = [
    ['@type' => 'Organization', 'name' => SITIO_NOMBRE, 'url' => SITIO_URL . '/', 'logo' => SITIO_URL . '/images/logo-about.webp', 'email' => CORREO_INFO],
    ['@type' => 'WebSite', 'name' => SITIO_NOMBRE, 'url' => SITIO_URL . '/', 'inLanguage' => 'es-CL'],
];

$galeria = [
    1 => 'Grupo de amigos soplando challa en una terraza', 'Fiesta de colores con polvo morado y naranjo', 'Camino que cruza un bosque visto desde el aire',
    'Amigos saltando en la orilla de la playa al atardecer', 'Deportista preparándose para levantar pesas', 'Mujer de chaleco naranjo apuntando con el pulgar',
    'Pareja con lentes de colores bailando', 'Ojo con maquillaje de polvos de colores', 'Amigos sentados en la arena con una guitarra',
    'Fiesta con challa y luces moradas', 'Amigos sacándose una selfie en un concierto', 'Casas de colores junto a un canal',
    'Mujer de rojo apoyada en un muro celeste', 'Niño con alas de aviador frente al atardecer', 'Niños leyendo libros de colores en una banca',
    'Mujer con su gato entre maceteros', 'Dos amigas con lentes de sol frente a un muro amarillo', 'Dos amigas abrazadas y riendo', 'Globo aerostático sobre cerros con neblina',
];

/* Fotos que van más angostas, para darle ritmo a la tira */
$formatos = [2 => 'cuadrada', 5 => 'alta', 8 => 'cuadrada', 11 => 'cuadrada', 14 => 'cuadrada', 17 => 'alta', 18 => 'cuadrada'];

include 'header.php';
?>

<section class="hero hero-inicio" data-hero>
    <div class="hero-escena">
        <?= imagen('hero/fiesta-roja.webp', '', 'hero-fondo', false) ?>
        <img class="hero-trago" src="images/trago.svg" alt="" width="376" height="376">
        <p class="hero-fantasma" aria-hidden="true">atoallae</p>

        <div class="hero-inicio-texto">
            <h1>Bienvenidos <span class="solo-lector">a Atoallae</span></h1>
            <p class="hero-bajada">Poleras, polerones y jockeys para andar atoallae, <strong>desde <?= precio_desde($productos) ?>.</strong></p>
            <div class="botones">
                <a class="boton" href="store.php">Ver la tienda</a>
                <a class="boton boton-linea" href="wall.php">Ir al muro</a>
            </div>
            <p class="info">Partimos en un carrete en Huelquén, pasamos por el Fotolog y terminamos haciendo ropa.</p>
        </div>

        <?= imagen('hero/baile.webp', 'Pareja bailando en blanco y negro con lentes amarillos y rosados', 'hero-persona', false) ?>
    </div>
</section>

<div class="hoja">

<section class="contenedor tienda-inicio">
    <div class="store-header">
        <img src="images/Logo-atoallae.svg" alt="" width="262" height="103" loading="lazy">
        <h2>Store</h2>
        <p>Poleras desde <?= precio_desde($productos, 'poleras') ?>, jockeys desde <?= precio_desde($productos, 'jockeys') ?> y polerones desde <?= precio_desde($productos, 'polerones') ?>.</p>
        <?= imagen('jockey-rojo.webp', 'Jockey rojo con visera amarilla y logo Atoallae', 'product-img') ?>
    </div>

    <?= datos_compra() ?>

    <div class="grilla-dos">
        <?php foreach (array_slice($productos, 0, 4) as $id => $p) echo tarjeta_producto($id, $p, true) ?>
    </div>

    <a class="boton" href="store.php">Ver toda la tienda</a>
</section>

<section class="contenedor wrap-center-about">
    <article>
        <p class="about-antetitulo">Huelquén, por ahí por 2005</p>
        <h2>Le preguntaron a un amigo cómo estaba el carrete. «Está <?= destacar('atoallae') ?>», dijo.</h2>
        <p>Quiere decir a fondo, como un grifo abierto de tope a tope.
            Le pusimos así al Fotolog, después a la página web y ahora a la ropa.
            Sirve para el carrete y para todo lo demás: la pega, la cancha o el asado del domingo.</p>
        <p class="firma">Que el webeo siga</p>
    </article>
    <?= imagen('logo-about.webp', '', 'about-logo') ?>
</section>

<?php foreach ($del_muro as $id => $p): ?>
<section class="contenedor muro-inicio">
    <?= tarjeta_muro($id, $p) ?>
    <div>
        <h2>El muro</h2>
        <p class="muro-inicio-consigna"><?= destacar(MURO_CONSIGNA) ?></p>
        <p>Esta es la publicación del mes. Sube la tuya y junta saludes para pelearle el puesto.</p>
        <div class="botones">
            <a class="boton" href="wall.php#publicar">Subir lo mío</a>
            <a class="boton boton-linea" href="wall.php">Ver el muro</a>
        </div>
    </div>
</section>
<?php endforeach ?>

<section class="wrap-center-instagram">
    <img src="images/logo-atoallae-instagram.svg" alt="" width="90" height="90" loading="lazy">
    <h2>instagram</h2>
    <p>Antes las fotos iban al Fotolog. Ahora van acá.</p>

    <?php foreach (array_chunk($galeria, 10, true) as $fila): ?>
        <ul class="tira" data-tira>
            <?php foreach ($fila as $n => $alt): $archivo = sprintf('gallery/img-%02d', $n); ?>
                <li<?= isset($formatos[$n]) ? ' class="' . $formatos[$n] . '"' : '' ?>><a href="images/<?= $archivo ?>.webp" data-foto draggable="false"><?= imagen("$archivo-chica.webp", $alt) ?></a></li>
            <?php endforeach ?>
        </ul>
    <?php endforeach ?>

    <a class="boton" href="<?= SITIO_INSTAGRAM ?>" target="_blank" rel="noopener"><?= icono('instagram') ?> Revisar más imágenes en Instagram</a>
</section>

<section class="contenedor inicio-categorias">
    <h2>¿Qué te falta?</h2>
    <ul>
        <?php foreach (['poleras' => 'store/product-6.webp', 'polerones' => 'store/product-5.webp', 'jockeys' => 'store/product-7.webp'] as $clave => $foto): ?>
            <li><a href="store.php?categoria=<?= $clave ?>"><?= imagen($foto) ?><b><?= CATEGORIAS[$clave] ?></b><span>Desde <?= precio_desde($productos, $clave) ?></span></a></li>
        <?php endforeach ?>
    </ul>
</section>


<section class="contacto" id="contacto">
    <?= imagen('bg-contact.webp', '', 'contacto-mural') ?>

    <div class="contenedor contacto-centro">
        <div class="contacto-texto">
            <h2>Escríbenos</h2>
            <p>Elige el tema y déjanos tu mensaje, o escribe directo al correo que corresponda.</p>

            <h3>Preguntas generales</h3>
            <p>Para todo lo demás: <a href="mailto:<?= CORREO_INFO ?>"><?= CORREO_INFO ?></a>.</p>
            <h3>Contacto tienda</h3>
            <p>Tallas, cambios, pedidos o despachos: <a href="mailto:<?= CORREO_TIENDA ?>"><?= CORREO_TIENDA ?></a>.</p>
            <h3>Ideas y colaboraciones</h3>
            <p>Si quieres hacer algo con nosotros, escribe a <a href="mailto:<?= CORREO_TRABAJO ?>"><?= CORREO_TRABAJO ?></a>.</p>
        </div>

        <div class="panel" id="panel-contacto" tabindex="-1">
            <?php if ($enviado): ?>
                <div class="panel-listo">
                    <span class="visto"><?= icono('listo') ?></span>
                    <h3>Gracias, <?= e($enviado) ?></h3>
                    <p>Los datos están correctos. En este prototipo el envío por correo aún no está conectado.</p>
                    <a class="enlace" href="index.php#contacto">Escribir otro mensaje</a>
                </div>
            <?php else: ?>
                <form action="index.php#contacto" method="post" data-validar data-parcial="panel-contacto">
                    <?php if (isset($errores['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
                    <?= campo_token() ?>
                    <?= campo('nombre', 'Nombre y apellido', 'text', $errores, $datos['nombre'], 'autocomplete="name" minlength="3"') ?>
                    <div class="campos-dos">
                        <?= campo('email', 'E-mail', 'email', $errores, $datos['email'], 'autocomplete="email"') ?>
                        <?= campo('telefono', 'Teléfono', 'tel', $errores, $datos['telefono'], CAMPO_TELEFONO) ?>
                    </div>
                    <?= campo_lista('asunto', '¿Sobre qué nos escribes?', MOTIVOS, $errores, $datos['asunto']) ?>
                    <?= campo('mensaje', 'Mensaje', 'textarea', $errores, $datos['mensaje'], 'minlength="10" maxlength="500" data-contar') ?>
                    <button class="boton boton-ancho">Enviar mensaje</button>
                    <p class="panel-nota">Si es por un pedido, incluye el número. Parte con ATL.</p>
                </form>
            <?php endif ?>
        </div>
    </div>
</section>

</div>

<?php include 'footer.php'; ?>

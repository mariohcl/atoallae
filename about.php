<?php
require_once __DIR__ . '/inc/funciones.php';

$titulo = 'Qué es Atoallae';
$descripcion = 'Atoallae es una marca de ropa y un muro para subir fotos. Partió en un carrete en Huelquén, siguió en Fotolog y todavía no para.';
$esquemas = [['@type' => 'AboutPage', 'name' => 'Acerca de Atoallae', 'url' => SITIO_URL . '/about.php', 'inLanguage' => 'es-CL']];

/* La historia por etapas. Las fotos y los logos antiguos están en images/historia/ */
$etapas = [
    'fotolog' => ['El Fotolog', 'Una cámara digital y cero vergüenza', [
        'Nos juntábamos a carretear, sacábamos fotos y las subíamos al Fotolog. Salía una nueva una o dos veces por semana, y había gente que iba al cibercafé a verla.',
        'Se escribía separado y con dos signos de exclamación: «A toa llae!!».',
    ], ['historia/fotolog.webp' => 'Los amigos de Atoallae bajo un espino, uno con guitarra, en la época del Fotolog', 'historia/celebrando.webp' => 'Uno de los amigos riéndose con los brazos en alto', 'historia/amigos.webp' => 'Tres amigos abrazados posando para la cámara']],
    'web' => ['Por ahí por 2009', 'La página web', [
        'Armamos un sitio propio para seguir subiendo fotos y tonteras de los carretes. Con el tiempo se perdió. Las fotos no.',
    ], ['historia/juntas.webp' => 'Decenas de personas reunidas en el patio de una casa']],
    'logo' => ['El logo', 'Del grifo al mono', [
        'Hubo uno con el grifo abierto y otro con un mono al que le caía un chorro de copete.',
        'El de hoy es el mismo mono, con el mismo ojo en espiral. El chorro se lo cambiamos a propósito: no queríamos que todo fuera copete.',
    ], ['historia/logo-grifo.webp' => 'Logo antiguo: un grifo abierto sobre un círculo amarillo', 'historia/logo-botella.webp' => 'Logo antiguo: un personaje negro con ojo en espiral bebiendo de una botella', 'logo-atoallae-instagram.svg' => 'Logo actual de Atoallae']],
    'hoy' => ['Hoy', 'Ropa y un muro', [
        'La tienda tiene poleras, polerones y jockeys. El muro es para que cualquiera suba lo que hizo, con foto o sin foto.',
    ], ['store/product-2.webp' => 'Polera negra con el logo Atoallae en amarillo']],
];

include 'header.php';
?>

<section class="hero hero-acerca" data-hero>
    <div class="hero-escena">
        <?= imagen('hero/acerca-fondo.webp', '', 'hero-fondo', false) ?>
        <h1>Somoh<br> amigo o no<br> somoh<br> amigo?</h1>
        <?= imagen('hero/acerca-persona.webp', 'Señora con visera, lentes naranjos y collares de colores haciendo un dab', 'hero-persona', false) ?>
    </div>
</section>

<div class="hoja">

    <section class="contenedor acerca-somos">
        <h2>Somos una <a href="store.php">marca de ropa</a> y un <a href="wall.php">muro</a> para subir lo que hiciste. Antes fuimos un Fotolog, y antes de eso, un carrete.</h2>
    </section>

    <section class="acerca-origen">
        <div class="contenedor">
            <h2>Todo partió en un carrete.</h2>
            <p class="origen-pregunta">¿Cómo está el carrete?</p>
        </div>
        <p class="origen-respuesta" data-llenar><span>Está</span> <b>atoallae</b></p>
        <div class="contenedor origen-pie">
            <?= imagen('historia/logo-grifo.webp', 'Logo antiguo de Atoallae: un grifo abierto') ?>
            <p class="origen-nota">Huelquén, por ahí por 2005 o 2006. Quiso decir a fondo, como un grifo abierto de tope a tope. Nos dio risa, la seguimos usando y terminó siendo el nombre de todo.</p>
        </div>
    </section>

    <section class="contenedor acerca-recorrido" data-recorrido>
        <div class="acerca-fijo">
            <h2>Cambiaron<br> los sitios.<br> <span>El webeo quedó.</span></h2>
            <ol>
                <?php foreach ($etapas as $id => $etapa): ?>
                    <li><a href="#<?= $id ?>"><?= $etapa[0] ?></a></li>
                <?php endforeach ?>
            </ol>
        </div>
        <div class="acerca-etapas">
            <?php foreach ($etapas as $id => [$fecha, $nombre, $parrafos, $fotos]): ?>
                <article id="<?= $id ?>">
                    <?php if (count($fotos) > 1): ?>
                        <div class="<?= $id === 'logo' ? 'etapa-logos' : 'etapa-fotos' ?>">
                            <?php foreach ($fotos as $foto => $alt): ?><img src="images/<?= $foto ?>" alt="<?= e($alt) ?>" loading="lazy"><?php endforeach ?>
                        </div>
                    <?php else: ?>
                        <?= imagen(key($fotos), current($fotos)) ?>
                    <?php endif ?>
                    <p class="etapa-fecha"><?= $fecha ?></p>
                    <h3><?= $nombre ?></h3>
                    <?php foreach ($parrafos as $p) echo "<p>$p</p>" ?>
                </article>
            <?php endforeach ?>
        </div>
    </section>

    <section class="acerca-declaracion">
        <div class="contenedor">
            <h2>El carrete fue el comienzo.<br> Los amigos, el motivo<br> para volver.</h2>
        </div>
    </section>

    <section class="contenedor acerca-cierre">
        <div>
            <h2><?= destacar('Atoallae') ?> es darlo todo.<br> No tomárselo todo.</h2>
            <p>Vale para la pega, la cancha, la cocina o la pista de baile. El copete no es requisito.</p>
            <p>El consumo de alcohol es perjudicial para la salud. Si tomaste, no manejes. Si a ti o a alguien cercano se le pasó la mano, el <a href="tel:1412">1412</a> de SENDA atiende gratis y a cualquier hora.</p>
            <div class="botones">
                <a class="boton" href="store.php">Ver la tienda</a>
                <a class="boton boton-linea" href="wall.php">Ir al muro</a>
            </div>
        </div>
        <p class="firma">Que el webeo siga</p>
    </section>
</div>

<?php include 'footer.php'; ?>

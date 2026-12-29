<?php
require_once __DIR__ . '/inc/funciones.php';

/* Cada página define estas variables antes de incluir el header */
$titulo      ??= SITIO_NOMBRE;
$descripcion ??= '';
$canonica    ??= pagina_actual();
$indexar     ??= true;
$esquemas    ??= [];
$clase_body  ??= '';
$base        ??= '';

$usuario  = $_SESSION['usuario'] ?? null;
$unidades = total_unidades();
$aviso    = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
?>
<!DOCTYPE html>
<html lang="es-CL">
<head>
    <meta charset="UTF-8">
<?php if ($base): ?>
    <base href="<?= e($base) ?>">
<?php endif ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <meta name="description" content="<?= e($descripcion) ?>">
<?php if ($indexar): ?>
    <link rel="canonical" href="<?= e(SITIO_URL . '/' . $canonica) ?>">
<?php else: ?>
    <meta name="robots" content="noindex, follow">
<?php endif ?>
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_CL">
    <meta property="og:site_name" content="<?= SITIO_NOMBRE ?>">
    <meta property="og:title" content="<?= e($titulo) ?>">
    <meta property="og:description" content="<?= e($descripcion) ?>">
    <meta property="og:url" content="<?= e(SITIO_URL . '/' . $canonica) ?>">
    <meta property="og:image" content="<?= SITIO_URL ?>/images/compartir.jpg">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#000000">

    <script>
        /* Preloader: solo en la primera página de la visita. Si algo falla, se quita solo */
        try {
            if (!sessionStorage.getItem('cargado') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                sessionStorage.setItem('cargado', 1);
                document.documentElement.classList.add('cargando');
                setTimeout(function () { document.documentElement.classList.remove('cargando', 'cargado'); }, 5000);
            }
        } catch (e) {}
    </script>
    <link rel="icon" href="images/logo-atoallae-instagram.svg" type="image/svg+xml">
    <link rel="preload" href="css/fonts/poppins-800.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= recurso('css/style.min.css') ?>">
    <script src="<?= recurso('js/main.js') ?>" defer></script>
<?php foreach ($esquemas as $esquema): ?>
    <script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org'] + $esquema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach ?>
</head>
<body class="<?= e($clase_body) ?>">

<div class="cargador" aria-hidden="true">
    <div class="cargador-logo">
        <img src="images/Logo-atoallae.svg" alt="" width="262" height="103">
        <img src="images/Logo-atoallae.svg" alt="" width="262" height="103">
    </div>
</div>

<a class="saltar" href="<?= $base ? e($_SERVER['REQUEST_URI']) : '' ?>#contenido">Saltar al contenido</a>

<header class="main-header">
    <a class="main-logo" href="index.php">
        <img src="images/Logo-atoallae.svg" alt="Atoallae, ir al inicio" width="262" height="103">
    </a>

    <button class="burger" type="button" aria-expanded="false" aria-controls="menu" aria-label="Abrir menú">
        <span class="line-burger"></span>
        <span class="line-burger"></span>
    </button>

    <nav class="main-menu" id="menu" aria-label="Principal">
        <ul>
            <?= menu_principal() ?>
            <?php if ($usuario): ?>
                <li class="menu-cuenta">
                    <details<?= pagina_actual() === 'account.php' ? ' class="actual"' : '' ?>>
                        <summary><?= icono('usuario') ?> <span><?= e($usuario['nombre']) ?></span> <?= icono('abajo') ?></summary>
                        <div class="menu-cuenta-lista">
                            <a href="account.php">Mis pedidos</a>
                            <a href="account.php?ver=datos">Editar mis datos</a>
                            <a href="wall.php?ver=mias#muro">Mis publicaciones</a>
                            <form action="login.php" method="post">
                                <?= campo_token() ?>
                                <button name="accion" value="salir">Cerrar sesión</button>
                            </form>
                        </div>
                    </details>
                </li>
            <?php else: ?>
                <li><a href="login.php"<?= pagina_actual() === 'login.php' ? ' aria-current="page"' : '' ?>>Iniciar sesión</a></li>
            <?php endif ?>
            <li class="icon-top"><a href="<?= SITIO_INSTAGRAM ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icono('instagram') ?></a></li>
            <li class="icon-top"><a href="<?= SITIO_FACEBOOK ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= icono('facebook') ?></a></li>
        </ul>
    </nav>

    <a class="main-carro" href="cart.php"<?= pagina_actual() === 'cart.php' ? ' aria-current="page"' : '' ?>>
        <?= icono('carro') ?>
        <span class="solo-lector">Carro de compras,</span>
        <span class="main-carro-numero" data-unidades<?= $unidades ? '' : ' hidden' ?>><?= $unidades ?></span>
        <span class="solo-lector">productos</span>
    </a>
</header>

<div class="aviso<?= $aviso ? ' aviso-visible' : '' ?>" role="status" data-aviso><?= $aviso ? '<p>' . e($aviso) . '</p>' : '' ?></div>

<main id="contenido">

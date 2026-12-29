<?php
require_once __DIR__ . '/inc/funciones.php';
require_once __DIR__ . '/inc/muro.php';

/* Revisión del muro. No está en el menú: se entra por wall-admin.php */
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$habilitado = MURO_CLAVE !== 'atoallae' || $local;
$admin = $habilitado && !empty($_SESSION['admin']);
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $habilitado) {
    $accion = texto_post('accion');
    $id = texto_post('id');

    if (!token_valido()) {
        $errores['clave'] = 'La página estuvo abierta mucho rato. Inténtalo de nuevo.';
    } elseif ($accion === 'entrar') {
        if (hash_equals(MURO_CLAVE, texto_post('clave'))) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            redirigir('wall-admin.php');
        }
        sleep(1);
        $errores['clave'] = 'Esa no es la clave.';
    } elseif ($admin && $accion === 'salir') {
        unset($_SESSION['admin']);
        redirigir('wall-admin.php');
    } elseif ($admin) {
        $mensajes = ['aprobar' => 'Publicación aprobada.', 'borrar' => 'Publicación borrada.', 'portada' => 'Ahora está en la portada.'];
        $post = muro_leer()[$id] ?? null;
        $listo = $post && isset($mensajes[$accion]) && muro_cambiar(function (&$m) use ($accion, $id) {
            if ($accion === 'borrar') unset($m[$id]);
            if ($accion === 'aprobar') $m[$id] = ['estado' => 'publicada', 'reportes' => 0] + $m[$id];
            if ($accion === 'portada') foreach ($m as $clave => $p) $m[$clave]['portada'] = $clave === $id;
        });
        if ($listo && $accion === 'borrar') muro_borrar_foto($post);
        avisar($listo ? $mensajes[$accion] : 'No se pudo hacer el cambio.');
        redirigir('wall-admin.php');
    }
}

$muro = $admin ? muro_leer() : [];
uasort($muro, fn ($a, $b) => $b['fecha'] <=> $a['fecha']);
$grupos = [
    'Por revisar' => array_filter($muro, fn ($p) => $p['estado'] === 'pendiente'),
    'Reportadas'  => array_filter($muro, fn ($p) => $p['estado'] === 'publicada' && $p['reportes'] > 0),
    'Publicadas'  => array_filter($muro, fn ($p) => $p['estado'] === 'publicada' && !$p['reportes']),
];

$titulo = 'Revisar el muro | Atoallae';
$descripcion = '';
$indexar = false;

include 'header.php';
?>

<div class="contenedor pagina-simple">
    <h1 class="carro-titulo">Revisar el muro</h1>

    <?php if (!$habilitado): ?>
        <p>Cambia <code>MURO_CLAVE</code> en <code>inc/config.php</code> para usar esta página fuera de tu computador.</p>
    <?php elseif (!$admin): ?>
        <form class="revisar-entrada" action="wall-admin.php" method="post" data-validar>
            <?= campo_token() ?>
            <?= campo('clave', 'Clave de administración', 'password', $errores, '', 'autocomplete="current-password"') ?>
            <button class="boton boton-ancho" name="accion" value="entrar">Entrar</button>
        </form>
    <?php else: ?>
        <?php foreach ($grupos as $nombre => $lista): ?>
            <section class="revisar">
                <h2><?= $nombre ?> (<?= count($lista) ?>)</h2>
                <?php if (!$lista): ?><p class="revisar-vacio">Nada por acá.</p><?php endif ?>
                <ul>
                    <?php foreach ($lista as $id => $p): ?>
                        <li>
                            <?= $p['foto'] ? '<a href="images/' . e($p['foto']) . '" target="_blank" rel="noopener" aria-label="Ver foto completa">' . imagen($p['foto']) . '</a>' : '<span class="revisar-sin">Sin foto</span>' ?>
                            <div>
                                <p class="revisar-frase"><?= e($p['frase']) ?></p>
                                <p><?= e($p['nombre']) ?> (<?= e($p['autor']) ?>), <?= hace_cuanto($p['fecha']) ?>. <?= $p['saludes'] ?> saludes<?= $p['reportes'] ? ', ' . $p['reportes'] . ($p['reportes'] === 1 ? ' reporte' : ' reportes') : '' ?></p>
                            </div>
                            <form action="wall-admin.php" method="post">
                                <?= campo_token() ?>
                                <input type="hidden" name="id" value="<?= e((string) $id) ?>">
                                <?php if ($p['estado'] === 'pendiente' || $p['reportes']): ?>
                                    <button class="boton boton-chico" name="accion" value="aprobar"><?= $p['reportes'] ? 'Está bien' : 'Aprobar' ?></button>
                                <?php elseif ($p['portada']): ?>
                                    <span class="revisar-portada"><?= icono('estrella') ?> En portada</span>
                                <?php else: ?>
                                    <button class="boton boton-chico boton-linea" name="accion" value="portada">Llevar a portada</button>
                                <?php endif ?>
                                <button class="enlace" name="accion" value="borrar" data-confirmar="¿Borrar esta publicación? No se puede deshacer."><?= $p['estado'] === 'pendiente' ? 'Rechazar' : 'Borrar' ?></button>
                            </form>
                        </li>
                    <?php endforeach ?>
                </ul>
            </section>
        <?php endforeach ?>
        <form action="wall-admin.php" method="post"><?= campo_token() ?><button class="enlace" name="accion" value="salir">Salir de la revisión</button></form>
    <?php endif ?>
</div>

<?php include 'footer.php'; ?>

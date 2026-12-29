<?php
/*
 * El muro: leer, guardar y mostrar publicaciones.
 * Prototipo: todo vive en datos/muro.json y las fotos en images/muro/.
 * Para producción, reemplazar muro_leer() y muro_cambiar() por la base de datos.
 */

const MURO_ARCHIVO = __DIR__ . '/../datos/muro.json';
const MURO_FOTOS   = __DIR__ . '/../images/muro/';

$_SESSION['saludes']  ??= [];
$_SESSION['reportes'] ??= [];

/* ---------- Datos ---------- */

function muro_ejemplos(): array
{
    $lista = [];
    foreach (require __DIR__ . '/muro-ejemplos.php' as $i => $p) {
        $lista['ej' . $i] = ['fecha' => time() - (int) $p['hace'], 'autor' => 'ejemplo'] + $p + ['estado' => 'publicada', 'portada' => false, 'reportes' => 0];
        unset($lista['ej' . $i]['hace']);
    }

    return $lista;
}

function muro_leer(): array
{
    $datos = is_file(MURO_ARCHIVO) ? json_decode((string) file_get_contents(MURO_ARCHIVO), true) : null;

    return is_array($datos) ? $datos : muro_ejemplos();
}

/* $cambio recibe la lista por referencia. Devuelve false si no se pudo guardar */
function muro_cambiar(callable $cambio): bool
{
    return json_cambiar(MURO_ARCHIVO, muro_ejemplos(), $cambio);
}

function muro_publicadas(array $muro, string $orden = ''): array
{
    $lista = array_filter($muro, fn ($p) => $p['estado'] === 'publicada');
    uasort($lista, fn ($a, $b) => $orden === 'saludes' ? [$b['saludes'], $b['fecha']] <=> [$a['saludes'], $a['fecha']] : $b['fecha'] <=> $a['fecha']);

    return $lista;
}

function muro_borrar_foto(array $p): void
{
    if (strpos($p['foto'], 'muro/') === 0) @unlink(MURO_FOTOS . basename($p['foto']));
}

/* ---------- Fotos ---------- */

/* Guarda la foto subida y devuelve [ruta, error]. Con GD activo la vuelve a crear desde cero,
   lo que además borra datos ocultos como la ubicación */
function muro_guardar_foto(array $subida): array
{
    if ($subida['error'] === UPLOAD_ERR_NO_FILE) return ['', ''];
    if (in_array($subida['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $subida['size'] > 6 * 1024 * 1024) return ['', 'La foto pesa más de 6 MB. Prueba con una más liviana.'];
    if ($subida['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($subida['tmp_name'])) return ['', 'La foto no se subió completa. Inténtalo de nuevo.'];

    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    [$ancho, $alto, $tipo] = @getimagesize($subida['tmp_name']) ?: [0, 0, 0];
    if (!isset($tipos[$tipo]) || !$ancho) return ['', 'Sube una foto en JPG, PNG o WebP.'];
    if ($ancho * $alto > 40000000) return ['', 'La foto es demasiado grande. Prueba con una más chica.'];

    $nombre = bin2hex(random_bytes(12));
    if (function_exists('imagewebp') && $original = @imagecreatefromstring((string) file_get_contents($subida['tmp_name']))) {
        $foto = $ancho > 1400 ? imagescale($original, 1400) : $original;
        imagepalettetotruecolor($foto);
        if (imagewebp($foto, MURO_FOTOS . "$nombre.webp", 82)) return ["muro/$nombre.webp", ''];
    } elseif (move_uploaded_file($subida['tmp_name'], MURO_FOTOS . $nombre . '.' . $tipos[$tipo])) {
        return ["muro/$nombre." . $tipos[$tipo], ''];
    }

    return ['', 'No se pudo guardar la foto en el servidor.'];
}

/* ---------- Pantalla ---------- */

function hace_cuanto(int $fecha): string
{
    $s = max(0, time() - $fecha);
    if ($s < 60) return 'recién';
    foreach ([[86400, 'día', 'días'], [3600, 'hora', 'horas'], [60, 'minuto', 'minutos']] as [$largo, $uno, $varios]) {
        if ($s >= $largo) {
            $n = intdiv($s, $largo);
            return "hace $n " . ($n === 1 ? $uno : $varios);
        }
    }
}

/* El vaso del logo, lleno según los saludes */
function trago(int $saludes): string
{
    return '<span class="trago" style="--lleno: ' . min(100, round($saludes * 100 / MURO_LLENO)) . '%" aria-hidden="true"></span>';
}

function tarjeta_muro(string $id, array $p): string
{
    $lleno  = $p['saludes'] >= MURO_LLENO;
    $propia = isset($_SESSION['usuario']) && $_SESSION['usuario']['email'] === $p['autor'];
    $visible = $p['estado'] === 'publicada';
    $dado   = in_array($id, $_SESSION['saludes'], true);

    ob_start(); ?>
    <article class="post<?= $p['foto'] ? '' : ' post-texto' ?><?= $lleno ? ' post-lleno' : '' ?>" id="post-<?= $id ?>">
        <?php if ($p['foto']): ?>
            <a class="post-foto" href="images/<?= e($p['foto']) ?>" data-foto data-texto="<?= e($p['nombre'] . ': ' . $p['frase']) ?>"><?= imagen($p['foto'], 'Foto de ' . $p['nombre']) ?></a>
        <?php endif ?>
        <p class="post-frase"><?= e($p['frase']) ?></p>
        <p class="post-autor"><strong><?= e($p['nombre']) ?></strong> <span><?= hace_cuanto($p['fecha']) ?></span></p>

        <?php if ($visible): ?>
            <form class="post-pie" action="wall.php#post-<?= $id ?>" method="post">
                <?= campo_token() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="salud" name="accion" value="salud" aria-pressed="<?= $dado ? 'true' : 'false' ?>" data-salud data-meta="<?= MURO_LLENO ?>">
                    <?= trago($p['saludes']) ?> <b>¡Salud!</b> <span class="salud-numero"><?= $p['saludes'] ?></span><span class="solo-lector"> saludes</span>
                </button>
                <button type="button" class="post-accion" data-compartir="wall.php#post-<?= $id ?>" data-titulo="publicación" aria-label="Compartir publicación de <?= e($p['nombre']) ?>"><?= icono('compartir') ?></button>
                <?php if ($propia): ?>
                    <button class="post-accion" name="accion" value="borrar" data-confirmar="¿Borrar tu publicación?" aria-label="Borrar mi publicación"><?= icono('basura') ?></button>
                <?php else: ?>
                    <button class="post-accion" name="accion" value="reportar" data-confirmar="¿Reportar esta publicación para que la revisemos?" aria-label="Reportar publicación de <?= e($p['nombre']) ?>"><?= icono('bandera') ?></button>
                <?php endif ?>
            </form>
            <?php if ($lleno): ?><p class="post-sello">Vaso lleno</p><?php endif ?>
        <?php else: ?>
            <form class="post-pie" action="wall.php" method="post">
                <?= campo_token() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <p class="post-revision">En revisión, solo la ves tú</p>
                <button class="post-accion" name="accion" value="borrar" data-confirmar="¿Borrar tu publicación?" aria-label="Borrar mi publicación"><?= icono('basura') ?></button>
            </form>
        <?php endif ?>
    </article>
    <?php
    return ob_get_clean();
}

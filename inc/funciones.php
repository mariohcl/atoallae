<?php
/* Arranque del sitio: sesión, datos y funciones compartidas por todas las páginas. */

require_once __DIR__ . '/config.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

$productos = require __DIR__ . '/productos.php';

$_SESSION['token']  ??= bin2hex(random_bytes(16));
$_SESSION['carro']  ??= [];
$_SESSION['cuentas'] ??= [];
$_SESSION['pedidos'] ??= [];

/* ---------- Salida ---------- */

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function precio(int $monto): string
{
    return '$' . number_format($monto, 0, ',', '.');
}

/* Destaca la palabra atoallae dentro de un texto */
function destacar(string $texto): string
{
    return preg_replace('/atoallae/iu', '<mark class="atoallae">$0</mark>', e($texto));
}

/* Precio más bajo de una categoría, o de toda la tienda */
function precio_desde(array $productos, string $categoria = ''): string
{
    $lista = $categoria ? array_filter($productos, fn ($p) => $p['categoria'] === $categoria) : $productos;

    return precio(min(array_column($lista, 'precio')));
}

function icono(string $nombre): string
{
    return '<svg class="icono" aria-hidden="true" focusable="false"><use href="images/iconos.svg#' . $nombre . '"></use></svg>';
}

/* Imagen con ancho y alto reales, para que la página no salte al cargar */
function imagen(string $archivo, string $alt = '', string $clase = '', bool $diferida = true): string
{
    [$ancho, $alto] = getimagesize(__DIR__ . '/../images/' . $archivo) ?: [0, 0];

    return '<img src="images/' . e($archivo) . '" alt="' . e($alt) . '"'
        . ($clase ? ' class="' . e($clase) . '"' : '')
        . " width=\"$ancho\" height=\"$alto\""
        . ($diferida ? ' loading="lazy"' : ' fetchpriority="high"') . '>';
}

/* Agrega la fecha del archivo para que el navegador no use una versión vieja */
function recurso(string $archivo): string
{
    return $archivo . '?v=' . filemtime(__DIR__ . '/../' . $archivo);
}

function pagina_actual(): string
{
    return basename($_SERVER['SCRIPT_NAME']);
}

function menu_principal(): string
{
    $actual = pagina_actual() === 'single-product.php' ? 'store.php' : pagina_actual();
    $html = '';
    foreach (MENU as $archivo => $texto) {
        $marca = $archivo === $actual ? ' aria-current="page"' : '';
        $html .= "<li><a href=\"$archivo\"$marca>$texto</a></li>";
    }

    return $html;
}

/* ---------- Formularios ---------- */

function campo_token(): string
{
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

function token_valido(): bool
{
    return hash_equals($_SESSION['token'], texto_post('token'));
}

function texto_post(string $campo): string
{
    $valor = $_POST[$campo] ?? '';

    return is_string($valor) ? trim($valor) : '';
}

/* Campo con la etiqueta dentro, que sube al escribir. El error va debajo */
function campo(string $nombre, string $etiqueta, string $tipo, array $errores, string $valor = '', string $extra = '', string $id = ''): string
{
    $id = $id ?: $nombre;
    $error = $errores[$nombre] ?? '';
    $aria = $error ? " aria-invalid=\"true\" aria-describedby=\"error-$id\"" : '';
    $requerido = strpos($extra, 'data-opcional') === false ? ' required' : '';
    $control = $tipo === 'textarea'
        ? "<textarea id=\"$id\" name=\"$nombre\" placeholder=\" \"$requerido$aria $extra>" . e($valor) . '</textarea>'
        : "<input id=\"$id\" name=\"$nombre\" type=\"$tipo\" value=\"" . e($valor) . "\" placeholder=\" \"$requerido$aria $extra>";

    return "<div class=\"campo campo-$tipo\">$control<label for=\"$id\">$etiqueta</label>" . campo_error($id, $error) . '</div>';
}

function campo_lista(string $nombre, string $etiqueta, array $opciones, array $errores, string $valor = ''): string
{
    $error = $errores[$nombre] ?? '';
    $html = "<div class=\"campo campo-lista\"><select id=\"$nombre\" name=\"$nombre\" required" . ($error ? " aria-invalid=\"true\" aria-describedby=\"error-$nombre\"" : '') . '><option value="" hidden></option>';
    foreach ($opciones as $opcion) {
        $html .= '<option' . ($opcion === $valor ? ' selected' : '') . '>' . e($opcion) . '</option>';
    }

    return $html . "</select><label for=\"$nombre\">$etiqueta</label>" . campo_error($nombre, $error) . '</div>';
}

function campo_error(string $id, string $error): string
{
    return $error ? "<p class=\"campo-error\" id=\"error-$id\">" . e($error) . '</p>' : '';
}

/* Reglas que comparten contacto, cuenta y checkout */
function revisar_correo(string $email): string
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? '' : 'Escribe un correo válido, por ejemplo nombre@correo.cl.';
}

function revisar_telefono(string $telefono): string
{
    return preg_match('/^\+?[\d\s]{8,15}$/', $telefono) ? '' : 'Escribe un teléfono de al menos 8 dígitos, solo números.';
}

/* Dirección de despacho, igual en el checkout y en Mi cuenta */
function campos_direccion(array $datos, array $errores): string
{
    return campo('direccion', 'Calle y número', 'text', $errores, $datos['direccion'], 'autocomplete="address-line1" minlength="5"')
        . campo('depto', 'Depto u oficina (opcional)', 'text', $errores, $datos['depto'], 'autocomplete="address-line2" data-opcional')
        . '<div class="campos-dos">' . campo_lista('region', 'Región', REGIONES, $errores, $datos['region'])
        . campo('comuna', 'Comuna', 'text', $errores, $datos['comuna'], 'autocomplete="address-level2"') . '</div>';
}

function revisar_direccion(array $datos): array
{
    return [
        'direccion' => mb_strlen($datos['direccion']) >= 5 ? '' : 'Escribe la calle y el número.',
        'region'    => in_array($datos['region'], REGIONES, true) ? '' : 'Elige una región.',
        'comuna'    => $datos['comuna'] !== '' ? '' : 'Escribe la comuna.',
    ];
}

/* Cuenta completa de quien inició sesión: datos, teléfono y dirección guardada */
function cuenta_actual(): array
{
    return ($_SESSION['cuentas'][$_SESSION['usuario']['email'] ?? ''] ?? [])
        + ['nombre' => '', 'email' => '', 'telefono' => '', 'direccion' => '', 'depto' => '', 'region' => '', 'comuna' => ''];
}

function redirigir(string $destino): void
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function avisar(string $mensaje): void
{
    $_SESSION['aviso'] = $mensaje;
}

/* ---------- Archivos de datos ---------- */

/* Cambia un archivo JSON con bloqueo, para que dos personas a la vez no se pisen.
   $cambio recibe los datos por referencia; si devuelve false, no se guarda nada */
function json_cambiar(string $ruta, array $base, callable $cambio): bool
{
    $archivo = @fopen($ruta, 'c+');
    if (!$archivo || !flock($archivo, LOCK_EX)) return false;

    $datos = json_decode((string) stream_get_contents($archivo), true);
    $datos = is_array($datos) ? $datos : $base;
    $seguir = $cambio($datos) !== false;

    $json = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $listo = $seguir && $json !== false && ftruncate($archivo, 0) && rewind($archivo) && fwrite($archivo, $json) !== false;
    fclose($archivo);

    return $listo;
}

/* ---------- Stock ---------- */

const VENTAS_ARCHIVO = __DIR__ . '/../datos/ventas.json';

/* Unidades que quedan de un producto en una talla */
function stock(string $id, string $talla): int
{
    global $productos;
    static $ventas = null;
    $ventas ??= is_file(VENTAS_ARCHIVO) ? (json_decode((string) file_get_contents(VENTAS_ARCHIVO), true) ?: []) : [];

    return max(0, ($productos[$id]['stock'][$talla] ?? 0) - ($ventas["$id|$talla"] ?? 0));
}

function agotado(string $id): bool
{
    global $productos;

    return !array_filter($productos[$id]['tallas'], fn ($t) => stock($id, $t) > 0);
}

/* Descuenta el pedido del stock. Falla entero si algo ya no alcanza */
function descontar_stock(array $lineas): bool
{
    global $productos;

    return json_cambiar(VENTAS_ARCHIVO, [], function (&$ventas) use ($lineas, $productos) {
        foreach ($lineas as $clave => $l) {
            $ventas[$clave] = ($ventas[$clave] ?? 0) + $l['cantidad'];
            if ($ventas[$clave] > ($productos[$l['id']]['stock'][$l['talla']] ?? 0)) return false;
        }
    });
}

/* Baja o saca del carro lo que ya no tiene stock y avisa qué cambió */
function ajustar_carro(): string
{
    global $productos;
    $cambios = [];
    foreach ($_SESSION['carro'] as $clave => $cantidad) {
        [$id, $talla] = explode('|', $clave, 2);
        $hay = isset($productos[$id]) ? stock($id, $talla) : 0;
        if ($cantidad <= $hay) continue;
        if ($hay) $_SESSION['carro'][$clave] = $hay;
        else unset($_SESSION['carro'][$clave]);
        if (isset($productos[$id])) $cambios[] = $productos[$id]['nombre'] . ($hay ? ": solo quedan $hay" : ' se agotó');
    }

    return $cambios ? 'Actualizamos tu carro. ' . implode('. ', $cambios) . '.' : '';
}

/* ---------- Información de compra ---------- */

function datos_compra(): string
{
    $pagos = implode(' o ', array_map(fn ($m) => $m[0] === 'Webpay' ? $m[0] : mb_strtolower($m[0]), MEDIOS_PAGO));
    $datos = [
        ['camion', 'Despacho a domicilio', precio(COSTO_DESPACHO) . ', ' . PLAZO_DESPACHO, 'despacho'],
        ['retiro', 'Retiro en tienda', 'Gratis', 'despacho'],
        ['cambio', 'Cambio de talla', 'Hasta ' . DIAS_CAMBIO . ' días', 'cambios'],
        ['tarjeta', 'Pago', $pagos, 'despacho'],
    ];
    $html = '';
    foreach ($datos as [$ico, $nombre, $detalle, $ver]) {
        $html .= "<li><a href=\"help.php?ver=$ver\">" . icono($ico) . "<span><b>$nombre</b> $detalle</span></a></li>";
    }

    return "<ul class=\"tienda-datos\">$html</ul>";
}

function tabla_tallas(string $categoria): string
{
    if (!isset(MEDIDAS[$categoria])) return '<p>Talla única: ' . MEDIDA_JOCKEY . '.</p>';
    $filas = '';
    foreach (MEDIDAS[$categoria] as $talla => [$ancho, $largo]) $filas .= "<tr><th scope=\"row\">$talla</th><td>$ancho cm</td><td>$largo cm</td></tr>";

    return '<table class="tabla-tallas"><caption>' . CATEGORIAS[$categoria] . "</caption><thead><tr><th scope=\"col\">Talla</th><th scope=\"col\">Ancho</th><th scope=\"col\">Largo</th></tr></thead><tbody>$filas</tbody></table>";
}

/* ---------- Carro ---------- */

/* El carro se guarda como ['producto|talla' => cantidad] */
function lineas_carro(array $productos): array
{
    $lineas = [];
    foreach ($_SESSION['carro'] as $clave => $cantidad) {
        [$id, $talla] = explode('|', $clave, 2);
        if (isset($productos[$id])) {
            $lineas[$clave] = ['id' => $id, 'talla' => $talla, 'cantidad' => $cantidad, 'subtotal' => $cantidad * $productos[$id]['precio']] + $productos[$id];
        }
    }

    return $lineas;
}

function total_unidades(): int
{
    return array_sum($_SESSION['carro']);
}

const MAXIMO_POR_PRODUCTO = 10;

/* Selector de cantidad con botones − y + */
function cantidad(string $id, int $valor, string $etiqueta, int $tope = MAXIMO_POR_PRODUCTO): string
{
    return "<div class=\"cantidad\" data-cantidad><button type=\"button\" data-paso=\"-1\" aria-label=\"Quitar uno\">" . icono('menos') . '</button>'
        . "<input id=\"$id\" type=\"number\" name=\"cantidad\" value=\"$valor\" min=\"1\" max=\"" . min($tope, MAXIMO_POR_PRODUCTO) . '" aria-label="' . e($etiqueta) . '">'
        . '<button type="button" data-paso="1" aria-label="Agregar uno">' . icono('mas') . '</button></div>';
}

function subtotal_carro(array $lineas): int
{
    return array_sum(array_column($lineas, 'subtotal'));
}

function pasos_compra(int $actual): string
{
    $html = '';
    foreach (['Carro', 'Datos y pago', 'Confirmación'] as $i => $paso) {
        $n = $i + 1;
        $html .= '<li' . ($n === $actual ? ' aria-current="step"' : '') . ($n < $actual ? ' class="hecho"' : '') . '><span>' . ($n < $actual ? icono('listo') : $n) . "</span>$paso</li>";
    }

    return "<ol class=\"pasos\" aria-label=\"Pasos de la compra\">$html</ol>";
}

/* Lista corta de productos para el checkout, el pedido y la cuenta */
function lista_corta(array $lineas): string
{
    $html = '';
    foreach ($lineas as $l) {
        $html .= '<li>' . imagen($l['imagenes'][0]) . '<div><strong>' . e($l['nombre']) . "</strong><p>Talla {$l['talla']}, cantidad {$l['cantidad']}</p></div><span>" . precio($l['subtotal']) . '</span></li>';
    }

    return "<ul class=\"lista-corta\">$html</ul>";
}

/* ---------- Tarjeta de producto (home, tienda y relacionados) ---------- */

/* Etiqueta de descuento, si el producto tiene precio "antes" */
function descuento(array $p): string
{
    return empty($p['antes']) ? '' : '<p class="oferta"><span class="solo-lector">Descuento de </span>-' . round(100 - $p['precio'] * 100 / $p['antes']) . '%</p>';
}

function precio_producto(array $p): string
{
    $antes = empty($p['antes']) ? '' : ' <del><span class="solo-lector">Antes </span>' . precio($p['antes']) . '</del>';

    return precio($p['precio']) . $antes;
}

/* Todas las tarjetas tienen las mismas tres acciones: ver, compartir y agregar.
   Si hay varias tallas, el carro las muestra sobre la foto. $grande es la versión de la home */
function tarjeta_producto(string $id, array $p, bool $grande = false): string
{
    $url = 'single-product.php?id=' . $id;
    $nombre = e($p['nombre']);
    $unica = count($p['tallas']) === 1;

    ob_start(); ?>
    <article class="producto<?= $grande ? ' producto-grande' : '' ?>">
        <form class="producto-marco" action="cart.php" method="post" data-agregar>
            <?= campo_token() ?>
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="id" value="<?= $id ?>">
            <a class="producto-foto" href="<?= $url ?>" tabindex="-1" aria-hidden="true"><?= imagen($p['imagenes'][0]) ?></a>
            <?php if (agotado($id)): ?>
                <p class="agotado">Agotado</p>
            <?php elseif (!empty($p['destacado'])): ?>
                <p class="destacado"><img src="images/Logo-atoallae-int.svg" alt="" width="26" height="27"> Destacado</p>
            <?php endif ?>
            <?= descuento($p) ?>

            <div class="producto-acciones">
                <a href="<?= $url ?>" aria-label="Ver más información de <?= $nombre ?>" data-nombre="Ver más"><?= icono('lupa') ?></a>
                <button type="button" data-compartir="<?= $url ?>" data-titulo="<?= $nombre ?>" aria-label="Compartir <?= $nombre ?>" data-nombre="Compartir"><?= icono('compartir') ?></button>
                <?php if ($unica): ?>
                    <button class="accion-carro"<?= agotado($id) ? ' disabled' : '' ?> name="talla" value="<?= e($p['tallas'][0]) ?>" aria-label="Agregar <?= $nombre ?> al carro" data-nombre="Agregar"><?= icono('carro') ?></button>
                <?php else: ?>
                    <button class="accion-carro"<?= agotado($id) ? ' disabled' : '' ?> type="button" data-tallas aria-expanded="false" aria-controls="tallas-<?= $id ?>" aria-label="Agregar <?= $nombre ?> al carro" data-nombre="Agregar"><?= icono('carro') ?></button>
                <?php endif ?>
            </div>

            <?php if (!$unica): ?>
                <fieldset class="producto-tallas" id="tallas-<?= $id ?>">
                    <legend>Elige tu talla</legend>
                    <?php foreach ($p['tallas'] as $talla): ?>
                        <button name="talla" value="<?= $talla ?>"<?= stock($id, $talla) ? '' : ' disabled title="Agotada"' ?> aria-label="Agregar <?= $nombre ?>, talla <?= $talla ?>"><?= $talla ?></button>
                    <?php endforeach ?>
                </fieldset>
            <?php endif ?>
        </form>
        <div class="producto-datos">
            <h3><a href="<?= $url ?>"><?= $nombre ?></a></h3>
            <p class="producto-precio"><?= precio_producto($p) ?></p>
            <p class="producto-resumen"><?= e($p['resumen']) ?></p>
        </div>
    </article>
    <?php
    return ob_get_clean();
}

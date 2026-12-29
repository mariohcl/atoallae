<?php
require_once __DIR__ . '/inc/funciones.php';

/* Ayuda y condiciones. Los montos y plazos salen de inc/config.php */
$ver = is_string($_GET['ver'] ?? null) && isset(AYUDA[$_GET['ver']]) ? $_GET['ver'] : 'tallas';
$correo = '<a class="enlace" href="mailto:' . CORREO_TIENDA . '">' . CORREO_TIENDA . '</a>';

$titulo = AYUDA[$ver] . ' | Atoallae';
$descripcion = [
    'tallas'     => 'Medidas en centímetros de las poleras, polerones y jockeys Atoallae, y cómo elegir tu talla.',
    'despacho'   => 'Cuánto cuesta y cuánto demora el despacho de Atoallae, retiro en tienda y medios de pago.',
    'cambios'    => 'Cómo cambiar una talla, devolver una compra o usar la garantía en Atoallae.',
    'terminos'   => 'Condiciones de compra en Atoallae y reglas para publicar en el muro.',
    'privacidad' => 'Qué datos guarda Atoallae, para qué los usa y cómo pedir que se corrijan o borren.',
][$ver];
$canonica = 'help.php?ver=' . $ver;

include 'header.php';
?>

<div class="contenedor pagina-simple" id="ayuda">
    <h1 class="carro-titulo"><?= AYUDA[$ver] ?></h1>
    <div class="ayuda">
        <nav aria-label="Ayuda">
            <?php foreach (AYUDA as $clave => $nombre): ?>
                <a id="ayuda-<?= $clave ?>" href="help.php?ver=<?= $clave ?>" data-parcial="ayuda"<?= $clave === $ver ? ' aria-current="page"' : '' ?>><?= $nombre ?></a>
            <?php endforeach ?>
        </nav>

        <div class="ayuda-texto">
        <?php if ($ver === 'tallas'): ?>
            <p>Toma una polera o un polerón que te quede bien, estíralo sobre la mesa y mide el ancho de axila a axila y el largo desde el hombro. Compara con la tabla.</p>
            <div class="ayuda-medidas">
                <svg viewBox="0 0 220 220" role="img" aria-label="Polera con las medidas de ancho y largo marcadas">
                    <path d="M75 28 28 52l16 42 20-8v106h92V86l20 8 16-42-47-24c-8 16-62 16-70 0Z" fill="#2b2b2b" stroke="#fff" stroke-width="3" stroke-linejoin="round"/>
                    <g stroke="#ffe141" stroke-width="3" stroke-linecap="round"><path d="M70 98h80M76 92l-6 6 6 6M144 92l6 6-6 6"/><path d="M136 50v136M130 56l6-6 6 6M130 180l6 6 6-6"/></g>
                    <g fill="#ffe141" font-size="13" font-weight="600" font-family="Poppins, sans-serif"><text x="78" y="118">Ancho</text><text x="92" y="172">Largo</text></g>
                </svg>
                <?= tabla_tallas('poleras') . tabla_tallas('polerones') ?>
            </div>
            <h2>Jockeys</h2>
            <?= tabla_tallas('jockeys') ?>
            <h2>¿Entre dos tallas?</h2>
            <p>Elige la más grande. Y si no te quedó, la cambias: tienes <?= DIAS_CAMBIO ?> días.</p>
            <p class="ayuda-nota">Medidas de ejemplo del prototipo.</p>

        <?php elseif ($ver === 'despacho'): ?>
            <h2>Despacho a domicilio</h2>
            <p>Cuesta <?= precio(COSTO_DESPACHO) ?> por pedido, lleves lo que lleves, y demora <?= PLAZO_DESPACHO ?> desde que se confirma el pago.</p>
            <h2>Retiro en tienda</h2>
            <p>Es gratis. Cuando tu pedido esté listo te escribimos con la dirección y el horario. Lleva tu número de pedido.</p>
            <h2>Medios de pago</h2>
            <ul>
                <?php foreach (MEDIOS_PAGO as [$nombre, $nota]): ?><li><strong><?= $nombre ?>.</strong> <?= $nota ?>.</li><?php endforeach ?>
            </ul>
            <h2>¿No llegó?</h2>
            <p>Escribe a <?= $correo ?> con tu número de pedido y lo rastreamos.</p>
            <p class="ayuda-nota">Costo y plazo de ejemplo del prototipo. El pago todavía no está conectado.</p>

        <?php elseif ($ver === 'cambios'): ?>
            <h2>No te quedó la talla</h2>
            <p>Tienes <?= DIAS_CAMBIO ?> días desde que lo recibes para cambiarla por otra, si queda stock. Que esté sin uso.</p>
            <h2>Te arrepentiste</h2>
            <p>Si compraste por internet, tienes <?= DIAS_RETRACTO ?> días desde que lo recibes para devolverlo y recuperar tu plata, sin dar explicaciones. Es tu derecho a retracto. Devuélvelo sin uso y en buen estado.</p>
            <h2>Salió fallado</h2>
            <p>Tienes <?= MESES_GARANTIA ?> meses desde que lo recibes. Tú eliges: te lo cambiamos, lo reparamos gratis o te devolvemos la plata. Vale también para lo que compraste en oferta, no necesitas el envase original y el envío corre por nuestra cuenta.</p>
            <h2>Cómo pedirlo</h2>
            <ol>
                <li>Escribe a <?= $correo ?> con tu número de pedido.</li>
                <li>Cuéntanos qué pasó. Si salió fallado, manda una foto.</li>
                <li>Te respondemos con los pasos para enviarlo o traerlo.</li>
            </ol>
            <p>Si no quedas conforme con la solución, puedes reclamar en <a class="enlace" href="https://www.sernac.cl/" target="_blank" rel="noopener">SERNAC</a>.</p>

        <?php elseif ($ver === 'terminos'): ?>
            <h2>Quién vende</h2>
            <p>Atoallae es operado por <?= e(EMPRESA) ?>. Contacto: <?= $correo ?>.</p>
            <h2>Precios y stock</h2>
            <p>Los precios están en pesos chilenos con IVA incluido. El despacho se suma antes de pagar. Las tallas que ves disponibles tienen stock, y se reservan al confirmar el pedido.</p>
            <h2>Tu compra</h2>
            <p>Al confirmar te enviamos un correo con el detalle del pedido y estas condiciones. Los plazos de entrega están en <a class="enlace" href="help.php?ver=despacho">Despacho y retiro</a>, y los de devolución en <a class="enlace" href="help.php?ver=cambios">Cambios y devoluciones</a>.</p>
            <h2 id="reglas-muro">Reglas del muro</h2>
            <p>Todo se revisa antes de publicarse. No subimos:</p>
            <ul>
                <li>Fotos de gente que no dio permiso.</li>
                <li>Menores de edad con alcohol o en situaciones que los expongan.</li>
                <li>Gente en mal estado, humillaciones, insultos o amenazas.</li>
                <li>Contenido sexual, drogas, ventas o publicidad.</li>
                <li>Teléfonos, direcciones o datos de otras personas.</li>
            </ul>
            <p>Lo que publicas sigue siendo tuyo. Nos autorizas a mostrarlo en el muro y en la portada, y puedes borrarlo cuando quieras. Para usarlo en otra cosa, te preguntamos antes.</p>
            <p class="ayuda-nota">Texto base del prototipo. Conviene que lo revise un abogado antes de vender.</p>

        <?php else: ?>
            <h2>Qué guardamos</h2>
            <ul>
                <li><strong>Al comprar:</strong> nombre, correo, teléfono, dirección y lo que pediste.</li>
                <li><strong>Al crear una cuenta:</strong> nombre de perfil, correo y contraseña cifrada.</li>
                <li><strong>En el muro:</strong> tu nombre de perfil, la frase, la foto y la fecha. Tu correo no se muestra.</li>
            </ul>
            <p>Los datos de tu tarjeta los recibe el medio de pago. Nosotros no los vemos ni los guardamos.</p>
            <h2>Para qué</h2>
            <p>Para entregar tu pedido, responder tus consultas y mostrar lo que publicas. No vendemos tus datos ni te mandamos publicidad sin que la pidas. Solo compartimos con el transporte lo que necesita para llegar a tu casa.</p>
            <h2>Cookies</h2>
            <p>Usamos una sola, para recordar tu carro y tu sesión. No hay cookies de publicidad ni de seguimiento.</p>
            <h2>Tus derechos</h2>
            <p>Puedes pedir una copia de tus datos, corregirlos, borrarlos u oponerte a que los usemos. Tu nombre, correo y dirección los cambias en <a class="enlace" href="account.php?ver=datos">Mi cuenta</a>. Para lo demás, escribe a <a class="enlace" href="mailto:<?= CORREO_INFO ?>"><?= CORREO_INFO ?></a>.</p>
            <p>Responsable: <?= e(EMPRESA) ?>.</p>
            <p class="ayuda-nota">Texto base del prototipo. Conviene que lo revise un abogado antes de vender.</p>
        <?php endif ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

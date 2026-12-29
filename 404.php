<?php
require_once __DIR__ . '/inc/funciones.php';

http_response_code(404);
$titulo = 'Página no encontrada | Atoallae';
$indexar = false;

/* La dirección mala puede tener carpetas (/algo/otra-cosa): así el CSS y las fotos cargan igual */
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';

include 'header.php';
?>

<div class="contenedor pagina-simple perdido">
    <section class="llamado">
        <p class="perdido-numero" aria-hidden="true">4<img src="images/logo-atoallae-instagram.svg" alt="" width="376" height="376">4</p>
        <h1>Aquí no hay nada</h1>
        <p>El enlace está malo o esta página ya no existe.</p>
        <div class="botones">
            <a class="boton" href="store.php">Ver la tienda</a>
            <a class="boton boton-linea" href="index.php">Ir al inicio</a>
        </div>
    </section>

    <section>
        <h2>Esto sí existe</h2>
        <div class="grilla-productos grilla-cuatro">
            <?php foreach (array_slice($productos, 0, 4, true) as $id => $p) echo tarjeta_producto($id, $p) ?>
        </div>
    </section>
</div>

<?php include 'footer.php' ?>

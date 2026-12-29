</main>

<footer class="main-footer">
    <div class="main-footer-center">

        <div class="footer-marca">
            <a href="index.php"><img src="images/Logo-atoallae.svg" alt="Atoallae, ir al inicio" width="262" height="103" loading="lazy"></a>
            <ul class="footer-redes">
                <li><a href="<?= SITIO_INSTAGRAM ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icono('instagram') ?></a></li>
                <li><a href="<?= SITIO_FACEBOOK ?>" target="_blank" rel="noopener" aria-label="Facebook"><?= icono('facebook') ?></a></li>
            </ul>
        </div>

        <nav aria-labelledby="footer-sitio">
            <h2 id="footer-sitio">Sitio</h2>
            <ul>
                <?= menu_principal() ?>
                <li><a href="<?= isset($_SESSION['usuario']) ? 'account.php' : 'login.php' ?>">Mi cuenta</a></li>
                <li><a href="cart.php">Carro de compras</a></li>
            </ul>
        </nav>

        <nav aria-labelledby="footer-tienda">
            <h2 id="footer-tienda">Tienda</h2>
            <ul>
                <?php foreach (CATEGORIAS as $clave => $nombre): ?>
                    <li><a href="store.php?categoria=<?= $clave ?>"><?= $nombre ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>

        <nav aria-labelledby="footer-ayuda">
            <h2 id="footer-ayuda">Ayuda</h2>
            <ul>
                <?php foreach (AYUDA as $clave => $nombre): ?>
                    <li><a href="help.php?ver=<?= $clave ?>"><?= $nombre ?></a></li>
                <?php endforeach ?>
            </ul>
        </nav>

        <div class="footer-correos">
            <h2>Escríbenos</h2>
            <ul>
                <li>Preguntas <a href="mailto:<?= CORREO_INFO ?>"><?= CORREO_INFO ?></a></li>
                <li>Tienda <a href="mailto:<?= CORREO_TIENDA ?>"><?= CORREO_TIENDA ?></a></li>
                <li>Ideas y colaboraciones <a href="mailto:<?= CORREO_TRABAJO ?>"><?= CORREO_TRABAJO ?></a></li>
            </ul>
        </div>

        <div class="footer-alcohol">
            <p><strong>Atoallae es darlo todo, no tomárselo todo.</strong></p>
            <p>El consumo de alcohol es perjudicial para la salud. Si tomaste, no manejes. Si eres menor de 18, no tomes. ¿Necesitas ayuda, tú o alguien cercano? Llama gratis al <a href="tel:1412">1412</a> de SENDA, a cualquier hora.</p>
        </div>

        <div class="footer-legal">
            <p>© <?= date('Y') ?> ATOALLAE. Todos los derechos reservados.</p>
            <details>
                <summary>Aviso legal</summary>
                <p>El contenido de este sitio web, incluyendo textos, imágenes, gráficos y otros elementos, está protegido por leyes de derechos de autor y otras leyes de propiedad intelectual. Queda estrictamente prohibida la reproducción, distribución, modificación o cualquier otro uso no autorizado de dicho contenido sin el consentimiento previo por escrito del titular de los derechos. Todas las marcas comerciales, nombres comerciales y logotipos utilizados en este sitio son propiedad de sus respectivos dueños. Nos reservamos el derecho de ejercer todas las acciones legales disponibles en caso de infracción de nuestros derechos de propiedad intelectual.</p>
            </details>
        </div>

    </div>
</footer>

<button class="subir" type="button" aria-label="Volver arriba">
    <svg class="subir-aro" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24.5" pathLength="1"/><circle cx="26" cy="26" r="24.5" pathLength="1"/></svg>
    <?= icono('abajo') ?>
</button>

</body>
</html>

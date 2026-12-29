# Atoallae

Sitio de la marca Atoallae: tienda de poleras, polerones y jockeys, y un muro donde la gente sube fotos y frases. Prototipo en PHP, sin frameworks ni base de datos.

**Demo:** https://mariohcl.github.io/atoallae/

## Qué tiene

- Tienda con filtros, stock por talla, guía de tallas, carro y checkout.
- Cuentas con pedidos y datos editables.
- El muro: publicaciones con foto, "¡Salud!" en vez de likes, reportes y panel de revisión.
- Páginas de ayuda: despacho, cambios, términos y privacidad.

Es un prototipo: el pago y los correos no están conectados, y el stock, las medidas y los plazos son de ejemplo.

## Correrlo

Necesita PHP 7.4 o superior, con `mbstring` (y `gd` para las fotos del muro).

- **XAMPP:** copia la carpeta en `htdocs` y abre `http://localhost/atoallae/`.
- **Sin XAMPP:** `php -S localhost:8000` dentro de la carpeta.

El servidor tiene que poder escribir en `datos/` y en `images/muro/`.

## Dónde está cada cosa

| Carpeta o archivo | Qué hay |
| --- | --- |
| `inc/config.php` | Correos, precios de despacho, plazos y textos generales |
| `inc/productos.php` | Productos, precios y stock |
| `css/style.scss`, `css/parciales/` | Estilos (el sitio carga `css/style.min.css`) |
| `js/main.js` | JavaScript, sin librerías |
| `wall-admin.php` | Revisión del muro. Cambia `MURO_CLAVE` antes de publicar |
| `demo/` | Lo que arma la versión de GitHub Pages |

Para compilar los estilos:

```
sass css/style.scss css/style.css --no-source-map
sass css/style.scss css/style.min.css --no-source-map --style=compressed
```

## La demo

GitHub Pages no ejecuta PHP, así que la demo lo corre dentro del navegador con [PHP WebAssembly](https://github.com/WordPress/wordpress-playground). Cada visitante tiene su propia copia: lo que compra o publica queda solo en su navegador.

Para actualizarla:

```
cd demo
npm install
npm run construir
```

El resultado queda en `demo/salida/` y va en la rama `gh-pages`.

# Guía Viajero — sitio para WordPress

Implementación inicial de una guía turística del Quindío. El tema presenta la portada, el directorio filtrable y las fichas públicas; el plugin añade el tipo de contenido de lugares, sus campos y un panel dentro de WordPress.

## Requisitos

- WordPress 6.0 o posterior.
- PHP 8.0 o posterior.

## Instalación

1. Instala y configura una instancia de WordPress.
2. Copia `guia-viajero-theme` a `wp-content/themes/`.
3. Copia `guia-viajero-destinos` a `wp-content/plugins/`.
4. En **Plugins**, activa **Guía Viajero - Destinos del Quindío**.
5. En **Apariencia → Temas**, activa **Guía Viajero Quindío**.
6. El tema usa `front-page.php` para presentar la portada. Al activarlo, si WordPress apunta a una página de inicio que no existe o no está publicada, cambia la portada a las últimas entradas para evitar un error 404.
7. En **Ajustes → Enlaces permanentes**, guarda la estructura de enlaces para habilitar las rutas del directorio.
8. En el menú **Guía Viajero** del panel, crea un lugar. Añade título, descripción, extracto, foto destacada, municipio, experiencia y datos para planear la visita; después publícalo.

Al activar el plugin se crean términos iniciales para los 12 municipios y algunas experiencias. No se crean fichas de lugares ni contenido de ejemplo. Las cuentas y permisos son los de WordPress; los cambios requieren un usuario con permisos para editar contenido.

## Publicación

Estos archivos son el código fuente local. No incluyen WordPress, credenciales ni configuración de servidor. Instálalos primero en una copia de pruebas de WordPress, valida el sitio y luego despliega tema y plugin mediante el proceso habitual del hosting.

# Guía Viajero — sitio para WordPress

Directorio digital de establecimientos del Quindío. Dos componentes con responsabilidades separadas:

- **`guia-viajero/`** (plugin «Guía Viajero»): datos y administración. Tipo de contenido `establecimiento`, municipios, categorías y tipos de servicio, campos de contacto, horarios, redes, menú y catálogo, portada y configuración general, buscador, SEO (metadatos, datos estructurados, sitemap, redirecciones) y comandos WP-CLI. Ver `guia-viajero/README.md`.
- **`guia-viajero-theme/`** (tema 3.x): identidad visual, encabezado, pie, portada y plantillas generales. Las tarjetas, la ficha y el directorio los dibuja el plugin.

`guia-viajero-directorio/` es la versión anterior del plugin de datos; queda solo como respaldo de reversión (el plugin nuevo la reemplaza al activarse).

## Requisitos

- WordPress 6.4 o posterior.
- PHP 8.0 o posterior.

## Instalación

1. Copia `guia-viajero` a `wp-content/plugins/` y actívalo.
2. Copia `guia-viajero-theme` a `wp-content/themes/` y actívalo.
3. Administra todo desde el menú **Guía Viajero** del panel.

Estos archivos no incluyen WordPress, credenciales ni configuración de servidor.

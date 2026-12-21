# Guía Viajero (plugin)

Administración del directorio de Guía Viajero. Reemplaza a «Guía Viajero - Directorio de establecimientos» (`guia-viajero-directorio`) con los **mismos datos**: tipo de contenido `establecimiento`, taxonomías `categoria_establecimiento` y `municipio`, metadatos `_gvd_*`. No hay migración de datos de fichas.

## Relevo del plugin anterior

* Al activar este plugin, el anterior se desactiva en el mismo paso. Ningún dato se toca.
* Si el anterior sigue activo, este queda en espera y avisa en el escritorio.
* Reversión: desactivar «Guía Viajero» y activar «Guía Viajero - Directorio de establecimientos». Los ajustes antiguos (`gvd_settings`) no se borran.
* El tema y las plantillas actuales siguen funcionando: las funciones `gvd_*` existen como alias.

## Estructura

```
guia-viajero.php        Cabecera, autoload, relevo
src/functions.php       API pública gv_* y alias gvd_*
src/Plugin.php          Contenedor de módulos
src/Content/            Tipo de contenido, taxonomías, campos de términos, destacados
src/Fields/             Definición, validación y formulario con pestañas de la ficha
src/Data/               Datos normalizados de una ficha y horarios
src/Search/             Buscador y filtros (?buscar=&mun=&cat=&tipo=), facetas en caché
src/Frontend/           Plantillas (sobrescribibles desde el tema en guia-viajero/), recursos
src/Seo/                Título, descripción, canónica, noindex de filtros, OG, JSON-LD, sitemap, 301
src/Meta/               Meta Pixel y API de Conversiones (apagado por defecto)
src/Admin/              Menú, panel, listado, Portada, Configuración, Meta
src/Cli/                Comandos WP-CLI
src/Upgrade/            Activación, permisos, traslado de ajustes
templates/, assets/     Vista actual del directorio (se rediseña en la Fase 5)
```

## Permisos

Capacidades propias (`edit_establecimientos`, `publish_establecimientos`, `manage_gv_terms`…) para administrador y editor, y el rol **Gestor del directorio**, que solo administra fichas, municipios y categorías. Portada, Configuración y Meta exigen `manage_gv_settings` (solo administradores).

## WP-CLI

```
wp guia-viajero stats
wp guia-viajero snapshot ~/huella-antes.json      # antes de cualquier cambio
wp guia-viajero verify ~/huella-antes.json        # después: confirma que nada se perdió
wp guia-viajero import archivo.json --lote=x --modo=stage|publish|rollback [--dry-run]
wp guia-viajero asignar-tipos --dry-run           # tipo de servicio desde la descripción
wp guia-viajero migrar-destinos --dry-run         # destinos → fichas, con 301 (reversible: --rollback)
```

## Opciones

`gv_settings` (Configuración), `gv_home` (Portada), `gv_meta` (Meta, sin autoload), `gv_redirects` (mapa 301), `gv_version`.

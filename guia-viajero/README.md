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
```

## Opciones

`gv_settings` (Configuración), `gv_home` (Portada), `gv_meta` (Meta, sin autoload), `gv_redirects` (mapa 301), `gv_version`.

## Acceso y registro de dueños de negocios (1.1.0)

- **Pantalla de acceso** (`wp-login.php`): diseño de marca en dos columnas (una en móvil). Entrar, recuperar y cambiar contraseña usan los formularios de WordPress; el registro (`?action=register`) es propio: nombre, correo, contraseña y consentimiento de datos (Ley 1581). Antispam: campo trampa, tiempo mínimo firmado (HMAC), máximo 5 cuentas por IP y hora; se conservan los ganchos `register_form`, `register_post` y `registration_errors` para plugins de captcha.
- **Rol `gv_propietario`** («Propietario de negocio»): solo `read`. No entra al escritorio (se le lleva a «Mi negocio»), sin barra de administración; puede usar su perfil para cambiar contraseña.
- **«Mi negocio»** (`/mi-negocio/`, noindex, sin caché): estado de sus solicitudes y formulario para enviar un negocio. Se guarda como establecimiento **pendiente** con el dueño como autor (`_gvd_origen = propietario`, `_gv_submitted_by_owner`, `_gv_claim_url` si dice que ya aparece). Aviso por correo al gestor y al dueño cuando se publica. Límite de pendientes por cuenta configurable.
- **Google** (OpenID Connect): `wp-login.php?action=gv_google` inicia y recibe la respuesta. PKCE S256, `nonce`, `state` de un solo uso en transitorio (10 min) atado al navegador con cookie HttpOnly SameSite=Lax; se valida `iss`, `aud`, `exp`, `nonce` del id_token obtenido por canal servidor-a-servidor. Cuentas existentes se enlazan por `sub` (`_gv_google_sub`) o por correo verificado, **salvo cuentas con permisos de edición**, que deben conectarlo desde su perfil.
- **Facebook**: implementado (Graph API `v26.0`, `appsecret_proof`) pero apagado hasta tener App ID y clave. Su correo no se considera verificado: nunca abre una cuenta existente por coincidir el correo.
- **Ajustes**: Guía Viajero → Acceso y registro (opción `gv_auth`, sin autocarga; secretos de solo escritura). La casilla «Registro público» es el ajuste de WordPress `users_can_register`.
- Si «Enlace para registrar establecimientos» está vacío y el registro está abierto, los botones «Registra tu establecimiento» del tema llevan al registro (o a «Mi negocio» con sesión).

## Verificación antibots (1.2.0)

- `Auth\Captcha`: Google reCAPTCHA v2 (casilla) o Cloudflare Turnstile en Entrar, Registro y Recuperar contraseña (cada uno se activa aparte). Apagado hasta elegir proveedor y pegar ambas claves.
- Validación en el servidor (`siteverify`) con IP y dominio; token de un solo uso por petición. No afecta el acceso con Google/Facebook, XML-RPC ni REST.
- Contra quedarse fuera: si la clave secreta es inválida o el proveedor no responde, Entrar deja pasar y aparece un aviso en el escritorio (Registro y Recuperar sí se rechazan). Emergencia: `define( 'GV_DISABLE_CAPTCHA', true );` en `wp-config.php`. «Entrar» viene desmarcado por defecto.

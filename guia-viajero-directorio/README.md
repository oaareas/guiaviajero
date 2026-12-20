# Guía Viajero - Directorio de establecimientos

Plugin de WordPress para publicar tarjetas de presentación digitales de establecimientos (concepto C «Premium + interactiva», ver `prototipos/directorio/`).

## Qué agrega

- Tipo de contenido **Establecimiento** (`establecimiento`), con archivo en `/directorio/` y fichas en `/directorio/<nombre>/`.
- Taxonomías **Categoría** (`categoria_establecimiento`) y **Municipio** (`municipio`, compartida con el plugin de destinos; si no está activo, se registra aquí). Al activar se crean los 12 municipios y categorías iniciales.
- Caja «Tarjeta de presentación» en el editor: WhatsApp, teléfonos, correo, dirección, enlace de Maps, indicaciones, Facebook, Instagram, Telegram, TikTok, LinkedIn, X, YouTube, sitio web, carta, catálogo, reservas, servicios adicionales, horario por día, medios de pago, recomendaciones, otros datos e imagen para compartir. El logotipo es la imagen destacada; el extracto es la descripción corta de la tarjeta.
- Plantillas de **tarjeta**, **ficha** y **archivo** (buscador por nombre, filtros por municipio y categoría sin recargar, «Cargar más» y paginación de respaldo). Un campo vacío nunca se muestra. Un tema puede reemplazarlas con `single-establecimiento.php`, `archive-establecimiento.php` o `guia-viajero-directorio/card.php`.
- **Open Graph**, tarjeta de X y datos estructurados `LocalBusiness`. Si hay un plugin de SEO activo, no se duplican las etiquetas.
- **Meta**: en *Ajustes → Directorio y Meta* se configura el ID del píxel, el token de la API de Conversiones y un código de prueba. Eventos: `PageView`, `ViewContent`, `Contact` (WhatsApp, Llamar, correo), `FindLocation` (Cómo llegar), `Schedule` (Reservas), `Search`, y los personalizados `Share`, `ViewSocial` y `ViewService`. Cada evento se envía desde el navegador y desde el servidor con el mismo ID para que Meta elimine el duplicado. Los IDs se crean en el navegador para que la caché de páginas no los repita.

## Instalación (primero en una copia de pruebas)

1. Copia `guia-viajero-directorio` a `wp-content/plugins/` y actívalo.
2. Guarda *Ajustes → Enlaces permanentes* para habilitar `/directorio/`.
3. Añade el enlace «Directorio» al menú principal en *Apariencia → Menús*.
4. Para Meta: verifica el dominio en el Business Manager, crea el píxel, genera el token de la API de Conversiones y pégalos en *Ajustes → Directorio y Meta*. Activa la medición solo con el aviso de privacidad (Ley 1581 de 2012) y, si usas un plugin de cookies, conecta su consentimiento con el filtro `gvd_tracking_allowed`.

## Filtros para desarrolladores

- `gvd_tracking_allowed` (bool): permite o bloquea la medición (consentimiento).
- `gvd_pixel_everywhere` (bool): carga el Pixel en todo el sitio y no solo en el directorio.
- `gvd_client_ip` (string): IP del visitante detrás de un proxy de confianza.
- `gvd_graph_version` (string): versión de la Graph API (por defecto `v26.0`).
- `gvd_output_open_graph` (bool): fuerza o desactiva las etiquetas Open Graph del plugin.

## Pendiente

- Imagen para compartir generada automáticamente con el estilo de la tarjeta (hoy: imagen propia, imagen por defecto o logotipo).
- Feed de catálogo para anuncios dinámicos de Meta.
- Importación masiva de establecimientos.

# Análisis del wireframe y modelo de contenido

Fuente: `Bike_Broker_wireframe.zip`, versión del prototipo entregado. Se revisaron sus vistas, datos de ofertas, regiones, guías, calculadora, formularios y comportamiento de favoritos/comparación. La imagen inicial aportaba Cobertura; el prototipo funcional extendía ese diseño al resto del sitio.

## Qué necesita estructura propia

| Parte del wireframe | Decisión | Motivo y datos |
| --- | --- | --- |
| Cards, catálogo y ficha de bici | CPT `bb_offer` + ACF | Cada publicación tiene identidad, URL, precio, disponibilidad, ficha y revisión. Se puede consultar, filtrar y reutilizar. |
| Filtros por tipo, marca, ciudad y plataforma | Taxonomías | Relaciones compartidas, con términos consistentes y consultas nativas. Una oferta tiene un valor por clasificación. |
| Cobertura, mapa y landings de zonas | Taxonomía `bb_location` + ACF de términos | La misma ubicación clasifica ofertas, crea la landing y aporta datos de cobertura; no necesita un CPT duplicado. Jerarquía opcional: región → ciudad → localidad. |
| Plataformas y tarjetas de fuentes | Taxonomía `bb_source` + ACF de términos | Las fuentes clasifican anuncios; nombre y descripción del término alimentan las tarjetas. No necesitan un CPT aparte. |
| Referencias de precios y perfiles de calculadora | CPT `bb_price_reference` + ACF | Rangos reutilizables, fechados y documentados. Sin publicaciones públicas independientes. Evita guardar un porcentaje editorial inconsistente en cada bici. |
| Preguntas de Cómo funciona, fichas, guía y zonas | CPT `bb_faq` + ACF | Una respuesta se reutiliza por contexto y ubicación; orden nativo. No tiene single propio. |
| Blog, guías de compra y artículos | Entradas nativas + ACF mínimo | Título, cuerpo, resumen, imagen y categorías ya están resueltos. Solo se agrega tiempo de lectura. |
| Hero de páginas y CTA | Páginas nativas + ACF | Configuración del hero, enlaces y newsletter sin duplicar el cuerpo de página. |
| Cuatro pasos y tres beneficios de cobertura | Grupos fijos de ACF en páginas | Bloques estables del diseño; Group funciona con ACF Free. No justifican CPT ni Repeater Pro para v1. |
| Logo y navegación | Theme y WordPress nativos | `custom-logo`, medios y menús. Sin duplicar el logo dentro de Core. |
| Alertas, suscripciones y preferencias | Datos privados de aplicación/servicio | No son contenido editorial. La próxima integración usará un proveedor de email y/o almacenamiento privado, con consentimiento. |
| Favoritos y comparación | Estado del usuario | IDs de ofertas en navegador o user meta privado más adelante. No requieren CPT ni campos ACF públicos. |
| Contacto | Formulario e integración futura | El contenido de la página es nativo. No se guardan mensajes como posts públicos. |

## Contrato de los campos

Las claves son estables: `field_` + nombre de campo. Los grupos usan `group_bb_*`. Los títulos de oferta, pregunta, artículo y página nunca se replican como ACF, salvo un título opcional de presentación del hero.

| Grupo / pantalla | Prefijo | Campos principales |
| --- | --- | --- |
| Ofertas | `bb_offer_` | `type`, `brand`, `model`, `location`, `condition`, `size`, `size_detail`, `year`, `frame`, `drivetrain`, `brakes`, `wheels`, `component_level`, `age`, `price`, `currency`, `price_reference`, `featured`, `badge`, `source`, `url`, `external_id`, `seller_type`, `seller_name`, `status`, `first_seen`, `checked_at`, `expires_at`, `is_demo`, `image_illustrative` |
| Ubicación | `bb_location_` y `bb_coverage_` | Nombre corto, zonas incluidas, prioridad, estado operativo, visibilidad, orden, título/imagen de hero y par latitud/longitud opcional. Introducción = descripción nativa del término. |
| Fuente | `bb_source_` | Tipo, URL, logo, estado, método de carga, visibilidad y orden. Texto de tarjeta = descripción nativa del término. |
| Referencia | `bb_reference_` | Tipo, marca/modelo/zona opcionales, estado, nivel, antigüedad, moneda, inferior/central/superior, marca ilustrativa, cantidad de comparables, observación, vigencia y fuentes/metodología. |
| FAQ | `bb_faq_` | Contextos y ubicaciones opcionales. Título = pregunta; contenido = respuesta; `menu_order` = orden. |
| Entradas del blog | `bb_reading_` | Minutos de lectura opcionales. Todo lo editorial restante es nativo. |
| Páginas | `bb_page_`, `bb_newsletter_`, `bb_how_step_*`, `bb_coverage_benefit_*` | Función de página, hero, introducción, CTAs, ofertas/guías elegidas en inicio, textos de newsletter; 4 pasos para Cómo funciona y 3 beneficios para Cobertura. |

Los campos de taxonomía de ACF usan `save_terms` y `load_terms`: la fuente de verdad es la relación nativa de WordPress. El grupo de FAQ permite varias ubicaciones; las ofertas y referencias seleccionan un término por taxonomía. Se pueden administrar términos desde el menú de Bike Broker.

## Reglas de publicación

- Publicar un post y marcar una bici como disponible son estados distintos. Una oferta puede seguir publicada después de venderse para explicar su estado.
- Una oferta real exige URL; para estar disponible también necesita fecha de revisión. El catálogo aplica disponibilidad, vigencia y moneda; los ejemplos quedan excluidos por defecto.
- La prioridad alta o media de una zona no declara monitoreo operativo. El estado inicia como planificado, también para las fuentes.
- Una referencia necesita valores positivos en orden y vigencia. Las reales agregan fecha de observación, comparables y procedencia; el helper rechaza referencias incompletas, vencidas o de otro perfil.
- No se almacena el `discount` del JavaScript original. Se calcula diferencia frente a una referencia comparable; valores negativos indican un precio superior a la referencia.
- Los puntos X/Y del mapa esquemático del prototipo no se convierten en coordenadas reales. La cartografía y el posicionamiento visual se implementan en el theme.
- No se cargan automáticamente los doce anuncios ni los precios hipotéticos del wireframe.

## Rutas y consultas

`/ofertas/` pertenece al archivo del CPT; no crear una página con ese mismo slug. Los filtros usan IDs de términos y metadatos de estado/talle/precio. Las landings locales usan `/zona/{slug}/`; `/cobertura/` puede ser una página nativa. Los archivos de tipo, marca y fuente usan `/tipo-de-bici/`, `/marca/` y `/fuente/`.

Las FAQs globales se muestran en todas las zonas; una FAQ asignada a una región se hereda a sus descendientes. Las consultas del catálogo también incluyen descendientes de una ubicación madre. Las referencias y FAQs quedan fuera de las búsquedas públicas y de sus endpoints de posts REST.

Para listar la cobertura, consultar términos con `hide_empty => false`: una zona planificada puede no tener ofertas. El contador de ofertas de cada zona debe obtenerse con `bb_core_query_offers( array( 'location' => $term_id ) )->found_posts`, porque el contador nativo del término también puede incluir referencias y FAQs asignadas a esa zona.

El detalle completo de cada campo, sus opciones y condicionales está definido en `includes/fields.php`, que es la fuente de verdad para cambios de esquema.

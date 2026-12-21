# Bike Broker Core · 1.0.0

Plugin instalable de WordPress con el modelo editorial del wireframe de Bike Broker. Registra 3 CPT, 4 taxonomías y 7 grupos de campos ACF en PHP. Compatible con ACF gratuito y Pro; no usa Repeater, Flexible Content, Gallery, Clone ni Options Pages.

## Instalación

1. Instalar y activar [Advanced Custom Fields oficial](https://www.advancedcustomfields.com/download/) o ACF Pro. ACF se instala por separado y no está incluido en este ZIP.
2. En WordPress → Plugins → Agregar plugin → Subir plugin, seleccionar `bike-broker-core-1.0.0.zip` y activar.
3. En Bike Broker → Configuración inicial, usar **Crear términos iniciales** si se necesitan las categorías del wireframe. Es opcional, no duplica términos ni modifica metadatos existentes.
4. Administrar las ubicaciones, fuentes y marcas. Cargar una oferta con título, descripción, imagen destacada y ficha ACF. La primera carga no genera publicaciones ficticias ni cambia páginas existentes.
5. Publicar referencias y FAQs si se necesitan. En las páginas nativas, elegir su función en **Bike Broker · Página y bloques**.

Requiere WordPress 6.2+, PHP 7.4+ y ACF vigente (probado con ACF gratuito 6.8.10). Los CPT siguen registrados cuando ACF está desactivado; la edición de campos requiere ACF. Los datos guardados se conservan al desactivar o borrar este plugin: no incluye borrado automático.

Los grupos están definidos en `includes/fields.php`. Sus campos aparecen en las pantallas correspondientes; los grupos registrados en PHP no se editan desde el listado de grupos de ACF. No hay que importar JSON ni registrar los mismos CPT en ACF o CPT UI.

## Contenido registrado

| Tipo | Identificador | Uso |
| --- | --- | --- |
| CPT público | `bb_offer` | Catálogo y ficha de bicicleta; archivo `/ofertas/` |
| CPT administrativo | `bb_price_reference` | Rangos comparables fechados; sin archivo, single público ni REST |
| CPT administrativo | `bb_faq` | Preguntas reutilizadas por contexto y zona; sin URLs propias ni REST |
| Taxonomía | `bb_bike_type` | MTB, Ruta, Gravel, Urbana |
| Taxonomía | `bb_brand` | Marca de la bici |
| Taxonomía jerárquica | `bb_location` | Ubicaciones, filtros y landings `/zona/{slug}/` |
| Taxonomía | `bb_source` | Fuente de la oferta y tarjetas de plataformas monitoreadas |

El blog usa entradas y categorías nativas; Inicio, Cobertura, Alertas, Guía de precios, Cómo funciona, Nosotros y Contacto usan páginas nativas. El logo usa `custom-logo` del theme y la Biblioteca de medios. El detalle del análisis y los campos están en [docs/modelo-de-contenido.md](docs/modelo-de-contenido.md).

## Conexión con el theme

Las plantillas mínimas son `archive-bb_offer.php`, `single-bb_offer.php`, `taxonomy-bb_location.php` y las páginas nativas. El theme debe declarar soporte para `post-thumbnails` y `custom-logo`. El plugin aporta los datos; la maqueta visual se conecta en el theme.

```php
$offers = bb_core_query_offers( array(
    'location' => $term_id, // Incluye descendientes de la zona.
    'currency' => 'ARS',
    'max_price' => 1500000,
    'condition' => array( 'used' ),
    'sort' => 'price_low',
    'page' => 1,
) );
foreach ( $offers->posts as $offer ) {
    $data = bb_core_get_offer_data( $offer->ID );
    if ( ! $data || ! $data['is_available'] ) {
        continue;
    }
    echo esc_html( $data['title'] );
    // $data['url']: ficha WordPress; $data['listing_url']: anuncio externo.
    // difference_percent es null si la referencia no es comparable o vigente.
}
$coverage = bb_core_get_coverage_data( $term_id );
$faqs = bb_core_get_faqs( 'zone', $term_id );
```

Escapar en las plantillas con `esc_html`, `esc_url`, `esc_attr` o `wp_kses_post` según contexto. `content` y `answer` son contenido nativo sin renderizar. Aplicar el renderizado de bloques y formato del theme cuando se muestren.

`bb_core_query_offers()` acepta `query` (título/contenido nativos), `type`, `brand`, `location`, `source` (IDs de término, uno o varios), `condition`, `size`, `max_price`, `currency`, `sort`, `page`, `per_page` e `include_demo`. Los órdenes son `recommended` (Orden editorial y fecha), `latest`, `price_low` y `price_high`. La búsqueda por marca usa el filtro `brand`; no busca automáticamente en todos los metadatos. El orden por diferencia porcentual del wireframe requiere un índice adicional y no se implementa en esta versión.

El catálogo excluye vendidas, vencidas, sin revisión, sin URL y ejemplos. Para un entorno de demo: `include_demo => true`. Los archivos públicos también filtran por disponibilidad y moneda ARS por defecto; el theme puede cambiar sus filtros con `bb_core_archive_filters`. Las fichas individuales permanecen accesibles para informar su estado.

```php
add_filter( 'bb_core_archive_filters', function( $filters, $query ) {
    $filters['currency'] = 'USD'; // Ejemplo de una selección resuelta por el theme.
    return $filters;
}, 10, 2 );
```

Las taxonomías se guardan como relaciones nativas, no como duplicados de texto. ACF es su única UI en la ficha; se desactivan los paneles nativos de clasificación para evitar asignar varias marcas o fuentes a una sola oferta. Los taxonomies no se exponen en REST; el CPT de ofertas sí admite el editor de bloques.

## Referencias de precio

Una referencia tiene estado, nivel, antigüedad, tipo de bici, moneda, rango, fecha y vigencia. Marca, modelo y zona son restricciones opcionales. Una oferta necesita el mismo perfil para obtener `difference_percent`; no se mezcla ARS con USD, modelos distintos ni rangos vencidos. Una referencia de zona madre puede aplicarse a una oferta en una zona hija.

El porcentaje expresa diferencia frente al valor central de comparables, no descuento frente a un precio anterior del vendedor. No es una garantía de ahorro. Las referencias ilustrativas solo se pueden vincular a ofertas marcadas como ejemplo. Para referencias reales se exigen comparables, observación y metodología; el plugin no verifica por sí mismo la calidad de esos datos.

Una calculadora de precios debe elegir una referencia publicada y comprobar `bb_core_get_price_reference( $id )['usable']`; la interfaz y selección entre varios perfiles quedan a cargo del theme. Se crean referencias ilustrativas solo si el editor lo decide: no se precargan valores del prototipo.

## Límite de esta entrega

Incluye esquema, edición, validación, consultas y configuración inicial. No incluye theme, instalación en un servidor existente, scraping, importador CSV, API de plataformas, cuentas, favoritos sincronizados, comparador visual ni envíos de emails. Los campos de fuente describen el método previsto, sin ejecutarlo. No se crean CPT para suscriptores, preferencias o alertas privadas.

Las validaciones de ACF operan al guardar sus formularios. Un importador futuro debe llamar `bb_core_validate_submission()` y respetar los campos requeridos; `update_field()` no ejecuta automáticamente las validaciones de formularios. Los helpers vuelven a comprobar disponibilidad y comparabilidad al leer.

## Archivos

- `bike-broker-core.php`: arranque y ciclo de activación.
- `includes/content-types.php`: CPT y taxonomías.
- `includes/fields.php`: grupos ACF y contrato de claves.
- `includes/validation.php`: validaciones de campos y reglas entre valores.
- `includes/api.php`: helpers del catálogo, cobertura, referencias y FAQs.
- `includes/admin.php`: columnas y configuración inicial con permisos y nonce.
- `docs/modelo-de-contenido.md`: decisiones y relación con el wireframe.
- `docs/verificacion.md`: entorno, comprobaciones y límites de la verificación.

Licencia: GPL-2.0-or-later.

<?php
defined( 'ABSPATH' ) || exit;

/** Stable keys are part of the data contract; never derive them from labels. */
function bb_core_field( $name, $label, $type = 'text', $args = array() ) {
    return array_merge( array( 'key' => 'field_' . $name, 'name' => $name, 'label' => $label, 'type' => $type ), $args );
}
function bb_core_select( $name, $label, $choices, $args = array() ) {
    return bb_core_field( $name, $label, 'select', array_merge( array( 'choices' => $choices, 'ui' => 1, 'return_format' => 'value' ), $args ) );
}
function bb_core_tax_field( $name, $label, $taxonomy, $required = 0, $multiple = false ) {
    return bb_core_field( $name, $label, 'taxonomy', array(
        'taxonomy' => $taxonomy, 'field_type' => $multiple ? 'multi_select' : 'select',
        'add_term' => 0, 'save_terms' => 1, 'load_terms' => 1, 'return_format' => 'id',
        'allow_null' => ! $required, 'required' => $required,
        'instructions' => $multiple ? 'Podés elegir varias ubicaciones.' : 'Un solo valor. Los términos se administran en el menú Bike Broker.',
    ) );
}
function bb_core_tab( $id, $label ) {
    return bb_core_field( $id, $label, 'tab', array( 'placement' => 'top' ) );
}
function bb_core_group( $id, $title, $fields, $location ) {
    acf_add_local_field_group( array(
        'key' => 'group_' . $id, 'title' => $title, 'fields' => $fields, 'location' => $location,
        'position' => 'normal', 'style' => 'default', 'label_placement' => 'top',
        'active' => true, 'show_in_rest' => 0,
    ) );
}
function bb_core_post_location( $type ) {
    return array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $type ) ) );
}
function bb_core_when( $name, $value ) {
    return array( array( array( 'field' => 'field_' . $name, 'operator' => '==', 'value' => $value ) ) );
}

function bb_core_register_fields() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        return;
    }
    $condition = array( 'new' => 'Nueva', 'used' => 'Usada' );
    $currency = array( 'ARS' => 'Pesos argentinos (ARS)', 'USD' => 'Dólares (USD)' );
    $levels = array( 'entry' => 'Entrada', 'intermediate' => 'Intermedia', 'high' => 'Alta' );
    $ages = array( 'under_1' => 'Menos de 1 año', '1_to_3' => 'Entre 1 y 3 años', 'over_3' => 'Más de 3 años' );

    bb_core_group( 'bb_offer', 'Bike Broker · Ficha de oferta', array(
        bb_core_tab( 'bb_offer_tab_identity', 'Bicicleta' ),
        bb_core_tax_field( 'bb_offer_type', 'Tipo de bici', 'bb_bike_type', 1 ),
        bb_core_tax_field( 'bb_offer_brand', 'Marca', 'bb_brand', 1 ),
        bb_core_field( 'bb_offer_model', 'Modelo' ),
        bb_core_tax_field( 'bb_offer_location', 'Ubicación', 'bb_location', 1 ),
        bb_core_select( 'bb_offer_condition', 'Estado de la bici', $condition, array( 'required' => 1, 'default_value' => 'used' ) ),
        bb_core_select( 'bb_offer_size', 'Talle', array( 'XS' => 'XS', 'S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL', 'XXL' => 'XXL', 'other' => 'Otro / en centímetros' ), array( 'required' => 1, 'allow_null' => 1 ) ),
        bb_core_field( 'bb_offer_size_detail', 'Talle exacto / geometría', 'text', array( 'instructions' => 'Ej.: 54 cm. El talle comercial no reemplaza la geometría del fabricante.' ) ),
        bb_core_field( 'bb_offer_year', 'Año del modelo', 'number', array( 'min' => 1900, 'max' => 2100, 'step' => 1 ) ),
        bb_core_field( 'bb_offer_frame', 'Cuadro / material' ),
        bb_core_field( 'bb_offer_drivetrain', 'Transmisión' ),
        bb_core_field( 'bb_offer_brakes', 'Frenos' ),
        bb_core_field( 'bb_offer_wheels', 'Rodado' ),
        bb_core_select( 'bb_offer_component_level', 'Nivel para comparar precios', $levels, array( 'allow_null' => 1, 'instructions' => 'Opcional. Necesario para comparar con una referencia por perfil.' ) ),
        bb_core_select( 'bb_offer_age', 'Antigüedad para comparar precios', $ages, array( 'allow_null' => 1, 'instructions' => 'Edad de la bici; no se infiere automáticamente del año del modelo.' ) ),

        bb_core_tab( 'bb_offer_tab_price', 'Precio y referencia' ),
        bb_core_field( 'bb_offer_price', 'Precio publicado', 'number', array( 'required' => 1, 'min' => 0.01, 'step' => 0.01 ) ),
        bb_core_select( 'bb_offer_currency', 'Moneda', $currency, array( 'required' => 1, 'default_value' => 'ARS' ) ),
        bb_core_field( 'bb_offer_price_reference', 'Referencia comparable', 'post_object', array(
            'post_type' => array( 'bb_price_reference' ), 'return_format' => 'id', 'allow_null' => 1, 'multiple' => 0,
            'instructions' => 'Opcional. Misma moneda, tipo, estado y perfil comparable. La diferencia porcentual se calcula; no se carga a mano.',
        ) ),
        bb_core_true_field( 'bb_offer_featured', 'Destacar oferta', false ),
        bb_core_field( 'bb_offer_badge', 'Etiqueta editorial', 'text', array( 'maxlength' => 50, 'instructions' => 'Ej.: Para todos los días. No declara automáticamente un ahorro verificado.' ) ),

        bb_core_tab( 'bb_offer_tab_source', 'Publicación y revisión' ),
        bb_core_tax_field( 'bb_offer_source', 'Fuente', 'bb_source', 1 ),
        bb_core_field( 'bb_offer_url', 'URL del anuncio original', 'url', array( 'instructions' => 'Obligatoria para ofertas reales. Solo http o https.' ) ),
        bb_core_field( 'bb_offer_external_id', 'ID de publicación en la fuente' ),
        bb_core_select( 'bb_offer_seller_type', 'Tipo de vendedor', array( 'individual' => 'Particular', 'shop' => 'Tienda', 'unknown' => 'Sin confirmar' ), array( 'default_value' => 'unknown' ) ),
        bb_core_field( 'bb_offer_seller_name', 'Nombre público del vendedor', 'text', array( 'instructions' => 'Solo el nombre visible en el anuncio. No guardar datos privados.' ) ),
        bb_core_select( 'bb_offer_status', 'Disponibilidad del anuncio', array( 'needs_check' => 'Pendiente de revisión', 'available' => 'Disponible', 'sold' => 'Vendida', 'expired' => 'Vencida' ), array( 'required' => 1, 'default_value' => 'needs_check' ) ),
        bb_core_field( 'bb_offer_first_seen', 'Detectada el', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d' ) ),
        bb_core_field( 'bb_offer_checked_at', 'Última revisión', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d', 'instructions' => 'Requerida para marcar una oferta real como disponible.' ) ),
        bb_core_field( 'bb_offer_expires_at', 'Vencimiento editorial', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d', 'instructions' => 'El catálogo consulta esta fecha; el plugin no contacta a la fuente ni ejecuta scraping.' ) ),
        bb_core_true_field( 'bb_offer_is_demo', 'Publicación de ejemplo', false ),
        bb_core_true_field( 'bb_offer_image_illustrative', 'La imagen es ilustrativa', true ),
    ), bb_core_post_location( 'bb_offer' ) );

    bb_core_group( 'bb_location', 'Bike Broker · Cobertura y landing local', array(
        bb_core_field( 'bb_location_short_name', 'Nombre corto' ),
        bb_core_field( 'bb_location_areas', 'Zonas incluidas', 'textarea', array( 'rows' => 3, 'instructions' => 'Ej.: CABA, Zona Norte, Zona Oeste y Zona Sur. La descripción del término se usa como introducción.' ) ),
        bb_core_select( 'bb_coverage_priority', 'Prioridad de cobertura', array( 'high' => 'Alta', 'medium' => 'Media', 'expansion' => 'En expansión' ), array( 'default_value' => 'expansion' ) ),
        bb_core_select( 'bb_coverage_status', 'Estado operativo', array( 'planned' => 'Planificada', 'active' => 'Activa', 'paused' => 'Pausada' ), array( 'default_value' => 'planned', 'instructions' => 'Alta prioridad no significa monitoreo activo.' ) ),
        bb_core_true_field( 'bb_location_show', 'Mostrar en la página de cobertura', true ),
        bb_core_field( 'bb_location_order', 'Orden en cobertura', 'number', array( 'default_value' => 0, 'min' => 0, 'step' => 1 ) ),
        bb_core_field( 'bb_location_hero_title', 'Título de la landing', 'text', array( 'instructions' => 'Opcional; si queda vacío, el theme puede usar el nombre del término.' ) ),
        bb_core_field( 'bb_location_hero_image', 'Imagen de la landing', 'image', array( 'return_format' => 'id', 'preview_size' => 'medium', 'mime_types' => 'jpg,jpeg,png,webp,avif' ) ),
        bb_core_field( 'bb_location_latitude', 'Latitud', 'number', array( 'min' => -90, 'max' => 90, 'step' => 'any', 'instructions' => 'Coordenada geográfica opcional. No es la posición X del mapa esquemático del wireframe.' ) ),
        bb_core_field( 'bb_location_longitude', 'Longitud', 'number', array( 'min' => -180, 'max' => 180, 'step' => 'any' ) ),
    ), array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'bb_location' ) ) ) );

    bb_core_group( 'bb_source', 'Bike Broker · Fuente de publicaciones', array(
        bb_core_select( 'bb_source_kind', 'Tipo de fuente', array( 'marketplace' => 'Marketplace', 'shop' => 'Tienda online', 'community' => 'Grupo o foro', 'other' => 'Otra' ), array( 'default_value' => 'marketplace' ) ),
        bb_core_field( 'bb_source_url', 'Sitio de la fuente', 'url' ),
        bb_core_field( 'bb_source_logo', 'Logo', 'image', array( 'return_format' => 'id', 'preview_size' => 'thumbnail' ) ),
        bb_core_select( 'bb_source_status', 'Estado de monitoreo', array( 'planned' => 'Planificado', 'active' => 'Activo', 'paused' => 'Pausado' ), array( 'default_value' => 'planned' ) ),
        bb_core_select( 'bb_source_method', 'Método de carga', array( 'manual' => 'Curaduría manual', 'csv' => 'Importación CSV', 'api' => 'API autorizada', 'feed' => 'Feed autorizado' ), array( 'default_value' => 'manual', 'instructions' => 'Describe la operación. No implementa importaciones ni conexiones por sí solo.' ) ),
        bb_core_true_field( 'bb_source_show', 'Mostrar en fuentes de cobertura', true ),
        bb_core_field( 'bb_source_order', 'Orden', 'number', array( 'min' => 0, 'step' => 1, 'default_value' => 0 ) ),
    ), array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'bb_source' ) ) ) );

    bb_core_group( 'bb_price_reference', 'Bike Broker · Referencia de precio', array(
        bb_core_tax_field( 'bb_reference_type', 'Tipo de bici', 'bb_bike_type', 1 ),
        bb_core_tax_field( 'bb_reference_brand', 'Marca (si aplica)', 'bb_brand' ),
        bb_core_field( 'bb_reference_model', 'Modelo (si aplica)', 'text', array( 'instructions' => 'Solo se compara con ofertas del mismo modelo. Vacío significa referencia general por perfil.' ) ),
        bb_core_tax_field( 'bb_reference_location', 'Ubicación (si aplica)', 'bb_location' ),
        bb_core_select( 'bb_reference_condition', 'Estado', $condition, array( 'required' => 1, 'default_value' => 'used' ) ),
        bb_core_select( 'bb_reference_level', 'Nivel de componentes', $levels, array( 'required' => 1, 'default_value' => 'entry' ) ),
        bb_core_select( 'bb_reference_age', 'Antigüedad', $ages, array( 'required' => 1, 'default_value' => '1_to_3' ) ),
        bb_core_select( 'bb_reference_currency', 'Moneda', $currency, array( 'required' => 1, 'default_value' => 'ARS' ) ),
        bb_core_field( 'bb_reference_low', 'Valor inferior', 'number', array( 'required' => 1, 'min' => 0.01, 'step' => 0.01 ) ),
        bb_core_field( 'bb_reference_mid', 'Valor central', 'number', array( 'required' => 1, 'min' => 0.01, 'step' => 0.01 ) ),
        bb_core_field( 'bb_reference_high', 'Valor superior', 'number', array( 'required' => 1, 'min' => 0.01, 'step' => 0.01 ) ),
        bb_core_true_field( 'bb_reference_is_demo', 'Referencia ilustrativa', true ),
        bb_core_field( 'bb_reference_sample_size', 'Cantidad de comparables', 'number', array( 'min' => 0, 'step' => 1, 'instructions' => 'Obligatoria y mayor a cero para referencias de mercado.' ) ),
        bb_core_field( 'bb_reference_observed_at', 'Fecha de observación', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d' ) ),
        bb_core_field( 'bb_reference_valid_until', 'Válida hasta', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d', 'required' => 1 ) ),
        bb_core_field( 'bb_reference_sources', 'Fuentes y metodología', 'textarea', array( 'rows' => 5, 'instructions' => 'Para referencias reales: describir comparables, procedencia y criterio. El editor nativo permite ampliar la explicación.' ) ),
    ), bb_core_post_location( 'bb_price_reference' ) );

    bb_core_group( 'bb_faq', 'Bike Broker · Uso de la pregunta', array(
        bb_core_field( 'bb_faq_contexts', 'Mostrar en', 'checkbox', array(
            'choices' => array( 'how' => 'Cómo funciona', 'offer' => 'Ficha de oferta', 'zone' => 'Landing local', 'guide' => 'Guía de precios' ),
            'required' => 1, 'return_format' => 'value', 'default_value' => array( 'how' ),
        ) ),
        bb_core_tax_field( 'bb_faq_locations', 'Ubicaciones específicas', 'bb_location', 0, true ),
        bb_core_field( 'bb_faq_note', 'Regla de reutilización', 'message', array( 'message' => 'Título = pregunta. Contenido = respuesta. Sin ubicación se usa en todas las zonas; con ubicaciones se usa solo en esas zonas y sus descendientes. Ordenar con el atributo Orden.' ) ),
    ), bb_core_post_location( 'bb_faq' ) );

    bb_core_group( 'bb_post', 'Bike Broker · Guías del blog', array(
        bb_core_field( 'bb_reading_minutes', 'Lectura estimada (minutos)', 'number', array( 'min' => 1, 'max' => 120, 'step' => 1, 'instructions' => 'Opcional. Título, texto, resumen, categoría e imagen usan los campos nativos de WordPress.' ) ),
    ), bb_core_post_location( 'post' ) );

    bb_core_group( 'bb_page', 'Bike Broker · Página y bloques', bb_core_page_fields(), bb_core_post_location( 'page' ) );
}

function bb_core_true_field( $name, $label, $default = false ) {
    return bb_core_field( $name, $label, 'true_false', array( 'ui' => 1, 'default_value' => $default ? 1 : 0 ) );
}

function bb_core_page_fields() {
    $fields = array(
        bb_core_select( 'bb_page_role', 'Función de la página', array(
            'standard' => 'Página normal', 'home' => 'Inicio', 'coverage' => 'Cobertura', 'how' => 'Cómo funciona',
            'about' => 'Nosotros', 'alerts' => 'Alertas', 'price_guide' => 'Guía de precios', 'contact' => 'Contacto',
        ), array( 'default_value' => 'standard', 'instructions' => 'Metadato para el theme. No crea plantillas ni reemplaza el enrutado.' ) ),
        bb_core_field( 'bb_page_eyebrow', 'Antetítulo' ),
        bb_core_field( 'bb_page_hero_title', 'Título del hero', 'text', array( 'instructions' => 'Vacío: usar el título de la página.' ) ),
        bb_core_field( 'bb_page_intro', 'Introducción', 'textarea', array( 'rows' => 3, 'new_lines' => 'br' ) ),
        bb_core_field( 'bb_page_hero_image', 'Imagen del hero', 'image', array( 'return_format' => 'id', 'preview_size' => 'medium' ) ),
        bb_core_field( 'bb_page_primary_cta', 'Acción principal', 'link', array( 'return_format' => 'array' ) ),
        bb_core_field( 'bb_page_secondary_cta', 'Acción secundaria', 'link', array( 'return_format' => 'array' ) ),
        bb_core_field( 'bb_page_featured_offers', 'Ofertas elegidas para inicio', 'relationship', array(
            'post_type' => array( 'bb_offer' ), 'filters' => array( 'search', 'taxonomy' ), 'return_format' => 'id', 'max' => 12,
            'conditional_logic' => bb_core_when( 'bb_page_role', 'home' ),
            'instructions' => 'Orden manual. El theme debe comprobar disponibilidad con bb_core_get_offer_data antes de mostrar cada oferta.',
        ) ),
        bb_core_field( 'bb_page_featured_guides', 'Guías elegidas para inicio', 'relationship', array(
            'post_type' => array( 'post' ), 'return_format' => 'id', 'max' => 6,
            'conditional_logic' => bb_core_when( 'bb_page_role', 'home' ),
        ) ),
        bb_core_field( 'bb_newsletter_title', 'Título del bloque de newsletter' ),
        bb_core_field( 'bb_newsletter_text', 'Texto del bloque de newsletter', 'textarea', array( 'rows' => 3 ) ),
        bb_core_field( 'bb_newsletter_button', 'Texto del botón de newsletter', 'text', array( 'default_value' => 'Suscribirme gratis', 'instructions' => 'Campos de presentación. El envío y el consentimiento deben implementarse en una integración de formularios.' ) ),
    );
    // Fixed blocks in the wireframe, using ACF Free groups rather than Pro repeaters.
    for ( $i = 1; $i <= 4; $i++ ) {
        $fields[] = bb_core_field( 'bb_how_step_' . $i, 'Paso ' . $i, 'group', array(
            'layout' => 'block', 'conditional_logic' => bb_core_when( 'bb_page_role', 'how' ),
            'sub_fields' => array(
                bb_core_field( 'bb_step_' . $i . '_title', 'Título' ),
                bb_core_field( 'bb_step_' . $i . '_text', 'Descripción', 'textarea', array( 'rows' => 3 ) ),
            ),
        ) );
    }
    for ( $i = 1; $i <= 3; $i++ ) {
        $fields[] = bb_core_field( 'bb_coverage_benefit_' . $i, 'Beneficio de cobertura ' . $i, 'group', array(
            'layout' => 'block', 'conditional_logic' => bb_core_when( 'bb_page_role', 'coverage' ),
            'sub_fields' => array(
                bb_core_field( 'bb_benefit_' . $i . '_title', 'Título' ),
                bb_core_field( 'bb_benefit_' . $i . '_text', 'Descripción', 'textarea', array( 'rows' => 3 ) ),
            ),
        ) );
    }
    return $fields;
}

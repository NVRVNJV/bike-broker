<?php
defined( 'ABSPATH' ) || exit;

add_filter( 'manage_bb_offer_posts_columns', function( $columns ) {
    $columns['bb_price'] = 'Precio';
    $columns['bb_place'] = 'Ubicación';
    $columns['bb_status'] = 'Disponibilidad';
    $columns['bb_review'] = 'Revisión';
    return $columns;
} );
add_action( 'manage_bb_offer_posts_custom_column', function( $column, $post_id ) {
    if ( 'bb_price' === $column ) {
        $price = bb_core_meta( $post_id, 'bb_offer_price' );
        echo '' === $price ? '—' : esc_html( bb_core_meta( $post_id, 'bb_offer_currency' ) . ' ' . number_format_i18n( (float) $price, 2 ) );
    } elseif ( 'bb_place' === $column ) {
        $names = wp_get_object_terms( $post_id, 'bb_location', array( 'fields' => 'names' ) );
        echo esc_html( is_wp_error( $names ) ? '—' : implode( ', ', $names ) );
    } elseif ( 'bb_status' === $column ) {
        $labels = array( 'needs_check' => 'Pendiente', 'available' => 'Disponible', 'sold' => 'Vendida', 'expired' => 'Vencida' );
        $status = bb_core_meta( $post_id, 'bb_offer_status', 'needs_check' );
        echo esc_html( $labels[ $status ] ?? 'Pendiente' );
        if ( bb_core_meta( $post_id, 'bb_offer_is_demo', false ) ) {
            echo ' · Ejemplo';
        }
    } elseif ( 'bb_review' === $column ) {
        echo esc_html( bb_core_date( bb_core_meta( $post_id, 'bb_offer_checked_at' ) ) ?: 'Sin revisar' );
    }
}, 10, 2 );

add_action( 'admin_menu', function() {
    add_submenu_page( 'edit.php?post_type=bb_offer', 'Modelo de contenido', 'Configuración inicial', 'manage_options', 'bb-core-setup', 'bb_core_setup_page' );
} );

function bb_core_setup_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    echo '<div class="wrap"><h1>Bike Broker Core</h1><p>Versión ' . esc_html( BB_CORE_VERSION ) . '. Tres tipos de contenido, cuatro taxonomías y siete grupos ACF registrados en PHP.</p>';
    echo '<p><strong>Ofertas:</strong> título, descripción, resumen e imagen nativos; ficha, precio, clasificación y revisión en ACF.</p>';
    echo '<p><strong>Cobertura:</strong> editá las ubicaciones para definir prioridad, estado operativo y las landings locales. La prioridad no activa el monitoreo.</p>';
    echo '<p><strong>Referencias:</strong> datos editoriales sin URL pública; los helpers comprueban perfil, moneda y vigencia antes de mostrar una diferencia de precio.</p>';
    echo '<p><strong>FAQs:</strong> título como pregunta y editor como respuesta; orden y selección por contexto o zona.</p>';
    echo '<p>ACF gratuito o Pro debe estar activo. Los grupos viven en el código y sus campos aparecen al editar el contenido; no es necesario importarlos ni crearlos en ACF.</p>';
    echo '<h2>Términos iniciales del wireframe</h2><p>Este botón agrega tipos de bici, marcas, seis zonas y cuatro fuentes. Conserva los términos existentes y sus metadatos. Todas las zonas y fuentes nuevas quedan <strong>planificadas</strong>. No carga ofertas, precios, páginas ni suscriptores.</p>';
    if ( isset( $_GET['bb_seed'] ) ) {
        $success = 'ok' === sanitize_key( wp_unslash( $_GET['bb_seed'] ) );
        echo '<div class="notice ' . ( $success ? 'notice-success' : 'notice-error' ) . '"><p>' . ( $success ? 'Términos iniciales preparados.' : 'No se completó la carga. Podés reintentar; no se duplican los términos.' ) . '</p></div>';
    }
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bb_core_seed_terms">';
    wp_nonce_field( 'bb_core_seed_terms' );
    submit_button( 'Crear términos iniciales' );
    echo '</form><p>Las plantillas, el logo, los formularios, las alertas y la integración de newsletter pertenecen a las siguientes etapas. Este plugin no cambia el theme.</p></div>';
}

function bb_core_seed_terms() {
    $sets = array(
        'bb_bike_type' => array( 'MTB', 'Ruta', 'Gravel', 'Urbana' ),
        'bb_brand' => array( 'Trek', 'Giant', 'Specialized', 'Scott', 'Merida', 'Cannondale' ),
        'bb_location' => array( 'Buenos Aires y GBA', 'Córdoba', 'Rosario', 'Mendoza', 'Mar del Plata', 'La Plata' ),
        'bb_source' => array( 'Marketplace', 'Mercado Libre', 'Tiendas online', 'Grupos y foros' ),
    );
    $ok = true;
    foreach ( $sets as $taxonomy => $names ) {
        foreach ( $names as $name ) {
            $existing = term_exists( $name, $taxonomy );
            if ( $existing ) {
                continue;
            }
            $result = wp_insert_term( $name, $taxonomy );
            if ( is_wp_error( $result ) ) {
                $ok = false;
                continue;
            }
            $term_id = $result['term_id'];
            if ( 'bb_location' === $taxonomy ) {
                update_term_meta( $term_id, 'bb_coverage_status', 'planned' );
                update_term_meta( $term_id, 'bb_coverage_priority', 'expansion' );
                update_term_meta( $term_id, 'bb_location_show', 1 );
            } elseif ( 'bb_source' === $taxonomy ) {
                update_term_meta( $term_id, 'bb_source_status', 'planned' );
                update_term_meta( $term_id, 'bb_source_kind', 'Tiendas online' === $name ? 'shop' : ( 'Grupos y foros' === $name ? 'community' : 'marketplace' ) );
                update_term_meta( $term_id, 'bb_source_method', 'manual' );
                update_term_meta( $term_id, 'bb_source_show', 1 );
            }
        }
    }
    return $ok;
}

add_action( 'admin_post_bb_core_seed_terms', function() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'No tenés permiso para configurar Bike Broker.', 403 );
    }
    check_admin_referer( 'bb_core_seed_terms' );
    $ok = bb_core_seed_terms();
    wp_safe_redirect( add_query_arg( array( 'post_type' => 'bb_offer', 'page' => 'bb-core-setup', 'bb_seed' => $ok ? 'ok' : 'error' ), admin_url( 'edit.php' ) ) );
    exit;
} );

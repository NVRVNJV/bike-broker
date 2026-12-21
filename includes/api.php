<?php
defined( 'ABSPATH' ) || exit;

function bb_core_meta( $post_id, $name, $default = '' ) {
    return metadata_exists( 'post', $post_id, $name ) ? get_post_meta( $post_id, $name, true ) : $default;
}
function bb_core_term_meta( $term_id, $name, $default = '' ) {
    return metadata_exists( 'term', $term_id, $name ) ? get_term_meta( $term_id, $name, true ) : $default;
}
function bb_core_term_ids( $post_id, $taxonomy ) {
    $ids = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
    return is_wp_error( $ids ) ? array() : array_map( 'intval', $ids );
}
function bb_core_first_term( $post_id, $taxonomy ) {
    $ids = bb_core_term_ids( $post_id, $taxonomy );
    return $ids ? $ids[0] : 0;
}

/** Published reference data only. This CPT has no public single or archive route. */
function bb_core_get_price_reference( $post_id ) {
    if ( absint( $post_id ) < 1 ) {
        return null;
    }
    $post = get_post( $post_id );
    if ( ! $post || 'bb_price_reference' !== $post->post_type || 'publish' !== $post->post_status ) {
        return null;
    }
    $data = array(
        'id' => $post->ID, 'title' => get_the_title( $post ),
        'type_id' => bb_core_first_term( $post_id, 'bb_bike_type' ),
        'brand_id' => bb_core_first_term( $post_id, 'bb_brand' ),
        'location_id' => bb_core_first_term( $post_id, 'bb_location' ),
        'model' => (string) bb_core_meta( $post_id, 'bb_reference_model' ),
        'condition' => bb_core_meta( $post_id, 'bb_reference_condition' ),
        'level' => bb_core_meta( $post_id, 'bb_reference_level' ),
        'age' => bb_core_meta( $post_id, 'bb_reference_age' ),
        'currency' => bb_core_meta( $post_id, 'bb_reference_currency' ),
        'low' => (float) bb_core_meta( $post_id, 'bb_reference_low', 0 ),
        'mid' => (float) bb_core_meta( $post_id, 'bb_reference_mid', 0 ),
        'high' => (float) bb_core_meta( $post_id, 'bb_reference_high', 0 ),
        'is_demo' => (bool) bb_core_meta( $post_id, 'bb_reference_is_demo', true ),
        'sample_size' => (int) bb_core_meta( $post_id, 'bb_reference_sample_size', 0 ),
        'observed_at' => bb_core_date( bb_core_meta( $post_id, 'bb_reference_observed_at' ) ),
        'valid_until' => bb_core_date( bb_core_meta( $post_id, 'bb_reference_valid_until' ) ),
        'sources' => (string) bb_core_meta( $post_id, 'bb_reference_sources' ),
    );
    $data['usable'] = $data['type_id'] && $data['low'] > 0 && $data['low'] <= $data['mid'] && $data['mid'] <= $data['high']
        && in_array( $data['currency'], array( 'ARS', 'USD' ), true )
        && in_array( $data['condition'], array( 'new', 'used' ), true )
        && in_array( $data['level'], array( 'entry', 'intermediate', 'high' ), true )
        && in_array( $data['age'], array( 'under_1', '1_to_3', 'over_3' ), true )
        && $data['valid_until'] && $data['valid_until'] >= current_time( 'Y-m-d' )
        && ( ! $data['observed_at'] || $data['observed_at'] <= current_time( 'Y-m-d' ) )
        && ( $data['is_demo'] || ( $data['sample_size'] > 0 && $data['observed_at'] && trim( $data['sources'] ) ) );
    return $data;
}

/** $offer uses ACF field names so validation and the theme use the same rules. */
function bb_core_reference_mismatch( $reference, array $offer ) {
    if ( ! $reference || ! $reference['usable'] ) {
        return 'La referencia debe estar publicada, completa y vigente.';
    }
    if ( $reference['is_demo'] && empty( $offer['bb_offer_is_demo'] ) ) {
        return 'Una oferta real no puede usar una referencia ilustrativa.';
    }
    $pairs = array(
        'currency' => 'bb_offer_currency', 'condition' => 'bb_offer_condition',
        'level' => 'bb_offer_component_level', 'age' => 'bb_offer_age',
    );
    foreach ( $pairs as $key => $field ) {
        if ( (string) $reference[ $key ] !== (string) ( $offer[ $field ] ?? '' ) ) {
            return 'La referencia debe tener la misma moneda, estado, nivel y antigüedad que la oferta.';
        }
    }
    if ( $reference['type_id'] !== absint( $offer['bb_offer_type'] ?? 0 ) ) {
        return 'La referencia corresponde a otro tipo de bici.';
    }
    if ( $reference['brand_id'] && $reference['brand_id'] !== absint( $offer['bb_offer_brand'] ?? 0 ) ) {
        return 'La referencia corresponde a otra marca.';
    }
    if ( $reference['model'] && strtolower( remove_accents( trim( $reference['model'] ) ) ) !== strtolower( remove_accents( trim( (string) ( $offer['bb_offer_model'] ?? '' ) ) ) ) ) {
        return 'La referencia corresponde a otro modelo.';
    }
    if ( $reference['location_id'] ) {
        $offer_location = absint( $offer['bb_offer_location'] ?? 0 );
        $ancestors = get_ancestors( $offer_location, 'bb_location', 'taxonomy' );
        if ( $reference['location_id'] !== $offer_location && ! in_array( $reference['location_id'], array_map( 'intval', $ancestors ), true ) ) {
            return 'La referencia corresponde a otra zona.';
        }
    }
    return '';
}

function bb_core_get_offer_data( $post_id ) {
    if ( absint( $post_id ) < 1 ) {
        return null;
    }
    $post = get_post( $post_id );
    if ( ! $post || 'bb_offer' !== $post->post_type || 'publish' !== $post->post_status ) {
        return null;
    }
    $values = array();
    foreach ( array( 'model', 'condition', 'size', 'size_detail', 'year', 'frame', 'drivetrain', 'brakes', 'wheels', 'component_level', 'age', 'price', 'currency', 'url', 'seller_type', 'seller_name', 'status', 'badge', 'first_seen', 'checked_at', 'expires_at', 'price_reference' ) as $name ) {
        $values[ 'bb_offer_' . $name ] = bb_core_meta( $post_id, 'bb_offer_' . $name );
    }
    $values['bb_offer_is_demo'] = (bool) bb_core_meta( $post_id, 'bb_offer_is_demo', false );
    foreach ( array( 'type' => 'bb_bike_type', 'brand' => 'bb_brand', 'location' => 'bb_location', 'source' => 'bb_source' ) as $name => $taxonomy ) {
        $values[ 'bb_offer_' . $name ] = bb_core_first_term( $post_id, $taxonomy );
    }
    $data = array( 'id' => $post->ID, 'title' => get_the_title( $post ), 'url' => get_permalink( $post ), 'excerpt' => get_the_excerpt( $post ), 'content' => $post->post_content, 'image_id' => get_post_thumbnail_id( $post ) );
    foreach ( $values as $key => $value ) {
        $data[ substr( $key, 9 ) ] = $value;
    }
    $data['price'] = (float) $data['price'];
    $data['featured'] = (bool) bb_core_meta( $post_id, 'bb_offer_featured', false );
    $data['image_illustrative'] = (bool) bb_core_meta( $post_id, 'bb_offer_image_illustrative', true );
    foreach ( array( 'first_seen', 'checked_at', 'expires_at' ) as $name ) {
        $data[ $name ] = bb_core_date( $data[ $name ] );
    }
    // The original listing URL and the WordPress detail URL have distinct keys.
    $data['listing_url'] = $values['bb_offer_url'];
    $data['url'] = get_permalink( $post );
    $today = current_time( 'Y-m-d' );
    $data['is_available'] = 'available' === $data['status'] && $data['price'] > 0
        && in_array( $data['currency'], array( 'ARS', 'USD' ), true )
        && ( ! $data['expires_at'] || $data['expires_at'] >= $today )
        && ( $data['is_demo'] || ( bb_core_http_url( $data['listing_url'] ) && $data['checked_at'] && $data['checked_at'] <= $today ) );
    $reference = bb_core_get_price_reference( absint( $values['bb_offer_price_reference'] ) );
    $reason = bb_core_reference_mismatch( $reference, $values );
    $data['reference'] = $reason ? null : $reference;
    $data['difference_percent'] = $reason ? null : round( ( 1 - $data['price'] / $reference['mid'] ) * 100, 1 );
    // A positive difference against comparables is not an original-price discount.
    return $data;
}

/** WP_Query for a public catalogue. Use a single currency when sorting by price. */
function bb_core_offer_query_args( array $filters = array() ) {
    $filters = wp_parse_args( $filters, array( 'page' => 1, 'per_page' => 12, 'currency' => 'ARS', 'sort' => 'recommended', 'include_demo' => false ) );
    $today = current_time( 'Ymd' );
    $meta = array(
        'relation' => 'AND',
        array( 'key' => 'bb_offer_status', 'value' => 'available' ),
        'price_clause' => array( 'key' => 'bb_offer_price', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ),
        array( 'key' => 'bb_offer_currency', 'value' => in_array( $filters['currency'], array( 'ARS', 'USD' ), true ) ? $filters['currency'] : 'ARS' ),
        array( 'relation' => 'OR', array( 'key' => 'bb_offer_expires_at', 'compare' => 'NOT EXISTS' ), array( 'key' => 'bb_offer_expires_at', 'value' => '' ), array( 'key' => 'bb_offer_expires_at', 'value' => $today, 'compare' => '>=', 'type' => 'NUMERIC' ) ),
    );
    $review = array( 'relation' => 'AND',
        array( 'key' => 'bb_offer_checked_at', 'value' => array( '19000101', $today ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ),
        array( 'key' => 'bb_offer_url', 'value' => '^https?://', 'compare' => 'REGEXP' ),
    );
    $meta[] = $filters['include_demo'] ? array( 'relation' => 'OR', $review, array( 'key' => 'bb_offer_is_demo', 'value' => '1' ) ) : $review;
    if ( ! $filters['include_demo'] ) {
        $meta[] = array( 'relation' => 'OR', array( 'key' => 'bb_offer_is_demo', 'compare' => 'NOT EXISTS' ), array( 'key' => 'bb_offer_is_demo', 'value' => '1', 'compare' => '!=' ) );
    }
    if ( isset( $filters['max_price'] ) && is_numeric( $filters['max_price'] ) && (float) $filters['max_price'] > 0 ) {
        $meta[] = array( 'key' => 'bb_offer_price', 'value' => (float) $filters['max_price'], 'compare' => '<=', 'type' => 'NUMERIC' );
    }
    foreach ( array( 'condition', 'size' ) as $name ) {
        if ( ! empty( $filters[ $name ] ) ) {
            $meta[] = array( 'key' => 'bb_offer_' . $name, 'value' => array_map( 'sanitize_text_field', (array) $filters[ $name ] ), 'compare' => 'IN' );
        }
    }
    $tax = array( 'relation' => 'AND' );
    foreach ( array( 'type' => 'bb_bike_type', 'brand' => 'bb_brand', 'location' => 'bb_location', 'source' => 'bb_source' ) as $key => $taxonomy ) {
        if ( ! empty( $filters[ $key ] ) ) {
            $tax[] = array( 'taxonomy' => $taxonomy, 'field' => 'term_id', 'terms' => array_map( 'absint', (array) $filters[ $key ] ), 'include_children' => 'bb_location' === $taxonomy );
        }
    }
    $args = array(
        'post_type' => 'bb_offer', 'post_status' => 'publish', 'ignore_sticky_posts' => true,
        'posts_per_page' => min( 48, max( 1, (int) $filters['per_page'] ) ), 'paged' => max( 1, (int) $filters['page'] ),
        'meta_query' => $meta, 'tax_query' => $tax,
        's' => sanitize_text_field( $filters['query'] ?? '' ),
        'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
    );
    if ( in_array( $filters['sort'], array( 'price_low', 'price_high' ), true ) ) {
        $args['orderby'] = array( 'price_clause' => 'price_low' === $filters['sort'] ? 'ASC' : 'DESC', 'ID' => 'DESC' );
    } elseif ( 'latest' === $filters['sort'] ) {
        $args['orderby'] = array( 'date' => 'DESC', 'ID' => 'DESC' );
    }
    return $args;
}

function bb_core_query_offers( array $filters = array() ) {
    return new WP_Query( bb_core_offer_query_args( $filters ) );
}

add_action( 'pre_get_posts', function( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ( ! $query->is_post_type_archive( 'bb_offer' ) && ! $query->is_tax( array( 'bb_bike_type', 'bb_brand', 'bb_location', 'bb_source' ) ) ) ) {
        return;
    }
    $filters = apply_filters( 'bb_core_archive_filters', array(), $query );
    $args = bb_core_offer_query_args( is_array( $filters ) ? $filters : array() );
    $query->set( 'post_type', 'bb_offer' );
    $query->set( 'post_status', 'publish' );
    $query->set( 'meta_query', $args['meta_query'] );
    $query->set( 'orderby', $args['orderby'] );
    // Keep the main query's current term, pagination and any theme search.
    if ( count( $args['tax_query'] ) > 1 ) {
        $existing = $query->get( 'tax_query' );
        $query->set( 'tax_query', array( 'relation' => 'AND', is_array( $existing ) ? $existing : array(), $args['tax_query'] ) );
    }
} );

function bb_core_get_coverage_data( $term_id ) {
    $term = get_term( $term_id, 'bb_location' );
    if ( ! $term || is_wp_error( $term ) ) {
        return null;
    }
    $link = get_term_link( $term );
    return array(
        'id' => $term->term_id, 'name' => $term->name, 'slug' => $term->slug, 'parent' => $term->parent,
        'description' => $term->description, 'url' => is_wp_error( $link ) ? '' : $link,
        'short_name' => bb_core_term_meta( $term_id, 'bb_location_short_name', $term->name ),
        'areas' => bb_core_term_meta( $term_id, 'bb_location_areas' ),
        'priority' => bb_core_term_meta( $term_id, 'bb_coverage_priority', 'expansion' ),
        'status' => bb_core_term_meta( $term_id, 'bb_coverage_status', 'planned' ),
        'show' => (bool) bb_core_term_meta( $term_id, 'bb_location_show', true ),
        'order' => (int) bb_core_term_meta( $term_id, 'bb_location_order', 0 ),
        'hero_title' => bb_core_term_meta( $term_id, 'bb_location_hero_title', $term->name ),
        'hero_image_id' => (int) bb_core_term_meta( $term_id, 'bb_location_hero_image', 0 ),
        'latitude' => bb_core_term_meta( $term_id, 'bb_location_latitude' ),
        'longitude' => bb_core_term_meta( $term_id, 'bb_location_longitude' ),
    );
}

function bb_core_get_faqs( $context = 'how', $location_id = 0 ) {
    if ( ! in_array( $context, array( 'how', 'offer', 'zone', 'guide' ), true ) ) {
        return array();
    }
    $posts = get_posts( array(
        'post_type' => 'bb_faq', 'post_status' => 'publish', 'numberposts' => -1,
        'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
        'meta_query' => array( array( 'key' => 'bb_faq_contexts', 'value' => '"' . $context . '"', 'compare' => 'LIKE' ) ),
    ) );
    $ancestors = $location_id ? array_merge( array( absint( $location_id ) ), array_map( 'intval', get_ancestors( $location_id, 'bb_location', 'taxonomy' ) ) ) : array();
    $result = array();
    foreach ( $posts as $post ) {
        $locations = bb_core_term_ids( $post->ID, 'bb_location' );
        if ( $locations && ! array_intersect( $locations, $ancestors ) ) {
            continue;
        }
        $result[] = array( 'id' => $post->ID, 'question' => get_the_title( $post ), 'answer' => $post->post_content );
    }
    return $result;
}

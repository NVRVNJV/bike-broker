<?php
defined( 'ABSPATH' ) || exit;

function bb_core_post_labels( $singular, $plural ) {
    return array(
        'name'               => $plural,
        'singular_name'      => $singular,
        'add_new'            => 'Agregar',
        'add_new_item'       => 'Agregar ' . $singular,
        'edit_item'          => 'Editar ' . $singular,
        'new_item'           => 'Nueva ' . $singular,
        'view_item'          => 'Ver ' . $singular,
        'search_items'       => 'Buscar ' . $plural,
        'not_found'          => 'No se encontraron registros.',
        'not_found_in_trash' => 'No hay registros en la papelera.',
        'all_items'          => $plural,
    );
}

function bb_core_register_content() {
    register_post_type( 'bb_offer', array(
        'labels'             => array_merge( bb_core_post_labels( 'oferta', 'Ofertas' ), array( 'menu_name' => 'Bike Broker' ) ),
        'label'              => 'Bike Broker',
        'public'             => true,
        'show_in_rest'       => true,
        'has_archive'        => 'ofertas',
        'rewrite'            => array( 'slug' => 'ofertas', 'with_front' => false ),
        'menu_icon'          => 'dashicons-tag',
        'menu_position'      => 25,
        'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
        'delete_with_user'   => false,
    ) );
    // Single parent menu for all the editorial data owned by the plugin.
    foreach ( array(
        'bb_price_reference' => array( 'Referencia de precio', 'Referencias de precios' ),
        'bb_faq'             => array( 'Pregunta frecuente', 'Preguntas frecuentes' ),
    ) as $type => $labels ) {
        register_post_type( $type, array(
            'labels'             => bb_core_post_labels( $labels[0], $labels[1] ),
            'public'             => false,
            'publicly_queryable' => false,
            'exclude_from_search'=> true,
            'show_ui'            => true,
            'show_in_menu'       => 'edit.php?post_type=bb_offer',
            'show_in_rest'       => false,
            'rewrite'            => false,
            'query_var'          => false,
            'supports'           => array( 'title', 'editor', 'revisions', 'page-attributes' ),
            'delete_with_user'   => false,
        ) );
    }

    $definitions = array(
        'bb_bike_type' => array( 'Tipo de bici', 'Tipos de bici', array( 'bb_offer', 'bb_price_reference' ), false, 'tipo-de-bici' ),
        'bb_brand'     => array( 'Marca', 'Marcas', array( 'bb_offer', 'bb_price_reference' ), false, 'marca' ),
        'bb_location'  => array( 'Ubicación', 'Ubicaciones y cobertura', array( 'bb_offer', 'bb_price_reference', 'bb_faq' ), true, 'zona' ),
        'bb_source'    => array( 'Fuente', 'Fuentes', array( 'bb_offer' ), false, 'fuente' ),
    );
    foreach ( $definitions as $taxonomy => $definition ) {
        list( $singular, $plural, $types, $hierarchical, $slug ) = $definition;
        register_taxonomy( $taxonomy, $types, array(
            'labels'            => array(
                'name' => $plural, 'singular_name' => $singular,
                'search_items' => 'Buscar ' . $plural, 'all_items' => $plural,
                'edit_item' => 'Editar ' . $singular, 'add_new_item' => 'Agregar ' . $singular,
                'menu_name' => $plural,
            ),
            'public'            => true,
            'show_ui'           => true,
            // ACF is the only editing UI: avoid duplicate Gutenberg taxonomy panels.
            'show_in_rest'      => false,
            'show_admin_column' => false,
            'hierarchical'      => $hierarchical,
            'meta_box_cb'       => false,
            'rewrite'           => array( 'slug' => $slug, 'with_front' => false, 'hierarchical' => false ),
        ) );
    }
}

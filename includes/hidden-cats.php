<?php
defined( 'ABSPATH' ) || exit;

// ── API pública — otros plugins consumen estas funciones ─────────────────────

function ymk_hidden_cats_get_slugs(): array {
    static $cache = null;
    if ( $cache !== null ) return $cache;

    // Leer desde este plugin primero; si no hay, intentar compatibilidad con Extra
    $own = get_option( 'ymk_hidden_cats_slugs', [] );
    if ( ! empty( $own ) ) {
        return $cache = array_values( array_filter( (array) $own ) );
    }

    // Compatibilidad: si ymk-woo-extra está activo y tiene su propia configuración
    $extra = get_option( 'ymk_extra_hidden_cats', [] );
    return $cache = array_values( array_filter( (array) $extra ) );
}

function ymk_hidden_cats_include_children(): bool {
    return (bool) get_option( 'ymk_hidden_cats_include_children', true );
}

// ── Hooks — solo en frontend, no en admin/REST/AJAX ──────────────────────────

add_action( 'init', function() {
    if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return;

    add_action( 'woocommerce_product_query',                             'ymk_hidden_cats_from_loop' );
    add_filter( 'woocommerce_product_categories_widget_args',            'ymk_hidden_cats_from_widget' );
    add_filter( 'woocommerce_product_categories_widget_dropdown_args',   'ymk_hidden_cats_from_widget' );
    add_filter( 'get_terms',                                             'ymk_hidden_cats_from_terms', 10, 3 );
} );

// ── Loop de tienda ────────────────────────────────────────────────────────────

function ymk_hidden_cats_from_loop( $q ) {
    if ( ! is_shop() || is_search() ) return;

    $slugs = ymk_hidden_cats_get_slugs();
    if ( empty( $slugs ) ) return;

    $tax_query   = (array) $q->get( 'tax_query' );
    $tax_query[] = [
        'taxonomy'         => 'product_cat',
        'field'            => 'slug',
        'terms'            => $slugs,
        'include_children' => ymk_hidden_cats_include_children(),
        'operator'         => 'NOT IN',
    ];
    $q->set( 'tax_query', $tax_query );
}

// ── Widget de categorías ──────────────────────────────────────────────────────

function ymk_hidden_cats_from_widget( $args ) {
    $slugs = ymk_hidden_cats_get_slugs();
    if ( empty( $slugs ) ) return $args;

    remove_filter( 'get_terms', 'ymk_hidden_cats_from_terms', 10 );

    $exclude = get_terms( [
        'taxonomy' => 'product_cat',
        'slug'     => $slugs,
        'fields'   => 'ids',
    ] );

    add_filter( 'get_terms', 'ymk_hidden_cats_from_terms', 10, 3 );

    if ( ! is_wp_error( $exclude ) && ! empty( $exclude ) ) {
        $args['exclude'] = $exclude;
    }

    return $args;
}

// ── get_terms() ───────────────────────────────────────────────────────────────

function ymk_hidden_cats_from_terms( $terms, $taxonomies, $args ) {
    if ( ! is_array( $taxonomies ) || ! in_array( 'product_cat', $taxonomies ) ) return $terms;
    if ( empty( $terms ) || ! is_object( reset( $terms ) ) ) return $terms;
    if ( is_product_category() ) return $terms;

    $slugs = ymk_hidden_cats_get_slugs();
    if ( empty( $slugs ) ) return $terms;

    return array_values( array_filter( $terms, function( $term ) use ( $slugs ) {
        return ! ( isset( $term->slug ) && in_array( $term->slug, $slugs, true ) );
    } ) );
}

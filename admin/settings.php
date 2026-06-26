<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function() {
    add_options_page(
        __( 'YMK Hidden Cats', 'ymk-hidden-cats' ),
        __( 'YMK Hidden Cats', 'ymk-hidden-cats' ),
        'manage_options',
        'ymk-hidden-cats',
        'ymk_hidden_cats_settings_page'
    );
} );

// ── Guardar ───────────────────────────────────────────────────────────────────

add_action( 'admin_post_ymk_hidden_cats_save', function() {
    check_admin_referer( 'ymk_hidden_cats_save' );
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'No autorizado' );

    $slugs = [];
    if ( isset( $_POST['ymk_hidden_cats_slugs'] ) && is_array( $_POST['ymk_hidden_cats_slugs'] ) ) {
        $slugs = array_values( array_filter( array_map( 'sanitize_key', $_POST['ymk_hidden_cats_slugs'] ) ) );
    }
    update_option( 'ymk_hidden_cats_slugs', $slugs );
    update_option( 'ymk_hidden_cats_include_children', ! empty( $_POST['ymk_hidden_cats_include_children'] ) ? '1' : '0' );

    wp_safe_redirect( add_query_arg( 'settings-updated', '1', admin_url( 'options-general.php?page=ymk-hidden-cats' ) ) );
    exit;
} );

// ── Página ────────────────────────────────────────────────────────────────────

function ymk_hidden_cats_settings_page() {
    $saved_slugs      = (array) get_option( 'ymk_hidden_cats_slugs', [] );
    $include_children = (bool) get_option( 'ymk_hidden_cats_include_children', true );

    // Obtener todas las categorías de producto
    $all_cats = get_terms( [
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'orderby'    => 'name',
    ] );

    $license_key    = get_option( YMK_Hidden_Cats_Updater::OPTION_KEY, '' );
    $license_status = get_option( YMK_Hidden_Cats_Updater::OPTION_STATUS, '' );
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'YMK Hidden Cats', 'ymk-hidden-cats' ); ?></h1>

        <?php if ( isset( $_GET['settings-updated'] ) ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Ajustes guardados.', 'ymk-hidden-cats' ); ?></p></div>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="ymk_hidden_cats_save">
            <?php wp_nonce_field( 'ymk_hidden_cats_save' ); ?>

            <h2 class="title"><?php esc_html_e( 'Categorías ocultas', 'ymk-hidden-cats' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Las categorías seleccionadas se ocultarán en el frontend: loop de tienda, widgets y menús. No afecta al admin ni a las URLs directas de categoría.', 'ymk-hidden-cats' ); ?></p>

            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e( 'Categorías a ocultar', 'ymk-hidden-cats' ); ?></th>
                    <td>
                        <?php if ( is_wp_error( $all_cats ) || empty( $all_cats ) ) : ?>
                            <p class="description"><?php esc_html_e( 'No hay categorías de producto disponibles.', 'ymk-hidden-cats' ); ?></p>
                        <?php else : ?>
                            <fieldset>
                                <?php foreach ( $all_cats as $cat ) : ?>
                                    <label style="display:block; margin-bottom:4px;">
                                        <input type="checkbox"
                                               name="ymk_hidden_cats_slugs[]"
                                               value="<?php echo esc_attr( $cat->slug ); ?>"
                                               <?php checked( in_array( $cat->slug, $saved_slugs, true ) ); ?>>
                                        <?php echo esc_html( $cat->name ); ?>
                                        <span style="color:#888; font-size:12px;">(<?php echo esc_html( $cat->slug ); ?>)</span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Comportamiento', 'ymk-hidden-cats' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="ymk_hidden_cats_include_children" value="1" <?php checked( $include_children ); ?>>
                            <?php esc_html_e( 'Ocultar también las subcategorías', 'ymk-hidden-cats' ); ?>
                        </label>
                    </td>
                </tr>
            </table>

            <?php if ( function_exists( 'ymk_extra_search_by_sku' ) || class_exists( 'WC_Ajax' ) ) : ?>
                <div class="notice notice-info inline" style="margin:16px 0;">
                    <p>
                        <?php if ( function_exists( 'ymk_hidden_cats_get_slugs' ) ) : ?>
                            <?php esc_html_e( 'ymk-search detectará automáticamente estas categorías y las excluirá de los resultados de búsqueda.', 'ymk-hidden-cats' ); ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>

            <p><?php submit_button( __( 'Guardar', 'ymk-hidden-cats' ), 'primary', 'submit', false ); ?></p>
        </form>

        <hr>
        <h2 class="title"><?php esc_html_e( 'Licencia', 'ymk-hidden-cats' ); ?></h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="ymk_hidden_cats_save_license">
            <?php wp_nonce_field( 'ymk_hidden_cats_save_license' ); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="ymk_hidden_cats_license_key"><?php esc_html_e( 'Clave de licencia', 'ymk-hidden-cats' ); ?></label></th>
                    <td>
                        <input type="text" id="ymk_hidden_cats_license_key" name="ymk_hidden_cats_license_key"
                               value="<?php echo esc_attr( $license_key ); ?>" class="regular-text">
                        <?php if ( $license_status ) : ?>
                            <p class="description"><?php echo esc_html( YMK_Hidden_Cats_Updater::status_label( $license_status ) ); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
            <p>
                <?php submit_button( __( 'Guardar licencia', 'ymk-hidden-cats' ), 'secondary', 'submit', false ); ?>
                &nbsp;
                <button type="submit" name="ymk_hidden_cats_force_check" value="1" class="button">
                    <?php esc_html_e( 'Comprobar actualizaciones ahora', 'ymk-hidden-cats' ); ?>
                </button>
            </p>
        </form>
    </div>
    <?php
}

// ── Guardar licencia ──────────────────────────────────────────────────────────

add_action( 'admin_post_ymk_hidden_cats_save_license', function() {
    check_admin_referer( 'ymk_hidden_cats_save_license' );
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'No autorizado' );

    if ( isset( $_POST['ymk_hidden_cats_force_check'] ) ) {
        delete_transient( YMK_Hidden_Cats_Updater::TRANSIENT );
        delete_transient( YMK_Hidden_Cats_Updater::TRANSIENT_VALID );
        delete_site_transient( 'update_plugins' );
    } else {
        $key = sanitize_text_field( wp_unslash( $_POST['ymk_hidden_cats_license_key'] ?? '' ) );
        update_option( YMK_Hidden_Cats_Updater::OPTION_KEY, $key );
        $status = YMK_Hidden_Cats_Updater::validate_remote( $key );
        update_option( YMK_Hidden_Cats_Updater::OPTION_STATUS, $status );
        delete_transient( YMK_Hidden_Cats_Updater::TRANSIENT );
        delete_transient( YMK_Hidden_Cats_Updater::TRANSIENT_VALID );
    }

    wp_safe_redirect( add_query_arg( 'settings-updated', '1', admin_url( 'options-general.php?page=ymk-hidden-cats' ) ) );
    exit;
} );

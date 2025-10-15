<?php
/*
Plugin Name: Simple FAQ Accordion
Description: Create and display FAQ groups with accordion functionality via shortcode.
Version: 1.0
Author: Gi
*/

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

// Define paths
define( 'SFA_PATH', plugin_dir_path( __FILE__ ) );
define( 'SFA_URL', plugin_dir_url( __FILE__ ) );

// Option key where all groups are stored
// Structure: [ 'groups' => [ slug => [ 'title' => '...', 'items' => [ [q,a], ... ] ] ] ]
function sfa_option_key() { 
    return 'sfa_groups'; 
}

// Activate: ensure option exists
register_activation_hook( __FILE__, function() {
    if ( false === get_option( sfa_option_key() ) ) {
        add_option( sfa_option_key(), [ 'groups' => [] ] );
    }
});

// Admin menu - THIS WAS MISSING!
add_action( 'admin_menu', function() {
    add_menu_page(
        __( 'Simple FAQ', 'sfa' ),
        __( 'Simple FAQ', 'sfa' ),
        'manage_options',
        'sfa-admin',
        'sfa_render_admin_page',
        'dashicons-editor-help',
        58
    );
});

// Include admin page
require_once SFA_PATH . 'sfa-admin-page.php';

// Enqueue front-end CSS/JS
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style( 'sfa-style', SFA_URL . 'sfa-style.css', [], '1.0.0' );
    wp_enqueue_script( 'sfa-script', SFA_URL . 'sfa-script.js', [], '1.0.0', true );
});

// Shortcode: [faq id="group-slug" title="Optional Heading"]
add_shortcode( 'faq', function( $atts ) {
    $atts = shortcode_atts([
        'id'    => '',
        'title' => '',
    ], $atts, 'faq' );

    $all = get_option( sfa_option_key(), [ 'groups' => [] ] );
    $slug = sanitize_title( $atts['id'] );

    if ( empty( $slug ) || ! isset( $all['groups'][ $slug ] ) ) {
        return '<!-- SFA: Group not found -->';
    }

    $group = $all['groups'][ $slug ];
    $items = isset( $group['items'] ) && is_array( $group['items'] ) ? $group['items'] : [];

    ob_start();
    ?>
    <div class="sfa-wrapper" data-group="<?php echo esc_attr( $slug ); ?>">
        <?php if ( ! empty( $atts['title'] ) ) : ?>
            <h2 class="sfa-heading"><?php echo esc_html( $atts['title'] ); ?></h2>
        <?php elseif ( ! empty( $group['title'] ) ) : ?>
            <h2 class="sfa-heading"><?php echo esc_html( $group['title'] ); ?></h2>
        <?php endif; ?>

        <div class="sfa-list">
            <?php foreach ( $items as $i => $row ) :
                $q = isset($row['q']) ? $row['q'] : '';
                $a = isset($row['a']) ? $row['a'] : '';
                if ( $q === '' && $a === '' ) continue;
            ?>
                <div class="faq-item">
                    <h3 class="faq-question" tabindex="0" aria-expanded="false">
                        <span class="faq-q-text"><?php echo esc_html( $q ); ?></span>
                        <span class="icon" aria-hidden="true">+</span>
                    </h3>
                    <div class="faq-answer" hidden>
                        <?php echo wpautop( wp_kses_post( $a ) ); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
});
?>
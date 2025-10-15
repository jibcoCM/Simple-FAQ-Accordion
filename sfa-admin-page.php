<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Enqueue admin assets only on our page
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( $hook !== 'toplevel_page_sfa-admin' ) return;
    wp_enqueue_script( 'sfa-admin', SFA_URL . 'sfa-admin.js', [ 'jquery' ], '1.0.0', true );
});

function sfa_render_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    
    $option_key = sfa_option_key();
    $data = get_option( $option_key, [ 'groups' => [] ] );
    $groups = isset( $data['groups'] ) && is_array( $data['groups'] ) ? $data['groups'] : [];
    
    // REMOVED: Auto-fix logic from here (moved to save action below)
    
    // Handle actions: save, delete
    $db_updated = false; // Track if we need to update database
    
    if ( isset($_POST['sfa_action']) && check_admin_referer('sfa_save_group') ) {
        $action = sanitize_text_field( $_POST['sfa_action'] );
        if ( $action === 'save_group' ) {
            $title = sanitize_text_field( $_POST['sfa_group_title'] ?? '' );
            $slug  = sanitize_title( $_POST['sfa_group_slug'] ?? '' );
            $rows  = $_POST['sfa_items'] ?? [];
            $items = [];
            
            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    $q = isset($row['q']) ? trim( sanitize_text_field( $row['q'] ) ) : '';
                    $a = isset($row['a']) ? trim( wp_kses_post( $row['a'] ) ) : '';
                    
                    // FIXED: Only skip if BOTH question AND answer are completely empty
                    if ( !empty($q) || !empty($a) ) {
                        $items[] = [ 'q' => $q, 'a' => $a ];
                    }
                }
            }
            
            if ( $slug ) {
                $groups[ $slug ] = [
                    'title' => $title,
                    'items' => $items,
                ];
                
                // MOVED: Auto-fix broken Q/A pairs - now only runs when saving
                foreach ( $groups as $group_slug => $group ) {
                    if ( ! empty( $group['items'] ) ) {
                        $fixed = [];
                        $pending_q = '';
                        foreach ( $group['items'] as $row ) {
                            $q = trim( $row['q'] ?? '' );
                            $a = trim( $row['a'] ?? '' );
                            if ( $q && ! $a ) {
                                // store question temporarily
                                $pending_q = $q;
                            } elseif ( $a && ! $q && $pending_q ) {
                                // merge with previous question
                                $fixed[] = [ 'q' => $pending_q, 'a' => $a ];
                                $pending_q = '';
                            } else {
                                // normal row
                                $fixed[] = [ 'q' => $q, 'a' => $a ];
                                $pending_q = '';
                            }
                        }
                        $groups[$group_slug]['items'] = $fixed;
                    }
                }
                
                $db_updated = true;
                add_settings_error( 'sfa', 'sfa_saved', __( 'FAQ group saved.', 'sfa' ), 'updated' );
            } else {
                add_settings_error( 'sfa', 'sfa_error', __( 'Please provide a valid slug.', 'sfa' ) );
            }
        }
    }
    
    if ( isset($_GET['sfa_delete']) && check_admin_referer('sfa_delete_group') ) {
        $del = sanitize_title( $_GET['sfa_delete'] );
        if ( isset( $groups[$del] ) ) {
            unset( $groups[$del] );
            $db_updated = true;
            add_settings_error( 'sfa', 'sfa_deleted', __( 'FAQ group deleted.', 'sfa' ), 'updated' );
        }
    }
    
    // OPTIMIZED: Single database update instead of multiple calls
    if ( $db_updated ) {
        update_option( $option_key, [ 'groups' => $groups ] );
    }
    
    settings_errors( 'sfa' );
    
    $edit_slug = isset($_GET['edit']) ? sanitize_title( $_GET['edit'] ) : '';
    $editing = $edit_slug && isset( $groups[$edit_slug] ) ? $groups[$edit_slug] : [ 'title' => '', 'items' => [] ];
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Simple FAQ Accordion', 'sfa'); ?></h1>
        <p><?php esc_html_e('Create FAQ groups and embed them with the shortcode:', 'sfa'); ?>
            <code>[faq id="your-group-slug"]</code>
        </p>
        <hr/>
        <h2><?php echo $edit_slug ? esc_html__('Edit Group', 'sfa') : esc_html__('Add New Group', 'sfa'); ?></h2>
        <form method="post">
            <?php wp_nonce_field('sfa_save_group'); ?>
            <input type="hidden" name="sfa_action" value="save_group" />
            <table class="form-table" role="presentation">
                <tbody>
                <tr>
                    <th scope="row"><label for="sfa_group_title"><?php esc_html_e('Group Title (optional H2)', 'sfa'); ?></label></th>
                    <td><input type="text" id="sfa_group_title" name="sfa_group_title" class="regular-text" value="<?php echo esc_attr( $editing['title'] ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sfa_group_slug"><?php esc_html_e('Group Slug (required)', 'sfa'); ?></label></th>
                    <td>
                        <input type="text" id="sfa_group_slug" name="sfa_group_slug" class="regular-text" value="<?php echo esc_attr( $edit_slug ); ?>" <?php echo $edit_slug ? 'readonly' : ''; ?> />
                        <p class="description"><?php esc_html_e('Use this in the shortcode: [faq id="this-slug"]', 'sfa'); ?></p>
                    </td>
                </tr>
                </tbody>
            </table>
            <h3><?php esc_html_e('FAQ Items', 'sfa'); ?></h3>
            <div id="sfa-items">
                <?php
                $items = $editing['items'];
                if ( empty($items) ) {
                    $items = [ [ 'q' => '', 'a' => '' ] ];
                }
                foreach ( $items as $idx => $row ) :
                    $q = isset($row['q']) ? $row['q'] : '';
                    $a = isset($row['a']) ? $row['a'] : '';
                ?>
                <div class="sfa-item" style="border:1px solid #ddd; padding:12px; margin-bottom:10px; background:#fff;">
                    <p>
                        <label><strong><?php esc_html_e('Question (H3)', 'sfa'); ?></strong><br/>
                        <input type="text" name="sfa_items[][q]" class="widefat" value="<?php echo esc_attr($q); ?>" /></label>
                    </p>
                    <p>
                        <label><strong><?php esc_html_e('Answer (Rich Text Editor)', 'sfa'); ?></strong><br/>
                        <?php
                        // ADDED: WordPress TinyMCE editor instead of plain textarea
                        wp_editor( 
                            $a, 
                            'sfa_editor_' . $idx, 
                            [
                                'textarea_name' => 'sfa_items[][a]',
                                'textarea_rows' => 6,
                                'media_buttons' => true,
                                'teeny' => false,
                                'tinymce' => [
                                    'toolbar1' => 'bold,italic,underline,strikethrough,|,bullist,numlist,|,link,unlink,|,undo,redo',
                                    'toolbar2' => 'formatselect,|,forecolor,backcolor,|,alignleft,aligncenter,alignright,alignjustify,|,outdent,indent,|,hr',
                                ],
                                'quicktags' => [
                                    'buttons' => 'strong,em,ul,ol,li,link,close'
                                ]
                            ]
                        );
                        ?>
                        </label>
                    </p>
                    <p><button type="button" class="button sfa-remove-item"><?php esc_html_e('Remove', 'sfa'); ?></button></p>
                </div>
                <?php endforeach; ?>
            </div>
            <p><button type="button" class="button button-secondary" id="sfa-add-item"><?php esc_html_e('Add FAQ Item', 'sfa'); ?></button></p>
            <?php submit_button( $edit_slug ? esc_html__( 'Update Group', 'sfa') : esc_html__( 'Create Group', 'sfa') ); ?>
        </form>
        <hr/>
        <h2><?php esc_html_e('Existing Groups', 'sfa'); ?></h2>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Slug', 'sfa'); ?></th>
                    <th><?php esc_html_e('Title', 'sfa'); ?></th>
                    <th><?php esc_html_e('Items Count', 'sfa'); ?></th>
                    <th><?php esc_html_e('Shortcode', 'sfa'); ?></th>
                    <th><?php esc_html_e('Actions', 'sfa'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty($groups) ) : ?>
                    <tr><td colspan="5"><?php esc_html_e('No groups yet.', 'sfa'); ?></td></tr>
                <?php else : foreach ( $groups as $slug => $group ) : 
                    $item_count = isset($group['items']) ? count($group['items']) : 0;
                ?>
                    <tr>
                        <td><code><?php echo esc_html($slug); ?></code></td>
                        <td><?php echo esc_html($group['title'] ?? ''); ?></td>
                        <td><?php echo esc_html($item_count); ?> items</td>
                        <td><code>[faq id="<?php echo esc_attr($slug); ?>"]</code></td>
                        <td>
                            <a class="button" href="<?php echo esc_url( admin_url('admin.php?page=sfa-admin&edit=' . urlencode($slug) ) ); ?>"><?php esc_html_e('Edit', 'sfa'); ?></a>
                            <?php $del_url = wp_nonce_url( admin_url('admin.php?page=sfa-admin&sfa_delete=' . urlencode($slug)), 'sfa_delete_group' ); ?>
                            <a class="button button-link-delete" href="<?php echo esc_url( $del_url ); ?>" onclick="return confirm('Delete this group?');"><?php esc_html_e('Delete', 'sfa'); ?></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
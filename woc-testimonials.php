<?php
/**
 * Plugin Name: WOC Testimonials
 * Description: Centralized testimonial management and reusable shortcode-powered displays.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Author: WPOneCare
 * Author URI: https://www.wponecare.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: woc-testimonials
 */
if (!defined('ABSPATH')) { exit; }
// The public branch shares testimonial records with the private edition; never run both.
function woct_legacy_active() {
    $legacy = ['woc-electric-testimonials/woc-electric-testimonials.php','woc-testimonials-directory/woc-testimonials-directory.php'];
    $active = (array) get_option('active_plugins', []);
    $network = is_multisite() ? (array) get_site_option('active_sitewide_plugins', []) : [];
    foreach ($legacy as $file) if (in_array($file,$active,true) || isset($network[$file])) return true;
    return false;
}
register_activation_hook(__FILE__, function(){
    if (woct_legacy_active()) wp_die(esc_html('Deactivate Electric Testimonials and its Directory add-on before activating WOC Testimonials. Existing records are retained.'));
});
if (woct_legacy_active()) {
    add_action('admin_notices',function(){
        if (current_user_can('activate_plugins')) echo '<div class="notice notice-warning"><p>WOC Testimonials is inactive while Electric Testimonials or its Directory add-on is active. Deactivate the older plugins to continue.</p></div>';
    });
    return;
}
define('WOCT_VERSION', '1.0.1');
define('WOCT_URL', plugin_dir_url(__FILE__));

add_action('init', function () {
    register_post_type('woc_testimonial', [
        'labels' => ['name' => 'Testimonials', 'menu_name' => 'Testimonials', 'name_admin_bar' => 'Testimonial', 'all_items' => 'All Testimonials', 'singular_name' => 'Testimonial', 'add_new' => 'Add New', 'add_new_item' => 'Add Testimonial', 'edit_item' => 'Edit Testimonial'],
        'public' => false, 'publicly_queryable' => false, 'show_ui' => true, 'show_in_menu' => true,
        'menu_icon' => 'dashicons-format-quote', 'supports' => ['title', 'editor', 'thumbnail', 'page-attributes'],
        'show_in_rest' => true, 'exclude_from_search' => true, 'has_archive' => false,
    ]);
});

add_action('add_meta_boxes_woc_testimonial', function () {
    add_meta_box('woct_details', 'Client & Review Details', 'woct_render_meta', 'woc_testimonial', 'normal', 'high');
});
function woct_render_meta($post) {
    wp_nonce_field('woct_save_details', 'woct_nonce');
    $fields = [
        '_wocet_position' => ['Client role / business', 'text'],
        '_wocet_rating' => ['Rating (1–5)', 'number'],
        '_wocet_footer_left' => ['Footer left label', 'text'],
        '_wocet_footer_right' => ['Footer right label (only if true for this client)', 'text'],
    ];
    echo '<p><strong>Title</strong> = client name; <strong>Content</strong> = complete testimonial; <strong>Featured image</strong> = client photo.</p>';
    foreach ($fields as $key => $spec) {
        $v = get_post_meta($post->ID, $key, true);
        if ($key === '_wocet_footer_left' && $v === '') $v = 'Verified Client Review';
        echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($spec[0]) . '</strong></label><br>';
        echo '<input style="width:100%;max-width:600px" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" type="' . esc_attr($spec[1]) . '" ';
        if ($spec[1] === 'number') echo 'min="1" max="5" step="1" ';
        echo 'value="' . esc_attr($v) . '"></p>';
    }
    $verified = get_post_meta($post->ID, '_wocet_verified', true);
    echo '<p><label><input type="checkbox" name="_wocet_verified" value="1" ' . checked($verified, '1', false) . '> Review verified (only enable when verified)</label></p>';
}
add_action('save_post_woc_testimonial', function ($id) {
    if (!isset($_POST['woct_nonce']) || !is_string($_POST['woct_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woct_nonce'])), 'woct_save_details')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if (!current_user_can('edit_post', $id)) return;
    foreach (['_wocet_position', '_wocet_footer_left', '_wocet_footer_right'] as $key) {
        if (isset($_POST[$key]) && is_string($_POST[$key])) update_post_meta($id, $key, sanitize_text_field(wp_unslash($_POST[$key])));
    }
    if (isset($_POST['_wocet_rating']) && is_string($_POST['_wocet_rating'])) {
        $rating = sanitize_text_field(wp_unslash($_POST['_wocet_rating']));
        if (in_array($rating, ['1','2','3','4','5'], true)) update_post_meta($id, '_wocet_rating', $rating);
        elseif ($rating === '') delete_post_meta($id, '_wocet_rating');
    }
    update_post_meta($id, '_wocet_verified', isset($_POST['_wocet_verified']) ? '1' : '0');
});

add_action('wp_enqueue_scripts', 'woct_register_assets');
function woct_register_assets() {
    wp_register_style('wocet-style', WOCT_URL . 'assets/testimonials.css', [], WOCT_VERSION);
    wp_register_script('wocet-script', WOCT_URL . 'assets/testimonials.js', [], WOCT_VERSION, true);
}
require_once __DIR__ . '/submissions.php';

require_once __DIR__ . '/statistics.php';

if ( is_admin() ) { require_once __DIR__ . '/admin-workspace.php'; }

require_once __DIR__ . '/appearance.php';
require_once __DIR__ . '/displays.php';
if (is_admin()) require_once __DIR__ . '/design-studio.php';

if (is_admin()) require_once __DIR__ . '/import-export.php';

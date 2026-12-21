<?php
/** Electric admin workspace. No public-facing assets or handlers. */
defined('ABSPATH') || exit;

final class WOCT_Admin_Workspace {
    private static $overview_hook = '';
    private const TYPE = 'woc_testimonial';
    private const LIST = 'edit.php?post_type=woc_testimonial';

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu'], 30);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_filter('admin_body_class', [__CLASS__, 'body_class']);
        add_action('edit_form_top', [__CLASS__, 'editor_intro']);
        add_filter('manage_woc_testimonial_posts_columns', [__CLASS__, 'columns']);
        add_action('manage_woc_testimonial_posts_custom_column', [__CLASS__, 'column'], 10, 2);
    }
    public static function menu() {
        self::$overview_hook = add_submenu_page(self::LIST, 'WOC Testimonials Overview', 'Overview', 'manage_options', 'wocet-overview', [__CLASS__, 'overview'], 0);
    }
    private static function screen_type() {
        $screen = get_current_screen();
        if (!$screen) return '';
        if ($screen->base === 'post' && $screen->post_type === self::TYPE && !$screen->is_block_editor()) return 'editor';
        if ($screen->base === 'edit' && $screen->post_type === self::TYPE) return 'library';
        $tax = woct_submission_taxonomy();
        if ($tax && in_array($screen->base, ['edit-tags', 'term'], true) && $screen->taxonomy === $tax && $screen->post_type === self::TYPE) return 'terms';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen routing; no state change.
        if (isset($_GET['page'], $_GET['post_type']) && is_string($_GET['page']) && is_string($_GET['post_type']) && sanitize_key(wp_unslash($_GET['post_type'])) === self::TYPE && in_array(sanitize_key(wp_unslash($_GET['page'])), ['wocet-overview','wocet-submissions','wocet-pending'], true)) return 'workspace';
        return '';
    }
    public static function assets($hook) {
        if ($hook !== self::$overview_hook && !self::screen_type()) return;
        wp_enqueue_style('wocet-admin-workspace', WOCT_URL . 'assets/admin-workspace.css', [], WOCT_VERSION);
    }
    public static function body_class($classes) {
        $type = self::screen_type();
        return $type ? $classes . ' wocet-admin-' . $type . '-screen' : $classes;
    }
    private static function icon($name) {
        $paths = [
            'quote' => '<path d="M3 21c3 0 7-2 7-10V5H2v8h4c0 4-1 5-3 6zM15 21c3 0 7-2 7-10V5h-8v8h4c0 4-1 5-3 6z"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
            'star' => '<path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
            'check' => '<circle cx="12" cy="12" r="10"/><path d="m7 12 3 3 7-7"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'edit' => '<path d="m16 3 5 5-12 12-6 1 1-6Z"/><path d="m14 5 5 5"/>',
            'settings' => '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2" fill="white"/><circle cx="16" cy="12" r="2" fill="white"/><circle cx="10" cy="18" r="2" fill="white"/>',
            'folder' => '<path d="M3 7V4h7l2 3h9v13H3z"/>',
            'arrow' => '<path d="M7 17 17 7M7 7h10v10"/>',
            'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        ];
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG paths are fixed local literals from the allowlisted icon array.
        echo '<svg class="wt-over-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['quote']) . '</svg>';
    }
    private static function button($label, $path, $icon, $primary = false) {
        echo '<a class="button' . ($primary ? ' button-primary' : '') . '" href="' . esc_url(admin_url($path)) . '">';
        self::icon($icon);
        echo esc_html($label) . '</a>';
    }
    public static function header($title, $subtitle, $icon = 'quote') {
        $tax = woct_submission_taxonomy();
        $taxonomy = $tax ? get_taxonomy($tax) : null;
        ?>
        <div class="wt-over-header">
            <div class="wt-over-brand"><span class="wt-brand-icon"><?php self::icon($icon); ?></span><div><h1><?php echo esc_html($title); ?> <small>v<?php echo esc_html(WOCT_VERSION); ?></small></h1><p><?php echo esc_html($subtitle); ?></p></div></div>
            <div class="wt-over-actions">
                <?php if (current_user_can('edit_posts')) {
                    self::button('Add Testimonial', 'post-new.php?post_type=' . self::TYPE, 'plus', true);
                    self::button('All Testimonials', self::LIST, 'list');
                    self::button('Pending Review', self::LIST . '&post_status=pending', 'clock');
                    self::button('Displays', 'edit.php?post_type=woct_display', 'list');
                    self::button('Design Studio', 'edit.php?post_type=woc_testimonial&page=woct-design-studio', 'list');
                }
                if ($taxonomy && current_user_can($taxonomy->cap->manage_terms)) self::button('Services', 'edit-tags.php?taxonomy=' . $tax . '&post_type=' . self::TYPE, 'folder');
                if (current_user_can('manage_options')) {
                    if ($title !== 'WOC Testimonials') self::button('Overview', self::LIST . '&page=wocet-overview', 'quote');
                    if ($title !== 'Submission Settings') self::button('Submission Settings', self::LIST . '&page=wocet-submissions', 'settings');
                    if ($title !== 'Import & Export') self::button('Import & Export', self::LIST . '&page=woct-transfer', 'file');
                } ?>
            </div>
        </div>
        <?php
    }
    private static function status($label, $tone = 'neutral') {
        echo '<span class="wt-status ' . esc_attr($tone) . '">' . esc_html($label) . '</span>';
    }
    private static function render_rows($statuses, $limit = 5) {
        $posts = get_posts(['post_type'=>self::TYPE, 'post_status'=>$statuses, 'numberposts'=>$limit, 'orderby'=>'modified', 'order'=>'DESC', 'suppress_filters'=>false, 'perm'=>'readable']);
        $rendered = false;
        foreach ($posts as $post) {
            if (!current_user_can('edit_post', $post->ID)) continue;
            $rendered = true;
            $status = get_post_status_object($post->post_status);
            $rating = get_post_meta($post->ID, '_wocet_rating', true);
            $verified = get_post_meta($post->ID, '_wocet_verified', true) === '1';
            ?>
            <div class="wt-over-row">
                <span class="wt-row-icon"><?php self::icon('quote'); ?></span>
                <div class="wt-row-text">
                    <a href="<?php echo esc_url(get_edit_post_link($post->ID,'raw')); ?>"><?php echo esc_html(get_the_title($post) ?: '(Untitled testimonial)'); ?></a>
                    <div class="wt-row-meta"><span><?php echo esc_html($status ? $status->label : $post->post_status); ?></span><span class="wt-age"><?php self::icon('clock'); ?><?php echo esc_html(get_post_modified_time(get_option('date_format') . ' ' . get_option('time_format'), false, $post)); ?></span>
                    <?php if (in_array((string)$rating, ['1','2','3','4','5'], true)): ?><span class="wocet-rating-summary"><?php self::icon('star'); ?><?php echo esc_html($rating . ' / 5'); ?></span><?php endif; ?></div>
                </div>
                <?php if ($post->post_status === 'pending') self::status('Awaiting review','warn'); elseif ($verified) self::status('Verified','good'); else self::status('Not verified'); ?>
            </div>
            <?php
        }
        if (!$rendered) echo '<p class="wt-over-empty">No matching testimonials available to review.</p>';
    }
    public static function overview() {
        if (!current_user_can('manage_options')) return;
        $counts = wp_count_posts(self::TYPE, 'readable');
        $published = (int)($counts->publish ?? 0);
        $pending = (int)($counts->pending ?? 0);
        $drafts = (int)($counts->draft ?? 0);
        $total = $published + $pending + $drafts + (int)($counts->private ?? 0) + (int)($counts->future ?? 0);
        $stats = woct_review_statistics();
        $verified = (int)$stats['verified'];
        $average = $stats['average'] === null ? '—' : number_format_i18n($stats['average'],1) . ' / 5';
        $settings = woct_submission_settings();
        $tax = woct_submission_taxonomy();
        $terms = $tax ? woct_submission_terms() : [];
        $cards = [
            [$total,'Total Testimonials','All active records','quote',self::LIST],
            [$published,'Published Testimonials','Live reviews','file',self::LIST . '&post_status=publish'],
            [$pending,'Pending Review','Moderation queue','clock',self::LIST . '&post_status=pending'],
            [$verified,'Verified Reviews','Public reviews only','check',null],
            [$average,'Average Rating','Rated public reviews','star',null],
        ];
        ?>
        <div class="wrap wocet-admin-overview">
            <?php self::header('WOC Testimonials', 'Manage client reviews, moderation, ratings and public submissions.'); ?>
            <div class="wt-over-kpis">
                <?php foreach ($cards as $index => $card):
                    $tag = $card[4] ? 'a' : 'div';
                    echo '<' . esc_html($tag) . ' class="wt-over-card wt-kpi wt-tone-' . esc_attr((string)$index) . ($card[4] ? ' wt-kpi-link' : '') . '"' . ($card[4] ? ' href="' . esc_url(admin_url($card[4])) . '"' : '') . '>';
                    ?>
                    <div class="wt-kpi-top"><span class="wt-kpi-icon"><?php self::icon($card[3]); ?></span><span class="wt-kpi-context"><?php echo esc_html($card[2]); ?></span></div>
                    <strong><?php echo esc_html(is_int($card[0]) ? number_format_i18n($card[0]) : $card[0]); ?></strong>
                    <span class="wt-kpi-label"><?php echo esc_html($card[1]); if ($card[4]) self::icon('arrow'); ?></span>
                    <?php echo '</' . esc_html($tag) . '>'; ?>
                <?php endforeach; ?>
            </div>
            <div class="wt-over-middle">
                <section class="wt-over-card"><header><h2>Recent Testimonial Activity</h2><a class="wt-over-link" href="<?php echo esc_url(admin_url(self::LIST)); ?>">View All →</a></header>
                    <?php self::render_rows(['publish','pending','draft','private','future']); ?>
                </section>
                <section class="wt-over-card wt-health"><header><h2><?php self::icon('settings'); ?>Configuration Status</h2></header>
                    <div class="wt-health-row"><span>Public submissions</span><?php self::status(!empty($settings['enabled']) ? 'Enabled' : 'Disabled', !empty($settings['enabled']) ? 'good' : 'neutral'); ?></div>
                    <div class="wt-health-row"><span>Submission button availability</span><?php self::status(!empty($settings['enabled']) && $terms ? 'Available' : 'Unavailable', !empty($settings['enabled']) && $terms ? 'good' : 'warn'); ?></div>
                    <div class="wt-health-row"><span>Turnstile keys</span><?php self::status(!empty($settings['sitekey']) && !empty($settings['secret']) ? 'Configured' : 'Not configured', !empty($settings['sitekey']) && !empty($settings['secret']) ? 'good' : 'neutral'); ?></div>
                    <div class="wt-health-row"><span>Notification recipient</span><?php self::status(!empty($settings['email']) ? 'Custom email' : 'Site admin'); ?></div>
                    <div class="wt-health-row"><span>Display engine</span><?php self::status('Shortcodes','good'); ?></div>
                    <div class="wt-health-row"><span>Directory</span><?php self::status(shortcode_exists('woc_testimonials_directory') ? 'Available' : 'Unavailable', shortcode_exists('woc_testimonials_directory') ? 'good' : 'warn'); ?></div>
                    <footer><?php self::button('Submission Settings', self::LIST . '&page=wocet-submissions', 'settings'); ?></footer>
                </section>
            </div>
            <div class="wt-over-bottom">
                <section class="wt-over-card wt-over-metric"><header><h2><?php self::icon('clock'); ?>Moderation Queue</h2></header>
                    <p><strong class="wt-big"><?php echo esc_html(number_format_i18n($pending)); ?></strong> awaiting review · <?php echo esc_html(number_format_i18n($drafts)); ?> drafts</p>
                    <p>Review submissions, attribution and consent before publication. Verify reviews only when confirmed.</p>
                    <?php self::button('Review Pending Testimonials', self::LIST . '&post_status=pending', 'clock', $pending > 0); ?>
                </section>
                <section class="wt-over-card wt-over-metric"><header><h2><?php self::icon('folder'); ?>Services &amp; Shortcodes</h2></header>
                    <p><strong class="wt-big"><?php echo esc_html(number_format_i18n(count($terms))); ?></strong> available service terms</p>
                    <?php if ($tax && ($taxonomy = get_taxonomy($tax)) && current_user_can($taxonomy->cap->manage_terms)) self::button('Manage Services', 'edit-tags.php?taxonomy=' . $tax . '&post_type=' . self::TYPE, 'folder'); ?>
                    <div class="wocet-shortcodes"><code>[woct_average_rating]</code><code>[woct_verified_count]</code><code>[woct_leave_testimonial]</code><?php if (shortcode_exists('woc_testimonials_directory')): ?><code>[woc_testimonials_directory]</code><?php endif; ?></div>
                </section>
            </div>
        </div>
        <?php
    }
    public static function pending_screen() {
        if (!current_user_can('edit_posts')) return;
        ?>
        <div class="wrap wocet-admin-overview">
            <?php self::header('Pending Testimonials', 'Review submissions before making them public.', 'clock'); ?>
            <section class="wt-over-card"><header><h2>Recently Updated Pending Testimonials</h2><a class="wt-over-link" href="<?php echo esc_url(admin_url(self::LIST . '&post_status=pending')); ?>">Open Full Moderation Queue →</a></header>
                <?php self::render_rows(['pending'],10); ?>
            </section>
        </div>
        <?php
    }
    public static function editor_intro($post) {
        if (self::screen_type() !== 'editor' || $post->post_type !== self::TYPE) return;
        ?>
        <div class="woc-editor-intro"><span class="woc-editor-brand"><?php self::icon('edit'); ?></span><div><strong>Testimonial Workspace</strong><p>Enter the client name, full review, rating and verification details. Add a featured image when appropriate.</p></div></div>
        <?php
    }
    public static function columns($columns) {
        $date = $columns['date'] ?? null;
        unset($columns['date']);
        $columns['woct_rating'] = 'Rating';
        $columns['woct_verified'] = 'Verification';
        if ($date !== null) $columns['date'] = $date;
        return $columns;
    }
    public static function column($column, $id) {
        if ($column === 'woct_rating') {
            $rating = get_post_meta($id, '_wocet_rating', true);
            if (in_array((string)$rating, ['1','2','3','4','5'], true)) {
                echo '<span class="wocet-rating-summary">'; self::icon('star'); echo esc_html($rating . ' / 5') . '</span>';
            } else echo '—';
        } elseif ($column === 'woct_verified') {
            $verified = get_post_meta($id, '_wocet_verified', true) === '1';
            self::status($verified ? 'Verified' : 'Not verified', $verified ? 'good' : 'neutral');
        }
    }
}
WOCT_Admin_Workspace::init();

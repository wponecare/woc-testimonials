<?php
if (!defined('ABSPATH')) exit;

// Reuse the taxonomy registered by the site rather than creating a duplicate.
function woct_submission_taxonomy() {
    if (taxonomy_exists('woc_testimonial_category')) return 'woc_testimonial_category';
    $taxes = get_object_taxonomies('woc_testimonial', 'objects');
    foreach ($taxes as $tax) {
        if ($tax->name === 'woc_testimonial_service' || strtolower($tax->labels->name) === 'testimonial services') return $tax->name;
    }
    if (count($taxes) === 1) return reset($taxes)->name;
    return '';
}
function woct_submission_terms() {
    $tax = woct_submission_taxonomy();
    if (!$tax) return [];
    $terms = get_terms(['taxonomy'=>$tax,'hide_empty'=>false]);
    return is_wp_error($terms) ? [] : $terms;
}
function woct_submission_settings() {
    return wp_parse_args((array)get_option('wocet_submission_settings', []), ['enabled'=>1,'email'=>'','sitekey'=>'','secret'=>'','preset'=>'slate']);
}
add_action('admin_menu', function () {
    $count = wp_count_posts('woc_testimonial');
    $pending = isset($count->pending) ? (int)$count->pending : 0;
    add_submenu_page('edit.php?post_type=woc_testimonial','Pending testimonials','Pending Review' . ($pending ? ' (' . $pending . ')' : ''),'edit_posts','wocet-pending',function(){
        WOCT_Admin_Workspace::pending_screen();
    });
    add_submenu_page('edit.php?post_type=woc_testimonial','Submission Settings','Submission Settings','manage_options','wocet-submissions','woct_submission_admin');
});
add_action('admin_init', function(){
    register_setting('woct_submissions','wocet_submission_settings',['sanitize_callback'=>function($v){
        $v = is_array($v) ? $v : [];
        return ['enabled'=>empty($v['enabled'])?0:1,'email'=>sanitize_email($v['email']??''),'sitekey'=>sanitize_text_field($v['sitekey']??''),'secret'=>sanitize_text_field($v['secret']??''),'preset'=>is_string($v['preset']??null)&&isset(woct_presets()[$v['preset']])?$v['preset']:'slate'];
    }]);
});
function woct_submission_admin(){
    if (!current_user_can('manage_options')) return;
    $s = woct_submission_settings();
    $tax = woct_submission_taxonomy();
    ?>
    <div class="wrap wocet-admin-settings">
        <?php WOCT_Admin_Workspace::header('Submission Settings', 'Manage public testimonials, notification delivery and submission protection.', 'settings'); ?>
        <?php settings_errors(); ?>
        <form method="post" action="options.php" id="wocet-settings-form">
            <?php settings_fields('woct_submissions'); ?>
            <div class="wocet-settings-grid">
                <section class="wt-over-card wocet-setting-card">
                    <header><h2>Public Submissions</h2></header>
                    <div class="wocet-setting-body">
                        <label class="wocet-setting-check"><input type="checkbox" name="wocet_submission_settings[enabled]" value="1" <?php checked($s['enabled'],1); ?>> <strong>Enable public testimonial submissions</strong></label>
                        <p class="description">Submitted testimonials remain pending until approved by an editor.</p>
                        <label for="wocet-notify">Notification email</label>
                        <input id="wocet-notify" type="email" name="wocet_submission_settings[email]" value="<?php echo esc_attr($s['email']); ?>" placeholder="<?php echo esc_attr(get_option('admin_email')); ?>">
                        <p class="description">Leave blank to use the site administration email.</p>
                        <label for="wocet-form-preset">Standalone form appearance</label>
                        <select id="wocet-form-preset" name="wocet_submission_settings[preset]">
                        <?php foreach(woct_presets() as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>" <?php selected($s['preset'],$key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
                        </select>
                        <p class="description">Default for standalone submission shortcodes. Directory buttons inherit their own display's appearance, including custom colors.</p>
                        <p class="description">To match a saved display elsewhere, use <code>[woct_leave_testimonial id="123"]</code> with its display ID.</p>
                    </div>
                </section>
                <section class="wt-over-card wocet-setting-card">
                    <header><h2>Submission Protection</h2></header>
                    <div class="wocet-setting-body">
                        <label for="wocet-sitekey">Turnstile site key</label>
                        <input id="wocet-sitekey" name="wocet_submission_settings[sitekey]" value="<?php echo esc_attr($s['sitekey']); ?>">
                        <label for="wocet-secret">Turnstile secret</label>
                        <input id="wocet-secret" type="password" autocomplete="off" name="wocet_submission_settings[secret]" value="<?php echo esc_attr($s['secret']); ?>">
                        <p class="description">Both keys are required to enable Turnstile. When configured, Cloudflare performs a visitor security check and validates its token. Honeypot and rate limiting are always active. See External Services in the plugin readme for the Turnstile documentation and Privacy Addendum.</p>
                    </div>
                </section>
                <section class="wt-over-card wocet-setting-card wocet-settings-wide">
                    <header><h2>Service Taxonomy</h2><span class="wt-status <?php echo $tax ? 'good' : 'warn'; ?>"><?php echo $tax ? 'Detected' : 'Not found'; ?></span></header>
                    <div class="wocet-setting-body">
                        <p><?php echo esc_html($tax ?: 'Public form unavailable until a service taxonomy is registered.'); ?></p>
                        <?php if ($tax && current_user_can(get_taxonomy($tax)->cap->manage_terms)): ?>
                            <a class="button" href="<?php echo esc_url(admin_url('edit-tags.php?taxonomy=' . $tax . '&post_type=woc_testimonial')); ?>">Manage Testimonial Services</a>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
            <?php submit_button('Save Changes'); ?>
        </form>
    </div>
    <?php
}
// A single dialog is shared by all buttons, each carrying its own sanitized
// design tokens. No display selection is stored across visitors or requests.
function woct_submission_luminance($hex) {
    $rgb=str_split(substr($hex,1),2);
    $linear=array_map(function($v){$v=hexdec($v)/255;return $v<=0.04045?$v/12.92:pow(($v+0.055)/1.055,2.4);},$rgb);
    return 0.2126*$linear[0]+0.7152*$linear[1]+0.0722*$linear[2];
}
function woct_submission_style($display=null) {
    $settings=woct_submission_settings();
    if(!is_array($display)) {
        $preset=is_string($settings['preset'])&&isset(woct_presets()[$settings['preset']])?$settings['preset']:'slate';
        $display=woct_clean_display(['preset'=>$preset],true);
    } else $display=woct_clean_display($display,true);
    $a=$display['appearance'];
    $dark=woct_submission_luminance($a['bg'])<0.179;
    $accent_text=woct_submission_luminance($a['accent'])<0.179?'#ffffff':'#000000';
    return woct_appearance_css($a).'--woct-form-scheme:'.($dark?'dark':'light').';--woct-form-button-text:'.$accent_text.';';
}
function woct_submission_button($display=null,$preview=false){
    $s=woct_submission_settings(); if (!$preview&&(!$s['enabled']||!woct_submission_terms())) return '';
    if(!$preview) $GLOBALS['woct_submission_render']=true;
    return '<button type="button" class="wocet-leave-testimonial" style="'.esc_attr(woct_submission_style($display)).'" aria-haspopup="dialog" aria-controls="wocet-submission-dialog">Leave a Testimonial</button>';
}
function woct_submission_shortcode($atts){
    $atts=shortcode_atts(['id'=>0],$atts);
    $id=absint($atts['id']);
    if(!$id) return woct_submission_button();
    $post=get_post($id);
    if(!$post||$post->post_type!=='woct_display'||$post->post_status!=='publish'||''!==(string)$post->post_password) return '';
    return woct_submission_button(woct_display_settings($id));
}
add_shortcode('woct_leave_testimonial','woct_submission_shortcode');
add_shortcode('wocet_leave_testimonial','woct_submission_shortcode');
add_action('wp_enqueue_scripts',function(){
    // Register in the head; enqueue when the testimonials page or shortcode is detected.
    wp_register_style('wocet-submission',WOCT_URL.'assets/submissions.css',[],WOCT_VERSION);
    wp_register_script('wocet-submission',WOCT_URL.'assets/submissions.js',[],WOCT_VERSION,true);
    $s=woct_submission_settings();
    if ($s['enabled'] && (is_page('testimonials') || (is_singular() && (has_shortcode((string)get_post_field('post_content',get_queried_object_id()),'woct_leave_testimonial') || has_shortcode((string)get_post_field('post_content',get_queried_object_id()),'wocet_leave_testimonial'))))) {
        wp_enqueue_style('wocet-submission'); wp_enqueue_script('wocet-submission');
    }
});
add_action('wp_footer',function(){
    $s=woct_submission_settings();
    if (empty($GLOBALS['woct_submission_render'])) return;
    wp_enqueue_style('wocet-submission'); wp_print_styles('wocet-submission'); wp_enqueue_script('wocet-submission');
    woct_submission_dialog();
}, 10);
function woct_submission_dialog($preview=false){
    $s=woct_submission_settings();
    $terms=woct_submission_terms();
    $turnstile=!$preview&&!empty($s['sitekey'])&&!empty($s['secret']); ?>
    <dialog id="wocet-submission-dialog" class="wocet-submission-dialog" aria-labelledby="wocet-submission-title" data-preview="<?php echo $preview?'1':'0'; ?>" data-endpoint="<?php echo $preview?'':esc_url(admin_url('admin-ajax.php')); ?>" style="<?php echo esc_attr(woct_submission_style()); ?>" data-turnstile="<?php echo esc_attr($turnstile?$s['sitekey']:''); ?>">
      <div class="wocet-submission-inner"><button type="button" class="wocet-submission-close" aria-label="Close testimonial form">×</button>
      <h2 id="wocet-submission-title">Leave a Testimonial</h2><p class="wocet-submission-intro">We'd love to hear about your experience.</p>
      <form class="wocet-submission-form" enctype="multipart/form-data">
        <label>Full Name <span aria-hidden="true">*</span><input name="full_name" required maxlength="120" autocomplete="name"></label>
        <label>Position / Business Name<input name="position" maxlength="180" autocomplete="organization" placeholder="e.g. Owner, Your Company"></label>
        <label>Service Received <span aria-hidden="true">*</span><select name="service" required><option value="">Select a service</option><?php foreach($terms as $term) echo '<option value="'.esc_attr($term->term_id).'">'.esc_html($term->name).'</option>'; ?></select></label>
        <fieldset class="wocet-submission-stars"><legend>Your Rating *</legend><?php for($i=1;$i<=5;$i++){ ?><label><input type="radio" name="rating" value="<?php echo esc_attr($i); ?>" required><span aria-hidden="true">★</span><span class="screen-reader-text"><?php echo esc_html($i . ' out of 5 stars'); ?></span></label><?php } ?></fieldset>
        <label>Your Testimonial <span aria-hidden="true">*</span><textarea name="testimonial" required maxlength="5000" rows="4"></textarea></label>
        <label>Profile Photo (Optional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" <?php disabled($preview); ?>><small>JPG, PNG or WebP · Maximum 2 MB</small></label>
        <div class="wocet-submission-trap" aria-hidden="true"><label>Leave blank<input name="website_check" tabindex="-1" autocomplete="off"></label></div>
        <label class="wocet-submission-consent"><input type="checkbox" name="consent" value="1" required><span>I give <?php echo esc_html(get_bloginfo('name')); ?> permission to publish my testimonial and submitted photo.</span></label>
        <div class="wocet-turnstile"></div><p class="wocet-submission-status" role="status" aria-live="polite"></p>
        <button type="submit" class="wocet-submission-submit" <?php disabled($preview); ?>>Submit Testimonial</button><?php if($preview): ?><small>Design preview only. Submissions are disabled.</small><?php endif; ?><small class="wocet-submission-note">All testimonials are reviewed before publication.</small>
      </form><div class="wocet-submission-confirmation" hidden tabindex="-1" role="status"><span class="wocet-confirmation-icon" aria-hidden="true">✓</span><p>Your testimonial has been successfully submitted and is awaiting moderation. Thank you for sharing your experience.</p><button type="button" class="wocet-submission-submit wocet-confirmation-done">Done</button></div></div></dialog><?php
}
add_action('wp_ajax_woct_submission_token','woct_submission_token');
add_action('wp_ajax_nopriv_woct_submission_token','woct_submission_token');
function woct_submission_token(){ nocache_headers(); wp_send_json_success(['nonce'=>wp_create_nonce('woct_submit_testimonial')]); }
add_action('wp_ajax_woct_submit_testimonial','woct_submit_testimonial');
add_action('wp_ajax_nopriv_woct_submit_testimonial','woct_submit_testimonial');
function woct_submission_error($message,$status=400){wp_send_json_error(['message'=>$message],$status);}
function woct_submit_testimonial(){
    $s=woct_submission_settings();
    if (!$s['enabled']) woct_submission_error('Submissions are currently unavailable.',403);
    if (!isset($_POST['nonce']) || !is_string($_POST['nonce']) || !check_ajax_referer('woct_submit_testimonial','nonce',false)) woct_submission_error('Please reopen the form and try again.',403);
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Reject any nonempty honeypot value, including whitespace; never stored or rendered.
    if (isset($_POST['website_check']) && (!is_string($_POST['website_check']) || $_POST['website_check']!=='')) woct_submission_error('Unable to accept this submission.',400);
    $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'unknown';
    $rate='woct_rate_'.substr(hash_hmac('sha256',$ip,wp_salt('nonce')),0,32);
    $attempts=(int)get_transient($rate); if($attempts>=5) woct_submission_error('Too many attempts. Please try again later.',429);
    set_transient($rate,$attempts+1,HOUR_IN_SECONDS);
    if (!empty($s['sitekey']) && !empty($s['secret'])){
        $token=isset($_POST['cf-turnstile-response'])&&is_string($_POST['cf-turnstile-response'])?sanitize_text_field(wp_unslash($_POST['cf-turnstile-response'])):'';
        if (!$token || strlen($token)>2048) woct_submission_error('Please complete the security check.');
        // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Optional configured Turnstile service; server-side verification is required, see readme External services.
        $response=wp_safe_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['timeout'=>10,'redirection'=>0,'body'=>['secret'=>$s['secret'],'response'=>$token]]);
        $result=is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200?[]:json_decode(wp_remote_retrieve_body($response),true);
        if(!is_array($result)||empty($result['success']) || ($result['action']??'')!=='woct_testimonial') woct_submission_error('Security verification failed. Please try again.',403);
    }
    $name=isset($_POST['full_name'])&&is_string($_POST['full_name'])?sanitize_text_field(wp_unslash($_POST['full_name'])):'';
    $position=isset($_POST['position'])&&is_string($_POST['position'])?sanitize_text_field(wp_unslash($_POST['position'])):'';
    $review=isset($_POST['testimonial'])&&is_string($_POST['testimonial'])?sanitize_textarea_field(wp_unslash($_POST['testimonial'])):'';
    $rating=isset($_POST['rating'])&&is_string($_POST['rating'])?sanitize_text_field(wp_unslash($_POST['rating'])):'';
    $service=isset($_POST['service'])&&is_string($_POST['service'])?absint($_POST['service']):0;
    $consent=isset($_POST['consent'])&&is_string($_POST['consent'])?sanitize_text_field(wp_unslash($_POST['consent'])):'';
    $tax=woct_submission_taxonomy();
    if (!$name || !$review || strlen($name)>480 || strlen($position)>720 || strlen($review)>20000 || !in_array($rating,['1','2','3','4','5'],true) || !$tax || !$service || !term_exists($service,$tax) || $consent!=='1') woct_submission_error('Please complete all required fields.');
    $photo=''; $mime='';
    if(isset($_FILES['photo'])){
        if(!is_array($_FILES['photo'])||!isset($_FILES['photo']['error'])||!is_int($_FILES['photo']['error'])) woct_submission_error('Invalid photo upload.');
        $upload_error=(int)$_FILES['photo']['error'];
        if($upload_error!==UPLOAD_ERR_NO_FILE){
            // The original upload path is verified by PHP, not a user-specified file path.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- is_uploaded_file verifies the PHP upload path before reading.
            $path=isset($_FILES['photo']['tmp_name'])&&is_string($_FILES['photo']['tmp_name'])?$_FILES['photo']['tmp_name']:'';
            if($upload_error!==UPLOAD_ERR_OK||!$path||!is_uploaded_file($path)) woct_submission_error('Please choose an image smaller than 2 MB.');
            $size=filesize($path);
            if($size===false||$size<1||$size>2*1024*1024) woct_submission_error('Please choose an image smaller than 2 MB.');
            $info=@getimagesize($path); $mime=$info['mime']??'';
            if (!$info || !in_array($mime,['image/jpeg','image/png','image/webp'],true) || $info[0]>4096 || $info[1]>4096) woct_submission_error('Please choose a JPG, PNG or WebP image no larger than 4096 pixels per side.');
            // Re-encode before storing, stripping original metadata and appended data.
            require_once ABSPATH.'wp-admin/includes/file.php';
            $editor=wp_get_image_editor($path); if(is_wp_error($editor)) woct_submission_error('This image could not be processed.');
            if($info[0]>1000 || $info[1]>1000){$resized=$editor->resize(1000,1000,false);if(is_wp_error($resized))woct_submission_error('This image could not be resized.');}
            $temp=wp_tempnam('wocet-photo.jpg'); if(!$temp) woct_submission_error('Image processing is temporarily unavailable.');
            $saved=$editor->save($temp,'image/jpeg');
            if(is_wp_error($saved)){wp_delete_file($temp);woct_submission_error('This image could not be processed.');}
            $bytes=file_get_contents($saved['path']); wp_delete_file($saved['path']); if($saved['path']!==$temp) wp_delete_file($temp);
            if(!$bytes || strlen($bytes)>2*1024*1024) woct_submission_error('This image could not be processed.');
            $photo=base64_encode($bytes);
        }
    }
    $id=wp_insert_post(wp_slash(['post_type'=>'woc_testimonial','post_status'=>'pending','post_title'=>$name,'post_content'=>$review,'meta_input'=>['_wocet_position'=>$position,'_wocet_rating'=>$rating,'_wocet_verified'=>'0','_wocet_footer_left'=>'','_wocet_footer_right'=>'','_wocet_public_submission'=>'1','_wocet_consent'=>current_time('mysql',true)]]),true);
    if(is_wp_error($id)||!$id) woct_submission_error('Unable to save your testimonial. Please try again.',500);
    $assigned=wp_set_object_terms($id,[$service],$tax,false);
    if(is_wp_error($assigned)){wp_delete_post($id,true);woct_submission_error('Unable to save your selected service.',500);}
    if($photo && !add_post_meta($id,'_wocet_pending_photo',$photo,true)){wp_delete_post($id,true);woct_submission_error('Unable to save your photo.',500);}
    $email=$s['email']?:get_option('admin_email');
    wp_mail($email,'New testimonial awaiting review',"A new testimonial is awaiting moderation.\n\n".admin_url('post.php?post='.$id.'&action=edit'));
    wp_send_json_success(['message'=>'Thank you! Your testimonial has been submitted for review.']);
}
// Show the private photo only to administrators who can edit the record.
add_action('add_meta_boxes_woc_testimonial',function(){
    add_meta_box('woct_submission_details','Frontend Submission',function($post){
        if(!get_post_meta($post->ID,'_wocet_public_submission',true)){echo '<p>Manually entered testimonial.</p>';return;}
        echo '<p>Publication consent recorded: '.esc_html(get_post_meta($post->ID,'_wocet_consent',true)).' UTC.</p>';
        $photo=get_post_meta($post->ID,'_wocet_pending_photo',true);
        if($photo && current_user_can('edit_post',$post->ID)) echo '<p>Private submitted photo (added to Media Library on publication unless a featured image is already set).</p><img style="max-width:220px;height:auto" alt="Submitted client photo" src="data:image/jpeg;base64,'.esc_attr($photo).'">';
    },'woc_testimonial','side');
});
add_action('transition_post_status',function($new,$old,$post){
    // Keep pending photos private until the testimonial is published without a password.
    if($new!=='publish'||$post->post_type!=='woc_testimonial'||''!==(string)$post->post_password) return;
    $photo=get_post_meta($post->ID,'_wocet_pending_photo',true); if(!$photo) return;
    if(has_post_thumbnail($post->ID)){delete_post_meta($post->ID,'_wocet_pending_photo');return;}
    $bytes=base64_decode($photo,true); if(!$bytes)return;
    $upload=wp_upload_bits('testimonial-'.wp_generate_uuid4().'.jpg',null,$bytes);
    if(!empty($upload['error']))return;
    $attachment=wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>sanitize_text_field($post->post_title),'post_status'=>'inherit'],$upload['file'],$post->ID,true);
    if(is_wp_error($attachment)||!$attachment){wp_delete_file($upload['file']);return;}
    require_once ABSPATH.'wp-admin/includes/image.php';
    wp_update_attachment_metadata($attachment,wp_generate_attachment_metadata($attachment,$upload['file']));
    if(set_post_thumbnail($post->ID,$attachment))delete_post_meta($post->ID,'_wocet_pending_photo');
    else wp_delete_attachment($attachment,true);
},10,3);


/** Display pending testimonials on the top-level WordPress admin menu. */
add_action('admin_menu', function () {
    if (!current_user_can('edit_posts')) return;
    $counts = wp_count_posts('woc_testimonial');
    $pending = isset($counts->pending) ? absint($counts->pending) : 0;
    if (!$pending) return;
    global $menu;
    foreach ($menu as &$item) {
        if (!isset($item[2]) || $item[2] !== 'edit.php?post_type=woc_testimonial') continue;
        /* translators: %s: number of testimonials awaiting moderation. */
        $label = sprintf(_n('%s pending testimonial', '%s pending testimonials', $pending, 'woc-testimonials'), number_format_i18n($pending));
        $item[0] .= ' <span class="awaiting-mod count-' . esc_attr($pending) . '"><span class="pending-count" aria-hidden="true">' . esc_html(number_format_i18n($pending)) . '</span><span class="screen-reader-text">' . esc_html($label) . '</span></span>';
        break;
    }
    unset($item);
}, 99);

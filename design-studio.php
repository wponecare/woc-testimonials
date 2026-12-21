<?php
defined('ABSPATH') || exit;

function woct_studio_url($id=0) {
    return add_query_arg(['post_type'=>'woc_testimonial','page'=>'woct-design-studio','display'=>absint($id)],admin_url('edit.php'));
}
add_action('admin_menu',function(){
    $GLOBALS['woct_studio_hook']=add_submenu_page('edit.php?post_type=woc_testimonial','Design Studio','Design Studio','edit_posts','woct-design-studio','woct_studio_page');
},30);
// Intercept the native editor entry points before WordPress creates an auto-draft
// or starts rendering. Leave other post types and destructive/POST actions alone.
add_action('load-post-new.php',function(){
    $method=isset($_SERVER['REQUEST_METHOD'])&&is_string($_SERVER['REQUEST_METHOD'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])):'';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only route selection; creation requires the studio save nonce.
    $type=isset($_GET['post_type'])&&is_string($_GET['post_type'])?sanitize_key(wp_unslash($_GET['post_type'])):'';
    if($method!=='GET'||$type!=='woct_display') return;
    if(!current_user_can('edit_posts')) return;
    wp_safe_redirect(woct_studio_url()); exit;
});
add_action('load-post.php',function(){
    $method=isset($_SERVER['REQUEST_METHOD'])&&is_string($_SERVER['REQUEST_METHOD'])?sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])):'';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only native editor route.
    $action=isset($_GET['action'])&&is_string($_GET['action'])?sanitize_key(wp_unslash($_GET['action'])):'edit';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only editor-selection flag.
    $native=isset($_GET['woct_native'])&&is_string($_GET['woct_native'])?sanitize_key(wp_unslash($_GET['woct_native'])):'';
    if($method!=='GET'||$action!=='edit'||$native==='1') return;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only ID; woct_studio_post enforces edit access.
    $id=isset($_GET['post'])&&is_string($_GET['post'])?absint($_GET['post']):0;
    if(!woct_studio_post($id)) return;
    wp_safe_redirect(woct_studio_url($id)); exit;
});
add_filter('post_row_actions',function($actions,$post){
    if($post->post_type==='woct_display' && current_user_can('edit_post',$post->ID) && !in_array($post->post_status,['trash','auto-draft'],true)) {
        $actions['edit']='<a href="'.esc_url(woct_studio_url($post->ID)).'">Edit in Design Studio</a>';
    }
    return $actions;
},10,2);
function woct_studio_post($id) {
    $post=$id?get_post($id):null;
    return $post && $post->post_type==='woct_display' && !in_array($post->post_status,['trash','auto-draft'],true) && current_user_can('edit_post',$id)?$post:null;
}
add_action('admin_enqueue_scripts',function($hook){
    if($hook!==($GLOBALS['woct_studio_hook']??null)) return;
    wp_enqueue_style('woct-studio',WOCT_URL.'assets/design-studio.css',[],WOCT_VERSION);
    wp_enqueue_script('woct-studio',WOCT_URL.'assets/design-studio.js',[],WOCT_VERSION,true);
    $assets=[];
    foreach(['testimonials.css','displays.css','testimonials.js','directory.js','submissions.css','submissions.js'] as $file) $assets[$file]=add_query_arg('ver',WOCT_VERSION,WOCT_URL.'assets/'.$file);
    wp_localize_script('woct-studio','WOCTStudio',['ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('woct_studio_preview'),'assets'=>$assets,'palettes'=>woct_palettes(),'url'=>woct_studio_url()]);
});
add_action('wp_ajax_woct_studio_preview',function(){
    check_ajax_referer('woct_studio_preview','preview_nonce');
    $id=isset($_POST['display_id'])&&is_scalar($_POST['display_id'])?absint($_POST['display_id']):0;
    if(!current_user_can('edit_posts') || ($id&&!woct_studio_post($id))) wp_send_json_error(['message'=>'Access denied.'],403);
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- All nested fields validated by woct_clean_display before rendering or storage.
    $raw=isset($_POST['woct_display'])&&is_array($_POST['woct_display'])?wp_unslash($_POST['woct_display']):[];
    $s=woct_clean_display($raw);
    $html=woct_render_display($s,true);
    if($s['mode']==='directory'&&$s['show_submit']) {
        ob_start(); woct_submission_dialog(true); $html.=ob_get_clean();
    }
    wp_send_json_success(['html'=>$html]);
});
add_action('admin_post_woct_save_studio',function(){
    check_admin_referer('woct_save_studio');
    if(!current_user_can('edit_posts')) wp_die('Access denied.','',['response'=>403]);
    $id=isset($_POST['display_id'])&&is_scalar($_POST['display_id'])?absint($_POST['display_id']):0;
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- All nested fields validated by woct_clean_display before rendering or storage.
    $raw=isset($_POST['woct_display'])&&is_array($_POST['woct_display'])?wp_unslash($_POST['woct_display']):null;
    if(!$raw || ($id&&!woct_studio_post($id))) wp_die('Invalid display.');
    $title=isset($_POST['display_title'])&&is_string($_POST['display_title'])?sanitize_text_field(wp_unslash($_POST['display_title'])):'';
    $new_display=!$id;
    $publish_existing=$id&&isset($_POST['woct_publish_display'])&&is_string($_POST['woct_publish_display'])&&sanitize_key(wp_unslash($_POST['woct_publish_display']))==='1';
    if($publish_existing && (!current_user_can('publish_posts') || !in_array(get_post_status($id),['draft','pending'],true))) wp_die('Publishing permission or valid draft status is required.','',['response'=>403]);
    if($id) {
        if($title!=='') {
            $result=wp_update_post(wp_slash(['ID'=>$id,'post_title'=>$title]),true);
            if(is_wp_error($result)) wp_die(esc_html($result->get_error_message()));
        }
    } else {
        if(!current_user_can('publish_posts')) wp_die('Publishing permission is required to create a display.');
        $id=wp_insert_post(wp_slash(['post_type'=>'woct_display','post_title'=>$title?:'Testimonial Display','post_status'=>'draft']),true);
        if(is_wp_error($id)||!$id) wp_die('Unable to create the display.');
    }
    $clean=woct_clean_display($raw);
    $saved=update_post_meta($id,'_woct_display_settings',$clean);
    if(!$saved && get_post_meta($id,'_woct_display_settings',true)!=$clean) wp_die('Unable to save display settings.');
    if($new_display||$publish_existing) {
        $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
        if(is_wp_error($result)||!$result) wp_die('Display settings saved, but publishing failed.');
    }
    wp_safe_redirect(add_query_arg('saved','1',woct_studio_url($id))); exit;
});
function woct_studio_select($key,$label,$options,$value) {
    echo '<label class="wocts-field"><span>'.esc_html($label).'</span><select name="woct_display['.esc_attr($key).']">';
    foreach($options as $k=>$v) echo '<option value="'.esc_attr($k).'" '.selected($value,$k,false).'>'.esc_html($v).'</option>';
    echo '</select></label>';
}
function woct_studio_num($name,$label,$value,$min,$max,$step=1) {
    echo '<label class="wocts-field wocts-range"><span>'.esc_html($label).'<output>'.esc_html($value).'</output></span><input type="range" name="'.esc_attr($name).'" min="'.esc_attr($min).'" max="'.esc_attr($max).'" step="'.esc_attr($step).'" value="'.esc_attr($value).'"></label>';
}
function woct_studio_exact_number($key,$label,$value,$min,$max,$description='') {
    echo '<label class="wocts-field wocts-exact-number"><span>'.esc_html($label).'</span><input type="number" inputmode="numeric" name="woct_display['.esc_attr($key).']" value="'.esc_attr($value).'" min="'.esc_attr($min).'" max="'.esc_attr($max).'" step="1" required>';
    if($description!=='') echo '<small class="description">'.esc_html($description).'</small>';
    echo '</label>';
}
function woct_studio_toggle($key,$label,$s) {
    echo '<label class="wocts-toggle"><span>'.esc_html($label).'</span><input type="checkbox" name="woct_display['.esc_attr($key).']" value="1" '.checked($s[$key],1,false).'></label>';
}
function woct_studio_page() {
    if(!current_user_can('edit_posts')) return;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only selection checked against per-post capability.
    $id=isset($_GET['display'])&&is_string($_GET['display'])?absint($_GET['display']):0;
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status message from save redirect.
    $saved_notice=isset($_GET['saved'])&&is_string($_GET['saved'])&&sanitize_key(wp_unslash($_GET['saved']))==='1';
    $post=woct_studio_post($id);
    if($id&&!$post) {echo '<div class="notice notice-error"><p>Display not found or inaccessible.</p></div>';return;}
    $s=$post?woct_display_settings($id):woct_clean_display([],true);
    $posts=get_posts(['post_type'=>'woct_display','post_status'=>['publish','draft','pending','private','future'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']);
    $groups=['General','Card','Typography','Profile & Rating','Navigation','Content','Directory'];
    $palettes=woct_palettes();
    ?>
    <div class="wrap wocts">
    <form id="wocts-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('woct_save_studio'); ?>
    <input type="hidden" name="action" value="woct_save_studio">
    <input type="hidden" name="display_id" value="<?php echo esc_attr($id); ?>">
    <input type="hidden" name="woct_display[preset]" value="<?php echo esc_attr($s['preset']); ?>">
    <header class="wocts-head"><div class="wocts-brand"><span class="wocts-icon dashicons dashicons-format-quote"></span><div><h1>Testimonials Design Studio <span>Visual Editor</span></h1><p>Customize your reusable testimonial displays with live previews.</p></div></div><div class="wocts-actions"><a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=woct_display')); ?>">All Displays</a><span id="wocts-save-state" role="status"><?php echo $saved_notice?'Changes saved':($post?'Saved configuration':'New display'); ?></span><button type="button" class="button" id="wocts-reset">Reset changes</button><button class="button button-primary" type="submit"><?php echo $post?'Save Display':'Create &amp; Publish'; ?></button></div></header>
    <section class="wocts-panel wocts-select-display">
    <label>Display <select id="wocts-display-picker"><option value="0" <?php selected($id,0); ?>>Create a new display</option><?php foreach($posts as $item) if(current_user_can('edit_post',$item->ID)): ?><option value="<?php echo esc_attr($item->ID); ?>" <?php selected($id,$item->ID); ?>><?php echo esc_html($item->post_title?:'(Untitled)'); ?></option><?php endif; ?></select></label>
    <label>Display name <input required name="display_title" value="<?php echo esc_attr($post?$post->post_title:'New Testimonial Display'); ?>"></label>
    <?php if($post&&$post->post_status==='publish'): ?><div class="wocts-shortcode"><code><?php echo esc_html('[woc_testimonials id="'.$id.'"]'); ?></code><button type="button" class="button" id="wocts-copy">Copy shortcode</button><a href="<?php echo esc_url(add_query_arg('woct_native','1',get_edit_post_link($id,'raw'))); ?>">Manage status</a></div><?php elseif($post): ?>
        <div class="wocts-shortcode"><span>Shortcode inactive (<?php echo esc_html($post->post_status); ?>)</span>
        <?php if(in_array($post->post_status,['draft','pending'],true)&&current_user_can('publish_posts')): ?><button class="button button-primary" type="submit" name="woct_publish_display" value="1">Save &amp; Publish</button><?php endif; ?>
        <a href="<?php echo esc_url(add_query_arg('woct_native','1',get_edit_post_link($id,'raw'))); ?>">Manage status</a></div>
    <?php endif; ?>
    </section>
    <section class="wocts-panel"><div class="wocts-preset-heading"><strong>Design presets</strong><span id="wocts-preset-label"><?php echo esc_html(woct_presets()[$s['preset']]); ?></span></div>
    <div class="wocts-presets"><?php foreach(woct_presets() as $key=>$label): $p=$palettes[$key]; ?>
        <button type="button" class="wocts-preset" data-preset="<?php echo esc_attr($key); ?>" aria-pressed="<?php echo $s['preset']===$key?'true':'false'; ?>" style="<?php echo esc_attr(woct_appearance_css(woct_clean_appearance([],$key))); ?>">
        <span class="wocts-mini"><span class="wocts-mini-card"><i></i><b></b><em>★★★★★</em><small></small><small></small></span><span class="wocts-mini-card"><i></i><b></b><em>★★★★★</em><small></small><small></small></span></span>
        <span class="wocts-preset-name"><?php echo esc_html($label); ?></span><span class="wocts-swatches"><i></i><i></i><i></i></span></button>
    <?php endforeach; ?></div><p class="description">Presets apply a color palette without changing the layout or testimonials. Customize any color afterward.</p></section>
    <div class="wocts-workspace">
    <aside class="wocts-panel wocts-controls">
    <label class="wocts-component">Customize component<select id="wocts-component"><?php foreach($groups as $g): ?><option><?php echo esc_html($g); ?></option><?php endforeach; ?></select></label>
    <div class="wocts-group" data-component="General"><h2>Layout &amp; spacing</h2>
    <?php woct_studio_select('mode','Display mode',['carousel'=>'Carousel','grid'=>'Grid','single'=>'Single','directory'=>'Searchable Directory'],$s['mode']); woct_studio_select('layout','Card layout',woct_layouts(),$s['layout']);
    foreach(['desktop'=>['Desktop columns',1,6],'tablet'=>['Tablet columns',1,4],'mobile'=>['Mobile columns',1,2],'gap'=>['Card gap (px)',0,80]] as $k=>$spec) woct_studio_num('woct_display['.$k.']',$spec[0],$s[$k],$spec[1],$spec[2]); ?>
    </div>
    <?php foreach(['Card','Typography','Profile & Rating','Navigation'] as $group): ?>
    <div class="wocts-group" data-component="<?php echo esc_attr($group); ?>" hidden><h2><?php echo esc_html($group); ?></h2>
    <?php foreach(woct_style_schema() as $key=>$spec): if($spec[0]!==$group) continue;
        $value=$s['appearance'][$key];$name='woct_display[appearance]['.$key.']';
        if($spec[2]==='number') woct_studio_num($name,$spec[1],$value,$spec[3],$spec[4]);
        elseif($spec[2]==='color') echo '<label class="wocts-field wocts-color"><span>'.esc_html($spec[1]).'</span><span><output>'.esc_html($value).'</output><input type="color" name="'.esc_attr($name).'" value="'.esc_attr($value).'"></span></label>';
        else {echo '<label class="wocts-field"><span>'.esc_html($spec[1]).'</span><select name="'.esc_attr($name).'">';foreach($spec[3] as $k=>$v) echo '<option value="'.esc_attr($k).'" '.selected($value,$k,false).'>'.esc_html($v).'</option>';echo '</select></label>';}
    endforeach;
    if($group==='Profile & Rating') foreach(['show_photo'=>'Client photo','show_position'=>'Position / business','show_rating'=>'Rating stars','show_quote'=>'Quote icon'] as $k=>$v) woct_studio_toggle($k,$v,$s);
    if($group==='Navigation') {foreach(['arrows'=>'Carousel arrows','dots'=>'Pagination dots','autoplay'=>'Autoplay (published display)'] as $k=>$v) woct_studio_toggle($k,$v,$s);woct_studio_num('woct_display[delay]','Autoplay delay (ms)',$s['delay'],1500,30000,100);}
    ?></div><?php endforeach; ?>
    <div class="wocts-group" data-component="Content" hidden><h2>Content &amp; visibility</h2>
    <?php woct_studio_select('source','Review source',['all'=>'All published testimonials','selected'=>'Selected testimonial IDs'],$s['source']);
    ?><label class="wocts-field"><span>Selected testimonial IDs</span><input name="woct_display[selected_ids]" value="<?php echo esc_attr($s['selected_ids']); ?>" placeholder="12, 34, 56"><small class="description">Enter comma-separated IDs from All Testimonials. Used only with the selected IDs source.</small></label><?php
    woct_studio_exact_number('max_items','Number of testimonials to display',$s['max_items'],1,500,'Total review limit (1–500), not columns or slides per view. Single mode always shows one. Fewer reviews appear if fewer match your selection.');
    $terms=get_terms(['taxonomy'=>'woc_testimonial_category','hide_empty'=>false]);$choices=[0=>'All services'];if(!is_wp_error($terms)) foreach($terms as $term) $choices[$term->term_id]=$term->name;
    woct_studio_select('service','Service filter',$choices,$s['service']);
    woct_studio_select('sort','Sort order',['menu'=>'Manual order / title','newest'=>'Newest first','oldest'=>'Oldest first','name'=>'Client name'],$s['sort']);
    woct_studio_select('truncate','Review length',['words'=>'Truncate by words','none'=>'Show full review'],$s['truncate']);
    woct_studio_num('woct_display[max_words]','Truncation words',$s['max_words'],5,1000);
    woct_studio_toggle('show_verified','Verified label',$s);woct_studio_toggle('show_footer','Footer labels',$s); ?>
    </div>
    <div class="wocts-group" data-component="Directory" hidden><h2>Directory settings</h2>
    <p class="description">Applies to the searchable directory display mode.</p>
    <?php woct_studio_exact_number('initial','Reviews per Load More batch',$s['initial'],1,50,'Number initially displayed and added per Load More click, within the overall review limit.');woct_studio_toggle('show_submit','Submission button',$s); ?>
    </div></aside>
    <section class="wocts-panel wocts-preview"><header><div><span class="wocts-live-dot"></span> <strong>Live Preview</strong> <span id="wocts-preview-state" role="status"></span></div><div class="wocts-devices" aria-label="Preview viewport"><button type="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop"></span> Desktop</button><button type="button" data-device="tablet" aria-pressed="false"><span class="dashicons dashicons-tablet"></span> Tablet</button><button type="button" data-device="mobile" aria-pressed="false"><span class="dashicons dashicons-smartphone"></span> Mobile</button></div></header>
    <div class="wocts-canvas"><div id="wocts-frame-wrap"><iframe id="wocts-frame" title="Testimonial display preview" sandbox="allow-scripts"></iframe></div></div>
    <footer>Preview uses published reviews where available. Sample reviews are only shown when no published reviews match. Theme styles may affect the published display.</footer></section>
    </div></form></div>
    <?php
}

<?php
defined('ABSPATH') || exit;

/* Reuse the existing review CPT, taxonomy and metadata. Displays are independent
 * published configuration records and never contain private submission data. */
add_action('init', function() {
    register_taxonomy('woc_testimonial_category', ['woc_testimonial'], [
        'labels'=>['name'=>'Testimonial Services','singular_name'=>'Testimonial Service'],
        'public'=>false,'show_ui'=>true,'show_admin_column'=>true,'show_in_rest'=>true,
        'hierarchical'=>true,'rewrite'=>false,'query_var'=>false
    ]);
    register_post_type('woct_display', [
        'labels'=>['name'=>'Displays','singular_name'=>'Testimonial Display','add_new_item'=>'Create Testimonial Display','edit_item'=>'Edit Testimonial Display','all_items'=>'Displays'],
        'public'=>false,'show_ui'=>true,'show_in_menu'=>'edit.php?post_type=woc_testimonial',
        'publicly_queryable'=>false,'exclude_from_search'=>true,'show_in_rest'=>false,
        'supports'=>['title'],'rewrite'=>false,'query_var'=>false,'has_archive'=>false,
    ]);
}, 20);

function woct_layouts() {
    return ['classic'=>'Classic Card','minimal'=>'Minimal Quote','centered'=>'Centered Profile','horizontal'=>'Horizontal Card','editorial'=>'Featured Editorial','compact'=>'Compact Review','list'=>'Review List'];
}
function woct_presets() { return ['light'=>'Modern Light','dark'=>'Modern Dark','electric'=>'Electric','neutral'=>'Neutral','ocean'=>'Ocean','forest'=>'Forest','slate'=>'Slate','sunset'=>'Sunset','midnight'=>'Midnight','blue'=>'Professional Blue']; }
function woct_display_defaults() {
    return ['mode'=>'carousel','layout'=>'classic','preset'=>'light','source'=>'all','selected_ids'=>'','service'=>0,'sort'=>'menu','max_items'=>20,'desktop'=>3,'tablet'=>2,'mobile'=>1,'gap'=>24,'initial'=>6,'max_words'=>45,'truncate'=>'words','arrows'=>1,'dots'=>1,'autoplay'=>0,'delay'=>5500,'show_photo'=>1,'show_position'=>1,'show_rating'=>1,'show_quote'=>1,'show_verified'=>1,'show_footer'=>1,'show_submit'=>0];
}
function woct_display_settings($id) {
    $stored = get_post_meta($id, '_woct_display_settings', true);
    return woct_clean_display(is_array($stored) ? $stored : [], true);
}
function woct_clean_display($raw, $use_defaults = false) {
    $defaults = woct_display_defaults();
    $raw = is_array($raw) ? $raw : [];
    $out = $defaults;
    $choices = [
        'mode'=>['carousel','grid','single','directory'],
        'layout'=>array_keys(woct_layouts()),'preset'=>array_keys(woct_presets()),
        'source'=>['all','selected'],'sort'=>['menu','newest','oldest','name'],
        'truncate'=>['words','none']
    ];
    foreach ($choices as $key=>$valid) if (isset($raw[$key]) && is_string($raw[$key]) && in_array($raw[$key], $valid, true)) $out[$key]=$raw[$key];
    $ranges = ['service'=>[0,PHP_INT_MAX],'max_items'=>[1,500],'desktop'=>[1,6],'tablet'=>[1,4],'mobile'=>[1,2],'gap'=>[0,80],'initial'=>[1,50],'max_words'=>[5,1000],'delay'=>[1500,30000]];
    foreach ($ranges as $key=>$bounds) if (isset($raw[$key]) && is_scalar($raw[$key])) $out[$key]=max($bounds[0], min($bounds[1], absint($raw[$key])));
    foreach (['arrows','dots','autoplay','show_photo','show_position','show_rating','show_quote','show_verified','show_footer','show_submit'] as $key) {
        $out[$key]=!empty($raw[$key]) ? 1 : ($use_defaults && !array_key_exists($key,$raw) ? $defaults[$key] : 0);
    }
    if (isset($raw['selected_ids']) && is_string($raw['selected_ids'])) {
        $out['selected_ids']=implode(',',array_slice(array_unique(array_filter(array_map('absint',preg_split('/[\s,]+/',substr($raw['selected_ids'],0,6000))))),0,500));
    }
    $out['appearance']=woct_clean_appearance($raw['appearance']??[], $out['preset'], $out['layout']);
    return $out;
}
add_action('add_meta_boxes_woct_display', function(){
    add_meta_box('woct_display_config','Display Configuration','woct_display_editor','woct_display','normal','high');
    add_meta_box('woct_display_shortcode','Shortcode & Saved Preview','woct_display_preview','woct_display','normal','default');
});
function woct_display_editor($post) {
    $s=woct_display_settings($post->ID);
    wp_nonce_field('woct_save_display','woct_display_nonce');
    echo '<p><a class="button button-primary" href="'.esc_url(woct_studio_url($post->post_status==='auto-draft'?0:$post->ID)).'">Open Visual Design Studio</a></p>';
    $selects = [
        'mode'=>['Display mode',['carousel'=>'Carousel','grid'=>'Grid','single'=>'Single','directory'=>'Searchable Directory']],
        'layout'=>['Card layout',woct_layouts()],
        'preset'=>['Design preset',woct_presets()],
        'source'=>['Source',['all'=>'All published testimonials','selected'=>'Selected testimonial IDs']],
        'sort'=>['Sort order',['menu'=>'Manual order / title','newest'=>'Newest first','oldest'=>'Oldest first','name'=>'Client name']],
        'truncate'=>['Text truncation',['words'=>'Words','none'=>'Full testimonial']]
    ];
    echo '<p class="description">Create a reusable display. Publish it to enable its shortcode. All settings below apply only to this display.</p><div class="woct-display-fields">';
    foreach ($selects as $key=>$spec) {
        echo '<label><strong>'.esc_html($spec[0]).'</strong><select name="woct_display['.esc_attr($key).']">';
        foreach ($spec[1] as $value=>$label) echo '<option value="'.esc_attr($value).'" '.selected($s[$key],$value,false).'>'.esc_html($label).'</option>';
        echo '</select></label>';
    }
    echo '<label><strong>Selected testimonial IDs</strong><input type="text" name="woct_display[selected_ids]" value="'.esc_attr($s['selected_ids']).'" placeholder="12, 34, 56"><span class="description">Comma-separated IDs from the testimonials list. Used when Source is Selected.</span></label>';
    $terms=get_terms(['taxonomy'=>'woc_testimonial_category','hide_empty'=>false]);
    echo '<label><strong>Service filter</strong><select name="woct_display[service]"><option value="0">All services</option>';
    if (!is_wp_error($terms)) foreach ($terms as $term) echo '<option value="'.esc_attr($term->term_id).'" '.selected($s['service'],$term->term_id,false).'>'.esc_html($term->name).'</option>';
    echo '</select></label>';
    $numbers=['max_items'=>['Maximum loaded testimonials',1,500],'desktop'=>['Desktop columns',1,6],'tablet'=>['Tablet columns',1,4],'mobile'=>['Mobile columns',1,2],'gap'=>['Card gap (px)',0,80],'initial'=>['Directory initial / Load More count',1,50],'max_words'=>['Truncation words',5,1000],'delay'=>['Autoplay delay (ms)',1500,30000]];
    foreach ($numbers as $key=>$spec) echo '<label><strong>'.esc_html($spec[0]).'</strong><input type="number" min="'.esc_attr($spec[1]).'" max="'.esc_attr($spec[2]).'" name="woct_display['.esc_attr($key).']" value="'.esc_attr($s[$key]).'"></label>';
    echo '</div><div class="woct-display-switches">';
    foreach (['arrows'=>'Carousel arrows','dots'=>'Pagination dots','autoplay'=>'Autoplay','show_photo'=>'Client photo','show_position'=>'Position / business','show_rating'=>'Rating stars','show_quote'=>'Quote icon','show_verified'=>'Verified label','show_footer'=>'Footer labels','show_submit'=>'Directory submission button'] as $key=>$label)
        echo '<label><input type="checkbox" name="woct_display['.esc_attr($key).']" value="1" '.checked($s[$key],1,false).'> '.esc_html($label).'</label>';
    echo '</div>';
}
function woct_display_preview($post) {
    if ($post->post_status !== 'publish') { echo '<p>Publish this display to generate its active shortcode and preview.</p>'; return; }
    $code='[woc_testimonials id="'.absint($post->ID).'"]';
    echo '<p><code>'.esc_html($code).'</code></p><p class="description">Preview of the last saved configuration. Update this display to preview changes.</p>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes dynamic values and emits local SVG markup.
    echo woct_render_display(woct_display_settings($post->ID), true);
}
add_action('save_post_woct_display',function($id){
    if (!isset($_POST['woct_display_nonce']) || !is_string($_POST['woct_display_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woct_display_nonce'])),'woct_save_display') || !current_user_can('edit_post',$id) || wp_is_post_revision($id) || wp_is_post_autosave($id)) return;
    if (isset($_POST['woct_display']) && is_array($_POST['woct_display'])) {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nested values are immediately passed through woct_clean_display schema validation before saving.
        $raw=wp_unslash($_POST['woct_display']);
        $old=woct_display_settings($id);
        if (!isset($raw['appearance']) && ($raw['preset']??'')===$old['preset']) $raw['appearance']=$old['appearance'];
        update_post_meta($id,'_woct_display_settings',woct_clean_display($raw));
    }
});
add_filter('manage_woct_display_posts_columns',function($columns){$columns['woct_mode']='Display Mode';$columns['woct_shortcode']='Shortcode';return $columns;});
add_action('manage_woct_display_posts_custom_column',function($column,$id){
    if ($column==='woct_mode') echo esc_html(ucfirst(woct_display_settings($id)['mode']));
    if ($column==='woct_shortcode') echo 'publish'===get_post_status($id) ? '<code>'.esc_html('[woc_testimonials id="'.$id.'"]').'</code>' : 'Publish to activate';
},10,2);
add_filter('manage_woc_testimonial_posts_columns',function($columns){$columns['woct_id']='ID';return $columns;});
add_action('manage_woc_testimonial_posts_custom_column',function($column,$id){if ($column==='woct_id') echo esc_html((string)$id);},10,2);
add_action('admin_enqueue_scripts',function(){
    $screen=get_current_screen();
    if (!$screen || $screen->post_type!=='woct_display') return;
    wp_enqueue_style('woct-display-editor',WOCT_URL.'assets/display-editor.css',[],WOCT_VERSION);
    if ($screen->base==='post') woct_enqueue_display_assets(true);
});

function woct_enqueue_display_assets($directory=false) {
    // Registration is safe in both admin previews and frontend shortcodes.
    woct_register_assets();
    wp_enqueue_style('wocet-style');
    wp_enqueue_style('woct-display-style',WOCT_URL.'assets/displays.css',['wocet-style'],WOCT_VERSION);
    wp_enqueue_script('wocet-script');
    if ($directory) wp_enqueue_script('woct-directory',WOCT_URL.'assets/directory.js',[],WOCT_VERSION,true);
}
add_action('wp_enqueue_scripts',function(){
    if(!is_singular()) return;
    $id=get_queried_object_id();
    $content=(string)get_post_field('post_content',$id);
    $builder=get_post_meta($id,'_elementor_data',true);
    if(is_string($builder)) $content.=$builder;
    elseif(is_array($builder)) $content.=wp_json_encode($builder);
    foreach(['woc_testimonials','woc_testimonials_directory','wponecare_testimonials_directory'] as $tag) {
        if(strpos($content,'['.$tag)!==false) {woct_enqueue_display_assets(false);break;}
    }
},20);
function woct_display_posts($s) {
    $args=['post_type'=>'woc_testimonial','post_status'=>'publish','has_password'=>false,'posts_per_page'=>$s['mode']==='single'?1:$s['max_items'],'no_found_rows'=>true,'orderby'=>'menu_order title','order'=>'ASC'];
    if ($s['sort']==='name') $args['orderby']='title';
    if (in_array($s['sort'],['newest','oldest'],true)) {$args['orderby']='date';$args['order']=$s['sort']==='newest'?'DESC':'ASC';}
    if ($s['source']==='selected') {
        $ids=array_filter(array_map('absint',explode(',',$s['selected_ids'])));
        if (!$ids) return [];
        $args['post__in']=$ids;
        $args['orderby']='post__in';
    }
    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Term-filtered review query uses indexed relationships and bounded result count.
    if ($s['service']) $args['tax_query']=[['taxonomy'=>'woc_testimonial_category','field'=>'term_id','terms'=>[$s['service']]]];
    return get_posts($args);
}
function woct_display_item($post,$s,$directory=false,$hidden=false,$terms=[]) {
    $id=$post->ID;
    $sample=isset($post->woct_sample);
    $name=$sample?$post->post_title:get_the_title($id);
    $role=$sample?$post->role:get_post_meta($id,'_wocet_position',true);
    $raw=$sample?$post->rating:get_post_meta($id,'_wocet_rating',true);
    $rating=in_array((string)$raw,['1','2','3','4','5'],true)?(int)$raw:null;
    $verified=$sample?false:get_post_meta($id,'_wocet_verified',true)==='1';
    $left=$sample?'':(get_post_meta($id,'_wocet_footer_left',true) ?: 'Verified Client Review');
    $right=$sample?'Sample review':get_post_meta($id,'_wocet_footer_right',true);
    $content=trim(wp_strip_all_tags(strip_shortcodes($post->post_content)));
    $short=$s['truncate']==='words'?wp_trim_words($content,$s['max_words'],'…'):$content;
    $classes='wocet-item'.($directory?' woctd-card':'');
    $tag=$s['mode']==='carousel'?'div':'article';
    echo '<'.esc_html($tag).' class="'.esc_attr($classes).'"'.($s['mode']==='carousel'?' role="group" aria-roledescription="slide"':'');
    if ($directory) {
        $slugs=implode(' ',array_map(function($t){return $t->slug;},$terms));
        $search=$name.' '.$role.' '.$content.' '.implode(' ',array_map(function($t){return $t->name;},$terms));
        $search=function_exists('mb_strtolower')?mb_strtolower($search):strtolower($search);
        echo ' data-categories="'.esc_attr($slugs).'" data-search="'.esc_attr($search).'"'.($hidden?' hidden':'');
    }
    echo '><div class="wocet-header">';
    if ($s['show_photo']) {
        echo '<div class="wocet-avatar">';
        if (!$sample && has_post_thumbnail($id)) echo get_the_post_thumbnail($id,'thumbnail',['loading'=>'lazy','alt'=>'']);
        else echo '<svg viewBox="0 0 24 24" width="27" height="27" fill="none" stroke="'.esc_attr($s['appearance']['accent']).'" stroke-width="1.8" style="width:27px;height:27px;max-width:100%;flex:none" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 3.6-8 8-8s8 3 8 8"/></svg>';
        echo '</div>';
    }
    echo '<div class="wocet-person"><div class="wocet-name">'.esc_html($name).'</div>';
    if ($s['show_position'] && $role) echo '<div class="wocet-position">'.esc_html($role).'</div>';
    if ($s['show_rating'] && $rating!==null) {
        echo '<div class="wocet-rating" role="img" aria-label="'.esc_attr($rating.' out of 5 stars').'">';
        for ($i=1;$i<=5;$i++) echo '<svg viewBox="0 0 24 24" width="'.esc_attr($s['appearance']['star_size']).'" height="'.esc_attr($s['appearance']['star_size']).'" style="width:var(--woct-star-size,15px);height:var(--woct-star-size,15px);flex:none" fill="'.esc_attr($i<=$rating?$s['appearance']['star']:$s['appearance']['unfilled']).'" aria-hidden="true" class="'.($i<=$rating?'is-filled':'').'"><path d="m12 2 3.1 6.3 7 .9-5.1 5 .9 7-5.9-3.3-5.9 3.3.9-7-5.1-5 7-.9z"/></svg>';
        echo '</div>';
    }
    echo '</div>';
    if ($s['show_quote']) echo '<svg class="wocet-quote" viewBox="0 0 48 48" width="'.esc_attr($s['appearance']['quote_size']).'" height="'.esc_attr($s['appearance']['quote_size']).'" style="width:var(--woct-quote-size,29px);height:var(--woct-quote-size,29px);flex:none" fill="'.esc_attr($s['appearance']['accent']).'" aria-hidden="true"><path d="M19 11C10 18 8 25 8 34h14V20H14c1-3 4-6 7-8zM40 11c-9 7-11 14-11 23h14V20h-8c1-3 4-6 7-8z"/></svg>';
    echo '</div><div class="wocet-review-area"><div class="wocet-review" data-full="'.esc_attr($content).'" data-short="'.esc_attr($short).'">'.esc_html($short).'</div>';
    if ($short!==$content) echo '<button type="button" class="wocet-readmore" aria-expanded="false" data-more="Read More" data-less="Read Less">Read More</button>';
    echo '</div>';
    if (($s['show_verified'] && $verified) || ($s['show_footer'] && $right)) {
        echo '<div class="wocet-footer">';
        if ($s['show_verified'] && $verified) echo '<span class="wocet-footer-left">'.esc_html($left).'</span>';
        if ($s['show_footer'] && $right) echo '<span class="wocet-footer-right">'.esc_html($right).'</span>';
        echo '</div>';
    }
    echo '</'.esc_html($tag).'>';
}
function woct_render_display($s,$preview=false) {
    $s=woct_clean_display($s,true);
    $items=woct_display_posts($s);
    $directory=$s['mode']==='directory';
    $sample_preview=$preview&&!$items;
    if($sample_preview) {
        $examples=[
            ['Sample Client A','Creative business',5,'The experience was straightforward from beginning to end. Everything was explained clearly and the finished project exceeded our expectations. We appreciated the thoughtful attention to detail and the helpful communication throughout the process.'],
            ['Sample Client B','Online retailer',4,'A friendly team and a smooth process. We especially appreciated the practical recommendations and the clear updates along the way.'],
            ['Sample Client C','Independent professional',5,'The result was exactly what we needed. It was easy to get started and the entire experience felt personal and professional.'],
            ['Sample Client D','Small business',5,'Helpful advice, clear communication and a polished result. We would happily work together again.'],
            ['Sample Client E','Studio owner',4,'We appreciated the responsive service and the care given to our project.'],
            ['Sample Client F','Consultant',5,'Everything was organized and easy to understand. A great experience from start to finish.'],
            ['Sample Client G','Business owner',5,'The team made a complicated project feel simple.']
        ];
        foreach(array_slice($examples,0,$s['mode']==='single'?1:$s['max_items']) as $i=>$ex) $items[]=(object)['ID'=>-($i+1),'woct_sample'=>true,'post_title'=>$ex[0],'role'=>$ex[1],'rating'=>$ex[2],'post_content'=>$ex[3]];
    }
    if (!$items && !$directory) return $preview || current_user_can('edit_posts') ? '<p>No published testimonials match this display.</p>' : '';
    woct_enqueue_display_assets($directory);
    $uid=wp_unique_id('woct-');
    $style=sprintf('--wocet-desktop:%d;--wocet-tablet:%d;--wocet-mobile:%d;--wocet-gap:%dpx;',$s['desktop'],$s['tablet'],$s['mobile'],$s['gap']);
    $categories=[];$item_terms=[];
    if ($directory) foreach ($items as $item) {
        $terms=$sample_preview?[]:get_the_terms($item->ID,'woc_testimonial_category');
        $terms=is_array($terms)?$terms:[];
        $item_terms[$item->ID]=$terms;
        foreach ($terms as $term) $categories[$term->slug]=$term->name;
    }
    ob_start();
    if(!$preview&&!is_admin()&&did_action('wp_head')&&!wp_style_is('woct-display-style','done')) wp_print_styles(['woct-display-style']);
    ?>
    <?php if($sample_preview): ?><p style="font:12px system-ui;color:#566174;margin:0 0 14px">Sample content — preview only, not published.</p><?php endif; ?>
    <section class="woct-display woct-layout-<?php echo esc_attr($s['layout']); ?> woct-preset-<?php echo esc_attr($s['preset']); ?><?php echo $directory?' woctd':''; ?>" style="<?php echo esc_attr(woct_appearance_css($s['appearance'])); ?>" <?php if($directory): ?>data-woctd data-initial="<?php echo esc_attr($s['initial']); ?>"<?php endif; ?>>
    <?php if($directory): ?>
        <div class="woctd-toolbar"><div class="woctd-filters" role="group" aria-label="Filter testimonials">
            <button type="button" class="woctd-filter is-active" data-filter="all" aria-pressed="true"><span class="woctd-filter-name">All Reviews</span> <span><?php echo esc_html(count($items)); ?></span></button>
            <?php foreach($categories as $slug=>$name): ?><button type="button" class="woctd-filter" data-filter="<?php echo esc_attr($slug); ?>" aria-pressed="false"><span class="woctd-filter-name"><?php echo esc_html($name); ?></span></button><?php endforeach; ?>
        </div><label class="woctd-search-label"><span class="screen-reader-text">Search testimonials</span><input class="woctd-search" type="search" placeholder="Search testimonials…" autocomplete="off"></label></div>
        <div class="woctd-results" aria-live="polite"><span>Showing <strong data-visible><?php echo esc_html(min(count($items),$s['initial'])); ?></strong> of <strong data-matched><?php echo esc_html(count($items)); ?></strong> reviews<span data-in-category hidden> in <strong data-category-name></strong></span></span><button type="button" class="woctd-reset" hidden>Reset Filters</button></div>
    <?php endif; ?>
    <div id="<?php echo esc_attr($uid); ?>" class="wocet wocet--<?php echo esc_attr($directory?'grid':$s['mode']); ?>" style="<?php echo esc_attr($style); ?>" data-autoplay="<?php echo $s['autoplay'] && !$preview?'1':'0'; ?>" data-delay="<?php echo esc_attr($s['delay']); ?>">
        <div class="wocet-track" <?php if ($s['mode']==='carousel'): ?>tabindex="0" role="region" aria-roledescription="carousel" aria-label="Testimonials"<?php endif; ?>>
            <?php foreach ($items as $index=>$item) woct_display_item($item,$s,$directory,$directory&&$index>=$s['initial'],$item_terms[$item->ID]??[]); ?>
        </div>
        <?php if ($s['mode']==='carousel' && count($items)>1): ?>
        <div class="wocet-controls">
            <?php if($s['arrows']): ?><button class="wocet-arrow wocet-prev" style="width:var(--woct-arrow-size,36px);height:var(--woct-arrow-size,36px);min-width:0!important;min-height:0!important;padding:7px!important;border:1px solid var(--woct-border,#e2e8f0);border-radius:50%;background:var(--woct-bg,#fff);color:var(--woct-accent,#4f46e5);box-shadow:none;display:inline-flex;align-items:center;justify-content:center;flex:none" type="button" aria-label="Previous testimonials" aria-controls="<?php echo esc_attr($uid); ?>"><svg viewBox="0 0 24 24" width="18" height="18" style="width:18px;height:18px;flex:none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button><?php endif; ?>
            <?php if($s['dots']): ?><div class="wocet-dots" role="group" aria-label="Testimonial pages"></div><?php endif; ?>
            <?php if($s['arrows']): ?><button class="wocet-arrow wocet-next" style="width:var(--woct-arrow-size,36px);height:var(--woct-arrow-size,36px);min-width:0!important;min-height:0!important;padding:7px!important;border:1px solid var(--woct-border,#e2e8f0);border-radius:50%;background:var(--woct-bg,#fff);color:var(--woct-accent,#4f46e5);box-shadow:none;display:inline-flex;align-items:center;justify-content:center;flex:none" type="button" aria-label="Next testimonials" aria-controls="<?php echo esc_attr($uid); ?>"><svg viewBox="0 0 24 24" width="18" height="18" style="width:18px;height:18px;flex:none" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($directory): ?>
        <p class="woctd-empty" <?php echo $items?'hidden':''; ?>>No matching reviews.</p>
        <div class="woctd-load-wrap"><button type="button" class="woctd-load" <?php echo count($items)<=$s['initial']?'hidden':''; ?>>Load More Reviews</button><?php if($s['show_submit']) { if(!$preview||wp_doing_ajax()) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Button renderer escapes all dynamic attributes.
            echo woct_submission_button($s,$preview);
        } else echo '<button type="button" class="woctd-filter" disabled>Leave a Testimonial</button>'; } ?></div>
    <?php endif; ?>
    </section>
    <?php
    return ob_get_clean();
}
add_shortcode('woc_testimonials',function($atts){
    $atts=shortcode_atts(['id'=>0],$atts,'woc_testimonials');
    $post=get_post(absint($atts['id']));
    if (!$post || $post->post_type!=='woct_display' || $post->post_status!=='publish' || '' !== (string) $post->post_password) return '';
    return woct_render_display(woct_display_settings($post->ID));
});
function woct_directory_shortcode($atts) {
    $atts=shortcode_atts(['initial'=>6],$atts);
    return woct_render_display(array_merge(woct_display_defaults(),['mode'=>'directory','initial'=>max(1,min(50,absint($atts['initial']))),'max_items'=>500,'show_submit'=>1]));
}
add_shortcode('woc_testimonials_directory','woct_directory_shortcode');
add_shortcode('wponecare_testimonials_directory','woct_directory_shortcode');

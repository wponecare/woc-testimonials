<?php
/** Admin-only CSV transfer. Never transfers confidential submission data. */
defined('ABSPATH') || exit;

final class WOCT_Transfer {
    private const CPT = 'woc_testimonial';
    private const LIMIT = 1000;
    private const HEADERS = ['client_name','position','testimonial','rating','services','footer_left','footer_right','verified'];
    private static $hook = '';

    public static function init() {
        add_action('admin_menu', [__CLASS__,'menu']);
        add_action('admin_enqueue_scripts', [__CLASS__,'assets']);
        add_action('admin_post_woct_import_csv', [__CLASS__,'import']);
        add_action('admin_post_woct_export_csv', [__CLASS__,'export']);
        add_action('admin_post_woct_csv_template', [__CLASS__,'template']);
    }
    public static function menu() {
        self::$hook=add_submenu_page('edit.php?post_type='.self::CPT,'Import & Export Testimonials','Import & Export','manage_options','woct-transfer',[__CLASS__,'page']);
    }
    public static function assets($hook) {
        if ($hook!==self::$hook) return;
        wp_enqueue_style('woct-transfer',WOCT_URL.'assets/transfer.css',[],WOCT_VERSION);
    }
    private static function authorize($action) {
        if (!current_user_can('manage_options') || !current_user_can('edit_posts')) wp_die('Access denied.');
        check_admin_referer($action);
    }
    private static function url($action) {
        return wp_nonce_url(admin_url('admin-post.php?action='.$action),$action);
    }
    public static function page() {
        if (!current_user_can('manage_options') || !current_user_can('edit_posts')) return;
        $result=get_user_meta(get_current_user_id(),'_woct_import_result',true);
        if (is_array($result)) delete_user_meta(get_current_user_id(),'_woct_import_result',$result);
        ?>
        <div class="wrap woct-transfer">
            <div class="woct-transfer-head"><span class="woct-transfer-brand"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16l-4-4M20 17H4l4 4M20 7l-4 4M4 17l4-4"/></svg></span><div><h1>Import &amp; Export Testimonials</h1><p>Transfer your testimonial library using CSV files.</p></div></div>
            <?php if (is_array($result)): ?>
            <div class="notice <?php echo !empty($result['error'])?'notice-error':(!empty($result['failed'])?'notice-warning':'notice-success'); ?> is-dismissible">
                <p><strong><?php echo esc_html(!empty($result['error'])?$result['error']:'CSV import completed.'); ?></strong></p>
                <p><?php echo esc_html(sprintf('Imported: %d · Duplicates skipped: %d · Invalid or failed: %d',$result['added'],$result['skipped'],$result['failed'])); ?></p>
                <?php if(!empty($result['failed'])): ?><p>Check the CSV fields and service permissions. Valid records have been retained.</p><?php endif; ?>
                <p><a href="<?php echo esc_url(admin_url('edit.php?post_type='.self::CPT)); ?>">View testimonial library →</a></p>
            </div>
            <?php endif; ?>
            <div class="woct-transfer-grid">
                <section class="woct-transfer-panel">
                    <header><span class="woct-transfer-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 16V3m-5 5 5-5 5 5M4 16v5h16v-5"/></svg></span><div><h2>Import CSV</h2><p>Add reviews to your testimonial library.</p></div></header>
                    <div class="woct-transfer-body">
                        <p>Required columns: <code>client_name</code> and <code>testimonial</code>. Optional: <code>position</code>, <code>rating</code> (1–5 or blank), <code>services</code> (separated by |), and footer labels. UTF-8 CSV, up to 2 MB and 1,000 rows.</p>
                        <p><a class="button" href="<?php echo esc_url(self::url('woct_csv_template')); ?>">Download CSV Template</a></p>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="woct_import_csv"><?php wp_nonce_field('woct_import_csv'); ?>
                            <div class="woct-transfer-upload"><label for="woct-csv">CSV file</label><input type="file" id="woct-csv" name="woct_csv" accept=".csv,text/csv" required></div>
                            <div class="woct-transfer-field"><label for="woct-import-status">Import as</label><select id="woct-import-status" name="status"><option value="draft">Draft (recommended)</option><option value="pending">Pending review</option><?php if(current_user_can('publish_posts')): ?><option value="publish">Published — visible immediately</option><?php endif; ?></select></div>
                            <div class="woct-transfer-field"><label class="woct-transfer-choice"><input type="checkbox" name="create_services" value="1" checked> Create missing service terms when permitted</label></div>
                            <p class="woct-transfer-note">Exact matching client name and review text are skipped. Imported reviews are never automatically verified. Images and consent records are not imported.</p>
                            <?php submit_button('Import Testimonials'); ?>
                        </form>
                    </div>
                </section>
                <section class="woct-transfer-panel teal"><header><span class="woct-transfer-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v13m-5-5 5 5 5-5M4 16v5h16v-5"/></svg></span><div><h2>Export CSV</h2><p>Download published testimonials and public review metadata.</p></div></header>
                    <div class="woct-transfer-body">
                        <p>Includes names, positions, review text, ratings, services, footer labels and verification status for reference. Excludes unpublished and password-protected records, pending photos, consent records and submission security settings.</p>
                        <p>Verification information is informational only and is not restored by import. Display configurations and appearance settings are not part of this CSV.</p>
                        <p><a class="button button-primary" href="<?php echo esc_url(self::url('woct_export_csv')); ?>">Export Published Testimonials</a></p>
                    </div>
                </section>
            </div>
        </div>
        <?php
    }
    private static function finish($result) {
        update_user_meta(get_current_user_id(),'_woct_import_result',$result);
        wp_safe_redirect(admin_url('edit.php?post_type='.self::CPT.'&page=woct-transfer'));
        exit;
    }
    private static function unprotect($value) {
        return preg_match("/^'[\s]*[=+@-]|^'[\t\r\n]/",$value)?substr($value,1):$value;
    }
    private static function protect($value) {
        $value=(string)$value;
        return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/',$value)?"'".$value:$value;
    }
    private static function field($row,$header,$key) {
        $index=array_search($key,$header,true);
        return $index===false?'':self::unprotect((string)$row[$index]);
    }
    private static function duplicate($name,$body) {
        // Exact client name plus normalized plain review, including trashed items.
        $matches=get_posts(['post_type'=>self::CPT,'post_status'=>['publish','draft','pending','private','future','trash'],'title'=>$name,'numberposts'=>-1,'suppress_filters'=>false]);
        foreach ($matches as $p) {
            if (trim(sanitize_textarea_field($p->post_content))===$body) return true;
        }
        return false;
    }
    private static function service_ids($value,$create) {
        if (trim($value)==='') return [];
        $tax=get_taxonomy('woc_testimonial_category');
        if (!$tax || !current_user_can($tax->cap->assign_terms)) return new WP_Error('woct_terms','Cannot assign services.');
        $names=array_unique(array_filter(array_map('trim',explode('|',$value))));
        if (count($names)>20) return new WP_Error('woct_terms','Too many services.');
        $ids=[];
        foreach($names as $raw) {
            $name=sanitize_text_field($raw);
            if (!$name || strlen($name)>200) return new WP_Error('woct_terms','Invalid service.');
            $term=term_exists($name,$tax->name);
            if (is_wp_error($term)) return $term;
            if (!$term && $create && current_user_can($tax->cap->manage_terms)) $term=wp_insert_term($name,$tax->name);
            if (is_wp_error($term) || !$term) return new WP_Error('woct_terms','Unknown service.');
            $ids[]=absint(is_array($term)?$term['term_id']:$term);
        }
        return array_unique($ids);
    }
    public static function import() {
        if (!current_user_can('manage_options') || !current_user_can('edit_posts')) wp_die('Access denied.');
        check_admin_referer('woct_import_csv');
        $result=['added'=>0,'skipped'=>0,'failed'=>0,'error'=>''];
        $status=isset($_POST['status'])&&is_string($_POST['status'])?sanitize_key(wp_unslash($_POST['status'])):'draft';
        if (!in_array($status,['draft','pending','publish'],true)) $status='draft';
        if ($status==='publish'&&!current_user_can('publish_posts')) wp_die('Publishing permission required.');
        $create=isset($_POST['create_services'])&&is_string($_POST['create_services'])&&sanitize_key(wp_unslash($_POST['create_services']))==='1';
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP temporary upload path must be validated with is_uploaded_file, not rewritten.
        $path=isset($_FILES['woct_csv']['tmp_name'])&&is_string($_FILES['woct_csv']['tmp_name'])?$_FILES['woct_csv']['tmp_name']:'';
        $name=isset($_FILES['woct_csv']['name'])&&is_string($_FILES['woct_csv']['name'])?sanitize_file_name(wp_unslash($_FILES['woct_csv']['name'])):'';
        $error=isset($_FILES['woct_csv']['error'])&&is_int($_FILES['woct_csv']['error'])?(int)$_FILES['woct_csv']['error']:-1;
        if (!$path || !is_uploaded_file($path) || $error!==UPLOAD_ERR_OK || strtolower(pathinfo($name,PATHINFO_EXTENSION))!=='csv' || filesize($path)===false || filesize($path)>2*1024*1024) {
            $result['error']='Choose a valid CSV file no larger than 2 MB.';self::finish($result);
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- fgetcsv requires a stream; validated PHP upload, limited to 2 MB.
        $fp=fopen($path,'rb');
        if (!$fp) {$result['error']='Unable to read the CSV.';self::finish($result);}
        $header=fgetcsv($fp,0,',','"','');
        $header=is_array($header)?array_map(static function($v){return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/','',(string)$v)));},$header):[];
        if (!in_array('client_name',$header,true)||!in_array('testimonial',$header,true)||count(array_unique($header))!==count($header)) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the validated CSV stream.
            fclose($fp);$result['error']='The CSV must have unique client_name and testimonial headers.';self::finish($result);
        }
        $rows=[];
        while(($row=fgetcsv($fp,0,',','"',''))!==false) {
            if ($row===[null]) continue;
            $rows[]=$row;
            if (count($rows)>self::LIMIT) break;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the CSV stream (upload or HTTP output).
        fclose($fp);
        if (!$rows||count($rows)>self::LIMIT) {$result['error']='The CSV must contain 1–1,000 data rows. No reviews were changed.';self::finish($result);}
        foreach($rows as $row) {
            if (count($row)!==count($header)) {++$result['failed'];continue;}
            $name=sanitize_text_field(self::field($row,$header,'client_name'));
            $body=trim(sanitize_textarea_field(self::field($row,$header,'testimonial')));
            $position=sanitize_text_field(self::field($row,$header,'position'));
            $rating=trim(self::field($row,$header,'rating'));
            $left=sanitize_text_field(self::field($row,$header,'footer_left'));
            $right=sanitize_text_field(self::field($row,$header,'footer_right'));
            if ($name===''||$body===''||strlen($name)>480||strlen($body)>20000||strlen($position)>720||strlen($left)>480||strlen($right)>480||!in_array($rating,['','1','2','3','4','5'],true)) {++$result['failed'];continue;}
            if (self::duplicate($name,$body)) {++$result['skipped'];continue;}
            $terms=self::service_ids(self::field($row,$header,'services'),$create);
            if (is_wp_error($terms)) {++$result['failed'];continue;}
            $meta=['_wocet_position'=>$position,'_wocet_verified'=>'0','_wocet_footer_left'=>$left,'_wocet_footer_right'=>$right];
            if ($rating!=='') $meta['_wocet_rating']=$rating;
            // Save as draft before term assignment, so a failed record can never become public.
            $id=wp_insert_post(wp_slash(['post_type'=>self::CPT,'post_status'=>'draft','post_title'=>$name,'post_content'=>$body,'meta_input'=>$meta]),true);
            if (is_wp_error($id)||!$id) {++$result['failed'];continue;}
            if ($terms) {
                $assigned=wp_set_object_terms($id,$terms,'woc_testimonial_category',false);
                if (is_wp_error($assigned)) {wp_delete_post($id,true);++$result['failed'];continue;}
            }
            if ($status!=='draft') {
                $saved=wp_update_post(['ID'=>$id,'post_status'=>$status],true);
                if (is_wp_error($saved)||!$saved) {wp_delete_post($id,true);++$result['failed'];continue;}
            }
            ++$result['added'];
        }
        self::finish($result);
    }
    private static function stream_start($name) {
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.sanitize_file_name($name).'"');
        header('X-Content-Type-Options: nosniff');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- HTTP response stream, not a local filesystem write.
        $fp=fopen('php://output','wb');
        if (!$fp) exit;
        fputcsv($fp,self::HEADERS,',','"','');
        return $fp;
    }
    public static function template() {
        self::authorize('woct_csv_template');
        $fp=self::stream_start('woc-testimonials-template.csv');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the CSV stream (upload or HTTP output).
        fclose($fp);exit;
    }
    public static function export() {
        self::authorize('woct_export_csv');
        $fp=self::stream_start('woc-testimonials-export.csv');
        $page=1;
        do {
            $rows=get_posts(['post_type'=>self::CPT,'post_status'=>'publish','has_password'=>false,'posts_per_page'=>100,'paged'=>$page,'orderby'=>'ID','order'=>'ASC','no_found_rows'=>true,'suppress_filters'=>false]);
            foreach($rows as $p) {
                if (!current_user_can('edit_post',$p->ID)) continue;
                $terms=wp_get_post_terms($p->ID,'woc_testimonial_category',['fields'=>'names']);
                $services=is_wp_error($terms)?'':implode('|',$terms);
                $rating=get_post_meta($p->ID,'_wocet_rating',true);
                if (!in_array((string)$rating,['1','2','3','4','5'],true)) $rating='';
                $row=[$p->post_title,sanitize_text_field(get_post_meta($p->ID,'_wocet_position',true)),sanitize_textarea_field($p->post_content),$rating,$services,sanitize_text_field(get_post_meta($p->ID,'_wocet_footer_left',true)),sanitize_text_field(get_post_meta($p->ID,'_wocet_footer_right',true)),get_post_meta($p->ID,'_wocet_verified',true)==='1'?'1':'0'];
                fputcsv($fp,array_map([__CLASS__,'protect'],$row),',','"','');
            }
            ++$page;
        } while(count($rows)===100);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the CSV stream (upload or HTTP output).
        fclose($fp);exit;
    }
}
WOCT_Transfer::init();

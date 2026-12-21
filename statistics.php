<?php
if (!defined('ABSPATH')) exit;
// Only published, unprotected records; share one calculation per request.
function woct_review_statistics() {
    static $stats = null;
    if ($stats !== null) return $stats;
    $ids = get_posts(['post_type'=>'woc_testimonial','post_status'=>'publish','has_password'=>false,'posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true]);
    if ($ids) update_meta_cache('post', $ids);
    $sum = 0; $rated = 0; $verified = 0;
    foreach ($ids as $id) {
        $rating = get_post_meta($id, '_wocet_rating', true);
        if (in_array((string)$rating, ['1','2','3','4','5'], true)) { $sum += (int)$rating; $rated++; }
        if (get_post_meta($id, '_wocet_verified', true) === '1') $verified++;
    }
    return $stats = ['average'=>$rated ? $sum/$rated : null, 'verified'=>$verified];
}
add_shortcode('woct_average_rating', function () {
    $stats = woct_review_statistics();
    return $stats['average'] === null ? '— / 5.0' : esc_html(number_format($stats['average'], 1, '.', '') . ' / 5.0');
});
add_shortcode('woct_verified_count', function () {
    return (string) woct_review_statistics()['verified'];
});

add_shortcode('wocet_average_rating', function(){ return do_shortcode('[woct_average_rating]'); });
add_shortcode('wocet_verified_count', function(){ return do_shortcode('[woct_verified_count]'); });

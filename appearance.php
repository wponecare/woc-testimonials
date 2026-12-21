<?php
defined('ABSPATH') || exit;

function woct_palettes() {
    $keys=['bg','text','muted','accent','border','surface','star','unfilled'];
    $colors=[
        'light'=>['#ffffff','#1e293b','#475569','#4f46e5','#e2e8f0','#f8fafc','#b45309','#cbd5e1'],
        'dark'=>['#181b25','#f8fafc','#cbd5e1','#a5b4fc','#41465a','#252938','#fbbf24','#64748b'],
        'electric'=>['#141627','#f8fafc','#cbd5e1','#67e8f9','#353958','#22263b','#fbbf24','#64748b'],
        'neutral'=>['#faf9f6','#282721','#56534a','#645134','#dfd9cd','#f2eee6','#a16207','#c4bdb0'],
        'ocean'=>['#f0f9ff','#12334a','#456477','#036985','#b9dce8','#dff3fa','#a16207','#a7c6d5'],
        'forest'=>['#f0fdf4','#18382b','#476554','#166534','#bbdfc9','#e0f2e6','#a16207','#a7c5b0'],
        'slate'=>['#f8fafc','#1e293b','#475569','#334155','#cbd5e1','#e2e8f0','#a16207','#94a3b8'],
        'sunset'=>['#fff7ed','#492719','#79523e','#b45309','#f4c9a9','#ffedd5','#b45309','#d6b89d'],
        'midnight'=>['#101827','#f1f5f9','#a9bad0','#38bdf8','#30435d','#1d2c42','#fbbf24','#64748b'],
        'blue'=>['#ffffff','#172554','#475569','#1d4ed8','#cbd9ee','#eff6ff','#a16207','#a5b9d6']
    ];
    foreach($colors as &$palette) $palette=array_combine($keys,$palette);
    unset($palette);
    return $colors;
}
function woct_style_schema() {
    return [
        'bg'=>['Card','Background','color'],'border'=>['Card','Border color','color'],
        'surface'=>['Card','Secondary surface','color'],'radius'=>['Card','Corner radius','number',0,48,12],
        'padding'=>['Card','Card padding','number',0,64,24],'border_width'=>['Card','Border width','number',0,8,1],
        'shadow'=>['Card','Shadow','choice',['none'=>'None','soft'=>'Soft','medium'=>'Medium','strong'=>'Strong'],'soft'],
        'text'=>['Typography','Primary text','color'],'muted'=>['Typography','Secondary text','color'],
        'name_size'=>['Typography','Name size','number',10,36,16],'review_size'=>['Typography','Review size','number',10,36,16],
        'role_size'=>['Typography','Position size','number',10,28,14],'footer_size'=>['Typography','Footer size','number',10,24,12],
        'line_height'=>['Typography','Review line height (%)','number',110,220,165],
        'font'=>['Typography','Font family','choice',['inherit'=>'Theme default','system'=>'System sans-serif','serif'=>'Serif','mono'=>'Monospace'],'inherit'],
        'review_style'=>['Typography','Review style','choice',['normal'=>'Normal','italic'=>'Italic'],'normal'],
        'avatar_size'=>['Profile & Rating','Avatar size','number',24,110,56],'avatar_radius'=>['Profile & Rating','Avatar roundness (%)','number',0,50,50],
        'star'=>['Profile & Rating','Filled stars','color'],'unfilled'=>['Profile & Rating','Empty stars','color'],
        'star_size'=>['Profile & Rating','Star size','number',10,32,15],'quote_size'=>['Profile & Rating','Quote icon size','number',12,64,29],
        'accent'=>['Navigation','Accent / buttons','color'],'arrow_size'=>['Navigation','Arrow size','number',28,60,36],
        'dot_size'=>['Navigation','Pagination dot size','number',5,16,8],
        'control_radius'=>['Navigation','Filter / button radius','number',0,40,8],
        'section_gap'=>['Card','Internal section spacing','number',0,48,22],
    ];
}
function woct_clean_appearance($raw,$preset,$layout='classic') {
    $palettes=woct_palettes(); $palette=$palettes[$preset]??$palettes['light'];
    $out=[]; $raw=is_array($raw)?$raw:[];
    $layout_defaults=[
        'minimal'=>['radius'=>4,'shadow'=>'none'],
        'compact'=>['padding'=>16,'avatar_size'=>40,'section_gap'=>12],
        'editorial'=>['review_size'=>21,'line_height'=>145],
        'list'=>['radius'=>0,'shadow'=>'none']
    ];
    $raw=array_merge($layout_defaults[$layout]??[],$raw);
    foreach(woct_style_schema() as $key=>$field) {
        $v=$raw[$key]??null;
        if($field[2]==='color') $out[$key]=is_string($v)&&preg_match('/^#[0-9a-fA-F]{6}$/D',$v)?strtolower($v):$palette[$key];
        elseif($field[2]==='number') $out[$key]=is_numeric($v)?max($field[3],min($field[4],(int)$v)):$field[5];
        else $out[$key]=is_string($v)&&isset($field[3][$v])?$v:$field[4];
    }
    return $out;
}
function woct_appearance_css($appearance) {
    $out='';
    $fonts=['inherit'=>'inherit','system'=>'system-ui,sans-serif','serif'=>'Georgia,serif','mono'=>'ui-monospace,monospace'];
    $shadows=['none'=>'none','soft'=>'0 4px 14px #00000008','medium'=>'0 8px 24px #00000020','strong'=>'0 12px 36px #00000038'];
    foreach(woct_style_schema() as $key=>$field) {
        $v=$appearance[$key];
        if($key==='font') $v=$fonts[$v];
        elseif($key==='shadow') $v=$shadows[$v];
        elseif($field[2]==='number') $v.=in_array($key,['avatar_radius','line_height'],true)?'%':'px';
        $out.='--woct-'.str_replace('_','-',$key).':'.$v.';';
    }
    return $out;
}

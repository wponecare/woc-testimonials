(() => {
  'use strict';
  const form=document.getElementById('wocts-form');
  if (!form || typeof WOCTStudio==='undefined') return;
  const config=WOCTStudio, frame=document.getElementById('wocts-frame'), wrapper=document.getElementById('wocts-frame-wrap');
  const canvas=wrapper.parentElement, state=document.getElementById('wocts-preview-state'), save=document.getElementById('wocts-save-state');
  const preset=form.elements['woct_display[preset]'], initialPreset=preset.value;
  let dirty=false, timer, abort, revision=0, device='desktop';
  const widths={desktop:1200,tablet:820,mobile:390};
  function fit() {
    const width=widths[device], height=device==='mobile'?800:660;
    const padding=parseFloat(getComputedStyle(canvas).paddingLeft)*2;
    const scale=Math.min(1,Math.max(1,canvas.clientWidth-padding-2)/width);
    frame.style.width=width+'px';frame.style.height=height+'px';frame.style.transform='scale('+scale+')';
    wrapper.style.width=(width*scale+2)+'px';wrapper.style.height=(height*scale+2)+'px';
  }
  const esc=s=>String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  function sync() {
    form.querySelectorAll('label output').forEach(out=>{const el=out.closest('label').querySelector('input'); if(el) out.textContent=el.value;});
    form.querySelectorAll('[data-preset]').forEach(el=>el.setAttribute('aria-pressed',String(el.dataset.preset===preset.value)));
    const selected=form.querySelector('[data-preset][aria-pressed=true] .wocts-preset-name');
    if(selected) document.getElementById('wocts-preset-label').textContent=selected.textContent;
  }
  async function render() {
    const current=++revision;
    if(abort) abort.abort();
    abort=new AbortController();
    state.textContent='Updating…';
    const data=new FormData(form);data.set('action','woct_studio_preview');data.set('preview_nonce',config.nonce);
    try {
      const res=await fetch(config.ajax,{method:'POST',credentials:'same-origin',body:data,signal:abort.signal});
      const result=await res.json();
      if(current!==revision) return;
      if(!res.ok || !result.success) throw Error('Preview unavailable');
      const a=config.assets;
      const bg=form.elements['woct_display[appearance][surface]'].value;
      frame.srcdoc='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="'+esc(a['testimonials.css'])+'"><link rel="stylesheet" href="'+esc(a['displays.css'])+'"><link rel="stylesheet" href="'+esc(a['submissions.css'])+'"><style>html{box-sizing:border-box}*,*:before,*:after{box-sizing:inherit}body{margin:0;padding:24px;background:'+esc(bg)+';font:16px/1.5 system-ui,sans-serif}button,input{font:inherit}.screen-reader-text{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}@media(max-width:767px){body{padding:12px}}</style></head><body>'+result.data.html+'<script src="'+esc(a['testimonials.js'])+'"></script><script src="'+esc(a['directory.js'])+'"></script><script src="'+esc(a['submissions.js'])+'"></script></body></html>';
      state.textContent='Preview updated';
    } catch(e) {if(e.name!=='AbortError' && current===revision) state.textContent='Preview unavailable — change a setting to retry.';}
  }
  function change() {
    dirty=true;save.textContent='Unsaved changes';sync();
    if(abort) abort.abort();revision++;
    clearTimeout(timer);timer=setTimeout(render,250);
  }
  form.addEventListener('input',e=>{if(e.target.name && e.target.name!=='display_title') change();else if(e.target.name==='display_title'){dirty=true;save.textContent='Unsaved changes';}});
  form.addEventListener('change',e=>{if(e.target.name && e.target.name.startsWith('woct_display[')) change();});
  form.querySelectorAll('[data-preset]').forEach(btn=>btn.addEventListener('click',()=>{
    const key=btn.dataset.preset; preset.value=key;
    Object.entries(config.palettes[key]).forEach(([k,v])=>{const input=form.elements['woct_display[appearance]['+k+']'];if(input) input.value=v;});change();
  }));
  document.getElementById('wocts-component').addEventListener('change',e=>form.querySelectorAll('[data-component]').forEach(el=>el.hidden=el.dataset.component!==e.target.value));
  form.querySelectorAll('[data-device]').forEach(btn=>btn.addEventListener('click',()=>{device=btn.dataset.device;form.querySelectorAll('[data-device]').forEach(el=>el.setAttribute('aria-pressed',String(el===btn)));fit();}));
  const picker=document.getElementById('wocts-display-picker');
  picker.addEventListener('change',()=>{if(dirty&&!confirm('Discard unsaved changes and switch displays?')){picker.value=form.elements.display_id.value;return;}dirty=false;const url=new URL(config.url);url.searchParams.set('display',picker.value);location.href=url.href;});
  document.getElementById('wocts-reset').addEventListener('click',()=>{if(dirty&&!confirm('Reset all unsaved changes to the saved configuration?'))return; form.reset();preset.value=initialPreset;dirty=false;save.textContent='Changes reset';document.getElementById('wocts-component').value='General';form.querySelectorAll('[data-component]').forEach(el=>el.hidden=el.dataset.component!=='General');sync();clearTimeout(timer);render();});
  const copy=document.getElementById('wocts-copy');
  if(copy) copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(copy.previousElementSibling.textContent);copy.textContent='Copied';}catch(e){copy.textContent='Select shortcode to copy';}});
  // Reveal invalid fields even if their component panel is currently hidden.
  form.addEventListener('invalid',e=>{
    const group=e.target.closest('[data-component]');
    if(group&&group.hidden){
      document.getElementById('wocts-component').value=group.dataset.component;
      form.querySelectorAll('[data-component]').forEach(el=>el.hidden=el!==group);
    }
  },true);
  form.addEventListener('submit',()=>{dirty=false;});
  window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
  if(window.ResizeObserver) new ResizeObserver(fit).observe(canvas);else window.addEventListener('resize',fit);
  sync();fit();render();
})();

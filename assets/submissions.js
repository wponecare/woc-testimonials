(() => {
  function init() {
    const dialog=document.getElementById('wocet-submission-dialog'); if(!dialog || dialog.dataset.ready) return;
    dialog.dataset.ready='1';
    const form=dialog.querySelector('form'), status=dialog.querySelector('[role=status]'), submit=form.querySelector('[type=submit]');
    const confirmation=dialog.querySelector('.wocet-submission-confirmation'), heading=dialog.querySelector('h2'), intro=dialog.querySelector('.wocet-submission-intro');
    let opener=null, widget=null, widgetTheme=null, loading=null, busy=false, closeTimer=null;
    const isPreview=dialog.dataset.preview==='1';
    const themeTokens=['bg','surface','text','muted','accent','border','radius','padding','border-width','shadow','font','name-size','role-size','footer-size','star','unfilled','star-size','control-radius','form-scheme','form-button-text'];
    function applyTheme(trigger){
      // Copy only known custom properties; the dialog lives outside the display
      // so normal CSS inheritance would otherwise be lost.
      const design=getComputedStyle(trigger);
      themeTokens.forEach(key=>{
        const property='--woct-'+key, value=design.getPropertyValue(property).trim();
        if(value)dialog.style.setProperty(property,value);else dialog.style.removeProperty(property);
      });
      dialog.dataset.scheme=design.getPropertyValue('--woct-form-scheme').trim()==='dark'?'dark':'light';
      if(widget!==null&&widgetTheme!==dialog.dataset.scheme&&window.turnstile){
        try{window.turnstile.remove(widget);}catch(e){}
        widget=null;widgetTheme=null;
      }
    }
    function resetView(){
      clearTimeout(closeTimer); closeTimer=null; confirmation.hidden=true; form.hidden=false; intro.hidden=false; heading.textContent='Leave a Testimonial'; status.textContent=''; status.classList.remove('is-success');
    }
    function closeDialog(){if(!busy && dialog.open)dialog.close();}
    function turnstile(){
      if(isPreview||!dialog.dataset.turnstile)return Promise.resolve();
      if(widget!==null)return Promise.resolve();
      if(!loading)loading=new Promise((resolve,reject)=>{
        if(window.turnstile){resolve();return;}
        const script=document.createElement('script'); script.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'; script.async=true;
        script.onload=resolve; script.onerror=()=>reject(new Error('Security check failed to load. Please reopen the form.')); document.head.append(script);
      }).catch(e=>{loading=null;throw e;});
      return loading.then(()=>{if(widget===null&&dialog.open){widgetTheme=dialog.dataset.scheme||'light';widget=window.turnstile.render(dialog.querySelector('.wocet-turnstile'),{sitekey:dialog.dataset.turnstile,action:'woct_testimonial',theme:widgetTheme});}});
    }
    document.addEventListener('click',e=>{const trigger=e.target.closest('.wocet-leave-testimonial');if(!trigger)return;e.preventDefault();if(busy)return;opener=trigger; if(!dialog.open){resetView();applyTheme(trigger);dialog.showModal();document.documentElement.classList.add('wocet-dialog-open');}turnstile().catch(err=>status.textContent=err.message);});
    dialog.querySelector('.wocet-submission-close').addEventListener('click',closeDialog);
    confirmation.querySelector('button').addEventListener('click',closeDialog);
    dialog.addEventListener('click',e=>{if(e.target===dialog)closeDialog();});
    dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});
    dialog.addEventListener('close',()=>{clearTimeout(closeTimer);closeTimer=null;document.documentElement.classList.remove('wocet-dialog-open');if(opener&&opener.isConnected)opener.focus();});
    form.addEventListener('change',e=>{if(e.target.name==='rating')form.querySelectorAll('.wocet-submission-stars label').forEach(l=>l.classList.toggle('is-filled',Number(l.querySelector('input').value)<=Number(e.target.value)));});
    form.addEventListener('submit',async e=>{
      e.preventDefault();if(isPreview||busy)return;busy=true;submit.disabled=true;submit.textContent='Submitting…';status.textContent='Submitting…';
      try {
        const token=await fetch(dialog.dataset.endpoint+'?action=woct_submission_token',{credentials:'same-origin',cache:'no-store'}).then(r=>r.json());
        if(!token.success)throw new Error('Unable to start submission. Please try again.');
        const data=new FormData(form);data.set('action','woct_submit_testimonial');data.set('nonce',token.data.nonce);
        const result=await fetch(dialog.dataset.endpoint,{method:'POST',credentials:'same-origin',body:data}).then(r=>r.json());
        if(!result.success)throw new Error(result.data?.message||'Submission failed. Please try again.');
        form.reset();form.querySelectorAll('.is-filled').forEach(l=>l.classList.remove('is-filled'));status.textContent='';form.hidden=true;intro.hidden=true;heading.textContent='Thank You for Sharing Your Experience!';confirmation.hidden=false;confirmation.focus();closeTimer=setTimeout(closeDialog,3000);
      }catch(err){status.classList.remove('is-success');status.textContent=err.message||'Submission failed. Please try again.';}
      finally{busy=false;submit.disabled=false;submit.textContent='Submit Testimonial';if(widget!==null && window.turnstile){try{window.turnstile.reset(widget);}catch(e){widget=null;}} }
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();

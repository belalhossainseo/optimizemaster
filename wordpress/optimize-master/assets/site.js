{
const mb=document.querySelector('header button[aria-label="Open menu"]'),nv=document.querySelector('header nav');if(mb)mb.addEventListener('click',()=>nv.classList.toggle('open'));
const pills=(sel,fn)=>{const bs=[...document.querySelectorAll(sel)];bs.forEach(b=>b.addEventListener('click',()=>{bs.forEach(x=>{const on=x===b;x.style.background=on?'#1D4ED8':'#FFFFFF';x.style.color=on?'#FFFFFF':'#0A1033';x.style.borderColor=on?'#1D4ED8':'#CBD5E1'});fn&&fn(b.dataset.pill)}))};
const q=document.querySelector('input[type=search]');
if(q){const cnt=q.parentElement.querySelector('span:last-child'),none=document.getElementById('if-empty');q.addEventListener('input',()=>{const v=q.value.trim().toLowerCase();let k=0;
document.querySelectorAll('a[data-c]').forEach(a=>{const s=a.dataset.c.includes(v);a.hidden=!s;k+=s});cnt.textContent=k+' countries';if(none)none.hidden=k>0})}
pills('button[data-pill]',name=>{
 const posts=document.querySelectorAll('a[data-cat]');if(posts.length)posts.forEach(p=>p.hidden=!(name==='All'||p.dataset.cat===name));
 const t=document.getElementById('legal-title');if(t){t.textContent=name;document.querySelectorAll('.legal-name').forEach(e=>e.textContent=name)}});

/* ---- Forms -> WordPress (admin-ajax) ---- */
document.querySelectorAll('form[data-om-form]').forEach(function(f){
  f.addEventListener('submit',function(e){
    e.preventDefault();
    var st=f.querySelector('.om-status'),btn=f.querySelector('button[type=submit]'),fd=new FormData(f);
    fd.append('action','om_form');fd.append('form',f.getAttribute('data-om-form'));fd.append('page',location.pathname);
    var on=[].slice.call(f.querySelectorAll('button[data-pill]')).filter(function(b){return b.style.background.indexOf('29, 78, 216')>-1||b.style.background.toLowerCase()==='#1d4ed8'})[0];
    if(on)fd.append('need',on.getAttribute('data-pill'));
    if(btn)btn.disabled=true;if(st){st.style.color='#1D4ED8';st.textContent='Sending...';}
    fetch((window.OM&&OM.ajax)||'/wp-admin/admin-ajax.php',{method:'POST',body:fd,credentials:'same-origin'})
      .then(function(r){return r.json()}).then(function(d){
        if(d&&d.success){var m=document.createElement('p');m.style.cssText='background:#DCFCE7;color:#14532D;border-radius:14px;padding:16px;font-weight:700;margin:0';
          m.textContent=f.getAttribute('data-om-form')==='audit'?"Thanks! We'll send your free audit within 24 hours.":'Thanks! We got your message and will reply within a few hours.';f.replaceChildren(m);}
        else{throw new Error((d&&d.data&&d.data.error)||'Something went wrong. Please email us directly.')}
      }).catch(function(err){if(st){st.style.color='#B91C1C';st.textContent=err.message||'Network error. Please try again.';}if(btn)btn.disabled=false;});
  });
});
}

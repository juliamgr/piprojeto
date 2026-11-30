(() => {
  let session = null, initial = null, busy = false;
  async function request(options={}) {
    const res=await fetch('api/farmer-favorites.php',{cache:'no-store',credentials:'same-origin',...options});
    let data; try { data=await res.json(); } catch { throw new Error('Não foi possível carregar os favoritos.'); }
    if(res.status===401) {session=null; throw new Error('Entre na sua conta para favoritar agricultores.');}
    if(!res.ok || !data.success) throw new Error(data.message || 'Não foi possível salvar o favorito.');
    session=data; return data;
  }
  function sync(){
    for(const b of document.querySelectorAll('[data-favorite-farmer]')){
      const selected=Boolean(session?.favorites?.includes(Number(b.dataset.favoriteFarmer)));
      b.setAttribute('aria-pressed',String(selected));
      b.classList.toggle('is-favorite',selected);
      b.title=selected?'Remover agricultor dos favoritos':'Favoritar agricultor';
      b.setAttribute('aria-label',b.title);
      b.querySelector('.farmer-heart').textContent=selected?'♥':'♡';
      const label=b.querySelector('.farmer-favorite-label'); if(label) label.textContent=selected?'Favoritado':'Favoritar agricultor';
      b.disabled=busy;
    }
  }
  function load(){ if(!initial) initial=request().catch(()=>null).finally(sync); return initial; }
  window.agroRefreshFavorites=()=>{sync();load();};
  document.addEventListener('click',async e=>{
    const button=e.target.closest('[data-favorite-farmer]'); if(!button || busy) return;
    e.preventDefault(); busy=true; sync();
    try {
      // Atualiza a sessão antes de cada alteração (login ou logout em outra aba).
      await load();
      await request();
      if(!session.loggedIn){ window.location.href='conta.php'; return; }
      const profileId=Number(button.dataset.favoriteFarmer), selected=!session.favorites.includes(profileId);
      await request({method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':session.csrf},body:JSON.stringify({profileId,selected})});
      if(document.body.dataset.favoritesPage==='true'&&!selected){button.closest('[data-saved-farmer]')?.remove();const empty=document.getElementById('favorites-empty');if(empty)empty.hidden=!!document.querySelector('[data-saved-farmer]');}
      const status=document.getElementById('farmer-favorite-status');if(status)status.textContent=selected?'Agricultor salvo nos seus favoritos.':'Agricultor removido dos favoritos.';
    } catch(err){alert(err.message);} finally{busy=false;sync();}
  });
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',load);else load();
  window.addEventListener('pageshow',e=>{if(e.persisted){initial=null;load();}});
})();

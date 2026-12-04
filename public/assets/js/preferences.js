const preferenceKey='stockflow_theme';
let preferenceExpiry;
function clearPreferences() {
    localStorage.removeItem(preferenceKey);
    document.cookie='stockflow_preferencias=;max-age=0;path=/;SameSite=Lax';
    readPreference();
}
function readPreference() {
    clearTimeout(preferenceExpiry);
    let saved;
    try {saved=JSON.parse(localStorage.getItem(preferenceKey));} catch {saved=null;}
    if(saved && (!['dark','normal'].includes(saved.theme) || (saved.expires!==null && (!Number.isFinite(saved.expires) || saved.expires<=Date.now())))) {
        localStorage.removeItem(preferenceKey);saved=null;
    }
    document.documentElement.dataset.theme=saved?.theme ?? 'normal';
    q('#theme-choice').value=saved?.theme ?? 'normal';
    q('#preference-duration').value=saved?.duration ?? '15';
    q('#cookie-status').textContent=saved?'Preferencias guardadas':'Sin preferencias guardadas';
    if(saved?.expires) preferenceExpiry=setTimeout(readPreference,Math.min(saved.expires-Date.now()+30,2147483647));
}
q('#accept-cookies').onclick=()=>{
    const duration=q('#preference-duration').value;
    try {
        localStorage.setItem(preferenceKey,JSON.stringify({theme:q('#theme-choice').value,duration,expires:duration==='forever'?null:Date.now()+Number(duration)*1000}));
        readPreference();toast('Preferencias guardadas');
    } catch {toast('El navegador no permite guardar preferencias.','danger');}
};
q('#remove-cookies').onclick=()=>{clearPreferences();toast('Preferencias eliminadas');};
window.addEventListener('storage',event=>{if(event.key===preferenceKey || event.key===null)readPreference();});
window.addEventListener('focus',readPreference);
readPreference();

async function api(path, options={}) {
    const headers = options.body instanceof FormData ? {} : {'Content-Type':'application/json'};
    const response = await fetch('/api'+path,{cache:'no-store',...options,headers});
    let payload;
    try { payload = await response.json(); }
    catch { throw Error('El servidor devolvió una respuesta inválida. Consulta el estado antes de repetir la operación.'); }
    if (!response.ok) { const error = Error(payload.error || 'Operación no disponible'); error.payload = payload; throw error; }
    return payload;
}
const q=s=>document.querySelector(s),qa=s=>[...document.querySelectorAll(s)],data=f=>Object.fromEntries(new FormData(f).entries()),esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));let products=[],categories=[],warehouses=[],user;
let toastTimer;
function toast(m,t=''){clearTimeout(toastTimer);q('#alert').innerHTML=`<div class="alert ${t}" role="status">${esc(m)}</div>`;toastTimer=setTimeout(()=>q('#alert').replaceChildren(),4000);}
const get=resource=>api(`/catalogos?resource=${resource}`);
function options(items,placeholder){return `<option value="">${placeholder}</option>`+items.map(x=>`<option value="${x.id}">${esc(x.nombre)}</option>`).join('')}
function renderProducts() {
    const search = q('#product-search').value.trim().toLocaleLowerCase();
    const rows = products.filter(p => (p.nombre + ' ' + p.categoria).toLocaleLowerCase().includes(search));
    q('#products-table').innerHTML = rows.map(p => {
        const low = Number(p.stock_actual) <= Number(p.stock_minimo);
        return '<tr><td>'+esc(p.nombre)+'</td><td>'+esc(p.categoria)+'</td><td>$'+esc(p.precio)+'</td><td>'+esc(p.stock_minimo)+'</td><td class="'+(low?'stock-low':'stock-ok')+'">'+esc(p.stock_actual)+'</td><td>'+esc(p.stock_por_almacen)+'</td></tr>';
    }).join('') || '<tr><td colspan="6">Sin productos</td></tr>';
}
q('#product-search').addEventListener('input', renderProducts);

let originRequest = 0;
const movement = q('#movement-form');
const kind = q('#movement-type');
const article = q('#movement-product');
const originField = q('#movement-origin');
const destinationField = q('#movement-destination');
const units = movement.elements.cantidad;

function updateTotal() {
    const item = products.find(p => String(p.id) === article.value);
    const amount = Number(units.value);
    const cents = item && Number.isSafeInteger(amount) && amount > 0 ? Math.round(Number(item.precio)*100)*amount : 0;
    q('#movement-total').textContent = 'Total estimado: '+(cents/100).toLocaleString('es-MX',{style:'currency',currency:'MXN'});
}
async function syncMovement() {
    const request = ++originRequest;
    q('#transfer-help').hidden = kind.value !== 'transferencia';
    updateTotal();
    units.removeAttribute('max');
    for (const [field,active] of [[originField, kind.value !== 'entrada'],[destinationField, kind.value !== 'salida']]) {
        field.hidden = !active;
        field.disabled = !active;
        field.required = active;
        if (field.previousElementSibling?.tagName === 'LABEL') field.previousElementSibling.hidden = !active;
        if (!active) field.value = '';
    }
    originField.innerHTML = options([], 'Selecciona un producto con existencias');
    if (originField.disabled || !article.value) return;
    try {
        const result = await api('/existencias?producto_id='+encodeURIComponent(article.value));
        if (request !== originRequest) return;
        originField.replaceChildren(new Option(result.data.length ? 'Selecciona el almacén de origen' : 'Sin existencias disponibles',''));
        for (const row of result.data) {
            const option = new Option(row.nombre+' ('+row.cantidad+' disponibles)', row.id);
            option.dataset.stock = row.cantidad;
            originField.add(option);
        }
    } catch (error) { if (request === originRequest) toast(error.message,'danger'); }
}
originField.onchange = () => {
    const limit = originField.selectedOptions[0]?.dataset.stock;
    if (limit) units.max = limit;
    else units.removeAttribute('max');
};
units.oninput = updateTotal;
kind.onchange = article.onchange = syncMovement;
movement.addEventListener('reset', () => queueMicrotask(syncMovement));

async function loadData() {
    const [p,c,a,m] = await Promise.all([...['productos','categorias','almacenes'].map(r=>can('productos.ver')?get(r):{data:[]}), can('movimientos.ver')?api('/movimientos'):{data:[]}]);
    products=p.data; categories=c.data; warehouses=a.data;
    q('#product-count').textContent = products.length;
    q('#warehouse-count').textContent = warehouses.length;
    q('#movement-count').textContent = m.data.length;
    q('#low-count').textContent = products.filter(p => Number(p.stock_actual)<=Number(p.stock_minimo)).length;
    renderProducts();
    q('#categories-list').innerHTML=categories.map(c=>'<li><b>'+esc(c.nombre)+'</b><span>'+esc(c.descripcion)+'</span></li>').join('');
    q('#warehouses-list').innerHTML=warehouses.map(a=>'<li><b>'+esc(a.nombre)+'</b><span>'+esc(a.ubicacion)+'</span></li>').join('');
    q('#product-category').innerHTML=options(categories,'Selecciona una categoría');
    q('#initial-warehouse').innerHTML=destinationField.innerHTML=options(warehouses,'Selecciona un almacén');
    article.innerHTML=options(products,'Selecciona un producto');
    await syncMovement();
    q('#movements-table').innerHTML=m.data.map(m=>'<tr><td>'+esc(m.tipo)+'</td><td>'+esc(m.producto)+'</td><td>'+esc(m.cantidad)+'</td><td>'+esc(m.creado_en)+'</td></tr>').join('') || '<tr><td colspan="4">Sin movimientos</td></tr>';
}
const permissions = ['productos.ver','catalogos.editar','movimientos.ver','movimientos.crear','reportes.exportar','archivos.gestionar'];
function can(permission) {
    const granted = JSON.parse(user.permisos);
    return granted.includes('*') || granted.includes(permission);
}
let adminUsers = [], adminRoles = [];
function actions(kind,id) {
    return '<button type="button" data-edit="'+kind+'" data-id="'+id+'">Editar</button> <button type="button" data-delete="'+kind+'" data-id="'+id+'">Eliminar</button>';
}
async function loadAdmin() {
    const [roles,users]=await Promise.all([api('/admin/roles'),api('/admin/usuarios')]);
    adminRoles=roles.data; adminUsers=users.data;
    q('#role-select').innerHTML=options(adminRoles,'Selecciona rol');
    q('#users-table').innerHTML=adminUsers.map(u=>'<tr><td>'+esc(u.nombre)+'</td><td>'+esc(u.email)+'</td><td>'+esc(u.rol)+'</td><td>'+actions('usuarios',u.id)+'</td></tr>').join('');
    q('#roles-list').innerHTML=adminRoles.map(r=>'<div><b>'+esc(r.nombre)+'</b><p>'+esc(JSON.parse(r.permisos).join(', '))+'</p>'+(r.nombre==='Administrador'?'':actions('roles',r.id))+'</div>').join('');
}
q('#permission-list').insertAdjacentHTML('beforeend',permissions.map(p=>'<label><input type="checkbox" name="permisos" value="'+p+'">'+p+'</label>').join(''));
document.addEventListener('click',async event=>{
    const button=event.target.closest('[data-edit],[data-delete]');
    if (!button) return;
    const kind=button.dataset.edit || button.dataset.delete;
    const row=(kind==='usuarios'?adminUsers:adminRoles).find(r=>String(r.id)===button.dataset.id);
    if (!row) return;
    if (button.dataset.delete) {
        if (!confirm('¿Eliminar '+row.nombre+'?')) return;
        try { await api('/admin/'+kind,{method:'DELETE',body:JSON.stringify({id:row.id})}); await loadAdmin(); }
        catch(error){toast(error.message,'danger')}
        return;
    }
    const form=q(kind==='usuarios'?'#user-form':'#role-form');
    form.reset();
    for(const key of ['id','nombre','email','rol_id','activo']) if(form.elements.namedItem(key)) form.elements.namedItem(key).value=row[key];
    if(kind==='usuarios') form.elements.password.required=false;
    else for(const input of form.querySelectorAll('[name=permisos]')) input.checked=JSON.parse(row.permisos).includes(input.value);
});
q('#user-form').onreset=()=>{q('#user-form').elements.password.required=true};
q('#role-form').onsubmit=async event=>{
    event.preventDefault();
    const form=event.target, values=data(form);
    values.permisos=new FormData(form).getAll('permisos');
    try { await api('/admin/roles',{method:'POST',body:JSON.stringify(values)}); form.reset(); await loadAdmin(); toast('Rol guardado'); }
    catch(error){toast(error.message,'danger')}
};
function view(name){qa('.view').forEach(v=>v.hidden=v.id!==name);qa('.nav').forEach(n=>n.classList.toggle('active',n.dataset.view===name));q('#page-title').textContent=({dashboard:'Tablero',products:'Productos',categories:'Categorias',warehouses:'Almacenes',movements:'Movimientos',reports:'Reportes',files:'Archivos FTP',cookies:'Cookies',users:'Usuarios',roles:'Roles y permisos'})[name]||name}
q('#login-form').onsubmit=async e=>{e.preventDefault();try{const r=await api('/login',{method:'POST',body:JSON.stringify(data(e.target))});user=r.data;q('#login-view').hidden=true;q('#app-view').hidden=false;q('#welcome').textContent=`${user.nombre} - ${user.rol}`;q('#hello').textContent=user.nombre;const admin=user.rol==='Administrador';qa('.admin-only').forEach(x=>x.hidden=!admin);
for(const [viewName,permission] of Object.entries({products:'productos.ver',categories:'catalogos.editar',warehouses:'catalogos.editar',files:'archivos.gestionar',reports:'reportes.exportar'})) q('[data-view="'+viewName+'"]').hidden=!can(permission);
q('#product-form').hidden=!can('catalogos.editar'); movement.hidden=!can('movimientos.crear'); qa('[data-go]').forEach(b=>b.hidden=movement.hidden);
q('[data-view="movements"]').hidden=movement.hidden&&!can('movimientos.ver');await loadData();if(admin)await loadAdmin()}catch(e){toast(e.message,'danger')}};
q('#logout').onclick=()=>api('/logout',{method:'POST'}).finally(()=>location.reload());q('#recover-button').onclick=async()=>{const email=prompt('Correo de administrador:');if(email){await api('/password/request',{method:'POST',body:JSON.stringify({email})});toast('Revisa tu correo.')}};qa('.nav').forEach(n=>n.onclick=()=>view(n.dataset.view));qa('[data-go]').forEach(b=>b.onclick=()=>{kind.value=b.dataset.type;syncMovement();view('movements')});
q('#product-form').onsubmit=e=>saveCatalog(e,'productos');q('#category-form').onsubmit=e=>saveCatalog(e,'categorias');q('#warehouse-form').onsubmit=e=>saveCatalog(e,'almacenes');async function saveCatalog(e,resource){e.preventDefault();try{await api(`/catalogos?resource=${resource}`,{method:'POST',body:JSON.stringify(data(e.target))});e.target.reset();await loadData();toast('Guardado correctamente')}catch(x){if(resource==='productos' && x.payload?.productos) offerRestock(x.payload.productos);else toast(x.message,'danger')}}
movement.onsubmit = async event => {
    event.preventDefault();
    const submit = movement.querySelector('button');
    if (submit.disabled) return;
    submit.disabled = true;
    let saved = false;
    try {
        await api('/movimientos',{method:'POST',body:JSON.stringify(data(movement))});
        saved = true;
        movement.reset();
        await loadData();
        toast('Movimiento registrado');
    } catch (error) {
        toast(saved ? 'Movimiento registrado. Recarga para consultar las existencias.' : error.message,'danger');
    } finally {
        submit.disabled = false;
    }
};
q('#user-form').onsubmit=async e=>{e.preventDefault();try{await api('/admin/usuarios',{method:'POST',body:JSON.stringify(data(e.target))});e.target.reset();await loadAdmin();toast('Usuario guardado')}catch(x){toast(x.message,'danger')}};
const token=new URLSearchParams(location.search).get('token');
if (token) {
    q('#login-form').hidden=true;
    q('#reset-form').hidden=false;
    q('#reset-form').onsubmit=async event=>{
        event.preventDefault();
        try {
            await api('/password/reset',{method:'POST',body:JSON.stringify({token,password:event.target.elements.password.value})});
            event.target.reset(); event.target.hidden=true; q('#login-form').hidden=false;
            history.replaceState({},'',location.pathname);
            toast('Contraseña actualizada. Ya puedes iniciar sesión.');
        } catch(error) { toast(error.message,'danger'); }
    };
}
q('#email-reminder').onclick=async()=>{
    const nombre=prompt('Nombre completo registrado del administrador');
    if(!nombre)return;
    try {const r=await api('/correo/recordar',{method:'POST',body:JSON.stringify({nombre})});toast(r.message)}
    catch(error){toast(error.message,'danger')}
};

api('/recordarme').then(result=>{if(result.email && !q('#login-form').elements.email.value){q('#login-form').elements.email.value=result.email;q('#remember').checked=true}}).catch(()=>{});

const folder=()=>q('#ftp-path').value.trim()||'.';
const remotePath=name=>folder()==='.'?name:folder()+'/'+name;
async function listFiles(){
    const select=q('#ftp-item').elements.namedItem('item');
    select.replaceChildren(new Option('Selecciona un elemento',''));
    q('#files-list').replaceChildren();
    const result=await api('/ftp?path='+encodeURIComponent(folder()));
    for(const name of result.data) select.add(new Option(name,name));
    q('#files-list').innerHTML=result.data.map(name=>'<li>'+esc(name)+'</li>').join('');
}
q('#load-files').onclick=()=>listFiles().catch(e=>toast(e.message,'danger'));
q('#ftp-path').oninput=()=>{q('#ftp-item').elements.namedItem('item').replaceChildren();q('#files-list').replaceChildren()};
q('#ftp-item').onsubmit=async e=>{
    e.preventDefault();
    const path=remotePath(e.target.elements.namedItem('item').value), action=e.submitter.value;
    if(action==='download'){location.assign('/api/ftp/descargar?path='+encodeURIComponent(path)); return}
    if(!confirm('¿Eliminar '+path+'?'))return;
    try {await api(action==='delete'?'/ftp':'/ftp/directorios',{method:'DELETE',body:JSON.stringify({path})});await listFiles()}
    catch(error){toast(error.message,'danger')}
};
q('#upload-form').onsubmit=async e=>{
    e.preventDefault(); const form=e.target, fields=new FormData(form);fields.set('path',folder());
    try {await api('/ftp',{method:'POST',body:fields});form.reset();await listFiles();toast('Evidencia subida')}
    catch(error){toast(error.message,'danger')}
};
q('#folder-form').onsubmit=async e=>{
    e.preventDefault();const form=e.target;
    try {await api('/ftp/directorios',{method:'POST',body:JSON.stringify({path:remotePath(form.elements.path.value)})});form.reset();await listFiles();toast('Carpeta creada')}
    catch(error){toast(error.message,'danger')}
};

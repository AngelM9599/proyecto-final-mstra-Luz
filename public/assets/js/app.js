const api = async (path, options = {}) => {
  const headers = options.body instanceof FormData ? (options.headers || {}) : { 'Content-Type': 'application/json', ...(options.headers || {}) };
  const response = await fetch(`/api${path}`, { ...options, headers });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(data.error || 'No fue posible completar la operación');
  return data;
};
const notice = (message, type = 'success') => document.querySelector('#alert').innerHTML = `<div class="alert alert-${type} alert-dismissible fade show">${message}<button class="btn-close" data-bs-dismiss="alert"></button></div>`;
const formData = form => Object.fromEntries(new FormData(form).entries());
const resource = name => api(`/catalogos?resource=${name}`);

async function loadDashboard() {
  try {
    const [products, movements, warehouses] = await Promise.all([resource('productos'), api('/movimientos'), resource('almacenes')]);
    document.querySelector('#product-count').textContent = products.data.length;
    document.querySelector('#movement-count').textContent = movements.data.length;
    document.querySelector('#warehouse-count').textContent = warehouses.data.length;
    document.querySelector('#products-table').innerHTML = products.data.map(p => `<tr><td>${p.sku}</td><td>${p.nombre}</td><td>$${p.precio}</td></tr>`).join('') || '<tr><td colspan="3" class="text-secondary">Sin productos registrados</td></tr>';
    document.querySelector('#movements-table').innerHTML = movements.data.map(m => `<tr><td><span class="badge text-bg-primary">${m.tipo}</span></td><td>${m.producto}</td><td>${m.cantidad}</td><td>${m.creado_en}</td></tr>`).join('') || '<tr><td colspan="4" class="text-secondary">Sin movimientos</td></tr>';
  } catch (error) { notice(error.message, 'danger'); }
}
document.querySelector('#login-form').addEventListener('submit', async event => {
  event.preventDefault();
  try { const response = await api('/login', { method: 'POST', body: JSON.stringify(formData(event.currentTarget)) }); document.querySelector('#login-view').hidden = true; document.querySelector('#app-view').hidden = false; document.querySelector('#welcome').textContent = `${response.data.nombre} · ${response.data.rol}`; document.querySelector('#nav-links').innerHTML = '<li class="nav-item"><button id="logout" class="btn btn-sm btn-light">Salir</button></li>'; document.querySelector('#logout').onclick = () => api('/logout',{method:'POST'}).finally(() => location.reload()); loadDashboard(); } catch (error) { notice(error.message, 'danger'); }
});
document.querySelector('#product-form').addEventListener('submit', async event => { event.preventDefault(); try { await api('/catalogos?resource=productos', { method:'POST', body:JSON.stringify(formData(event.currentTarget)) }); event.currentTarget.reset(); notice('Producto guardado'); loadDashboard(); } catch (error) { notice(error.message,'danger'); } });
document.querySelector('#movement-form').addEventListener('submit', async event => { event.preventDefault(); try { await api('/movimientos', { method:'POST', body:JSON.stringify(formData(event.currentTarget)) }); event.currentTarget.reset(); notice('Movimiento registrado'); loadDashboard(); } catch (error) { notice(error.message,'danger'); } });
document.querySelector('#load-files').onclick = async () => { try { const files = await api('/ftp'); document.querySelector('#files-list').innerHTML = files.data.map(file => `<li class="list-group-item">${file}</li>`).join('') || '<li class="list-group-item">No hay archivos</li>'; } catch (error) { notice(error.message,'danger'); } };
document.querySelector('#upload-form').addEventListener('submit', async event => { event.preventDefault(); try { await api('/ftp', { method:'POST', body:new FormData(event.currentTarget) }); event.currentTarget.reset(); notice('Archivo subido'); document.querySelector('#load-files').click(); } catch (error) { notice(error.message,'danger'); } });
document.querySelector('#folder-form').addEventListener('submit', async event => { event.preventDefault(); try { await api('/ftp/directorios', { method:'POST', body:JSON.stringify(formData(event.currentTarget)) }); event.currentTarget.reset(); notice('Carpeta creada'); document.querySelector('#load-files').click(); } catch (error) { notice(error.message,'danger'); } });
document.querySelectorAll('#tabs button').forEach(button => button.onclick = () => { document.querySelectorAll('#tabs button').forEach(b => b.classList.remove('active')); document.querySelectorAll('.panel').forEach(p => p.hidden = true); button.classList.add('active'); document.querySelector(`#${button.dataset.view}`).hidden = false; });


const restockDialog = q('#restock-dialog');
const restockForm = q('#restock-form');
let matchingItems = [];
function offerRestock(items) {
    matchingItems = items;
    restockForm.reset();
    q('#restock-error').textContent = '';
    q('#restock-product').replaceChildren(...items.map(p => new Option(p.nombre+' — '+p.categoria+' — $'+p.precio+' (ID '+p.id+')',p.id)));
    restockWarehouses();
    if (!restockDialog.open) restockDialog.showModal();
}
function restockWarehouses() {
    const item = matchingItems.find(p=>String(p.id)===q('#restock-product').value);
    const select = q('#restock-warehouse');
    select.replaceChildren(new Option('Selecciona un almacén',''));
    for (const warehouse of warehouses) {
        const stock = item?.almacenes.find(a=>String(a.id)===String(warehouse.id));
        select.add(new Option(warehouse.nombre+' ('+(stock?.cantidad ?? 0)+' disponibles)',warehouse.id));
    }
    if (item?.almacenes.length===1) select.value=item.almacenes[0].id;
}
q('#restock-product').onchange=restockWarehouses;
q('#restock-cancel').onclick=()=>restockDialog.close();
let nameLookup=0;
q('#product-form').elements.nombre.addEventListener('change',async event=>{
    const request=++nameLookup, name=event.target.value.trim();
    if(name.length<3)return;
    try {
        const result=await api('/catalogos?resource=productos&nombre='+encodeURIComponent(name));
        if(request===nameLookup && event.target.value.trim()===name && result.data.length) offerRestock(result.data);
    } catch(error){toast(error.message,'danger')}
});
restockForm.onsubmit=async event=>{
    event.preventDefault();
    const button=restockForm.querySelector('[type=submit]');
    if(button.disabled)return;
    button.disabled=true;
    q('#restock-error').textContent='';
    let saved=false;
    try {
        await api('/movimientos',{method:'POST',body:JSON.stringify({tipo:'entrada',...data(restockForm)})});
        saved=true;
        restockDialog.close();
        q('#product-form').reset();
        await loadData();
        toast('Stock agregado al producto existente');
    } catch(error) {
        if(saved)toast('Entrada registrada. Recarga para consultar las existencias.','danger');
        else q('#restock-error').textContent=error.message;
    } finally {button.disabled=false;}
};

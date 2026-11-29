(() => {
 const form=document.querySelector('[data-page-links-editor]');if(!form)return;
 const rows=form.querySelector('[data-page-link-rows]');
 function index(){rows.querySelectorAll('[data-page-link-row]').forEach((row,i)=>row.querySelectorAll('[data-field]').forEach(input=>{
  if(input.type==='checkbox'){
   let hidden=input.previousElementSibling;if(!hidden||!hidden.hasAttribute('data-checkbox-value')){hidden=document.createElement('input');hidden.type='hidden';hidden.dataset.checkboxValue='';input.before(hidden);}hidden.name=`links[${i}][is_visible]`;hidden.value='0';
  }input.name=`links[${i}][${input.dataset.field}]`;
 }));}
 form.addEventListener('click',event=>{
  const move=event.target.closest('[data-page-link-move]');if(move){const row=move.closest('[data-page-link-row]');if(move.dataset.pageLinkMove==='up'&&row.previousElementSibling)rows.insertBefore(row,row.previousElementSibling);if(move.dataset.pageLinkMove==='down'&&row.nextElementSibling)rows.insertBefore(row.nextElementSibling,row);index();move.focus();}
  const remove=event.target.closest('[data-page-link-remove]');if(remove){remove.closest('[data-page-link-row]').remove();index();}
  if(event.target.closest('[data-add-page-link]')){const select=form.querySelector('#add-page-link'),option=select.selectedOptions[0];if(!select.value)return;if([...rows.querySelectorAll('[data-field=page_id]')].some(input=>input.value===select.value))return;
   const fragment=form.querySelector('template').content.cloneNode(true);fragment.querySelector('[data-field=page_id]').value=select.value;fragment.querySelector('[data-page-link-title]').textContent=option.dataset.title;fragment.querySelector('[data-field=label]').dir=form.elements.locale.value==='en'?'ltr':'rtl';rows.append(fragment);index();select.value='';
  }
 });index();
})();

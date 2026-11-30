/* Local content controls; requests stay within the authenticated website. */
(() => {
    'use strict';
    let uploading=0;
    const token=()=>document.querySelector('input[name="_token"]')?.value||'';
    const report=message=>{
        let box=document.querySelector('[data-content-notice]');
        if(!box){box=document.createElement('div');box.className='alert alert-danger';box.dataset.contentNotice='';box.setAttribute('role','alert');document.querySelector('.main-content .section')?.prepend(box);}
        box.textContent=message;box.scrollIntoView({block:'center',behavior:'smooth'});
    };
    async function upload(file,endpoint=document.body.dataset.contentImageEndpoint){
        if(!file||!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>5*1024*1024)throw new Error('اختر صورة JPG أو PNG أو WebP لا يتجاوز حجمها5 ميغابايت.');
        const data=new FormData();data.append('image',file);data.append('_token',token());
        uploading++;
        let response;
        try { response=await fetch(endpoint,{method:'POST',body:data,headers:{Accept:'application/json'},credentials:'same-origin'}); } finally { uploading--; }
        const result=await response.json().catch(()=>({}));
        if(!response.ok)throw new Error(result.errors?Object.values(result.errors).flat().join(' '):'تعذر رفع الصورة. تحقق من الملف وتسجيل الدخول.');
        return result.url;
    }
    function updateOrder(container){container.querySelectorAll('[data-order-row]').forEach((row,index)=>row.querySelector('[data-block-order]').value=index*10);}
    document.addEventListener('click',event=>{
        const move=event.target.closest('[data-move-block]');
        if(move){const row=move.closest('[data-order-row]'),parent=row.parentElement;if(move.dataset.moveBlock==='up'&&row.previousElementSibling)parent.insertBefore(row,row.previousElementSibling);else if(move.dataset.moveBlock==='down'&&row.nextElementSibling)parent.insertBefore(row.nextElementSibling,row);updateOrder(parent);move.focus();}
        if(event.target.closest('[data-add-fee]')){const section=event.target.closest('[data-fees-editor]');section.querySelector('[data-fee-rows]').append(section.querySelector('template').content.cloneNode(true));updateFees(section);}
        const remove=event.target.closest('[data-remove-fee]');if(remove){const section=remove.closest('[data-fees-editor]');remove.closest('[data-fee-row]').remove();updateFees(section);}
    });
    function updateFees(section){
        const active=document.querySelector('#kind')?.value==='admissions';section.hidden=!active;
        const enabled=active&&section.querySelector('[data-manage-fees]').checked;
        section.querySelectorAll('input[name=manage_fees]').forEach(input=>input.disabled=!active);
        section.querySelectorAll('[data-fee-row]').forEach((row,index)=>{
            row.querySelectorAll('[data-fee-field]').forEach(input=>{input.name=`fees[${index}][${input.dataset.feeField}]`;input.disabled=!enabled;});
            row.querySelectorAll('[data-fee-poster],[data-remove-fee]').forEach(input=>input.disabled=!enabled);
        });
        section.querySelector('[data-add-fee]').disabled=!enabled;
    }
    function updateFacultyFields(){
        const active=document.querySelector('#kind')?.value==='faculty';
        document.querySelectorAll('[data-faculty-field]').forEach(group=>{group.hidden=!active;group.querySelectorAll('input').forEach(input=>input.disabled=!active);});
        const lecture=document.querySelector('#kind')?.value==='lecture';
        document.querySelectorAll('[data-lecture-field]').forEach(group=>{group.hidden=!lecture;group.querySelectorAll('fieldset,input,select').forEach(input=>input.disabled=!lecture);});
    }
    document.addEventListener('change',async event=>{
        if(event.target.id==='kind')updateFacultyFields();
        const section=document.querySelector('[data-fees-editor]');if(section&&(event.target.id==='kind'||event.target.matches('[data-manage-fees]')))updateFees(section);
        if(event.target.matches('[data-fee-poster]')){const input=event.target;input.disabled=true;try{const url=await upload(input.files[0]);input.closest('[data-fee-row]').querySelector('[data-poster-url]').value=url;}catch(error){report(error.message);}finally{input.value='';input.disabled=false;}}
    });
    function initialize(){
        document.querySelectorAll('[data-fees-editor]').forEach(updateFees);
        updateFacultyFields();
        if(!window.jQuery?.fn.summernote)return;
        window.jQuery('[data-content-editor]').each(function(){
            const field=this,editor=window.jQuery(field),english=field.dataset.editorLanguage==='en';
            editor.summernote({height:280,dialogsInBody:true,styleTags:['p','blockquote','h2','h3','h4'],lang:english?'en-US':'ar-AR',
                toolbar:[['style',['style']],['font',['bold','italic','underline','clear']],['paragraph',['ul','ol','paragraph']],['table',['table']],['insert',field.dataset.editorImages==='0'?['link']:['link','picture']],['view',['fullscreen','codeview']]],
                callbacks:{onImageUpload:files=>Array.from(files).forEach(async file=>{try{if(field.dataset.editorImages==='0')throw new Error('ارفع الصورة البديلة من خانات الصور والمرفقات في الطلب.');editor.summernote('insertImage',await upload(file,field.dataset.contentImageEndpoint||undefined));}catch(error){report(error.message);}})}
            });
            editor.next('.note-editor').find('.note-editable').attr('dir',english?'ltr':'rtl');
            editor.next('.note-editor').find('[data-toggle="dropdown"]').attr('data-bs-toggle','dropdown').removeAttr('data-toggle');
        });
        document.querySelectorAll('.modal [data-dismiss="modal"]').forEach(button=>button.setAttribute('data-bs-dismiss','modal'));
        document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',event=>{
            if(uploading){event.preventDefault();report('انتظر اكتمال رفع الصورة ثم احفظ التعديل.');return;}
            window.jQuery(form).find('[data-content-editor]').each(function(){this.value=window.jQuery(this).summernote('code');});
        }));
    }
    if(window.jQuery)window.jQuery(initialize);else if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initialize);else initialize();
})();

(() => {
    'use strict';
    const kind=document.querySelector('[data-request-kind]');
    function toggle(){
        if(!kind)return;
        document.querySelector('[data-request-text]').hidden=kind.value==='attachment';
        const files=document.querySelector('[data-request-files]');files.hidden=kind.value==='text';
        files.querySelectorAll('input').forEach(input=>input.disabled=kind.value==='text');
    }
    if(kind){kind.addEventListener('change',toggle);toggle();}
    const badge=document.querySelector('[data-editorial-count]');
    async function refresh(){
        if(!badge||document.hidden)return;
        try{const response=await fetch(badge.dataset.endpoint,{headers:{Accept:'application/json'},credentials:'same-origin'});if(!response.ok)return;
            const data=await response.json();badge.textContent=String(data.count);badge.hidden=data.count===0;
        }catch(_){}
    }
    refresh();if(badge){setInterval(refresh,45000);document.addEventListener('visibilitychange',refresh);}
})();

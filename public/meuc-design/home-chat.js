/* Homepage-only Tawk.to launcher. Does not set visitor identity or submit chat messages. */
(() => {
    'use strict';
    const root=document.getElementById('meuc-chat');
    if(!root||root.dataset.initialized)return;
    root.dataset.initialized='true';
    const button=document.getElementById('meuc-chat-launcher'),status=document.getElementById('meuc-chat-status'),fallback=document.getElementById('meuc-chat-fallback');
    const english=document.documentElement.lang==='en';
    const initial=status.textContent;
    let loading=false,ready=false,wantsOpen=false,script=null,timeout=null;
    // Use Tawk's anonymous per-browser session, retaining its own conversation continuity.
    // Discard any preset visitor identity from older snippets; never sign all visitors in as one user.
    const api=window.Tawk_API={};
    api.customStyle={...(api.customStyle||{}),zIndex:80,visibility:{desktop:{position:english?'bl':'br',xOffset:24,yOffset:24},mobile:{position:english?'bl':'br',xOffset:0,yOffset:0}}};
    function busy(value){loading=value;root.classList.toggle('is-loading',value);button.setAttribute('aria-busy',String(value));}
    function failure(){
        clearTimeout(timeout);busy(false);wantsOpen=false;root.hidden=false;button.setAttribute('aria-expanded','false');fallback.hidden=false;
        status.textContent=english?'Connection unavailable. Try again.':'تعذّر الاتصال، حاول مرة ثانية';
    }
    function availability(value){
        status.textContent=value==='online'?(english?'The college team is here to help':'فريق الكلية بخدمتك'):(english?'Leave the college team a message':'اترك رسالتك لفريق الكلية');
    }
    function restore(){
        const wasOpen=button.getAttribute('aria-expanded')==='true';root.hidden=false;button.setAttribute('aria-expanded','false');
        if(ready&&typeof api.hideWidget==='function')api.hideWidget();
        if(wasOpen&&!root.inert)button.focus({preventScroll:true});
    }
    function open(){
        if(!ready)return;
        try{wantsOpen=false;fallback.hidden=true;api.showWidget();api.maximize();}catch(_){failure();}
    }
    api.onBeforeLoad=()=>{if(typeof api.hideWidget==='function')api.hideWidget();};
    api.onLoad=()=>{
        clearTimeout(timeout);ready=true;busy(false);fallback.hidden=true;availability(typeof api.getStatus==='function'?api.getStatus():'offline');
        if(wantsOpen)open();else if(typeof api.hideWidget==='function')api.hideWidget();
    };
    api.onStatusChange=availability;
    api.onChatMaximized=()=>{button.setAttribute('aria-expanded','true');root.hidden=true;};
    api.onChatMinimized=restore;
    api.onChatHidden=()=>{root.hidden=false;button.setAttribute('aria-expanded','false');};
    function load(){
        if(loading)return;
        wantsOpen=true;fallback.hidden=true;busy(true);status.textContent=english?'Connecting to the college…':'جارٍ الاتصال بفريق الكلية…';
        timeout=setTimeout(failure,25000);
        if(script?.dataset.downloaded==='true'){
            // A late SDK load can still recover through onLoad. Keep the direct-chat fallback available.
            if(typeof api.start==='function')api.start({showWidget:true});
            return;
        }
        script?.remove();window.Tawk_LoadStart=new Date();script=document.createElement('script');
        script.src=root.dataset.chatEmbed;script.async=true;script.charset='UTF-8';script.crossOrigin='anonymous';script.id='meuc-tawk-embed';
        script.onload=()=>{script.dataset.downloaded='true';};script.onerror=failure;
        document.head.appendChild(script);
    }
    button.addEventListener('click',event=>{event.preventDefault();if(ready)open();else load();});
    button.addEventListener('keydown',event=>{if(event.key===' '){event.preventDefault();button.click();}});
    root.querySelector('[data-chat-dismiss]').addEventListener('click',()=>{fallback.hidden=true;status.textContent=ready?status.textContent:initial;button.focus({preventScroll:true});});
    const menu=document.getElementById('menu-toggle');
    if(menu){const sync=()=>{
        const open=menu.getAttribute('aria-expanded')==='true';root.dataset.menuOpen=String(open);root.inert=open;
        if(open&&ready&&typeof api.isChatMaximized==='function'&&api.isChatMaximized())api.minimize();
    };new MutationObserver(sync).observe(menu,{attributes:true,attributeFilter:['aria-expanded']});sync();}
})();

<script src="{{ asset('dist/js/scripts.js') }}"></script>
<script src="{{ asset('dist/js/custom.js') }}"></script>
<script>
(() => {
    // Load the editor only on forms that actually contain editable rich text.
    const ids = ['summary-ckeditor','summary-ckeditor_ar','summary-ckeditor_en','summary-ckeditor1'].filter(id => document.getElementById(id));
    if (!ids.length) return;
    function initialize() {
        if (!window.CKEDITOR) return;
        CKEDITOR.plugins.addExternal('lineheight', '/ckeditor/plugins/lineheight', 'plugin.js');
        ids.forEach(id => {
            if (CKEDITOR.instances[id]) return;
            CKEDITOR.replace(id, {
                filebrowserUploadUrl: @json(route('upload', ['_token' => csrf_token()])),
                filebrowserUploadMethod: 'form',
                language: id.endsWith('_en') ? 'en' : 'ar',
                versionCheck: false
            });
        });
    }
    if (window.CKEDITOR) initialize();
    else {
        const script = document.createElement('script');
        script.src = 'https://cdn.ckeditor.com/4.19.0/full/ckeditor.js';
        script.onload = initialize;
        document.head.appendChild(script);
    }
})();
</script>

/** File mutations are confined to the marked QA copy; port8000 is read-only. */
const pw = require('/Users/photoshop/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const fs = require('node:fs'), {execFileSync} = require('node:child_process'), crypto = require('node:crypto');
const root = process.env.MEUC_ADMIN_TEST_ROOT, base = 'http://127.0.0.1:8001', live = 'http://127.0.0.1:8000';
const engine = process.argv[2] || 'chromium';
if (!/^\/private\/tmp\/meuc-admin-controls-\d{8}-\d{6}$/.test(root || '') || !fs.existsSync(root+'/.meuc-admin-test')) throw Error('Isolated QA marker required');
const paths = {chromium:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',firefox:'/Users/photoshop/Library/Caches/ms-playwright/firefox-1555/firefox/Nightly.app/Contents/MacOS/firefox',webkit:'/Users/photoshop/Library/Caches/ms-playwright/webkit-2359/pw_run.sh'};
const shots = '/private/tmp/meuc-organization-languages-review', passed = [], errors = [], cspErrors = [];
fs.mkdirSync(shots,{recursive:true});
function check(ok,label) { if (!ok) throw Error(label); passed.push(label); }
function hash(buffer) { return crypto.createHash('sha256').update(buffer).digest('hex'); }
function record(page) {
    page.on('pageerror',error=>errors.push(error.message));
    page.on('console',message=>{if(message.type()==='error' && /Content Security Policy|frame-src|object-src/i.test(message.text()))cspErrors.push(message.text());});
}
function resource() {
    return JSON.parse(execFileSync('python3',['-c',"import sqlite3,json,sys;d=sqlite3.connect(sys.argv[1]+'/database.sqlite');d.row_factory=sqlite3.Row;print(json.dumps(dict(d.execute(\"select * from institutional_resources where slug='organization-chart'\").fetchone())))",root],{encoding:'utf8'}));
}
(async()=>{
    const browser=await pw[engine].launch({headless:true,executablePath:paths[engine]});
    try {
        const context=await browser.newContext({viewport:{width:1440,height:1000},locale:'ar-IQ',reducedMotion:'reduce'});
        await context.route('**/*',route=>[base,live].some(origin=>route.request().url().startsWith(origin+'/'))?route.continue():route.abort());
        const page=await context.newPage();record(page);
        if(engine==='chromium') {
            const account=JSON.parse(execFileSync('/opt/homebrew/bin/php',['scripts/admin-controls-test-account.php',root],{encoding:'utf8'}));
            const login=await (await context.request.get(base+'/admin/login')).text();
            const auth=await context.request.post(base+'/admin/login-submit',{form:{_token:login.match(/name="_token" value="([^"]+)"/)[1],email:account.email,password:account.password},maxRedirects:0});
            check(auth.status()===302,'Isolated administrator signed in');
            let item=resource();const edit=base+'/admin/ministry/resources/'+item.id+'/edit';
            await page.goto(edit,{waitUntil:'domcontentloaded'});
            check(await page.locator('#organization-documents').count()===1,'Dedicated language-specific organization controls');
            check(await page.locator('#resource-document').count()===1&&await page.locator('#resource-document-en').count()===1,'Independent Arabic and English upload inputs');
            const originalArabic=item.document,originalArabicBytes=fs.readFileSync(root+'/app/'+item.document);
            const englishPdf=Buffer.concat([originalArabicBytes,Buffer.from('\n% Isolated English upload QA\n')]);
            async function save(files,extra={}) {
                await page.goto(edit,{waitUntil:'domcontentloaded'});
                const values=await page.locator('[data-resource-editor]').evaluate(form=>Object.fromEntries([...new FormData(form)].filter(([,value])=>typeof value==='string')));
                const response=await context.request.post(base+'/admin/ministry/resources/'+item.id,{multipart:{...values,...extra,...files},maxRedirects:0});
                check(response.status()===302,'Admin update redirects after save');
                await page.goto(edit,{waitUntil:'domcontentloaded'});
                check(await page.locator('.alert-danger').count()===0,'Admin update has no validation errors');item=resource();
            }
            await save({document_en:{name:'english-chart.pdf',mimeType:'application/pdf',buffer:englishPdf}});
            check(item.document===originalArabic&&hash(fs.readFileSync(root+'/app/'+item.document))===hash(originalArabicBytes),'English-only upload preserves Arabic file');
            for(const language of ['ar','en']) {
                const response=await page.goto(base+'/resource/'+item.slug+'?lang='+language,{waitUntil:'domcontentloaded'});
                check(response.status()===200,'PDF organization page loads in '+language);
                const frame=page.locator('[data-organization-pdf]');await page.locator('[data-organization-pdf][data-state=ready]').waitFor();check(await frame.count()===1,'Large PDF canvas viewer renders in '+language);
                const src=await frame.getAttribute('data-url');check(new URL(src).searchParams.get('lang')===language,'PDF preview explicitly retains '+language);
                const full=page.locator('.meuc-organization-open'),download=page.locator('.meuc-organization-download');
                check(await full.getAttribute('target')==='_blank','Full PDF opens in a new tab');
                const inline=await context.request.get(src.split('#')[0]);
                check(inline.status()===200&&inline.headers()['content-type'].includes('application/pdf'),'Inline PDF has the correct MIME type');
                check(!String(inline.headers()['content-disposition']).includes('attachment'),'Full PDF is served inline');
                const file=await context.request.get(await download.getAttribute('href'));
                check(file.status()===200&&file.headers()['content-disposition'].includes('organizational-chart-'+language+'.pdf'),'Download has a language-specific filename');
                check(hash(await file.body())===hash(language==='ar'?originalArabicBytes:englishPdf),'Correct '+language+' file bytes are downloaded');
                const box=await frame.boundingBox();check(box.width>1100&&box.height>=620,'PDF viewer uses a large desktop area');
                await page.locator('[data-pdf-in]').click();await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                check(await page.locator('[data-pdf-level]').textContent()==='150%','PDF zoom redraws the chart');
                await page.locator('[data-pdf-fit]').click();await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                await page.locator('.meuc-organization-chart').screenshot({path:shots+'/chromium-pdf-'+language+'.png'});
            }
            await page.goto(edit,{waitUntil:'domcontentloaded'});await page.setViewportSize({width:390,height:900});
            await page.locator('#organization-documents').scrollIntoViewIfNeeded();
            check(await page.evaluate(()=>document.documentElement.scrollWidth)<=391,'Language controls fit a phone');
            await page.locator('#organization-documents').screenshot({path:shots+'/chromium-admin-390.png'});
            if(process.env.MEUC_PDF_QA_SAMPLE) {
                await save({document_en:{name:'english-multipage.pdf',mimeType:'application/pdf',buffer:fs.readFileSync(process.env.MEUC_PDF_QA_SAMPLE)}});
                await page.goto(base+'/resource/organization-chart?lang=en',{waitUntil:'domcontentloaded'});
                await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                check(await page.locator('.meuc-organization-pages').isVisible(),'Multi-page PDF has page navigation');
                check(await page.locator('[data-pdf-prev]').isDisabled(),'Previous page stops at page one');
                await page.locator('[data-pdf-next]').click();await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                check((await page.locator('[data-pdf-page]').textContent()).startsWith('2 /'),'Next PDF page is rendered');
                await page.locator('[data-pdf-prev]').click();await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                check((await page.locator('[data-pdf-page]').textContent()).startsWith('1 /'),'Previous PDF page is rendered');
                for(let i=0;i<6;i++)await page.locator('[data-pdf-in]').click();
                await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                check(await page.locator('[data-pdf-level]').textContent()==='400%'&&await page.locator('[data-pdf-in]').isDisabled(),'Rapid PDF zoom stops safely at 400 percent');
                check(await page.locator('[data-organization-pdf] canvas').evaluate(c=>c.width*c.height<=8_000_000&&c.width<=4096&&c.height<=4096),'High zoom respects mobile canvas memory limits');
                await page.setViewportSize({width:768,height:1000});await page.locator('[data-pdf-fit]').click();
                await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
                check(await page.evaluate(()=>document.documentElement.scrollWidth)<=769,'PDF redraws on orientation and width changes');
            }
            const keptArabic=item.document;
            await save({}, {remove_document_en:'1'});
            check(item.document===keptArabic&&!item.document_en,'Removing English preserves the Arabic document');
            await page.goto(base+'/resource/organization-chart?lang=en',{waitUntil:'domcontentloaded'});
            check(await page.locator('.meuc-organization-empty').isVisible(),'Missing English file has an honest empty state');
            check(await page.locator('.meuc-organization-open,.meuc-organization-download').count()===0,'Missing language has no broken file actions');
            const chart=fs.readFileSync(root+'/app/editorial-archive/e5703527a4d0c66cf3744254e4c5c8484f7b48fab6cb033f95a9331e0f421949.png');
            await save({document:{name:'arabic-chart.png',mimeType:'image/png',buffer:chart},document_en:{name:'english-chart.png',mimeType:'image/png',buffer:chart}});
        }
        for(const width of [390,768,1440])for(const language of ['ar','en']) {
            await page.setViewportSize({width,height:1000});
            const response=await page.goto(base+'/resource/organization-chart?lang='+language,{waitUntil:'domcontentloaded'});
            check(response.status()===200,engine+' image chart loads '+width+' '+language);
            check(await page.locator('html').getAttribute('dir')===(language==='ar'?'rtl':'ltr'),'Correct document direction '+width+' '+language);
            const image=page.locator('.meuc-organization-chart img');await image.waitFor();
            await image.evaluate(img=>img.decode());
            check(await image.evaluate(img=>img.naturalWidth>0),'Chart image is decoded');
            check(await page.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'No page overflow '+width+' '+language);
            const full=page.locator('.meuc-organization-open'),download=page.locator('.meuc-organization-download');
            check(new URL(await full.getAttribute('href')).searchParams.get('lang')===language&&new URL(await download.getAttribute('href')).searchParams.get('lang')===language,'Both actions preserve language');
            check(await page.locator('.meuc-organization-zoom').isVisible(),'Image zoom controls are available');
            for(let i=0;i<2;i++)await page.locator('[data-chart-in]').click();
            check((await page.locator('[data-chart-level]').textContent()).trim()==='200%','Zoom reaches 200 percent');
            check(await page.locator('.meuc-organization-viewport').evaluate(el=>el.scrollWidth>el.clientWidth),'Large image scrolls within viewer');
            await page.locator('[data-chart-fit]').click();
            check((await page.locator('[data-chart-level]').textContent()).trim()==='100%','Fit-to-width resets zoom');
            check(await page.locator('[data-chart-out]').isDisabled(),'Zoom out stops at fit-to-width');
            await page.locator('.meuc-organization-chart').screenshot({path:shots+'/'+engine+'-image-'+width+'-'+language+'.png'});
        }
        // The current live Arabic PDF is inspected without submitting any form.
        for(const width of [390,1440]) {
            await page.setViewportSize({width,height:1000});
            const response=await page.goto(live+'/resource/organization-chart?lang=ar',{waitUntil:'domcontentloaded'});
            check(response.status()===200,'Live organization page remains available '+width);
            const frame=page.locator('[data-organization-pdf]');
            await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
            check(await frame.count()===1&&await frame.isVisible(),'Live Arabic PDF renders in the new viewer '+width);
            check(await frame.locator('canvas').evaluate(canvas=>canvas.width>300&&canvas.height>200),'Live PDF canvas has readable resolution '+width);
            await page.locator('[data-pdf-in]').click();await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
            check(await page.locator('[data-pdf-level]').textContent()==='150%','Live PDF zoom works '+width);
            await page.locator('[data-pdf-fit]').click();await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
            check(await page.locator('.meuc-organization-open').count()===1&&await page.locator('.meuc-organization-download').count()===1,'Both live file actions are visible '+width);
            check(await page.evaluate(()=>document.documentElement.scrollWidth)<=width+1,'Live PDF page fits '+width);
            await page.locator('.meuc-organization-chart').screenshot({path:shots+'/'+engine+'-live-pdf-'+width+'.png'});
        }
        await page.goto(live+'/resource/organization-chart?lang=en',{waitUntil:'domcontentloaded'});
        if(await page.locator('.meuc-organization-empty').count()) {
            check(await page.locator('.meuc-organization-empty').isVisible(),'Missing live English file is explained clearly');
            check(await page.locator('.meuc-organization-chart canvas,.meuc-organization-chart img').count()===0,'Arabic file is not substituted on the English page');
        } else {
            const pdf=page.locator('[data-organization-pdf]');
            if(await pdf.count())await page.locator('[data-organization-pdf][data-state=ready]').waitFor();
            else await page.locator('.meuc-organization-chart img').evaluate(img=>img.decode());
            const download=await page.locator('.meuc-organization-download').getAttribute('href');
            check(new URL(download).searchParams.get('lang')==='en','Live English file retains its own language');
            const file=await context.request.get(download);
            check(file.status()===200&&file.headers()['content-disposition'].includes('organizational-chart-en.'),'Uploaded live English file downloads correctly');
            await page.locator('.meuc-organization-chart').screenshot({path:shots+'/'+engine+'-live-english.png'});
        }
        check(errors.length===0,'No JavaScript errors');check(cspErrors.length===0,'No viewer CSP violations');
        console.log(JSON.stringify({engine,checks:passed.length,errors,cspErrors}));
    } finally {
        await browser.close();
        fs.writeFileSync('storage/app/organization-languages-'+engine+'-checks.json',JSON.stringify({date:new Date().toISOString(),passed,errors,cspErrors},null,2));
    }
})().catch(error=>{console.error(error);process.exitCode=1});

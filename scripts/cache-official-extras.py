#!/usr/bin/env python3
"""Read public teacher profiles/albums and the site's public English view; no account login."""
import concurrent.futures,hashlib,html,importlib.util,json,re,subprocess,os
from pathlib import Path
from urllib.parse import urljoin,urlparse
from datetime import datetime,timezone
spec=importlib.util.spec_from_file_location('official',str(Path(__file__).with_name('cache-official-site.py')))
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
records=json.loads((m.CACHE/'snapshot-manifest.json').read_text())
byurl={r['url']:r for r in records}
extra=[]
for url,pattern in [('https://academic.meuc.edu.iq/',r'^https://academic\.meuc\.edu\.iq/teachers/\d+$'),('https://meuc.edu.iq/album-gallery',r'^https://meuc\.edu\.iq/album/[^/?#]+$')]:
 dom=m.Document((m.CACHE/byurl[url]['file']).read_text()).root
 extra.extend(urljoin(url,n.attrs['href']) for n in dom.all(lambda n:n.tag=='a' and n.attrs.get('href')) if re.match(pattern,urljoin(url,n.attrs['href'])))
extra=list(dict.fromkeys(extra))[:60]
with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
 for record in pool.map(m.fetch,extra):
  records.append(record);print(json.dumps({'url':record['url'],'status':record['status']},ensure_ascii=False),flush=True)
records=list({r['url']:r for r in records}.values())
(m.CACHE/'snapshot-manifest.json').write_text(json.dumps(records,ensure_ascii=False,indent=2))
# A separate, newly created public-language session; it contains no user login.
cookie=m.CACHE/'public-language-cookie.txt';landing=m.CACHE/'public-language-landing.html'
def curl(args):return subprocess.run(['curl','--fail','--location','--proto','=https','--max-time','25','--silent','--show-error',*args],capture_output=True,text=True)
result=curl(['--cookie-jar',str(cookie),'--output',str(landing),'https://meuc.edu.iq/'])
if result.returncode:raise SystemExit(result.stderr)
cookie.chmod(0o600)
dom=m.Document(landing.read_text()).root
form=dom.find(lambda n:n.tag=='form' and '/language/switch' in n.attrs.get('action',''))
token=form.find(lambda n:n.tag=='input' and n.attrs.get('name')=='_token').attrs['value']
result=curl(['--cookie',str(cookie),'--cookie-jar',str(cookie),'--referer','https://meuc.edu.iq/','--data-urlencode','_token='+token,'--data-urlencode','short_name=en','--output',str(m.CACHE/'public-language-response.html'),'https://meuc.edu.iq/language/switch'])
if result.returncode:raise SystemExit(result.stderr)
english=[]
selected=['https://meuc.edu.iq/','https://meuc.edu.iq/about','https://meuc.edu.iq/faq','https://meuc.edu.iq/contact','https://meuc.edu.iq/privacy-policy','https://meuc.edu.iq/terms-and-conditions']
selected += ['https://meuc.edu.iq/departs/'+str(i) for i in [1,33,34,35,36,37,38,39]]
selected += [r['url'] for r in records if '/page-detail/' in r['url'] or '/news-detail/' in r['url']]
def english_fetch(url):
 key=hashlib.sha256((url+'|en').encode()).hexdigest()[:24];path=m.CACHE/(key+'.html')
 if path.exists() and (m.CACHE/(key+'.json')).exists():return json.loads((m.CACHE/(key+'.json')).read_text())
 result=curl(['--cookie',str(cookie),'--output',str(path),'--write-out','%{http_code}',url])
 if result.returncode:return {'url':url,'locale':'en','status':None,'error':result.stderr}
 body=path.read_bytes();record={'url':url,'locale':'en','status':int(result.stdout),'file':path.name,'sha256':hashlib.sha256(body).hexdigest(),'bytes':len(body),'fetched_at':datetime.now(timezone.utc).isoformat()}
 (m.CACHE/(key+'.json')).write_text(json.dumps(record,ensure_ascii=False,indent=2));return record
with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
 for record in pool.map(english_fetch,selected):
  english.append(record);print(json.dumps({'url':record['url'],'locale':'en','status':record['status']},ensure_ascii=False),flush=True)
(m.CACHE/'english-manifest.json').write_text(json.dumps(english,ensure_ascii=False,indent=2))
cookie.unlink(missing_ok=True);landing.unlink(missing_ok=True);(m.CACHE/'public-language-response.html').unlink(missing_ok=True)
print(json.dumps({'extra_pages':len(extra),'english_pages':len(english)}),flush=True)

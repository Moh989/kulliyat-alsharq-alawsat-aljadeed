#!/usr/bin/env python3
"""Cache only public assets linked by official college pages, without editing the originals."""
import concurrent.futures,hashlib,json,subprocess
from pathlib import Path
from urllib.parse import urlparse,unquote
from datetime import datetime,timezone
ROOT=Path(__file__).resolve().parent.parent;CACHE=ROOT/'storage/app/official-source-cache';ASSETS=CACHE/'assets';ASSETS.mkdir(exist_ok=True)
payload=json.loads((CACHE/'extracted-content.json').read_text())
def fetch(url):
 p=urlparse(url)
 if p.scheme!='https' or p.hostname not in ['meuc.edu.iq','academic.meuc.edu.iq'] or p.username or p.password:return {'url':url,'error':'Source is not a public college HTTPS URL.'}
 key=hashlib.sha256(url.encode()).hexdigest()[:24];meta=ASSETS/(key+'.json')
 if meta.exists():
  record=json.loads(meta.read_text())
  if (ASSETS/record.get('file','')).is_file():return record
 temp=ASSETS/(key+'.download')
 result=subprocess.run(['curl','--fail','--proto','=https','--max-time','25','--retry','1','--silent','--show-error','--max-filesize','41943040','--output',str(temp),'--write-out','%{http_code}\n%{content_type}\n',url],capture_output=True,text=True)
 if result.returncode or not result.stdout.startswith('200\n'):
  temp.unlink(missing_ok=True);return {'url':url,'error':result.stderr.strip() or result.stdout.strip()}
 data=temp.read_bytes();ext=Path(unquote(p.path)).suffix.lower().lstrip('.')
 if data.startswith(b'\xff\xd8\xff'):ext='jpg'
 elif data.startswith(b'\x89PNG'):ext='png'
 elif data.startswith(b'%PDF'):ext='pdf'
 elif data[:4]==b'RIFF' and data[8:12]==b'WEBP':ext='webp'
 elif data[:4]==b'PK\x03\x04' and ext in ['docx','xlsx']:pass
 else:temp.unlink(missing_ok=True);return {'url':url,'error':'Unexpected asset format.'}
 path=ASSETS/(key+'.'+ext);temp.replace(path)
 record={'url':url,'file':path.name,'sha256':hashlib.sha256(data).hexdigest(),'bytes':len(data),'format':ext,'fetched_at':datetime.now(timezone.utc).isoformat()};meta.write_text(json.dumps(record,ensure_ascii=False,indent=2));return record
records=[]
with concurrent.futures.ThreadPoolExecutor(max_workers=3)as pool:
 for record in pool.map(fetch,payload['assets']):
  records.append(record)
  if record.get('error') or len(records)%15==0:print(json.dumps({'completed':len(records),'url':record['url'],'bytes':record.get('bytes'),'error':record.get('error')},ensure_ascii=False),flush=True)
(ASSETS/'manifest.json').write_text(json.dumps(records,ensure_ascii=False,indent=2))
print(json.dumps({'assets':len(records),'cached':sum('file'in r for r in records),'failed':sum('error'in r for r in records),'total_bytes':sum(r.get('bytes',0)for r in records)},ensure_ascii=False),flush=True)

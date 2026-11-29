#!/usr/bin/env python3
"""Build a reviewed, attributed dynamic-page payload and mirror only its public files."""
import argparse,collections,concurrent.futures,hashlib,html,importlib.util,json,re,subprocess
from pathlib import Path
from urllib.parse import urljoin,urlparse,quote,urlunparse
spec=importlib.util.spec_from_file_location('college_dom',str(Path(__file__).with_name('cache-official-site.py')));m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
BASE='https://meuc.edu.iq/'
def normal(value):return re.sub(r'\s+',' ',html.unescape(value)).strip()
def role(title):
 t=title.lower()
 if re.search(r'\b(?:vision|mission)\b',t)or any(x in t for x in ['الرؤي','الرؤية','الرسالة']):return 'vision'
 if any(x in t for x in ['head','رئيس القسم']):return 'head'
 if any(x in t for x in ['objectives','اهدافنا']):return 'objectives'
 if any(x in t for x in ['services','خدماتنا']):return 'services'
 if any(x in t for x in ['conduct','لوائح']):return 'conduct'
 return None

def main():
 ap=argparse.ArgumentParser();ap.add_argument('--snapshot',required=True);args=ap.parse_args();folder=Path(args.snapshot).resolve();assert folder.parent==m.ROOT/'storage/app'
 manifest=json.loads((folder/'manifest.json').read_text());assert manifest['source']==BASE and not manifest['source_errors']
 arabic={r['remote_id']:r for r in manifest['arabic']if r['valid_page']};placements={int(k):v for k,v in manifest['placements'].items()};pairs={};used=set();pair_evidence=[]
 for eid,items in placements.items():
  if any(x['language']=='ar'for x in items):continue
  ens=[x for x in items if x['kind']=='department'and x['language']=='en']
  for en in ens:
   category=role(en.get('label_en',''))
   candidates=[aid for aid,arr in placements.items()if aid!=eid and any(x['kind']=='department'and x['language']=='ar'and x['department_remote_id']==en['department_remote_id']and category and role(x.get('label_ar',''))==category for x in arr)]
   if len(candidates)==1 and candidates[0]not in used:
    pairs[candidates[0]]=eid;used.add(candidates[0]);pair_evidence.append({'arabic':candidates[0],'english':eid,'department_remote_id':en['department_remote_id'],'role':category});break
  else:raise RuntimeError('English page has no unique Arabic counterpart: '+str(eid))
 def extract(pid):
  rec=arabic[pid];path=folder/rec['file'];assert hashlib.sha256(path.read_bytes()).hexdigest()==rec['sha256'];root=m.Document(path.read_text()).root
  for node in root.all(lambda n:bool(n.attrs.get('data-cfemail'))):
   try:
    data=bytes.fromhex(node.attrs['data-cfemail']);address=bytes(b^data[0]for b in data[1:]).decode();node.children=[address];node.attrs['href']='mailto:'+address
   except(ValueError,UnicodeDecodeError):pass
  for node in root.all(lambda n:n.tag=='a'and '/cdn-cgi/l/email-protection#'in n.attrs.get('href','')):
   try:
    code=node.attrs['href'].split('#',1)[1];data=bytes.fromhex(code);address=bytes(b^data[0]for b in data[1:]).decode();node.attrs['href']='mailto:'+address
   except(ValueError,UnicodeDecodeError):pass
  for node in root.all(lambda n:n.tag in['a','img']):
   field='href'if node.tag=='a'else'src'
   if node.attrs.get(field):node.attrs[field]=urljoin(rec['url'],node.attrs[field]).replace('https://www.meuc.edu.iq/','https://meuc.edu.iq/').replace('http://meuc.edu.iq/','https://meuc.edu.iq/')
  body=root.find(lambda n:n.has('main-text'));area=root.find(lambda n:n.has('page-content'));heading=root.find(lambda n:n.tag in['h1','h2']);photo=next((n.attrs['src']for n in area.all(lambda n:n.tag=='img'and n.attrs.get('src'))if not n.closest(lambda n:n is body)),None)
  return {'title':heading.clean_text()if heading else '', 'body':body.html(),'photo':photo,'source_sha256':rec['sha256']}
 assets=collections.defaultdict(set);rows=[]
 for pid in sorted(set(arabic)-set(pairs.values())):
  ar=extract(pid);eid=pairs.get(pid);en=extract(eid)if eid else None;places=placements.get(pid,[])+(placements.get(eid,[])if eid else [])
  icon=next((p['icon_url']for p in places if p.get('icon_url')),'')
  if not icon:
   home=m.Document((folder/'home.html').read_text()).root
   for a in home.all(lambda n:n.tag=='a'and n.attrs.get('href','').rstrip('/')==BASE+'page-detail/'+str(pid)):
    image=a.parent.find(lambda n:n.tag=='img'and n.attrs.get('src'))
    if image:icon=urljoin(BASE,image.attrs['src']);break
  r={'remote_id':pid,'english_remote_id':eid,'source_url':BASE+'page-detail/'+str(pid),'title_ar':ar['title'],'title_en':en['title']if en else None,'body_ar':ar['body'],'body_en':en['body']if en else None,'photo':ar['photo'],'photo_en':en['photo']if en else None,'icon':icon,'placements':places,'source_sha256_ar':ar['source_sha256'],'source_sha256_en':en['source_sha256']if en else None,'unlinked':not places}
  if not r['title_ar']:raise RuntimeError('Source title missing: '+str(pid))
  for field in['photo','photo_en','icon']:
   if r[field]:assets[r[field]].add(pid)
  for body in[ar['body'],en['body']if en else '']:
   tree=m.Document(body).root
   for node in tree.all(lambda n:n.tag in['a','img']):
    url=node.attrs.get('href'if node.tag=='a'else'src','');parts=urlparse(url)
    if parts.hostname=='meuc.edu.iq'and parts.path.startswith('/uploads/'):assets[url].add(pid)
  rows.append(r)
 target=folder/'assets';target.mkdir(exist_ok=True)
 def download(item):
  url,ids=item;parts=urlparse(url);assert parts.hostname=='meuc.edu.iq'and parts.path.startswith('/uploads/')
  key=hashlib.sha256(url.encode()).hexdigest()[:24];p=target/(key+'.bin');meta=target/(key+'.json')
  if meta.exists():
   record=json.loads(meta.read_text())
   if p.exists()and hashlib.sha256(p.read_bytes()).hexdigest()==record.get('sha256'):return record
  encoded=urlunparse(parts._replace(path=quote(parts.path,safe='/%._-()')))
  result=subprocess.run(['curl','--fail','--location','--proto','=https','--proto-redir','=https','--max-time','90','--max-filesize','134217728','--retry','1','--silent','--show-error','--output',str(p),'--write-out','%{url_effective}',encoded],capture_output=True,text=True)
  if result.returncode:return {'url':url,'error':result.stderr.strip(),'used_by':sorted(ids)}
  if urlparse(result.stdout).hostname!='meuc.edu.iq':raise RuntimeError('Asset redirect leaves official host')
  data=p.read_bytes();head=data[:1024];extension=None
  if head.startswith(b'\xff\xd8\xff'):extension='jpg'
  elif head.startswith(b'\x89PNG\r\n\x1a\n'):extension='png'
  elif head.startswith((b'GIF87a',b'GIF89a')):extension='gif'
  elif head.startswith(b'RIFF')and head[8:12]==b'WEBP':extension='webp'
  elif b'%PDF-'in head:extension='pdf'
  elif head.startswith(b'PK\x03\x04')and Path(parts.path).suffix.lower()in['.docx','.xlsx','.pptx']:extension=Path(parts.path).suffix[1:].lower()
  if not extension:return {'url':url,'error':'Unsupported source file signature','used_by':sorted(ids),'bytes':len(data)}
  record={'url':url,'file':p.name,'extension':extension,'sha256':hashlib.sha256(data).hexdigest(),'bytes':len(data),'used_by':sorted(ids)};meta.write_text(json.dumps(record,ensure_ascii=False,indent=2));return record
 records=[]
 with concurrent.futures.ThreadPoolExecutor(max_workers=3)as pool:
  for i,record in enumerate(pool.map(download,assets.items())):
   records.append(record)
   if record.get('error')or(i+1)%10==0:print(json.dumps({'files':i+1,'url':record['url'],'bytes':record.get('bytes'),'error':record.get('error')},ensure_ascii=False),flush=True)
 payload={'source':BASE,'fetched_at':manifest['fetched_at'],'prepared_at':__import__('datetime').datetime.now(__import__('datetime').timezone.utc).isoformat(),'source_pages':len(arabic),'pairs':pair_evidence,'pages':rows,'departments':manifest['departments'],'assets':records,'errors':[r for r in records if r.get('error')]}
 (folder/'payload.json').write_text(json.dumps(payload,ensure_ascii=False,indent=2))
 print(json.dumps({'source_pages':len(arabic),'bilingual_pages':len(pairs),'records':len(rows),'unlinked':[r['remote_id']for r in rows if r['unlinked']],'assets':len(records),'bytes':sum(r.get('bytes',0)for r in records),'errors':len(payload['errors'])}),flush=True)
if __name__=='__main__':main()

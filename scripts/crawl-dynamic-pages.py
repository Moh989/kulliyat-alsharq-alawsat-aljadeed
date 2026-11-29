#!/usr/bin/env python3
"""Snapshot the public legacy dynamic pages and their observed link order. No database writes."""
import argparse,concurrent.futures,hashlib,html,importlib.util,json,re,subprocess,time
from pathlib import Path
from urllib.parse import urlparse,urljoin
from datetime import datetime,timezone
spec=importlib.util.spec_from_file_location('college_dom',str(Path(__file__).with_name('cache-official-site.py')))
dom=importlib.util.module_from_spec(spec);spec.loader.exec_module(dom)
BASE='https://meuc.edu.iq/'
def canonical(url,base=BASE):
 p=urlparse(urljoin(base,html.unescape(url)));host=(p.hostname or '').lower()
 if host in ['meuc.edu.iq','www.meuc.edu.iq']:return BASE.rstrip('/')+p.path+(('?'+p.query)if p.query else '')
 return urljoin(base,html.unescape(url))
def page_id(url):
 p=urlparse(canonical(url));m=re.fullmatch('/page-detail/(\d+)/?',p.path)
 return int(m[1])if p.hostname=='meuc.edu.iq' and m else None
def department_id(url):
 p=urlparse(canonical(url));m=re.fullmatch('/departs/(\d+)/?',p.path)
 return int(m[1])if p.hostname=='meuc.edu.iq' and m else None
def root(path):return dom.Document(path.read_text(errors='replace')).root
def in_footer(node):return node.closest(lambda n:n.tag=='footer' or n.attrs.get('id')=='footer' or n.has('footer')) is not None

def main():
 ap=argparse.ArgumentParser();ap.add_argument('--snapshot',required=True);args=ap.parse_args();folder=Path(args.snapshot).resolve()
 assert folder.parent==dom.ROOT/'storage/app' and re.fullmatch(r'dynamic-page-source-\d{8}-\d{6}',folder.name)
 folder.mkdir(exist_ok=True);records=[]
 def fetch(url,name,cookie=None):
  path=folder/(name+'.html');meta=folder/(name+'.json')
  if meta.exists():
   record=json.loads(meta.read_text())
   if path.exists() and hashlib.sha256(path.read_bytes()).hexdigest()==record.get('sha256'):return record
  record={'url':url,'file':path.name,'language':'en'if cookie else 'ar'}
  for attempt in range(3):
   command=['curl','--location','--proto','=https','--proto-redir','=https','--max-time','30','--max-filesize','67108864','--silent','--show-error','--output',str(path),'--write-out','%{http_code}\n%{url_effective}',url]
   if cookie:command[1:1]=['--cookie',str(cookie)]
   response=subprocess.run(command,capture_output=True,text=True);lines=response.stdout.splitlines();status=int(lines[0])if lines and lines[0].isdigit()else 0
   effective=lines[1]if len(lines)>1 else url
   if urlparse(effective).hostname!='meuc.edu.iq':raise RuntimeError('Unexpected redirect: '+effective)
   if response.returncode==0 and status not in [429,502,503,504]:break
   time.sleep(.4*(attempt+1))
  record.update(status=status,effective_url=effective,error=response.stderr.strip()if response.returncode else None,fetched_at=datetime.now(timezone.utc).isoformat())
  if path.exists():record.update(bytes=path.stat().st_size,sha256=hashlib.sha256(path.read_bytes()).hexdigest())
  meta.write_text(json.dumps(record,ensure_ascii=False,indent=2));return record
 home=fetch(BASE,'home');records.append(home)
 if home['status']!=200:raise RuntimeError('Homepage unavailable')
 landing=root(folder/home['file']);placements={};departments=[]
 def add_placement(pid,kind,owner,order,label,icon='',language='ar'):
  value={'kind':kind,'department_remote_id':owner,'order':order,'language':language,'label_'+language:label,'icon_url':canonical(icon)if icon else ''}
  items=placements.setdefault(pid,[])
  if not any(x['kind']==kind and x['department_remote_id']==owner and x.get('language','ar')==language for x in items):items.append(value)
 for link in landing.all(lambda n:n.tag=='a' and n.attrs.get('href')):
  url=canonical(link.attrs['href']);pid=page_id(url);did=department_id(url)
  if did and did not in [d['remote_id']for d in departments]:departments.append({'remote_id':did,'url':url,'title_ar':link.clean_text(),'order':len(departments)})
  if pid:
   kind='footer'if in_footer(link)else 'home';icon=link.find(lambda n:n.tag=='img'and n.attrs.get('src'))
   add_placement(pid,kind,0,len([p for v in placements.values()for p in v if p['kind']==kind]),link.clean_text(),icon.attrs.get('src')if icon else '')
 with concurrent.futures.ThreadPoolExecutor(max_workers=3)as pool:
  for i,(dep,record)in enumerate(zip(departments,pool.map(lambda dep:fetch(dep['url'],'department-'+str(dep['remote_id'])),departments))):
   records.append(record);dep['status']=record['status'];dep['file']=record['file'];order=0
   if record['status']==200:
    d=root(folder/record['file'])
    for link in d.all(lambda n:n.tag=='a'and n.attrs.get('href')):
     pid=page_id(link.attrs['href'])
     if pid and not in_footer(link) and (link.has('portal-gateway') or link.closest(lambda n:n.has('enchanted-links-realm'))):
      icon=link.find(lambda n:n.tag=='img'and n.attrs.get('src'));add_placement(pid,'department',dep['remote_id'],order,link.clean_text(),icon.attrs.get('src')if icon else '');order+=1
   if(i+1)%10==0:print(json.dumps({'departments':i+1,'linked_pages':len(placements)}),flush=True)
 page_records={};end=max([*placements,131])+20;start=1
 def valid(record):
  if record['status']!=200:return False
  d=root(folder/record['file']);body=d.find(lambda n:n.has('main-text'));return body is not None
 while start<=end:
  if end>800:raise RuntimeError('Discovery exceeds public-page bound; inspect manifest before extending.')
  ids=list(range(start,end+1))
  with concurrent.futures.ThreadPoolExecutor(max_workers=3)as pool:
   for i,(pid,record)in enumerate(zip(ids,pool.map(lambda pid:fetch(BASE+'page-detail/'+str(pid),'page-'+str(pid)),ids))):
    record['remote_id']=pid;record['valid_page']=valid(record);page_records[pid]=record
    if record['valid_page']:
     d=root(folder/record['file'])
     for link in d.all(lambda n:n.tag=='a'and n.attrs.get('href')):
      other=page_id(link.attrs['href'])
      if other:end=max(end,other+20)
    if(i+1)%20==0:print(json.dumps({'scanned_through':pid,'valid_pages':sum(r['valid_page']for r in page_records.values()),'scan_end':end}),flush=True)
  start=max(ids)+1
 records+=list(page_records.values())
 # Language selection changes only this new anonymous public session.
 cookie=folder/'english-cookie.txt';en_landing=folder/'english-landing.html'
 response=subprocess.run(['curl','--fail','--location','--proto','=https','--max-time','30','--silent','--show-error','--cookie-jar',str(cookie),'--output',str(en_landing),BASE],capture_output=True,text=True)
 english=[]
 if response.returncode==0:
  cookie.chmod(0o600);form=root(en_landing).find(lambda n:n.tag=='form' and '/language/switch'in n.attrs.get('action',''))
  token=form.find(lambda n:n.tag=='input'and n.attrs.get('name')=='_token').attrs['value']if form else None
  if token:
   response=subprocess.run(['curl','--fail','--location','--proto','=https','--max-time','30','--silent','--show-error','--cookie',str(cookie),'--cookie-jar',str(cookie),'--referer',BASE,'--data-urlencode','_token='+token,'--data-urlencode','short_name=en','--output',str(folder/'english-response.html'),BASE+'language/switch'],capture_output=True,text=True)
   if response.returncode==0:
    en_home=fetch(BASE,'home-en',cookie);records.append(en_home);home_order=0
    for link in root(folder/en_home['file']).all(lambda n:n.tag=='a'and n.attrs.get('href')):
     pid=page_id(link.attrs['href'])
     if pid:
      kind='footer'if in_footer(link)else 'home';add_placement(pid,kind,0,home_order,link.clean_text(),language='en');home_order+=1
    with concurrent.futures.ThreadPoolExecutor(max_workers=3)as pool:
     for dep,r in zip(departments,pool.map(lambda dep:fetch(dep['url'],'department-'+str(dep['remote_id'])+'-en',cookie),departments)):
      records.append(r);order=0
      if r['status']!=200:continue
      for link in root(folder/r['file']).all(lambda n:n.tag=='a'and n.attrs.get('href')):
       pid=page_id(link.attrs['href'])
       if pid and not in_footer(link)and(link.has('portal-gateway')or link.closest(lambda n:n.has('enchanted-links-realm'))):
        add_placement(pid,'department',dep['remote_id'],order,link.clean_text(),language='en');order+=1
    for pid in set(placements)-set(page_records):
     r=fetch(BASE+'page-detail/'+str(pid),'page-'+str(pid));r['remote_id']=pid;r['valid_page']=valid(r);page_records[pid]=r;records.append(r)
    ids=[pid for pid,r in page_records.items()if r['valid_page']]
    with concurrent.futures.ThreadPoolExecutor(max_workers=3)as pool:
     for i,(pid,r)in enumerate(zip(ids,pool.map(lambda pid:fetch(BASE+'page-detail/'+str(pid),'page-'+str(pid)+'-en',cookie),ids))):
      r['remote_id']=pid;r['valid_page']=valid(r);english.append(r)
      if(i+1)%20==0:print(json.dumps({'english_pages':i+1}),flush=True)
 cookie.unlink(missing_ok=True)
 manifest={'source':BASE,'fetched_at':datetime.now(timezone.utc).isoformat(),'scan_range':[1,start-1],'departments':departments,'placements':placements,'arabic':list(page_records.values()),'english':english,'records':records,'source_errors':[r for r in records if r.get('error')or r['status']in[0,429,502,503,504]]}
 (folder/'manifest.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2))
 print(json.dumps({'snapshot':str(folder),'valid_pages':sum(r['valid_page']for r in page_records.values()),'linked_pages':len(placements),'english':len(english),'errors':len(manifest['source_errors']),'scan_range':manifest['scan_range']},ensure_ascii=False),flush=True)
if __name__=='__main__':main()

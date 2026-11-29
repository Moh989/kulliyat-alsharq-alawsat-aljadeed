#!/usr/bin/env python3
"""Read-only, bounded snapshots from the college's public website. Never submits forms."""
import concurrent.futures
import hashlib
import html
from html.parser import HTMLParser
import json
from pathlib import Path
import re
import subprocess
import sys
from urllib.parse import urljoin, urlparse
from datetime import datetime, timezone

ROOT=Path(__file__).resolve().parent.parent
CACHE=ROOT/'storage/app/official-source-cache'
CACHE.mkdir(parents=True,exist_ok=True)
VOID={'area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'}
class Node:
 def __init__(self,tag='',attrs=None,parent=None):
  self.tag=tag;self.attrs=dict(attrs or []);self.parent=parent;self.children=[]
 def find(self,predicate):
  return next(self.all(predicate),None)
 def all(self,predicate):
  if predicate(self):yield self
  for child in self.children:
   if isinstance(child,Node):yield from child.all(predicate)
 def has(self,name):return name in self.attrs.get('class','').split()
 def text(self):
  if self.tag in ['script','style']:return ''
  return ' '.join(child.text() if isinstance(child,Node) else child for child in self.children)
 def clean_text(self):return re.sub(r'\s+',' ',html.unescape(self.text())).strip()
 def html(self):
  content=''.join(child.outer() if isinstance(child,Node) else html.escape(child) for child in self.children)
  return content
 def outer(self):
  attrs=''.join(' '+name+'="'+html.escape(value or '',quote=True)+'"' for name,value in self.attrs.items())
  return '<'+self.tag+attrs+'>'+('' if self.tag in VOID else self.html()+'</'+self.tag+'>')
 def closest(self,predicate):
  node=self.parent
  while node:
   if predicate(node):return node
   node=node.parent
class Document(HTMLParser):
 def __init__(self,source):
  super().__init__(convert_charrefs=True);self.root=Node('document');self.current=self.root;self.feed(source)
 def handle_starttag(self,tag,attrs):
  node=Node(tag,attrs,self.current);self.current.children.append(node)
  if tag not in VOID:self.current=node
 def handle_startendtag(self,tag,attrs):self.handle_starttag(tag,attrs);self.handle_endtag(tag)
 def handle_endtag(self,tag):
  node=self.current
  while node is not self.root:
   if node.tag==tag:self.current=node.parent;return
   node=node.parent
 def handle_data(self,data):self.current.children.append(data)
def cache_key(url):return hashlib.sha256(url.encode()).hexdigest()[:24]
def fetch(url):
 parts=urlparse(url)
 if parts.scheme!='https' or parts.hostname not in ['meuc.edu.iq','academic.meuc.edu.iq'] or parts.username or parts.password:
  raise ValueError('Only public college HTTPS resources are permitted: '+url)
 key=cache_key(url);path=CACHE/(key+'.html');meta=CACHE/(key+'.json')
 if path.exists() and meta.exists():return json.loads(meta.read_text())
 result=subprocess.run(['curl','--fail','--location','--proto','=https','--max-time','25','--retry','1','--silent','--show-error','--max-filesize','41943040','--output',str(path),'--write-out','%{http_code}\n%{url_effective}\n',url],capture_output=True,text=True)
 if result.returncode:
  path.unlink(missing_ok=True);return {'url':url,'error':result.stderr.strip(),'status':None}
 lines=result.stdout.splitlines();effective=lines[1] if len(lines)>1 else url
 if urlparse(effective).hostname not in ['meuc.edu.iq','academic.meuc.edu.iq']:
  path.unlink(missing_ok=True);return {'url':url,'error':'Redirect leaves official college domains','status':None}
 body=path.read_bytes();record={'url':url,'effective_url':effective,'status':int(lines[0]),'file':path.name,'sha256':hashlib.sha256(body).hexdigest(),'fetched_at':datetime.now(timezone.utc).isoformat(),'bytes':len(body)}
 meta.write_text(json.dumps(record,ensure_ascii=False,indent=2));return record
if __name__=='__main__':
 home=fetch('https://meuc.edu.iq/')
 if home.get('error'):raise SystemExit(home['error'])
 dom=Document((CACHE/home['file']).read_text()).root
 links=list(dict.fromkeys(urljoin('https://meuc.edu.iq/',node.attrs.get('href','')) for node in dom.all(lambda n:n.tag=='a' and n.attrs.get('href'))))
 paths=['https://meuc.edu.iq'+p for p in ['/about','/faq','/contact','/privacy-policy','/terms-and-conditions','/disclaimer','/graduates','/video-gallery','/album-gallery','/photo-gallery','/sitemap.xml']]
 paths += [url for url in links if re.match(r'^https://meuc\.edu\.iq/(?:departs|page-detail|news-detail)/\d+$',url)]
 paths += ['https://academic.meuc.edu.iq/','https://academic.meuc.edu.iq/showlectures','https://academic.meuc.edu.iq/showresearchs','https://academic.meuc.edu.iq/showvideos']
 paths=list(dict.fromkeys(paths))[:100]
 records=[home]
 with concurrent.futures.ThreadPoolExecutor(max_workers=3) as executor:
  for record in executor.map(fetch,paths):
   records.append(record)
   print(json.dumps({'url':record['url'],'status':record['status'],'bytes':record.get('bytes'),'error':record.get('error')},ensure_ascii=False),flush=True)
 (CACHE/'snapshot-manifest.json').write_text(json.dumps(records,ensure_ascii=False,indent=2))
 print(json.dumps({'successful':sum(x.get('status')==200 for x in records),'failed':sum(x.get('status')!=200 for x in records),'manifest':str(CACHE/'snapshot-manifest.json')}),flush=True)

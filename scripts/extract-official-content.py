#!/usr/bin/env python3
"""Extract public, attributed content from previously cached college pages; no database writes."""
import hashlib,html,importlib.util,json,re
from pathlib import Path
from urllib.parse import urljoin,urlparse
from datetime import datetime
spec=importlib.util.spec_from_file_location('official',str(Path(__file__).with_name('cache-official-site.py')))
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
records=json.loads((m.CACHE/'snapshot-manifest.json').read_text());pages={r['url']:r for r in records if r.get('status')==200}
en_file=m.CACHE/'english-manifest.json';english={r['url']:r for r in json.loads(en_file.read_text()) if r.get('status')==200} if en_file.exists() else {}
def cf(value):
 try:
  data=bytes.fromhex(value);return bytes(c^data[0]for c in data[1:]).decode()
 except (ValueError,UnicodeDecodeError):return ''
def document(url,lang='ar'):
 record=(english if lang=='en' else pages).get(url)
 if not record:return None
 path=m.CACHE/record['file'];assert hashlib.sha256(path.read_bytes()).hexdigest()==record['sha256']
 root=m.Document(path.read_text()).root
 for node in root.all(lambda n:bool(n.attrs.get('data-cfemail'))):
  address=cf(node.attrs['data-cfemail'])
  if address:node.children=[address];node.attrs['href']='mailto:'+address;node.attrs.pop('data-cfemail',None)
 for node in root.all(lambda n:n.tag=='a' or n.tag=='img'):
  field='href' if node.tag=='a' else 'src'
  if node.attrs.get(field):node.attrs[field]=urljoin(url,node.attrs[field])
 return root
def content(root):
 if root is None:return None
 return root.find(lambda n:n.has('main-text')) or root.find(lambda n:n.has('page-content'))
def title(root):
 if root is None:return ''
 heading=root.find(lambda n:n.tag in ['h1','h2'] and n.clean_text())
 return heading.clean_text() if heading else ''
def lang_html(url,lang='ar'):
 node=content(document(url,lang));return node.html() if node else ''
def text_html(text):return '<p>'+html.escape(text)+'</p>' if text else ''
def publication_date(root):
 area=root.find(lambda n:n.has('page-content')) if root else None
 if not area:return None
 match=re.search(r'\b(\d{1,2})\s+(January|February|March|April|May|June|July|August|September|October|November|December),?\s+(20\d{2})',area.clean_text())
 if not match:return None
 try:return datetime.strptime(' '.join(match.groups()),'%d %B %Y').strftime('%Y-%m-%d')
 except ValueError:return None
def latin(text):return bool(re.search('[A-Za-z]{3}',text))
def clean_name(text):return re.sub(r'\s+',' ',text).strip()
H='https://meuc.edu.iq/';home=document(H);en_home=document(H,'en');main=home.find(lambda n:n.has('main-content-area'))
result={'source':H,'fetched_at':pages[H]['fetched_at'],'settings':{},'counters':{},'departments':[],'pages':{},'posts':[],'videos':[],'top_students':[],'faculty':[],'publications':[],'related_sites':[],'documents':[],'graduates':[],'albums':[],'assets':[],'notes':[]}
for key,node in zip(['students','faculty','lecturers','staff','departments','labs'],home.all(lambda n:n.tag=='h2' and n.has('counter'))):
 value=node.attrs.get('data-value','');result['counters'][key]={'value':int(value) if value.isdigit() else None,'source_url':H,'reported_year':None,'checked_at':pages[H]['fetched_at']}
for tag in home.all(lambda n:n.tag=='a' and n.attrs.get('href','').startswith('mailto:')):
 address=tag.attrs['href'][7:]
 if address.endswith('@meuc.edu.iq'):result['settings']['email']=address;break
result['settings']['phone']='6722'
result['settings']['socials']={}
for name,host in [('facebook','facebook.com/'),('instagram','instagram.com/'),('linkedin','linkedin.com/')]:
 a=home.find(lambda n:n.tag=='a' and host in n.attrs.get('href',''))
 if a:result['settings']['socials'][name]=a.attrs['href']
header=home.find(lambda n:n.tag=='header') or home
logo=header.find(lambda n:n.tag=='img' and '/uploads/' in n.attrs.get('src',''))
if logo:result['settings']['logo']=logo.attrs['src']
for lang,root in [('ar',home),('en',en_home)]:
 if root:
  section=root.find(lambda n:n.tag=='section' and any('لماذا تختار' in x.clean_text() or 'Why Choose' in x.clean_text() for x in n.all(lambda x:x.tag=='h2')))
  if section:
   paragraphs=[n.outer() for n in section.all(lambda n:n.tag in ['h4','p'] and n.clean_text())]
   result['settings']['why_'+lang]=''.join(paragraphs)
  ranking=root.find(lambda n:n.tag=='section' and any('ارقام عن' in x.clean_text() or 'Numbers About' in x.clean_text() for x in n.all(lambda x:x.tag=='h2')))
  if ranking:result['settings']['rankings_'+lang]=ranking.html()
# Public department names and actual nested structure, not the invalid menu container's first descendant.
seen=set()
for a in home.all(lambda n:n.tag=='a' and re.match(r'^https://meuc\.edu\.iq/departs/\d+$',n.attrs.get('href',''))):
 url=a.attrs['href'];remote_id=int(url.rsplit('/',1)[-1])
 if remote_id in seen:continue
 seen.add(remote_id);li=a.closest(lambda n:n.tag=='li');parent=li.closest(lambda n:n.tag=='li') if li else None
 parent_link=next((n for n in parent.children if isinstance(n,m.Node) and n.tag=='a'),None) if parent else None
 parent_id=int(parent_link.attrs['href'].rsplit('/',1)[-1]) if parent_link and re.match(r'^https://meuc\.edu\.iq/departs/\d+$',parent_link.attrs.get('href','')) else None
 ar=document(url);en=document(url,'en');mission=ar.find(lambda n:n.tag=='h4' and n.has('lh-lg')) if ar else None;en_mission=en.find(lambda n:n.tag=='h4' and n.has('lh-lg')) if en else None
 result['departments'].append({'source_url':url,'remote_id':remote_id,'title_ar':a.clean_text(),'title_en':None,'parent_remote_id':parent_id,'category':'educational' if remote_id in [1,33,34,35,36,37,38,39] else 'administration','body_ar':mission.html().strip() if mission else '','body_en':en_mission.html().strip() if en_mission else ''})
for path in ['about','faq','contact','privacy-policy','terms-and-conditions','disclaimer']:
 url=H+path;root=document(url)
 result['pages'][path]={'source_url':url,'title_ar':title(root),'body_ar':lang_html(url),'title_en':title(document(url,'en')),'body_en':lang_html(url,'en')}
for url in sorted(pages,key=lambda url:int(url.rsplit('/',1)[-1]) if re.search(r'/news-detail/\d+$',url) else 0):
 if not re.search(r'/news-detail/\d+$',url):continue
 root=document(url);area=root.find(lambda n:n.has('page-content'));body=content(root)
 photo=area.find(lambda n:n.tag=='img' and '/uploads/' in n.attrs.get('src','') and ('post_photo' in n.attrs['src'] or 'post-' in n.attrs['src'])) if area else None
 if not photo and area:photo=area.find(lambda n:n.tag=='img' and '/uploads/' in n.attrs.get('src',''))
 result['posts'].append({'source_url':url,'remote_id':int(url.rsplit('/',1)[-1]),'title_ar':title(root),'title_en':title(document(url,'en')),'body_ar':body.html() if body else '', 'body_en':lang_html(url,'en'),'date':publication_date(root),'photo':photo.attrs['src'] if photo else None})
for url in pages:
 if re.search(r'/page-detail/\d+$',url):
  root=document(url);body=content(root)
  links=[{'label_ar':a.clean_text(),'url':a.attrs['href']}for a in body.all(lambda n:n.tag=='a' and n.attrs.get('href'))] if body else []
  result['documents'].append({'source_url':url,'remote_id':int(url.rsplit('/',1)[-1]),'title_ar':title(root),'title_en':title(document(url,'en')),'body_ar':body.html() if body else '', 'body_en':lang_html(url,'en'),'links':links})
# Important downloadable documents published directly on the homepage.
for section in main.all(lambda n:n.tag=='section'):
 if section.find(lambda n:n.tag=='h2' and 'روابط مهمة' in n.clean_text()):
  for a in section.all(lambda n:n.tag=='a' and '/uploads/' in n.attrs.get('href','')):
   result['documents'].append({'source_url':H,'title_ar':a.clean_text(),'title_en':'','body_ar':'','body_en':'','direct_url':a.attrs['href'],'links':[{'label_ar':a.clean_text(),'url':a.attrs['href']}]})
# Videos: the official homepage exposes titles, YouTube ids, and dates.
for a in main.all(lambda n:n.tag=='a' and 'youtube.com/watch?v=' in n.attrs.get('href','') and n.has('video-button')):
 card=a.closest(lambda n:n.has('item') or n.has('video-item'))
 if card:
  caption=card.find(lambda n:n.has('video-caption'))
  if caption:
   video_id=a.attrs['href'].split('v=',1)[1].split('&',1)[0];date_node=card.find(lambda n:n.has('video-date'))
   date_text=date_node.clean_text() if date_node else card.clean_text()
   match=re.search(r'(\d{1,2}\s+[A-Za-z]+,?\s+20\d{2})',date_text)
   date=None
   if match:
    try:date=datetime.strptime(match.group(1).replace(',',''),'%d %B %Y').strftime('%Y-%m-%d')
    except ValueError:pass
   result['videos'].append({'source_url':H,'video_id':video_id,'caption_ar':caption.clean_text(),'date':date})
# Public honours: missing academic year/department/rank are left unknown.
for a in main.all(lambda n:n.tag=='a' and '/uploads/top_students/' in n.attrs.get('href','')):
 image=a.find(lambda n:n.tag=='img');name=image.attrs.get('alt','') if image else a.clean_text()
 result['top_students'].append({'source_url':H,'name_ar':name,'photo':a.attrs['href'],'academic_year':None,'department':None,'rank':None})
# Faculty profiles and professional addresses, already publicly displayed by the official portal.
for url in pages:
 if not re.match(r'^https://academic\.meuc\.edu\.iq/teachers/\d+$',url):continue
 root=document(url);heading=root.find(lambda n:n.tag=='h2');header=heading.parent if heading else None
 name_ar=header.find(lambda n:n.tag=='p') if header else None
 email=root.find(lambda n:n.tag=='a' and n.attrs.get('href','').startswith('mailto:'))
 department_heading=root.find(lambda n:n.tag=='h4' and n.clean_text()=='Department');department=department_heading.parent.clean_text().removeprefix('Department').strip() if department_heading else ''
 cv=root.find(lambda n:n.tag=='a' and 'Download CV' in n.clean_text());cv_url=cv.attrs.get('href') if cv else None
 if cv_url and urlparse(cv_url).hostname not in ['meuc.edu.iq','academic.meuc.edu.iq']:
  result['notes'].append({'source_url':url,'issue':'CV link is not a public official URL; no request was made to it.','url':cv_url});cv_url=None
 image=header.find(lambda n:n.tag=='img') if header else None
 result['faculty'].append({'source_url':url,'remote_id':int(url.rsplit('/',1)[-1]),'name_en':heading.clean_text() if heading else '', 'name_ar':name_ar.clean_text() if name_ar else '', 'email':email.attrs['href'][7:] if email else None,'department':department,'cv_url':cv_url,'photo':image.attrs.get('src') if image else None})
research_url='https://academic.meuc.edu.iq/showresearchs';root=document(research_url);table=root.find(lambda n:n.tag=='table')
for tr in table.all(lambda n:n.tag=='tr') if table else []:
 cells=[n for n in tr.children if isinstance(n,m.Node) and n.tag=='td']
 if len(cells)<7:continue
 link=cells[6].find(lambda n:n.tag=='a');link_url=link.attrs.get('href') if link else None
 if link_url and urlparse(link_url).scheme not in ['https','http']:link_url=None
 rawdate=cells[4].clean_text()
 try:date=datetime.strptime(rawdate,'%d/%m/%Y').strftime('%Y-%m-%d')
 except ValueError:date=None
 result['publications'].append({'source_url':research_url,'remote_id':cells[0].clean_text(),'title':cells[1].clean_text(),'publisher':cells[2].clean_text(),'faculty':cells[3].clean_text(),'date':date,'indexing':cells[5].clean_text(),'external_url':link_url})
related=document(H+'page-detail/64');area=content(related)
for a in area.all(lambda n:n.tag=='a' and n.attrs.get('href')) if area else []:
 url=a.attrs['href'];host=urlparse(url).hostname or ''
 if host and host not in ['meuc.edu.iq','academic.meuc.edu.iq'] and urlparse(url).scheme in ['http','https']:result['related_sites'].append({'source_url':H+'page-detail/64','title_ar':a.clean_text(),'external_url':url})
for url in pages:
 if url.startswith(H+'graduates'):
  root=document(url);table=root.find(lambda n:n.tag=='table')
  for tr in table.all(lambda n:n.tag=='tr') if table else []:
   cells=[n.clean_text() for n in tr.children if isinstance(n,m.Node) and n.tag=='td']
   if len(cells)>=6:result['graduates'].append({'source_url':url,'source_id':cells[0],'name':cells[1],'department':cells[2],'study_type':cells[3],'trial':cells[4],'graduation_year':cells[5]})
for url in pages:
 if url.startswith(H+'album/'):
  root=document(url);name=title(root)
  if name.lower() in ['test','اختبار','تجربة']:
   result['notes'].append({'source_url':url,'issue':'Test album excluded from official content.'});continue
  photos=[]
  for a in root.all(lambda n:n.tag=='a' and '/uploads/' in n.attrs.get('href','')):
   asset=a.attrs['href']
   if re.search(r'\.(jpe?g|png|webp)$',urlparse(asset).path,re.I) and '/file_upload_' not in asset and '/logo' not in asset and asset not in photos:photos.append(asset)
  result['albums'].append({'source_url':url,'name_ar':name,'photos':photos})
# Collect only public URLs on official college hosts; private-network CV targets are never fetched.
assets=set()
for key in ['logo']:
 if result['settings'].get(key):assets.add(result['settings'][key])
for row in result['posts']:
 if row['photo']:assets.add(row['photo'])
for row in result['top_students']:assets.add(row['photo'])
for row in result['faculty']:
 for key in ['photo','cv_url']:
  if row.get(key):assets.add(row[key])
for album in result['albums']:assets.update(album['photos'])
for doc in result['documents']:
 for link in doc['links']:
  if re.search(r'\.(pdf|docx|xlsx|jpg|jpeg|png|webp)$',urlparse(link['url']).path,re.I):assets.add(link['url'])
for section in [*result['documents'],*result['posts'],*result['pages'].values()]:
 for src in re.findall(r'<img[^>]+src="([^"]+)"',section.get('body_ar','')):assets.add(html.unescape(src))
result['assets']=[url for url in sorted(assets) if urlparse(url).scheme=='https' and urlparse(url).hostname in ['meuc.edu.iq','academic.meuc.edu.iq']]
(m.CACHE/'extracted-content.json').write_text(json.dumps(result,ensure_ascii=False,indent=2))
print(json.dumps({key:len(result[key]) for key in ['departments','posts','videos','top_students','faculty','publications','related_sites','documents','graduates','albums','assets','notes']},ensure_ascii=False,indent=2))

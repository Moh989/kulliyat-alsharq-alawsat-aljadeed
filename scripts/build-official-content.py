#!/usr/bin/env python3
"""Build reviewed public content offline. Never writes to the application database.
English editorial translations preserve the Arabic source; missing years, ranks and CVs stay unknown.
"""
import hashlib,html,importlib.util,json,re,unicodedata
from pathlib import Path
from urllib.parse import urlparse
ROOT=Path(__file__).resolve().parent.parent
CACHE=ROOT/'storage/app/official-source-cache'
d=json.loads((CACHE/'extracted-content.json').read_text())
H='https://meuc.edu.iq/'
def esc(v):return html.escape(str(v),quote=True)
def p(v):return '<p>'+esc(v)+'</p>'
def link(url,label):return '<a href="'+esc(url)+'">'+esc(label)+'</a>'
def plain(v):return html.unescape(re.sub('<[^>]+>',' ',v)).strip()
def ul(items):return '<ul>'+''.join('<li>'+x+'</li>'for x in items)+'</ul>'
names={1:'Pharmacy',33:'Computer Engineering Technologies',34:'Biology',35:'Law',36:'Arabic Language',37:'Dentistry',38:'Anesthesia Techniques',39:'Medical Devices Engineering Technologies',29:'Continuing Education Division',30:'Registration Division',40:'Information Technology Division',41:'College Council',42:"Dean’s Office",43:'College Council Secretariat',44:'Security Clearances Unit',57:'Enquiries Unit',45:'Confidential Registry Unit',46:'Academic Promotion Committee',47:'Joint Coordination and Monitoring Centre Unit',48:'Studies and Consultancy Unit',49:'Citizens Affairs Division',50:'Special Needs Unit',51:'Transparency and Public Funds Protection Programme Monitoring Unit',52:'Prior Audit Unit',53:'Financial Data and Records Audit Unit',54:'Contract Audit Unit',55:'Administrative Oversight Unit',56:'Follow-up Division',58:'Guards Unit',59:'Sports Activities Unit',60:'Scouting Activities Unit',61:'Arts Activities Unit',62:'Cultural Activities Unit',63:'Volunteering Unit',64:'Associate Dean for Administrative Affairs',65:'Campus Affairs Division',66:'Engineering Affairs Division',67:'Financial Affairs Division',68:'Electronic Incubator Division',69:'Human Rights Division',70:'Studies, Planning and Follow-up Division',71:'Government Programme Division',72:'Scientific Affairs Division',73:'Quality Assurance and University Performance Division',74:'Sustainable Development'}
missions={
1:'The Pharmacy Department has academic staff with doctoral and master’s degrees in pharmacy specialisms and advanced, well-equipped teaching laboratories. It prepares pharmacists to meet community needs in public health institutions, private pharmacies and pharmaceutical production. Graduates may pursue higher diplomas, master’s degrees and doctorates, contributing to the academic staff of pharmacy colleges.',
33:'The Computer Engineering Technologies Department offers a four-year bachelor’s programme in accordance with international academic standards. It prepares graduates for scientific research, production, industry and electronic government services. Study covers software, operating systems, electronics, information technology and networks, including microprocessors, automation and control, and provides a foundation for postgraduate study.',
34:'The Biology Department develops theoretical and practical academic education and prepares graduates for scientific research in public institutions, including higher education, health, industry, agriculture and the environment, as well as private medical laboratories and animal production. Its graduates are equipped to keep pace with developments in biological sciences and related technologies.',
35:'The Law Department admits graduates of the scientific and literary branches of secondary education. Its four-year programme leads to a Bachelor of Law. The department follows developments in legal research and legislation and works towards the objectives of the Ministry of Higher Education and Scientific Research.',
36:'The Arabic Language Department develops linguistic knowledge and promotes Arabic as the language of the Holy Quran and of the Arab nation. It prepares specialists for teaching and academic institutions while supporting the integrity and standing of Arabic. Its four-year programme includes grammar, morphology, rhetoric, Arabic literature across its periods, Quranic and Hadith studies, teaching methods and research methods. Specialist academic staff combine traditional and modern teaching approaches, update curricula and cooperate with related colleges and universities in Iraq and the Arab region.',
37:'Established in 2022, the Dentistry Department provides oral examination, diagnosis and treatment under the supervision of qualified staff. It combines scientific and practical training to prepare students for dental practice.',
38:'The Anesthesia Techniques Department was established in 2022 as a department of Middle East University College. Its four-year programme prepares specialised medical technologists in anesthesia to work in operating theatres, intensive care units and recovery units.',
39:'The Medical Devices Engineering Technologies Department was established with ministerial approval in 2022. It prepares engineers to bridge the technical skills gap in healthcare, support the local medical devices industry and provide technical services to health institutions. The department promotes technical development and innovation in biomedical engineering.',
29:'The Continuing Education Division supports continuing learning and the development of individual and organisational capabilities through training and professional education programmes.',
30:'The Registration Division provides student services from admission through graduation, organises registration and academic records, follows the applicable instructions, and works with academic departments to support students throughout their studies.',
40:'The Information Technology Division supports the college’s educational and research activities through technical infrastructure, information systems and electronic services.',
41:'The College Council develops the college’s scientific and administrative work, supports its vision, mission and objectives, discusses academic plans, and follows educational and research activities within its powers.',
49:'The Citizens Affairs Division provides a link between the college and the community and receives citizens’ requests and enquiries.'}
for row in d['departments']:
 rid=row['remote_id'];row['title_en']=('Department of '+names[rid])if row['category']=='educational' else names[rid]
 row['body_ar']=p(plain(row['body_ar'])) if plain(row['body_ar']) else ''
 row['body_en']=p(missions[rid])if row['body_ar']and rid in missions else ''
 row['translation']='editorial translation of the published Arabic introduction' if row['body_ar']else None
# All 29 official videos, in original date order. No inferred department assignment.
video_en=[
'Middle East University College: the story begins here',
'Smoothly coordinated joint examinations with public universities',
'Highlights from the First International Conference on Political Science and Law in Erbil',
'Conclusion of the Ramadan competition for memorising Surat Al-Kahf',
'Celebrating Iraqi women on International Women’s Day',
'A charity campaign by Middle East University College',
'An awareness seminar on the dangers of violent extremism',
'Pharmacy wins the interdepartmental Middle East Champions football tournament',
'College sponsorship of Al-Nahrain University’s second annual Green Sciences festival',
'Conclusion of the workshop on university traditions and customs',
'An awareness seminar on electronic payment',
'Participation in the Pharmacy Colleges Deans Committee meeting',
'A festival of Iraqi popular poetry',
'A scientific seminar on Arabic language skills',
'A handicrafts bazaar showcasing student creativity',
'A dialogue on combating drugs with the National Security Service',
'Irregular migration and ways to combat it',
'Our Communities Are the Pillars of the Nation: remarks by Baraa Al-Hadithi of the High Commission for Human Rights',
'The effect of psychological counselling on student behaviour',
'Celebrating International Arabic Language Day',
'Participation in a scientific conference at Al-Iraqia University',
'Military institutions within international humanitarian law',
'Conclusion of the training course on military institutions and international law',
'Iraq’s communities come together at Middle East University College',
'Remarks by representatives of Iraqi minorities at the college',
'Finished secondary school? Middle East University College welcomes you',
'The success story of student Malak Imad',
'A bright future at Middle East University College',
'Towards a future free from drugs']
assert len(video_en)==len(d['videos'])
for row,en in zip(d['videos'],video_en):row['caption_en']=en
honor_en=['Istabraq Haitham Harith','Abdulqader Khalid Hussein','Hiba Farah Ibrahim','Rania Khalil Tarrad','Shahad Saadi Thabit','Shahad Hamid Abd','Maryam Ali Adnan','Wiam Saad Sulaiman','Iman Mudhir Awad']
for i,row in enumerate(d['top_students']):
 row['name_en']=honor_en[i];row['department_remote_id']=34 if i<8 else 35;row['notes']='الاسم والقسم منشوران في الملصق الرسمي. لم يذكر المصدر العام الدراسي أو الترتيب أو المعدل.'
album_en=['Conference Hall','Central Library','Administrative Departments','Academic Departments','Student Club','College Facade','Laboratories']
for row,en in zip(d['albums'],album_en):row['name_en']=en
# Transliterated name when the source's English name is still Arabic.
for row in d['faculty']:
 if row['remote_id']==229:row['name_en']='Saad Abdullatif Hussein'
 row['name_en']=row['name_en'].strip()
# Related-institution names translated without claiming current accreditation or ownership.
related_en=['Ministry of Higher Education and Scientific Research','Research and Development Directorate','Scholarships and Cultural Relations Directorate','University of Baghdad','Mustansiriyah University','University of Mosul','University of Basrah','University of Babylon','University of Sumer','Ninevah University','Al-Iraqia University','Al-Nahrain University','University of Diyala','University of Thi-Qar','University of Al-Qadisiyah','University of Kufa','University of Kerbala','Al-Qasim Green University','University of Kirkuk','Al-Karkh University of Science','University of Wasit','University of Misan','Al-Muthanna University','University of Samarra','University of Fallujah','University of Telafer','University of Al-Hamdaniya','University of Information Technology and Communications','Southern Technical University','Middle Technical University','Northern Technical University','Al-Furat Al-Awsat Technical University','University of Technology','Jabir Ibn Hayyan Medical University','Ibn Sina University of Medical and Pharmaceutical Sciences','Basra University for Oil and Gas','Baghdad College of Medical Sciences','Arab Board of Health Specializations','Al-Mansour University College','Al-Turath University College','Al-Rafidain University College','Shatt Al-Arab University College','Al-Hadba University College','Al-Yarmouk University College','Al-Iraq University College','Islamic University','Al-Kitab University','Ahl Al-Bayt University','Al-Kafeel University','National University of Science and Technology','Al-Bayan University','Al-Ameed University','Al-Ayen Iraqi University','Al-Ameen University','Al-Zahraa University for Women','American University of Iraq–Baghdad','Usul Al-Din University College','Al-Esraa University College','Al-Kut University College','Al-Farabi University College','Al-Hadi University College','Al-Nukhba University College','Al-Huda University College','Imam Jaafar Al-Sadiq University','Uruk University','Warith Al-Anbiyaa University','Gilgamesh University','Dijlah University','Al-Kunooze University College','Al-Zahrawi University College','Al-Amal University College','Ashur University','Madinat Al-Ilm University College','Al-Mustafa University College','Al-Salam University College']
assert len(related_en)==len(d['related_sites'])
for row,en in zip(d['related_sites'],related_en):row['title_en']=en
# Public pages: retain genuine official content; exclude the source's Lorem Ipsum terms page and empty disclaimer.
d['pages']['terms-and-conditions']['excluded']='The source contains Lorem Ipsum placeholder text, not approved terms.'
d['pages']['disclaimer']['excluded']='No substantive text is published at the source.'
d['settings']['why_en']='<h4>Campus life</h4>'+p('At Middle East University College in Baghdad, university life extends beyond lectures. Academic, social and personal development is supported by a range of specialisms and educational facilities.')+'<h4>A balanced university environment</h4>'+p('Facilities and activities beyond the classroom support students’ interests and aspirations and help them combine academic study with social participation.')+'<h4>Electronic services</h4>'+p('The official website presents electronic services for course registration, examination results, study timetables, academic enquiries and administrative requests.')
resources=[]
def resource(key,kind,ar,en,source,body_ar='',body_en='',**kwargs):
 r={'source_key':key,'slug':key,'kind':kind,'title_ar':ar,'title_en':en,'source_url':source,'body_ar':body_ar,'body_en':body_en,'metadata':{}}
 r.update(kwargs);resources.append(r);return r
resource('college-history','history','تاريخ كلية الشرق الأوسط الجامعة','History of Middle East University College',H+'about',d['pages']['about']['body_ar'],d['pages']['about']['body_en'])
docs={x.get('remote_id'):x for x in d['documents']if x.get('remote_id')}
vision='<h2>Vision</h2>'+p('To become a distinguished institution in scientific research and community service through carefully planned and systematic academic programmes, achieving leadership in higher education and scientific research.')+'<h2>Mission</h2>'+p('To develop human capabilities through a commitment to high standards and distinguished educational and research programmes, graduating qualified people with strong knowledge and skills across the college’s specialisms to meet community and labour market needs.')+'<h2>Objectives</h2>'+ul([esc(x)for x in ['Progress from a college to a university in accordance with the applicable Private Higher Education Law.','Establish new scientific, humanities and applied departments to meet community needs.','Achieve leadership in higher education, scientific research and related activities.','Graduate professionally, scientifically and culturally qualified specialists for the public and private sectors.','Apply quality and international accreditation standards in education and research through the college’s plans and programmes.','Support scientific research and modern technology and encourage publication in reputable scholarly databases.','Build academic and cultural cooperation with colleges and universities at national, regional and international levels.','Attract qualified specialist faculty and develop their capabilities through conferences, seminars and training.','Develop staff skills in line with advances in science, knowledge and technology at leading universities.']])
resource('vision-mission-objectives','vision',docs[51]['title_ar'],'Vision, mission and objectives',docs[51]['source_url'],docs[51]['body_ar'],vision)
dean=p('In the name of God, the Most Merciful, the Most Compassionate. Blessings and peace upon Prophet Muhammad, his family and companions.')+p('Dear students, academic colleagues and staff of Middle East University College: peace be upon you.')+p('Our young college is proud of its role in strengthening scientific, cultural and educational activity and developing research that meets community needs and contributes to our country’s future. We aspire to be a leading institution in higher education and a distinguished destination for learning.')+p('The college has eight specialised departments: Dentistry, Pharmacy, Computer Engineering Technologies, Medical Devices Engineering Technologies, Anesthesia Techniques, Law, Biology and Arabic Language. We work to prepare qualified graduates who can meet contemporary challenges and contribute to sustainable development.')+p('Our future vision centres on academic excellence, progression to a fully developed university and new departments that respond to changing community needs. We are committed to quality and international academic accreditation standards and to cooperation with academic institutions nationally, regionally and internationally.')+p('I invite our faculty, students and staff to work together in service of science and society, uphold academic and ethical values, and provide a stimulating learning environment that encourages creativity and innovation and develops students’ scientific and practical skills.')+p('May our work and knowledge contribute to our country’s progress and prosperity. Peace be upon you.')+p('Prof. Dr. Muthanna Alwan Al-Jashaami — Dean of Middle East University College')
resource('deans-message','guidance',docs[52]['title_ar'],"Dean’s message",docs[52]['source_url'],docs[52]['body_ar'],dean)
# Each linked document is a separately manageable resource, rather than a dead external download.
labels={69:('أدلة مسار بولونيا','Bologna Process guides',['Bologna digital process guide','Bologna information guide: student profile management','Bologna information guide: faculty profile management','Digital Bologna system in Iraqi universities','Bologna quality assurance guide']),76:('النماذج الإدارية','Administrative forms',['University ID application form','Confirmation of continuing study','Staff short leave request','Staff regular leave request'])}
for rid,(ar,en,english)in labels.items():
 links=[x for x in docs[rid]['links']if urlparse(x['url']).path.endswith('.pdf')]
 for i,(a,title)in enumerate(zip(links,english)):
  resource(f'document-{rid}-{i+1}','course_guide'if rid==69 else'guidance',a['label_ar'].removeprefix('📄 '),title,docs[rid]['source_url'],p(a['label_ar'].removeprefix('📄 ')),p(title)+p('The original document is in Arabic.'),document_url=a['url'])
 resource('bologna-process'if rid==69 else'administrative-forms','guidance',ar,en,docs[rid]['source_url'],p(ar)+ul([link('/resource/'+f'document-{rid}-{i+1}',a['label_ar'].removeprefix('📄 '))for i,a in enumerate(links)]),p(en)+ul([link('/resource/'+f'document-{rid}-{i+1}',title)for i,title in enumerate(english)]))
programme_map=[(38,'file_upload_1747221586.pdf','2024-2025'),(33,'file_upload_1746965432.pdf',None),(1,'file_upload_1746965652.pdf','2024-2025'),(39,'file_upload_1746965739.pdf','2024-2025'),(37,'file_upload_1746965829.pdf',None),(36,'file_upload_1775294489.pdf',None),(35,'file_upload_1757827331.pdf',None),(34,'file_upload_1765273521.pdf','2024-2025'),(34,'file_upload_1765273740.pdf','2024-2025')]
for i,(rid,filename,year)in enumerate(programme_map):
 dep=next(x for x in d['departments']if x['remote_id']==rid);extra=' — مسار بولونيا'if i==7 else''
 resource('programme-'+str(rid)+('-bologna'if i==7 else''),'programme'if i!=8 else'course_guide','وصف البرنامج والمقررات — '+dep['title_ar']+extra,'Programme and course specification — '+names[rid]+(' (Bologna)'if i==7 else''),docs[82]['source_url'],dep['body_ar'],dep['body_en']+p('Download the original programme and course document published by the college. The document’s own edition and dates apply.'),department_remote_id=rid,academic_year=year,document_url=H+'uploads/'+filename)
resource('programme-specifications','guidance',docs[82]['title_ar'],'Academic programme and course specifications',docs[82]['source_url'],ul([link('/resource/'+r['slug'],r['title_ar'])for r in resources if r['kind']in['programme','course_guide']and r.get('department_remote_id')]),ul([link('/resource/'+r['slug'],r['title_en'])for r in resources if r['kind']in['programme','course_guide']and r.get('department_remote_id')]))
# Dated archive is explicitly distinguished from current admissions.
resource('admission-cutoffs-2024-2025','admissions','أرشيف الحدود الدنيا للقبول 2024–2025','Admission cutoffs archive 2024–2025',docs[72]['source_url'],p('وثيقة مؤرشفة تخص العام الدراسي 2024–2025. راجع دليل العام الحالي قبل التقديم.')+docs[72]['body_ar'],p('This archived document applies to 2024–2025. For current fees and cutoffs, open the 2026–2027 admissions guide.')+link('/resource/admissions-2026-2027','Admissions 2026–2027'),academic_year='2024-2025')
# Current figures manually read from the eight original posters in news item 944. Fees are the blue reduced amounts, not the struck-through prices.
fee_rows=[(36,1000000,'54.5','52.5','42eb20251469c1903d6d573d.jpg'),(34,1500000,'59.5','57.5','b2a449dedcdf694edcc56b02.jpg'),(35,1500000,'67.5','64.5','2450fce72c7101e925884177.jpg'),(39,1750000,'62.5 علمي / 64.5 مهني','59.5 علمي / 61.5 صناعة','471167dbf5c823a87ce2161c.jpg'),(33,1600000,'62.5 علمي / 64.5 مهني','59.5 علمي / 61.5 صناعة','72d0d85e04f324265f995cff.jpg'),(38,1950000,'69.5','64.5','6391b8c0dd2fbcac64f2415b.jpg'),(1,3950000,'87.5','لا يوجد','cf122c98e624c9b3f68e6fbf.jpg'),(37,3950000,'87.5','لا يوجد','23f2780b30ca3751fb13589c.jpg')]
assets=json.loads((CACHE/'assets/manifest.json').read_text());by_file={a['file']:a for a in assets}
for row in fee_rows:assert row[4]in by_file
ar='<h2>الأجور والحدود الدنيا 2026–2027</h2>'+p('أعلنت الكلية الأجور المخفضة بتاريخ 22 أكتوبر 2026 مع التسديد على خمسة أقساط خلال السنة الدراسية. القيم التالية من الملصقات المنشورة مع الإعلان، بالدينار العراقي.')
en='<h2>Fees and admission cutoffs 2026–2027</h2>'+p('On 22 October 2026, the college published reduced tuition fees, payable in five instalments during the academic year. The following figures are transcribed from the announcement’s original posters, in Iraqi dinars.')
def fee_table(english):
 headings=['Department','Annual reduced fee (IQD)','Morning cutoff (%)','Evening cutoff (%)','Original poster']if english else['القسم','الأجر السنوي المخفض (د.ع)','الحد الصباحي (%)','الحد المسائي (%)','الملصق الأصلي']
 out='<table><thead><tr>'+''.join('<th>'+x+'</th>'for x in headings)+'</tr></thead><tbody>'
 for rid,fee,morn,eve,file in fee_rows:
  dep=next(x for x in d['departments']if x['remote_id']==rid)
  if english:
   for a,b in [('علمي','science'),('مهني','vocational'),('صناعة','industrial'),('لا يوجد','Not offered')]:morn=morn.replace(a,b);eve=eve.replace(a,b)
  vals=[names[rid]if english else dep['title_ar'],format(fee,','),morn,eve]
  out+='<tr>'+''.join('<td>'+esc(x)+'</td>'for x in vals)+'<td>'+link(by_file[file]['url'],'View poster'if english else'عرض الملصق')+'</td></tr>'
 return out+'</tbody></table>'
ar+=fee_table(False)+p('تختلف فروع القبول المؤهلة حسب القسم؛ التفاصيل في الملصق الأصلي. تثبيت القبول يخضع لمنصة الوزارة والطاقة الاستيعابية والتعليمات النافذة.')+'<h3>التخفيضات والمنح</h3>'+p('أعلن خبر 23 أكتوبر 2026 تخفيضاً إضافياً بنسبة 5% للمعدلات 90–95 وبنسبة 10% للمعدلات 96–100. تراجع شعبة التسجيل للتأكد من الشروط والإجراءات والقنوات المتاحة.')+link(H+'news-detail/946','إعلان تخفيض أجور الطلبة المتفوقين')+p('العنوان: بغداد، طريق العامرية–أبو غريب القديم، مجاور جامعة الكرخ للعلوم. للاستفسار: 6722 أو 07762069996.')
en+=fee_table(True)+p('Eligible secondary-school branches differ by department; see the original poster. Final admission depends on the Ministry platform, capacity and applicable instructions.')+'<h3>Discounts and scholarships</h3>'+p('The announcement of 23 October 2026 gives an additional 5% discount for averages of 90–95 and 10% for averages of 96–100. Contact Registration to confirm eligibility, procedures and available admission channels.')+link(H+'news-detail/946','Merit discount announcement')+p('Address: Baghdad, old Al-Ameriya–Abu Ghraib road, next to Al-Karkh University of Science. Enquiries: 6722 or 07762069996.')
resource('admissions-2026-2027','admissions','دليل الأجور والقبول 2026–2027','Admissions and tuition fees 2026–2027',H+'news-detail/944',ar,en,academic_year='2026-2027',published_at='2026-10-22',metadata={'issue':'2026-2027','poster_transcription_reviewed':True,'fee_rows':[{'department_remote_id':x[0],'annual_iqd':x[1],'morning_cutoff':x[2],'evening_cutoff':x[3],'poster_source':by_file[x[4]]['url']}for x in fee_rows]})
resource('admissions-archive-2025-2026','admissions','أرشيف دليل القبول والأجور 2025–2026','Admissions and fees archive 2025–2026',docs[100]['source_url'],p('أرشيف العام الدراسي 2025–2026؛ المواعيد والأجور أدناه تاريخية ولا تخص العام الحالي.')+docs[100]['body_ar'],p('Archived admission information for 2025–2026. The dates and amounts in the source are historical. Use the current admissions guide for 2026–2027.')+link('/resource/admissions-2026-2027','Current admissions guide'),academic_year='2025-2026')
# Only the dates explicitly printed in a document are assigned as its edition.
standalone=[('organization-chart','organization','الهيكل التنظيمي','Organizational chart','file_upload_1728075793.png',None),('college-recognition','guidance','وثيقة الاعتراف بالكلية','College recognition document','file_upload_1732129214.pdf',None),('academic-calendar-2024-2025','calendar','أرشيف التقويم الجامعي 2024–2025','Academic calendar archive 2024–2025','file_upload_1730723791.jpg','2024-2025'),('graduate-skills-guide','guidance','دليل مهارات الخريج','Graduate skills guide','file_upload_1730737895.pdf',None),('student-discipline','guidance','تعليمات انضباط الطلبة','Student discipline regulations','file_upload_1730738007.pdf',None),('strategic-plan','guidance','الخطة الاستراتيجية للكلية','College strategic plan','file_upload_1778947842.docx',None),('accessibility-guide','guidance','دليل ذوي الهمم','Guide for students with disabilities','file_upload_1784106905.pdf',None),('library-guide','library','دليل المكتبة المركزية','Central library guide','file_upload_1784366338.pdf',None),('student-assessment-guide','guidance','دليل آليات تقييم الطلبة','Student assessment guide','file_upload_1784546752.pdf',None)]
for key,kind,ar,en,file,year in standalone:
 source=H if key in ['organization-chart','college-recognition','academic-calendar-2024-2025','graduate-skills-guide','student-discipline']else docs[{'strategic-plan':115,'accessibility-guide':127,'library-guide':130,'student-assessment-guide':131}[key]]['source_url']
 ba=p(ar)+ (p('هذا تقويم مؤرشف لعام 2024–2025، وليس تقويم العام الحالي.')if year else'')
 be=p(en)+p('Download the original document published by the college. Its original language, edition and dates apply.')
 resource(key,kind,ar,en,source,ba,be,academic_year=year,document_url=H+'uploads/'+file)
library=next(x for x in docs[130]['links']if 'docs.google.com' in x['url'])
resource('library-catalogue','library','فهرس الكتب المتوفرة في المكتبة','Library book catalogue',docs[130]['source_url'],p('فهرس الكتب المتوفرة في المكتبة كما نشره الموقع الرسمي.'),p('The catalogue of available library books linked by the official college website.'),external_url=library['url'])
resource('political-science-conference-2025','conference_plan',docs[81]['title_ar'],'First Conference on Political Science and International Law',docs[81]['source_url'],p('مؤتمر مؤرشف انعقد في 10–11 أبريل 2025؛ لا يمثل خطة المؤتمرات الحالية.')+docs[81]['body_ar'],p('Archived conference held on 10–11 April 2025 in Erbil in cooperation with Bayan University. This archive does not represent a current monthly conference plan.'),academic_year='2024-2025',metadata={'start_date':'2025-04-10','end_date':'2025-04-11','venue':'Erbil / أربيل'})
# Genuine public academic profiles and their professional email addresses.
spec=importlib.util.spec_from_file_location('cache',str(ROOT/'scripts/cache-official-site.py'));m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
pages={r['url']:r for r in json.loads((CACHE/'snapshot-manifest.json').read_text())if r.get('status')==200}
for row in d['faculty']:
 faculty_department={'قسم تقنيات التخدير':'قسم التخدير'}.get(row['department'],row['department'])
 dep=next((x for x in d['departments']if plain(x['title_ar']).replace('الاسنان','الأسنان')==faculty_department.replace('الاسنان','الأسنان')),None)
 root=m.Document((CACHE/pages[row['source_url']]['file']).read_text()).root
 academic=[]
 for a in root.all(lambda n:n.tag=='a'):
  u=a.attrs.get('href','');label=a.clean_text()
  if urlparse(u).scheme=='https' and any((urlparse(u).hostname or'').endswith(x)for x in ['scholar.google.com','orcid.org','publons.com','scopus.com','researchgate.net','webofscience.com']):academic.append(link(u,label))
 ba=(('<img src="'+esc(row['photo'])+'" alt="'+esc(row['name_ar'])+'">')if row['photo']else'')+p(row['name_ar'])+p(row['department'])+ul(academic)
 be=(('<img src="'+esc(row['photo'])+'" alt="'+esc(row['name_en'])+'">')if row['photo']else'')+p(row['name_en'])+(p(dep['title_en'])if dep else'')+ul(academic)
 resource('faculty-'+str(row['remote_id']),'faculty',row['name_ar'],row['name_en'],row['source_url'],ba,be,department_remote_id=dep['remote_id']if dep else None,external_url=row['source_url'],metadata={'official_email':row['email']})
book_titles=['Satellites: Their History, Types, Orbits and Tracking Methods','Solar Radiative and Thermal Energy and Global Warming','Astronomical Encyclopaedia of the Solar System','Astronomical Encyclopaedia of the Moons of the Solar System','Dust and Particle Rings and Celestial Clusters in the Solar System','Astronomy Reveals Its Secrets: an Astronomical, Linguistic and Rhetorical Encyclopaedia of Quranic Verses (three volumes)']
for i,row in enumerate(d['publications']):
 book=i>=8;en=book_titles[i-8]if book else row['title'];u=row['external_url']
 isbn=bool(u and ('ISBN'in u or ' 'in u));external=None if isbn else u
 idx={'محلية [Local]':'Local'}.get(row['indexing'],row['indexing'])
 ba=p(row['faculty'])+p('الناشر: '+row['publisher']);be=p('Farid Mushab Mahdi')+p('Publisher: '+('Ghaida Publishing, Jordan'if book and i in[8,9]else'Dijlah Publishing, Jordan'if i==10 else'University Book House, UAE'if i==11 else'Al-Ayyam Publishing, Amman'if i==13 else row['publisher']))
 if isbn:
  ba+=p(u.split('/',3)[-1]);be+=p(u.split('/',3)[-1])
 resource('publication-'+row['remote_id'],'repository'if book else'research',row['title'],en,row['source_url'],ba,be,academic_year=row['date'][:4]if row['date']else None,published_at=row['date'],external_url=external,metadata={'authors':'Farid Mushab Mahdi / فريد مصحب مهدي','publisher':row['publisher'],'indexing':idx if not book else None,'publication_type':'book'if book else'research'})
for i,row in enumerate(d['related_sites']):resource('related-institution-'+str(i+1),'related_site',row['title_ar'],row['title_en'],row['source_url'],p(row['title_ar']),p(row['title_en']),external_url=row['external_url'])
# Portals are links published by the college, not evidence that every ministry platform requirement is met.
for key,ar,en,u,typ in [('academic-portal','البروفايل الأكاديمي للتدريسيين','Faculty academic portal','https://academic.meuc.edu.iq/','Other'),('bologna-student-system','نظام مسار بولونيا','Bologna student information system','https://meuc.bis.edu.iq/','SIS')]:
 resource(key,'portal',ar,en,H,p(ar),p(en),external_url=u,metadata={'service_type':typ})
# Trace actual job notices with their original dates, never as new vacancies.
for post in d['posts']:
 post['home_section']='announcements'if post['remote_id']in[560,561,922,944,946,954,979,980,981,982,984,985,986,988,989]else'news'
 if post['remote_id']in[560,561]:resource('career-news-'+str(post['remote_id']),'career',post['title_ar'],post['title_en'],post['source_url'],p('إعلان مؤرشف بتاريخ '+post['date']+'؛ يجب مراجعة الجهة المعلنة للتأكد من وجود فرصة حالية.')+post['body_ar'],p('Archived vacancy announcement dated '+post['date']+'. Contact the college to confirm any current opportunity.')+post['body_en'],academic_year=post['date'][:4],published_at=post['date'])
# Extract source FAQ entries into the existing manageable FAQ table, with language-matched pairs.
d['faqs']=[]
for lang in ['ar','en']:
 body=d['pages']['faq']['body_'+lang]
 root=m.Document(body).root
 for item in root.all(lambda n:n.has('accordion-item')):
  heading=item.find(lambda n:n.tag in['h2','h3','h4']);answer=item.find(lambda n:n.has('accordion-body'))
  if heading and answer:d['faqs'].append({'language':lang,'question':heading.clean_text(),'answer':answer.html(),'source_url':H+'faq'})
# Fallback for the site's non-Bootstrap FAQ markup: identify heading + content at the parsed block level.
if not d['faqs']:
 for lang in ['ar','en']:
  root=m.Document(d['pages']['faq']['body_'+lang]).root
  for heading in root.all(lambda n:n.tag in['h2','h3','h4']and n.clean_text().startswith(('س:','Q:'))):
   parent=heading.parent;parts=[x for x in parent.children if isinstance(x,m.Node)and x is not heading and x.clean_text()]
   if parts:d['faqs'].append({'language':lang,'question':heading.clean_text(),'answer':''.join(x.outer()for x in parts),'source_url':H+'faq'})
# The registration question is an introductory paragraph outside the accordion.
for lang in ['ar','en']:
 root=m.Document(d['pages']['faq']['body_'+lang]).root
 question=root.find(lambda n:n.tag=='p'and n.clean_text().startswith(('س:','Q:')))
 if question:
  siblings=[x for x in question.parent.children if isinstance(x,m.Node)and x.tag=='p']
  if len(siblings)>1:d['faqs'].insert(0,{'language':lang,'question':question.clean_text(),'answer':siblings[1].outer(),'source_url':H+'faq'})
d['resources']=resources
d['editorial_notes']=[
 'English translations supplied where the official English view was missing or inconsistent; academic approval remains an institutional review.',
 'The source terms page contains placeholder text and the disclaimer is empty; both excluded from public navigation.',
 'Home counters have no published academic year and are not annual statistics.',
 'Top student posters do not state year, rank or GPA; these fields remain unknown.',
 'The available calendar is 2024–2025. No current calendar was inferred.',
 'ISBN strings were retained as text, not working URLs. Private-network CV links were never requested.',
 'Publications are attributed to the academic portal; indexing and dates are source claims, not independently verified database coverage.',
 'User-created campus gallery, student and dynamic ERP page are preserved separately from sourced imports.'
]
d['reviewed_at']='2026-11-26';d['review_version']=1
copy_replacements=json.loads((ROOT/'scripts/public-copy-replacements.json').read_text())
def update_public_copy(value):
 if isinstance(value,str):
  for before,after in copy_replacements.items():value=value.replace(before,after)
  return value
 if isinstance(value,list):return [update_public_copy(item)for item in value]
 if isinstance(value,dict):return {key:update_public_copy(item)for key,item in value.items()}
 return value
for key in ['resources','pages','posts','departments','faqs']:d[key]=update_public_copy(d.get(key,[]))
out=CACHE/'reviewed-content.json';out.write_text(json.dumps(d,ensure_ascii=False,indent=2))
print(json.dumps({'output':str(out.relative_to(ROOT)),'resources':len(resources),'faqs':len(d['faqs']),'departments':len(d['departments']),'posts':len(d['posts']),'videos':len(d['videos'])},ensure_ascii=False))

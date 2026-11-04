import subprocess,json,hashlib,time,re,sys,xml.etree.ElementTree as ET
from html.parser import HTMLParser
from urllib.parse import urljoin,urlsplit,parse_qs
from pathlib import Path
base=sys.argv[1].rstrip('/'); out=Path(sys.argv[2]);out.mkdir(parents=True,exist_ok=True)
def fetch(url):
 p=subprocess.run(['curl','-sS','--max-time','25','-L','--max-redirs','5','-w','\n%{json}',url],capture_output=True,text=True)
 if not p.stdout:return {'url':url,'error':p.stderr.strip()},''
 body,_,meta=p.stdout.rpartition('\n');m=json.loads(meta)
 return {'url':url,'final':m['url_effective'],'status':m['http_code'],'redirects':m['num_redirects'],'ttfb_s':m['time_starttransfer'],'total_s':m['time_total'],'bytes':m['size_download'],'sha256':hashlib.sha256(body.encode()).hexdigest()},body
class Page(HTMLParser):
 def __init__(self):super().__init__();self.d={'titles':[],'descriptions':[],'canonical':[],'hreflang':{},'links':[],'assets':[],'h1':0,'missing_alt':0,'schema':[]};self.title=False;self.ld=False
 def handle_starttag(self,t,a):
  a=dict(a)
  if t=='html':self.d.update(lang=a.get('lang'),dir=a.get('dir'))
  if t=='title':self.title=True
  if t=='h1':self.d['h1']+=1
  if t=='meta':
   n=a.get('name',a.get('property','')).lower()
   if n=='description':self.d['descriptions'].append(a.get('content',''))
   elif n in ['robots','og:title','og:description','og:url','twitter:card']:self.d[n]=a.get('content')
  if t=='link':
   if a.get('rel')=='canonical':self.d['canonical'].append(a.get('href'))
   if a.get('hreflang'):self.d['hreflang'][a['hreflang']]=a.get('href')
   if a.get('rel')=='stylesheet':self.d['assets'].append(a.get('href'))
  if t=='a' and a.get('href'):self.d['links'].append(a['href'])
  if t=='img':
   self.d['missing_alt']+=int('alt' not in a)
   self.d['assets'].append(a.get('src'))
  if t=='script' and a.get('type')=='application/ld+json':self.ld=True
 def handle_endtag(self,t):
  if t=='title':self.title=False
  if t=='script':self.ld=False
 def handle_data(self,d):
  if self.title:self.d['titles'].append(d)
  if self.ld:
   try:self.d['schema'].append(json.loads(d))
   except ValueError:self.d['schema'].append({'error':'invalid JSON'})
summary={'environment':'curl raw HTTP, no cookies, sequential read-only crawl','base':base,'time_utc':time.strftime('%Y-%m-%dT%H:%M:%SZ',time.gmtime()),'pages':[]}
for path in ['/robots.txt','/sitemap.xml']:
 m,b=fetch(base+path);m['body']=b;summary[path]=m
queue=['/']; sm=summary['/sitemap.xml']
try:queue += [(urlsplit(e.text).path + ('?'+urlsplit(e.text).query if urlsplit(e.text).query else '')) for e in ET.fromstring(sm['body']).iter() if e.tag.endswith('}loc')]
except ET.ParseError:pass
seen=set()
while queue and len(seen)<250:
 path=queue.pop(0)
 if path in seen:continue
 seen.add(path);m,b=fetch(base+path)
 if m.get('status')==200:
  p=Page();p.feed(b);m.update(p.d)
  for href in p.d['links']:
   u=urlsplit(urljoin(base+path,href));q=parse_qs(u.query)
   if u.netloc==urlsplit(base).netloc and not u.fragment and u.path not in ['/robots.txt','/sitemap.xml'] and (not q or set(q)=={'lang'} and q['lang'][0] in ['en','ar','tr','ru','de','it','es']):
    dest=u.path or '/'
    if q.get('lang') and q['lang'][0] != 'en':dest+='?lang='+q['lang'][0]
    if dest not in seen:queue.append(dest)
 summary['pages'].append(m);print(path,m.get('status'),m.get('titles'),flush=True)
# Fail release checks for broken crawlable destinations and invalid page metadata.
from collections import defaultdict
issues=[]
for page in summary['pages']:
 if page.get('status') != 200:
  issues.append({'url':page['url'],'issue':'non-200 internal page','status':page.get('status')});continue
 relative=page['url'][len(base):]
 parsed=urlsplit(relative)
 locale=parse_qs(parsed.query).get('lang',['en'])[0]
 expected='https://nexvary.com'+(parsed.path or '/')+('?lang='+locale if locale != 'en' else '')
 for key in ['titles','descriptions','canonical']:
  if len(page.get(key,[])) != 1 or not page[key][0]:issues.append({'url':page['url'],'issue':'invalid '+key})
 if page.get('canonical') != [expected]:issues.append({'url':page['url'],'issue':'canonical mismatch','expected':expected})
 if page.get('h1') != 1 or page.get('missing_alt'):issues.append({'url':page['url'],'issue':'heading or alt invariant'})
 for schema in page.get('schema',[]):
  if isinstance(schema,dict) and schema.get('error'):issues.append({'url':page['url'],'issue':'invalid JSON-LD'})
for key in ['titles','descriptions']:
 groups=defaultdict(list)
 for page in summary['pages']:
  if page.get(key):groups[(page.get('lang'), ' '.join(page[key]))].append(page['url'])
 for value,urls in groups.items():
  if len(urls)>1:issues.append({'issue':'duplicate '+key,'urls':urls})
summary['issues']=issues
(out/'crawl.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2))

print('Audit issues:',len(issues))
if issues:sys.exit(1)

"""Standalone static-page acceptance; independent of the unchanged PHP application."""
from __future__ import annotations

import functools
import hashlib
import json
import threading
import zipfile
from html.parser import HTMLParser
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urljoin, urlsplit

from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent
PUBLIC = ROOT / 'public'
OUTPUT = ROOT / 'artifacts' / 'rankforge-google-pages'
PAGES = ['index.html','privacy.html','terms.html','ar/index.html','ar/privacy.html','ar/terms.html']


class Links(HTMLParser):
    def __init__(self):
        super().__init__(); self.links=[]

    def handle_starttag(self, tag, attrs):
        data=dict(attrs)
        for field in ['href','src']:
            if field in data:self.links.append(data[field])


class Quiet(SimpleHTTPRequestHandler):
    def log_message(self,*args):
        pass


def main() -> None:
    for name in PAGES:
        path=PUBLIC/'rankforge'/name
        content=path.read_text()
        assert ('lang="ar" dir="rtl"' if name.startswith('ar/') else 'lang="en" dir="ltr"') in content
        assert 'info@nexvary.com' in content and 'Nexvary Inc' in content
        assert '<script' not in content and '<form' not in content and '<input' not in content
        parser=Links();parser.feed(content)
        base='https://example.invalid/rankforge/'+name
        for link in parser.links:
            parsed=urlsplit(urljoin(base,link))
            if parsed.hostname=='example.invalid':
                target=PUBLIC/parsed.path.lstrip('/')
                assert target.exists(),(name,link)
    OUTPUT.mkdir(parents=True,exist_ok=True)
    server=ThreadingHTTPServer(('127.0.0.1',0),functools.partial(Quiet,directory=str(PUBLIC)))
    thread=threading.Thread(target=server.serve_forever,daemon=True);thread.start()
    captures=[]
    try:
        with sync_playwright() as p:
            browser=p.chromium.launch(headless=True)
            page=browser.new_page()
            errors=[]
            page.on('pageerror',lambda error:errors.append(str(error)))
            for width,height in [(1920,1080),(1280,800),(390,844)]:
                page.set_viewport_size({'width':width,'height':height})
                for name in PAGES:
                    response=page.goto(f'http://127.0.0.1:{server.server_port}/rankforge/{name}',wait_until='networkidle')
                    assert response.status==200
                    assert page.locator('h1').count()==1
                    assert page.evaluate('document.documentElement.scrollWidth<=innerWidth+1'),(width,name)
                    for image in page.locator('img').all():
                        assert image.evaluate('(image)=>image.complete&&image.naturalWidth>0'),name
                    assert page.evaluate('getComputedStyle(document.body).direction')==('rtl' if name.startswith('ar/') else 'ltr')
                    filename=name.replace('/','-').replace('.html','')+'-'+str(width)+'.png'
                    page.screenshot(path=str(OUTPUT/filename),full_page=True)
                    captures.append({'file':filename,'page':name,'width':width,'height':height,'fits':True})
            assert errors==[]
            browser.close()
    finally:
        server.shutdown();server.server_close();thread.join(timeout=3)
    (OUTPUT/'capture-manifest.json').write_text(json.dumps({'captures':captures,'customer_data_used':False,
        'deployed_to_nexvary_com':False,'google_project_provisioned':False},indent=2))
    archive=OUTPUT/'NEXVARY-RankForge-Google-Pages.zip'
    with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED) as package:
        for file in sorted((PUBLIC/'rankforge').rglob('*')):
            if file.is_file():package.write(file,file.relative_to(PUBLIC))
    (OUTPUT/(archive.name+'.sha256')).write_text(hashlib.sha256(archive.read_bytes()).hexdigest()+'  '+archive.name+'\n')
    print(f'Static page acceptance passed: {len(PAGES)} pages, {len(captures)} browser captures; links/assets/RTL/LTR verified.')


if __name__=='__main__':main()

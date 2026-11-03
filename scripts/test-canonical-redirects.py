"""Run the actual .htaccess on isolated Apache; no production mutation."""
import tempfile,subprocess,time,json
from pathlib import Path
root=Path(__file__).resolve().parent.parent
with tempfile.TemporaryDirectory() as d:
    d=Path(d);d.chmod(0o755);web=d/'www';web.mkdir();web.chmod(0o755)
    (web/'.htaccess').write_bytes((root/'public/.htaccess').read_bytes())
    (web/'index.php').write_text('redirect-test fixture')
    config=d/'httpd.conf'
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost','-keyout',str(d/'key.pem'),'-out',str(d/'cert.pem')],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    modules=['ssl','socache_shmcb','mpm_event','authz_core','authz_host','rewrite','headers','mime','expires','dir']
    config.write_text(f'ServerRoot "{d}"\nPidFile "{d}/pid"\nListen 127.0.0.1:8081\nListen 127.0.0.1:8443\nServerName localhost\nUser www-data\nGroup www-data\nErrorLog "{d}/error.log"\nTypesConfig /etc/mime.types\n' + '\n'.join(f'LoadModule {m}_module /usr/lib/apache2/modules/mod_{m}.so' for m in modules) + f'\nDocumentRoot "{web}"\n<Directory "{web}">\nAllowOverride All\nRequire all granted\n</Directory>\n<VirtualHost 127.0.0.1:8443>\nSSLEngine on\nSSLCertificateFile {d}/cert.pem\nSSLCertificateKeyFile {d}/key.pem\n</VirtualHost>\n')
    server=subprocess.Popen(['/usr/sbin/apache2','-f',str(config),'-DFOREGROUND'],stdout=subprocess.DEVNULL,stderr=subprocess.PIPE)
    results=[]
    try:
        for _ in range(40):
            p=subprocess.run(['curl','-s','-o','/dev/null','http://127.0.0.1:8081/index.php'])
            if p.returncode==0:break
            if server.poll() is not None:raise RuntimeError(server.stderr.read().decode())
            time.sleep(.1)
        for host,path,expected in [
            ('www.nexvary.com','/services?lang=ar','https://nexvary.com/services?lang=ar'),
            ('nexvary.com','/services?lang=ar','https://nexvary.com/services?lang=ar'),
            ('www.nexvary.com','/services/?lang=ar','https://nexvary.com/services?lang=ar'),
            ('nexvary.com','/assets/example.webp','https://nexvary.com/assets/example.webp'),
            ('www.nexvary.com','/','https://nexvary.com/'),
            ('localhost','/index.php',None),
            ('www.nexvary.com:tls','/services?lang=ar','https://nexvary.com/services?lang=ar'),
            ('nexvary.com:tls','/index.php',None),
        ]:
            tls=host.endswith(':tls'); host=host.removesuffix(':tls')
            origin='https://localhost:8443' if tls else 'http://127.0.0.1:8081'
            r=subprocess.check_output(['curl','--cacert',str(d/'cert.pem'),'-sS','-o','/dev/null','-w','%{json}','-H','Host: '+host,origin+path],text=True)
            m=json.loads(r)
            assert m['http_code']==(301 if expected else 200),(host,path,m)
            assert (m['redirect_url'] or None)==expected,(host,path,m)
            results.append({'host':host,'path':path,'status':m['http_code'],'location':m['redirect_url']})
        out=root/'artifacts/canonical-redirects.json';out.parent.mkdir(exist_ok=True);out.write_text(json.dumps(results,indent=2));print('PASS: eight Apache HTTP/TLS redirect cases')
    finally:
        server.terminate();server.wait(timeout=10)

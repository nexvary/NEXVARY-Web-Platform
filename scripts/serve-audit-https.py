"""Run a loopback-only TLS proxy for browser QA with production CSP intact."""
import tempfile,subprocess
from pathlib import Path
with tempfile.TemporaryDirectory() as tmp:
    d=Path(tmp);d.chmod(0o755)
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost,IP:127.0.0.1','-keyout',str(d/'key.pem'),'-out',str(d/'cert.pem')],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    modules=['ssl','socache_shmcb','mpm_event','authz_core','authz_host','proxy','proxy_http']
    config=d/'httpd.conf'
    config.write_text(f'ServerRoot "{d}"\nPidFile "{d}/pid"\nListen 127.0.0.1:8443\nServerName localhost\nUser www-data\nGroup www-data\nErrorLog /tmp/audit-tls-error.log\n'+ '\n'.join(f'LoadModule {m}_module /usr/lib/apache2/modules/mod_{m}.so' for m in modules)+f'\n<VirtualHost 127.0.0.1:8443>\nSSLEngine on\nSSLCertificateFile {d}/cert.pem\nSSLCertificateKeyFile {d}/key.pem\nProxyPreserveHost On\nProxyPass / http://127.0.0.1:8000/\nProxyPassReverse / http://127.0.0.1:8000/\n</VirtualHost>\n')
    subprocess.run(['/usr/sbin/apache2','-f',str(config),'-DFOREGROUND'],check=True)

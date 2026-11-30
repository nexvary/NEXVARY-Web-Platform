import base64
import socketserver
import ssl
import threading

tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
tls.load_cert_chain('/tmp/mail-tls-cert.pem', '/tmp/mail-tls-key.pem')

class Server(socketserver.ThreadingTCPServer):
    allow_reuse_address = True

    def get_request(self):
        conn, addr = super().get_request()
        conn.settimeout(5)
        return tls.wrap_socket(conn, server_side=True), addr

class Smtp(socketserver.StreamRequestHandler):
    def handle(self):
        self.wfile.write(b'220 qa fixture\r\n')
        expected = base64.b64encode(b'owner@example.test\x00owner@example.test\x00smtp-fixture')
        while command := self.rfile.readline(2048).strip():
            if command.startswith(b'EHLO '):
                self.wfile.write(b'250-qa-fixture\r\n250 AUTH PLAIN\r\n')
            elif command == b'AUTH PLAIN ' + expected:
                self.wfile.write(b'235 authenticated\r\n')
            elif command == b'QUIT':
                self.wfile.write(b'221 bye\r\n')
                return
            else:
                self.wfile.write(b'535 unexpected command\r\n')
                return

class Imap(socketserver.StreamRequestHandler):
    def handle(self):
        self.wfile.write(b'* OK qa fixture\r\n')
        if self.rfile.readline(2048).strip() != b'N1 LOGIN "owner@example.test" "imap-fixture"':
            self.wfile.write(b'N1 NO bad auth\r\n')
            return
        self.wfile.write(b'N1 OK authenticated\r\n')
        while command := self.rfile.readline(2048).strip():
            tag, action = command.split(b' ', 1)
            if action == b'LOGOUT':
                self.wfile.write(b'* BYE closing\r\n' + tag + b' OK logged out\r\n')
                return
            if action == b'EXAMINE INBOX':
                self.wfile.write(b'* 1 EXISTS\r\n* OK [UIDVALIDITY 31] mailbox id\r\n'
                                 + tag + b' OK [READ-ONLY] opened\r\n')
                continue
            if action == b'FETCH 1 (UID FLAGS INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM SUBJECT)])':
                headers = b'From: sender@example.test\r\nSubject: TLS inbox fixture\r\n\r\n'
                self.wfile.write(b'* 1 FETCH (UID 23 FLAGS (\\Seen) INTERNALDATE "12-Nov-2026 15:01:10 +0000" '
                                 b'BODY[HEADER.FIELDS (FROM SUBJECT)] {' + str(len(headers)).encode() + b'}\r\n'
                                 + headers + b')\r\n' + tag + b' OK fetched\r\n')
                continue
            self.wfile.write(tag + b' BAD unknown command\r\n')

with Server(('127.0.0.1', 465), Smtp) as smtp, Server(('127.0.0.1', 993), Imap) as imap:
    threading.Thread(target=smtp.serve_forever, daemon=True).start()
    open('/tmp/mail-tls-ready','w').close()
    imap.serve_forever()

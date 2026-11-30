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
        authenticated = False
        sender = None
        recipients = set()
        while command := self.rfile.readline(2048).strip():
            if command.startswith(b'EHLO '):
                self.wfile.write(b'250-qa-fixture\r\n250 AUTH PLAIN\r\n')
            elif command == b'AUTH PLAIN ' + expected:
                authenticated = True
                self.wfile.write(b'235 authenticated\r\n')
            elif authenticated and command.startswith(b'MAIL FROM:'):
                sender = command
                self.wfile.write(b'250 sender accepted\r\n')
            elif sender and command.startswith(b'RCPT TO:'):
                recipients.add(command)
                self.wfile.write(b'250 recipient accepted\r\n')
            elif recipients and command == b'DATA':
                self.wfile.write(b'354 send data\r\n')
                body = b''
                while line := self.rfile.readline(2048):
                    if line == b'.\r\n':
                        break
                    body += line
                    if len(body) > 16384:
                        return
                expected_recipients = {
                    b'RCPT TO:<visible@example.test>',
                    b'RCPT TO:<copy@example.test>',
                    b'RCPT TO:<blind@example.test>',
                }
                if (sender == b'MAIL FROM:<owner@example.test>' and recipients == expected_recipients
                    and b'From: Fixture Sender <owner@example.test>' in body
                    and b'Reply-To: reply@example.test' in body
                    and b'Subject: TLS delivery fixture' in body
                    and b'filename=notes.txt' in body.replace(b'"', b'')
                    and b'blind@example.test' not in body and b'Bcc:' not in body):
                    open('/tmp/mail-smtp-accepted', 'a').write('accepted\n')
                    self.wfile.write(b'250 accepted\r\n')
                else:
                    self.wfile.write(b'554 unexpected envelope or message data\r\n')
                return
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
            if action == b'UID FETCH 23 (UID BODY.PEEK[]<0.24576>)':
                content = (b'From: sender@example.test\r\nSubject: TLS inbox fixture\r\n'
                           b'Content-Type: text/plain; charset="utf-8"\r\n'
                           b'Content-Transfer-Encoding: quoted-printable\r\n\r\n'
                           b'Fixture body =E2=9C=93\r\n')
                self.wfile.write(b'* 1 FETCH (UID 23 BODY[]<0> {' + str(len(content)).encode() + b'}\r\n'
                                 + content + b')\r\n' + tag + b' OK fetched\r\n')
                continue
            if action == b'UID FETCH 24 (UID BODY.PEEK[]<0.24576>)':
                self.wfile.write(tag + b' OK message missing\r\n')
                continue
            self.wfile.write(tag + b' BAD unknown command\r\n')

with Server(('127.0.0.1', 465), Smtp) as smtp, Server(('127.0.0.1', 993), Imap) as imap:
    threading.Thread(target=smtp.serve_forever, daemon=True).start()
    open('/tmp/mail-tls-ready','w').close()
    imap.serve_forever()

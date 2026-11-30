from email import policy
from email.parser import BytesParser
import base64
import os
import socketserver
import ssl
import threading

tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
tls.load_cert_chain('/tmp/mail-tls-cert.pem', '/tmp/mail-tls-key.pem')

class PlainServer(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True

class Server(PlainServer):
    def get_request(self):
        conn, addr = super().get_request()
        conn.settimeout(5)
        return tls.wrap_socket(conn, server_side=True), addr

class Smtp(socketserver.StreamRequestHandler):
    def handle(self):
        self.wfile.write(b'220 qa fixture\r\n')
        self.smtp_session()

    def smtp_session(self):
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
                message = BytesParser(policy=policy.default).parsebytes(body)
                parts = list(message.walk())
                formatted = self.server.server_address[1] == 587
                body_matches = any(part.get_content_type() == 'text/plain'
                    and part.get_content_disposition() != 'attachment'
                    and part.get_content().strip() == 'Plain text email' for part in parts)
                html = [part.get_content().strip() for part in parts if part.get_content_type() == 'text/html']
                layout_matches = html == (['<p><strong>Safe mail</strong></p>'] if formatted else [])
                reply_matches = (
                    message['In-Reply-To'] == '<fixture-child@thread.example.test>'
                    and message['References'] == '<fixture-root@thread.example.test> <fixture-child@thread.example.test>'
                ) if formatted else message['In-Reply-To'] is None
                if (body_matches and layout_matches and reply_matches
                    and sender == b'MAIL FROM:<owner@example.test>' and recipients == expected_recipients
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

class StartTls(Smtp):
    def handle(self):
        self.connection.settimeout(5)
        self.wfile.write(b'220 qa fixture\r\n')
        if not self.rfile.readline(2048).startswith(b'EHLO '):
            return
        self.wfile.write(b'250-qa-fixture\r\n250 STARTTLS\r\n')
        if self.rfile.readline(2048) != b'STARTTLS\r\n':
            return
        self.wfile.write(b'220 switch to TLS\r\n')
        self.finish()
        with tls.wrap_socket(self.connection, server_side=True) as secured:
            self.request = secured
            self.setup()
            try:
                self.smtp_session()
            finally:
                self.finish()

class UnencryptedSmtp(socketserver.StreamRequestHandler):
    def handle(self):
        self.connection.settimeout(5)
        self.wfile.write(b'220 qa fixture\r\n')
        if self.rfile.readline(2048).startswith(b'EHLO '):
            self.wfile.write(b'250-qa-fixture\r\n250 AUTH PLAIN\r\n')
        if self.rfile.readline(2048).startswith(b'AUTH '):
            open('/tmp/mail-clear-auth', 'w').close()

class Imap(socketserver.StreamRequestHandler):
    def handle(self):
        self.wfile.write(b'* OK qa fixture\r\n')
        if self.rfile.readline(2048).strip() != b'N1 LOGIN "owner@example.test" "imap-fixture"':
            self.wfile.write(b'N1 NO bad auth\r\n')
            return
        self.wfile.write(b'N1 OK authenticated\r\n')
        writable = False
        folder_fixture = False
        while command := self.rfile.readline(2048).strip():
            tag, action = command.split(b' ', 1)
            if action == b'LOGOUT':
                self.wfile.write(b'* BYE closing\r\n' + tag + b' OK logged out\r\n')
                return
            if action == b'LIST "" "%"':
                self.wfile.write(b'* LIST (\\HasNoChildren) "/" "INBOX"\r\n'
                                 b'* LIST (\\HasChildren) "/" "&ZeVnLIqe-"\r\n'
                                 + tag + b' OK listed\r\n')
                continue
            if action == b'CREATE "&ZeVnLIqe- QA"':
                self.wfile.write(tag + b' OK created\r\n')
                continue
            if action == b'LIST "&ZeVnLIqe-/" "%"':
                self.wfile.write(b'* LIST (\\HasNoChildren) "/" "&ZeVnLIqe-/QA"\r\n' + tag + b' OK listed\r\n')
                continue
            if action == b'EXAMINE "&ZeVnLIqe-/QA"':
                folder_fixture = True
                self.wfile.write(b'* 1 EXISTS\r\n* OK [UIDVALIDITY 45] mailbox id\r\n* OK [UIDNEXT 78] next uid\r\n'
                                 + tag + b' OK [READ-ONLY] opened\r\n')
                continue
            if action in (b'EXAMINE INBOX', b'SELECT INBOX'):
                writable = action == b'SELECT INBOX'
                changed = os.path.isfile('/tmp/mail-imap-burst')
                self.wfile.write((b'* 7 EXISTS\r\n' if changed else b'* 1 EXISTS\r\n')
                                 + b'* OK [UIDVALIDITY 31] mailbox id\r\n'
                                 + (b'* OK [UIDNEXT 31] next uid\r\n' if changed else b'* OK [UIDNEXT 24] next uid\r\n')
                                 + tag + (b' OK [READ-WRITE]' if writable else b' OK [READ-ONLY]') + b' opened\r\n')
                continue
            if action == b'FETCH 1 (UID FLAGS INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM SUBJECT MESSAGE-ID REFERENCES IN-REPLY-TO)])':
                headers = (b'From: sender@example.test\r\nSubject: TLS inbox fixture\r\n'
                           b'Message-ID: <initial@thread.example.test>\r\n\r\n')
                uid = b'77' if folder_fixture else b'23'
                self.wfile.write(b'* 1 FETCH (UID ' + uid + b' FLAGS (\\Seen) INTERNALDATE "12-Nov-2026 15:01:10 +0000" '
                                 b'BODY[HEADER.FIELDS (FROM SUBJECT MESSAGE-ID REFERENCES IN-REPLY-TO)] {' + str(len(headers)).encode() + b'}\r\n'
                                 + headers + b')\r\n' + tag + b' OK fetched\r\n')
                continue
            flag_paths = {b'\\Seen': '/tmp/mail-imap-seen-', b'\\Flagged': '/tmp/mail-imap-flagged-'}
            if action.startswith(b'UID FETCH ') and action.endswith(b' (UID FLAGS)'):
                for uid in action.split()[2].split(b','):
                    if uid not in (b'23', b'24', b'25', b'27', b'28', b'29', b'30'):
                        continue
                    flags = [flag for flag, path in flag_paths.items() if os.path.isfile(path + uid.decode())]
                    self.wfile.write(b'* 1 FETCH (UID ' + uid + b' FLAGS (' + b' '.join(flags) + b'))\r\n')
                self.wfile.write(tag + b' OK flags\r\n')
                continue
            if writable and action.startswith(b'UID STORE '):
                fields = action.split()
                if len(fields) == 5 and fields[2] == b'24' and fields[3] in (b'+FLAGS.SILENT', b'-FLAGS.SILENT'):
                    path = flag_paths.get(fields[4][1:-1])
                    if path is not None:
                        if fields[3].startswith(b'+'):
                            open(path + '24', 'w').close()
                        elif os.path.isfile(path + '24'):
                            os.unlink(path + '24')
                        self.wfile.write(tag + b' OK stored\r\n')
                        continue
            if action == b'UID SEARCH UID 24:30':
                self.wfile.write(b'* SEARCH 24 25 27 28 29 30\r\n' + tag + b' OK searched\r\n')
                continue
            if action == b'UID SEARCH UID 30:30':
                self.wfile.write(b'* SEARCH 30\r\n' + tag + b' OK searched\r\n')
                continue
            if action.startswith(b'UID FETCH ') and action.endswith(b'HEADER.FIELDS (FROM SUBJECT MESSAGE-ID REFERENCES IN-REPLY-TO)])'):
                uid = action.split(b' ')[2]
                if uid not in (b'24', b'25', b'27', b'28', b'29', b'30'):
                    self.wfile.write(tag + b' BAD unexpected UID\r\n')
                    continue
                headers = b'From: sender@example.test\r\nSubject: Incremental ' + uid + b'\r\n'
                headers += b'Message-ID: <fixture-' + uid + b'@thread.example.test>\r\n'
                if uid == b'25':
                    headers += b'References: <fixture-24@thread.example.test>\r\n\t<bridge@thread.example.test>\r\n'
                headers += b'\r\n'
                self.wfile.write(b'* 2 FETCH (UID ' + uid + b' FLAGS () INTERNALDATE "12-Nov-2026 16:00:00 +0000" '
                                 b'BODY[HEADER.FIELDS (FROM SUBJECT MESSAGE-ID REFERENCES IN-REPLY-TO)] {' + str(len(headers)).encode() + b'}\r\n'
                                 + headers + b')\r\n' + tag + b' OK fetched\r\n')
                continue
            if folder_fixture and action == b'UID FETCH 77 (UID BODY.PEEK[]<0.24576>)':
                content = b'From: folder@example.test\r\nSubject: Nested mail\r\n\r\nNested content\r\n'
                self.wfile.write(b'* 1 FETCH (UID 77 BODY[]<0> {' + str(len(content)).encode() + b'}\r\n'
                                 + content + b')\r\n' + tag + b' OK fetched\r\n')
                continue
            if action == b'UID FETCH 23 (UID BODY.PEEK[]<0.24576>)':
                content = (b'From: sender@example.test\r\nSubject: TLS inbox fixture\r\n'
                           b'Content-Type: multipart/mixed; boundary=mailfixture\r\n\r\n'
                           b'--mailfixture\r\nContent-Type: text/plain; charset="utf-8"\r\n'
                           b'Content-Transfer-Encoding: quoted-printable\r\n\r\n'
                           b'Fixture body =E2=9C=93\r\n\r\n'
                           b'--mailfixture\r\nContent-Type: text/plain\r\n'
                           b'Content-Disposition: attachment; filename="loopback.txt"\r\n'
                           b'Content-Transfer-Encoding: base64\r\n\r\n'
                           + base64.b64encode(b'IMAP attachment fixture') + b'\r\n--mailfixture--\r\n')
                self.wfile.write(b'* 1 FETCH (UID 23 BODY[]<0> {' + str(len(content)).encode() + b'}\r\n'
                                 + content + b')\r\n' + tag + b' OK fetched\r\n')
                continue
            if action == b'UID FETCH 24 (UID BODY.PEEK[]<0.24576>)':
                self.wfile.write(tag + b' OK message missing\r\n')
                continue
            self.wfile.write(tag + b' BAD unknown command\r\n')

with (
    Server(('127.0.0.1', 465), Smtp) as smtp,
    PlainServer(('127.0.0.1', 587), StartTls) as starttls,
    PlainServer(('127.0.0.2', 587), UnencryptedSmtp) as clear,
    Server(('127.0.0.1', 993), Imap) as imap,
):
    for server in (smtp, starttls, clear):
        threading.Thread(target=server.serve_forever, daemon=True).start()
    open('/tmp/mail-tls-ready', 'w').close()
    imap.serve_forever()

"""Pruebas aisladas de StockFlow. Requiere PHP, MySQL, OpenSSL y los paquetes
requests, aiosmtpd, pyftpdlib, openpyxl, pypdf y websocket-client, además de Chrome. No envía correo externo.
"""
import csv
import io
import json
import logging
import os
import re
import secrets
import shutil
import socket
import ssl
import subprocess
import tempfile
import threading
import time
import uuid
from pathlib import Path

import requests
from aiosmtpd.controller import Controller
from aiosmtpd.smtp import AuthResult
from openpyxl import load_workbook
from pypdf import PdfReader
from pyftpdlib.authorizers import DummyAuthorizer
from pyftpdlib.handlers import FTPHandler
from pyftpdlib.servers import FTPServer

ROOT = Path(__file__).resolve().parents[1]
PHP = os.getenv("PHP_BIN") or shutil.which("php")
OPENSSL = os.getenv("OPENSSL_BIN") or shutil.which("openssl")
DB = "stockflow_qa_" + uuid.uuid4().hex
ADMIN = "admin@example.invalid"
PASSWORD = secrets.token_hex(12) + "1A"
logging.disable(logging.CRITICAL)


def port():
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        return sock.getsockname()[1]


def db(code):
    prefix = """require 'app/Config/Env.php';require 'app/Core/Database.php';
    App\\Config\\Env::load('.env');$pdo=App\\Core\\Database::connection();"""
    return subprocess.run([PHP], input="<?php "+prefix+code, text=True,
                          cwd=ROOT, capture_output=True, check=True).stdout


class Mailbox:
    messages = []

    async def handle_DATA(self, server, session, envelope):
        self.messages.append((envelope.rcpt_tos, envelope.content))
        return "250 accepted"


def browser_check(url, work):
    import websocket
    chrome = os.getenv("CHROME_BIN") or shutil.which("google-chrome")
    if not chrome:
        raise RuntimeError("Configura CHROME_BIN para la prueba de navegador")
    debug = port()
    proc = subprocess.Popen([chrome, "--headless=new", "--disable-gpu", "--disable-background-networking",
                             "--no-first-run", "--disable-extensions", f"--user-data-dir={work/'chrome'}",
                             f"--remote-debugging-port={debug}", url], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        for _ in range(70):
            try:
                tabs=requests.get(f"http://127.0.0.1:{debug}/json/list",timeout=1).json()
                page=next(t for t in tabs if t["url"].startswith(url))
                break
            except (requests.RequestException,StopIteration): time.sleep(.15)
        else: raise RuntimeError("Chrome de prueba no disponible")
        ws=websocket.create_connection(page["webSocketDebuggerUrl"],timeout=8,suppress_origin=True)
        def js(code):
            ws.send(json.dumps({"id":1,"method":"Runtime.evaluate","params":{"expression":code,"returnByValue":True,"awaitPromise":True}}))
            while True:
                reply=json.loads(ws.recv())
                if reply.get("id")==1: break
            assert "exceptionDetails" not in reply["result"],"Error de JavaScript"
            return reply["result"]["result"].get("value")
        def wait_for(test):
            for _ in range(50):
                if js(test): return
                time.sleep(.1)
            raise AssertionError(test)
        wait_for("typeof q==='function' && !!q('#login-form').onsubmit")
        js("q('#login-form').elements.email.value="+json.dumps(ADMIN)+";q('#login-form').elements.password.value="+json.dumps(PASSWORD)+";q('#remember').click();q('#login-form').requestSubmit()")
        wait_for("!q('#app-view').hidden && q('#users-table').children.length===2")
        js("q('[data-go][data-type=salida]').click();article.value=products.find(p=>p.nombre==='Clavo QA').id;article.dispatchEvent(new Event('change'));units.value='35';units.dispatchEvent(new Event('input'))")
        wait_for("originField.options.length===3 && q('#movement-total').textContent.includes('35.00')")
        assert js("q('#users-table').rows[0].cells.length===4")
        js("view('products');q('#product-form').elements.nombre.value='  CLAVO QA  ';q('#product-form').elements.nombre.dispatchEvent(new Event('change'))")
        wait_for("q('#restock-dialog').open")
        assert js("q('#restock-warehouse').options.length>=3")
        js("q('#restock-warehouse').selectedIndex=1;q('#restock-form').elements.cantidad.value='7';q('#restock-form').requestSubmit()")
        wait_for("!q('#restock-dialog').open && products.find(p=>p.nombre==='Clavo QA').stock_actual==182")
        wait_for("q('#alert').children.length===0")
        js("kind.value='transferencia';syncMovement()")
        assert js("!q('#transfer-help').hidden")
        js("movement.reset()")
        wait_for("originField.disabled && units.value==='' && q('#movement-total').textContent.includes('0.00')")
        for section in ("reports","files","users","roles","cookies"):
            assert js(f"document.querySelector('[data-view={section}]').click();!document.getElementById('{section}').hidden")
        js("view('files');q('#folder-form').elements.path.value='browser-test';q('#folder-form').requestSubmit()")
        wait_for("Array.from(q('#ftp-item').elements.namedItem('item').options).some(o=>o.value==='browser-test')")
        js("q('#ftp-path').value='browser-test';q('#ftp-path').dispatchEvent(new Event('input'));q('#load-files').click()")
        wait_for("q('#ftp-item').elements.namedItem('item').options.length===1")
        js("q('#ftp-path').value='.';q('#ftp-path').dispatchEvent(new Event('input'));q('#load-files').click()")
        wait_for("Array.from(q('#ftp-item').elements.namedItem('item').options).some(o=>o.value==='browser-test')")
        js("window.confirm=()=>true;q('#ftp-item').elements.namedItem('item').value='browser-test';q('#ftp-item').requestSubmit(q('#ftp-item button[value=rmdir]'))")
        wait_for("!Array.from(q('#ftp-item').elements.namedItem('item').options).some(o=>o.value==='browser-test')")
        js("view('cookies');q('#theme-choice').value='dark';q('#preference-duration').value='15';q('#accept-cookies').click()")
        assert js("document.documentElement.dataset.theme==='dark'")
        time.sleep(16)
        assert js("document.documentElement.dataset.theme==='normal' && q('#cookie-status').textContent==='Sin preferencias guardadas'")
        js("q('#theme-choice').value='dark';q('#preference-duration').value='forever';q('#accept-cookies').click();location.reload()")
        wait_for("document.querySelector('#cookie-status')?.textContent==='Preferencias guardadas'")
        wait_for("document.querySelector('#login-form').elements.email.value==="+json.dumps(ADMIN))
        js("q('#login-form').elements.password.value="+json.dumps(PASSWORD)+";q('#login-form').requestSubmit()")
        wait_for("!q('#app-view').hidden && q('#users-table').children.length===2")
        js("q('[data-view=cookies]').click();q('#remove-cookies').click()")
        assert js("!document.cookie.includes('stockflow_preferencias') && q('#cookie-status').textContent==='Sin preferencias guardadas'")
        assert js("document.documentElement.dataset.theme==='normal' && localStorage.getItem('stockflow_theme')===null")
        ws.close()
        print("OK Chrome: acceso, cinco apartados, Recordarme y preferencias al recargar")
    finally:
        proc.terminate()
        proc.wait(timeout=8)


def exercise(url, mailbox, work):
    guest, admin, staff = (requests.Session() for _ in range(3))

    def call(session, method, path, expected=200, **kwargs):
        response = session.request(method, url+"/api/"+path, timeout=12, **kwargs)
        assert response.status_code == expected, (method, path, response.status_code, expected, response.text[:120])
        return response

    def login(session, email, pw, status=200):
        return call(session, "POST", "login", status, json={"email": email, "password": pw, "recordarme": True})

    call(guest, "GET", "admin/roles", 401)
    login(admin, ADMIN, PASSWORD)
    assert call(admin, "GET", "recordarme").json()["email"] == ADMIN
    assert len(call(admin, "GET", "admin/roles").json()["data"]) == 3
    role = {"nombre": "Auxiliar", "permisos": ["productos.ver"]}
    rid = call(admin, "POST", "admin/roles", json=role).json()["id"]
    call(admin, "POST", "admin/roles", 409, json=role)
    person = {"nombre":"Auxiliar QA", "email":"aux@example.invalid", "password":PASSWORD, "rol_id":rid}
    uid = call(admin,"POST","admin/usuarios",json=person).json()["id"]
    login(staff,person["email"],PASSWORD)
    call(staff,"GET","catalogos?resource=productos")
    for path in ("admin/usuarios","admin/roles","ftp","reportes"):
        call(staff,"GET",path,403)
    call(admin,"DELETE","admin/roles",409,json={"id":rid})
    call(admin,"POST","admin/roles",json={**role,"id":rid,"permisos":["reportes.exportar"]})
    call(staff,"GET","reportes")
    call(staff,"GET","catalogos?resource=productos",403)
    call(admin,"POST","admin/usuarios",json={**person,"id":uid,"activo":0,"password":""})
    call(staff,"GET","reportes",401)
    login(staff,person["email"],PASSWORD,422)
    call(admin,"DELETE","admin/usuarios",json={"id":uid})
    call(admin,"DELETE","admin/roles",json={"id":rid})
    call(admin,"POST","admin/roles",422,json={"id":1,**role})
    call(admin,"DELETE","admin/usuarios",422,json={"id":1})
    print("OK usuarios, roles, permisos, revocación inmediata y bloqueos")

    rows = list(csv.reader(io.StringIO(call(admin,"GET","reportes?format=csv").content.decode("utf-8"))))
    assert len(rows)==106
    book=load_workbook(io.BytesIO(call(admin,"GET","reportes?format=excel").content),read_only=True)
    assert [[str(v) for v in row] for row in book.active.values]==rows
    pdf=PdfReader(io.BytesIO(call(admin,"GET","reportes?format=pdf").content))
    pages="\n".join(page.extract_text() for page in pdf.pages)
    assert len(pdf.pages)>=3
    for row in rows[1:]:
        assert " | ".join(row) in pages
    call(admin,"GET","reportes?format=no",422)
    print("OK los mismos 105 movimientos en CSV, XLSX y PDF paginado")

    call(admin,"POST","ftp/directorios",201,json={"path":"pruebas"})
    blob=bytes(range(256))*8
    call(admin,"POST","ftp",201,data={"path":"pruebas"},files={"archivo":("qa.bin",blob)})
    assert call(admin,"GET","ftp?path=pruebas").json()["data"]==["qa.bin"]
    assert call(admin,"GET","ftp/descargar?path=pruebas/qa.bin").content==blob
    call(admin,"DELETE","ftp/directorios",422,json={"path":"pruebas"})
    call(admin,"DELETE","ftp",json={"path":"pruebas/qa.bin"})
    call(admin,"GET","ftp/descargar?path=pruebas/qa.bin",404)
    call(admin,"DELETE","ftp/directorios",json={"path":"pruebas"})
    print("OK FTP listar, crear carpeta, subir, descargar, eliminar y errores")

    for email in ("desconocido@example.invalid","worker@example.invalid"):
        call(guest,"POST","password/request",json={"email":email})
    assert not mailbox.messages
    def catalog(resource, values):
        return call(admin,"POST","catalogos?resource="+resource,201,json=values).json()["id"]
    south=catalog("almacenes",{"nombre":"Sur"})
    north=catalog("almacenes",{"nombre":"Norte"})
    item=catalog("productos",{"nombre":"Clavo QA","categoria_id":1,"precio":"1.00","cantidad_inicial":100,"stock_minimo":5,"almacen_id":south})
    duplicate=call(admin,"POST","catalogos?resource=productos",expected=409,json={"nombre":"  CLAVO QA  "}).json()
    assert int(duplicate["productos"][0]["id"])==item
    assert len(call(admin,"GET","catalogos?resource=productos&nombre=clavo%20qa").json()["data"])==1
    def movement(kind, units, status=201, **fields):
        call(admin,"POST","movimientos",status,json={"tipo":kind,"producto_id":item,"cantidad":units,**fields})
    def balances():
        result=call(admin,"GET",f"existencias?producto_id={item}").json()["data"]
        return {row["id"]:row["cantidad"] for row in result}
    movement("entrada",110,almacen_destino_id=north)
    movement("salida",35,almacen_origen_id=south)
    assert balances()=={south:65,north:110}
    movement("salida",66,422,almacen_origen_id=south)
    movement("transferencia",5,almacen_origen_id=north,almacen_destino_id=south)
    assert balances()=={south:70,north:105}
    record=next(row for row in call(admin,"GET","catalogos?resource=productos").json()["data"] if row["id"]==item)
    assert int(record["stock_actual"])==175
    print("OK alta con inventario, entrada, salida por almacén, rechazo y transferencia")
    def request_token():
        call(guest,"POST","password/request",json={"email":ADMIN})
        recipients, body=mailbox.messages[-1]
        assert recipients==[ADMIN]
        return re.search(rb"\?token=([0-9a-f]{64})",body)[1].decode()
    call(guest,"POST","correo/recordar",json={"nombre":"Worker QA"})
    assert not mailbox.messages
    call(guest,"POST","correo/recordar",json={"nombre":"Admin QA"})
    assert len(mailbox.messages)==1 and mailbox.messages[-1][0]==[ADMIN]
    assert ADMIN.encode() in mailbox.messages[-1][1]
    browser_check(url,work)
    token=request_token()
    reset=lambda t,pw,status:call(guest,"POST","password/reset",status,json={"token":t,"password":pw})
    reset(token,"abc",422)
    db(f"$pdo->exec(\"UPDATE {DB}.usuarios SET reset_expira=NOW()-INTERVAL 1 SECOND WHERE id=1\");")
    reset(token,PASSWORD,422)
    token=request_token()
    new_password=secrets.token_hex(12)+"a2"
    reset(token,new_password,200)
    reset(token,PASSWORD,422)
    call(admin,"GET","admin/roles",401)
    login(admin,ADMIN,PASSWORD,422)
    login(admin,ADMIN,new_password)
    call(admin,"POST","logout")
    assert call(admin,"GET","recordarme").json()["email"] is None
    call(admin,"GET","admin/roles",401)
    print("OK SMTP STARTTLS, destinatario, expiración, uso único, nueva clave, cookies y cierre")


def run():
    assert PHP and OPENSSL, "Configura PHP_BIN y OPENSSL_BIN"
    assert re.fullmatch(r"stockflow_qa_[0-9a-f]{32}",DB)
    db(f"$pdo->exec('CREATE DATABASE {DB} CHARACTER SET utf8mb4');")
    try:
        schema=(ROOT/"database/schema.sql").read_text(encoding="utf8").split("USE inventario;",1)[1]
        seed=f"""
        INSERT INTO usuarios(nombre,email,password_hash,rol_id,recuperacion_habilitada)
        VALUES('Admin QA','{ADMIN}',?,1,1),('Worker QA','worker@example.invalid',?,3,0);
        """
        db(f"$pdo->exec('USE {DB}');$pdo->exec(<<<'SQL'\n{schema}\nSQL\n);"
           +f"$h=password_hash('{PASSWORD}',PASSWORD_DEFAULT);$pdo->prepare(\"{seed}\")->execute([$h,$h]);"
           +"$pdo->exec(\"INSERT INTO categorias(nombre) VALUES('General'); INSERT INTO productos(nombre,categoria_id) VALUES('Clavo',1)\");"
           +"$s=$pdo->prepare(\"INSERT INTO movimientos(tipo,producto_id,cantidad,usuario_id) VALUES('entrada',1,?,1)\"); for($i=1;$i<=105;$i++)$s->execute([$i]);")
        with tempfile.TemporaryDirectory(prefix="stockflow_qa_") as tmp:
            work=Path(tmp)
            for folder in ("app","routes","public"):
                shutil.copytree(ROOT/folder,work/folder)
            (work/"ftp").mkdir()
            smtp_port,ftp_port,http_port=port(),port(),port()
            url=f"http://127.0.0.1:{http_port}"
            (work/"openssl.cnf").write_text("[req]\ndistinguished_name=dn\n[dn]\n")
            subprocess.run([OPENSSL,"req","-x509","-newkey","rsa:2048","-nodes","-days","1","-subj","/CN=localhost","-addext","subjectAltName=IP:127.0.0.1,DNS:localhost","-config","openssl.cnf","-keyout","key.pem","-out","cert.pem"],cwd=work,check=True,capture_output=True)
            tls=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
            tls.load_cert_chain(work/"cert.pem",work/"key.pem")
            mailbox=Mailbox()
            mailbox.messages=[]
            def auth(server,session,envelope,mechanism,credentials):
                return AuthResult(success=credentials.login==b"sender@example.invalid" and credentials.password==PASSWORD.encode(),handled=False)
            smtp=Controller(mailbox,hostname="127.0.0.1",port=smtp_port,tls_context=tls,require_starttls=True,auth_required=True,authenticator=auth)
            account=DummyAuthorizer()
            account.add_user("qa",PASSWORD,str(work/"ftp"),perm="elradfmw")
            FTPHandler.authorizer=account
            ftp=FTPServer(("127.0.0.1",ftp_port),FTPHandler)
            threading.Thread(target=ftp.serve_forever,daemon=True).start()
            smtp.start()
            # Cargar localmente sólo los parámetros DB para esta copia efímera.
            db_settings=[line for line in (ROOT/".env").read_text(encoding="utf-8-sig").splitlines() if line.startswith(("DB_HOST=","DB_USER=","DB_PASS="))]
            (work/".env").write_text("\n".join(db_settings+[f"DB_NAME={DB}",f"APP_URL={url}","FTP_HOST=127.0.0.1",f"FTP_PORT={ftp_port}","FTP_USER=qa",f"FTP_PASS={PASSWORD}","SMTP_HOST=127.0.0.1",f"SMTP_PORT={smtp_port}","SMTP_USER=sender@example.invalid",f"SMTP_PASS={PASSWORD}"]),encoding="utf8")
            php=subprocess.Popen([PHP,"-d","extension=ftp","-d",f"openssl.cafile={work/'cert.pem'}","-S",f"127.0.0.1:{http_port}","-t","public","public/router.php"],cwd=work,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
            try:
                for _ in range(40):
                    try:
                        requests.get(url,timeout=1).raise_for_status()
                        break
                    except requests.RequestException: time.sleep(.1)
                exercise(url,mailbox,work)
            finally:
                php.terminate()
                php.wait(timeout=8)
                smtp.stop()
                ftp.close_all()
    finally:
        db(f"$pdo->exec('DROP DATABASE {DB}');")


if __name__=="__main__":
    run()

"""Servidor FTP de desarrollo, accesible únicamente desde esta computadora."""
import logging
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / '.runtime' / 'python'))
from pyftpdlib.authorizers import DummyAuthorizer
from pyftpdlib.handlers import FTPHandler
from pyftpdlib.servers import FTPServer

settings = {}
for line in (ROOT / '.env').read_text(encoding='utf-8-sig').splitlines():
    if '=' in line and not line.lstrip().startswith('#'):
        key, value = line.split('=', 1)
        settings[key.strip()] = value.strip().strip('\"').strip("'")
directory = ROOT / 'storage' / 'ftp'
directory.mkdir(parents=True, exist_ok=True)
auth = DummyAuthorizer()
auth.add_user(settings['FTP_USER'], settings['FTP_PASS'], str(directory), perm='elradfmw')
FTPHandler.authorizer = auth
FTPHandler.passive_ports = range(30000, 30020)
logging.basicConfig(level=logging.WARNING)
FTPServer(('127.0.0.1', int(settings.get('FTP_PORT', '2121'))), FTPHandler).serve_forever()

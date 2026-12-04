# Servicios locales

En esta computadora ejecuta `powershell -ExecutionPolicy Bypass -File scripts/iniciar-local.ps1` desde la carpeta del proyecto después de reiniciar Windows. Inicia PHP en el puerto 8000 y FTP en 127.0.0.1:2121, sin abrir ventanas.

FTP guarda los archivos en `storage/ftp`. Las credenciales están en `.env`; los archivos, dependencias y credenciales no se publican en Git.

En otra instalación se necesita PHP con `extension=ftp`, Python y las dependencias `pyftpdlib`, `pyasynchat` y `pyasyncore` instaladas en `.runtime/python` (`python -m pip install --target .runtime/python pyftpdlib pyasynchat pyasyncore`). Configura FTP_HOST=127.0.0.1, FTP_PORT=2121, FTP_USER y FTP_PASS en `.env` antes de iniciar. El servidor FTP solo acepta conexiones desde esta computadora; PHP puede atender la red local según el firewall.

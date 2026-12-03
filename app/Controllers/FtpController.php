<?php
namespace App\Controllers;
use App\Core\Controller; use App\Config\Env; use App\Helpers\Auth;
final class FtpController extends Controller {
    private function conn() { $c=ftp_connect(Env::get('FTP_HOST'),(int)Env::get('FTP_PORT','21')); if(!$c || !ftp_login($c,Env::get('FTP_USER'),Env::get('FTP_PASS'))) throw new \RuntimeException('No fue posible conectar al FTP'); return $c; }
    public function list(): never { Auth::require('archivos.gestionar'); $c=$this->conn(); $files=ftp_nlist($c,$_GET['path']??'.'); ftp_close($c); $this->json(['data'=>$files]); }
    public function remove(): never { Auth::require('archivos.gestionar'); $c=$this->conn(); $ok=ftp_delete($c,$this->input()['path']); ftp_close($c); $this->json(['ok'=>$ok]); }
}


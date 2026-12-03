<?php
namespace App\Controllers;
use App\Core\Controller; use App\Config\Env; use App\Helpers\Auth;
final class FtpController extends Controller {
    private function conn() { $c=ftp_connect(Env::get('FTP_HOST'),(int)Env::get('FTP_PORT','21')); if(!$c || !ftp_login($c,Env::get('FTP_USER'),Env::get('FTP_PASS'))) throw new \RuntimeException('No fue posible conectar al FTP'); return $c; }
    public function list(): never { Auth::require('archivos.gestionar'); $c=$this->conn(); $files=ftp_nlist($c,$_GET['path']??'.'); ftp_close($c); $this->json(['data'=>$files]); }
    public function remove(): never { Auth::require('archivos.gestionar'); $c=$this->conn(); $ok=ftp_delete($c,$this->input()['path']); ftp_close($c); $this->json(['ok'=>$ok]); }
    public function upload(): never { Auth::require('archivos.gestionar'); if(empty($_FILES['archivo']['tmp_name'])) $this->json(['error'=>'Archivo requerido'],422); $c=$this->conn(); $path=($_POST['path']??'.').'/'.basename($_FILES['archivo']['name']); $ok=ftp_put($c,$path,$_FILES['archivo']['tmp_name'],FTP_BINARY); ftp_close($c); $this->json(['ok'=>$ok,'path'=>$path],$ok?201:422); }
    public function makeDirectory(): never { Auth::require('archivos.gestionar'); $c=$this->conn(); $ok=(bool)ftp_mkdir($c,$this->input()['path']); ftp_close($c); $this->json(['ok'=>$ok],$ok?201:422); }
    public function removeDirectory(): never { Auth::require('archivos.gestionar'); $c=$this->conn(); $ok=ftp_rmdir($c,$this->input()['path']); ftp_close($c); $this->json(['ok'=>$ok]); }
}


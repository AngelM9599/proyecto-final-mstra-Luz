<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Config\Env;
use App\Helpers\Auth;

final class FtpController extends Controller {
    private function path(mixed $path, bool $root=false): string {
        if ($root && $path==='.') return '.';
        if (!is_string($path) || strlen($path)>250) $this->json(['error'=>'Ruta inválida'],422);
        foreach (explode('/',$path) as $part) {
            if (!preg_match('/^[\pL\pN_-][\pL\pN ._-]*$/uD',$part)) $this->json(['error'=>'Nombre o ruta inválidos'],422);
        }
        return $path;
    }
    private function connection(): \FTP\Connection {
        Auth::require('archivos.gestionar');
        if (!function_exists('ftp_connect') || !Env::get('FTP_HOST') || !Env::get('FTP_USER')) {
            $this->json(['error'=>'FTP no configurado. Comprueba el servidor y la extensión FTP de PHP.'],503);
        }
        $conn=@ftp_connect(Env::get('FTP_HOST'),(int)Env::get('FTP_PORT','21'),8);
        if (!$conn || !@ftp_login($conn,Env::get('FTP_USER'),Env::get('FTP_PASS')) || !ftp_pasv($conn,true)) {
            $this->json(['error'=>'No se pudo conectar al servidor FTP'],503);
        }
        return $conn;
    }
    private function result(bool $ok,int $status=200): never {
        if (!$ok) $this->json(['error'=>'El servidor FTP rechazó la operación. Comprueba la ruta y los permisos.'],422);
        $this->json(['ok'=>true],$status);
    }
    public function list(): never {
        $c=$this->connection();
        $path=$this->path($_GET['path']??'.',true);
        $names=@ftp_nlist($c,$path);
        if ($names===false) $this->json(['error'=>'No se pudo listar la carpeta'],422);
        $this->json(['data'=>array_values(array_filter(array_map('basename',$names),fn($n)=>$n!=='.' && $n!=='..'))]);
    }
    public function upload(): never {
        $c=$this->connection();
        $file=$_FILES['archivo']??[];
        if (($file['error']??null)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) $this->json(['error'=>'Selecciona un archivo válido'],422);
        $folder=$this->path($_POST['path']??'.',true);
        $name=$this->path(basename($file['name']));
        $this->result(@ftp_put($c,"$folder/$name",$file['tmp_name'],FTP_BINARY),201);
    }
    public function download(): never {
        $c=$this->connection();
        $path=$this->path($_GET['path']??'');
        $stream=tmpfile();
        if (!@ftp_fget($c,$stream,$path,FTP_BINARY)) $this->json(['error'=>'Archivo no disponible'],404);
        rewind($stream);
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode(basename($path)));
        fpassthru($stream);
        fclose($stream);
        exit;
    }
    public function remove(): never {
        $c=$this->connection();
        $this->result(@ftp_delete($c,$this->path($this->input()['path']??'')));
    }
    public function makeDirectory(): never {
        $c=$this->connection();
        $this->result((bool)@ftp_mkdir($c,$this->path($this->input()['path']??'')),201);
    }
    public function removeDirectory(): never {
        $c=$this->connection();
        $this->result(@ftp_rmdir($c,$this->path($this->input()['path']??'')));
    }
}


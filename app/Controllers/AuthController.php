<?php
namespace App\Controllers;
use App\Core\Controller; use App\Core\Database; use App\Helpers\Auth; use App\Helpers\Cookie;
final class AuthController extends Controller {
    public function login(): never { $d=$this->input(); $u=Auth::login($d['email']??'', $d['password']??''); if(!$u) $this->json(['error'=>'Credenciales inválidas'],422); if(!empty($d['recordarme'])) Cookie::set('recordarme',$u['email'],60*60*24*30); $this->json(['data'=>$u]); }
    public function logout(): never { session_destroy(); Cookie::forget('recordarme'); $this->json(['ok'=>true]); }
    public function resetRequest(): never { $d=$this->input(); $token=bin2hex(random_bytes(32)); $s=Database::connection()->prepare('UPDATE usuarios SET reset_token=?,reset_expira=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE email=?'); $s->execute([$token,$d['email']??'']); /* En producción enviar enlace por correo con mail()/SMTP. */ $this->json(['message'=>'Si el correo existe, se envió el enlace de recuperación']); }
    public function resetPassword(): never { $d=$this->input(); $s=Database::connection()->prepare('UPDATE usuarios SET password_hash=?,reset_token=NULL,reset_expira=NULL WHERE reset_token=? AND reset_expira>NOW()'); $s->execute([password_hash($d['password'],PASSWORD_DEFAULT),$d['token']??'']); $this->json(['ok'=>$s->rowCount()===1]); }
}


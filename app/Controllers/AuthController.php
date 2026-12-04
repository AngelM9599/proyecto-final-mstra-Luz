<?php
namespace App\Controllers;
use App\Core\{Controller,Database};
use App\Config\Env;
use App\Helpers\{Auth,Cookie,Validator,SmtpMailer};

final class AuthController extends Controller {
    public function remembered(): never { $this->json(['email'=>Cookie::get('recordarme')]); }
    public function login(): never {
        $d=$this->input();
        try { $user=Auth::login(Validator::email($d['email']??''),(string)($d['password']??'')); }
        catch (\InvalidArgumentException) { $user=null; }
        if (!$user) $this->json(['error'=>'Credenciales inválidas'],422);
        if (!empty($d['recordarme'])) Cookie::set('recordarme',$user['email'],2592000);
        else Cookie::forget('recordarme');
        $this->json(['data'=>$user]);
    }
    public function logout(): never {
        $_SESSION=[];
        session_destroy();
        Cookie::forget(session_name());
        Cookie::forget('recordarme');
        $this->json(['ok'=>true]);
    }
    public function remindEmail(): never {
        $name=trim((string)($this->input()['nombre']??''));
        $s=Database::connection()->prepare("SELECT email FROM usuarios u JOIN roles r ON u.rol_id=r.id
            WHERE u.nombre=? AND u.activo=1 AND u.recuperacion_habilitada=1 AND r.nombre='Administrador' LIMIT 2");
        $s->execute([$name]);
        $emails=$s->fetchAll(\PDO::FETCH_COLUMN);
        if (count($emails)===1) {
            try { SmtpMailer::send($emails[0],'Correo de acceso a StockFlow','Tu correo registrado es '.$emails[0]); }
            catch (\Throwable) { error_log('Falló el envío del recordatorio de correo'); }
        }
        $this->json(['message'=>'Si la cuenta está habilitada, recibirás un recordatorio en su correo registrado.']);
    }
    public function resetRequest(): never {
        $db=Database::connection();
        $email=trim((string)($this->input()['email']??''));
        $s=$db->prepare("SELECT u.id,u.email FROM usuarios u JOIN roles r ON r.id=u.rol_id
            WHERE u.email=? AND u.activo=1 AND u.recuperacion_habilitada=1 AND r.nombre='Administrador'");
        $s->execute([$email]);
        if ($user=$s->fetch(\PDO::FETCH_ASSOC)) {
            $token=bin2hex(random_bytes(32));
            $digest=hash('sha256',$token);
            $db->prepare('UPDATE usuarios SET reset_token=?,reset_expira=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE id=?')->execute([$digest,$user['id']]);
            try {
                $link=rtrim(Env::get('APP_URL','http://localhost:8000'),'/').'/?token='.$token;
                SmtpMailer::send($user['email'],'Recuperación de contraseña',"Puedes restablecer tu contraseña durante una hora:\r\n$link");
            } catch (\Throwable) {
                $db->prepare('UPDATE usuarios SET reset_token=NULL,reset_expira=NULL WHERE id=? AND reset_token=?')->execute([$user['id'],$digest]);
                error_log('Falló el envío de recuperación por SMTP');
            }
        }
        $this->json(['message'=>'Si la cuenta puede recuperarse, recibirás un enlace válido por una hora']);
    }
    public function resetPassword(): never {
        $d=$this->input();
        try { $password=Validator::password($d['password']??''); }
        catch (\InvalidArgumentException $e) { $this->json(['error'=>$e->getMessage()],422); }
        $token=$d['token']??'';
        if (is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token)) {
            $s=Database::connection()->prepare("UPDATE usuarios u JOIN roles r ON r.id=u.rol_id
                SET u.password_hash=?,u.reset_token=NULL,u.reset_expira=NULL
                WHERE u.reset_token=? AND u.reset_expira>NOW() AND u.activo=1 AND u.recuperacion_habilitada=1 AND r.nombre='Administrador'");
            $s->execute([password_hash($password,PASSWORD_DEFAULT),hash('sha256',$token)]);
            if ($s->rowCount()===1) $this->json(['ok'=>true]);
        }
        $this->json(['error'=>'Enlace vencido o inválido. Solicita uno nuevo.'],422);
    }
}


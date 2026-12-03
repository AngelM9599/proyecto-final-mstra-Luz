<?php
namespace App\Helpers;
use App\Config\Env;
final class SmtpMailer {
    public static function send(string $to, string $subject, string $body): void {
        $host=Env::get('SMTP_HOST','smtp.gmail.com'); $port=(int)Env::get('SMTP_PORT','587'); $user=Env::get('SMTP_USER'); $pass=Env::get('SMTP_PASS');
        if(!$user || !$pass) throw new \RuntimeException('SMTP no configurado');
        $socket=stream_socket_client("tcp://$host:$port",$code,$error,15,STREAM_CLIENT_CONNECT); if(!$socket) throw new \RuntimeException("SMTP: $error ($code)");
        stream_set_timeout($socket,15); self::expect($socket,[220]); self::command($socket,'EHLO localhost',[250]); self::command($socket,'STARTTLS',[220]);
        if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new \RuntimeException('No se pudo cifrar SMTP');
        self::command($socket,'EHLO localhost',[250]); self::command($socket,'AUTH LOGIN',[334]); self::command($socket,base64_encode($user),[334]); self::command($socket,base64_encode($pass),[235]); self::command($socket,"MAIL FROM:<$user>",[250]); self::command($socket,"RCPT TO:<$to>",[250,251]); self::command($socket,'DATA',[354]);
        $headers="From: Inventario <{$user}>\r\nTo: <{$to}>\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n";
        self::command($socket,str_replace("\n.","\n..",$headers.$body)."\r\n.",[250]); self::command($socket,'QUIT',[221]); fclose($socket);
    }
    private static function command($socket,string $command,array $codes): void { fwrite($socket,$command."\r\n"); self::expect($socket,$codes); }
    private static function expect($socket,array $codes): void { $reply=''; do { $line=fgets($socket,515); if($line===false) throw new \RuntimeException('Sin respuesta SMTP'); $reply.=$line; } while(isset($line[3]) && $line[3]==='-'); $code=(int)substr($reply,0,3); if(!in_array($code,$codes,true)) throw new \RuntimeException('SMTP rechazó la solicitud: '.trim($reply)); }
}

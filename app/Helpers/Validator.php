<?php
namespace App\Helpers;
final class Validator {
    public static function text(mixed $value, string $field, int $max, int $min = 1): string {
        $value = trim((string)$value);
        if (mb_strlen($value) < $min || mb_strlen($value) > $max) throw new \InvalidArgumentException("$field debe tener entre $min y $max caracteres");
        return $value;
    }
    public static function email(mixed $value): string { $email=filter_var(trim((string)$value), FILTER_VALIDATE_EMAIL); if(!$email || mb_strlen($email)>120) throw new \InvalidArgumentException('Correo inválido'); return $email; }
    public static function password(mixed $value): string { $password=(string)$value; if(strlen($password)<8 || !preg_match('/[A-Za-z]/',$password) || !preg_match('/\d/',$password)) throw new \InvalidArgumentException('La contraseña debe tener al menos 8 caracteres, una letra y un número'); return $password; }
    public static function positive(mixed $value, string $field): int { $number=filter_var($value,FILTER_VALIDATE_INT); if($number===false || $number<1) throw new \InvalidArgumentException("$field debe ser un entero positivo"); return $number; }
}

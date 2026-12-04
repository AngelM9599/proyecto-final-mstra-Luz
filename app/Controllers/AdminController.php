<?php
namespace App\Controllers;
use App\Core\Controller; use App\Core\Database; use App\Helpers\{Auth,Validator};
final class AdminController extends Controller {
    public function roles(): never { Auth::require('*'); $this->json(['data'=>Database::connection()->query('SELECT id,nombre,permisos FROM roles ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC)]); }
    public function users(): never { Auth::require('*'); $sql='SELECT u.id,u.nombre,u.email,u.activo,u.recuperacion_habilitada,r.nombre rol,u.rol_id FROM usuarios u JOIN roles r ON r.id=u.rol_id ORDER BY u.nombre'; $this->json(['data'=>Database::connection()->query($sql)->fetchAll(\PDO::FETCH_ASSOC)]); }
    private const PERMISSIONS = ['productos.ver','catalogos.editar','movimientos.ver','movimientos.crear','reportes.exportar','archivos.gestionar'];
    private function write(callable $action): never {
        Auth::require('*');
        try {
            $result=$action(Database::connection(),$this->input());
            $this->json($result);
        } catch (\InvalidArgumentException $e) { $this->json(['error'=>$e->getMessage()],422); }
        catch (\PDOException) { $this->json(['error'=>'Registro duplicado o en uso'],409); }
    }
    private function find($db,string $sql,int $id): array {
        $stmt=$db->prepare($sql); $stmt->execute([$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: $this->json(['error'=>'Registro inexistente'],404);
    }
    public function saveRole(): never {
        $this->write(function($db,$d){
            $name=Validator::text($d['nombre']??'','Nombre',50,3);
            $permissions=$d['permisos']??null;
            if (!is_array($permissions) || !array_is_list($permissions)) throw new \InvalidArgumentException('Lista de permisos inválida');
            foreach ($permissions as $p) if (!in_array($p,self::PERMISSIONS,true)) throw new \InvalidArgumentException('Permiso inválido');
            $json=json_encode(array_values(array_unique($permissions)));
            if (!empty($d['id'])) {
                $id=Validator::positive($d['id'],'Rol');
                $old=$this->find($db,'SELECT nombre FROM roles WHERE id=?',$id);
                if ($old['nombre']==='Administrador') throw new \InvalidArgumentException('Rol administrador protegido');
                $db->prepare('UPDATE roles SET nombre=?,permisos=? WHERE id=?')->execute([$name,$json,$id]);
            } else {
                $db->prepare('INSERT INTO roles(nombre,permisos) VALUES(?,?)')->execute([$name,$json]);
                $id=(int)$db->lastInsertId();
            }
            return ['id'=>$id];
        });
    }
    public function removeRole(): never {
        $this->write(function($db,$d){
            $id=Validator::positive($d['id']??null,'Rol');
            $this->find($db,'SELECT id FROM roles WHERE id=?',$id);
            $s=$db->prepare("DELETE FROM roles WHERE id=? AND nombre<>'Administrador'");
            $s->execute([$id]); if (!$s->rowCount()) throw new \InvalidArgumentException('Rol administrador protegido');
            return ['ok'=>true];
        });
    }
    public function saveUser(): never {
        $this->write(function($db,$d){
            $name=Validator::text($d['nombre']??'','Nombre',100,3);
            $email=Validator::email($d['email']??'');
            $role=Validator::positive($d['rol_id']??null,'Rol');
            $roleName=$this->find($db,'SELECT nombre FROM roles WHERE id=?',$role)['nombre'];
            $recovery=(int)($roleName==='Administrador' && in_array(strtolower($email),['emiliano4201877@gmail.com','angelmartinavalodmejia@gmail.com'],true));
            if (!empty($d['id'])) {
                $id=Validator::positive($d['id'],'Usuario');
                $old=$this->find($db,'SELECT activo,email,rol_id FROM usuarios WHERE id=?',$id);
                $active=$d['activo']??$old['activo'];
                if (!in_array($active,[0,1,'0','1',false,true],true)) throw new \InvalidArgumentException('Estado inválido');
                if ($id==Auth::user()['id'] && (!$active || $roleName!=='Administrador')) throw new \InvalidArgumentException('Conserva tu acceso de administración');
                $sql='UPDATE usuarios SET nombre=?,email=?,rol_id=?,activo=?,recuperacion_habilitada=?,reset_token=NULL,reset_expira=NULL';
                $args=[$name,$email,$role,(int)$active,$recovery];
                if (!empty($d['password'])) {
                    $sql.=',password_hash=?';
                    $args[]=password_hash(Validator::password($d['password']),PASSWORD_DEFAULT);
                }
                $db->prepare($sql.' WHERE id=?')->execute([...$args,$id]);
            } else {
                $active=$d['activo']??1;
                if (!in_array($active,[0,1,'0','1',false,true],true)) throw new \InvalidArgumentException('Estado inválido');
                $hash=password_hash(Validator::password($d['password']??''),PASSWORD_DEFAULT);
                $db->prepare('INSERT INTO usuarios(nombre,email,password_hash,rol_id,activo,recuperacion_habilitada) VALUES(?,?,?,?,?,?)')->execute([$name,$email,$hash,$role,(int)$active,$recovery]);
                $id=(int)$db->lastInsertId();
            }
            return ['id'=>$id];
        });
    }
    public function removeUser(): never {
        $this->write(function($db,$d){
            $id=Validator::positive($d['id']??null,'Usuario');
            if ($id==Auth::user()['id']) throw new \InvalidArgumentException('Conserva tu propia cuenta');
            $this->find($db,'SELECT id FROM usuarios WHERE id=?',$id);
            $db->prepare('DELETE FROM usuarios WHERE id=?')->execute([$id]);
            return ['ok'=>true];
        });
    }
}

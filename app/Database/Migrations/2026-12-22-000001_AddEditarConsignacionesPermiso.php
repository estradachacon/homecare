<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Nuevo permiso "editar_consignaciones" (antes la edición usaba "crear_consignaciones").
 * Se copia a cada rol que ya podía crear notas de envío para no quitarle la edición a nadie:
 * después se apaga manualmente en los roles que no deban editar (p. ej. vendedores).
 */
class AddEditarConsignacionesPermiso extends Migration
{
    public function up()
    {
        $now   = date('Y-m-d H:i:s');
        $table = $this->db->table('permisos_rol');

        $roles = $this->db->table('permisos_rol')->where('nombre_accion', 'crear_consignaciones')->get()->getResult();
        foreach ($roles as $r) {
            $exists = $this->db->table('permisos_rol')
                ->where('role_id', $r->role_id)->where('nombre_accion', 'editar_consignaciones')->countAllResults();
            if ($exists) {
                continue;
            }
            $table->insert([
                'role_id'       => $r->role_id,
                'nombre_accion' => 'editar_consignaciones',
                'habilitado'    => $r->habilitado,
                'desde'         => $now,
            ]);
        }
    }

    public function down()
    {
        $this->db->table('permisos_rol')->where('nombre_accion', 'editar_consignaciones')->delete();
    }
}

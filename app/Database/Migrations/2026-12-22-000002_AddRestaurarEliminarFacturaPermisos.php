<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Permisos "restaurar_factura" y "eliminar_factura": se otorgan a los roles que ya pueden
 * anular facturas (después se apagan manualmente donde no correspondan).
 */
class AddRestaurarEliminarFacturaPermisos extends Migration
{
    public function up()
    {
        $now   = date('Y-m-d H:i:s');
        $table = $this->db->table('permisos_rol');

        $roles = $this->db->table('permisos_rol')->where('nombre_accion', 'anular_factura')->get()->getResult();
        foreach ($roles as $r) {
            foreach (['restaurar_factura', 'eliminar_factura'] as $permiso) {
                $exists = $this->db->table('permisos_rol')
                    ->where('role_id', $r->role_id)->where('nombre_accion', $permiso)->countAllResults();
                if ($exists) {
                    continue;
                }
                $table->insert([
                    'role_id'       => $r->role_id,
                    'nombre_accion' => $permiso,
                    'habilitado'    => $r->habilitado,
                    'desde'         => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->db->table('permisos_rol')->whereIn('nombre_accion', ['restaurar_factura', 'eliminar_factura'])->delete();
    }
}

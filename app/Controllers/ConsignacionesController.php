<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ConsignacionHeadModel;
use App\Models\ConsignacionDetalleModel;
use App\Models\ConsignacionPrecioModel;
use App\Models\ConsignacionCierreModel;
use App\Models\ConsignacionCierreDetalleModel;
use App\Models\ConsignacionCierreFacturaModel;
use App\Models\ConsignacionCierreLoteModel;
use App\Models\ConsignacionLoteModel;
use App\Models\ConsignacionDetalleLoteModel;
use App\Models\ConsignacionLogModel;
use App\Models\PacienteModel;
use App\Models\SellerModel;

class ConsignacionesController extends BaseController
{
    // ─────────────────────────────────────────────
    //  LISTADO PRINCIPAL
    // ─────────────────────────────────────────────

    public function index()
    {
        $chk = requerirPermiso('ver_consignaciones');
        if ($chk !== true) return $chk;

        $headModel     = new ConsignacionHeadModel();
        $session       = session();
        $db            = \Config\Database::connect();
        $puedeVerTodos = tienePermiso('ver_documentos_todos_vendedores');

        $sellerUsuario = $db->table('sellers')
            ->join('users', 'users.seller_id = sellers.id')
            ->where('users.id', $session->get('id'))
            ->select('sellers.id, sellers.seller')
            ->get()->getRow();

        $filtros = [
            'vendedor_id'  => $this->request->getGet('vendedor_id'),
            'estado'       => $this->request->getGet('estado'),
            'fecha_inicio' => $this->request->getGet('fecha_inicio'),
            'fecha_fin'    => $this->request->getGet('fecha_fin'),
            'lote_estado'  => $this->request->getGet('lote_estado'),
            'origen'       => $this->request->getGet('origen'),
            'aprobacion'   => $this->request->getGet('aprobacion'),
            'numero'       => $this->request->getGet('numero'),
        ];

        // Sin permiso de ver todos: forzar el filtro al vendedor del usuario
        if (!$puedeVerTodos) {
            $filtros['vendedor_id'] = $sellerUsuario->id ?? 0;
        }

        $perPage = 15;

        $consignaciones = $headModel->listar($filtros)->paginate($perPage);
        $pager          = $headModel->pager;

        $sellerModel = new SellerModel();

        return view('consignaciones/index', [
            'consignaciones'  => $consignaciones,
            'pager'           => $pager,
            'filtros'         => $filtros,
            'vendedores'      => $sellerModel->orderBy('seller', 'ASC')->findAll(),
            'puede_ver_todos' => $puedeVerTodos,
            'seller_usuario'  => $sellerUsuario,
        ]);
    }

    // ─────────────────────────────────────────────
    //  FORMULARIO CREAR
    // ─────────────────────────────────────────────

    public function crear()
    {
        $chk = requerirPermiso('crear_consignaciones');
        if ($chk !== true) return $chk;

        $headModel   = new ConsignacionHeadModel();
        $sellerModel = new SellerModel();
        $session     = session();

        $db     = \Config\Database::connect();
        $seller = $db->table('sellers')
            ->join('users', 'users.seller_id = sellers.id')
            ->where('users.id', $session->get('id'))
            ->select('sellers.id, sellers.seller')
            ->get()->getRow();

        return view('consignaciones/crear', [
            'numero_sugerido' => $headModel->siguienteNumero(),
            'vendedor_id'     => $seller->id     ?? null,
            'vendedor_nombre' => $seller->seller  ?? null,
            'vendedores'      => $seller ? [] : $sellerModel->orderBy('seller', 'ASC')->findAll(),
        ]);
    }

    // ─────────────────────────────────────────────
    //  GUARDAR NUEVA NOTA
    // ─────────────────────────────────────────────

    public function guardar()
    {
        $chk = requerirPermiso('crear_consignaciones');
        if ($chk !== true) return $chk;

        $db      = \Config\Database::connect();
        $session = session();

        $productos = $this->request->getPost('productos') ?? [];

        if (empty($productos)) {
            return redirect()->back()->withInput()
                ->with('error', 'Debe agregar al menos un producto.');
        }

        $headModel = new ConsignacionHeadModel();
        $detModel  = new ConsignacionDetalleModel();

        $fecha = $this->request->getPost('fecha') ?: date('Y-m-d');
        $hora  = $this->request->getPost('hora')  ?: date('H:i');

        $subtotal = 0;
        foreach ($productos as $p) {
            $subtotal += (float)($p['subtotal'] ?? 0);
        }

        $db->transStart();

        $pacienteId = (int)$this->request->getPost('paciente_id') ?: null;
        $nombre     = null;
        if ($pacienteId) {
            $pRow   = (new PacienteModel())->select('nombre')->find($pacienteId);
            $nombre = $pRow ? $pRow->nombre : null;
        }

        $id = $headModel->insert([
            'numero'           => $this->request->getPost('numero'),
            'vendedor_id'      => $this->request->getPost('vendedor_id'),
            'nombre'           => $nombre,
            'paciente_id'      => $pacienteId,
            'concepto'         => $this->request->getPost('concepto'),
            'fecha'            => $fecha,
            'hora'             => $hora,
            'fecha_generacion' => date('Y-m-d H:i:s'),
            'subtotal'         => $subtotal,
            'doctor_id'        => $this->request->getPost('doctor_id') ?: null,
            'cliente_id'       => $this->request->getPost('cliente_id') ?: null,
            'observaciones'    => $this->request->getPost('observaciones'),
            'estado'           => 'abierta',
            'created_by'       => $session->get('id'),
        ]);

        foreach ($productos as $p) {
            if (empty($p['producto_id']) || empty($p['cantidad'])) continue;
            $cant   = (float)$p['cantidad'];
            $precio = (float)$p['precio_unitario'];
            $detModel->insert([
                'consignacion_id' => $id,
                'producto_id'     => (int)$p['producto_id'],
                'cantidad'        => $cant,
                'precio_unitario' => $precio,
                'subtotal'        => round($cant * $precio, 2),
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Error al guardar la nota de envío.');
        }

        registrar_bitacora(
            'Crear nota de envío',
            'Consignaciones',
            'Se creó la nota de envío ' . $this->request->getPost('numero') . '.',
            $session->get('id')
        );

        $this->registrarLog($id, 'Nota creada');

        return redirect()->to('/consignaciones/' . $id)
            ->with('success', 'Nota de envío creada correctamente.');
    }

    // ─────────────────────────────────────────────
    //  FORMULARIO CREAR — STOCK DE EMERGENCIA
    // ─────────────────────────────────────────────

    public function crearEmergencia()
    {
        $chk = requerirPermiso('crear_consignacion_emergencia');
        if ($chk !== true) return $chk;

        $headModel   = new ConsignacionHeadModel();
        $sellerModel = new SellerModel();
        $session     = session();

        $db     = \Config\Database::connect();
        $seller = $db->table('sellers')
            ->join('users', 'users.seller_id = sellers.id')
            ->where('users.id', $session->get('id'))
            ->select('sellers.id, sellers.seller')
            ->get()->getRow();

        // Con "ver documentos de todos los vendedores" (o sin vendedor ligado) se muestra el selector,
        // con el vendedor logueado preseleccionado.
        $puedeElegir = tienePermiso('ver_documentos_todos_vendedores') || !$seller;

        return view('consignaciones/crear_emergencia', [
            'numero_sugerido' => $headModel->siguienteNumero(),
            'vendedor_id'     => $seller->id     ?? null,
            'vendedor_nombre' => $seller->seller  ?? null,
            'puede_elegir'    => $puedeElegir,
            'vendedores'      => $puedeElegir ? $sellerModel->orderBy('seller', 'ASC')->findAll() : [],
        ]);
    }

    // ─────────────────────────────────────────────
    //  GUARDAR — STOCK DE EMERGENCIA
    // ─────────────────────────────────────────────

    public function guardarEmergencia()
    {
        $chk = requerirPermiso('crear_consignacion_emergencia');
        if ($chk !== true) return $chk;

        $db      = \Config\Database::connect();
        $session = session();
        $userId  = $session->get('id');
        $now     = date('Y-m-d H:i:s');

        $productos = $this->request->getPost('productos') ?? [];

        if (empty($productos)) {
            return redirect()->back()->withInput()
                ->with('error', 'Debe agregar al menos un producto.');
        }

        // Validar que cada producto tenga lotes con suma exacta
        foreach ($productos as $idx => $p) {
            if (empty($p['producto_id']) || empty($p['cantidad'])) continue;

            $cantReq  = (float)$p['cantidad'];
            $lotes    = $p['lotes'] ?? [];

            if (empty($lotes)) {
                return redirect()->back()->withInput()
                    ->with('error', "El producto #" . ($idx + 1) . " no tiene lotes asignados.");
            }

            $cantAsignada = 0;
            foreach ($lotes as $l) {
                $cantAsignada += (float)($l['cantidad'] ?? 0);
            }

            if (abs($cantAsignada - $cantReq) > 0.001) {
                return redirect()->back()->withInput()
                    ->with('error', "Producto #" . ($idx + 1) . ": la suma de lotes ({$cantAsignada}) no coincide con la cantidad requerida ({$cantReq}).");
            }
        }

        $headModel    = new ConsignacionHeadModel();
        $detModel     = new ConsignacionDetalleModel();
        $loteModel    = new ConsignacionLoteModel();
        $detLoteModel = new ConsignacionDetalleLoteModel();

        $fecha = $this->request->getPost('fecha') ?: date('Y-m-d');
        $hora  = $this->request->getPost('hora')  ?: date('H:i');

        $subtotal = 0;
        foreach ($productos as $p) {
            $subtotal += (float)($p['subtotal'] ?? 0);
        }

        $db->transStart();

        $pacienteId = (int)$this->request->getPost('paciente_id') ?: null;
        $nombre     = null;
        if ($pacienteId) {
            $pRow   = (new PacienteModel())->select('nombre')->find($pacienteId);
            $nombre = $pRow ? $pRow->nombre : null;
        }

        $id = $headModel->insert([
            'numero'                => $this->request->getPost('numero'),
            'vendedor_id'           => $this->request->getPost('vendedor_id'),
            'nombre'                => $nombre,
            'paciente_id'           => $pacienteId,
            'concepto'              => $this->request->getPost('concepto'),
            'tipo_nota_id'          => $this->request->getPost('tipo_nota_id') ?: null,
            'fecha'                 => $fecha,
            'hora'                  => $hora,
            'fecha_generacion'      => $now,
            'subtotal'              => $subtotal,
            'doctor_id'             => $this->request->getPost('doctor_id') ?: null,
            'cliente_id'            => $this->request->getPost('cliente_id') ?: null,
            'observaciones'         => $this->request->getPost('observaciones'),
            'estado'                => 'abierta',
            'origen'                => 'emergencia',
            'created_by'            => $userId,
            'lotes_autorizados_por' => $userId,
            'lotes_autorizados_at'  => $now,
            'aprobacion_estado'     => 'aprobada',
            'aprobado_por'          => $userId,
            'aprobado_at'           => $now,
        ]);

        foreach ($productos as $p) {
            if (empty($p['producto_id']) || empty($p['cantidad'])) continue;

            $cant      = (float)$p['cantidad'];
            $precio    = (float)$p['precio_unitario'];
            $detalleId = $detModel->insert([
                'consignacion_id' => $id,
                'producto_id'     => (int)$p['producto_id'],
                'cantidad'        => $cant,
                'precio_unitario' => $precio,
                'subtotal'        => round($cant * $precio, 2),
            ]);

            $lotesArr = [];
            foreach ($p['lotes'] ?? [] as $l) {
                if (!empty($l['nuevo']) && $l['nuevo'] == '1') {
                    $nroLote = trim($l['numero_lote'] ?? '');
                    if ($nroLote === '') continue;
                    $loteId = $loteModel->insert([
                        'producto_id'       => (int)$p['producto_id'],
                        'numero_lote'       => $nroLote,
                        'fecha_vencimiento' => $l['vencimiento'] ?: null,
                        'manufactura'       => $l['manufactura'] ?: null,
                        'activo'            => 1,
                    ]);
                } else {
                    $loteId = (int)($l['lote_id'] ?? 0);
                }
                if (!$loteId) continue;
                $lotesArr[] = ['lote_id' => $loteId, 'cantidad' => (float)$l['cantidad']];
            }

            $detLoteModel->reemplazarPorDetalle($detalleId, $lotesArr);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Error al guardar la nota de emergencia.');
        }

        $numero = $this->request->getPost('numero');
        registrar_bitacora(
            'Crear NE Stock de Emergencia',
            'Consignaciones',
            "Se creó la NE emergencia {$numero}.",
            $userId
        );

        $this->registrarLog($id, 'NE Emergencia creada');

        return redirect()->to('/consignaciones/' . $id)
            ->with('success', 'NE Stock de Emergencia creada correctamente.');
    }

    // ─────────────────────────────────────────────
    //  DETALLE / VIEW
    // ─────────────────────────────────────────────

    public function show(int $id)
    {
        $chk = requerirPermiso('ver_consignaciones');
        if ($chk !== true) return $chk;

        $headModel  = new ConsignacionHeadModel();
        $detModel   = new ConsignacionDetalleModel();
        $cierreModel = new ConsignacionCierreModel();
        $cierreFacturaModel = new ConsignacionCierreFacturaModel();

        $consignacion = $headModel->getConVendedor($id);
        if (!$consignacion) {
            return redirect()->to('/consignaciones')->with('error', 'Nota no encontrada.');
        }

        $detalles = $detModel->getPorConsignacion($id);
        $cierre   = $cierreModel->getPorConsignacion($id);

        $cierreDetalleModel = new ConsignacionCierreDetalleModel();
        $facturasPorDetalle = [];
        $mapCierreDetalle = [];
        $lotesCierrePorDetalle = [];

        if ($cierre) {

            $cierreDetalles = $cierreDetalleModel
                ->where('cierre_id', $cierre->id)
                ->findAll();

            foreach ($cierreDetalles as $cd) {
                $mapCierreDetalle[$cd->detalle_id] = $cd;
            }

            foreach ($detalles as $d) {
                if (isset($mapCierreDetalle[$d->id])) {
                    $cd = $mapCierreDetalle[$d->id];

                    $facturasPorDetalle[$d->id] =
                        $cierreFacturaModel
                        ->select('facturas_head.numero_control')
                        ->join('facturas_head', 'facturas_head.id = consignaciones_cierres_facturas.factura_id', 'left')
                        ->where('consignaciones_cierres_facturas.detalle_id', $cd->id)
                        ->where('consignaciones_cierres_facturas.cierre_id', $cierre->id)
                        ->findAll();
                } else {
                    $facturasPorDetalle[$d->id] = [];
                }
            }

            $lotesCierre = (new ConsignacionCierreLoteModel())->getPorCierre((int)$cierre->id);
            foreach ($lotesCierre as $loteCierre) {
                $detalleId = (int)$loteCierre->detalle_id;
                $tipo      = $loteCierre->tipo;

                if (!isset($lotesCierrePorDetalle[$detalleId])) {
                    $lotesCierrePorDetalle[$detalleId] = [];
                }
                if (!isset($lotesCierrePorDetalle[$detalleId][$tipo])) {
                    $lotesCierrePorDetalle[$detalleId][$tipo] = [];
                }

                $lotesCierrePorDetalle[$detalleId][$tipo][] = $loteCierre;
            }
        } else {
            // 👇 si no hay cierre, todos vacíos
            foreach ($detalles as $d) {
                $facturasPorDetalle[$d->id] = [];
            }
        }

        // Lotes asignados por línea
        $detalleLoteModel = new ConsignacionDetalleLoteModel();
        $lotesPorDetalle  = [];
        foreach ($detalles as $d) {
            $lotesPorDetalle[$d->id] = $detalleLoteModel->getPorDetalle($d->id);
        }

        $logModel = new ConsignacionLogModel();
        $log      = $logModel->where('consignacion_id', $id)->orderBy('created_at', 'ASC')->findAll();

        $notasPedido = (new \App\Models\PedidoHeadModel())->getPorConsignacion($id);

        return view('consignaciones/detalle', [
            'consignacion'          => $consignacion,
            'detalles'              => $detalles,
            'cierre'                => $cierre,
            'facturasPorDetalle'    => $facturasPorDetalle,
            'mapCierreDetalle'      => $mapCierreDetalle,
            'lotesCierrePorDetalle' => $lotesCierrePorDetalle,
            'lotesPorDetalle'       => $lotesPorDetalle,
            'log'                   => $log,
            'notasPedido'           => $notasPedido,
        ]);
    }

    // ─────────────────────────────────────────────
    //  VISTA COMPLETA EN UNA PANTALLA (móvil, sin scroll)
    // ─────────────────────────────────────────────

    public function resumen(int $id)
    {
        $chk = requerirPermiso('ver_consignaciones');
        if ($chk !== true) return $chk;

        $consignacion = (new ConsignacionHeadModel())->getConVendedor($id);
        if (!$consignacion) {
            return redirect()->to('/consignaciones')->with('error', 'Nota no encontrada.');
        }

        $detalles = (new ConsignacionDetalleModel())->getPorConsignacion($id);
        $lotes    = [];
        $loteModel = new ConsignacionDetalleLoteModel();
        foreach ($detalles as $d) {
            $lotes[$d->id] = $loteModel->getPorDetalle($d->id);
        }

        return view('consignaciones/resumen', [
            'consignacion' => $consignacion,
            'detalles'     => $detalles,
            'lotes'        => $lotes,
        ]);
    }

    // ─────────────────────────────────────────────
    //  VISTA IMPRIMIBLE
    // ─────────────────────────────────────────────

    public function imprimir(int $id)
    {
        $chk = requerirPermiso('ver_consignaciones');
        if ($chk !== true) return $chk;

        $session = session();
        $user    = $session->get('id') ? $session->get() : null;

        $headModel = new ConsignacionHeadModel();
        $detModel  = new ConsignacionDetalleModel();

        $consignacion = $headModel->getConVendedor($id);
        if (!$consignacion) {
            return redirect()->to('/consignaciones')->with('error', 'Nota no encontrada.');
        }

        $detalles         = $detModel->getPorConsignacion($id);
        $detalleLoteModel = new ConsignacionDetalleLoteModel();
        $lotesPorDetalle  = [];
        foreach ($detalles as $d) {
            $lotesPorDetalle[$d->id] = $detalleLoteModel->getPorDetalle($d->id);
        }

        return view('consignaciones/print', [
            'consignacion'    => $consignacion,
            'detalles'        => $detalles,
            'lotesPorDetalle' => $lotesPorDetalle,
            'user'            => $user,
        ]);
    }

    // ─────────────────────────────────────────────
    //  FORMULARIO CERRAR
    // ─────────────────────────────────────────────

    public function cerrar(int $id)
    {
        $chk = requerirPermiso('cerrar_consignaciones');
        if ($chk !== true) return $chk;

        $headModel = new ConsignacionHeadModel();
        $detModel  = new ConsignacionDetalleModel();

        $consignacion = $headModel->getConVendedor($id);

        if (!$consignacion || !in_array($consignacion->estado, ['abierta', 'cerrada'], true)) {
            return redirect()->to('/consignaciones/' . $id)
                ->with('error', 'Esta nota no puede cerrarse.');
        }

        $esReprocesar   = ($consignacion->estado === 'cerrada');
        $valoresPrevios = [];

        if ($esReprocesar) {
            $db              = \Config\Database::connect();
            $cierreModel     = new ConsignacionCierreModel();
            $cierreDetModel  = new ConsignacionCierreDetalleModel();
            $cierreLoteModel = new ConsignacionCierreLoteModel();

            $cierreExistente = $cierreModel->getPorConsignacion($id);

            if (!$cierreExistente) {
                return redirect()->to('/consignaciones/' . $id)
                    ->with('error', 'No se encontró un cierre previo para reprocesar.');
            }

            if (!empty($cierreExistente->nueva_consignacion_id)) {
                return redirect()->to('/consignaciones/' . $id)
                    ->with('error', 'Esta nota generó una nota de traslado al cerrarse; no se puede reprocesar automáticamente.');
            }

            $ccdRows = $cierreDetModel->where('cierre_id', $cierreExistente->id)->findAll();

            foreach ($ccdRows as $ccd) {
                $facs = $db->table('consignaciones_cierres_facturas cf')
                    ->select('cf.factura_id, fh.numero_control')
                    ->join('facturas_head fh', 'fh.id = cf.factura_id', 'left')
                    ->where('cf.detalle_id', $ccd->id)
                    ->where('cf.cierre_id', $cierreExistente->id)
                    ->get()
                    ->getResult();

                $facturasArr = [];
                foreach ($facs as $f) {
                    $facturasArr[] = ['id' => $f->factura_id, 'texto' => '#' . substr((string)$f->numero_control, -6)];
                }

                $lotesFact = $cierreLoteModel->where('cierre_id', $cierreExistente->id)
                    ->where('detalle_id', $ccd->detalle_id)
                    ->where('tipo', 'facturado')
                    ->findAll();
                $lotesStock = $cierreLoteModel->where('cierre_id', $cierreExistente->id)
                    ->where('detalle_id', $ccd->detalle_id)
                    ->where('tipo', 'stock_vendedor')
                    ->findAll();

                $lotesFactArr = [];
                foreach ($lotesFact as $lf) $lotesFactArr[$lf->lote_id] = (float)$lf->cantidad;
                $lotesStockArr = [];
                foreach ($lotesStock as $ls) $lotesStockArr[$ls->lote_id] = (float)$ls->cantidad;

                $valoresPrevios[$ccd->detalle_id] = [
                    'cantidad_facturada'         => (float)$ccd->cantidad_facturada,
                    'cantidad_devuelta'          => (float)$ccd->cantidad_devuelta,
                    'cantidad_stock_vendedor'    => (float)$ccd->cantidad_stock_vendedor,
                    'cantidad_facturada_externa' => (float)$ccd->cantidad_facturada_externa,
                    'doc_devolucion'             => $ccd->doc_devolucion,
                    'fecha_devolucion'           => $ccd->fecha_devolucion,
                    'comentario_devolucion'      => $ccd->comentario_devolucion,
                    'foto_devolucion'            => $ccd->foto_devolucion,
                    'doc_factura_externa'        => $ccd->doc_factura_externa,
                    'lote_factura_externa'       => $ccd->lote_factura_externa,
                    'fecha_factura_externa'      => $ccd->fecha_factura_externa,
                    'comentario_factura_externa' => $ccd->comentario_factura_externa,
                    'foto_factura_externa'       => $ccd->foto_factura_externa,
                    'facturas'                   => $facturasArr,
                    'lotes_facturados'           => $lotesFactArr,
                    'lotes_stock'                => $lotesStockArr,
                ];
            }
        }

        $detalles = $detModel->getPorConsignacion($id);

        $detalleLoteModel = new ConsignacionDetalleLoteModel();
        $lotesPorDetalle  = [];
        foreach ($detalles as $d) {
            $lotesPorDetalle[$d->id] = $detalleLoteModel->getPorDetalle($d->id);
        }

        // Sugerencias de factura: NPs asociadas que ya tienen factura emitida
        $db = \Config\Database::connect();
        $rows = $db->query(
            "SELECT ph.id AS np_id, ph.numero AS np_numero, ph.factura_id,
                    ph.consignacion_id AS ph_consignacion_id,
                    ph.consignacion_ids AS ph_consignacion_ids,
                    fh.numero_control AS factura_numero,
                    fh.fecha_emision, fh.total_pagar,
                    SUBSTRING_INDEX(fh.numero_control, '-', -1) AS correlativo,
                    c.nombre AS cliente_nombre,
                    pd.producto_id, pd.cantidad AS np_cantidad
             FROM pedidos_head ph
             INNER JOIN facturas_head fh ON fh.id = ph.factura_id
             INNER JOIN pedidos_detalles pd ON pd.pedido_id = ph.id
             LEFT JOIN clientes c ON c.id = fh.receptor_id
             WHERE ph.anulada = 0
               AND ph.factura_id IS NOT NULL
               AND (ph.consignacion_id = ?
                    OR (ph.consignacion_ids IS NOT NULL
                        AND JSON_CONTAINS(ph.consignacion_ids, JSON_QUOTE(?))))",
            [$id, (string)$id]
        )->getResultObject();

        $sugerenciasPorProducto = [];
        foreach ($rows as $row) {
            $pid  = $row->producto_id;
            $fid  = $row->factura_id;

            // Si la NP de esta factura está vinculada a más de una NE y ese mismo
            // producto también existe en otra de esas NE, hay que confirmar que
            // el lote que la NP realmente consumió salió de ESTA NE antes de
            // sugerir la factura aquí (mismo criterio FIFO — por número de NE y
            // de lote — que usa la vista imprimible de la NP). Sin esto, una
            // factura de una NP que abarca varias NE se sugería en todas por
            // igual aunque el producto en concreto viniera de otra distinta.
            $neIds = [];
            if ($row->ph_consignacion_id) $neIds[] = (int)$row->ph_consignacion_id;
            if ($row->ph_consignacion_ids) {
                $decoded = json_decode($row->ph_consignacion_ids, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $nid) {
                        $nid = (int)$nid;
                        if ($nid && !in_array($nid, $neIds, true)) $neIds[] = $nid;
                    }
                }
            }

            if (!$this->_neAportoProductoANp((int)$id, (int)$row->np_id, (int)$pid, $neIds)) {
                continue;
            }

            $corr = substr($row->correlativo, -6);
            $text = "#{$corr}";
            if (!empty($row->cliente_nombre)) $text .= ' · ' . $row->cliente_nombre;
            $text .= ' · ' . date('d/m/Y', strtotime($row->fecha_emision));
            $text .= ' · $' . number_format($row->total_pagar, 2);
            if (!isset($sugerenciasPorProducto[$pid][$fid])) {
                $sugerenciasPorProducto[$pid][$fid] = [
                    'factura_id'     => $row->factura_id,
                    'factura_texto'  => $text,
                    'np_numero'      => $row->np_numero,
                    'np_id'          => $row->np_id,
                    'np_cantidad'    => (float)$row->np_cantidad,
                ];
            }
        }
        foreach ($sugerenciasPorProducto as &$arr) {
            $arr = array_values($arr);
        }
        unset($arr);

        return view('consignaciones/cerrar', [
            'aprobada'               => ($consignacion->aprobacion_estado ?? '') === 'aprobada',
            'consignacion'           => $consignacion,
            'detalles'               => $detalles,
            'lotesPorDetalle'        => $lotesPorDetalle,
            'sugerenciasPorProducto' => $sugerenciasPorProducto,
            'esReprocesar'           => $esReprocesar,
            'valoresPrevios'         => $valoresPrevios,
        ]);
    }

    /**
     * Determina si $consignacionId realmente aportó el lote consumido por
     * $pedidoId para $productoId, cuando esa NP está vinculada a más de una
     * NE ($neIds). Reparte la cantidad que la NP pide de ese producto entre
     * los lotes de las NE candidatas en el mismo orden FIFO (por número de
     * NE y luego de lote) que usa PedidosController::imprimir(), y verifica
     * si $consignacionId quedó dentro de lo consumido.
     */
    private function _neAportoProductoANp(int $consignacionId, int $pedidoId, int $productoId, array $neIds): bool
    {
        if (count(array_unique($neIds)) < 2) {
            return true; // sin ambigüedad: la NP solo está vinculada a esta NE
        }

        foreach ($this->_consumoLotesNPPorProducto($pedidoId, $productoId, $neIds) as $c) {
            if ($c['ne_id'] === $consignacionId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Simula el consumo FIFO (por NE y luego por lote) de los lotes de
     * $productoId entre TODAS las Notas de Pedido activas que compiten por
     * esas mismas NE ($neIds), en el orden en que se crearon (pedido_id
     * ascendente — la NP más antigua tiene primera opción sobre el lote
     * compartido). Devuelve, para $pedidoId en particular, exactamente qué
     * le tocó a ESA NP: una lista de {ne_id, ne_numero, numero_lote,
     * fecha_vencimiento, cantidad}, ya restando lo que las NP anteriores ya
     * se llevaron de esos mismos lotes.
     *
     * Esto es lo que _neAportoProductoANp() necesitaba y no hacía: antes
     * cada NP se resolvía sola, contra la cantidad COMPLETA del lote, sin
     * enterarse de que otra NP anterior ya había consumido ese mismo lote —
     * por eso dos NP distintas podían quedar atribuidas a la misma NE para
     * el mismo producto, superando su cantidad real.
     */
    public function _consumoLotesNPPorProducto(int $pedidoId, int $productoId, array $neIds): array
    {
        $neIds = array_values(array_unique($neIds));
        if (empty($neIds)) {
            return [];
        }

        $db     = \Config\Database::connect();
        $inList = implode(',', $neIds);

        $lotesFilas = $db->query("
            SELECT ch.id AS ne_id, ch.numero AS ne_numero, cl.id AS lote_id,
                   cl.numero_lote, cl.fecha_vencimiento, SUM(cdl.cantidad) AS cantidad
            FROM consignaciones_detalles cd
            INNER JOIN consignaciones_head ch          ON ch.id = cd.consignacion_id
            INNER JOIN consignacion_detalle_lotes cdl ON cdl.detalle_id = cd.id
            INNER JOIN consignacion_lotes cl          ON cl.id = cdl.lote_id
            WHERE cd.consignacion_id IN ({$inList}) AND cd.producto_id = ?
            GROUP BY ch.id, cl.id
            ORDER BY ch.numero ASC, cl.numero_lote ASC
        ", [$productoId])->getResult();

        if (empty($lotesFilas)) {
            return [];
        }

        // Todas las NP activas (no anuladas) que piden este producto y están
        // vinculadas a alguna de estas NE, en el orden en que se crearon.
        $orConds = [];
        $binds   = [];
        foreach ($neIds as $nid) {
            $orConds[] = 'ph.consignacion_id = ?';
            $binds[]   = $nid;
        }
        foreach ($neIds as $nid) {
            $orConds[] = "(ph.consignacion_ids IS NOT NULL AND JSON_CONTAINS(ph.consignacion_ids, JSON_QUOTE(?)))";
            $binds[]   = (string)$nid;
        }

        $pedidosFilas = $db->query("
            SELECT ph.id AS pedido_id, ph.consignacion_id, ph.consignacion_ids,
                   (SELECT COALESCE(SUM(pd.cantidad), 0) FROM pedidos_detalles pd
                    WHERE pd.pedido_id = ph.id AND pd.producto_id = ?) AS cantidad,
                   (SELECT pd.consignacion_id FROM pedidos_detalles pd
                    WHERE pd.pedido_id = ph.id AND pd.producto_id = ? AND pd.consignacion_id IS NOT NULL
                    LIMIT 1) AS linea_fijada
            FROM pedidos_head ph
            WHERE ph.anulada = 0 AND (" . implode(' OR ', $orConds) . ")
            ORDER BY ph.id ASC
        ", array_merge([$productoId, $productoId], $binds))->getResult();

        $ledger = [];
        foreach ($lotesFilas as $lf) {
            $ledger[] = [
                'ne_id'             => (int)$lf->ne_id,
                'ne_numero'         => $lf->ne_numero,
                'numero_lote'       => $lf->numero_lote,
                'fecha_vencimiento' => $lf->fecha_vencimiento,
                'disponible'        => (float)$lf->cantidad,
            ];
        }

        $consumoDelPedido = [];

        foreach ($pedidosFilas as $pf) {
            $restante = (float)$pf->cantidad;
            if ($restante <= 0.0001) continue;

            $esElPedido = ((int)$pf->pedido_id === $pedidoId);

            // Línea con NE fijada explícitamente (desde la herramienta de
            // corregir vinculación): se descuenta directo de esa NE en
            // particular, sin pasar por el reparto FIFO genérico de abajo —
            // es una decisión manual del admin, no algo para recalcular.
            if ($pf->linea_fijada !== null) {
                $fijadoA = (int)$pf->linea_fijada;

                foreach ($ledger as &$l) {
                    if ($restante <= 0.0001) break;
                    if ($l['ne_id'] !== $fijadoA) continue;
                    if ($l['disponible'] <= 0.0001) continue;

                    $consumo          = min($l['disponible'], $restante);
                    $l['disponible'] -= $consumo;
                    $restante        -= $consumo;

                    if ($esElPedido && $consumo > 0.0001) {
                        $consumoDelPedido[] = [
                            'ne_id'             => $l['ne_id'],
                            'ne_numero'         => $l['ne_numero'],
                            'numero_lote'       => $l['numero_lote'],
                            'fecha_vencimiento' => $l['fecha_vencimiento'],
                            'cantidad'          => $consumo,
                        ];
                    }
                }
                unset($l);
                continue;
            }

            // Cada NP solo puede tomar de las NE a las que ELLA MISMA está
            // vinculada — no de todo el conjunto combinado que se le pasó a
            // esta función para resolver $pedidoId. Sin este filtro, una NP
            // vinculada solo a NE-156 podía "robarle" por error un lote de
            // NE-140 simplemente por venir primero en el orden del ledger.
            $neIdsPropios = [];
            if ($pf->consignacion_id) $neIdsPropios[] = (int)$pf->consignacion_id;
            if ($pf->consignacion_ids) {
                $decoded = json_decode($pf->consignacion_ids, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $nid) {
                        $nid = (int)$nid;
                        if ($nid && !in_array($nid, $neIdsPropios, true)) $neIdsPropios[] = $nid;
                    }
                }
            }

            foreach ($ledger as &$l) {
                if ($restante <= 0.0001) break;
                if ($l['disponible'] <= 0.0001) continue;
                if (!in_array($l['ne_id'], $neIdsPropios, true)) continue;

                $consumo          = min($l['disponible'], $restante);
                $l['disponible'] -= $consumo;
                $restante        -= $consumo;

                if ($esElPedido && $consumo > 0.0001) {
                    $consumoDelPedido[] = [
                        'ne_id'             => $l['ne_id'],
                        'ne_numero'         => $l['ne_numero'],
                        'numero_lote'       => $l['numero_lote'],
                        'fecha_vencimiento' => $l['fecha_vencimiento'],
                        'cantidad'          => $consumo,
                    ];
                }
            }
            unset($l);
        }

        return $consumoDelPedido;
    }

    // ─────────────────────────────────────────────
    //  PROCESAR CIERRE
    // ─────────────────────────────────────────────

    public function procesarCierre(int $id)
    {
        $chk = requerirPermiso('cerrar_consignaciones');
        if ($chk !== true) return $chk;

        $db      = \Config\Database::connect();
        $session = session();

        $headModel         = new ConsignacionHeadModel();
        $detModel          = new ConsignacionDetalleModel();
        $cierreModel       = new ConsignacionCierreModel();
        $cierreDetModel    = new ConsignacionCierreDetalleModel();
        $cierreFactModel   = new ConsignacionCierreFacturaModel();
        $cierreLoteModel   = new ConsignacionCierreLoteModel();

        $consignacion = $headModel->find($id);
        if (!$consignacion || !in_array($consignacion->estado, ['abierta', 'cerrada'], true)) {
            return redirect()->to('/consignaciones/' . $id)
                ->with('error', 'Esta nota no puede cerrarse.');
        }

        $esReprocesar    = ($consignacion->estado === 'cerrada');
        $cierreExistente = null;

        if ($esReprocesar) {
            $cierreExistente = $cierreModel->getPorConsignacion($id);

            if (!$cierreExistente) {
                return redirect()->to('/consignaciones/' . $id)
                    ->with('error', 'No se encontró un cierre previo para reprocesar.');
            }

            if (!empty($cierreExistente->nueva_consignacion_id)) {
                return redirect()->to('/consignaciones/' . $id)
                    ->with('error', 'Esta nota generó una nota de traslado al cerrarse; no se puede reprocesar automáticamente.');
            }
        }

        $detalles    = $detModel->getPorConsignacion($id);
        $lineas      = $this->request->getPost('lineas') ?? [];
        $obsGenerales = $this->request->getPost('observaciones_cierre');
        $distribucionesLotes = [];

        foreach ($detalles as $det) {
            $lin = $lineas[$det->id] ?? [];

            $cantFact  = (float)($lin['cantidad_facturada'] ?? 0);
            $cantDev   = (float)($lin['cantidad_devuelta'] ?? 0);
            $cantStock = (float)($lin['cantidad_stock_vendedor'] ?? 0);
            $cantExt   = (float)($lin['cantidad_facturada_externa'] ?? 0);

            if ($cantFact < 0 || $cantDev < 0 || $cantStock < 0 || $cantExt < 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'No se permiten cantidades negativas en el producto ' . $det->producto_nombre . '.');
            }

            foreach (['facturada' => $cantFact, 'devuelta' => $cantDev, 'en stock del vendedor' => $cantStock, 'facturada en empresa externa' => $cantExt] as $etiquetaCant => $valorCant) {
                if (abs($valorCant - round($valorCant)) > 0.0001) {
                    return redirect()->back()->withInput()
                        ->with('error', 'La cantidad ' . $etiquetaCant . ' del producto ' . $det->producto_nombre . ' debe ser un número entero.');
                }
            }

            if ($esReprocesar && $cantStock > 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'Al reprocesar un cierre no se puede dejar cantidad en stock del vendedor (' . $det->producto_nombre . '): esa función solo está disponible en el cierre original, porque genera una nota de traslado nueva.');
            }

            $suma = $cantFact + $cantDev + $cantStock + $cantExt;

            if (abs($suma - (float)$det->cantidad) > 0.01) {
                return redirect()->back()->withInput()
                    ->with('error', 'La distribución del producto ' . $det->producto_nombre . ' no coincide con la cantidad original.');
            }
        }

        foreach ($detalles as $det) {
            $lin = $lineas[$det->id] ?? [];

            $cantFact  = (float)($lin['cantidad_facturada'] ?? 0);
            $cantStock = (float)($lin['cantidad_stock_vendedor'] ?? 0);
            $lotesOriginales = (new ConsignacionDetalleLoteModel())->getPorDetalle($det->id);

            $distFacturado = $this->resolverDistribucionLotesCierre($det, $lin, 'lotes_facturados', $cantFact, $lotesOriginales, 'facturada');
            if (!$distFacturado['success']) {
                return redirect()->back()->withInput()->with('error', $distFacturado['message']);
            }

            $distStock = $this->resolverDistribucionLotesCierre($det, $lin, 'lotes_stock', $cantStock, $lotesOriginales, 'en stock del vendedor');
            if (!$distStock['success']) {
                return redirect()->back()->withInput()->with('error', $distStock['message']);
            }

            $consumoLotes = $this->validarConsumoLotesCierre($lotesOriginales, $distFacturado['lotes'], $distStock['lotes'], $det->producto_nombre);
            if (!$consumoLotes['success']) {
                return redirect()->back()->withInput()->with('error', $consumoLotes['message']);
            }

            $distribucionesLotes[$det->id] = [
                'facturado'      => $distFacturado['lotes'],
                'stock_vendedor' => $distStock['lotes'],
            ];
        }

        // Respaldo en texto del cierre anterior (antes de tocar nada), para
        // dejarlo en el historial de observaciones de la nota, y nombres de
        // fotos ya subidas, para conservarlas si no se sube una nueva ahora.
        $dumpCierreAnterior    = null;
        $fotosViejasPorDetalle = [];

        if ($esReprocesar) {
            $ccdViejos  = $cierreDetModel->where('cierre_id', $cierreExistente->id)->findAll();
            $lineasDump = [];

            foreach ($ccdViejos as $ccdv) {
                $detRef = null;
                foreach ($detalles as $d) {
                    if ((int)$d->id === (int)$ccdv->detalle_id) {
                        $detRef = $d;
                        break;
                    }
                }
                $nombreProducto = $detRef
                    ? trim(($detRef->producto_codigo ? '[' . $detRef->producto_codigo . '] ' : '') . $detRef->producto_nombre)
                    : ('Detalle #' . $ccdv->detalle_id);

                $facsViejas = $db->table('consignaciones_cierres_facturas cf')
                    ->select('fh.numero_control')
                    ->join('facturas_head fh', 'fh.id = cf.factura_id', 'left')
                    ->where('cf.detalle_id', $ccdv->id)
                    ->where('cf.cierre_id', $cierreExistente->id)
                    ->get()
                    ->getResult();
                $facturasTextoViejo = [];
                foreach ($facsViejas as $fv) {
                    if (!empty($fv->numero_control)) $facturasTextoViejo[] = '#' . substr((string)$fv->numero_control, -6);
                }

                $partesViejas = [];
                if ((float)$ccdv->cantidad_facturada > 0) {
                    $partesViejas[] = 'Facturado ' . number_format((float)$ccdv->cantidad_facturada, 2)
                        . (!empty($facturasTextoViejo) ? ' (' . implode(', ', $facturasTextoViejo) . ')' : ' (sin factura seleccionada)');
                }
                if ((float)$ccdv->cantidad_devuelta > 0) {
                    $detDev = [];
                    if ($ccdv->fecha_devolucion) $detDev[] = 'fecha: ' . date('d/m/Y', strtotime($ccdv->fecha_devolucion));
                    if (!empty($ccdv->doc_devolucion)) $detDev[] = 'doc: ' . $ccdv->doc_devolucion;
                    if (!empty($ccdv->foto_devolucion)) $detDev[] = 'foto: ' . $ccdv->foto_devolucion;
                    $partesViejas[] = 'Devuelto ' . number_format((float)$ccdv->cantidad_devuelta, 2)
                        . (!empty($detDev) ? ' (' . implode(', ', $detDev) . ')' : '');
                }
                if ((float)$ccdv->cantidad_stock_vendedor > 0) {
                    $partesViejas[] = 'En stock del vendedor ' . number_format((float)$ccdv->cantidad_stock_vendedor, 2);
                }
                if ((float)$ccdv->cantidad_facturada_externa > 0) {
                    $detExt = [];
                    if (!empty($ccdv->doc_factura_externa)) $detExt[] = 'doc: ' . $ccdv->doc_factura_externa;
                    if (!empty($ccdv->lote_factura_externa)) $detExt[] = 'lote: ' . $ccdv->lote_factura_externa;
                    if ($ccdv->fecha_factura_externa) $detExt[] = 'fecha: ' . date('d/m/Y', strtotime($ccdv->fecha_factura_externa));
                    if (!empty($ccdv->foto_factura_externa)) $detExt[] = 'foto: ' . $ccdv->foto_factura_externa;
                    $partesViejas[] = 'Facturado en empresa externa ' . number_format((float)$ccdv->cantidad_facturada_externa, 2)
                        . (!empty($detExt) ? ' (' . implode(', ', $detExt) . ')' : '');
                }

                $lineasDump[] = $nombreProducto . ': ' . (!empty($partesViejas) ? implode('; ', $partesViejas) : 'sin movimiento');

                $fotosViejasPorDetalle[(int)$ccdv->detalle_id] = [
                    'devolucion' => $ccdv->foto_devolucion,
                    'externa'    => $ccdv->foto_factura_externa,
                ];
            }

            $dumpCierreAnterior = 'Observaciones del cierre anterior: '
                . ($cierreExistente->observaciones ?: '(sin observaciones)') . "\n"
                . implode(' | ', $lineasDump);
        }

        $db->transStart();

        $nuevoId = null;

        if ($esReprocesar) {
            $this->registrarLog($id, 'Cierre reprocesado (respaldo del cierre anterior)', $dumpCierreAnterior);

            $db->table('consignaciones_cierres_detalles')->where('cierre_id', $cierreExistente->id)->delete();
            $db->table('consignaciones_cierres_facturas')->where('cierre_id', $cierreExistente->id)->delete();
            $db->table('consignaciones_cierres_lotes')->where('cierre_id', $cierreExistente->id)->delete();
        }

        $hayStockVendedor = false;
        foreach ($lineas as $lin) {
            if ((float)($lin['cantidad_stock_vendedor'] ?? 0) > 0) {
                $hayStockVendedor = true;
                break;
            }
        }

        // Si hay stock que queda con el vendedor → crear nueva nota (nunca
        // aplica al reprocesar: ya se bloqueó cantidad_stock_vendedor > 0 arriba)
        if ($hayStockVendedor && !$esReprocesar) {
            $nuevoNumero = $headModel->siguienteNumero();
            $nuevoSubtotal = 0;

            foreach ($detalles as $det) {
                $lin = $lineas[$det->id] ?? [];
                $cantStock = (float)($lin['cantidad_stock_vendedor'] ?? 0);
                if ($cantStock > 0) {
                    $nuevoSubtotal += $cantStock * $det->precio_unitario;
                }
            }

            $nuevoId = $headModel->insert([
                'numero'           => $nuevoNumero,
                'vendedor_id'      => $consignacion->vendedor_id,
                'nombre'           => $consignacion->nombre,
                'concepto'         => 'Traslado desde ' . $consignacion->numero,
                'fecha'            => date('Y-m-d'),
                'hora'             => date('H:i'),
                'fecha_generacion' => date('Y-m-d H:i:s'),
                'subtotal'         => round($nuevoSubtotal, 2),
                'estado'           => 'abierta',
                'created_by'       => $session->get('id'),
            ]);

            foreach ($detalles as $det) {
                $lin = $lineas[$det->id] ?? [];
                $cantStock = (float)($lin['cantidad_stock_vendedor'] ?? 0);
                if ($cantStock > 0) {
                    $nuevoDetalleId = $detModel->insert([
                        'consignacion_id' => $nuevoId,
                        'producto_id'     => $det->producto_id,
                        'cantidad'        => $cantStock,
                        'precio_unitario' => $det->precio_unitario,
                        'subtotal'        => round($cantStock * $det->precio_unitario, 2),
                    ]);

                    $lotesOriginales = (new ConsignacionDetalleLoteModel())->getPorDetalle($det->id);
                    $lotesParaNuevo  = [];

                    if (!empty($lotesOriginales)) {

                        // Caso 1: traslado completo del producto
                        if (abs($cantStock - (float)$det->cantidad) < 0.001) {
                            foreach ($lotesOriginales as $l) {
                                $lotesParaNuevo[] = [
                                    'lote_id'  => $l->lote_id,
                                    'cantidad' => (float)$l->cantidad,
                                ];
                            }
                        }

                        // Caso 2: solo tenía un lote, traslado parcial automático
                        elseif (count($lotesOriginales) === 1) {
                            $lotesParaNuevo[] = [
                                'lote_id'  => $lotesOriginales[0]->lote_id,
                                'cantidad' => $cantStock,
                            ];
                        }

                        // Caso 3: varios lotes y traslado parcial: usar selección del usuario
                        else {
                            $lotesPost = $lin['lotes_stock'] ?? [];
                            $totalLotesPost = 0;

                            $lotesPermitidos = [];
                            foreach ($lotesOriginales as $lo) {
                                $lotesPermitidos[(int)$lo->lote_id] = (float)$lo->cantidad;
                            }

                            foreach ($lotesPost as $loteId => $cantidadLote) {
                                $loteId = (int)$loteId;
                                $cantidadLote = (float)$cantidadLote;

                                if (!isset($lotesPermitidos[$loteId])) {
                                    $db->transRollback();
                                    return redirect()->back()->withInput()
                                        ->with('error', 'Se recibió un lote inválido para el producto ' . $det->producto_nombre . '.');
                                }

                                if ($cantidadLote - $lotesPermitidos[$loteId] > 0.001) {
                                    $db->transRollback();
                                    return redirect()->back()->withInput()
                                        ->with('error', 'La cantidad del lote supera la cantidad original en el producto ' . $det->producto_nombre . '.');
                                }

                                if ($cantidadLote <= 0) {
                                    continue;
                                }

                                $totalLotesPost += $cantidadLote;

                                $lotesParaNuevo[] = [
                                    'lote_id'  => (int)$loteId,
                                    'cantidad' => $cantidadLote,
                                ];
                            }

                            if (abs($totalLotesPost - $cantStock) > 0.001) {
                                $db->transRollback();
                                return redirect()->back()
                                    ->withInput()
                                    ->with('error', 'La distribución de lotes no coincide con el stock vendedor del producto ' . $det->producto_nombre . '.');
                            }
                        }

                        if (!empty($lotesParaNuevo)) {
                            (new ConsignacionDetalleLoteModel())->reemplazarPorDetalle($nuevoDetalleId, $lotesParaNuevo);
                        }
                    }
                }
            }
        }

        // Crear registro de cierre (o reutilizar el existente al reprocesar,
        // que ya quedó limpio de sus líneas/facturas/lotes viejos arriba)
        if ($esReprocesar) {
            $cierreId = $cierreExistente->id;
            $cierreModel->update($cierreId, [
                'observaciones' => $obsGenerales,
                'created_by'    => $session->get('id'),
            ]);
        } else {
            $cierreId = $cierreModel->insert([
                'consignacion_id'       => $id,
                'nueva_consignacion_id' => $nuevoId,
                'observaciones'         => $obsGenerales,
                'created_by'            => $session->get('id'),
            ]);
        }

        // Manejar fotos devolucion
        $fotos = $this->request->getFiles();

        // Números de control de todas las facturas seleccionadas en el
        // formulario, para poder describirlas por nombre en el log del cierre.
        $facturaIdsUsadas = [];
        foreach ($lineas as $lin) {
            foreach (($lin['facturas'] ?? []) as $fid) {
                if (!empty($fid)) $facturaIdsUsadas[] = (int)$fid;
            }
        }
        $numerosControlPorFactura = [];
        if (!empty($facturaIdsUsadas)) {
            $facturasInfo = $db->table('facturas_head')
                ->select('id, numero_control')
                ->whereIn('id', array_unique($facturaIdsUsadas))
                ->get()
                ->getResult();
            foreach ($facturasInfo as $f) {
                $numerosControlPorFactura[$f->id] = substr($f->numero_control, -6);
            }
        }

        $resumenLineas = [];

        foreach ($detalles as $det) {
            $lin = $lineas[$det->id] ?? [];

            $cantFact  = (float)($lin['cantidad_facturada']     ?? 0);
            $cantDev   = (float)($lin['cantidad_devuelta']       ?? 0);
            $cantStock = (float)($lin['cantidad_stock_vendedor'] ?? 0);
            $cantExt   = (float)($lin['cantidad_facturada_externa'] ?? 0);

            $rutaDevoluciones = FCPATH . 'upload/devoluciones/';
            if (!is_dir($rutaDevoluciones)) {
                mkdir($rutaDevoluciones, 0755, true);
            }

            $fotoNombre = null;
            $fileKey    = 'foto_' . $det->id;

            if (isset($fotos[$fileKey]) && $fotos[$fileKey]->isValid() && !$fotos[$fileKey]->hasMoved()) {
                // Debe guardarse dentro de public/ (FCPATH), no de writable/ (WRITEPATH):
                // la vista de detalle la muestra con base_url('upload/devoluciones/...'),
                // que solo resuelve a archivos públicamente accesibles. Guardarla en
                // WRITEPATH la dejaba fuera del webroot y la imagen salía rota.
                $fotoNombre = $this->_guardarFotoWebp($fotos[$fileKey], $rutaDevoluciones);
            } elseif ($esReprocesar) {
                // No se subió una foto nueva: conservar la que ya estaba guardada.
                $fotoNombre = $fotosViejasPorDetalle[$det->id]['devolucion'] ?? null;
            }

            // Foto del documento de facturación en la empresa externa (mismo
            // manejo que la de devolución, carpeta compartida).
            $fotoExternaNombre = null;
            $fileKeyExterna    = 'foto_externa_' . $det->id;

            if (isset($fotos[$fileKeyExterna]) && $fotos[$fileKeyExterna]->isValid() && !$fotos[$fileKeyExterna]->hasMoved()) {
                $fotoExternaNombre = $this->_guardarFotoWebp($fotos[$fileKeyExterna], $rutaDevoluciones);
            } elseif ($esReprocesar) {
                $fotoExternaNombre = $fotosViejasPorDetalle[$det->id]['externa'] ?? null;
            }

            $fechaDevolucion = null;
            if ($cantDev > 0 && !empty($lin['fecha_devolucion'])) {
                $fechaDevolucion = $lin['fecha_devolucion'];
            }

            $fechaFacturaExterna = null;
            if ($cantExt > 0 && !empty($lin['fecha_factura_externa'])) {
                $fechaFacturaExterna = $lin['fecha_factura_externa'];
            }

            $cierreDetId = $cierreDetModel->insert([
                'cierre_id'                   => $cierreId,
                'detalle_id'                  => $det->id,
                'producto_id'                 => $det->producto_id,
                'cantidad_facturada'          => $cantFact,
                'cantidad_devuelta'           => $cantDev,
                'cantidad_stock_vendedor'     => $cantStock,
                'fecha_devolucion'            => $fechaDevolucion,
                'doc_devolucion'              => $lin['doc_devolucion'] ?? null,
                'foto_devolucion'             => $fotoNombre,
                'comentario_devolucion'       => $lin['comentario_devolucion'] ?? null,
                'cantidad_facturada_externa'  => $cantExt,
                'doc_factura_externa'         => $lin['doc_factura_externa'] ?? null,
                'lote_factura_externa'        => $lin['lote_factura_externa'] ?? null,
                'fecha_factura_externa'       => $fechaFacturaExterna,
                'foto_factura_externa'        => $fotoExternaNombre,
                'comentario_factura_externa'  => $lin['comentario_factura_externa'] ?? null,
            ]);

            // Facturas asociadas a esta línea
            $cierreLoteModel->registrarDistribucion(
                $cierreId,
                $cierreDetId,
                $det->id,
                $det->producto_id,
                'facturado',
                $distribucionesLotes[$det->id]['facturado'] ?? []
            );

            $cierreLoteModel->registrarDistribucion(
                $cierreId,
                $cierreDetId,
                $det->id,
                $det->producto_id,
                'stock_vendedor',
                $distribucionesLotes[$det->id]['stock_vendedor'] ?? []
            );

            $facturasLinea = $lin['facturas'] ?? [];
            $facturasTexto = [];
            foreach ($facturasLinea as $facturaId) {
                if (!empty($facturaId)) {
                    $cierreFactModel->insert([
                        'cierre_id'  => $cierreId,
                        'detalle_id' => $cierreDetId,
                        'factura_id' => (int)$facturaId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    if (isset($numerosControlPorFactura[(int)$facturaId])) {
                        $facturasTexto[] = '#' . $numerosControlPorFactura[(int)$facturaId];
                    }
                }
            }

            // Resumen legible de cómo quedó distribuida esta línea, para el log.
            $partes = [];
            if ($cantFact > 0) {
                $partes[] = 'Facturado ' . number_format($cantFact, 2)
                    . (!empty($facturasTexto) ? ' (' . implode(', ', $facturasTexto) . ')' : ' (sin factura seleccionada)');
            }
            if ($cantDev > 0) {
                $detalleDevolucion = [];
                if ($fechaDevolucion) $detalleDevolucion[] = 'fecha: ' . date('d/m/Y', strtotime($fechaDevolucion));
                if (!empty($lin['doc_devolucion'])) $detalleDevolucion[] = 'doc: ' . $lin['doc_devolucion'];
                $partes[] = 'Devuelto ' . number_format($cantDev, 2)
                    . (!empty($detalleDevolucion) ? ' (' . implode(', ', $detalleDevolucion) . ')' : '');
            }
            if ($cantStock > 0) {
                $partes[] = 'En stock del vendedor ' . number_format($cantStock, 2);
            }
            if ($cantExt > 0) {
                $detalleExterna = [];
                if (!empty($lin['doc_factura_externa']))  $detalleExterna[] = 'doc: ' . $lin['doc_factura_externa'];
                if (!empty($lin['lote_factura_externa'])) $detalleExterna[] = 'lote: ' . $lin['lote_factura_externa'];
                if ($fechaFacturaExterna) $detalleExterna[] = 'fecha: ' . date('d/m/Y', strtotime($fechaFacturaExterna));
                $partes[] = 'Facturado en empresa externa ' . number_format($cantExt, 2)
                    . (!empty($detalleExterna) ? ' (' . implode(', ', $detalleExterna) . ')' : '');
            }

            $productoLabel = trim(($det->producto_codigo ? '[' . $det->producto_codigo . '] ' : '') . $det->producto_nombre);
            $resumenLineas[] = $productoLabel . ': ' . (!empty($partes) ? implode('; ', $partes) : 'sin movimiento');
        }

        // Marcar nota original como cerrada
        $headModel->update($id, ['estado' => 'cerrada']);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()
                ->with('error', 'Error al procesar el cierre.');
        }

        registrar_bitacora(
            $esReprocesar ? 'Reprocesar cierre de nota de envío' : 'Cerrar nota de envío',
            'Consignaciones',
            ($esReprocesar ? 'Se reprocesó el cierre de la nota ' : 'Se cerró la nota ')
                . $consignacion->numero . ($nuevoId ? ' y se generó traslado.' : '.'),
            $session->get('id')
        );
        $detalleLog = implode(' | ', $resumenLineas);
        if ($nuevoId) {
            $detalleLog .= ($detalleLog !== '' ? ' | ' : '') . 'Se generó nota de traslado.';
        }
        $this->registrarLog($id, $esReprocesar ? 'Cierre reprocesado' : 'Nota cerrada', $detalleLog !== '' ? $detalleLog : null);

        $msg = $esReprocesar ? 'Cierre reprocesado correctamente.' : 'Nota cerrada correctamente.';
        if ($nuevoId) {
            $nuevaNota = $db->table('consignaciones_head')
                ->where('id', $nuevoId)
                ->get()
                ->getRow();

            $msg .= ' Se generó la nueva nota ' . ($nuevaNota->numero ?? '') . ' con el stock restante.';
        }

        return redirect()->to('/consignaciones/' . $id)->with('success', $msg);
    }

    // ─────────────────────────────────────────────
    //  RESUBIR FOTO DE DEVOLUCIÓN (nota ya cerrada)
    // ─────────────────────────────────────────────

    public function resubirFotoDevolucion(int $cierreDetalleId)
    {
        $chk = requerirPermiso('resubir_foto_devolucion');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso para resubir la foto.']);
        }

        // 'devolucion' (por defecto) o 'externa' — misma línea de cierre puede
        // tener una foto de devolución Y una foto de factura en empresa
        // externa, cada una en su propia columna.
        $tipo = $this->request->getPost('tipo') === 'externa' ? 'externa' : 'devolucion';

        $campoCantidad = $tipo === 'externa' ? 'cantidad_facturada_externa' : 'cantidad_devuelta';
        $campoFoto     = $tipo === 'externa' ? 'foto_factura_externa'       : 'foto_devolucion';
        $etiqueta      = $tipo === 'externa' ? 'Foto de factura externa resubida' : 'Foto de devolución resubida';
        $mensajeCantidadRequerida = $tipo === 'externa'
            ? 'Solo se puede adjuntar foto en líneas facturadas en empresa externa.'
            : 'Solo se puede adjuntar foto en líneas con devolución.';

        $cierreDetModel = new ConsignacionCierreDetalleModel();
        $cierreModel    = new ConsignacionCierreModel();

        $cierreDet = $cierreDetModel->find($cierreDetalleId);
        if (!$cierreDet) {
            return $this->response->setJSON(['success' => false, 'message' => 'Registro de cierre no encontrado.']);
        }

        $cierre = $cierreModel->find($cierreDet->cierre_id);
        if (!$cierre) {
            return $this->response->setJSON(['success' => false, 'message' => 'Cierre no encontrado.']);
        }

        if ((float)($cierreDet->{$campoCantidad} ?? 0) <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => $mensajeCantidadRequerida]);
        }

        $foto = $this->request->getFile('foto');
        if (!$foto || !$foto->isValid()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Debe seleccionar una foto válida.']);
        }

        $rutaDevoluciones = FCPATH . 'upload/devoluciones/';
        if (!is_dir($rutaDevoluciones)) {
            mkdir($rutaDevoluciones, 0755, true);
        }

        $fotoAnterior = $cierreDet->{$campoFoto} ?? null;
        $fotoNombre   = $this->_guardarFotoWebp($foto, $rutaDevoluciones);

        if (!$fotoNombre) {
            return $this->response->setJSON(['success' => false, 'message' => 'No se pudo procesar la foto.']);
        }

        $cierreDetModel->update($cierreDetalleId, [$campoFoto => $fotoNombre]);

        // Elimina la foto anterior del disco para no acumular archivos huérfanos
        // (a veces esa foto anterior es justamente la que quedó rota por el bug
        // de la carpeta incorrecta, así que puede ni siquiera existir en disco).
        if ($fotoAnterior && is_file($rutaDevoluciones . $fotoAnterior)) {
            @unlink($rutaDevoluciones . $fotoAnterior);
        }

        $producto = (new \App\Models\ProductoModel())->select('descripcion, codigo')->find((int)$cierreDet->producto_id);
        $productoLabel = $producto ? trim('[' . $producto->codigo . '] ' . $producto->descripcion) : ('Producto #' . $cierreDet->producto_id);

        $this->registrarLog(
            (int)$cierre->consignacion_id,
            $etiqueta,
            $productoLabel . ($fotoAnterior ? ' (reemplaza foto anterior)' : ' (sin foto previa)')
        );

        return $this->response->setJSON([
            'success'  => true,
            'message'  => 'Foto actualizada correctamente.',
            'foto_url' => base_url('upload/devoluciones/' . $fotoNombre),
        ]);
    }

    // ─────────────────────────────────────────────
    //  ANULAR
    // ─────────────────────────────────────────────

    public function anular(int $id)
    {
        $chk = requerirPermiso('anular_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        $session   = session();
        $headModel = new ConsignacionHeadModel();
        $nota      = $headModel->find($id);

        if (!$nota) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nota no encontrada.']);
        }

        if ($nota->estado === 'cerrada') {
            return $this->response->setJSON(['success' => false, 'message' => 'No se puede anular una nota cerrada.']);
        }

        if ($nota->anulada) {
            return $this->response->setJSON(['success' => false, 'message' => 'Ya estaba anulada.']);
        }

        $headModel->update($id, [
            'estado'          => 'anulada',
            'anulada'         => 1,
            'anulada_por'     => $session->get('id'),
            'fecha_anulacion' => date('Y-m-d H:i:s'),
        ]);

        registrar_bitacora(
            'Anular nota de envío',
            'Consignaciones',
            'Se anuló la nota ' . $nota->numero . '.',
            $session->get('id')
        );
        $this->registrarLog($id, 'Nota anulada');

        return $this->response->setJSON(['success' => true, 'message' => 'Nota anulada correctamente.']);
    }

    // ─────────────────────────────────────────────
    //  EDITAR NOTA (sólo cuando está abierta)
    // ─────────────────────────────────────────────

    public function editar(int $id)
    {
        $chk = requerirPermiso('editar_consignaciones');
        if ($chk !== true) return $chk;

        $headModel   = new ConsignacionHeadModel();
        $detModel    = new ConsignacionDetalleModel();
        $sellerModel = new SellerModel();

        $consignacion = $headModel->getConVendedor($id);

        if (!$consignacion || $consignacion->estado !== 'abierta') {
            return redirect()->to('/consignaciones/' . $id)
                ->with('error', 'Solo se pueden editar notas con estado Abierta.');
        }

        $detalles = $detModel->getPorConsignacion($id);

        $db = \Config\Database::connect();

        $doctor = null;
        if (!empty($consignacion->doctor_id)) {
            $doctor = $db->table('doctores')
                ->where('id', $consignacion->doctor_id)
                ->get()
                ->getRow();
        }

        $cliente = null;
        if (!empty($consignacion->cliente_id)) {
            $cliente = $db->table('clientes')
                ->where('id', $consignacion->cliente_id)
                ->get()
                ->getRow();
        }

        $paciente = null;
        if (!empty($consignacion->paciente_id)) {
            $paciente = (new PacienteModel())->find($consignacion->paciente_id);
        }

        $detalleLoteModel = new ConsignacionDetalleLoteModel();
        $lotesPorDetalle  = [];

        foreach ($detalles as $d) {
            $lotesPorDetalle[$d->id] = $detalleLoteModel->getPorDetalle($d->id);
        }

        return view('consignaciones/editar', [
            'consignacion'    => $consignacion,
            'detalles'        => $detalles,
            'vendedores'      => $sellerModel->orderBy('seller', 'ASC')->findAll(),
            'doctor'          => $doctor,
            'cliente'         => $cliente,
            'paciente'        => $paciente,
            'lotesPorDetalle' => $lotesPorDetalle,
        ]);
    }

    public function actualizar(int $id)
    {
        $chk = requerirPermiso('editar_consignaciones');
        if ($chk !== true) return $chk;

        $db      = \Config\Database::connect();
        $session = session();

        $headModel        = new ConsignacionHeadModel();
        $detModel         = new ConsignacionDetalleModel();
        $detalleLoteModel = new ConsignacionDetalleLoteModel();

        $consignacion = $headModel->find($id);
        if (!$consignacion || $consignacion->estado !== 'abierta') {
            return redirect()->to('/consignaciones/' . $id)
                ->with('error', 'No se puede editar esta nota.');
        }

        $productos = $this->request->getPost('productos') ?? [];
        if (empty($productos)) {
            return redirect()->back()->withInput()
                ->with('error', 'Debe agregar al menos un producto.');
        }

        // Mapa de detalles existentes: id => objeto
        $existingDetalles = $detModel->getPorConsignacion($id);
        $existingMap = [];
        foreach ($existingDetalles as $d) {
            $existingMap[(int)$d->id] = $d;
        }

        // Nombres de producto (antes y después) para describir los cambios
        // de forma legible en el log, en vez de solo IDs.
        $productoIdsInvolucrados = [];
        foreach ($existingMap as $d) $productoIdsInvolucrados[] = (int)$d->producto_id;
        foreach ($productos as $p) if (!empty($p['producto_id'])) $productoIdsInvolucrados[] = (int)$p['producto_id'];
        $productoIdsInvolucrados = array_unique($productoIdsInvolucrados);

        $nombresProducto = [];
        if (!empty($productoIdsInvolucrados)) {
            $rows = $db->table('productos')
                ->select('id, codigo, descripcion')
                ->whereIn('id', $productoIdsInvolucrados)
                ->get()->getResult();
            foreach ($rows as $r) {
                $nombresProducto[(int)$r->id] = trim(($r->codigo ? '[' . $r->codigo . '] ' : '') . $r->descripcion);
            }
        }
        $nombreProducto = function (int $productoId) use ($nombresProducto): string {
            return $nombresProducto[$productoId] ?? ('Producto #' . $productoId);
        };

        $subtotal            = 0;
        $submittedDetalleIds = [];
        $cambiosProductos    = [];

        $db->transStart();

        foreach ($productos as $p) {
            if (empty($p['producto_id']) || empty($p['cantidad'])) continue;

            $cant      = (float)$p['cantidad'];
            $precio    = (float)$p['precio_unitario'];
            $sub       = round($cant * $precio, 2);
            $detalleId = (int)($p['detalle_id'] ?? 0);
            $subtotal += $sub;

            if ($detalleId && isset($existingMap[$detalleId])) {
                $existing      = $existingMap[$detalleId];
                $qtyChanged    = abs($cant - (float)$existing->cantidad) > 0.001;
                $precioChanged = abs($precio - (float)$existing->precio_unitario) > 0.001;
                $prodChanged   = (int)$p['producto_id'] !== (int)$existing->producto_id;

                if ($qtyChanged || $precioChanged || $prodChanged) {
                    $detalleCambio = [];
                    if ($prodChanged) {
                        $detalleCambio[] = 'producto: ' . $nombreProducto((int)$existing->producto_id) . ' → ' . $nombreProducto((int)$p['producto_id']);
                    }
                    if ($qtyChanged) {
                        $detalleCambio[] = 'cantidad ' . number_format((float)$existing->cantidad, 2) . ' → ' . number_format($cant, 2);
                    }
                    if ($precioChanged) {
                        $detalleCambio[] = 'precio $' . number_format((float)$existing->precio_unitario, 2) . ' → $' . number_format($precio, 2);
                    }
                    $cambiosProductos[] = $nombreProducto((int)$p['producto_id']) . ': ' . implode(', ', $detalleCambio);
                }

                $detModel->update($detalleId, [
                    'producto_id'     => (int)$p['producto_id'],
                    'cantidad'        => $cant,
                    'precio_unitario' => $precio,
                    'subtotal'        => $sub,
                ]);

                // Limpiar lotes si cantidad o producto cambiaron
                if ($qtyChanged || $prodChanged) {
                    $detalleLoteModel->reemplazarPorDetalle($detalleId, []);
                }

                $submittedDetalleIds[] = $detalleId;
            } else {
                // Producto nuevo agregado en el edit
                $newId = (int)$detModel->insert([
                    'consignacion_id' => $id,
                    'producto_id'     => (int)$p['producto_id'],
                    'cantidad'        => $cant,
                    'precio_unitario' => $precio,
                    'subtotal'        => $sub,
                ]);
                $submittedDetalleIds[] = $newId;

                $cambiosProductos[] = $nombreProducto((int)$p['producto_id'])
                    . ': agregado (cantidad ' . number_format($cant, 2) . ', precio $' . number_format($precio, 2) . ')';
            }
        }

        // Eliminar filas borradas por el usuario (y sus lotes)
        foreach ($existingMap as $existingId => $existing) {
            if (!in_array($existingId, $submittedDetalleIds)) {
                $cambiosProductos[] = $nombreProducto((int)$existing->producto_id)
                    . ': eliminado (cantidad ' . number_format((float)$existing->cantidad, 2) . ')';

                $detalleLoteModel->reemplazarPorDetalle($existingId, []);
                $detModel->delete($existingId);
            }
        }

        $pacienteId = (int)$this->request->getPost('paciente_id') ?: null;
        $nombre     = null;
        if ($pacienteId) {
            $pRow   = (new PacienteModel())->select('nombre')->find($pacienteId);
            $nombre = $pRow ? $pRow->nombre : null;
        }

        $vendedorNuevo = $this->request->getPost('vendedor_id');
        $doctorNuevo   = $this->request->getPost('doctor_id') ?: null;
        $clienteNuevo  = $this->request->getPost('cliente_id') ?: null;
        $tipoNotaNuevo = $this->request->getPost('tipo_nota_id') ?: null;
        $conceptoNuevo = $this->request->getPost('concepto');
        $fechaNuevo    = $this->request->getPost('fecha') ?: date('Y-m-d');
        $horaNuevo     = $this->request->getPost('hora') ?: date('H:i');
        $obsNuevo      = $this->request->getPost('observaciones');

        $headModel->update($id, [
            'vendedor_id'   => $vendedorNuevo,
            'nombre'        => $nombre,
            'paciente_id'   => $pacienteId,
            'doctor_id'     => $doctorNuevo,
            'cliente_id'    => $clienteNuevo,
            'tipo_nota_id'  => $tipoNotaNuevo,
            'concepto'      => $conceptoNuevo,
            'fecha'         => $fechaNuevo,
            'hora'          => $horaNuevo,
            'subtotal'      => $subtotal,
            'observaciones' => $obsNuevo,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Error al actualizar la nota de envío.');
        }

        registrar_bitacora(
            'Editar nota de envío',
            'Consignaciones',
            'Se editó la nota de envío ' . $consignacion->numero . '.',
            $session->get('id')
        );

        // ── Log de cambios: campos del encabezado, antes vs después ────────
        $resolverNombre = function (string $tabla, string $columna, $valorId) use ($db) {
            if (!$valorId) return null;
            $row = $db->table($tabla)->select($columna)->where('id', $valorId)->get()->getRow();
            return $row->$columna ?? null;
        };

        $cambiosEncabezado = [];

        if ((int)$consignacion->vendedor_id !== (int)$vendedorNuevo) {
            $cambiosEncabezado[] = 'Vendedor: ' . ($resolverNombre('sellers', 'seller', $consignacion->vendedor_id) ?? '—')
                . ' → ' . ($resolverNombre('sellers', 'seller', $vendedorNuevo) ?? '—');
        }
        if ((int)($consignacion->doctor_id ?? 0) !== (int)($doctorNuevo ?? 0)) {
            $cambiosEncabezado[] = 'Doctor: ' . ($resolverNombre('doctores', 'nombre', $consignacion->doctor_id) ?? '—')
                . ' → ' . ($resolverNombre('doctores', 'nombre', $doctorNuevo) ?? '—');
        }
        if ((int)($consignacion->cliente_id ?? 0) !== (int)($clienteNuevo ?? 0)) {
            $cambiosEncabezado[] = 'Cliente a facturar: ' . ($resolverNombre('clientes', 'nombre', $consignacion->cliente_id) ?? '—')
                . ' → ' . ($resolverNombre('clientes', 'nombre', $clienteNuevo) ?? '—');
        }
        if ((int)($consignacion->paciente_id ?? 0) !== (int)($pacienteId ?? 0)) {
            $cambiosEncabezado[] = 'Paciente: ' . ($resolverNombre('pacientes', 'nombre', $consignacion->paciente_id) ?? '—')
                . ' → ' . ($resolverNombre('pacientes', 'nombre', $pacienteId) ?? '—');
        }
        if ((int)($consignacion->tipo_nota_id ?? 0) !== (int)($tipoNotaNuevo ?? 0)) {
            $cambiosEncabezado[] = 'Tipo de nota: ' . ($resolverNombre('tipo_notas', 'nombre', $consignacion->tipo_nota_id) ?? '—')
                . ' → ' . ($resolverNombre('tipo_notas', 'nombre', $tipoNotaNuevo) ?? '—');
        }
        if (trim((string)$consignacion->concepto) !== trim((string)$conceptoNuevo)) {
            $cambiosEncabezado[] = 'Concepto: "' . ($consignacion->concepto ?: '—') . '" → "' . ($conceptoNuevo ?: '—') . '"';
        }
        if ($consignacion->fecha !== $fechaNuevo) {
            $cambiosEncabezado[] = 'Fecha: ' . date('d/m/Y', strtotime($consignacion->fecha)) . ' → ' . date('d/m/Y', strtotime($fechaNuevo));
        }
        $horaAntesComparable = $consignacion->hora ? substr($consignacion->hora, 0, 5) : '';
        if ($horaAntesComparable !== $horaNuevo) {
            $cambiosEncabezado[] = 'Hora: ' . ($horaAntesComparable ?: '—') . ' → ' . $horaNuevo;
        }
        if (trim((string)$consignacion->observaciones) !== trim((string)$obsNuevo)) {
            $cambiosEncabezado[] = 'Observaciones: "' . ($consignacion->observaciones ?: '—') . '" → "' . ($obsNuevo ?: '—') . '"';
        }

        $detalleLog = implode(' | ', array_merge($cambiosEncabezado, $cambiosProductos));
        $this->registrarLog($id, 'Nota editada', $detalleLog !== '' ? $detalleLog : 'Sin cambios detectados.');

        return redirect()->to('/consignaciones/' . $id)
            ->with('success', 'Nota de envío actualizada correctamente.');
    }

    // ─────────────────────────────────────────────
    //  APROBACIÓN
    // ─────────────────────────────────────────────

    public function aprobar(int $id)
    {
        $chk = requerirPermiso('aprobar_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        $session   = session();
        $headModel = new ConsignacionHeadModel();
        $nota      = $headModel->find($id);

        if (!$nota) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nota no encontrada.']);
        }
        if ($nota->estado !== 'abierta') {
            return $this->response->setJSON(['success' => false, 'message' => 'Solo se pueden aprobar notas abiertas.']);
        }

        $headModel->update($id, [
            'aprobacion_estado' => 'aprobada',
            'aprobado_por'      => $session->get('id'),
            'aprobado_at'       => date('Y-m-d H:i:s'),
            'rechazo_motivo'    => null,
        ]);

        registrar_bitacora('Aprobar consignación', 'Consignaciones', 'Aprobó nota ' . $nota->numero . '.', $session->get('id'));
        $this->registrarLog($id, 'Nota aprobada');

        return $this->response->setJSON(['success' => true, 'message' => 'Nota aprobada.']);
    }

    public function rechazar(int $id)
    {
        $chk = requerirPermiso('aprobar_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        $session = session();
        $body    = $this->request->getJSON(true) ?? [];
        $motivo  = trim($body['motivo'] ?? '');

        if ($motivo === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Debe indicar un motivo de rechazo.']);
        }

        $headModel = new ConsignacionHeadModel();
        $nota      = $headModel->find($id);

        if (!$nota) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nota no encontrada.']);
        }

        $headModel->update($id, [
            'aprobacion_estado' => 'rechazada',
            'aprobado_por'      => $session->get('id'),
            'aprobado_at'       => date('Y-m-d H:i:s'),
            'rechazo_motivo'    => $motivo,
        ]);

        registrar_bitacora('Rechazar consignación', 'Consignaciones', 'Rechazó nota ' . $nota->numero . '. Motivo: ' . $motivo, $session->get('id'));
        $this->registrarLog($id, 'Nota rechazada', 'Motivo: ' . $motivo);

        return $this->response->setJSON(['success' => true, 'message' => 'Nota rechazada.']);
    }

    // ─────────────────────────────────────────────
    //  LOTES: CATÁLOGO
    // ─────────────────────────────────────────────

    public function lotes()
    {
        $chk = requerirPermiso('gestionar_lotes_consignaciones');
        if ($chk !== true) return $chk;

        $loteModel = new ConsignacionLoteModel();
        $filtros   = [
            'producto_id' => $this->request->getGet('producto_id'),
            'activo'      => $this->request->getGet('activo') ?? '',
        ];

        $lotes = $loteModel->listarConProducto($filtros)->paginate(20);
        $pager = $loteModel->pager;

        return view('consignaciones/lotes/index', [
            'lotes'   => $lotes,
            'pager'   => $pager,
            'filtros' => $filtros,
        ]);
    }

    public function guardarLote()
    {
        $chk = requerirPermiso('gestionar_lotes_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        $loteModel  = new ConsignacionLoteModel();
        $productoId = (int)$this->request->getPost('producto_id');
        $numero     = trim($this->request->getPost('numero_lote') ?? '');
        $editId     = (int)$this->request->getPost('id');

        if (!$productoId || $numero === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Producto y número de lote son obligatorios.']);
        }

        $data = [
            'producto_id'       => $productoId,
            'numero_lote'       => $numero,
            'fecha_vencimiento' => $this->request->getPost('fecha_vencimiento') ?: null,
            'manufactura'       => $this->request->getPost('manufactura') ?: null,
            'descripcion'       => $this->request->getPost('descripcion') ?: null,
            'activo'            => 1,
        ];

        if ($editId) {
            $loteModel->update($editId, $data);
        } else {
            $loteModel->insert($data);
        }

        return $this->response->setJSON(['success' => true]);
    }

    public function eliminarLote(int $id)
    {
        $chk = requerirPermiso('gestionar_lotes_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        (new ConsignacionLoteModel())->update($id, ['activo' => 0]);

        return $this->response->setJSON(['success' => true]);
    }

    // AJAX: lotes disponibles para un producto
    public function lotesPorProducto()
    {
        $productoId = (int)$this->request->getGet('producto_id');
        $q          = trim((string)$this->request->getGet('q'));
        $lotes      = (new ConsignacionLoteModel())->getPorProducto($productoId, $q);

        $results = array_map(function ($l) {
            $text = $l->numero_lote;

            if (!empty($l->fecha_vencimiento)) {
                $text .= ' (vence: ' . $l->fecha_vencimiento . ')';
            }

            if (!empty($l->manufactura)) {
                $text .= ' (manuf: ' . $l->manufactura . ')';
            }

            return [
                'id'     => $l->id,
                'text'   => $text,
                'numero' => $l->numero_lote,
            ];
        }, $lotes);

        return $this->response->setJSON(['results' => $results]);
    }

    // ─────────────────────────────────────────────
    //  LOTES POR DETALLE (asignación)
    // ─────────────────────────────────────────────

    public function detalleLotes(int $detalleId)
    {
        $lotes = (new ConsignacionDetalleLoteModel())->getPorDetalle($detalleId);
        return $this->response->setJSON(['success' => true, 'lotes' => $lotes]);
    }

    public function guardarDetalleLotes(int $detalleId)
    {
        $chk = requerirPermiso('gestionar_lotes_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso para gestionar lotes.']);
        }

        $db = \Config\Database::connect();

        $detRow = $db->table('consignaciones_detalles cd')
            ->select('cd.cantidad, ch.estado, ch.aprobacion_estado, ch.lotes_autorizados_por, ch.id AS consignacion_id, p.descripcion AS producto_nombre, p.codigo AS producto_codigo')
            ->join('consignaciones_head ch', 'ch.id = cd.consignacion_id')
            ->join('productos p', 'p.id = cd.producto_id', 'left')
            ->where('cd.id', $detalleId)
            ->get()
            ->getRow();

        if (!$detRow || $detRow->estado !== 'abierta') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Solo se pueden asignar lotes a notas abiertas.'
            ]);
        }

        if (empty($detRow->lotes_autorizados_por)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Los lotes de esta nota aún no han sido autorizados para edición. Solicite autorización.'
            ]);
        }

        // Una vez que despacho aprobó la salida de la NE, los lotes quedan
        // bloqueados salvo que el usuario tenga el permiso especial.
        if ($detRow->aprobacion_estado === 'aprobada' && !tienePermiso('editar_lotes_consignacion_aprobada')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Esta nota ya fue aprobada por despacho. Se requiere un permiso especial para modificar sus lotes.'
            ]);
        }

        $body  = $this->request->getJSON(true) ?? [];
        $lotes = $body['lotes'] ?? [];

        $totalAsignado = 0;

        foreach ($lotes as $lote) {
            $cantidad = (float)($lote['cantidad'] ?? 0);

            if (empty($lote['lote_id']) || $cantidad <= 0) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Todos los lotes deben tener lote y cantidad válida.'
                ]);
            }

            $totalAsignado += $cantidad;
        }

        $cantidadDetalle = (float)$detRow->cantidad;

        if (abs($totalAsignado - $cantidadDetalle) > 0.001) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'La cantidad asignada en lotes debe ser exactamente ' .
                    number_format($cantidadDetalle, 2) .
                    '. Actualmente asignó ' .
                    number_format($totalAsignado, 2) . '.'
            ]);
        }

        (new ConsignacionDetalleLoteModel())->reemplazarPorDetalle($detalleId, $lotes);

        // Construir detalle legible con producto y lotes asignados
        $productoLabel = trim(($detRow->producto_codigo ? '[' . $detRow->producto_codigo . '] ' : '') . ($detRow->producto_nombre ?? 'Producto #' . $detalleId));
        $parts = [];
        foreach ($lotes as $l) {
            $num  = $l['numero_lote'] ?? ($l['lote_id'] ?? 'Lote');
            $cant = number_format((float)($l['cantidad'] ?? 0), 2);
            $parts[] = "$num: $cant";
        }
        $lotesText   = !empty($parts) ? implode('; ', $parts) : 'sin lotes';
        $detalleText = $productoLabel . ' — ' . $lotesText;

        $this->registrarLog((int)$detRow->consignacion_id, 'Lotes actualizados', $detalleText);

        return $this->response->setJSON([
            'success'        => true,
            'message'        => 'Lotes guardados correctamente.',
            'detalle_id'     => $detalleId,
            'lotes'          => $lotes,
            'total_lotes'    => count($lotes),
            'total_asignado' => $totalAsignado,
        ]);
    }

    // ─────────────────────────────────────────────
    //  PRECIOS: LISTADO
    // ─────────────────────────────────────────────

    public function precios()
    {
        $chk = requerirPermiso('ver_precios_consignaciones');
        if ($chk !== true) return $chk;

        $precioModel = new ConsignacionPrecioModel();
        $sellerModel = new SellerModel();

        $filtros = ['vendedor_id' => $this->request->getGet('vendedor_id')];

        $precios  = $precioModel->listarConNombres($filtros)->findAll();
        $vendedores = $sellerModel->orderBy('seller', 'ASC')->findAll();

        return view('consignaciones/precios/index', [
            'precios'    => $precios,
            'vendedores' => $vendedores,
            'filtros'    => $filtros,
        ]);
    }

    // ─────────────────────────────────────────────
    //  PRECIOS: GUARDAR (AJAX)
    // ─────────────────────────────────────────────

    public function guardarPrecio()
    {
        $chk = requerirPermiso('gestionar_precios_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        $precioModel = new ConsignacionPrecioModel();

        $vendedorId  = (int)$this->request->getPost('vendedor_id');
        $productoId  = (int)$this->request->getPost('producto_id');
        $clienteId   = $this->request->getPost('cliente_id') ?: null;
        $precio      = (float)$this->request->getPost('precio');
        $editId      = (int)$this->request->getPost('id');

        if (!$vendedorId || !$productoId || $precio <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'Datos incompletos.']);
        }

        if ($editId) {
            $precioModel->update($editId, [
                'vendedor_id' => $vendedorId,
                'cliente_id'  => $clienteId,
                'producto_id' => $productoId,
                'precio'      => $precio,
            ]);
        } else {
            $precioModel->insert([
                'vendedor_id' => $vendedorId,
                'cliente_id'  => $clienteId,
                'producto_id' => $productoId,
                'precio'      => $precio,
                'activo'      => 1,
            ]);
        }

        return $this->response->setJSON(['success' => true]);
    }

    // ─────────────────────────────────────────────
    //  PRECIOS: ELIMINAR (AJAX)
    // ─────────────────────────────────────────────

    public function eliminarPrecio(int $id)
    {
        $chk = requerirPermiso('gestionar_precios_consignaciones');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);
        }

        $precioModel = new ConsignacionPrecioModel();
        $precioModel->delete($id);

        return $this->response->setJSON(['success' => true]);
    }

    // ─────────────────────────────────────────────
    //  AJAX: precio recomendado
    // ─────────────────────────────────────────────

    public function getPrecioAjax()
    {
        $vendedorId = (int)$this->request->getGet('vendedor_id');
        $productoId = (int)$this->request->getGet('producto_id');
        $clienteId  = $this->request->getGet('cliente_id') ?: null;

        $precioModel = new ConsignacionPrecioModel();
        $precio      = $precioModel->getPrecioRecomendado($vendedorId, $productoId, $clienteId);

        return $this->response->setJSON(['precio' => $precio]);
    }

    // ─────────────────────────────────────────────
    //  AJAX: facturas del vendedor
    // ─────────────────────────────────────────────

    public function facturasVendedor(int $vendedorId)
    {
        $db = \Config\Database::connect();
        $q  = trim($this->request->getGet('q') ?? '');

        $sql = "SELECT fh.id, fh.numero_control, fh.fecha_emision, fh.total_pagar,
                       SUBSTRING_INDEX(fh.numero_control, '-', -1) AS correlativo,
                       c.nombre AS cliente_nombre
                FROM facturas_head fh
                LEFT JOIN clientes c ON c.id = fh.receptor_id
                WHERE fh.vendedor_id = ?
                  AND fh.anulada = 0";

        $params = [$vendedorId];

        if ($q !== '') {
            $sql   .= " AND (fh.numero_control LIKE ? OR c.nombre LIKE ?)";
            $params[] = "%{$q}%";
            $params[] = "%{$q}%";
        }

        $sql .= " ORDER BY fh.fecha_emision DESC LIMIT 100";

        $facturas = $db->query($sql, $params)->getResult();

        $results = [];
        foreach ($facturas as $f) {
            $corr   = substr($f->correlativo, -6);
            $text   = "#{$corr}";
            if (!empty($f->cliente_nombre)) $text .= ' · ' . $f->cliente_nombre;
            $text  .= ' · ' . date('d/m/Y', strtotime($f->fecha_emision));
            $text  .= ' · $' . number_format($f->total_pagar, 2);
            $results[] = ['id' => $f->id, 'text' => $text];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    // ─────────────────────────────────────────────
    //  REPORTES
    // ─────────────────────────────────────────────

    public function reportes()
    {
        $chk = requerirPermiso('ver_reportes_consignaciones');
        if ($chk !== true) return $chk;

        return view('consignaciones/reportes/index');
    }

    public function reporteNotas()
    {
        $chk = requerirPermiso('ver_reportes_consignaciones');
        if ($chk !== true) return $chk;

        $db          = \Config\Database::connect();
        $sellerModel = new SellerModel();

        $filtros = [
            'fecha_inicio'      => $this->request->getGet('fecha_inicio')      ?: date('Y-m-01'),
            'fecha_fin'         => $this->request->getGet('fecha_fin')         ?: date('Y-m-d'),
            'vendedor_id'       => $this->request->getGet('vendedor_id')       ?: '',
            'estado'            => $this->request->getGet('estado')            ?: '',
            'aprobacion_estado' => $this->request->getGet('aprobacion_estado') ?: '',
        ];

        $q = $db->table('consignaciones_head ch')
            ->select('ch.*, s.seller AS vendedor_nombre, d.nombre AS doctor_nombre, c.nombre AS cliente_nombre')
            ->join('sellers s',  's.id = ch.vendedor_id', 'left')
            ->join('doctores d', 'd.id = ch.doctor_id',  'left')
            ->join('clientes c', 'c.id = ch.cliente_id', 'left')
            ->where('ch.fecha >=', $filtros['fecha_inicio'])
            ->where('ch.fecha <=', $filtros['fecha_fin']);

        if ($filtros['vendedor_id'])       $q->where('ch.vendedor_id', $filtros['vendedor_id']);
        if ($filtros['estado'])            $q->where('ch.estado', $filtros['estado']);
        if ($filtros['aprobacion_estado']) $q->where('ch.aprobacion_estado', $filtros['aprobacion_estado']);

        $notas = $q->orderBy('ch.fecha', 'DESC')->orderBy('ch.id', 'DESC')->get()->getResult();

        return view('consignaciones/reportes/notas', [
            'notas'      => $notas,
            'filtros'    => $filtros,
            'vendedores' => $sellerModel->orderBy('seller', 'ASC')->findAll(),
        ]);
    }

    public function reporteProductos()
    {
        $chk = requerirPermiso('ver_reportes_consignaciones');
        if ($chk !== true) return $chk;

        $db          = \Config\Database::connect();
        $sellerModel = new SellerModel();

        $filtros = [
            'fecha_inicio' => $this->request->getGet('fecha_inicio') ?: date('Y-m-01'),
            'fecha_fin'    => $this->request->getGet('fecha_fin')    ?: date('Y-m-d'),
            'vendedor_id'  => $this->request->getGet('vendedor_id')  ?: '',
            'estado'       => $this->request->getGet('estado')       ?: '',
        ];

        $sql    = "
            SELECT p.codigo AS producto_codigo,
                   p.descripcion AS producto_nombre,
                   COUNT(DISTINCT ch.id) AS total_notas,
                   SUM(cd.cantidad) AS total_enviado,
                   SUM(cd.subtotal) AS valor_enviado,
                   COALESCE(SUM(ccd.cantidad_facturada), 0)      AS total_facturado,
                   COALESCE(SUM(ccd.cantidad_devuelta), 0)       AS total_devuelto,
                   COALESCE(SUM(ccd.cantidad_stock_vendedor), 0) AS total_stock
            FROM consignaciones_detalles cd
            INNER JOIN productos p ON p.id = cd.producto_id
            INNER JOIN consignaciones_head ch ON ch.id = cd.consignacion_id
            LEFT JOIN consignaciones_cierres cc ON cc.consignacion_id = ch.id
            LEFT JOIN consignaciones_cierres_detalles ccd
                   ON ccd.detalle_id = cd.id AND ccd.cierre_id = cc.id
            WHERE ch.fecha >= ? AND ch.fecha <= ?";
        $binds  = [$filtros['fecha_inicio'], $filtros['fecha_fin']];

        if ($filtros['vendedor_id']) { $sql .= ' AND ch.vendedor_id = ?'; $binds[] = $filtros['vendedor_id']; }
        if ($filtros['estado'])      { $sql .= ' AND ch.estado = ?';      $binds[] = $filtros['estado']; }

        $sql .= ' GROUP BY p.id, p.codigo, p.descripcion ORDER BY total_enviado DESC';

        $productos = $db->query($sql, $binds)->getResult();

        return view('consignaciones/reportes/productos', [
            'productos'  => $productos,
            'filtros'    => $filtros,
            'vendedores' => $sellerModel->orderBy('seller', 'ASC')->findAll(),
        ]);
    }

    public function reportePacientes()
    {
        $chk = requerirPermiso('ver_reportes_consignaciones');
        if ($chk !== true) return $chk;

        $db          = \Config\Database::connect();
        $sellerModel = new SellerModel();

        $filtros = [
            'fecha_inicio' => $this->request->getGet('fecha_inicio') ?: date('Y-m-01'),
            'fecha_fin'    => $this->request->getGet('fecha_fin')    ?: date('Y-m-d'),
            'vendedor_id'  => $this->request->getGet('vendedor_id')  ?: '',
        ];

        $sql   = "
            SELECT ch.nombre AS paciente,
                   d.nombre AS doctor_nombre,
                   s.seller AS vendedor_nombre,
                   COUNT(DISTINCT ch.id) AS total_notas,
                   SUM(cd.cantidad)      AS total_productos,
                   SUM(ch.subtotal)      AS total_valor,
                   MIN(ch.fecha)         AS primera_fecha,
                   MAX(ch.fecha)         AS ultima_fecha
            FROM consignaciones_head ch
            INNER JOIN consignaciones_detalles cd ON cd.consignacion_id = ch.id
            LEFT JOIN sellers s  ON s.id = ch.vendedor_id
            LEFT JOIN doctores d ON d.id = ch.doctor_id
            WHERE ch.nombre IS NOT NULL AND ch.nombre != ''
              AND ch.fecha >= ? AND ch.fecha <= ?";
        $binds = [$filtros['fecha_inicio'], $filtros['fecha_fin']];

        if ($filtros['vendedor_id']) { $sql .= ' AND ch.vendedor_id = ?'; $binds[] = $filtros['vendedor_id']; }

        $sql .= ' GROUP BY ch.nombre, d.nombre, s.seller ORDER BY total_notas DESC, ch.nombre ASC';

        $pacientes = $db->query($sql, $binds)->getResult();

        return view('consignaciones/reportes/pacientes', [
            'pacientes'  => $pacientes,
            'filtros'    => $filtros,
            'vendedores' => $sellerModel->orderBy('seller', 'ASC')->findAll(),
        ]);
    }

    public function reporteDoctores()
    {
        $chk = requerirPermiso('ver_reportes_consignaciones');
        if ($chk !== true) return $chk;

        $db          = \Config\Database::connect();
        $sellerModel = new SellerModel();

        $filtros = [
            'fecha_inicio' => $this->request->getGet('fecha_inicio') ?: date('Y-m-01'),
            'fecha_fin'    => $this->request->getGet('fecha_fin')    ?: date('Y-m-d'),
            'vendedor_id'  => $this->request->getGet('vendedor_id')  ?: '',
        ];

        $sql   = "
            SELECT d.nombre AS doctor_nombre,
                   COUNT(DISTINCT ch.id)     AS total_notas,
                   COUNT(DISTINCT ch.nombre) AS total_pacientes,
                   SUM(ch.subtotal)          AS total_valor,
                   MIN(ch.fecha)             AS primera_fecha,
                   MAX(ch.fecha)             AS ultima_fecha
            FROM consignaciones_head ch
            INNER JOIN doctores d ON d.id = ch.doctor_id
            WHERE ch.fecha >= ? AND ch.fecha <= ?";
        $binds = [$filtros['fecha_inicio'], $filtros['fecha_fin']];

        if ($filtros['vendedor_id']) { $sql .= ' AND ch.vendedor_id = ?'; $binds[] = $filtros['vendedor_id']; }

        $sql .= ' GROUP BY d.id, d.nombre ORDER BY total_notas DESC';

        $doctores = $db->query($sql, $binds)->getResult();

        return view('consignaciones/reportes/doctores', [
            'doctores'   => $doctores,
            'filtros'    => $filtros,
            'vendedores' => $sellerModel->orderBy('seller', 'ASC')->findAll(),
        ]);
    }

    // ─────────────────────────────────────────────
    //  AUTORIZAR EDICIÓN DE LOTES
    // ─────────────────────────────────────────────

    public function autorizarLotes(int $id)
    {
        $chk = requerirPermiso('autorizar_lotes_consignacion');
        if ($chk !== true) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso para autorizar lotes.']);
        }

        $session   = session();
        $headModel = new ConsignacionHeadModel();
        $nota      = $headModel->find($id);

        if (!$nota) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nota no encontrada.']);
        }

        if ($nota->estado !== 'abierta') {
            return $this->response->setJSON(['success' => false, 'message' => 'Solo se pueden autorizar notas abiertas.']);
        }

        if (!empty($nota->lotes_autorizados_por)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Los lotes ya fueron autorizados anteriormente.']);
        }

        $headModel->update($id, [
            'lotes_autorizados_por' => $session->get('id'),
            'lotes_autorizados_at'  => date('Y-m-d H:i:s'),
        ]);

        registrar_bitacora(
            'Autorizar lotes de nota de envío',
            'Consignaciones',
            'Se autorizó la edición de lotes de la nota ' . $nota->numero . '.',
            $session->get('id')
        );
        $this->registrarLog($id, 'Lotes autorizados', 'Se habilitó la edición de lotes.');

        return $this->response->setJSON(['success' => true, 'message' => 'Lotes autorizados correctamente.']);
    }

    // ─────────────────────────────────────────────
    //  HELPER: LOG INTERNO
    // ─────────────────────────────────────────────

    private function resolverDistribucionLotesCierre(object $det, array $lin, string $campo, float $cantidad, array $lotesOriginales, string $etiqueta): array
    {
        if ($cantidad <= 0 || empty($lotesOriginales)) {
            return ['success' => true, 'lotes' => []];
        }

        if (abs($cantidad - (float)$det->cantidad) < 0.001) {
            $lotes = [];
            foreach ($lotesOriginales as $lote) {
                $lotes[] = [
                    'lote_id'  => (int)$lote->lote_id,
                    'cantidad' => (float)$lote->cantidad,
                ];
            }

            return ['success' => true, 'lotes' => $lotes];
        }

        if (count($lotesOriginales) === 1) {
            return [
                'success' => true,
                'lotes'   => [[
                    'lote_id'  => (int)$lotesOriginales[0]->lote_id,
                    'cantidad' => $cantidad,
                ]],
            ];
        }

        $lotesPermitidos = [];
        foreach ($lotesOriginales as $lote) {
            $lotesPermitidos[(int)$lote->lote_id] = (float)$lote->cantidad;
        }

        $lotesPost = $lin[$campo] ?? [];
        $lotes = [];
        $total = 0;

        foreach ($lotesPost as $loteId => $cantidadLote) {
            $loteId       = (int)$loteId;
            $cantidadLote = (float)$cantidadLote;

            if (!isset($lotesPermitidos[$loteId])) {
                return [
                    'success' => false,
                    'message' => 'Se recibio un lote invalido para la cantidad ' . $etiqueta . ' del producto ' . $det->producto_nombre . '.',
                ];
            }

            if ($cantidadLote <= 0) {
                continue;
            }

            if ($cantidadLote - $lotesPermitidos[$loteId] > 0.001) {
                return [
                    'success' => false,
                    'message' => 'La cantidad del lote supera la cantidad original en la parte ' . $etiqueta . ' del producto ' . $det->producto_nombre . '.',
                ];
            }

            $total += $cantidadLote;
            $lotes[] = [
                'lote_id'  => $loteId,
                'cantidad' => $cantidadLote,
            ];
        }

        if (abs($total - $cantidad) > 0.001) {
            return [
                'success' => false,
                'message' => 'La distribucion de lotes no coincide con la cantidad ' . $etiqueta . ' del producto ' . $det->producto_nombre . '.',
            ];
        }

        return ['success' => true, 'lotes' => $lotes];
    }

    private function validarConsumoLotesCierre(array $lotesOriginales, array $lotesFacturados, array $lotesStock, string $productoNombre): array
    {
        if (empty($lotesOriginales)) {
            return ['success' => true];
        }

        $permitidos = [];
        foreach ($lotesOriginales as $lote) {
            $permitidos[(int)$lote->lote_id] = (float)$lote->cantidad;
        }

        $consumo = [];
        foreach ([$lotesFacturados, $lotesStock] as $grupo) {
            foreach ($grupo as $lote) {
                $loteId = (int)$lote['lote_id'];
                $consumo[$loteId] = ($consumo[$loteId] ?? 0) + (float)$lote['cantidad'];
            }
        }

        foreach ($consumo as $loteId => $cantidad) {
            if (!isset($permitidos[$loteId]) || $cantidad - $permitidos[$loteId] > 0.001) {
                return [
                    'success' => false,
                    'message' => 'La suma de lotes facturados y en stock supera la cantidad original de un lote en el producto ' . $productoNombre . '.',
                ];
            }
        }

        return ['success' => true];
    }

    private function registrarLog(int $consignacionId, string $accion, ?string $detalle = null): void
    {
        $session  = session();
        $userId   = $session->get('id');
        $userName = $session->get('user_name') ?? ('Usuario #' . $userId);

        (new ConsignacionLogModel())->insert([
            'consignacion_id' => $consignacionId,
            'user_id'         => $userId,
            'user_nombre'     => $userName,
            'accion'          => $accion,
            'detalle'         => $detalle,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Guarda una foto subida (devolución / facturado externo) convertida a
     * WebP, mucho más liviana que el JPG/PNG que suele entregar la cámara del
     * celular — así pesan menos al mostrarlas después en pantalla. Si el
     * formato no lo puede leer GD (p. ej. HEIC de iPhone), guarda el archivo
     * original tal cual, para no perder la evidencia.
     */
    private function _guardarFotoWebp(\CodeIgniter\Http\Files\UploadedFile $file, string $rutaDestino): ?string
    {
        if (!$file->isValid() || $file->hasMoved()) {
            return null;
        }

        $datos = @file_get_contents($file->getTempName());
        $img   = $datos !== false ? @imagecreatefromstring($datos) : false;

        if (!$img) {
            $nombre = $file->getRandomName();
            $file->move($rutaDestino, $nombre);
            return $nombre;
        }

        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $nombre = pathinfo($file->getRandomName(), PATHINFO_FILENAME) . '.webp';
        $ok     = imagewebp($img, $rutaDestino . $nombre, 80);
        imagedestroy($img);

        return $ok ? $nombre : null;
    }

    public function reporteClientes()
    {
        $chk = requerirPermiso('ver_reportes_consignaciones');
        if ($chk !== true) return $chk;

        $db          = \Config\Database::connect();
        $sellerModel = new SellerModel();

        $filtros = [
            'fecha_inicio' => $this->request->getGet('fecha_inicio') ?: date('Y-m-01'),
            'fecha_fin'    => $this->request->getGet('fecha_fin')    ?: date('Y-m-d'),
            'vendedor_id'  => $this->request->getGet('vendedor_id')  ?: '',
        ];

        $sql   = "
            SELECT c.nombre AS cliente_nombre,
                   COUNT(DISTINCT ch.id)         AS total_notas,
                   COUNT(DISTINCT cf.factura_id) AS total_facturas,
                   COALESCE(SUM(fh.total_pagar), 0) AS total_facturado,
                   MIN(ch.fecha) AS primera_fecha,
                   MAX(ch.fecha) AS ultima_fecha
            FROM consignaciones_head ch
            INNER JOIN clientes c ON c.id = ch.cliente_id
            LEFT JOIN consignaciones_cierres cc ON cc.consignacion_id = ch.id
            LEFT JOIN consignaciones_cierres_facturas cf ON cf.cierre_id = cc.id
            LEFT JOIN facturas_head fh ON fh.id = cf.factura_id AND fh.anulada = 0
            WHERE ch.fecha >= ? AND ch.fecha <= ?";
        $binds = [$filtros['fecha_inicio'], $filtros['fecha_fin']];

        if ($filtros['vendedor_id']) { $sql .= ' AND ch.vendedor_id = ?'; $binds[] = $filtros['vendedor_id']; }

        $sql .= ' GROUP BY c.id, c.nombre ORDER BY total_facturado DESC';

        $clientes = $db->query($sql, $binds)->getResult();

        return view('consignaciones/reportes/clientes', [
            'clientes'   => $clientes,
            'filtros'    => $filtros,
            'vendedores' => $sellerModel->orderBy('seller', 'ASC')->findAll(),
        ]);
    }

    // ─────────────────────────────────────────────
    //  AJAX: buscar NEs elegibles para importar en pedido
    //  Criterios: mismo vendedor del usuario en sesión,
    //  estado = 'abierta', aprobacion_estado = 'aprobada',
    //  lotes_autorizados_por IS NOT NULL
    // ─────────────────────────────────────────────

    public function searchParaPedidoAjax()
    {
        // Modo reparación: la herramienta de corregir vinculación NE de una
        // NP ya facturada busca aquí para AGREGAR una NE a la vinculación, y
        // quien la usa puede no tener el permiso de crear pedidos ni el de
        // ver todos los vendedores — pero sí el de editar pedidos, que es el
        // que ya protege el acceso a esa herramienta.
        $modoReparacion = $this->request->getGet('modo') === 'reparacion' && tienePermiso('editar_pedidos');

        if (!$modoReparacion) {
            $chk = requerirPermiso('crear_pedidos');
            if ($chk !== true) return $this->response->setJSON(['results' => []]);
        }

        $session       = session();
        $db            = \Config\Database::connect();
        $puedeVerTodos = tienePermiso('ver_documentos_todos_vendedores') || $modoReparacion;

        $q              = trim($this->request->getGet('q') ?? '');
        $vendedorFiltro = (int)($this->request->getGet('vendedor_id') ?? 0);

        $builder = $db->table('consignaciones_head')
            ->select('consignaciones_head.id, consignaciones_head.numero, consignaciones_head.vendedor_id,
                      pacientes.nombre AS paciente_nombre, sellers.seller AS vendedor_nombre')
            ->join('pacientes', 'pacientes.id = consignaciones_head.paciente_id', 'left')
            ->join('sellers', 'sellers.id = consignaciones_head.vendedor_id', 'left')
            ->where('consignaciones_head.estado', 'abierta')
            ->where('consignaciones_head.aprobacion_estado', 'aprobada')
            ->where('consignaciones_head.lotes_autorizados_por IS NOT NULL', null, false)
            ->orderBy('consignaciones_head.id', 'DESC')
            ->limit(50);

        if ($puedeVerTodos) {
            // Con el permiso, se pueden ver (y opcionalmente filtrar) las NE
            // de cualquier vendedor; sin filtro, se muestran todas.
            if ($vendedorFiltro) {
                $builder->where('consignaciones_head.vendedor_id', $vendedorFiltro);
            }
        } else {
            // Comportamiento original: solo las NE del propio vendedor.
            $seller = $db->table('sellers')
                ->join('users', 'users.seller_id = sellers.id')
                ->where('users.id', $session->get('id'))
                ->select('sellers.id')
                ->get()->getRow();

            if (!$seller) {
                return $this->response->setJSON(['results' => []]);
            }

            $builder->where('consignaciones_head.vendedor_id', $seller->id);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('consignaciones_head.numero', $q)
                ->orLike('pacientes.nombre', $q)
                ->groupEnd();
        }

        $rows    = $builder->get()->getResult();
        $results = [];
        foreach ($rows as $row) {
            // Si ya no queda nada pendiente de pedir en esta NE (todo está
            // comprometido en otra Nota de Pedido activa, facturada o no),
            // no se ofrece como opción en el modal.
            if (!$this->_neTienePendiente((int)$row->id)) {
                continue;
            }

            $label = $row->numero;
            if (!empty($row->paciente_nombre)) {
                $label .= ' — ' . $row->paciente_nombre;
            }

            $results[] = [
                'id'                   => $row->id,
                'text'                 => $label,
                'vendedor_id'          => (int)$row->vendedor_id,
                'vendedor_nombre'      => $row->vendedor_nombre,
                'porcentaje_pendiente' => $this->_porcentajePendienteNE((int)$row->id),
            ];
        }

        return $this->response->setJSON([
            'results'         => $results,
            'puede_ver_todos' => $puedeVerTodos,
        ]);
    }

    /**
     * Porcentaje del total de la NE que todavía no se ha pasado a ninguna
     * Nota de Pedido activa (lo que aún "falta pasar a NP"). Se calcula
     * sobre la cantidad de cada producto de la NE menos lo comprometido en
     * NPs activas para ese mismo producto (_comprometidoPorProductoNE, que
     * ya descuenta créditos por nota de crédito y resuelve a qué NE
     * pertenece cada línea cuando una NP abarca varias).
     */
    private function _porcentajePendienteNE(int $consignacionId): float
    {
        $db = \Config\Database::connect();

        $detalles = $db->table('consignaciones_detalles')
            ->select('producto_id, cantidad')
            ->where('consignacion_id', $consignacionId)
            ->get()->getResult();

        if (empty($detalles)) {
            return 0.0;
        }

        $comprometidoPorProducto = $this->_comprometidoPorProductoNE($consignacionId);

        $total       = 0.0;
        $comprometido = 0.0;
        foreach ($detalles as $d) {
            $cantidad = (float)$d->cantidad;
            $total += $cantidad;
            $comprometido += min($cantidad, $comprometidoPorProducto[(int)$d->producto_id] ?? 0.0);
        }

        if ($total <= 0.0001) {
            return 0.0;
        }

        return round((($total - $comprometido) / $total) * 100, 1);
    }

    // ─────────────────────────────────────────────
    //  Helpers: disponibilidad de una NE para Notas de Pedido
    // ─────────────────────────────────────────────

    /**
     * Cantidad ya comprometida por producto_id en Notas de Pedido activas
     * (no anuladas, pendientes o facturadas) que referencian esta NE.
     *
     * Dos correcciones sobre la lógica original (que solo sumaba
     * pedidos_detalles.cantidad sin más):
     *
     * 1) Si la NP está vinculada a varias NE (consignacion_ids) y el mismo
     *    producto existe en más de una, una línea solo cuenta como
     *    comprometida en la NE que realmente aportó el lote consumido —
     *    mismo criterio FIFO (_neAportoProductoANp) que ya se usa en el
     *    reporte NE-productos y en las sugerencias de cierre. Sin esto, el
     *    mismo producto se contaba como comprometido en NE que nunca lo
     *    surtieron.
     *
     * 2) Si a la factura de esa NP le aplicaron después una nota de crédito
     *    (tipo_dte 05) que acredita de vuelta parte de ese producto, la
     *    cantidad acreditada se resta y vuelve a quedar disponible para una
     *    NP nueva. Si la nota de crédito se anula, deja de contar sola
     *    (mismo filtro fh_nc.anulada = 0 que ya usa el resto del sistema
     *    para "deshacer" al invalidar un documento) — no hace falta
     *    revertir nada aparte.
     *
     * @return array<int, float> producto_id => cantidad
     */
    /**
     * Cantidad por producto ya comprometida en Notas de Pedido ACTIVAS (no
     * anuladas) vinculadas a esta NE — "vivas" (pendientes) y "finalizadas"
     * (ya facturadas) por igual, ya que ambas siguen tomando stock de la NE.
     * $excluirPedidoId permite ignorar una NP puntual (p. ej. al editarla,
     * para no contar sus propias líneas como "ya comprometidas contra sí
     * misma" y bloquear erróneamente su propio guardado).
     */
    public function _comprometidoPorProductoNE(int $consignacionId, int $excluirPedidoId = 0): array
    {
        $db = \Config\Database::connect();

        $sql = "
            SELECT
                pd.producto_id,
                pd.cantidad,
                ph.id AS pedido_id,
                ph.factura_id,
                ph.consignacion_id  AS ph_consignacion_id,
                ph.consignacion_ids AS ph_consignacion_ids
            FROM pedidos_detalles pd
            INNER JOIN pedidos_head ph ON ph.id = pd.pedido_id
            WHERE ph.anulada = 0
              AND (
                  ph.consignacion_id = ?
                  OR (ph.consignacion_ids IS NOT NULL AND JSON_CONTAINS(ph.consignacion_ids, JSON_QUOTE(?)))
              )
        ";
        $binds = [$consignacionId, (string)$consignacionId];

        if ($excluirPedidoId > 0) {
            $sql .= ' AND ph.id != ?';
            $binds[] = $excluirPedidoId;
        }

        $rows = $db->query($sql, $binds)->getResult();

        $creditos = $db->query("
            SELECT
                fh_orig.id          AS factura_original_id,
                p2.id                AS producto_id,
                SUM(fd_nc.cantidad)  AS cantidad_acreditada
            FROM facturas_head fh_nc
            INNER JOIN factura_detalles fd_nc ON fd_nc.factura_id = fh_nc.id
            INNER JOIN productos p2           ON p2.codigo = fd_nc.codigo
            INNER JOIN facturas_head fh_orig  ON fh_orig.codigo_generacion = fh_nc.codigo_generacion_relacionado
            WHERE fh_nc.tipo_dte = '05' AND fh_nc.anulada = 0
            GROUP BY fh_orig.id, p2.id
        ")->getResult();

        $creditoPorFacturaProducto = [];
        foreach ($creditos as $c) {
            $creditoPorFacturaProducto[(int)$c->factura_original_id][(int)$c->producto_id] = (float)$c->cantidad_acreditada;
        }

        $comprometido = [];
        foreach ($rows as $row) {
            $pid = (int)$row->producto_id;

            $neIds = [];
            if ($row->ph_consignacion_id) $neIds[] = (int)$row->ph_consignacion_id;
            if ($row->ph_consignacion_ids) {
                $decoded = json_decode($row->ph_consignacion_ids, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $nid) {
                        $nid = (int)$nid;
                        if ($nid && !in_array($nid, $neIds, true)) $neIds[] = $nid;
                    }
                }
            }

            if (!$this->_neAportoProductoANp($consignacionId, (int)$row->pedido_id, $pid, $neIds)) {
                continue;
            }

            $cantidad = (float)$row->cantidad;
            if ($row->factura_id) {
                $cantidad -= $creditoPorFacturaProducto[(int)$row->factura_id][$pid] ?? 0.0;
            }

            $comprometido[$pid] = ($comprometido[$pid] ?? 0.0) + $cantidad;
        }

        foreach ($comprometido as &$c) {
            $c = max(0.0, $c);
        }
        unset($c);

        return $comprometido;
    }

    /**
     * True si al menos un producto de la NE todavía tiene cantidad
     * disponible para incluir en una Nota de Pedido nueva.
     */
    private function _neTienePendiente(int $consignacionId): bool
    {
        $db = \Config\Database::connect();

        $detalles = $db->table('consignaciones_detalles')
            ->select('producto_id, cantidad')
            ->where('consignacion_id', $consignacionId)
            ->get()->getResult();

        if (empty($detalles)) {
            return false;
        }

        $comprometidoPorProducto = $this->_comprometidoPorProductoNE($consignacionId);

        foreach ($detalles as $d) {
            $comprometido = $comprometidoPorProducto[(int)$d->producto_id] ?? 0.0;
            if (round((float)$d->cantidad - $comprometido, 4) > 0.0001) {
                return true;
            }
        }

        return false;
    }

    // ─────────────────────────────────────────────
    //  AJAX: productos de una NE para importar en pedido
    // ─────────────────────────────────────────────

    public function productosParaPedidoAjax(int $id)
    {
        $chk = requerirPermiso('crear_pedidos');
        if ($chk !== true) return $this->response->setJSON(['success' => false, 'message' => 'Sin permiso.']);

        $session = session();
        $db      = \Config\Database::connect();

        // Modo reparación: la herramienta de corregir vinculación NE de una
        // NP ya facturada necesita poder apuntar a una NE YA CERRADA (o sin
        // aprobar/sin lotes autorizados) — es, al fin y al cabo, lo que se
        // está arreglando. Solo se habilita con permiso de editar pedidos.
        $modoReparacion = $this->request->getGet('modo') === 'reparacion' && tienePermiso('editar_pedidos');
        $puedeVerTodos  = tienePermiso('ver_documentos_todos_vendedores') || $modoReparacion;

        $builderNE = $db->table('consignaciones_head')->where('id', $id);
        if (!$modoReparacion) {
            $builderNE->where('estado', 'abierta')
                ->where('aprobacion_estado', 'aprobada')
                ->where('lotes_autorizados_por IS NOT NULL', null, false);
        }

        if (!$puedeVerTodos) {
            // Comportamiento original: solo NE del propio vendedor.
            $seller = $db->table('sellers')
                ->join('users', 'users.seller_id = sellers.id')
                ->where('users.id', $session->get('id'))
                ->select('sellers.id')
                ->get()->getRow();

            if (!$seller) {
                return $this->response->setJSON(['success' => false, 'message' => 'Usuario sin vendedor asignado.']);
            }

            $builderNE->where('vendedor_id', $seller->id);
        }

        $ne = $builderNE->get()->getRow();

        if (!$ne) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nota de envío no válida o no disponible.']);
        }

        // Cliente
        $clienteRow = $ne->cliente_id
            ? $db->table('clientes')->select('id, nombre, nrc')->where('id', $ne->cliente_id)->get()->getRow()
            : null;

        // Doctor
        $doctorRow = $ne->doctor_id
            ? $db->table('doctores')->select('id, nombre')->where('id', $ne->doctor_id)->get()->getRow()
            : null;

        // Paciente
        $pacienteRow = $ne->paciente_id
            ? $db->table('pacientes')->select('id, nombre, identificacion')->where('id', $ne->paciente_id)->get()->getRow()
            : null;

        // Detalles con lotes
        $detalles = $db->table('consignaciones_detalles cd')
            ->select('cd.id AS detalle_id, cd.producto_id, cd.cantidad, cd.precio_unitario, p.codigo, p.descripcion')
            ->join('productos p', 'p.id = cd.producto_id')
            ->where('cd.consignacion_id', $id)
            ->get()->getResult();

        // Cantidad ya comprometida en otras Notas de Pedido activas (no
        // anuladas) que también referencian esta NE, para no volver a
        // ofrecer lo que ya se pidió antes. Las NP no registran de qué lote
        // específico salió cada unidad, así que el descuento en los lotes
        // se hace en el mismo orden en que se listan (FIFO). En modo
        // reparación se excluye la propia NP que se está corrigiendo, para
        // que sus líneas actuales no cuenten como "ya comprometidas" contra
        // la NE a la que justamente se la está volviendo a vincular.
        $excluirPedidoId         = $modoReparacion ? (int)($this->request->getGet('excluir_pedido_id') ?: 0) : 0;
        $comprometidoPorProducto = $this->_comprometidoPorProductoNE($id, $excluirPedidoId);

        $productos = [];
        foreach ($detalles as $d) {
            $loteRows = $db->table('consignacion_detalle_lotes cdl')
                ->select('cl.numero_lote, cl.fecha_vencimiento, cdl.cantidad')
                ->join('consignacion_lotes cl', 'cl.id = cdl.lote_id')
                ->where('cdl.detalle_id', $d->detalle_id)
                ->get()->getResult();

            $comprometido      = $comprometidoPorProducto[(int)$d->producto_id] ?? 0.0;
            $cantidadPendiente = max(0.0, round((float)$d->cantidad - $comprometido, 4));

            // Ya se pidió todo lo disponible de este producto en esta NE: se
            // sigue mostrando (para que se vea que el producto existe en la
            // NE y por qué no se puede volver a pedir), pero muteado — el
            // frontend lo deshabilita con 'agotado'.
            if ($cantidadPendiente <= 0.0001) {
                $productos[] = [
                    'producto_id'     => (int)$d->producto_id,
                    'producto_text'   => trim(($d->codigo ?? '') . ' — ' . $d->descripcion),
                    'cantidad'        => 0,
                    'precio_unitario' => (float)$d->precio_unitario,
                    'lotes'           => [],
                    'agotado'         => true,
                ];
                continue;
            }

            $restanteAConsumir = $comprometido;
            $lotes = [];
            foreach ($loteRows as $l) {
                $cantidadLote = (float)$l->cantidad;
                if ($restanteAConsumir > 0.0001) {
                    $consumo = min($cantidadLote, $restanteAConsumir);
                    $cantidadLote      -= $consumo;
                    $restanteAConsumir -= $consumo;
                }
                if ($cantidadLote > 0.0001) {
                    $lotes[] = [
                        'numero_lote'      => $l->numero_lote,
                        'fecha_vencimiento' => $l->fecha_vencimiento,
                        'cantidad'         => round($cantidadLote, 4),
                    ];
                }
            }

            $productos[] = [
                'producto_id'     => (int)$d->producto_id,
                'producto_text'   => trim(($d->codigo ?? '') . ' — ' . $d->descripcion),
                'cantidad'        => $cantidadPendiente,
                'precio_unitario' => (float)$d->precio_unitario,
                'lotes'           => $lotes,
                'agotado'         => false,
            ];
        }

        return $this->response->setJSON([
            'success'   => true,
            'numero'    => $ne->numero,
            'cliente'   => $clienteRow ? [
                'id'   => (int)$clienteRow->id,
                'text' => $clienteRow->nombre,
                'nrc'  => $clienteRow->nrc ?? '',
            ] : null,
            'doctor'    => $doctorRow ? [
                'id'   => (int)$doctorRow->id,
                'text' => $doctorRow->nombre,
            ] : null,
            'paciente'  => $pacienteRow ? [
                'id'   => (int)$pacienteRow->id,
                'text' => $pacienteRow->nombre . (!empty($pacienteRow->identificacion) ? ' | ' . $pacienteRow->identificacion : ''),
            ] : null,
            'productos' => $productos,
        ]);
    }
}

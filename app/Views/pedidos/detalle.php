<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>

<?php
if (!function_exists('_nlUnidades')) {
    function _nlUnidades(int $n): string {
        $u = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
              'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis',
              'diecisiete', 'dieciocho', 'diecinueve', 'veinte', 'veintiún',
              'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis',
              'veintisiete', 'veintiocho', 'veintinueve'];
        $d = ['', '', 'veinte', 'treinta', 'cuarenta', 'cincuenta',
              'sesenta', 'setenta', 'ochenta', 'noventa'];
        $c = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
              'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];
        if ($n < 30)   return $u[$n];
        if ($n < 100)  { $r = $n % 10; return $r === 0 ? $d[intdiv($n,10)] : $d[intdiv($n,10)] . ' y ' . $u[$r]; }
        if ($n === 100) return 'cien';
        if ($n < 1000) { $r = $n % 100; return $r === 0 ? $c[intdiv($n,100)] : $c[intdiv($n,100)] . ' ' . _nlUnidades($r); }
        if ($n < 2000) { $r = $n % 1000; return 'mil' . ($r === 0 ? '' : ' ' . _nlUnidades($r)); }
        if ($n < 1000000) { $m = intdiv($n,1000); $r = $n % 1000; return _nlUnidades($m) . ' mil' . ($r === 0 ? '' : ' ' . _nlUnidades($r)); }
        if ($n < 2000000) { $r = $n % 1000000; return 'un millón' . ($r === 0 ? '' : ' ' . _nlUnidades($r)); }
        $m = intdiv($n,1000000); $r = $n % 1000000;
        return _nlUnidades($m) . ' millones' . ($r === 0 ? '' : ' ' . _nlUnidades($r));
    }
    function numero_a_letras(float $monto): string {
        $entero   = (int) floor(abs($monto));
        $centavos = (int) round((abs($monto) - $entero) * 100);
        return ucfirst(_nlUnidades($entero)) . ' ' . str_pad($centavos, 2, '0', STR_PAD_LEFT) . '/100 dólares';
    }
    // fecha_vencimiento de los lotes es texto libre (ej. "08/2028", "Jun 2026"),
    // no una fecha real en BD. Solo se calcula "por vencer" cuando coincide con
    // el formato MM/AAAA; en cualquier otro caso se muestra el texto tal cual.
    function vencimiento_lote_info(?string $valor): array {
        $valor = trim((string)$valor);
        if ($valor === '') return ['texto' => '—', 'clase' => ''];

        if (preg_match('/^(\d{1,2})\/(\d{4})$/', $valor, $m) && (int)$m[1] >= 1 && (int)$m[1] <= 12) {
            $finDeMes = mktime(0, 0, 0, (int)$m[1] + 1, 0, (int)$m[2]); // último día de ese mes
            $diffDias = ($finDeMes - time()) / 86400;
            $clase    = $diffDias < 30 ? 'text-danger' : ($diffDias < 90 ? 'text-warning' : '');
            return ['texto' => $valor, 'clase' => $clase];
        }

        return ['texto' => $valor, 'clase' => ''];
    }
}
?>

<style>
    .box-totales { background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 6px; padding: 16px; }
    .box-totales .row-total { font-size: 1.05rem; font-weight: 700; }
    .log-entry { border-left: 3px solid #dee2e6; padding-left: 10px; margin-bottom: 8px; }
    .badge-estado-pendiente  { background:#ffc107; color:#000; }
    .badge-estado-facturada  { background:#28a745; color:#fff; }
    .badge-estado-anulada    { background:#dc3545; color:#fff; }

    .tbl-nice { border-collapse: separate; border-spacing: 0; width: 100%; border: 1px solid #e3e6ea; border-radius: .6rem; overflow: hidden; }
    .tbl-nice thead th { background: #343a40; color: #fff; font-weight: 600; font-size: .8rem; text-transform: uppercase; letter-spacing: .03em; padding: .55rem .7rem; border: 0; white-space: nowrap; }
    .tbl-nice tbody td { padding: .5rem .7rem; border: 0; border-top: 1px solid #eef0f2; vertical-align: middle; }
    .tbl-nice tbody tr:nth-child(even) { background: #f8f9fb; }
    .tbl-nice tbody tr:hover { background: #eef4ff; }
    .tbl-nice tfoot td { padding: .45rem .7rem; border: 0; border-top: 1px solid #e3e6ea; background: #fff; }
    .tbl-nice tfoot tr.tot td { background: #e8f0ff; font-size: 1.1rem; font-weight: 700; color: #0d6efd; }
    .tbl-nice .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }

    .pm-card { background: #fff; border: 1px solid #e3e6ea; border-left: 4px solid #17a2b8; border-radius: .6rem; padding: .6rem .8rem; margin-bottom: .5rem; }
    .pm-card .code { font-size: .75rem; color: #6c757d; font-weight: 600; }
    .pm-card .name { font-weight: 600; line-height: 1.2; margin: .1rem 0 .35rem; }
    .pm-card .nums { display: flex; justify-content: space-between; align-items: flex-end; font-size: .85rem; color: #495057; }
    .pm-card .sub { font-size: 1.1rem; font-weight: 700; color: #0d6efd; }
    .pm-card.lote { border-left-color: #6f42c1; }
    .pm-totales { background: #f1f5fb; border-radius: .6rem; padding: .6rem .9rem; }
    .pm-totales > div { display: flex; justify-content: space-between; padding: .1rem 0; }
    .pm-totales .grand { border-top: 1px solid #cfd8e6; margin-top: .3rem; padding-top: .4rem; font-weight: 700; font-size: 1.25rem; color: #0d6efd; }
    .pm-son { font-size: .78rem; font-style: italic; color: #6c757d; margin-top: .4rem; }
</style>

<div class="row">
    <div class="col-md-12">

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= session()->getFlashdata('success') ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= session()->getFlashdata('error') ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <div>
                    <h4 class="header-title mb-0 d-inline">
                        Nota de Pedido — <strong><?= esc($pedido->numero) ?></strong>
                    </h4>
                    &nbsp;
                    <?php
                    $badgeClass = [
                        'pendiente' => 'badge-estado-pendiente',
                        'facturada' => 'badge-estado-facturada',
                        'anulada'   => 'badge-estado-anulada',
                    ][$pedido->estado] ?? 'badge-secondary';
                    $badgeLabel = [
                        'pendiente' => 'Pendiente',
                        'facturada' => 'Facturada',
                        'anulada'   => 'Anulada',
                    ][$pedido->estado] ?? $pedido->estado;
                    ?>
                    <span class="badge <?= $badgeClass ?> px-2 py-1"><?= $badgeLabel ?></span>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($pedido->estado === 'pendiente' && tienePermiso('editar_pedidos')): ?>
                        <a href="<?= base_url('pedidos/' . $pedido->id . '/editar') ?>" class="btn btn-primary btn-sm mr-1">
                            <i class="fa-solid fa-pen"></i> Editar
                        </a>
                    <?php endif; ?>
                    <?php if ($pedido->estado !== 'anulada' && tienePermiso('anular_pedidos')): ?>
                        <button id="btnAnular" class="btn btn-danger btn-sm mr-1" data-id="<?= $pedido->id ?>" data-numero="<?= esc($pedido->numero) ?>">
                            <i class="fa-solid fa-ban"></i> Anular
                        </button>
                    <?php endif; ?>
                    <?php if ($pedido->estado !== 'anulada' && tienePermiso('editar_pedidos')): ?>
                        <button id="btnAsociarFactura" class="btn btn-success btn-sm mr-1">
                            <i class="fa-solid fa-link"></i>
                            <?= $pedido->estado === 'facturada' ? 'Cambiar Factura' : 'Asociar Factura' ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($pedido->estado === 'facturada' && (!empty($pedido->consignacion_id) || !empty($pedido->consignacion_ids)) && tienePermiso('editar_pedidos')): ?>
                        <a href="<?= base_url('pedidos/' . $pedido->id . '/editar-vinculacion') ?>" class="btn btn-outline-warning btn-sm mr-1" title="Corregir a qué nota(s) de envío pertenece esta NP">
                            <i class="fa-solid fa-link-slash"></i> Corregir vinculación NE
                        </a>
                    <?php endif; ?>
                    <a href="<?= base_url('pedidos/' . $pedido->id . '/imprimir') ?>" target="_blank" class="btn btn-outline-secondary btn-sm mr-1" title="Versión imprimible (doble copia)">
                        <i class="fa-solid fa-print"></i> Imprimir
                    </a>
                    <a href="<?= base_url('pedidos') ?>" class="btn btn-secondary btn-sm">
                        <i class="fa-solid fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>

            <div class="card-body">
                <div class="row mb-3">
                    <!-- Datos del cliente -->
                    <div class="col-md-5">
                        <div class="card border-0 bg-light">
                            <div class="card-body py-2 px-3">
                                <h6 class="mb-2 text-muted"><i class="fa-solid fa-user mr-1"></i> Cliente</h6>
                                <p class="mb-1"><strong><?= esc($pedido->cliente_nombre) ?></strong></p>
                                <?php if ($pedido->cliente_tipo_doc && $pedido->cliente_num_doc): ?>
                                    <p class="mb-1 small text-muted"><?= esc($pedido->cliente_tipo_doc) ?>: <?= esc($pedido->cliente_num_doc) ?></p>
                                <?php endif; ?>
                                <?php if ($pedido->cliente_nrc): ?>
                                    <p class="mb-1 small text-muted">NRC: <?= esc($pedido->cliente_nrc) ?></p>
                                <?php endif; ?>
                                <?php if ($pedido->cliente_telefono): ?>
                                    <p class="mb-1 small text-muted"><i class="fa-solid fa-phone mr-1"></i><?= esc($pedido->cliente_telefono) ?></p>
                                <?php endif; ?>
                                <?php if ($pedido->cliente_correo): ?>
                                    <p class="mb-1 small text-muted"><i class="fa-solid fa-envelope mr-1"></i><?= esc($pedido->cliente_correo) ?></p>
                                <?php endif; ?>
                                <?php if ($pedido->cliente_direccion): ?>
                                    <p class="mb-0 small text-muted"><i class="fa-solid fa-location-dot mr-1"></i><?= esc($pedido->cliente_direccion) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Datos del pedido -->
                    <div class="col-md-4">
                        <div class="card border-0 bg-light">
                            <div class="card-body py-2 px-3">
                                <h6 class="mb-2 text-muted"><i class="fa-solid fa-file-invoice mr-1"></i> Pedido</h6>
                                <p class="mb-1"><strong>Vendedor:</strong> <?= esc($pedido->vendedor_nombre) ?></p>
                                <p class="mb-1">
                                    <strong>Documento:</strong>
                                    <?php
                                    $docLabel = ['factura' => 'Factura', 'credito_fiscal' => 'Crédito Fiscal', 'nota_remision' => 'Nota de Remisión'];
                                    echo $docLabel[$pedido->tipo_documento] ?? esc($pedido->tipo_documento);
                                    ?>
                                </p>
                                <p class="mb-1">
                                    <strong>Pago:</strong>
                                    <?php if ($pedido->tipo_pago === 'credito'): ?>
                                        Crédito &mdash; <?= $pedido->dias_credito ?> días
                                    <?php else: ?>
                                        Contado
                                    <?php endif; ?>
                                </p>
                                <p class="mb-1"><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($pedido->created_at)) ?></p>
                                <?php if ($pedido->factura_numero): ?>
                                    <p class="mb-0">
                                        <strong>Factura:</strong>
                                        <a href="<?= base_url('facturas/' . $pedido->factura_id) ?>">
                                            <?= esc($pedido->factura_numero) ?>
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Totales -->
                    <div class="col-md-3">
                        <div class="box-totales">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Subtotal:</span>
                                <span>$<?= number_format($pedido->subtotal, 2) ?></span>
                            </div>
                            <?php if ($pedido->iva > 0): ?>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>IVA (13%):</span>
                                    <span>$<?= number_format($pedido->iva, 2) ?></span>
                                </div>
                            <?php endif; ?>
                            <hr class="my-1">
                            <div class="d-flex justify-content-between row-total">
                                <span>Total:</span>
                                <span class="text-primary">$<?= number_format($pedido->total, 2) ?></span>
                            </div>
                            <div class="mt-1" style="font-size:0.78rem;color:#555;font-style:italic;line-height:1.3;">
                                <?= numero_a_letras((float)$pedido->total) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($pedido->notas): ?>
                    <div class="alert alert-light border mb-3">
                        <strong><i class="fa-solid fa-note-sticky mr-1"></i>Notas:</strong> <?= nl2br(esc($pedido->notas)) ?>
                    </div>
                <?php endif; ?>

                <!-- Tabla de productos -->
                <h6 class="text-muted mb-2"><i class="fa-solid fa-box-open mr-1"></i> Productos
                    <span class="badge badge-secondary ml-1"><?= count($detalles) ?></span></h6>

                <!-- Móvil -->
                <div class="d-md-none">
                    <?php foreach ($detalles as $d): ?>
                        <div class="pm-card">
                            <div class="code"><?= esc($d->producto_codigo) ?></div>
                            <div class="name"><?= esc($d->producto_nombre) ?></div>
                            <div class="nums">
                                <span><strong><?= number_format($d->cantidad, 2) ?></strong> × $<?= number_format($d->precio_unitario, 2) ?></span>
                                <span class="sub">$<?= number_format($d->subtotal, 2) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="pm-totales">
                        <div><span>Subtotal</span><span>$<?= number_format($pedido->subtotal, 2) ?></span></div>
                        <?php if ($pedido->iva > 0): ?>
                            <div><span>IVA (13%)</span><span>$<?= number_format($pedido->iva, 2) ?></span></div>
                        <?php endif; ?>
                        <div class="grand"><span>Total</span><span>$<?= number_format($pedido->total, 2) ?></span></div>
                    </div>
                    <div class="pm-son"><strong>Son:</strong> <?= numero_a_letras((float)$pedido->total) ?></div>
                </div>

                <!-- Escritorio -->
                <div class="table-responsive d-none d-md-block">
                    <table class="tbl-nice">
                        <thead>
                            <tr>
                                <th style="width:50px">#</th>
                                <th>Código</th>
                                <th>Descripción</th>
                                <th class="num">Cantidad</th>
                                <th class="num">Precio Unit.</th>
                                <th class="num">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detalles as $i => $d): ?>
                                <tr>
                                    <td class="text-muted"><?= $i + 1 ?></td>
                                    <td><code><?= esc($d->producto_codigo) ?></code></td>
                                    <td><?= esc($d->producto_nombre) ?></td>
                                    <td class="num"><?= number_format($d->cantidad, 2) ?></td>
                                    <td class="num">$<?= number_format($d->precio_unitario, 2) ?></td>
                                    <td class="num font-weight-bold">$<?= number_format($d->subtotal, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="num">Subtotal:</td>
                                <td class="num font-weight-bold">$<?= number_format($pedido->subtotal, 2) ?></td>
                            </tr>
                            <?php if ($pedido->iva > 0): ?>
                                <tr>
                                    <td colspan="5" class="num">IVA (13%):</td>
                                    <td class="num font-weight-bold">$<?= number_format($pedido->iva, 2) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr class="tot">
                                <td colspan="5" class="num">Total:</td>
                                <td class="num">$<?= number_format($pedido->total, 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="6" class="text-muted small" style="font-style:italic;">
                                    <strong>Son:</strong> <?= numero_a_letras((float)$pedido->total) ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <!-- Lotes de NE asociada -->
                <?php if (!empty($lotesNE)): ?>
                <h6 class="text-muted mt-4 mb-2">
                    <i class="fa-solid fa-tags mr-1"></i> Lotes de la Nota de Envío
                </h6>
                <!-- Móvil -->
                <div class="d-md-none mb-3">
                    <?php foreach ($lotesNE as $l): $venc = vencimiento_lote_info($l->fecha_vencimiento); ?>
                        <div class="pm-card lote">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge badge-secondary"><?= esc($l->ne_numero) ?></span>
                                <span class="code"><?= esc($l->producto_codigo) ?></span>
                            </div>
                            <div class="name mt-1"><?= esc($l->producto_nombre) ?></div>
                            <div class="nums">
                                <span>Lote <strong><?= esc($l->numero_lote) ?></strong><br>
                                    <small class="<?= $venc['clase'] ?>"><?= esc($venc['texto']) ?></small></span>
                                <span class="sub" style="color:#6f42c1;"><?= number_format((float)$l->cantidad, 2) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Escritorio -->
                <div class="table-responsive mb-3 d-none d-md-block">
                    <table class="tbl-nice">
                        <thead>
                            <tr>
                                <th>NE</th>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Lote</th>
                                <th>Vencimiento</th>
                                <th class="num">Cantidad</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($lotesNE as $l): $venc = vencimiento_lote_info($l->fecha_vencimiento); ?>
                            <tr>
                                <td><span class="badge badge-secondary"><?= esc($l->ne_numero) ?></span></td>
                                <td><code><?= esc($l->producto_codigo) ?></code></td>
                                <td><?= esc($l->producto_nombre) ?></td>
                                <td><strong><?= esc($l->numero_lote) ?></strong></td>
                                <td><span class="<?= $venc['clase'] ?>"><?= esc($venc['texto']) ?></span></td>
                                <td class="num font-weight-bold"><?= number_format((float)$l->cantidad, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Log de actividad -->
                <h6 class="text-muted mt-4 mb-2"><i class="fa-solid fa-clock-rotate-left mr-1"></i> Actividad</h6>
                <?php if (empty($log)): ?>
                    <p class="text-muted small">Sin actividad registrada.</p>
                <?php else: ?>
                    <?php foreach ($log as $entry): ?>
                        <div class="log-entry">
                            <span class="fw-bold small"><?= esc($entry->accion) ?></span>
                            <?php if ($entry->detalle): ?>
                                <span class="text-muted small"> — <?= esc($entry->detalle) ?></span>
                            <?php endif; ?>
                            <br>
                            <span class="text-muted" style="font-size:0.78rem;">
                                <?= esc($entry->user_nombre) ?> — <?= date('d/m/Y H:i', strtotime($entry->created_at)) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Asociar Factura (mejorado) -->
<div class="modal fade" id="modalFactura" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <div class="modal-header" style="background:#1a7f5a;color:#fff;">
                <div>
                    <h5 class="modal-title mb-0">
                        <i class="fa-solid fa-link mr-2"></i>
                        <?= $pedido->estado === 'facturada' ? 'Cambiar Factura' : 'Asociar Factura' ?>
                    </h5>
                    <small style="opacity:.85;">
                        Cliente: <strong><?= esc($pedido->cliente_nombre) ?></strong>
                    </small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" style="opacity:1;">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body pb-2">

                <!-- Buscador -->
                <div class="input-group input-group-sm mb-3">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-white">
                            <i class="fa-solid fa-magnifying-glass text-muted"></i>
                        </span>
                    </div>
                    <input type="text" id="buscarFactura" class="form-control"
                           placeholder="Filtrar por número de control…">
                    <div class="input-group-append">
                        <span class="input-group-text bg-white text-muted small" id="contadorFacturas"></span>
                    </div>
                </div>

                <!-- Estados del contenedor -->
                <div id="facturaListContainer" style="max-height:380px;overflow-y:auto;border:1px solid #dee2e6;border-radius:4px;">

                    <div id="facturaLoading" class="text-center py-5">
                        <i class="fa-solid fa-spinner fa-spin fa-2x text-muted"></i>
                        <p class="text-muted mt-2 mb-0 small">Cargando facturas disponibles…</p>
                    </div>

                    <table class="table table-sm table-hover mb-0 d-none" id="tablaFacturas">
                        <thead class="table-light" style="position:sticky;top:0;z-index:1;">
                            <tr>
                                <th style="width:36px;"></th>
                                <th>Correlativo</th>
                                <th>Tipo</th>
                                <th>Número de control</th>
                                <th>Fecha</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyFacturas"></tbody>
                    </table>

                    <div id="facturaVacio" class="text-center py-5 d-none">
                        <i class="fa-solid fa-inbox fa-2x text-muted"></i>
                        <p class="text-muted mt-2 mb-0 small">No hay facturas disponibles sin asociar para este cliente.</p>
                    </div>

                </div>

                <!-- Alerta de error AJAX -->
                <div id="facturaAjaxError" class="alert alert-danger alert-sm mt-2 mb-0 d-none" style="font-size:.84rem;"></div>

                <!-- Factura seleccionada -->
                <div id="facturaSeleccionada" class="d-none mt-3 p-2 rounded"
                     style="background:#e8f5e9;border:1px solid #a5d6a7;font-size:.86rem;">
                    <i class="fa-solid fa-circle-check text-success mr-1"></i>
                    <strong>Seleccionada:</strong>
                    <span id="facturaSelText" class="ml-1"></span>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success btn-sm" id="btnConfirmarFactura" disabled>
                    <i class="fa-solid fa-link"></i> Confirmar asociación
                </button>
            </div>

        </div>
    </div>
</div>

<script>
$(function () {

    // ── Anular ─────────────────────────────────────────────────────────────
    $('#btnAnular').on('click', function () {
        const id     = $(this).data('id');
        const numero = $(this).data('numero');
        Swal.fire({
            title: '¿Anular nota?',
            html: `¿Está seguro de anular <strong>${numero}</strong>?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, anular',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
        }).then(r => {
            if (!r.isConfirmed) return;
            fetch(`<?= base_url('pedidos') ?>/${id}/anular`, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Content-Type': 'application/json',
                },
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Anulada', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        });
    });

    // ── Asociar factura ────────────────────────────────────────────────────
    let facturaIdSel  = null;
    let listaFacturas = [];

    function renderFacturas(lista) {
        const tbody = $('#tbodyFacturas').empty();
        $('#contadorFacturas').text(lista.length + ' encontradas');

        if (lista.length === 0) {
            $('#tablaFacturas').addClass('d-none');
            $('#facturaVacio').removeClass('d-none');
            return;
        }
        $('#facturaVacio').addClass('d-none');
        lista.forEach(f => {
            const sigla = f.sigla
                ? `<span class="badge badge-info mr-1">${f.sigla}</span>`
                : '';
            tbody.append(`
                <tr class="fila-factura" data-id="${f.id}" style="cursor:pointer;">
                    <td class="text-center text-muted">
                        <i class="fa-regular fa-circle fila-check"></i>
                    </td>
                    <td><span class="badge badge-dark">${f.correlativo}</span></td>
                    <td>${sigla}</td>
                    <td class="small text-monospace">${f.numero}</td>
                    <td class="small">${f.fecha}</td>
                    <td class="text-right font-weight-bold">$${f.total}</td>
                </tr>
            `);
        });
        $('#tablaFacturas').removeClass('d-none');
    }

    function resetModal() {
        facturaIdSel = null;
        listaFacturas = [];
        $('#buscarFactura').val('');
        $('#contadorFacturas').text('');
        $('#tablaFacturas').addClass('d-none');
        $('#tbodyFacturas').empty();
        $('#facturaVacio').addClass('d-none');
        $('#facturaAjaxError').addClass('d-none').text('');
        $('#facturaSeleccionada').addClass('d-none');
        $('#facturaSelText').text('');
        $('#btnConfirmarFactura').prop('disabled', true);
        $('#facturaLoading').removeClass('d-none');
    }

    $('#btnAsociarFactura').on('click', function () {
        resetModal();
        $('#modalFactura').modal('show');

        fetch(`<?= base_url('pedidos/facturas-cliente/' . $pedido->cliente_id) ?>?pedido_id=<?= $pedido->id ?>`)
            .then(r => r.json())
            .then(data => {
                listaFacturas = data.results || [];
                $('#facturaLoading').addClass('d-none');
                renderFacturas(listaFacturas);
            })
            .catch(() => {
                $('#facturaLoading').addClass('d-none');
                $('#facturaAjaxError').removeClass('d-none').text('Error al cargar las facturas. Intente de nuevo.');
            });
    });

    // Seleccionar fila
    $(document).on('click', '.fila-factura', function () {
        const id = parseInt($(this).data('id'));
        const f  = listaFacturas.find(x => parseInt(x.id) === id);
        if (!f) return;

        $('.fila-factura').removeClass('table-success')
            .find('.fila-check').removeClass('fa-check-circle text-success').addClass('fa-circle');
        $(this).addClass('table-success')
            .find('.fila-check').removeClass('fa-circle').addClass('fa-check-circle text-success');

        facturaIdSel = id;
        $('#facturaSelText').text(f.correlativo + '  ·  ' + f.numero + '  ·  $' + f.total);
        $('#facturaSeleccionada').removeClass('d-none');
        $('#btnConfirmarFactura').prop('disabled', false);
    });

    // Filtro de búsqueda en tiempo real
    $('#buscarFactura').on('input', function () {
        const q = $(this).val().toLowerCase().trim();
        const filtradas = q
            ? listaFacturas.filter(f => f.numero.toLowerCase().includes(q))
            : listaFacturas;

        // Deselect si el ítem actual ya no está en la lista filtrada
        if (facturaIdSel && !filtradas.find(f => parseInt(f.id) === facturaIdSel)) {
            facturaIdSel = null;
            $('#facturaSeleccionada').addClass('d-none');
            $('#btnConfirmarFactura').prop('disabled', true);
        }
        renderFacturas(filtradas);

        // Re-highlight si sigue seleccionado
        if (facturaIdSel) {
            $(`.fila-factura[data-id="${facturaIdSel}"]`)
                .addClass('table-success')
                .find('.fila-check').removeClass('fa-circle').addClass('fa-check-circle text-success');
        }
    });

    // Confirmar asociación
    $('#btnConfirmarFactura').on('click', function () {
        if (!facturaIdSel) return;
        const btn = $(this).prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Asociando…');

        fetch(`<?= base_url('pedidos/' . $pedido->id . '/asociar-factura') ?>`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ factura_id: facturaIdSel }),
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                $('#modalFactura').modal('hide');
                Swal.fire({
                    icon: 'success', title: 'Listo',
                    text: data.message, timer: 1800, showConfirmButton: false,
                }).then(() => location.reload());
            } else {
                $('#facturaAjaxError').removeClass('d-none').text(data.message);
                btn.prop('disabled', false).html('<i class="fa-solid fa-link"></i> Confirmar asociación');
            }
        })
        .catch(() => {
            $('#facturaAjaxError').removeClass('d-none').text('Error de conexión al asociar.');
            btn.prop('disabled', false).html('<i class="fa-solid fa-link"></i> Confirmar asociación');
        });
    });

});
</script>

<?= $this->endSection() ?>

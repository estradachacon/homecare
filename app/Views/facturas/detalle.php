<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>
<style>
    .swal2-container .select2-container .select2-selection--single {
        height: 42px !important;
        padding: 6px 10px;
        font-size: 15px;
    }

    .swal2-container .select2-selection__rendered {
        line-height: 28px !important;
    }

    .swal2-container .select2-selection__arrow {
        height: 40px !important;
    }

    .swal2-container .select2-container {
        width: 100% !important;
    }

    .invoice-detail-table th,
    .invoice-detail-table td,
    .invoice-payments-table th,
    .invoice-payments-table td,
    .invoice-remesas-table th,
    .invoice-remesas-table td {
        vertical-align: middle;
    }

    .invoice-print-toolbar {
        gap: .5rem;
    }

    .invoice-print-preview {
        background: #f6f8fb;
        border: 1px solid #dce3eb;
        border-radius: 6px;
        height: 720px;
        overflow: hidden;
    }

    .invoice-print-preview iframe {
        border: 0;
        height: 100%;
        width: 100%;
    }

    .invoice-qr-img {
        height: 126px;
        width: 126px;
    }

    @media (max-width: 767.98px) {
        .invoice-card {
            border: 0;
            box-shadow: none;
        }
        .invoice-header {
            display: block !important;
            padding: .85rem !important;
        }
        .invoice-title-wrap h4 {
            font-size: 1.1rem;
        }
        .invoice-summary-row {
            margin-top: .75rem;
        }
        .invoice-summary-row > [class*="col-"],
        .invoice-info-row > [class*="col-"] {
            margin-bottom: .75rem;
        }
        .invoice-card .card-body {
            padding: .85rem;
        }
        .invoice-print-preview {
            height: 560px;
        }
        .invoice-print-toolbar .btn {
            width: 100%;
        }
        .invoice-actions-col,
        .invoice-totals-col {
            margin-bottom: 1rem;
        }
        #btnAnularFactura,
        .invoice-collapse-btn {
            width: 100%;
        }
        .invoice-table-wrap {
            overflow: visible;
        }
        .invoice-mobile-table {
            border-collapse: separate;
            border-spacing: 0 .75rem;
        }
        .invoice-mobile-table thead {
            display: none;
        }
        .invoice-mobile-table,
        .invoice-mobile-table tbody,
        .invoice-mobile-table tr,
        .invoice-mobile-table td {
            display: block;
            width: 100%;
        }
        .invoice-mobile-table tbody tr {
            border: 1px solid #e5e9f0;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(31, 41, 55, .06);
            overflow: hidden;
        }
        .invoice-mobile-table tbody tr.table-danger {
            background: #fff7f7;
            border-color: #f1c3c3;
        }
        .invoice-mobile-table td {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            border-top: 1px solid #eef1f5 !important;
            padding: .55rem .75rem;
            text-align: right !important;
        }
        .invoice-mobile-table td:first-child {
            border-top: 0 !important;
            background: #f8fafc;
            font-weight: 700;
        }
        .invoice-mobile-table td::before {
            content: attr(data-label);
            color: #6c757d;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .02em;
            text-transform: uppercase;
            text-align: left;
            flex: 0 0 40%;
        }
        .invoice-mobile-table td > * {
            max-width: 60%;
        }
        .invoice-mobile-table .invoice-description {
            text-align: left !important;
            word-break: break-word;
        }
        .invoice-mobile-table tfoot,
        .invoice-mobile-table tfoot tr,
        .invoice-mobile-table tfoot th {
            display: block;
            width: 100%;
        }
        .invoice-mobile-table tfoot tr {
            border: 1px solid #d8e2f0;
            border-radius: 8px;
            background: #f8fafc;
            margin-bottom: .5rem;
            padding: .45rem .75rem;
            text-align: right;
        }
        .invoice-mobile-table tfoot th {
            border: 0 !important;
            padding: .15rem 0;
        }
    }
</style>
<?php
// Calcular subtotal desde los productos
$subtotalProductos = 0;

foreach ($detalles as $d) {
    $subtotalProductos += $d->cantidad * $d->precio_unitario;
}

// Determinar tipo de documento
$esCreditoFiscal  = ($factura->tipo_dte == '03');
$esSujetoExcluido = ($factura->tipo_dte == '14');
$ivaRete1         = (float)($factura->iva_rete1 ?? 0);

// IVA: usar el campo almacenado para no verse afectado por la retención
$ivaCalculado = 0;
$retencionRenta = 0;

if ($esCreditoFiscal) {
    $ivaCalculado = (float)($factura->total_iva ?? 0)
        ?: max(0, $factura->monto_total_operacion - $subtotalProductos);
}

if ($esSujetoExcluido) {
    $retencionRenta = max(0, $subtotalProductos - (float)$factura->total_pagar - $ivaRete1);
}

$tipoDoc         = dte_descripciones()[dte_siglas()[$factura->tipo_dte] ?? ''] ?? 'Documento';
$esTradicional   = ($factura->clase ?? '') === 'TRADICIONAL';
$numeroCorto     = !empty($factura->numero_control)
    ? substr($factura->numero_control, -6)
    : ($esTradicional ? substr($factura->correlativo ?? 'N/D', -6) : 'N/D');

$numeroCompleto  = $factura->numero_control ?? $factura->correlativo ?? 'N/D';
$pdfUrl = base_url('facturas/' . $factura->id . '/pdf');
$downloadPdfUrl = base_url('facturas/' . $factura->id . '/pdf?download=1');
$downloadJsonUrl = base_url('facturas/' . $factura->id . '/json');

// Tipo de venta (catalogo)
$tipoVenta = $factura->tipo_venta_nombre ?? null;
?>

<div class="row">
    <div class="col-md-12">
        <div class="card invoice-card">

            <!-- HEADER -->
            <div class="card-header d-flex justify-content-between invoice-header">

                <div class="invoice-title-wrap">
                    <h4 class="mb-0">
                        Factura
                        <span class="badge bg-info text-white ms-2">
                            <?= esc($numeroCorto) ?>
                        </span>
                        <?php if ($esTradicional): ?>
                            <span class="badge ms-1 text-white" style="background:#6f42c1;font-size:11px;letter-spacing:.5px;">
                                <i class="fas fa-file-alt me-1" style="font-size:10px;"></i>TRADICIONAL
                            </span>
                        <?php endif ?>
                    </h4>

                    <div class="fw-bold text-uppercase mt-1" style="letter-spacing: 1px;">
                        <?= esc($tipoDoc) ?>
                    </div>
                    <?php if (!empty($factura->codigo_generacion_relacionado)): ?>
                        <div class="mt-2 border rounded px-3 py-2 bg-light" style="max-width:340px;">
                            <div class="d-flex justify-content-between">

                                <small class="text-muted">
                                    Documento asociado
                                </small>

                                <?php if (!empty($facturaRelacionada)): ?>

                                    <a href="<?= base_url('facturas/' . $facturaRelacionada->id) ?>"
                                        class="btn btn-sm btn-outline-secondary">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="fw-bold">

                                <?php if (!empty($facturaRelacionada)): ?>

                                    <?php $siglaRelacionado = dte_siglas()[$facturaRelacionada->tipo_dte] ?? 'DOC'; ?>

                                    <?= esc($siglaRelacionado) ?>
                                    <?= substr($facturaRelacionada->numero_control, -6) ?>

                                <?php else: ?>

                                    N/D

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>
                    <?php if (!empty($notasCredito)): ?>

                        <div class="mt-2 border rounded px-3 py-2 bg-light" style="max-width:340px;">

                            <div class="d-flex justify-content-between">

                                <small class="text-muted">
                                    Nota<?= count($notasCredito) > 1 ? 's' : '' ?> de crédito aplicada<?= count($notasCredito) > 1 ? 's' : '' ?>
                                </small>

                                <span class="badge bg-warning text-dark">
                                    <?= count($notasCredito) ?>
                                </span>

                            </div>

                            <div class="mt-1">

                                <?php foreach ($notasCredito as $nc): ?>

                                    <div class="d-flex justify-content-between mb-1">

                                        <div class="fw-bold">

                                            <?php $siglaNC = dte_siglas()[$nc->tipo_dte] ?? 'NC'; ?>

                                            <?= esc($siglaNC) ?>
                                            <?= substr($nc->numero_control, -6) ?>

                                        </div>

                                        <a href="<?= base_url('facturas/' . $nc->id) ?>"
                                            class="btn btn-sm btn-outline-secondary">

                                            <i class="fa-solid fa-eye"></i>

                                        </a>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endif; ?>
                </div>

                <div class="row invoice-summary-row">
                    <!-- PANEL DOCUMENTO -->
                    <div class="col-md-6">
                        <div class="text-end border rounded px-3 py-2 bg-light h-100">

                            <small class="text-muted d-block">Correlativo</small>
                            <small class="text-muted d-block mt-1">
                                <?= esc($numeroCorto) ?>
                            </small>

                            <?php if (!empty($tipoVenta)): ?>
                                <div class="mt-2 d-flex">
                                    <small class="text-muted">
                                        Tipo de venta:
                                    </small>

                                    <span class="badge text-dark px-3 py-1 ml-auto"
                                        style="background: #9efdc9;">
                                        <?= esc($tipoVenta) ?>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <?php
                            $condicionOperacion = $factura->condicion_operacion ?? 1; // 1 por defecto contado
                            $esContado = $condicionOperacion == 1;

                            $diasCondicion = (!$esContado)
                                ? (int)($factura->plazo_credito ?? 0)
                                : 0;
                            ?>

                            <!-- CONDICIÓN DE PAGO -->
                            <div class="mt-2 d-flex">
                                <small class="text-muted">
                                    Condición:
                                </small>

                                <?php if ($esContado): ?>

                                    <span class="ml-auto text-muted fw-semibold">
                                        Contado
                                    </span>

                                <?php else: ?>

                                    <span class="ml-auto fw-semibold">
                                        Crédito <?= $diasCondicion ?> días
                                    </span>

                                <?php endif; ?>
                            </div>

                        </div>
                    </div>

                    <!-- PANEL FINANCIERO -->
                    <div class="col-md-6">
                        <div class="text-end border rounded px-3 py-2 bg-light h-100">

                            <?php
                            $saldoPendiente = $factura->saldo ?? 0;
                            $fechaEmision = strtotime($factura->fecha_emision);
                            $hoy = time();
                            $diasTranscurridos = floor(($hoy - $fechaEmision) / 86400);
                            ?>

                            <!-- ESTADO -->
                            <div class="d-flex align-items-center">
                                <small class="text-muted">Estado</small>

                                <?php if (($factura->anulada ?? 0) == 1): ?>

                                    <span class="badge text-dark px-3 py-1 ml-auto"
                                        style="background: #e65220;">
                                        <i class="fa-solid fa-ban me-1"></i> Anulada
                                    </span>

                                <?php elseif ($saldoPendiente == 0): ?>

                                    <span class="badge text-white px-3 py-1 ml-auto"
                                        style="background: #15913a;">
                                        <i class="fa-solid fa-check-circle me-1"></i> Pagada
                                    </span>

                                <?php else: ?>

                                    <span class="badge text-dark px-3 py-1 ml-auto"
                                        style="background: #fdda11;">
                                        Activa
                                    </span>

                                <?php endif; ?>
                            </div>

                            <?php if (!empty($factura->quedan) && $factura->quedan->anulado == 0): ?>

                                <div class="mt-2 d-flex align-items-center">

                                    <small class="text-muted">
                                        En Quedan
                                    </small>

                                    <a href="<?= base_url('quedans/' . $factura->quedan->id) ?>"
                                        class="badge text-white px-3 py-1 ml-auto"
                                        style="background:#6f42c1;">

                                        <?= esc($factura->quedan->numero_quedan) ?>

                                    </a>

                                </div>

                            <?php endif; ?>

                            <?php if (($factura->anulada ?? 0) == 0 && $saldoPendiente == 0 && !empty($factura->fecha_ultimo_pago)): ?>

                                <div class="mt-1 text-muted small text-end">
                                    Pagada el
                                    <strong>
                                        <?= date('d/m/Y', strtotime($factura->fecha_ultimo_pago)) ?>
                                    </strong>
                                </div>

                            <?php endif; ?>

                            <!-- SALDO -->
                            <div class="mt-2 d-flex align-items-center">
                                <small class="text-muted">Saldo pendiente</small>

                                <?php if (($factura->anulada ?? 0) == 1): ?>

                                    <span class="fw-bold text-muted ml-auto">—</span>

                                <?php else: ?>

                                    <span class="fw-bold fs-5 ml-auto
            <?= $saldoPendiente > 0 ? 'text-danger' : 'text-success' ?>">
                                        $<?= number_format($saldoPendiente, 2) ?>
                                    </span>

                                <?php endif; ?>
                            </div>

                            <!-- DÍAS TRANSCURRIDOS SOLO SI ES CRÉDITO -->
                            <?php if (!$esContado): ?>

                                <div class="mt-2 d-flex align-items-center">
                                    <small class="text-muted">Transcurrido</small>

                                    <span class="ml-auto 
            <?= $diasTranscurridos > $diasCondicion ? 'text-danger fw-bold' : '' ?>">
                                        <?= $diasTranscurridos ?> días
                                    </span>
                                </div>

                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            </div>

            <div class="card-body">

                <!-- INFO PRINCIPAL -->
                <div class="row mb-4 invoice-info-row">

                    <div class="col-md-8">
                        <div class="p-3 border rounded h-100">
                            <small class="text-muted">Cliente</small>
                            <div class="fw-semibold">
                                <strong><?= esc($factura->cliente) ?></strong>
                            </div>

                            <small class="text-muted mt-2 d-block">Vendedor</small>
                            <div class="fw-semibold">
                                <?php if (tienePermiso('editar_vendedor_en_detalle') && $factura->tipo_dte !== '05'): ?>

                                    <strong
                                        id="editarVendedorFactura"
                                        data-factura="<?= $factura->id ?>"
                                        style="cursor:pointer; border-bottom:1px dashed #999;"
                                        title="Cambiar vendedor">

                                        <?= esc($factura->vendedor ?? 'N/D') ?>

                                    </strong>

                                <?php elseif ($factura->tipo_dte === '05'): ?>

                                    <strong><?= esc($factura->vendedor ?? 'N/D') ?></strong>
                                    <small class="text-muted d-block" style="font-size:0.75rem;">
                                        Heredado de la factura original, no se puede cambiar aquí.
                                    </small>

                                <?php else: ?>

                                    <strong><?= esc($factura->vendedor ?? 'N/D') ?></strong>

                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 border rounded h-100">
                            <small class="text-muted">Fecha emisión</small>
                            <div class="fw-semibold">
                                <strong>
                                    <?= date('d/m/Y', strtotime($factura->fecha_emision)) ?>
                                </strong>
                            </div>

                            <small class="text-muted mt-2 d-block">Total factura</small>
                            <div class="fw-bold fs-5 text-success">
                                $<?= number_format($factura->total_pagar, 2) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TABLA DETALLES -->
                <div class="table-responsive invoice-table-wrap">
                    <table class="table table-bordered table-hover align-middle invoice-mobile-table invoice-detail-table">

                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Descripción</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($detalles as $d): ?>

                                <tr>
                                    <td data-label="#"><?= $d->num_item ?></td>

                                    <td data-label="Descripcion" class="invoice-description">
                                        <?= nl2br(esc($d->descripcion)) ?>
                                    </td>

                                    <td data-label="Cantidad" class="text-end">
                                        <?= number_format($d->cantidad, 2) ?>
                                    </td>

                                    <td data-label="Precio" class="text-end">
                                        $<?= number_format($d->precio_unitario, 2) ?>
                                    </td>

                                    <td data-label="Total" class="text-end">
                                        $<?= number_format($d->cantidad * $d->precio_unitario, 2) ?>
                                    </td>
                                </tr>

                            <?php endforeach ?>

                        </tbody>

                    </table>
                </div>

                <!-- BLOQUE TOTALES -->
                <div class="row mt-4 invoice-actions-row">

                    <!-- BOTÓN ANULAR -->
                    <div class="col-md-6 invoice-actions-col">

                        <?php if (tienePermiso('anular_factura') && ($factura->anulada ?? 0) == 0): ?>

                            <button
                                id="btnAnularFactura"
                                class="btn btn-outline-danger">
                                <i class="fa-solid fa-ban me-1"></i>
                                Anular factura
                            </button>

                        <?php elseif (($factura->anulada ?? 0) == 1): ?>

                            <div class="alert alert-danger text-center fs-3 fw-bold py-3">
                                <i class="fa-solid fa-ban me-2"></i>
                                FACTURA ANULADA
                            </div>

                        <?php endif; ?>

                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <?php if (tienePermiso('restaurar_factura') && ($factura->anulada ?? 0) == 1): ?>
                                <button type="button" id="btnRestaurarFactura" class="btn btn-outline-success">
                                    <i class="fa-solid fa-rotate-left me-1"></i> Revertir anulación
                                </button>
                            <?php endif; ?>
                            <?php if (tienePermiso('eliminar_factura')): ?>
                                <button type="button" id="btnEliminarFactura" class="btn btn-outline-dark">
                                    <i class="fa-solid fa-trash me-1"></i> Eliminar factura
                                </button>
                            <?php endif; ?>
                        </div>

                    </div>

                    <!-- TOTALES -->
                    <div class="col-md-4 offset-md-2 invoice-totals-col">

                        <table class="table table-borderless">

                            <tr>
                                <th class="text-end">Subtotal:</th>
                                <td class="text-end">
                                    $<?= number_format($subtotalProductos, 2) ?>
                                </td>
                            </tr>

                            <?php if ($esCreditoFiscal): ?>

                                <tr>
                                    <th class="text-end">IVA (13%):</th>
                                    <td class="text-end">
                                        $<?= number_format($ivaCalculado, 2) ?>
                                    </td>
                                </tr>

                            <?php endif; ?>

                            <?php if ($esSujetoExcluido && $retencionRenta > 0): ?>

                                <tr>
                                    <th class="text-end">Retención Renta (10%):</th>
                                    <td class="text-end text-danger">
                                        -$<?= number_format($retencionRenta, 2) ?>
                                    </td>
                                </tr>

                            <?php endif; ?>

                            <?php if ($ivaRete1 > 0): ?>

                                <tr>
                                    <th class="text-end text-danger">
                                        Retención IVA 1%
                                        <small class="d-block fw-normal text-muted" style="font-size:.75rem;">Gran Contribuyente</small>
                                    </th>
                                    <td class="text-end text-danger fw-semibold">
                                        -$<?= number_format($ivaRete1, 2) ?>
                                    </td>
                                </tr>

                            <?php endif; ?>

                            <tr class="border-top">
                                <th class="text-end fs-5">Total:</th>
                                <td class="text-end fs-5 fw-bold text-success">
                                    $<?= number_format($factura->total_pagar, 2) ?>
                                </td>
                            </tr>

                        </table>

                    </div>

                </div>

                <!-- OBSERVACIONES -->
                <?php if (!empty($factura->observaciones)): ?>
                    <div class="card mt-4">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">
                                <i class="fa-solid fa-sticky-note text-warning me-2"></i>
                                Notas/Observaciones
                            </h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">
                                <?= nl2br(esc($factura->observaciones)) ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- HISTORIAL DE PAGOS -->
                <div class="card mt-4">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between">
                        <div>
                            <h5 class="mb-0">
                                <i class="fa-solid fa-file-pdf text-danger mr-1"></i>
                                Imprimible de la factura
                            </h5>
                            <small class="text-muted">Vista formal con QR de consulta en Hacienda</small>
                        </div>
                        <div class="d-flex flex-wrap invoice-print-toolbar mt-4 mb-4 mt-md-0">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPrintInvoicePdf">
                                <i class="fa-solid fa-print mr-1"></i>
                                Imprimir
                            </button>
                            <a href="<?= esc($downloadPdfUrl) ?>" class="btn btn-danger btn-sm">
                                <i class="fa-solid fa-download mr-1"></i>
                                Descargar PDF
                            </a>
                            <a href="<?= esc($downloadJsonUrl) ?>" class="btn btn-outline-dark btn-sm">
                                <i class="fa-solid fa-code mr-1"></i>
                                Descargar JSON
                            </a>
                            <a href="<?= esc($consultaHaciendaUrl ?? '') ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm <?= empty($consultaHaciendaUrl) ? 'disabled' : '' ?>">
                                <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i>
                                Hacienda
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-3 mb-3 mb-lg-0">
                                <div class="border rounded p-3 h-100 text-center">
                                    <?php if (!empty($qrHaciendaDataUri)): ?>
                                        <img src="<?= esc($qrHaciendaDataUri) ?>" class="invoice-qr-img mb-2" alt="QR Hacienda">
                                    <?php else: ?>
                                        <div class="text-muted py-4">QR no disponible</div>
                                    <?php endif; ?>
                                    <small class="text-muted d-block">Consulta publica MH</small>
                                    <div class="small mt-2 text-break">
                                        <?= esc($consultaHaciendaUrl ?: 'Sin codigo de generacion') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-9">
                                <div class="invoice-print-preview">
                                    <iframe id="invoicePdfFrame" src="<?= esc($pdfUrl) ?>" title="PDF factura <?= esc($numeroCorto) ?>"></iframe>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($pagos)): ?>

                    <div class="mt-4">

                        <button class="btn btn-outline-secondary btn-sm invoice-collapse-btn"
                            type="button"
                            data-toggle="collapse"
                            data-target="#tablaPagosFactura"
                            aria-expanded="false"
                            aria-controls="tablaPagosFactura">

                            <i class="fa fa-money-bill-wave mr-1"></i>
                            Pagos aplicados
                            <span class="badge badge-success ml-1">
                                <?= count($pagos) ?>
                            </span>

                        </button>

                        <div class="collapse mt-3" id="tablaPagosFactura">

                            <div class="table-responsive invoice-table-wrap">

                                <table class="table table-sm table-bordered table-hover align-middle invoice-mobile-table invoice-payments-table">

                                    <thead class="table-light">
                                        <tr>
                                            <th>Pago</th>
                                            <th>Fecha</th>
                                            <th>Forma</th>
                                            <th class="text-end">Monto</th>
                                            <th class="text-center">Estado</th>
                                        </tr>
                                    </thead>

                                    <?php
                                    $totalAplicado = 0;
                                    $totalAnulado = 0;
                                    ?>

                                    <tbody>

                                        <?php foreach ($pagos as $p):

                                            $esAnulado = ($p->anulado == 1 || $p->pago_anulado == 1);

                                            if ($esAnulado) {
                                                $totalAnulado += $p->monto;
                                            } else {
                                                $totalAplicado += $p->monto;
                                            }
                                        ?>

                                            <tr class="<?= $esAnulado ? 'table-danger text-muted' : '' ?>">

                                                <td data-label="Pago">
                                                    <span class="badge badge-secondary">
                                                        #<?= $p->pago_id ?>
                                                    </span>
                                                </td>

                                                <td data-label="Fecha">
                                                    <?= date('d/m/Y', strtotime($p->fecha_pago)) ?>
                                                </td>

                                                <td data-label="Forma">
                                                    <?= ucfirst($p->forma_pago) ?>
                                                </td>

                                                <td data-label="Monto" class="text-end">
                                                    $<?= number_format($p->monto, 2) ?>
                                                </td>

                                                <td data-label="Estado" class="text-center">

                                                    <?php if ($esAnulado): ?>

                                                        <span class="badge badge-danger">
                                                            Anulado
                                                        </span>

                                                    <?php else: ?>

                                                        <span class="badge badge-success">
                                                            Aplicado
                                                        </span>

                                                    <?php endif; ?>

                                                </td>

                                            </tr>

                                        <?php endforeach ?>

                                    </tbody>

                                    <tfoot>

                                        <tr class="table-light">
                                            <th colspan="3" class="text-end">Total aplicado</th>
                                            <th class="text-end text-success">
                                                $<?= number_format($totalAplicado, 2) ?>
                                            </th>
                                            <th></th>
                                        </tr>

                                        <tr class="table-light">
                                            <th colspan="3" class="text-end">Total anulado</th>
                                            <th class="text-end text-danger">
                                                $<?= number_format($totalAnulado, 2) ?>
                                            </th>
                                            <th></th>
                                        </tr>

                                        <tr class="table-secondary font-weight-bold">
                                            <th colspan="3" class="text-end">Total histórico</th>
                                            <th class="text-end">
                                                $<?= number_format($totalAplicado + $totalAnulado, 2) ?>
                                            </th>
                                            <th></th>
                                        </tr>

                                    </tfoot>

                                </table>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

                <!-- ── REMESAS (RECUPEROS) ── -->
                <?php if (!empty($remesas)): ?>

                    <?php
                    $formaCobroLabel = [
                        'efectivo'      => 'Efectivo',
                        'cheque'        => 'Cheque',
                        'transferencia' => 'Transferencia',
                        'deposito'      => 'Depósito bancario',
                    ];
                    $totalRemesado = 0;
                    $totalRemesaAplicada = 0;
                    foreach ($remesas as $rm) {
                        if ($rm->estado !== 'ANULADO') $totalRemesado += (float)$rm->monto_aplicado;
                        if ($rm->estado === 'APLICADO') $totalRemesaAplicada += (float)$rm->monto_aplicado;
                    }
                    ?>

                    <div class="mt-4">

                        <button class="btn btn-outline-primary btn-sm invoice-collapse-btn"
                                type="button"
                                data-toggle="collapse"
                                data-target="#tablaRemesasFactura"
                                aria-expanded="false"
                                aria-controls="tablaRemesasFactura">
                            <i class="fa-solid fa-wallet mr-1"></i>
                            Remesas recibidas
                            <span class="badge badge-primary ml-1"><?= count($remesas) ?></span>
                        </button>

                        <div class="collapse mt-3" id="tablaRemesasFactura">

                            <div class="alert alert-info py-2 mb-3" style="font-size:.85rem;">
                                <i class="fa-solid fa-circle-info mr-1"></i>
                                Las remesas son cobros recibidos por el vendedor que aún no han sido aplicados como pago formal.
                                <strong>No afectan el saldo de la factura</strong> hasta que se registre el pago correspondiente.
                            </div>

                            <div class="table-responsive invoice-table-wrap">
                                <table class="table table-sm table-bordered table-hover invoice-mobile-table invoice-remesas-table">
                                    <thead style="background:#1e3a5f;">
                                        <tr>
                                            <th style="color:#fff;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">Recupero</th>
                                            <th style="color:#fff;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">Fecha</th>
                                            <th style="color:#fff;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">Forma cobro</th>
                                            <th class="text-right" style="color:#fff;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">Monto remesado</th>
                                            <th class="text-center" style="color:#fff;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">Estado</th>
                                            <th class="text-center" style="color:#fff;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;">Pago</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($remesas as $rm):
                                            $rmAnulado  = ($rm->estado === 'ANULADO');
                                            $rmAplicado = ($rm->estado === 'APLICADO');
                                            $rmColor    = $rmAnulado ? 'danger' : ($rmAplicado ? 'primary' : 'warning');
                                            $rmIcon     = $rmAnulado ? 'fa-ban' : ($rmAplicado ? 'fa-link' : 'fa-clock');
                                        ?>
                                            <tr class="<?= $rmAnulado ? 'table-danger text-muted' : '' ?>">
                                                <td data-label="Recupero">
                                                    <a href="<?= base_url('recuperos/' . $rm->recupero_id) ?>"
                                                       class="font-weight-bold <?= $rmAnulado ? 'text-muted' : '' ?>">
                                                        <?= esc($rm->numero_recupero) ?>
                                                    </a>
                                                </td>
                                                <td data-label="Fecha" class="small"><?= date('d/m/Y', strtotime($rm->fecha)) ?></td>
                                                <td data-label="Forma cobro" class="small"><?= $formaCobroLabel[$rm->forma_cobro] ?? ucfirst($rm->forma_cobro) ?></td>
                                                <td data-label="Monto remesado" class="text-right font-weight-bold <?= $rmAnulado ? 'text-muted' : 'text-dark' ?>">
                                                    <?= $rmAnulado ? '<s>' : '' ?>
                                                    $<?= number_format($rm->monto_aplicado, 2) ?>
                                                    <?= $rmAnulado ? '</s>' : '' ?>
                                                </td>
                                                <td data-label="Estado" class="text-center">
                                                    <span class="badge badge-<?= $rmColor ?>">
                                                        <i class="fa-solid <?= $rmIcon ?> mr-1"></i><?= $rm->estado ?>
                                                    </span>
                                                </td>
                                                <td data-label="Pago" class="text-center">
                                                    <?php if ($rm->pago_id): ?>
                                                        <a href="<?= base_url('payments/' . $rm->pago_id) ?>"
                                                           class="badge badge-success" title="Ver pago aplicado">
                                                            <i class="fa-solid fa-receipt mr-1"></i>#<?= $rm->pago_id ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted small">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-light">
                                            <th colspan="3" class="text-right small">Total remesado (activo + aplicado):</th>
                                            <th class="text-right text-primary">$<?= number_format($totalRemesado, 2) ?></th>
                                            <th colspan="2"></th>
                                        </tr>
                                        <?php if ($totalRemesaAplicada > 0): ?>
                                            <tr class="table-light">
                                                <th colspan="3" class="text-right small">Ya convertido a pago:</th>
                                                <th class="text-right text-success">$<?= number_format($totalRemesaAplicada, 2) ?></th>
                                                <th colspan="2"></th>
                                            </tr>
                                        <?php endif; ?>
                                        <tr class="table-light">
                                            <th colspan="3" class="text-right small">Pendiente de aplicar:</th>
                                            <th class="text-right <?= ($totalRemesado - $totalRemesaAplicada) > 0 ? 'text-warning' : 'text-muted' ?>">
                                                $<?= number_format($totalRemesado - $totalRemesaAplicada, 2) ?>
                                            </th>
                                            <th colspan="2"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<!-- Modal Anulación / Invalidación DTE -->
<div class="modal fade" id="modalAnularDte" tabindex="-1" aria-labelledby="modalAnularDteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalAnularDteLabel">
                    <i class="fas fa-ban me-2"></i>Anular / Invalidar Documento Fiscal
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">

                <!-- Alerta de pagos (se rellena dinámicamente) -->
                <div id="anularPagosAlerta" class="d-none mb-3"></div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="anulTipoAnulacion" class="font-weight-bold">Tipo de anulación <span class="text-danger">*</span></label>
                        <select id="anulTipoAnulacion" class="form-control">
                            <option value="">-- Seleccione --</option>
                            <option value="1">1 – Sustitución (reemplaza por otro DTE)</option>
                            <option value="2">2 – Rescisión (acuerdo entre partes)</option>
                            <option value="3">3 – Otro</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="anulMotivo" class="font-weight-bold">Motivo de anulación</label>
                        <input type="text" id="anulMotivo" class="form-control" placeholder="Descripción del motivo (opcional para tipo 1)">
                    </div>
                </div>

                <hr>
                <p class="text-muted small mb-2">Datos del solicitante (normalmente el cliente)</p>

                <div class="form-row">
                    <div class="form-group col-md-12">
                        <label for="anulNombreSolicita" class="font-weight-bold">Nombre del solicitante <span class="text-danger">*</span></label>
                        <input type="text" id="anulNombreSolicita" class="form-control" placeholder="Nombre completo">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="anulTipDocSolicita" class="font-weight-bold">Tipo de documento <span class="text-danger">*</span></label>
                        <select id="anulTipDocSolicita" class="form-control">
                            <option value="36">NIT</option>
                            <option value="13">DUI</option>
                            <option value="03">Pasaporte</option>
                            <option value="02">Carnet de Residente</option>
                            <option value="37">Otro</option>
                        </select>
                    </div>
                    <div class="form-group col-md-8">
                        <label for="anulNumDocSolicita" class="font-weight-bold">Número de documento <span class="text-danger">*</span></label>
                        <input type="text" id="anulNumDocSolicita" class="form-control" placeholder="Ej: 0614-010101-001-0">
                    </div>
                </div>

                <div class="alert alert-info py-2 mb-0">
                    <small><i class="fas fa-info-circle me-1"></i>
                        En ambientes de producción (00 y 01), esta acción reporta la invalidación a Hacienda antes de registrarla localmente.
                        Los pagos aplicados serán revertidos si existiesen.
                    </small>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancelar
                </button>
                <button type="button" id="btnConfirmarAnulacion" class="btn btn-danger">
                    <i class="fas fa-ban me-1"></i>Anular documento
                </button>
            </div>
        </div>
    </div>
</div>


<script>
    document.getElementById('btnPrintInvoicePdf')?.addEventListener('click', function() {
        const frame = document.getElementById('invoicePdfFrame');

        try {
            frame?.contentWindow?.focus();
            frame?.contentWindow?.print();
        } catch (error) {
            window.open("<?= esc($pdfUrl) ?>", '_blank');
        }
    });

    // ── Revertir anulación / Eliminar factura ──
    function accionFactura(url, titulo, html, confirmar, color) {
        Swal.fire({
            title: titulo, html: html, icon: 'warning', showCancelButton: true,
            confirmButtonText: confirmar, cancelButtonText: 'Cancelar', confirmButtonColor: color
        }).then(res => {
            if (!res.isConfirmed) return;
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            })
            .then(r => r.json())
            .then(d => {
                Swal.fire(d.success ? 'Listo' : 'No se pudo', d.message, d.success ? 'success' : 'error')
                    .then(() => { if (d.success) { if (url.includes('/eliminar/')) location.href = "<?= base_url('facturas') ?>"; else location.reload(); } });
            })
            .catch(() => Swal.fire('Error', 'Error de comunicación con el servidor.', 'error'));
        });
    }

    document.getElementById('btnRestaurarFactura')?.addEventListener('click', function() {
        accionFactura("<?= base_url('facturas/restaurar/' . $factura->id) ?>", '¿Revertir la anulación?',
            'La factura volverá a estar <b>vigente</b>: se reaplican los pagos que se revirtieron al anularla y se genera el asiento contable de ajuste.<br><small class="text-muted">Si la anulación fue reportada a Hacienda, ese trámite no se deshace desde aquí.</small>',
            'Sí, revertir', '#198754');
    });

    document.getElementById('btnEliminarFactura')?.addEventListener('click', function() {
        accionFactura("<?= base_url('facturas/eliminar/' . $factura->id) ?>", '¿Eliminar esta factura?',
            'Se borrará la factura con su detalle y movimientos de inventario (la existencia vuelve). Si estaba vigente se genera la reversa contable. <b>No se puede deshacer.</b>',
            'Sí, eliminar', '#212529');
    });

    document.getElementById('btnAnularFactura')?.addEventListener('click', function() {

        // Pre-fill solicitante y documento
        document.getElementById('anulNombreSolicita').value = <?= json_encode($factura->cliente ?? '') ?>;
        document.getElementById('anulNumDocSolicita').value = <?= json_encode($factura->cliente_documento ?? '') ?>;

        // Seleccionar tipo de documento
        const tipoDocCliente = <?= json_encode($factura->cliente_tipo_documento ?? '') ?>;
        const selTipo = document.getElementById('anulTipDocSolicita');
        for (let i = 0; i < selTipo.options.length; i++) {
            if (selTipo.options[i].value === tipoDocCliente) { selTipo.selectedIndex = i; break; }
        }

        // Limpiar alerta de pagos
        const pagosAlerta = document.getElementById('anularPagosAlerta');
        pagosAlerta.innerHTML = '<div class="text-muted small py-1"><i class="fas fa-spinner fa-spin me-1"></i>Verificando pagos aplicados…</div>';
        pagosAlerta.classList.remove('d-none');

        // Abrir modal INMEDIATAMENTE
        $('#modalAnularDte').modal('show');

        // Verificar pagos en segundo plano y actualizar la alerta dentro del modal
        fetch("<?= base_url('facturas/checkPagos/' . $factura->id) ?>", {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.tiene_pagos) {
                let html = `<div class="alert alert-warning mb-0">
                    <strong><i class="fas fa-exclamation-triangle me-1"></i>Esta factura tiene pagos aplicados.</strong>
                    <ul class="mb-1 mt-1">`;
                data.pagos.forEach(p => {
                    html += `<li>Pago #${p.pago_id} &mdash; ${p.fecha_pago} &mdash; ${p.forma_pago} &mdash; <strong>$${parseFloat(p.monto).toFixed(2)}</strong></li>`;
                });
                html += `</ul><p class="mb-0">Total pagado: <strong>$${data.total_pagado}</strong>. Al anular se revertirán estos pagos y movimientos bancarios.</p></div>`;
                pagosAlerta.innerHTML = html;
            } else {
                pagosAlerta.classList.add('d-none');
                pagosAlerta.innerHTML = '';
            }
        })
        .catch(() => {
            pagosAlerta.classList.add('d-none');
            pagosAlerta.innerHTML = '';
        });

    });

    document.getElementById('btnConfirmarAnulacion')?.addEventListener('click', function() {
        
        console.log("BOTÓN PRESIONADO");
        const tipoAnulacion  = document.getElementById('anulTipoAnulacion').value;
        const motivo         = document.getElementById('anulMotivo').value.trim();
        const nombreSolicita = document.getElementById('anulNombreSolicita').value.trim();
        const tipDoc         = document.getElementById('anulTipDocSolicita').value;
        const numDoc         = document.getElementById('anulNumDocSolicita').value.trim();

        if (!tipoAnulacion) {
            Swal.fire('Requerido', 'Seleccione el tipo de anulación.', 'warning');
            return;
        }
        if (!nombreSolicita) {
            Swal.fire('Requerido', 'Ingrese el nombre del solicitante.', 'warning');
            return;
        }
        const esTradicional = <?= json_encode(($factura->clase ?? '') === 'TRADICIONAL') ?>;
        if (!numDoc && !esTradicional) {
            Swal.fire('Requerido', 'Ingrese el número de documento del solicitante.', 'warning');
            return;
        }

        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Procesando...';

        fetch("<?= base_url('facturas/invalidar/' . $factura->id) ?>", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                tipo_anulacion:   parseInt(tipoAnulacion),
                motivo:           motivo || null,
                nombre_solicita:  nombreSolicita,
                tip_doc_solicita: tipDoc,
                num_doc_solicita: numDoc
            })
        })
        .then(async response => {
            const text = await response.text();
            try { return JSON.parse(text); } catch(e) {
                Swal.fire({
                    icon: 'error', title: 'Error del servidor',
                    html: `<pre style="max-height:300px;overflow:auto;font-size:12px;background:#f6f6f6;padding:10px;border-radius:5px">${text.substring(0,800)}</pre>`,
                    width: 700
                });
                throw new Error('Non-JSON response');
            }
        })
        .then(data => {
            $('#modalAnularDte').modal('hide');
            Swal.fire({
                icon: data.success ? 'success' : 'error',
                title: data.success ? 'Factura anulada' : 'Error',
                text: data.message
            });
            if (data.success) {
                setTimeout(() => location.reload(), 1500);
            }
        })
        .catch(err => {
            console.error(err);
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-ban me-1"></i>Anular documento';
        });

    });
    document.getElementById('editarVendedorFactura')?.addEventListener('click', function() {

        const facturaId = this.dataset.factura;
        const notasCreditoAsociadas = <?= (int)count($notasCredito ?? []) ?>;
        const avisoNotasCredito = notasCreditoAsociadas > 0
            ? `<div class="alert alert-warning text-start py-2 px-3 mt-2" style="font-size:0.85rem;">
                   <i class="fa-solid fa-triangle-exclamation me-1"></i>
                   Esta factura tiene ${notasCreditoAsociadas} nota${notasCreditoAsociadas > 1 ? 's' : ''} de crédito asociada${notasCreditoAsociadas > 1 ? 's' : ''}.
                   Al guardar, se le${notasCreditoAsociadas > 1 ? 's' : ''} cambiará el vendedor también.
               </div>`
            : '';

        Swal.fire({
            title: 'Cambiar vendedor',
            html: `<select id="swalSellerSelect" style="width:100%"></select>${avisoNotasCredito}`,
            showCancelButton: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            didOpen: () => {

                $('#swalSellerSelect').select2({
                    placeholder: 'Buscar vendedor...',
                    dropdownParent: $('.swal2-container'),
                    minimumInputLength: 2,
                    ajax: {
                        url: "<?= base_url('sellers/searchAjax') ?>",
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term,
                                select2: 1
                            };
                        },
                        processResults: function(data) {
                            return data;
                        }
                    }
                });

            },
            preConfirm: () => {

                const seller = $('#swalSellerSelect').val();

                if (!seller) {
                    Swal.showValidationMessage('Debe seleccionar un vendedor');
                }

                return seller;

            }

        }).then(result => {

            if (!result.isConfirmed) return;

            fetch("<?= base_url('facturas/cambiar-vendedor') ?>", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        factura_id: facturaId,
                        vendedor_id: result.value
                    })
                })
                .then(r => r.json())
                .then(data => {

                    Swal.fire({
                        icon: data.success ? 'success' : 'error',
                        title: data.success ? 'Vendedor actualizado' : 'Error',
                        text: data.message
                    });

                    if (data.success) {
                        setTimeout(() => location.reload(), 1200);
                    }

                });

        });

    });
</script>
<?= $this->endSection() ?>
<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>

<style>
    .consignaciones-filtros {
        background: #f8f9fa;
        border: 1px solid #e3e6ea;
        border-radius: .25rem;
        padding: .85rem;
    }

    .consignaciones-filtros label {
        color: #495057;
        font-size: .74rem;
        font-weight: 600;
        margin-bottom: .25rem;
    }

    .consignaciones-filtros .form-control,
    .consignaciones-filtros .btn {
        height: calc(1.5em + .5rem + 2px);
    }

    .consignaciones-filtros .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
    }

    .consignaciones-filtros .acciones-filtro {
        display: flex;
    }

    .consignaciones-filtros .acciones-filtro .btn + .btn {
        margin-left: .35rem;
    }

    .estado-consignacion-badge {
        font-size: .72rem;
        font-weight: 600;
        line-height: 1;
        padding: .28rem .48rem;
    }

    .estado-aprobacion-badge {
        display: inline-block;
        font-size: .68rem;
        font-weight: 600;
        margin-top: .22rem;
        padding: .24rem .42rem;
    }

    .badge-emergencia {
        background: #7b1a1a;
        color: #fff;
        font-size: .62rem;
        font-weight: 700;
        padding: .2rem .4rem;
        border-radius: .25rem;
        vertical-align: middle;
        letter-spacing: .03em;
    }

    @media (max-width: 767.98px) {
        .consignaciones-filtros .acciones-filtro {
            flex-direction: column;
        }

        .consignaciones-filtros .acciones-filtro .btn {
            width: 100%;
        }

        .consignaciones-filtros .acciones-filtro .btn + .btn {
            margin-left: 0;
            margin-top: .35rem;
        }
    }

    /* ══════════════════════════════════════════════════════════
       TARJETAS — tablet / móvil (< 992px)
       Reemplaza la tabla para evitar el scroll horizontal.
    ══════════════════════════════════════════════════════════ */
    .consig-card {
        background: #fff;
        border: 1px solid #e3e6ea;
        border-radius: .6rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        margin-bottom: .9rem;
        overflow: hidden;
    }

    .consig-card-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .5rem;
        padding: .7rem .9rem;
        background: #f8f9fc;
        border-bottom: 1px solid #eef0f4;
    }

    .consig-card-numero {
        font-size: 1rem;
        font-weight: 700;
        color: #1d2744;
        text-decoration: none;
    }

    .consig-card-numero:hover {
        text-decoration: underline;
    }

    .consig-card-id {
        font-size: .7rem;
        color: #98a1ae;
        font-weight: 600;
    }

    .consig-card-estados {
        text-align: right;
        flex-shrink: 0;
    }

    .consig-card-estados .badge {
        display: block;
        margin-bottom: .22rem;
    }

    .consig-card-estados .badge:last-child {
        margin-bottom: 0;
    }

    .consig-card-body {
        padding: .75rem .9rem;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: .55rem .8rem;
    }

    .consig-card-field {
        min-width: 0;
    }

    .consig-card-field.span-2 {
        grid-column: 1 / -1;
    }

    .consig-card-field label {
        display: block;
        font-size: .66rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #98a1ae;
        margin-bottom: .12rem;
    }

    .consig-card-field span,
    .consig-card-field div {
        font-size: .88rem;
        color: #2b3444;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .consig-card-lotes {
        padding: 0 .9rem .1rem;
    }

    .consig-card-footer {
        display: flex;
        gap: .5rem;
        padding: .65rem .9rem;
        border-top: 1px solid #eef0f4;
        background: #fbfbfd;
    }

    .consig-card-footer .btn {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        font-size: .8rem;
        font-weight: 600;
        padding: .5rem .4rem;
    }

    .consig-empty-mobile {
        text-align: center;
        color: #98a1ae;
        padding: 2.5rem 1rem;
        background: #fff;
        border: 1px dashed #dfe3ea;
        border-radius: .6rem;
    }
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
                <h4 class="header-title mb-0">Notas de Envío</h4>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (tienePermiso('crear_consignacion_emergencia')): ?>
                        <a href="<?= base_url('consignaciones/crear-emergencia') ?>" class="btn btn-warning btn-sm mr-1">
                            <i class="fa-solid fa-bolt"></i> NE Stock Emergencia
                        </a>
                    <?php endif; ?>
                    <?php if (tienePermiso('crear_consignaciones')): ?>
                        <a href="<?= base_url('consignaciones/crear') ?>" class="btn btn-success btn-sm">
                            <i class="fa-solid fa-plus"></i> Nueva Nota
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body">
                <!-- Filtros -->
                <form method="GET" action="<?= base_url('consignaciones') ?>" class="consignaciones-filtros mb-3">
                    <div class="d-flex mb-2">
                        <i class="fa-solid fa-filter text-primary mr-2"></i>
                        <span class="font-weight-bold text-muted small text-uppercase">Filtros</span>
                    </div>
                    <div class="row no-gutters align-items-end">
                        <div class="col-lg-2 col-md-6 pr-lg-2 mb-2">
                            <label for="filtro_numero">Número de nota</label>
                            <input type="text" name="numero" id="filtro_numero" value="<?= esc($filtros['numero'] ?? '') ?>" placeholder="Ej. NE-00015" class="form-control form-control-sm">
                        </div>
                        <?php if ($puede_ver_todos): ?>
                        <div class="col-lg-3 col-md-6 pr-md-2 mb-2">
                            <label for="filtro_vendedor">Vendedor</label>
                            <select name="vendedor_id" id="filtro_vendedor" class="form-control form-control-sm">
                                <option value="">Todos los vendedores</option>
                                <?php foreach ($vendedores as $v): ?>
                                    <option value="<?= $v->id ?>" <?= ($filtros['vendedor_id'] == $v->id) ? 'selected' : '' ?>>
                                        <?= esc($v->seller) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php else: ?>
                        <div class="col-lg-3 col-md-6 pr-md-2 mb-2 d-flex align-items-end">
                            <div class="form-control form-control-sm bg-light text-muted d-flex align-items-center" style="height:calc(1.5em + .5rem + 2px);">
                                <i class="fa-solid fa-user-tie mr-1 text-secondary"></i>
                                <?= esc($seller_usuario->seller ?? 'Sin vendedor asignado') ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="col-lg-2 col-md-6 pr-lg-2 mb-2">
                            <label for="filtro_estado">Estado</label>
                            <select name="estado" id="filtro_estado" class="form-control form-control-sm">
                                <option value="">Todos los estados</option>
                                <option value="abierta" <?= ($filtros['estado'] === 'abierta')  ? 'selected' : '' ?>>Activa</option>
                                <option value="cerrada" <?= ($filtros['estado'] === 'cerrada')  ? 'selected' : '' ?>>Cerrada</option>
                                <option value="anulada" <?= ($filtros['estado'] === 'anulada')  ? 'selected' : '' ?>>Anulada</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 pr-md-2 mb-2">
                            <label for="filtro_fecha_inicio">Desde</label>
                            <input type="date" name="fecha_inicio" id="filtro_fecha_inicio" value="<?= esc($filtros['fecha_inicio'] ?? '') ?>" class="form-control form-control-sm">
                        </div>
                        <div class="col-lg-2 col-md-6 pr-lg-2 mb-2">
                            <label for="filtro_fecha_fin">Hasta</label>
                            <input type="date" name="fecha_fin" id="filtro_fecha_fin" value="<?= esc($filtros['fecha_fin'] ?? '') ?>" class="form-control form-control-sm">
                        </div>
                        <div class="col-lg-2 col-md-6 pr-md-2 mb-2">
                            <label for="filtro_lotes">Lotes</label>
                            <select name="lote_estado" id="filtro_lotes" class="form-control form-control-sm">
                                <option value="">Estado de lotes</option>
                                <option value="sin_autorizar"  <?= ($filtros['lote_estado'] === 'sin_autorizar')  ? 'selected' : '' ?>>Sin autorizar</option>
                                <option value="pendiente_lotes" <?= ($filtros['lote_estado'] === 'pendiente_lotes') ? 'selected' : '' ?>>Pendiente asignación</option>
                                <option value="lotes_ok"       <?= ($filtros['lote_estado'] === 'lotes_ok')       ? 'selected' : '' ?>>Lotes asignados</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 pr-md-2 mb-2">
                            <label for="filtro_origen">Origen</label>
                            <select name="origen" id="filtro_origen" class="form-control form-control-sm">
                                <option value="">Todos</option>
                                <option value="normal"     <?= (($filtros['origen'] ?? '') === 'normal')     ? 'selected' : '' ?>>Normal</option>
                                <option value="emergencia" <?= (($filtros['origen'] ?? '') === 'emergencia') ? 'selected' : '' ?>>
                                    ⚡ Emergencia
                                </option>
                            </select>
                        </div>
                        <div class="col-lg-1 col-md-6 mb-2">
                            <label class="d-none d-lg-block">&nbsp;</label>
                            <div class="acciones-filtro">
                                <button type="submit" class="btn btn-primary btn-sm" title="Filtrar">
                                    <i class="fa-solid fa-filter"></i>
                                </button>
                                <a href="<?= base_url('consignaciones') ?>" class="btn btn-outline-secondary btn-sm" title="Limpiar">
                                    <i class="fa-solid fa-times"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="table-responsive d-none d-lg-block">
                    <table class="table table-bordered table-hover table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Número</th>
                                <th>Vendedor</th>
                                <th>Paciente</th>
                                <th>Fecha</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-center">Estado</th>
                                <th class="text-center">Lotes</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($consignaciones)): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">
                                        No hay notas de envío registradas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($consignaciones as $c): ?>
                                    <tr>
                                        <td><?= $c->id ?></td>
                                        <td>
                                            <a href="<?= base_url('consignaciones/' . $c->id) ?>">
                                                <strong><?= esc($c->numero) ?></strong>
                                            </a>
                                            <br>
                                            <?php if (($c->origen ?? 'normal') === 'emergencia'): ?>
                                                <span class="badge-emergencia ml-1">
                                                    <i class="fa-solid fa-bolt"></i> Emergencia
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($c->vendedor_nombre) ?></td>
                                        <td><?= esc($c->nombre) ?></td>
                                        <td><?= date('d/m/Y', strtotime($c->fecha)) ?></td>
                                        <td class="text-end">$<?= number_format($c->subtotal, 2) ?></td>
                                        <td class="text-center">
                                            <?php if ($c->estado === 'abierta'): ?>
                                                <span class="badge badge-success estado-consignacion-badge">Activa</span>
                                            <?php elseif ($c->estado === 'cerrada'): ?>
                                                <span class="badge badge-secondary estado-consignacion-badge">Cerrada</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger estado-consignacion-badge">Anulada</span>
                                            <?php endif; ?>
                                            <?php
                                                $apEst = $c->aprobacion_estado ?? 'pendiente';
                                                $apBadge = [
                                                    'aprobada'  => ['badge-success', 'Aprobada'],
                                                    'rechazada' => ['badge-danger', 'Rechazada'],
                                                    'pendiente' => ['badge-warning text-dark', 'Pendiente aprobación'],
                                                ][$apEst] ?? ['badge-warning text-dark', ucfirst($apEst)];
                                            ?>
                                            <br>
                                            <span class="badge <?= $apBadge[0] ?> estado-aprobacion-badge"
                                                  title="<?= $apEst === 'rechazada' ? esc($c->rechazo_motivo ?? 'Nota rechazada') : '' ?>">
                                                <?= esc($apBadge[1]) ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($c->estado === 'abierta'): ?>
                                                <?php if (empty($c->lotes_autorizados_por)): ?>
                                                    <span class="badge badge-warning" title="Pendiente autorización de lotes">
                                                        <i class="fa-solid fa-clock"></i> Sin autorizar
                                                    </span>
                                                <?php elseif ((int)$c->lotes_asignados_count === 0): ?>
                                                    <span class="badge badge-info text-white" title="Autorizado — sin lotes asignados aún">
                                                        <i class="fa-solid fa-boxes-stacked"></i> Pendiente lotes
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-success" style="color: #ffffff !important;" title="<?= (int)$c->lotes_asignados_count ?> lote(s) asignado(s)">
                                                        <i class="fa-solid fa-check"></i> <?= (int)$c->lotes_asignados_count ?> lote(s)
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= base_url('consignaciones/' . $c->id) ?>" class="btn btn-info btn-sm" title="Ver">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <?php if ($c->estado === 'abierta' && tienePermiso('cerrar_consignaciones')): ?>
                                                <a href="<?= base_url('consignaciones/' . $c->id . '/cerrar') ?>" class="btn btn-warning btn-sm" title="Cerrar">
                                                    <i class="fa-solid fa-lock"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($c->estado === 'abierta' && tienePermiso('anular_consignaciones')): ?>
                                                <button class="btn btn-danger btn-sm btn-anular" data-id="<?= $c->id ?>" data-numero="<?= esc($c->numero) ?>" title="Anular">
                                                    <i class="fa-solid fa-ban"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- ══════ Tarjetas — tablet / móvil ══════ -->
                <div class="d-lg-none">
                    <?php if (empty($consignaciones)): ?>
                        <div class="consig-empty-mobile">
                            <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
                            No hay notas de envío registradas.
                        </div>
                    <?php else: ?>
                        <?php foreach ($consignaciones as $c): ?>
                            <?php
                                $apEst = $c->aprobacion_estado ?? 'pendiente';
                                $apBadge = [
                                    'aprobada'  => ['badge-success', 'Aprobada'],
                                    'rechazada' => ['badge-danger', 'Rechazada'],
                                    'pendiente' => ['badge-warning text-dark', 'Pendiente aprobación'],
                                ][$apEst] ?? ['badge-warning text-dark', ucfirst($apEst)];
                            ?>
                            <div class="consig-card">
                                <div class="consig-card-header">
                                    <div>
                                        <span class="consig-card-id">#<?= $c->id ?></span><br>
                                        <a href="<?= base_url('consignaciones/' . $c->id) ?>" class="consig-card-numero"><?= esc($c->numero) ?></a>
                                        <?php if (($c->origen ?? 'normal') === 'emergencia'): ?>
                                            <span class="badge-emergencia ml-1"><i class="fa-solid fa-bolt"></i> Emergencia</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="consig-card-estados">
                                        <?php if ($c->estado === 'abierta'): ?>
                                            <span class="badge badge-success estado-consignacion-badge">Activa</span>
                                        <?php elseif ($c->estado === 'cerrada'): ?>
                                            <span class="badge badge-secondary estado-consignacion-badge">Cerrada</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger estado-consignacion-badge">Anulada</span>
                                        <?php endif; ?>
                                        <span class="badge <?= $apBadge[0] ?> estado-aprobacion-badge"
                                              title="<?= $apEst === 'rechazada' ? esc($c->rechazo_motivo ?? 'Nota rechazada') : '' ?>">
                                            <?= esc($apBadge[1]) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="consig-card-body">
                                    <div class="consig-card-field">
                                        <label>Vendedor</label>
                                        <span><?= esc($c->vendedor_nombre) ?></span>
                                    </div>
                                    <div class="consig-card-field">
                                        <label>Paciente</label>
                                        <span><?= esc($c->nombre ?: '—') ?></span>
                                    </div>
                                    <div class="consig-card-field">
                                        <label>Fecha</label>
                                        <span><?= date('d/m/Y', strtotime($c->fecha)) ?></span>
                                    </div>
                                    <div class="consig-card-field">
                                        <label>Subtotal</label>
                                        <span>$<?= number_format($c->subtotal, 2) ?></span>
                                    </div>
                                    <div class="consig-card-field span-2">
                                        <label>Lotes</label>
                                        <div>
                                            <?php if ($c->estado === 'abierta'): ?>
                                                <?php if (empty($c->lotes_autorizados_por)): ?>
                                                    <span class="badge badge-warning" title="Pendiente autorización de lotes">
                                                        <i class="fa-solid fa-clock"></i> Sin autorizar
                                                    </span>
                                                <?php elseif ((int)$c->lotes_asignados_count === 0): ?>
                                                    <span class="badge badge-info text-white" title="Autorizado — sin lotes asignados aún">
                                                        <i class="fa-solid fa-boxes-stacked"></i> Pendiente lotes
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-success" style="color: #ffffff !important;" title="<?= (int)$c->lotes_asignados_count ?> lote(s) asignado(s)">
                                                        <i class="fa-solid fa-check"></i> <?= (int)$c->lotes_asignados_count ?> lote(s)
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="consig-card-footer">
                                    <a href="<?= base_url('consignaciones/' . $c->id) ?>" class="btn btn-info btn-sm" title="Ver">
                                        <i class="fa-solid fa-eye"></i> Ver
                                    </a>
                                    <?php if ($c->estado === 'abierta' && tienePermiso('cerrar_consignaciones')): ?>
                                        <a href="<?= base_url('consignaciones/' . $c->id . '/cerrar') ?>" class="btn btn-warning btn-sm" title="Cerrar">
                                            <i class="fa-solid fa-lock"></i> Cerrar
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($c->estado === 'abierta' && tienePermiso('anular_consignaciones')): ?>
                                        <button class="btn btn-danger btn-sm btn-anular" data-id="<?= $c->id ?>" data-numero="<?= esc($c->numero) ?>" title="Anular">
                                            <i class="fa-solid fa-ban"></i> Anular
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?= $pager->links('default', 'bootstrap_full') ?>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $(document).on('click', '.btn-anular', function() {
            const id = $(this).data('id');
            const numero = $(this).data('numero');

            Swal.fire({
                title: '¿Anular nota?',
                html: `¿Está seguro de anular la nota <strong>${numero}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, anular',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
            }).then(result => {
                if (!result.isConfirmed) return;

                fetch(`<?= base_url('consignaciones') ?>/${id}/anular`, {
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
    });
</script>

<?= $this->endSection() ?>

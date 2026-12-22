<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>

<style>
    .np-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1rem; }
    .np-card { background: #fff; border: 1px solid #e3e6ea; border-left: 5px solid #adb5bd; border-radius: .75rem;
        padding: .9rem 1rem; box-shadow: 0 1px 4px rgba(0, 0, 0, .06); display: flex; flex-direction: column; gap: .4rem; min-width: 0; transition: box-shadow .15s, transform .15s; }
    .np-card:hover { box-shadow: 0 4px 14px rgba(0, 0, 0, .12); transform: translateY(-1px); }
    .np-pendiente { border-left-color: #ffc107; }
    .np-facturada { border-left-color: #28a745; }
    .np-anulada { border-left-color: #dc3545; opacity: .8; }
    .np-anulada .np-total, .np-anulada .np-num { text-decoration: line-through; }
    .np-head { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
    .np-num { font-weight: 700; font-size: 1.05rem; }
    .np-client { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .np-meta, .np-date { font-size: .82rem; color: #6c757d; }
    .np-tags { display: flex; flex-wrap: wrap; gap: .3rem; }
    .np-foot { display: flex; justify-content: space-between; align-items: flex-end; gap: .5rem; margin-top: auto; padding-top: .6rem; border-top: 1px dashed #dee2e6; }
    .np-total { font-size: 1.35rem; font-weight: 700; line-height: 1.1; }
    .np-actions { display: flex; gap: .3rem; flex-shrink: 0; }
    @media (max-width: 575.98px) { .np-grid { grid-template-columns: 1fr; } }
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
                <h4 class="header-title mb-0">Notas de Pedido</h4>
                <?php if (tienePermiso('crear_pedidos')): ?>
                    <a href="<?= base_url('pedidos/crear') ?>" class="btn btn-success btn-sm">
                        <i class="fa-solid fa-plus"></i> Nueva Nota
                    </a>
                <?php endif; ?>
            </div>

            <div class="card-body">
                <!-- Filtros -->
                <form method="GET" action="<?= base_url('pedidos') ?>" class="mb-3">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <input type="text" name="q" value="<?= esc($filtros['q'] ?? '') ?>"
                                class="form-control form-control-sm" placeholder="Buscar número o cliente...">
                        </div>
                        <?php if (!empty($puede_ver_todos)): ?>
                        <div class="col-md-2">
                            <select name="vendedor_id" class="form-control form-control-sm">
                                <option value="">Todos los vendedores</option>
                                <?php foreach ($sellers as $s): ?>
                                    <option value="<?= $s->id ?>" <?= ($filtros['vendedor_id'] == $s->id) ? 'selected' : '' ?>>
                                        <?= esc($s->seller) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-2">
                            <select name="estado" class="form-control form-control-sm">
                                <option value="">Todos los estados</option>
                                <option value="pendiente"  <?= ($filtros['estado'] === 'pendiente')  ? 'selected' : '' ?>>Pendiente</option>
                                <option value="facturada"  <?= ($filtros['estado'] === 'facturada')  ? 'selected' : '' ?>>Facturada</option>
                                <option value="anulada"    <?= ($filtros['estado'] === 'anulada')    ? 'selected' : '' ?>>Anulada</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="tipo_documento" class="form-control form-control-sm">
                                <option value="">Tipo documento</option>
                                <option value="factura"        <?= ($filtros['tipo_documento'] === 'factura')        ? 'selected' : '' ?>>Factura</option>
                                <option value="credito_fiscal" <?= ($filtros['tipo_documento'] === 'credito_fiscal') ? 'selected' : '' ?>>Crédito Fiscal</option>
                                <option value="nota_remision"  <?= ($filtros['tipo_documento'] === 'nota_remision')  ? 'selected' : '' ?>>Nota de Remisión</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <input type="date" name="fecha_inicio" value="<?= esc($filtros['fecha_inicio'] ?? '') ?>" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-1">
                            <input type="date" name="fecha_fin" value="<?= esc($filtros['fecha_fin'] ?? '') ?>" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-1 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm mr-1" title="Filtrar">
                                <i class="fa-solid fa-filter"></i>
                            </button>
                            <a href="<?= base_url('pedidos') ?>" class="btn btn-secondary btn-sm" title="Limpiar">
                                <i class="fa-solid fa-times"></i>
                            </a>
                        </div>
                    </div>
                </form>

                <?php
                $docLabels = [
                    'factura'        => ['badge-info', 'Factura'],
                    'credito_fiscal' => ['badge-warning', 'Crédito Fiscal'],
                    'nota_remision'  => ['badge-secondary', 'Nota de Remisión'],
                ];
                $estadoBadge = ['pendiente' => 'badge-warning', 'facturada' => 'badge-success', 'anulada' => 'badge-danger'];
                $estadoLabel = ['pendiente' => 'Pendiente', 'facturada' => 'Facturada', 'anulada' => 'Anulada'];
                ?>

                <?php if (empty($pedidos)): ?>
                    <div class="text-center text-muted py-5 border rounded">
                        <i class="fa-regular fa-folder-open fa-2x d-block mb-2"></i>No hay notas de pedido registradas.
                    </div>
                <?php else: ?>
                    <div class="np-grid">
                        <?php foreach ($pedidos as $p): ?>
                            <?php [$docCls, $docTxt] = $docLabels[$p->tipo_documento] ?? ['badge-light', esc($p->tipo_documento)]; ?>
                            <div class="np-card np-<?= esc($p->estado) ?>">
                                <div class="np-head">
                                    <a href="<?= base_url('pedidos/' . $p->id) ?>" class="np-num"><?= esc($p->numero) ?></a>
                                    <span class="badge <?= $estadoBadge[$p->estado] ?? 'badge-secondary' ?> px-2 py-1"><?= $estadoLabel[$p->estado] ?? esc($p->estado) ?></span>
                                </div>

                                <div class="np-client" title="<?= esc($p->cliente_nombre) ?>"><i class="fa-regular fa-user mr-1 text-muted"></i><?= esc($p->cliente_nombre) ?></div>
                                <?php if (!empty($puede_ver_todos) || !empty($p->vendedor_nombre)): ?>
                                    <div class="np-meta"><i class="fa-solid fa-user-tie mr-1"></i><?= esc($p->vendedor_nombre ?: '—') ?></div>
                                <?php endif; ?>

                                <div class="np-tags">
                                    <span class="badge <?= $docCls ?>"><?= $docTxt ?></span>
                                    <?php if ($p->tipo_pago === 'credito'): ?>
                                        <span class="badge badge-primary">Crédito <?= (int) $p->dias_credito ?> días</span>
                                    <?php else: ?>
                                        <span class="badge badge-light border">Contado</span>
                                    <?php endif; ?>
                                </div>

                                <div class="np-foot">
                                    <div>
                                        <div class="np-total">$<?= number_format($p->total, 2) ?></div>
                                        <div class="np-date"><i class="fa-regular fa-calendar mr-1"></i><?= $p->created_at ? date('d/m/Y', strtotime($p->created_at)) : '—' ?> · #<?= $p->id ?></div>
                                    </div>
                                    <div class="np-actions">
                                        <a href="<?= base_url('pedidos/' . $p->id) ?>" class="btn btn-info btn-sm" title="Ver"><i class="fa-solid fa-eye"></i></a>
                                        <?php if ($p->estado === 'pendiente' && tienePermiso('editar_pedidos')): ?>
                                            <a href="<?= base_url('pedidos/' . $p->id . '/editar') ?>" class="btn btn-primary btn-sm" title="Editar"><i class="fa-solid fa-pen"></i></a>
                                        <?php endif; ?>
                                        <?php if ($p->estado !== 'anulada' && tienePermiso('anular_pedidos')): ?>
                                            <button class="btn btn-danger btn-sm btn-anular" data-id="<?= $p->id ?>" data-numero="<?= esc($p->numero) ?>" title="Anular">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mt-3">
                <?= $pager->links('default', 'bootstrap_full') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    $(document).on('click', '.btn-anular', function () {
        const id     = $(this).data('id');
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
});
</script>

<?= $this->endSection() ?>

<?= $this->extend('Layouts/mainbody') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between">
                <h4>Asignar permisos al rol: <strong><?= esc($role['nombre']) ?></strong></h4>
                <a href="<?= site_url('roles') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a Roles
                </a>
            </div>

            <div class="card-body">
                <form method="post" action="<?= site_url('access/' . $role['id']) ?>">
                    
                    <input type="hidden" name="_method" value="PUT">

                    <?php foreach ($permisos as $modulo => $acciones): ?>
                        <div class="card mb-4 border-primary">
                            <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-cubes"></i> Módulo: <?= esc($modulo) ?></span>
                                <label class="mb-0 d-flex align-items-center" style="cursor:pointer; font-weight:normal; font-size:.9rem;">
                                    <input type="checkbox" class="chk-modulo mr-2" style="width:1.1rem;height:1.1rem;cursor:pointer;">
                                    Marcar todos
                                </label>
                            </div>

                            <div class="card-body modulo-body">
                                <div class="row">
                                    <?php foreach ($acciones as $accion): ?>
                                        <div class="col-12 col-md-6 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input"
                                                    type="checkbox"
                                                    name="permisos[]"
                                                    value="<?= $accion ?>"
                                                    id="<?= $accion ?>"
                                                    <?= in_array($accion, $permisosAsignados) ? 'checked' : '' ?>>

                                                <label class="form-check-label" for="<?= $accion ?>">
                                                    **<?= ucfirst(str_replace('_', ' ', $accion)) ?>**
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= session()->getFlashdata('success') ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <button class="btn btn-success btn-lg mt-3" type="submit">
                        <i class="fas fa-save"></i> **Guardar permisos**
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.chk-modulo').forEach(function (master) {
        const card  = master.closest('.card');
        const items = () => card.querySelectorAll('.modulo-body input[name="permisos[]"]');

        function sync() {
            const all = items(), marcados = [...all].filter(i => i.checked).length;
            master.checked       = all.length > 0 && marcados === all.length;
            master.indeterminate = marcados > 0 && marcados < all.length;
        }

        master.addEventListener('change', function () {
            items().forEach(i => i.checked = master.checked);
            master.indeterminate = false;
        });
        items().forEach(i => i.addEventListener('change', sync));
        sync();
    });
})();
</script>
<?= $this->endSection() ?>
<?php
$c = $consignacion;
$estadoTxt = $c->estado === 'abierta' ? ['ACTIVA', '#28a745'] : ($c->estado === 'cerrada' ? ['CERRADA', '#6c757d'] : ['ANULADA', '#dc3545']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>NE <?= esc($c->numero) ?> — Vista completa</title>
<style>
    * { box-sizing: border-box; }
    html, body { height: 100%; margin: 0; overflow: hidden; background: #f4f6f9; font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; color: #212529; }
    #app { height: 100dvh; display: flex; flex-direction: column; padding: .5rem; gap: .4rem; }
    .top { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
    .top a { text-decoration: none; background: #fff; border: 1px solid #ced4da; color: #343a40; border-radius: .4rem; padding: .3rem .6rem; font-size: .85rem; white-space: nowrap; }
    .num { font-weight: 800; font-size: 1.15rem; }
    .est { color: #fff; font-size: .7rem; font-weight: 700; padding: .15rem .5rem; border-radius: 1rem; background: <?= $estadoTxt[1] ?>; }
    .info { background: #fff; border-radius: .5rem; padding: .4rem .6rem; display: grid; grid-template-columns: 1fr 1fr; gap: .1rem .8rem; font-size: .78rem; }
    .info b { display: block; font-size: .85rem; line-height: 1.15; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .info small { color: #6c757d; font-size: .65rem; text-transform: uppercase; letter-spacing: .02em; }
    .list { flex: 1; min-height: 0; background: #fff; border-radius: .5rem; padding: .3rem .5rem; overflow: hidden; display: flex; flex-direction: column; }
    .row { flex: 1 1 0; min-height: 0; display: grid; grid-template-columns: 1fr auto; column-gap: .5rem; align-items: center; border-bottom: 1px solid #eee; overflow: hidden; }
    .row:last-child { border-bottom: 0; }
    .nm { font-weight: 600; line-height: 1.1; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .sub { color: #6c757d; font-size: .8em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .amt { text-align: right; font-weight: 700; color: #0d6efd; white-space: nowrap; }
    .tot { display: flex; justify-content: space-between; align-items: center; background: #0d6efd; color: #fff; border-radius: .5rem; padding: .5rem .8rem; font-weight: 700; font-size: 1.1rem; }
    .obs { font-size: .72rem; color: #495057; background: #fff3cd; border-radius: .4rem; padding: .25rem .5rem; max-height: 2.6em; overflow: hidden; }
</style>
</head>
<body>
<div id="app">
    <div class="top">
        <a href="<?= base_url('consignaciones/' . $c->id) ?>">← Detalle</a>
        <span class="num"><?= esc($c->numero) ?></span>
        <span class="est"><?= $estadoTxt[0] ?></span>
    </div>

    <div class="info">
        <div><small>Vendedor</small><b><?= esc($c->vendedor_nombre) ?></b></div>
        <div><small>Paciente</small><b><?= esc($c->paciente_nombre ?? $c->nombre ?: '—') ?></b></div>
        <div><small>Fecha</small><b><?= date('d/m/Y', strtotime($c->fecha)) ?><?= $c->hora ? ' ' . substr($c->hora, 0, 5) : '' ?></b></div>
        <div><small>Doctor / Cliente</small><b><?= esc($c->doctor_nombre ?: ($c->cliente_nombre ?: '—')) ?></b></div>
    </div>

    <div class="list" id="list">
        <?php foreach ($detalles as $d):
            $ls = array_map(fn($l) => $l->numero_lote . '×' . rtrim(rtrim(number_format($l->cantidad, 2, '.', ''), '0'), '.'), $lotes[$d->id] ?? []);
        ?>
            <div class="row">
                <div style="min-width:0">
                    <div class="nm"><?= esc($d->producto_nombre) ?></div>
                    <div class="sub"><?= esc($d->producto_codigo) ?> · <?= rtrim(rtrim(number_format($d->cantidad, 2, '.', ''), '0'), '.') ?> × $<?= number_format($d->precio_unitario, 2) ?><?= $ls ? ' · ' . esc(implode(', ', $ls)) : '' ?></div>
                </div>
                <div class="amt">$<?= number_format($d->subtotal, 2) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($c->observaciones)): ?><div class="obs"><?= esc($c->observaciones) ?></div><?php endif; ?>
    <div class="tot"><span>Total · <?= count($detalles) ?> prod.</span><span>$<?= number_format($c->subtotal, 2) ?></span></div>
</div>
<script>
// Ajusta el tamaño de letra para que todo quepa sin scroll
(function () {
    const list = document.getElementById('list');
    function fit() {
        let fs = 17;
        list.style.fontSize = fs + 'px';
        while (fs > 7 && list.scrollHeight > list.clientHeight + 1 || fs > 7 && [...list.children].some(r => r.scrollHeight > r.clientHeight + 1)) {
            fs -= 0.5;
            list.style.fontSize = fs + 'px';
        }
    }
    fit();
    addEventListener('resize', fit);
    addEventListener('orientationchange', () => setTimeout(fit, 200));
})();
</script>
</body>
</html>

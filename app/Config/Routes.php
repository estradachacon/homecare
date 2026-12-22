<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

$routes->post('/login', 'AuthController::login');
$routes->get('/logout', 'AuthController::logout');
$routes->get('api/backup/estrada', 'Api\BackupController::index');

// Recuperación de contraseña (SIN AUTH)
$routes->group('auth', function ($routes) {
    $routes->post('send-reset-code', 'AuthController::sendResetCode');
    $routes->post('verify-reset-code', 'AuthController::verifyResetCode');
    $routes->post('reset-password', 'AuthController::resetPassword');
});

$routes->group('', ['filter' => 'auth'], function ($routes) {    // Grupo del Dashboard (requiere autenticación)
    $routes->get('/dashboard', 'DashboardController::index'); // Página principal del dashboard

    // Módulo de Pedidos
    $routes->group('orders', function ($routes) {
        $routes->resource('orders', [
            'controller' => 'OrderController'
        ]);
    });

    // Módulo de Reportes
    $routes->group('reports', function ($routes) {
        $routes->get('packages', 'ReportController::packages');
        $routes->post('packages', 'ReportController::packages');
        $routes->get('packages/excel', 'ReportController::packagesExcel');
        $routes->get('packages/pdf', 'ReportController::packagesPDF');
        $routes->get('trans', 'ReportController::trans');
        $routes->post('trans', 'ReportController::trans');
        $routes->get('trans/excel', 'ReportController::transExcel');
        $routes->get('trans/pdf', 'ReportController::transPDF');
        $routes->get('cashiersmovements', 'ReportController::cashiersmovements');
        $routes->post('cashiersmovements', 'ReportController::cashiersmovements');
        $routes->get('cashiersmovements/excel', 'ReportController::cashiersmovementsExcel');
        $routes->get('cashiersmovements/pdf', 'ReportController::cashiersmovementsPDF');
        $routes->get('users', 'ReportController::users');
        $routes->post('generate', 'ReportController::generate');
    });

    //Rutas para las notificaciones
    $routes->get('notifications/ultimas', 'Notifications::ultimas');
    $routes->get('notifications/leer/(:num)', 'Notifications::marcarLeida/$1');
    $routes->get('notifications', 'Notifications::index');
    $routes->get('notifications', 'Notifications::index');
    $routes->get('notifications-search', 'Notifications::search');

    // Mantenimientos de cajas
    $routes->presenter('cashiers', ['controller' => 'CashierController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('cashiers/delete', 'CashierController::delete');
    $routes->get('cashier/session/status', 'CashierController::sessionStatus');
    $routes->post('cashier/open', 'CashierController::open');
    $routes->get('cashier/available-amount', 'RemunerationController::availableAmount');
    $routes->get('cashier/transactions', 'CashierController::transactions');
    $routes->get('cashiers/summary/(:num)', 'CashierController::summary/$1');
    $routes->post('cashiers/close', 'CashierController::close');

    // Módulo de mantenimiento de usuarios
    $routes->presenter('users', ['controller' => 'UserController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('users/delete', 'UserController::delete');

    // Módulo de mantenimiento de sucursales
    $routes->get('branches-list', 'BranchController::list');
    $routes->presenter('branches', ['controller' => 'BranchController', 'only' => ['index', 'new', 'create', 'edit', 'update', 'delete']]);

    // Mantenimiento de sistema
    $routes->presenter('settings', ['controller' => 'SettingsController', 'only' => ['index', 'update']]);
    $routes->get('settings/edit', 'SettingsController::edit');
    $routes->post('settings/update', 'SettingsController::update');
    $routes->get('tools/clear-browser', 'SystemTools::clearClientData', ['filter' => 'auth']);
    $routes->get('system/logout-all', 'SystemTools::logoutAll', ['filter' => 'auth']);
    $routes->get('logs', 'BitacoraController::index');

    // Rutas para perfiles
    $routes->get('perfil', 'ProfileController::index');
    $routes->post('perfil/update', 'ProfileController::update');

    // Select2 Colonias
    $routes->get('ajax/colonias/search', 'UbicacionesController::searchColonias');

    // Módulo de mantenimiento de cuentas
    $routes->presenter('accounts', ['controller' => 'AccountController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('accounts/delete', 'AccountController::delete');
    $routes->get('accounts/searchAjax', 'AccountController::searchAjax');
    $routes->get('accounts-list', 'AccountController::list');
    $routes->post('accounts-transfer', 'AccountController::processTransfer');

    // Rutas para el módulo de transacciones
    $routes->get('transactions', 'TransactionsController::index');
    $routes->post('transactions/addSalida', 'TransactionsController::addSalida');

    //Rutas para el mantenimiento de roles 
    $routes->presenter('roles', ['controller' => 'RoleController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('roles/delete', 'RoleController::delete');
    $routes->get('access/(:num)', 'RoleController::access/$1');
    $routes->put('access/(:num)', 'RoleController::saveAccess/$1');

    //Rutas para reportería
    $routes->get('reports', 'ReportesController::index');
    // -- Reportes Maestro
    $routes->get('reports/saldos-antiguedad', 'ReportesController::formSaldosAntiguedad');
    $routes->get('reports/saldos-antiguedad-pdf', 'ReportesController::saldosAntiguedadPDF');
    $routes->get('reports/saldos-antiguedad', 'ReportesController::saldosAntiguedad');
    $routes->get('reports/saldos-antiguedad-detalle-pdf', 'ReportesController::saldosAntiguedadDetallePDF');
    // -- Reportes Vendedor
    $routes->get('reports/saldos-antiguedad-vendedor-pdf', 'ReportesController::saldosAntiguedadVendedorPDF');
    $routes->get('reports/saldos-antiguedad-vendedor-detalle-pdf', 'ReportesController::saldosAntiguedadVendedorDetallePDF');
    $routes->get('reports/saldos-tipo-item-pdf', 'ReportesController::saldosTipoItemPDF');
    // -- Reportes de Compras
    $routes->get('reports/compras', 'ReportesController::formCompras');
    $routes->get('reports/compras-pdf', 'ReportesController::comprasPDF');
    $routes->get('reports/compras-excel', 'ReportesController::comprasExcel');
    $routes->get('reports/compras-por-producto-pdf', 'ReportesController::comprasPorProductoPDF');
    // -- Reportes de Facturación
    $routes->get('reports/facturacion', 'ReportesController::facturacion');
    $routes->get('reports/facturacion-pdf', 'ReportesController::facturacionPDF');
    $routes->get('reports/facturacion-excel', 'ReportesController::facturacionExcel');
    $routes->get('reports/ventas-cliente-pdf', 'ReportesController::ventasClientePDF');
    $routes->get('reports/ventas-cliente-excel', 'ReportesController::ventasClienteExcel');
    $routes->get('reports/ventas-tipo-pdf', 'ReportesController::ventasTipoPDF');
    $routes->get('reports/ventas-tipo-excel', 'ReportesController::ventasTipoExcel');
    // -- Reportes Facturación/Vendedor (pruebas)
    $routes->get('reports/facturacion-vendedores-pdf', 'ReportesController::facturacionVendedoresPDF');
    $routes->get('reports/ventas-vendedores-excel', 'ReportesController::ventasVendedoresExcel');
    // -- Reporte de estados de cuenta
    $routes->get('reports/estado-cuenta-cliente-pdf', 'ReportesController::estadoCuentaClientePdf');
    // -- Reportes de quedans
    $routes->get('reports/quedans', 'ReportesController::quedans');
    $routes->get('reports/quedans-pdf', 'ReportesController::quedansPdf');
    $routes->get('reports/quedans-detalle-pdf', 'ReportesController::quedansDetallePdf');
    $routes->get('reports/quedans-excel', 'ReportesController::quedansExcel');
    // -- Reporte de Pagos Recibidos
    $routes->get('reports/pagos-recibidos-pdf',   'ReportesController::pagosRecibidosPDF');
    $routes->get('reports/pagos-recibidos-excel', 'ReportesController::pagosRecibidosExcel');
    // -- Reporte NE por Producto (Notas de Envío / Consignaciones)
    $routes->get('reports/ne-productos',          'ReportesController::notasEnvioProductos');
    // -- Reporte Facturación por Producto (mismo detalle, en función del período de facturación)
    $routes->get('reports/facturacion-productos', 'ReportesController::facturacionProductos');
    $routes->get('reports/facturacion-productos-pdf', 'ReportesController::facturacionProductosPDF');

    // Editor de PDF (cliente-side: PDF.js + Fabric.js + pdf-lib)
    $routes->get('pdf-editor', 'PdfEditorController::index');

    // Rutas para el módulo de facturación
    $routes->get('facturas', 'Facturas::index');
    $routes->get('facturas/carga', 'Facturas::carga');
    $routes->post('facturas/cargar', 'Facturas::procesarCarga');
    $routes->get('facturas/manual', 'Facturas::cargaManual');
    $routes->get('facturas/manual/template',    'Facturas::descargarPlantilla');
    $routes->get('facturas/manual/crear-macro', 'Facturas::crearPlantillaMacro');
    $routes->post('facturas/manual/preview',    'Facturas::previewManual');
    $routes->post('facturas/manual/process',    'Facturas::procesarCargaManual');
    $routes->post('facturas/validar-numero-control', 'Facturas::validarNumeroControl');
    $routes->post('facturas/verificar-cliente-duplicado', 'Facturas::verificarClienteDuplicado');
    $routes->get('facturas/(:num)/pdf', 'Facturas::pdf/$1');
    $routes->get('facturas/(:num)/qr', 'Facturas::qr/$1');
    $routes->get('facturas/(:num)/json', 'Facturas::json/$1');
    $routes->get('facturas/(:num)', 'Facturas::detalle/$1');
    $routes->post('facturas/anular/(:num)', 'Facturas::anular/$1');
    $routes->post('facturas/restaurar/(:num)', 'Facturas::restaurar/$1');
    $routes->post('facturas/eliminar/(:num)', 'Facturas::eliminar/$1');
    $routes->post('facturas/invalidar/(:num)', 'Facturas::invalidar/$1');
    $routes->post('facturas/validar-documento-relacionado', 'Facturas::validarDocumentoRelacionado');

    //Modulo de vendedores
    $routes->presenter('sellers', ['controller' => 'SellerController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->get('sellers-search', 'SellerController::search');
    $routes->post('sellers/delete', 'SellerController::delete');
    $routes->post('sellers/create-ajax', 'SellerController::createAjax');
    $routes->get('sellers/searchAjax', 'SellerController::searchAjax');
    $routes->get('sellers/filter-for-packages', 'SellerController::filterForPackages');
    $routes->post('facturas/cambiar-vendedor', 'Facturas::cambiarVendedor');

    // Rutas para el módulo de clientes
    $routes->get('clientes', 'ClienteController::index');
    $routes->post('clientes/store-ajax', 'ClienteController::storeAjax');
    $routes->get('clientes/duplicados', 'ClienteController::duplicados');
    $routes->post('clientes/fusionar-ajax', 'ClienteController::fusionarAjax');
    $routes->post('clientes/eliminar-ajax/(:num)', 'ClienteController::eliminarAjax/$1');
    $routes->get('clientes/(:num)', 'ClienteController::show/$1');
    $routes->get('clientes/buscar', 'ClienteController::buscar');
    $routes->get('clientes/buscarparaDTE', 'ClienteController::buscarparaDTE');
    $routes->get('clientes/edit/(:num)', 'ClienteController::edit/$1');
    $routes->post('clientes/update/(:num)', 'ClienteController::update/$1');
    $routes->get('clientes/cuentas-contables-select2', 'ClienteController::cuentasContablesSelect2');
    $routes->post('clientes/update/(:num)', 'ClienteController::update/$1');
    $routes->post('clientes/actualizar-giro/(:num)', 'ClienteController::actualizarGiroAjax/$1');
    $routes->post('clientes/cuentas-contables-crear', 'ClienteController::crearCuentaContableAjax');
    $routes->post('clientes/asignar-cuenta/(:num)', 'ClienteController::asignarCuentaAjax/$1');
    $routes->get('clientes/municipios-por-departamento', 'ClienteController::municipiosPorDepartamento');
    $routes->get('clientes/exportar-excel/(:num)', 'ClienteController::exportarExcel/$1');
    $routes->get('clientes/searchAjax', 'ClienteController::searchAjax');

    $routes->get('doctores', 'Doctores::index');
    $routes->post('doctores/guardar', 'Doctores::guardar');
    $routes->post('doctores/eliminar/(:num)', 'Doctores::eliminar/$1');
    $routes->get('doctores/searchAjax',  'Doctores::searchAjax');
    $routes->post('doctores/storeAjax', 'Doctores::storeAjax');

    // Catálogo Tipo de Nota
    $routes->get('tipo-notas', 'TipoNotas::index');
    $routes->get('tipo-notas/searchAjax', 'TipoNotas::searchAjax');
    $routes->post('tipo-notas/storeAjax', 'TipoNotas::storeAjax');
    $routes->post('tipo-notas/guardar', 'TipoNotas::guardar');
    $routes->post('tipo-notas/eliminar/(:num)', 'TipoNotas::eliminar/$1');

    // Pacientes
    $routes->get('pacientes',                      'PacientesController::index');
    $routes->post('pacientes/guardar',             'PacientesController::guardar');
    $routes->post('pacientes/eliminar/(:num)',      'PacientesController::eliminar/$1');
    $routes->get('pacientes/searchAjax',           'PacientesController::searchAjax');
    $routes->post('pacientes/storeAjax',           'PacientesController::storeAjax');

    // Rutas para mantenimiento de tipos de venta
    $routes->get('tipo_venta', 'TipoVentaController::index');
    $routes->get('tipo_venta/searchAjax', 'TipoVentaController::searchAjax');
    $routes->get('tipo_venta-search', 'TipoVentaController::search');
    $routes->post('tipo_venta/delete', 'TipoVentaController::delete');
    $routes->presenter('tipo_venta', ['controller' => 'TipoVentaController', 'only' => ['new', 'create', 'edit', 'update']]);

    // Rutas para el módulo de pagos
    $routes->presenter('payments', ['controller' => 'PaymentController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->get('payments/facturas/(:num)', 'PaymentController::facturas/$1');
    $routes->get('payments/facturasPendientes/(:num)', 'PaymentController::facturasPendientes/$1');
    $routes->get('accounts-search', 'AccountController::search');
    $routes->get('facturas/preview/(:num)', 'Facturas::preview/$1');
    $routes->get('facturas/checkPagos/(:num)', 'Facturas::checkPagos/$1');
    $routes->post('payments/store', 'PaymentController::store');
    $routes->get('payments/(:num)', 'PaymentController::show/$1');
    $routes->get('payments/anular/(:num)', 'PaymentController::anular/$1');

    // Rutas para el módulo de inventarios
    $routes->get('inventory', 'InventoryController::index');
    $routes->post('productos/delete/(:num)', 'InventoryController::delete/$1');
    $routes->get('productos/searchAjax', 'InventoryController::searchAjax');
    $routes->get('productos/(:num)/kardex-excel', 'InventoryController::kardexExcel/$1');
    $routes->get('productos/(:num)', 'InventoryController::show/$1');
    $routes->get('inventory/excel', 'InventoryController::excel');
    $routes->post('inventory/update/(:num)', 'InventoryController::update/$1');
    $routes->post('inventory/store', 'InventoryController::store');
    $routes->get('inventory/plantilla-excel', 'InventoryController::plantillaExcel');
    $routes->post('inventory/importar-excel', 'InventoryController::importarExcel');
    $routes->get('clasificaciones/lista', 'ClasificacionController::lista');
    $routes->post('clasificaciones/guardar', 'ClasificacionController::guardar');
    $routes->post('clasificaciones/eliminar/(:num)', 'ClasificacionController::eliminar/$1');

    // Rutas para mantenimiento de proveedores
    $routes->get('proveedores', 'ProveedorController::index');
    $routes->get('proveedores/new', 'ProveedorController::new');
    $routes->post('proveedores/create', 'ProveedorController::create');
    $routes->get('proveedores/edit/(:num)', 'ProveedorController::edit/$1');
    $routes->post('proveedores/update/(:num)', 'ProveedorController::update/$1');
    $routes->post('proveedores/delete', 'ProveedorController::delete');
    $routes->get('proveedores-search', 'ProveedorController::search');
    $routes->post('proveedores/createAjax', 'ProveedorController::createAjax');
    $routes->get('proveedores/searchAjax', 'ProveedorController::searchAjax');

    // Rutas para Mantenimiento de Compras
    $routes->get('purchases', 'ComprasController::index');
    $routes->get('purchases/new', 'ComprasController::new');
    $routes->get('purchases/load', 'ComprasController::carga');
    $routes->post('purchases/processload', 'ComprasController::procesarCarga');
    $routes->post('purchases/validar-productos', 'ComprasController::validarProductos');
    $routes->get('purchases/manual', 'ComprasController::cargaManual');
    $routes->get('purchases/manual/template', 'ComprasController::descargarPlantilla');
    $routes->post('purchases/manual/preview', 'ComprasController::previewManual');
    $routes->post('purchases/manual/process', 'ComprasController::procesarCargaManual');
    $routes->get('purchases/(:num)', 'ComprasController::show/$1');
    $routes->post('purchases/delete/(:num)', 'ComprasController::delete/$1');
    $routes->post('purchases/validar-documento', 'ComprasController::validarDocumento');
    $routes->get('compras/preview/(:num)', 'ComprasController::preview/$1');

    // Rutas para mantenimiento de los pagos a compras
    $routes->get('compraspagos', 'ComprasPagosController::index');
    $routes->get('compraspagos/new',    'ComprasPagosController::new');
    $routes->post('compraspagos/store', 'ComprasPagosController::store');
    $routes->get('compraspagos/(:num)', 'ComprasPagosController::show/$1');
    $routes->get('compraspagos/anular/(:num)',            'ComprasPagosController::anular/$1');
    $routes->get('compraspagos/comprasPendientes/(:num)', 'ComprasPagosController::comprasPendientes/$1');


    // ─── EMISIÓN DTE ─────────────────────────────────────────────────────────
    $routes->get('emision-dte',                        'DteController::index');
    $routes->get('emision-dte/nuevo',                  'DteController::new');
    $routes->post('emision-dte/store',                 'DteController::store');
    $routes->post('emision-dte/preview-json',          'DteController::previewJson');
    $routes->get('emision-dte/proximo-numero/(:any)',   'DteController::proximoNumero/$1');
    $routes->get('emision-dte/(:num)',                 'DteController::show/$1');
    $routes->get('emision-dte/(:num)/estado',          'DteController::consultarEstado/$1');
    $routes->get('emision-dte/(:num)/nc',              'DteController::nuevaNc/$1');
    $routes->post('emision-dte/nc/store',              'DteController::storeNc');

    // ─── MÓDULO DE PEDIDOS ───────────────────────────────────────────────────
    $routes->get('pedidos',                               'PedidosController::index');
    $routes->get('pedidos/crear',                         'PedidosController::crear');
    $routes->post('pedidos/guardar',                      'PedidosController::guardar');
    $routes->get('pedidos/precio-producto',               'PedidosController::getPrecioProducto');
    $routes->post('pedidos/cliente-store-ajax',           'PedidosController::clienteStoreAjax');
    $routes->get('pedidos/(:num)',                        'PedidosController::show/$1');
    $routes->get('pedidos/(:num)/imprimir',               'PedidosController::imprimir/$1');
    $routes->get('pedidos/(:num)/editar',                 'PedidosController::editar/$1');
    $routes->post('pedidos/(:num)/actualizar',            'PedidosController::actualizar/$1');
    $routes->get('pedidos/(:num)/editar-vinculacion',     'PedidosController::editarVinculacionNE/$1');
    $routes->post('pedidos/(:num)/actualizar-vinculacion', 'PedidosController::actualizarVinculacionNE/$1');
    $routes->post('pedidos/(:num)/anular',                'PedidosController::anular/$1');
    $routes->post('pedidos/(:num)/asociar-factura',       'PedidosController::asociarFactura/$1');
    $routes->get('pedidos/facturas-cliente/(:num)',        'PedidosController::facturasCliente/$1');

    // ─── MÓDULO DE CONSIGNACIONES ─────────────────────────────────────────────
    $routes->get('consignaciones',                               'ConsignacionesController::index');
    $routes->get('consignaciones/crear',                         'ConsignacionesController::crear');
    $routes->post('consignaciones/guardar',                      'ConsignacionesController::guardar');
    $routes->get('consignaciones/crear-emergencia',              'ConsignacionesController::crearEmergencia');
    $routes->post('consignaciones/guardar-emergencia',           'ConsignacionesController::guardarEmergencia');
    $routes->get('consignaciones/(:num)',                        'ConsignacionesController::show/$1');
    $routes->get('consignaciones/(:num)/imprimir',               'ConsignacionesController::imprimir/$1');
    $routes->get('consignaciones/(:num)/resumen',                'ConsignacionesController::resumen/$1');
    $routes->get('consignaciones/(:num)/cerrar',                 'ConsignacionesController::cerrar/$1');
    $routes->post('consignaciones/(:num)/procesar-cierre',       'ConsignacionesController::procesarCierre/$1');
    $routes->post('consignaciones/cierre-detalle/(:num)/foto',   'ConsignacionesController::resubirFotoDevolucion/$1');
    $routes->post('consignaciones/(:num)/anular',                'ConsignacionesController::anular/$1');
    $routes->get('consignaciones/(:num)/editar',                 'ConsignacionesController::editar/$1');
    $routes->post('consignaciones/(:num)/actualizar',            'ConsignacionesController::actualizar/$1');
    $routes->post('consignaciones/(:num)/aprobar',               'ConsignacionesController::aprobar/$1');
    $routes->post('consignaciones/(:num)/rechazar',              'ConsignacionesController::rechazar/$1');
    $routes->post('consignaciones/(:num)/autorizar-lotes',       'ConsignacionesController::autorizarLotes/$1');
    $routes->get('consignaciones/precio-ajax',                   'ConsignacionesController::getPrecioAjax');
    $routes->get('consignaciones/search-para-pedido',            'ConsignacionesController::searchParaPedidoAjax');
    // Alertas operativas
    $routes->get('alertas/conteos',                              'AlertasController::conteos');
    $routes->get('consignaciones/productos-para-pedido/(:num)',  'ConsignacionesController::productosParaPedidoAjax/$1');
    $routes->get('consignaciones/facturas-vendedor/(:num)',       'ConsignacionesController::facturasVendedor/$1');
    // Lotes
    $routes->get('consignaciones/lotes',                         'ConsignacionesController::lotes');
    $routes->post('consignaciones/lotes/guardar',                'ConsignacionesController::guardarLote');
    $routes->post('consignaciones/lotes/(:num)/eliminar',        'ConsignacionesController::eliminarLote/$1');
    $routes->get('consignaciones/lotes-por-producto',            'ConsignacionesController::lotesPorProducto');
    $routes->get('consignaciones/detalle-lotes/(:num)',          'ConsignacionesController::detalleLotes/$1');
    $routes->post('consignaciones/detalle-lotes/(:num)/guardar', 'ConsignacionesController::guardarDetalleLotes/$1');
    // Precios
    $routes->get('consignaciones/precios',                       'ConsignacionesController::precios');
    $routes->post('consignaciones/precios/guardar',              'ConsignacionesController::guardarPrecio');
    $routes->post('consignaciones/precios/(:num)/eliminar',      'ConsignacionesController::eliminarPrecio/$1');
    // Reportes
    $routes->get('consignaciones/reportes',                      'ConsignacionesController::reportes');
    $routes->get('consignaciones/reportes/notas',                'ConsignacionesController::reporteNotas');
    $routes->get('consignaciones/reportes/productos',            'ConsignacionesController::reporteProductos');
    $routes->get('consignaciones/reportes/pacientes',            'ConsignacionesController::reportePacientes');
    $routes->get('consignaciones/reportes/doctores',             'ConsignacionesController::reporteDoctores');
    $routes->get('consignaciones/reportes/clientes',             'ConsignacionesController::reporteClientes');

    // Rutas para el módulo de recuperos (CXC)
    $routes->get('recuperos',                          'RecuperosController::index');
    $routes->get('recuperos/nuevo',                    'RecuperosController::nuevo');
    $routes->post('recuperos/guardar',                 'RecuperosController::store');
    $routes->get('recuperos/archivo/(:num)',           'RecuperosController::archivo/$1');
    $routes->get('recuperos/(:num)',                   'RecuperosController::show/$1');
    $routes->post('recuperos/anular/(:num)',            'RecuperosController::anular/$1');
    $routes->get('recuperos/facturas-pendientes/(:num)', 'RecuperosController::facturasPendientes/$1');
    $routes->get('recuperos/detalle-factura/(:num)',     'RecuperosController::detalleFactura/$1');
    $routes->get('recuperos/activos-cliente/(:num)',     'RecuperosController::activosPorCliente/$1');

    // Rutas para mantenimiento de Queda
    $routes->get('quedans', 'Quedans::index');
    $routes->get('quedans/crear', 'Quedans::crear');
    $routes->post('quedans/guardar', 'Quedans::guardar');
    $routes->get('quedans/facturas-cliente/(:num)', 'Quedans::facturasCliente/$1');
    $routes->get('quedans/(:num)', 'Quedans::show/$1');
    $routes->post('quedans/anular/(:num)', 'Quedans::anular/$1');

    // Rutas para mantenimiento de Comisiones
    $routes->get('comisiones/', 'Comisiones::index');
    $routes->get('comisiones/(:num)', 'Comisiones::ver/$1');
    $routes->get('comisiones/configuracion', 'Comisiones::config');
    $routes->post('comisiones/guardarGeneral', 'Comisiones::guardarGeneral');
    $routes->post('comisiones/guardarVendedores', 'Comisiones::guardarVendedores');
    $routes->post('comisiones/guardarReglas', 'Comisiones::guardarReglas');
    $routes->post('comisiones/guardarMargen', 'Comisiones::guardarMargen');
    $routes->post('comisiones/vendedor/add', 'Comisiones::addVendedor');
    $routes->post('comisiones/vendedor/update', 'Comisiones::updateVendedor');
    $routes->post('comisiones/vendedor/delete', 'Comisiones::deleteVendedor');
    $routes->get('comisiones/reportes', 'Comisiones::reportes');
    $routes->get('comisiones/generar', 'Comisiones::generar');
    $routes->post('comisiones/getDocumentos', 'Comisiones::getDocumentos');
    $routes->post('comisiones/guardar', 'Comisiones::guardar');
    
    //Rutas para pruebas locales de autenticacion y emisión
    $routes->get('test-hacienda', 'TestController::hacienda');

    //Emision de DTE legal
    $routes->get('factura/crear', 'DteController::new');

    // ─── MÓDULO DE CONTABILIDAD ────────────────────────────────────
    $routes->get('contabilidad', 'ContabilidadController::index');

    // Plan de Cuentas
    $routes->get('contabilidad/plan-cuentas',            'ContPlanCuentasController::index');
    $routes->post('contabilidad/plan-cuentas/store',     'ContPlanCuentasController::store');
    $routes->post('contabilidad/plan-cuentas/update/(:num)', 'ContPlanCuentasController::update/$1');
    $routes->post('contabilidad/plan-cuentas/delete',    'ContPlanCuentasController::delete');
    $routes->get('contabilidad/plan-cuentas/search',     'ContPlanCuentasController::searchAjax');
    $routes->get('contabilidad/plan-cuentas/get/(:num)', 'ContPlanCuentasController::getById/$1');

    // Períodos
    $routes->get('contabilidad/periodos',                    'ContPeriodosController::index');
    $routes->post('contabilidad/periodos/store',             'ContPeriodosController::store');
    $routes->post('contabilidad/periodos/cerrar/(:num)',      'ContPeriodosController::cerrar/$1');
    $routes->post('contabilidad/periodos/reabrir/(:num)',     'ContPeriodosController::reabrir/$1');

    // Asientos Contables
    $routes->get('contabilidad/asientos',                        'ContAsientosController::index');
    $routes->get('contabilidad/asientos/nuevo',                  'ContAsientosController::nuevo');
    $routes->post('contabilidad/asientos/store',                 'ContAsientosController::store');
    $routes->get('contabilidad/asientos/plantilla-venta',        'ContAsientosController::plantillaVenta');
    $routes->get('contabilidad/asientos/(:num)',                 'ContAsientosController::show/$1');
    $routes->get('contabilidad/asientos/editar/(:num)',          'ContAsientosController::edit/$1');
    $routes->post('contabilidad/asientos/actualizar/(:num)',     'ContAsientosController::update/$1');
    $routes->post('contabilidad/asientos/aprobar/(:num)',        'ContAsientosController::aprobar/$1');
    $routes->post('contabilidad/asientos/anular/(:num)',         'ContAsientosController::anular/$1');

    // Listados
    $routes->get('contabilidad/listados/relacion-cuentas',   'ContReportesController::relacionCuentas');
    $routes->get('contabilidad/listados/costos',             'ContReportesController::costos');
    $routes->get('contabilidad/listados/gastos',             'ContReportesController::gastos');
    $routes->get('contabilidad/listados/comparativos',       'ContReportesController::comparativos');
    $routes->get('contabilidad/listados/catalogos',          'ContReportesController::catalogos');

    // Reportes
    $routes->get('contabilidad/reportes/diario',             'ContReportesController::diario');
    $routes->get('contabilidad/reportes/mayor',              'ContReportesController::mayor');
    $routes->get('contabilidad/reportes/auxiliar',           'ContReportesController::auxiliar');
    $routes->get('contabilidad/reportes/auxiliar/excel',     'ContReportesController::auxiliarExcel');

    // Procesos
    $routes->get('contabilidad/procesos/cierre-mes',                 'ContProcesosController::cierreMes');
    $routes->post('contabilidad/procesos/cierre-mes/ejecutar',       'ContProcesosController::ejecutarCierreMes');
    $routes->get('contabilidad/procesos/cierre-anual',               'ContProcesosController::cierreAnual');
    $routes->post('contabilidad/procesos/cierre-anual/ejecutar',     'ContProcesosController::ejecutarCierreAnual');
    $routes->post('contabilidad/procesos/cierre-anual/reabrir',      'ContProcesosController::reabrirCierreAnual');

    // Remesas Contables
    $routes->get('contabilidad/remesas',                         'ContRemesasController::index');
    $routes->get('contabilidad/remesas/nuevo',                   'ContRemesasController::nuevo');
    $routes->post('contabilidad/remesas/store',                  'ContRemesasController::store');
    $routes->get('contabilidad/remesas/asientos-disponibles',    'ContRemesasController::asientosDisponibles');
    $routes->post('contabilidad/remesas/anular/(:num)',          'ContRemesasController::anular/$1');
    $routes->get('contabilidad/remesas/(:num)',                  'ContRemesasController::show/$1');

    // Mantenimientos — Tipos de Partida
    $routes->get('contabilidad/mantenimientos/tipos-partida',                  'ContTiposPartidaController::index');
    $routes->post('contabilidad/mantenimientos/tipos-partida/store',           'ContTiposPartidaController::store');
    $routes->post('contabilidad/mantenimientos/tipos-partida/update/(:num)',   'ContTiposPartidaController::update/$1');
    $routes->post('contabilidad/mantenimientos/tipos-partida/delete/(:num)',   'ContTiposPartidaController::delete/$1');
    $routes->get('contabilidad/mantenimientos/tipos-partida/search',           'ContTiposPartidaController::search');

    // Mantenimientos
    $routes->get('contabilidad/mantenimientos/acumulados',           'ContReportesController::acumuladosActuales');
    $routes->get('contabilidad/mantenimientos/acumulados-historicos','ContReportesController::acumuladosHistoricos');
    $routes->get('contabilidad/mantenimientos/transacciones-hist',   'ContReportesController::transaccionesHistoricas');

    // Configuración
    $routes->get('contabilidad/configuracion',               'ContConfiguracionController::index');
    $routes->post('contabilidad/configuracion/guardar',      'ContConfiguracionController::guardar');
});

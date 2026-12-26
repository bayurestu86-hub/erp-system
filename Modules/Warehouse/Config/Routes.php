<?php

/**
 * Route modul Warehouse. Ditemukan otomatis oleh CodeIgniter.
 * Untuk membatasi role: ['filter' => 'auth:admin,manager'].
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('warehouse', [
    'namespace' => 'Modules\Warehouse\Controllers',
    'filter'    => 'auth:admin',
], static function ($routes) {
    $routes->get('/', 'Home::index');
    $routes->get('process-chemical-requirements/(:num)', 'ProcessChemicalRequirements::show/$1', ['filter' => 'auth:admin']);
    $routes->post('process-chemical-requirements/(:num)/snapshot', 'ProcessChemicalRequirements::storeSnapshot/$1', ['filter' => 'auth:admin']);
    $routes->get('process-chemical-requirements/(:num)/runs/(:num)', 'ProcessChemicalRequirements::run/$1/$2', ['filter' => 'auth:admin']);
    $routes->group('process-chemical-allocations', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'ProcessChemicalAllocations::index');
        $routes->post('store', 'ProcessChemicalAllocations::store');
        $routes->post('issue', 'ProcessChemicalAllocations::issue');
    });
    $routes->get('process-chemical-mass-balance', 'ProcessChemicalMassBalance::index', ['filter' => 'auth:admin']);
    $routes->get('process-chemical-consumption', 'ProcessChemicalConsumption::index', ['filter' => 'auth:admin']);
    $routes->post('process-chemical-consumption/store', 'ProcessChemicalConsumption::store', ['filter' => 'auth:admin']);
    $routes->group('process-chemical-reconciliation', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'ProcessChemicalReconciliation::index');
        $routes->post('return', 'ProcessChemicalReconciliation::storeReturn');
        $routes->post('loss-request', 'ProcessChemicalReconciliation::requestLoss');
        $routes->post('loss-decision', 'ProcessChemicalReconciliation::decideLoss');
    });
    $routes->get('chemical-stocks', 'ChemicalWarehouses::stockIndex', ['filter' => 'auth:admin']);
    $routes->group('chemical-warehouses', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'ChemicalWarehouses::index');
        $routes->post('datatable', 'ChemicalWarehouses::datatable');
        $routes->post('store', 'ChemicalWarehouses::store');
        $routes->post('update/(:num)', 'ChemicalWarehouses::update/$1');
        $routes->post('delete/(:num)', 'ChemicalWarehouses::delete/$1');
        $routes->get('(:num)/stock', 'ChemicalWarehouses::stock/$1');
        $routes->post('(:num)/stock/datatable', 'ChemicalWarehouses::stockDatatable/$1');
        $routes->post('(:num)/movements/datatable', 'ChemicalWarehouses::movementDatatable/$1');
        $routes->post('(:num)/movements/store', 'ChemicalWarehouses::recordMovement/$1');
        $routes->get('(:num)/movements/(:num)', 'ChemicalWarehouses::getMovement/$1/$2');
        $routes->post('(:num)/movements/(:num)', 'ChemicalWarehouses::updateMovement/$1/$2');
        $routes->post('(:num)/movements/(:num)/delete', 'ChemicalWarehouses::deleteMovement/$1/$2');
        $routes->post('(:num)/opening-balances/store', 'ChemicalWarehouses::saveOpeningBalance/$1');
        $routes->get('(:num)/opening-balances/import', 'ChemicalWarehouses::openingBalanceImport/$1');
        $routes->post('(:num)/opening-balances/import/upload', 'ChemicalWarehouses::uploadOpeningBalanceImport/$1');
        $routes->post('(:num)/opening-balances/import/validate', 'ChemicalWarehouses::validateOpeningBalanceImportSheet/$1');
        $routes->post('(:num)/opening-balances/import/sheet', 'ChemicalWarehouses::validateOpeningBalanceImportSheet/$1');
        $routes->post('(:num)/opening-balances/import/start', 'ChemicalWarehouses::startOpeningBalanceImport/$1');
        $routes->post('(:num)/opening-balances/import/batch', 'ChemicalWarehouses::processOpeningBalanceImportBatch/$1');
        $routes->post('(:num)/opening-balances/import/commit', 'ChemicalWarehouses::commitOpeningBalanceImport/$1');
        $routes->post('(:num)/opening-balances/import/discard', 'ChemicalWarehouses::discardOpeningBalanceImport/$1');
        $routes->get('(:num)/config', 'ChemicalWarehouses::getConfig/$1');
        $routes->post('(:num)/config', 'ChemicalWarehouses::saveConfig/$1');
    });
    $routes->group('chemicals', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'Chemicals::index');
        $routes->post('datatable', 'Chemicals::datatable');
        $routes->get('conversions', 'Chemicals::conversions');
        $routes->get('conversions/data', 'Chemicals::conversionsData');
        $routes->post('conversions/store', 'Chemicals::storeConversion');
        $routes->post('conversions/update/(:num)', 'Chemicals::updateConversion/$1');
        $routes->post('conversions/delete/(:num)', 'Chemicals::deleteConversion/$1');
        $routes->get('import', 'Chemicals::import');
        $routes->post('import/upload', 'Chemicals::uploadImport');
        $routes->post('import/validate', 'Chemicals::validateImportSheet');
        $routes->post('import/start', 'Chemicals::startImport');
        $routes->post('import/batch', 'Chemicals::processImportBatch');
        $routes->post('import/commit', 'Chemicals::commitImport');
        $routes->post('import/discard', 'Chemicals::discardImport');
        $routes->post('store', 'Chemicals::store');
        $routes->post('update/(:num)', 'Chemicals::update/$1');
        $routes->post('delete/(:num)', 'Chemicals::delete/$1');
    });
    $routes->group('dyeing-formulations', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'DyeingFormulations::index');
        $routes->post('warehouse-settings', 'DyeingFormulations::warehouseSettings');
    });
    $routes->group('formulation-stocks', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'FinishingFormulationStocks::index');
        $routes->post('stock/datatable', 'FinishingFormulationStocks::stockDatatable');
        $routes->post('movements/datatable', 'FinishingFormulationStocks::movementDatatable');
        $routes->post('movements/store', 'FinishingFormulationStocks::storeMovement');
        $routes->get('summary', 'FinishingFormulationStocks::summary');
        $routes->get('recipe/(:num)', 'FinishingFormulationStocks::recipe/$1');
        $routes->post('opening-balances/store', 'FinishingFormulationStocks::storeOpeningBalances');
        $routes->post('opening-balances/update', 'FinishingFormulationStocks::updateOpeningBalance');
    });
    $routes->group('finishing-formulations', ['filter' => 'auth:admin'], static function ($routes) {
        $routes->get('/', 'FinishingFormulations::index');
        $routes->match(['get', 'post'], 'warehouse-settings', 'FinishingFormulations::warehouseSettings');
        $routes->post('datatable', 'FinishingFormulations::datatable');
        $routes->get('create', 'FinishingFormulations::create');
        $routes->get('create/(:num)', 'FinishingFormulations::create/$1');
        $routes->get('part-nos', 'FinishingFormulations::partNos');
        $routes->post('store', 'FinishingFormulations::store');
        $routes->get('edit/(:num)', 'FinishingFormulations::edit/$1');
        $routes->get('copy/(:num)', 'FinishingFormulations::copyAsNew/$1');
        $routes->post('update/(:num)', 'FinishingFormulations::update/$1');
        $routes->get('history/(:num)', 'FinishingFormulations::history/$1');
        $routes->get('(:num)/items', 'FinishingFormulations::items/$1');
        $routes->get('(:num)/document/(:num)', 'FinishingFormulations::document/$1/$2');
    });
});

$routes->get('chemical-master', static fn() => redirect()->to('/warehouse/chemicals'), ['filter' => 'auth:admin']);

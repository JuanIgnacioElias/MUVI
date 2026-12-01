<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

$routes->get('/', 'Home::index');

// Autenticación
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::processRegister');

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::processLogin');

$routes->get('logout', 'Auth::logout', ['filter' => 'auth']);

// Administrador
$routes->group('admin', [
    'filter' => 'verificarRol:ADMINISTRADOR'
], static function ($routes) {
    $routes->get('dashboard', 'AdminController::index');
    $routes->get('usuarios', 'AdminController::listarUsuarios');
    $routes->post(
        'usuarios/actualizar-rol',
        'AdminController::actualizarRol'
    );
});

// Empleado y administrador
$routes->group('empleado', [
    'filter' => 'verificarRol:EMPLEADO,ADMINISTRADOR'
], static function ($routes) {
    $routes->get('panel', 'EmpleadoController::index');
    $routes->get('pedidos', 'PedidosController::listar');
});

// Cliente
$routes->group('cliente', [
    'filter' => 'verificarRol:CLIENTE'
], static function ($routes) {
    $routes->get('mi-cuenta', 'ClienteController::index');
    $routes->get('perfil', 'ClienteController::perfil');
    $routes->post('perfil', 'ClienteController::actualizarPerfil');
});

// Compras: cada acción también valida el rol y la propiedad
// de la compra dentro del controlador.
$routes->group('compras', [
    'filter' => 'verificarRol:CLIENTE,EMPLEADO,ADMINISTRADOR'
], static function ($routes) {
    $routes->get('', 'Compras::index');
    $routes->get('nuevo', 'Compras::nuevo');
    $routes->post('guardar', 'Compras::guardar');
    $routes->get('editar/(:num)', 'Compras::editar/$1');
    $routes->post('actualizar/(:num)', 'Compras::actualizar/$1');
    $routes->post('eliminar/(:num)', 'Compras::eliminar/$1');
});

   $routes->get('/pago', 'pago::index');
   $routes->post('/pago', 'pago::form');
   $routes->get('pago/nuevo', 'Pago::nuevo');
$routes->post('pago/guardarWeb', 'Pago::guardarWeb');
$routes->get('sala', 'ButacaController::mostrarPantalla');
// Combos: cualquiera puede verlos
$routes->get('combos', 'ComboController::index');

// Solo el cliente puede elegir combos para comprar
$routes->post('combos/seleccionar', 'ComboController::seleccionar', [
    'filter' => 'verificarRol:CLIENTE'
]);

// Solo el administrador puede agregar combos
$routes->group('combos', [
    'filter' => 'verificarRol:ADMINISTRADOR'
], static function ($routes) {
    $routes->get('nuevo', 'ComboController::nuevo');
    $routes->post('guardar', 'ComboController::guardar');
});
$routes->get('butaca','ButacaController::mostrarPantalla');
$routes->resource('butacacontroller', ['controller' => 'App\Controllers\ButacaController']);
// Funciones (cartelera)
// Cualquier usuario logueado puede ver la cartelera
$routes->get('funcion', 'FuncionController::index', ['filter' => 'auth']);

// Solo el cliente puede elegir una función para comprar
$routes->get('funcion/seleccionar/(:num)', 'FuncionController::seleccionar/$1', [
    'filter' => 'verificarRol:CLIENTE'
]);

// Solo empleado y administrador pueden gestionar funciones
$routes->group('funcion', [
    'filter' => 'verificarRol:EMPLEADO,ADMINISTRADOR'
], static function ($routes) {
    $routes->get('create', 'FuncionController::create');
    $routes->post('store', 'FuncionController::store');
    $routes->get('edit/(:num)', 'FuncionController::edit/$1');
    $routes->post('update/(:num)', 'FuncionController::update/$1');
    $routes->get('delete/(:num)', 'FuncionController::delete/$1');
});

// Películas
// Cualquiera puede ver el catálogo y el detalle de una película
// (el detalle incluye las funciones programadas de esa película).
$routes->get('peliculas', 'PeliculaController::catalogo');
$routes->get('peliculas/(:num)', 'PeliculaController::detalle/$1');

// Solo el administrador puede agregar, editar y eliminar películas
$routes->group('admin/peliculas', [
    'filter' => 'verificarRol:ADMINISTRADOR'
], static function ($routes) {
    $routes->get('', 'PeliculaController::administrar');
    $routes->get('nueva', 'PeliculaController::nueva');
    $routes->post('guardar', 'PeliculaController::guardar');
    $routes->get('editar/(:num)', 'PeliculaController::editar/$1');
    $routes->post('actualizar/(:num)', 'PeliculaController::actualizar/$1');
    $routes->post('eliminar/(:num)', 'PeliculaController::eliminar/$1');
});

$routes->get('admin/salas/(:num)', 'ButacaController::editor/$1');
$routes->post('admin/salas/guardar/(:num)', 'ButacaController::guardarMapa/$1');

// Rutas de Butacas para el flujo de compra
$routes->get('butacas', 'ButacaController::mostrarPantalla');
$routes->post('butacas/seleccionar', 'ButacaController::seleccionar');

// Ruta opcional por si el cliente no quiere combos
$routes->get('combos/omitir', 'ComboController::omitir');


$routes->get('pago/mpExito', 'Pago::mpExito');
$routes->get('pago/mpFallo', 'Pago::mpFallo');
$routes->get('pago/mpPendiente', 'Pago::mpPendiente');
$routes->post('pago/webhook', 'Pago::webhook');



// 1. RUTAS DE AUTENTICACIÓN DE USUARIO
    // 1.1 Definí la ruta para mostrar el formulario de registro
    // 1.2 Definí la ruta para procesar el formulario de registro
    // 1.3 Definí la ruta para mostrar el formulario de inicio de sesión
    // 1.4 Definí la ruta para procesar el formulario de inicio de sesión
    // 1.5 Definí la ruta para cerrar sesión
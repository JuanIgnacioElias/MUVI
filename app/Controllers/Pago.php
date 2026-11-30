<?php

namespace App\Controllers;

use App\Models\PagoModel;
use CodeIgniter\API\ResponseTrait;

class Pago extends BaseController
{
    use ResponseTrait;

    protected $pagoModel;

    public function __construct()
    {
        $this->pagoModel = new PagoModel();
    }

    // =========================================================================
    // VISTAS WEB (Control de flujo e Interfaz del Navegador)
    // =========================================================================

    public function index()
    {
        $session = session();

        // Verificamos si es personal del cine (por rol en sesión o por ?admin=true en la URL)
        $rolUsuario     = $session->get('rol') ?? 'Cliente';
        $esAdminUrl     = $this->request->getGet('admin') === 'true';
        $esPersonalCine = $esAdminUrl || in_array(strtolower($rolUsuario), ['admin', 'administrador', 'empleado', 'boleteria']);

        $data = [
            'esPersonalCine' => $esPersonalCine,
            'rolUsuario'     => $rolUsuario,
            'pagos'          => $esPersonalCine ? $this->pagoModel->findAll() : [],
            'resumen'        => $this->pagoModel->obtenerResumenDesdeSesion($session),
        ];

        return view('Pago/index', $data); 
    }

    public function nuevo()
    {
        $data = [
            'resumen' => $this->pagoModel->obtenerResumenDesdeSesion(session()),
        ];

        return view('Pago/form', $data);
    }

    public function guardarWeb()
    {
        $metodoPago = $this->request->getPost('metodo_pago');
        $moneda     = $this->request->getPost('moneda') ?? 'ars';

        // Obtenemos el total real desde el modelo para evitar manipulación desde el navegador
        $resumen = $this->pagoModel->obtenerResumenDesdeSesion(session());

        if ($resumen['total_redondeado'] <= 0) {
            return redirect()->back()->with('errors', ['El monto debe ser mayor a 0.']);
        }

        // Si elige Mercado Pago, va primero a pagar antes de guardar en la base de datos
        if ($metodoPago === 'mercado pago') {
            session()->set('mp_moneda_temp', $moneda);
            return $this->iniciarMercadoPago($resumen);
        }

        // Si elige Efectivo o Tarjeta, guarda directo como siempre
        $estado = ($metodoPago === 'efectivo') ? 'Pendiente' : 'Pagado';

        $data = [
            'monto'       => $resumen['total_redondeado'],
            'moneda'      => $moneda,
            'metodo_pago' => $metodoPago,
            'estado'      => $estado,
            'id_usuario'  => (int) session()->get('id') ?: null,
        ];

        if ($this->pagoModel->insert($data)) {
            $this->limpiarSesionCarrito();
            return redirect()->to(base_url('funcion'))->with('success', '¡Su pago ha sido registrado con éxito! Disfrute la función.');
        }

        return redirect()->back()->withInput()->with('errors', $this->pagoModel->errors());
    }

    // =========================================================================
    // MÉTODOS DE MERCADO PAGO
    // =========================================================================

    private function iniciarMercadoPago(array $resumen)
    {
        $accessToken = env('MP_ACCESS_TOKEN');
        $items = [];

        if ($resumen['entradas_cant'] > 0) {
            $pelicula = $resumen['funcion']['pelicula_titulo'] ?? 'Función de Cine';
            $items[] = [
                'title'       => "Entradas: {$pelicula} (Butacas: {$resumen['butacas_texto']})",
                'quantity'    => (int) $resumen['entradas_cant'],
                'currency_id' => 'ARS',
                'unit_price'  => (float) $resumen['entrada_unit'],
            ];
        }

        if (!empty($resumen['combos'])) {
            foreach ($resumen['combos'] as $c) {
                $items[] = [
                    'title'       => "Combo: {$c['comida']} + {$c['bebida']}",
                    'quantity'    => (int) $c['cantidad_limpia'],
                    'currency_id' => 'ARS',
                    'unit_price'  => (float) $c['precio'],
                ];
            }
        }

        $preferencia = [
            'items' => $items,
            'back_urls' => [
                'success' => base_url('pago/mpExito'),
                'failure' => base_url('pago/mpFallo'),
                'pending' => base_url('pago/mpExito'),
            ],
        ];

        $client = \Config\Services::curlrequest();

        $response = $client->post('https://mercadopago.com', [
            'headers' => [
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type'  => 'application/json',
            ],
            'json'        => $preferencia,
            'http_errors' => false,
            'verify'      => false,
        ]);

        $body = json_decode($response->getBody(), true);

        if (isset($body['init_point'])) {
            return redirect()->to($body['init_point']);
        }

        return redirect()->back()->with('errors', ['Error de Mercado Pago: ' . ($body['message'] ?? 'No se pudo generar el link')]);
    }

    public function mpExito()
    {
        $status = $this->request->getGet('status');

        if ($status === 'approved' || $status === 'pending') {
            $resumen = $this->pagoModel->obtenerResumenDesdeSesion(session());

            if ($resumen['total_redondeado'] <= 0) {
                return redirect()->to(base_url('funcion'));
            }

            $data = [
                'monto'       => $resumen['total_redondeado'],
                'moneda'      => session()->get('mp_moneda_temp') ?? 'ars',
                'metodo_pago' => 'mercado pago',
                'estado'      => ($status === 'approved') ? 'Pagado' : 'Pendiente',
                'id_usuario'  => (int) session()->get('id') ?: null,
            ];

            if ($this->pagoModel->insert($data)) {
                $this->limpiarSesionCarrito();
                return redirect()->to(base_url('funcion'))->with('success', '¡Pago con Mercado Pago aprobado y registrado! Disfrute la función.');
            }
        }

        return redirect()->to(base_url('pago'))->with('errors', ['No se pudo verificar el pago.']);
    }

    public function mpFallo()
    {
        return redirect()->to(base_url('pago'))->with('errors', ['El pago en Mercado Pago fue cancelado o rechazado.']);
    }

    private function limpiarSesionCarrito()
    {
        session()->remove([
            'id_funcion', 'id_sala', 'butacas_seleccionadas',
            'entradas_cantidad', 'entrada_precio_unit', 'entradas_es_4d',
            'entradas_total', 'combos_seleccionados', 'combos_total',
            'mp_moneda_temp'
        ]);
        session()->setFlashdata('clear_cart', true);
    }

    // =========================================================================
    // ENDPOINTS API REST
    // =========================================================================

    public function apiIndex()
    {
        $pagos = $this->pagoModel->findAll();
        return $this->respond($pagos, 200);
    }

    public function show($id = null)
    {
        $pago = $this->pagoModel->find($id);

        if (!$pago) {
            return $this->failNotFound('El pago solicitado no existe.');
        }

        return $this->respond($pago, 200);
    }

    public function create()
    {
        $data = [
            'monto'       => $this->request->getVar('monto'),
            'moneda'      => $this->request->getVar('moneda'),
            'metodo_pago' => $this->request->getVar('metodo_pago'),
            'estado'      => $this->request->getVar('estado'),
        ];

        if (!$this->pagoModel->insert($data)) {
            return $this->respond(['errors' => $this->pagoModel->errors()], 400);
        }

        return $this->respond([
            'status'  => 201,
            'message' => 'Pago registrado con éxito.',
            'id_pago' => $this->pagoModel->getInsertID()
        ], 201);
    }

    public function update($id = null)
    {
        if (!$this->pagoModel->find($id)) {
            return $this->failNotFound('No se puede actualizar. El pago no existe.');
        }

        $data = [
            'estado' => $this->request->getVar('estado')
        ];

        if (!$this->pagoModel->update($id, $data)) {
            return $this->respond(['errors' => $this->pagoModel->errors()], 400);
        }

        return $this->respond([
            'status'  => 200,
            'message' => 'Estado del pago actualizado correctamente.'
        ], 200);
    }
}

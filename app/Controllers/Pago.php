<?php

namespace App\Controllers;

use App\Models\PagoModel;
use CodeIgniter\API\ResponseTrait;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\MercadoPagoConfig;

class Pago extends BaseController
{
    use ResponseTrait;

    protected $pagoModel;

    public function __construct()
    {
        $this->pagoModel = new PagoModel();
        MercadoPagoConfig::setAccessToken(env('MP_ACCESS_TOKEN'));
        MercadoPagoConfig::setRuntimeEnviroment(MercadoPagoConfig::LOCAL);
    }

    public function index()
    {
        $session        = session();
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
        return view('Pago/form', [
            'resumen' => $this->pagoModel->obtenerResumenDesdeSesion(session()),
        ]);
    }

    public function guardarWeb()
    {
        $metodoPago = $this->request->getPost('metodo_pago');
        $moneda     = $this->request->getPost('moneda') ?? 'ars';
        $resumen    = $this->pagoModel->obtenerResumenDesdeSesion(session());

        if ($resumen['total_redondeado'] <= 0) {
            return redirect()->back()->with('errors', ['El monto debe ser mayor a 0.']);
        }

        if ($metodoPago === 'mercado pago') {
            return $this->iniciarMercadoPago($resumen, $moneda);
        }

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
            return redirect()->to(base_url('funcion'))->with('success', '¡Su pago ha sido registrado con éxito!');
        }

        return redirect()->back()->withInput()->with('errors', $this->pagoModel->errors());
    }

    private function iniciarMercadoPago(array $resumen, string $moneda)
    {
        $idPago = $this->pagoModel->insert([
            'monto'       => $resumen['total_redondeado'],
            'moneda'      => $moneda,
            'metodo_pago' => 'mercado pago',
            'estado'      => 'creado',
            'id_usuario'  => (int) session()->get('id') ?: null,
        ]);

        if (!$idPago) {
            return redirect()->back()->with('errors', $this->pagoModel->errors());
        }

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

        try {
            $preferencia = (new PreferenceClient())->create([
                'items'              => $items,
                'external_reference' => (string) $idPago,
                'back_urls'          => [
                    'success' => site_url('pago/mpExito'),
                    'failure' => site_url('pago/mpFallo'),
                    'pending' => site_url('pago/mpPendiente'),
                ],
                'auto_return'        => 'approved',
            ]);
        } catch (MPApiException $e) {
            log_message('error', 'MP: ' . json_encode($e->getApiResponse()->getContent()));
            $this->pagoModel->update($idPago, ['estado' => 'error']);
            return redirect()->back()->with('errors', ['No se pudo iniciar Mercado Pago. Revisá los logs.']);
        }

        $this->pagoModel->update($idPago, ['preference_id' => $preferencia->id]);
        $this->limpiarSesionCarrito();

        return redirect()->to($preferencia->init_point);
    }

    public function mpExito()     { return $this->volverDeMercadoPago(); }
    public function mpFallo()     { return $this->volverDeMercadoPago(); }
    public function mpPendiente() { return $this->volverDeMercadoPago(); }

    private function volverDeMercadoPago()
    {
        $paymentId = $this->request->getGet('payment_id');

        if (!$paymentId || $paymentId === 'null') {
            return redirect()->to(base_url('pago'))->with('errors', ['El pago no se completó.']);
        }

        $pago = $this->sincronizarPago($paymentId);

        if ($pago === null) {
            return redirect()->to(base_url('funcion'))->with('errors', ['No pudimos verificar el pago.']);
        }

        if ($pago['estado'] === 'approved') {
            return redirect()->to(base_url('funcion'))->with('success', '¡Pago con Mercado Pago aprobado! Disfrute la función.');
        } elseif (in_array($pago['estado'], ['pending', 'in_process'])) {
            return redirect()->to(base_url('funcion'))->with('success', 'Tu pago quedó pendiente de acreditación.');
        }

        return redirect()->to(base_url('pago'))->with('errors', ['El pago fue rechazado. Intentá con otro medio.']);
    }

    public function webhook()
    {
        $tipo   = $this->request->getGet('type');
        $dataId = $this->request->getGet('data_id');

        if (!$this->firmaValida($dataId)) {
            return $this->response->setStatusCode(401);
        }

        if ($tipo === 'payment' && $dataId) {
            $this->sincronizarPago($dataId);
        }

        return $this->response->setStatusCode(200);
    }

    private function sincronizarPago(string $paymentId): ?array
    {
        try {
            $pagoMP = (new PaymentClient())->get((int) $paymentId);
        } catch (MPApiException $e) {
            log_message('error', 'MP: no se pudo leer el pago ' . $paymentId);
            return null;
        }

        $pagoLocal = $this->pagoModel->find((int) $pagoMP->external_reference);
        if ($pagoLocal === null) {
            return null;
        }

        $this->pagoModel->update($pagoLocal['id_pago'], [
            'estado'     => $pagoMP->status,
            'payment_id' => (string) $pagoMP->id,
        ]);

        return $this->pagoModel->find($pagoLocal['id_pago']);
    }

    private function firmaValida(?string $dataId): bool
    {
        $firma     = $this->request->getHeaderLine('x-signature');
        $requestId = $this->request->getHeaderLine('x-request-id');

        $partes = [];
        foreach (explode(',', $firma) as $par) {
            [$clave, $valor] = array_pad(explode('=', trim($par), 2), 2, '');
            $partes[$clave] = $valor;
        }

        if (empty($partes['ts']) || empty($partes['v1'])) {
            return false;
        }

        $manifiesto = "id:{$dataId};request-id:{$requestId};ts:{$partes['ts']};";
        $esperado   = hash_hmac('sha256', $manifiesto, env('MP_WEBHOOK_SECRET'));

        return hash_equals($esperado, $partes['v1']);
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
        return $this->respond($this->pagoModel->findAll(), 200);
    }

    public function show($id = null)
    {
        $pago = $this->pagoModel->find($id);
        return $pago ? $this->respond($pago, 200) : $this->failNotFound('El pago solicitado no existe.');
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
}

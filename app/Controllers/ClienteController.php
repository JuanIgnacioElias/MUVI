<?php


namespace App\Controllers;


use App\Models\PagoModel;
use App\Models\UserModel;


class ClienteController extends BaseController
{
    // Panel del cliente: sus datos, historial de pagos e historial de películas, todo en una página
    public function index()
    {
        $session = session();
        $pagos   = (new PagoModel())->listarConDetalle($this->idUsuario());


        return view('cliente/mi_cuenta_view', [
            'nombre'   => $session->get('name'),
            'apellido' => $session->get('last_name'),
            'email'    => $session->get('email'),
            'pagos'    => $pagos,
            // Películas de las que compró entradas (los pagos que solo tienen comida no cuentan).
            'entradas' => array_values(array_filter(
                $pagos,
                static fn (array $p): bool => ! empty($p['pelicula'])
            )),
        ]);
    }


    // ================= PERFIL =================


    public function perfil()
    {
        $usuario = (new UserModel())->find($this->idUsuario());


        if (! $usuario) {
            return $this->sesionInvalida();
        }


        return view('cliente/perfil', ['usuario' => $usuario]);
    }


    public function actualizarPerfil()
    {
        $id        = $this->idUsuario();
        $userModel = new UserModel();
        $usuario   = $userModel->find($id);


        if (! $usuario) {
            return $this->sesionInvalida();
        }


        // Mismas reglas que el registro, ignorando al propio usuario en los campos únicos.
        $reglas = [
            'name'      => 'required|min_length[3]|max_length[100]',
            'last_name' => 'required|min_length[2]|max_length[100]',
            'email'     => "required|valid_email|max_length[150]|is_unique[users.email,id,{$id}]",
            'cuil'      => "required|exact_length[11]|numeric|is_unique[users.cuil,id,{$id}]",
        ];
        $mensajes = [
            'email'            => ['is_unique' => 'Ese email ya está registrado en otra cuenta.'],
            'cuil'             => ['is_unique' => 'Ese CUIL ya está registrado en otra cuenta.'],
            'current_password' => ['required' => 'Ingresá tu contraseña actual para cambiarla.'],
            'new_password'     => ['min_length' => 'La nueva contraseña debe tener al menos 8 caracteres.'],
            'confirm_password' => ['matches' => 'La confirmación no coincide con la nueva contraseña.'],
        ];


        // La contraseña solo se cambia si se completa el campo "nueva contraseña".
        $nueva = (string) $this->request->getPost('new_password');
        if ($nueva !== '') {
            $reglas['current_password'] = 'required';
            $reglas['new_password']     = 'min_length[8]';
            $reglas['confirm_password'] = 'matches[new_password]';
        }


        if (! $this->validate($reglas, $mensajes)) {
            return redirect()->back()->withInput()
                ->with('errores', $this->validator->getErrors());
        }


        if ($nueva !== '' && ! password_verify((string) $this->request->getPost('current_password'), $usuario['password'])) {
            return redirect()->back()->withInput()
                ->with('errores', ['current_password' => 'La contraseña actual no es correcta.']);
        }


        // Solo estos campos: el rol nunca se modifica desde acá.
        $datos = [
            'name'      => trim((string) $this->request->getPost('name')),
            'last_name' => trim((string) $this->request->getPost('last_name')),
            'email'     => trim((string) $this->request->getPost('email')),
            'cuil'      => trim((string) $this->request->getPost('cuil')),
        ];
        if ($nueva !== '') {
            $datos['password'] = password_hash($nueva, PASSWORD_DEFAULT);
        }


        $userModel->update($id, $datos);


        // La sesión guarda estos datos: se actualizan para que el cambio se vea ya.
        session()->set([
            'name'      => $datos['name'],
            'last_name' => $datos['last_name'],
            'email'     => $datos['email'],
        ]);


        return redirect()->to(site_url('cliente/perfil'))
            ->with('exito', 'Tu perfil se actualizó correctamente.');
    }


    // ================= INTERNOS =================


    private function idUsuario(): int
    {
        return (int) session()->get('id');
    }


    private function sesionInvalida()
    {
        session()->destroy();


        return redirect()->to('/login')->with('error', 'Iniciá sesión para continuar.');
    }
}
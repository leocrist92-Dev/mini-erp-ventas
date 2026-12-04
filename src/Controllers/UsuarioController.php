<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\UsuarioModel;

/**
 * Controlador CRUD para la administración de usuarios del Mini-ERP (Exclusivo ADMIN).
 */
class UsuarioController extends Controller
{
    private UsuarioModel $usuarioModel;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->usuarioModel = new UsuarioModel($db);
    }

    public function index(): void
    {
        $this->view('usuarios/index', [
            'pageTitle' => 'Gestión de Usuarios y Roles',
            'usuarios'  => $this->usuarioModel->allWithRoles(),
            'roles'     => $this->usuarioModel->getAllRoles(),
        ]);
    }

    public function store(): void
    {
        $nombre   = (string) $this->post('nombre_completo', '');
        $email    = strtolower((string) $this->post('email', ''));
        $rolId    = (int) $this->post('rol_id', 0);
        $password = (string) ($_POST['password'] ?? '');

        if (mb_strlen($nombre) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $rolId <= 0) {
            Session::flash('error', 'Complete todos los campos obligatorios con un correo válido.');
            $this->redirect('/usuarios');
        }

        if (mb_strlen($password) < 8) {
            Session::flash('error', 'La contraseña debe tener al menos 8 caracteres.');
            $this->redirect('/usuarios');
        }

        if ($this->usuarioModel->emailExists($email)) {
            Session::flash('error', "El correo '{$email}' ya se encuentra registrado en otro usuario.");
            $this->redirect('/usuarios');
        }

        $this->usuarioModel->create([
            'rol_id'          => $rolId,
            'nombre_completo' => $nombre,
            'email'           => $email,
            'password_hash'   => password_hash($password, PASSWORD_BCRYPT),
        ]);

        Session::flash('success', 'Usuario creado correctamente.');
        $this->redirect('/usuarios');
    }

    public function update(string $id): void
    {
        $userId   = (int) $id;
        $nombre   = (string) $this->post('nombre_completo', '');
        $email    = strtolower((string) $this->post('email', ''));
        $rolId    = (int) $this->post('rol_id', 0);
        $password = (string) ($_POST['password'] ?? '');

        if (mb_strlen($nombre) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $rolId <= 0) {
            Session::flash('error', 'Datos inválidos al actualizar el usuario.');
            $this->redirect('/usuarios');
        }

        if ($this->usuarioModel->emailExists($email, $userId)) {
            Session::flash('error', "El correo '{$email}' ya pertenece a otra cuenta.");
            $this->redirect('/usuarios');
        }

        $payload = [
            'rol_id'          => $rolId,
            'nombre_completo' => $nombre,
            'email'           => $email,
        ];

        if ($password !== '') {
            if (mb_strlen($password) < 8) {
                Session::flash('error', 'Si desea cambiar la contraseña, debe tener al menos 8 caracteres.');
                $this->redirect('/usuarios');
            }
            $payload['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        }

        $this->usuarioModel->update($userId, $payload);
        Session::flash('success', 'Información del usuario actualizada.');
        $this->redirect('/usuarios');
    }

    public function toggleEstado(string $id): void
    {
        $userId = (int) $id;

        if ($userId === Session::userId()) {
            Session::flash('error', 'No puede desactivar su propia cuenta de Administrador mientras está en sesión.');
            $this->redirect('/usuarios');
        }

        $usuario = $this->usuarioModel->findById($userId);
        if (!$usuario) {
            Session::flash('error', 'Usuario no encontrado.');
            $this->redirect('/usuarios');
        }

        // Si está ACTIVO pasa a INACTIVO; si está INACTIVO o BLOQUEADO pasa a ACTIVO
        $nuevoEstado = ($usuario['estado'] === 'ACTIVO') ? 'INACTIVO' : 'ACTIVO';
        $this->usuarioModel->updateEstado($userId, $nuevoEstado);

        Session::flash('success', "Estado del usuario cambiado a {$nuevoEstado}.");
        $this->redirect('/usuarios');
    }
}
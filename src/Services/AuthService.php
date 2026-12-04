<?php

namespace App\Services;

use App\Models\UsuarioModel;
use App\Core\Session;
use Exception;

/**
 * Contiene la lógica de negocio para autenticación segura, verificación Bcrypt,
 * bloqueo por fuerza bruta y registro en auditoría.
 */
class AuthService
{
    public function __construct(
        private UsuarioModel $usuarioModel
    ) {}

    /**
     * Valida credenciales e inicia la sesión del usuario.
     *
     * @throws Exception Si las credenciales son inválidas o la cuenta está inactiva/bloqueada.
     */
    public function attemptLogin(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            throw new Exception('Debe ingresar un correo electrónico válido y su contraseña.');
        }

        $user = $this->usuarioModel->findByEmail($email);

        if (!$user) {
            $this->usuarioModel->logAudit(null, $email, 'LOGIN_FAIL', 'Correo no registrado');
            throw new Exception('Credenciales inválidas. Verifique su correo y contraseña.');
        }

        if ($user['estado'] === 'BLOQUEADO') {
            $this->usuarioModel->logAudit((int) $user['id'], $email, 'LOGIN_FAIL', 'Intento sobre cuenta bloqueada');
            throw new Exception('Esta cuenta se encuentra BLOQUEADA por múltiples intentos fallidos. Contacte al Administrador.');
        }

        if ($user['estado'] !== 'ACTIVO') {
            $this->usuarioModel->logAudit((int) $user['id'], $email, 'LOGIN_FAIL', 'Intento sobre cuenta inactiva');
            throw new Exception('Su cuenta está desactivada. Contacte al Administrador.');
        }

        if (!password_verify($password, $user['password_hash'])) {
            $blockedNow = $this->usuarioModel->registerFailedLogin(
                (int) $user['id'],
                (int) $user['intentos_fallidos']
            );
            $this->usuarioModel->logAudit(
                (int) $user['id'],
                $email,
                'LOGIN_FAIL',
                $blockedNow ? 'Cuenta bloqueada tras 5 intentos fallidos' : 'Contraseña incorrecta'
            );

            if ($blockedNow) {
                throw new Exception('Ha superado el límite de 5 intentos. Su cuenta ha sido bloqueada por seguridad.');
            }
            throw new Exception('Credenciales inválidas. Verifique su correo y contraseña.');
        }

        // Inicio de sesión exitoso: regenerar ID de sesión (anti Session Fixation)
        Session::regenerate();
        $this->usuarioModel->registerSuccessfulLogin((int) $user['id']);
        $this->usuarioModel->logAudit((int) $user['id'], $email, 'LOGIN_OK', 'Inicio de sesión exitoso');

        $sessionUser = [
            'id'       => (int) $user['id'],
            'rol_id'   => (int) $user['rol_id'],
            'rol'      => $user['rol_nombre'],
            'nombre'   => $user['nombre_completo'],
            'email'    => $user['email'],
            'permisos' => json_decode($user['permisos_json'] ?? '{}', true),
        ];

        Session::set('user', $sessionUser);
        Session::set('last_activity', time());

        return $sessionUser;
    }

    public function logout(): void
    {
        $user = Session::user();
        if ($user) {
            $this->usuarioModel->logAudit(
                (int) $user['id'],
                (string) $user['email'],
                'LOGOUT',
                'Cierre de sesión voluntario'
            );
        }
        Session::destroy();
    }
}
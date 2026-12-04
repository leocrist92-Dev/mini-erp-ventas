<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\UsuarioModel;
use App\Services\AuthService;
use Exception;

/**
 * Gestiona las vistas y peticiones de inicio y cierre de sesión.
 */
class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->authService = new AuthService(new UsuarioModel($db));
    }

    public function showLogin(): void
    {
        if (Session::userId() !== null) {
            $this->redirect('/dashboard');
        }

        $this->view('auth/login', [
            'pageTitle' => 'Iniciar Sesión',
        ], false);
    }

    public function login(): void
    {
        $email    = (string) $this->post('email', '');
        $password = (string) ($_POST['password'] ?? '');

        try {
            $user = $this->authService->attemptLogin($email, $password);
            Session::flash('success', "Bienvenido al sistema, {$user['nombre']}.");
            $this->redirect('/dashboard');
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('old_email', $email);
            $this->redirect('/login');
        }
    }

    public function logout(): void
    {
        $this->authService->logout();
        Session::start();
        Session::flash('info', 'Has cerrado sesión correctamente.');
        $this->redirect('/login');
    }
}
<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ProveedorModel;

/**
 * Controlador CRUD para el directorio de proveedores del Mini-ERP.
 */
class ProveedorController extends Controller
{
    private ProveedorModel $proveedorModel;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->proveedorModel = new ProveedorModel($db);
    }

    public function index(): void
    {
        $this->view('proveedores/index', [
            'pageTitle'   => 'Directorio de Proveedores',
            'proveedores' => $this->proveedorModel->allWithStats(),
        ]);
    }

    public function store(): void
    {
        $nitRuc      = (string) $this->post('nit_ruc', '');
        $razonSocial = (string) $this->post('razon_social', '');
        $contacto    = (string) $this->post('contacto_nombre', '');
        $telefono    = (string) $this->post('telefono', '');
        $email       = (string) $this->post('email', '');
        $direccion   = (string) $this->post('direccion', '');

        if (mb_strlen($nitRuc) < 4 || mb_strlen($razonSocial) < 3) {
            Session::flash('error', 'El NIT/RUC y la Razón Social son campos obligatorios.');
            $this->redirect('/proveedores');
        }

        if ($this->proveedorModel->nitExists($nitRuc)) {
            Session::flash('error', "Ya existe un proveedor registrado con el NIT/RUC '{$nitRuc}'.");
            $this->redirect('/proveedores');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'El correo electrónico del proveedor no tiene un formato válido.');
            $this->redirect('/proveedores');
        }

        $this->proveedorModel->create([
            'nit_ruc'         => $nitRuc,
            'razon_social'    => $razonSocial,
            'contacto_nombre' => $contacto,
            'telefono'        => $telefono,
            'email'           => $email,
            'direccion'       => $direccion,
        ]);

        Session::flash('success', "Proveedor '{$razonSocial}' registrado correctamente.");
        $this->redirect('/proveedores');
    }

    public function update(string $id): void
    {
        $provId      = (int) $id;
        $nitRuc      = (string) $this->post('nit_ruc', '');
        $razonSocial = (string) $this->post('razon_social', '');
        $contacto    = (string) $this->post('contacto_nombre', '');
        $telefono    = (string) $this->post('telefono', '');
        $email       = (string) $this->post('email', '');
        $direccion   = (string) $this->post('direccion', '');
        $estado      = (string) $this->post('estado', 'ACTIVO');

        if (mb_strlen($nitRuc) < 4 || mb_strlen($razonSocial) < 3) {
            Session::flash('error', 'Datos inválidos al actualizar el proveedor.');
            $this->redirect('/proveedores');
        }

        if ($this->proveedorModel->nitExists($nitRuc, $provId)) {
            Session::flash('error', "El NIT/RUC '{$nitRuc}' ya está asignado a otro proveedor.");
            $this->redirect('/proveedores');
        }

        $this->proveedorModel->update($provId, [
            'nit_ruc'         => $nitRuc,
            'razon_social'    => $razonSocial,
            'contacto_nombre' => $contacto,
            'telefono'        => $telefono,
            'email'           => $email,
            'direccion'       => $direccion,
            'estado'          => in_array($estado, ['ACTIVO', 'INACTIVO'], true) ? $estado : 'ACTIVO',
        ]);

        Session::flash('success', 'Proveedor actualizado correctamente.');
        $this->redirect('/proveedores');
    }
}
<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ClienteModel;

/**
 * Controlador del Módulo 3: Gestión de clientes y creación rápida vía AJAX desde el POS.
 */
class ClienteController extends Controller
{
    private ClienteModel $clienteModel;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->clienteModel = new ClienteModel($db);
    }

    public function index(): void
    {
        $this->view('clientes/index', [
            'pageTitle' => 'Directorio de Clientes',
            'clientes'  => $this->clienteModel->allWithStats(),
        ]);
    }

    public function store(): void
    {
        $tipoDoc   = (string) $this->post('tipo_documento', 'CC');
        $numDoc    = (string) $this->post('numero_documento', '');
        $nombre    = (string) $this->post('nombre_completo', '');
        $telefono  = (string) $this->post('telefono', '');
        $email     = (string) $this->post('email', '');
        $direccion = (string) $this->post('direccion', '');

        if (mb_strlen($numDoc) < 3 || mb_strlen($nombre) < 3) {
            Session::flash('error', 'El número de documento y el nombre completo son obligatorios.');
            $this->redirect('/clientes');
        }

        if ($this->clienteModel->documentExists($numDoc)) {
            Session::flash('error', "Ya existe un cliente registrado con el documento '{$numDoc}'.");
            $this->redirect('/clientes');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'El correo electrónico ingresado no tiene un formato válido.');
            $this->redirect('/clientes');
        }

        $this->clienteModel->create([
            'tipo_documento'   => $tipoDoc,
            'numero_documento' => $numDoc,
            'nombre_completo'  => $nombre,
            'telefono'         => $telefono,
            'email'            => $email,
            'direccion'        => $direccion,
        ]);

        Session::flash('success', "Cliente '{$nombre}' registrado correctamente.");
        $this->redirect('/clientes');
    }

    public function update(string $id): void
    {
        $clienteId = (int) $id;
        $tipoDoc   = (string) $this->post('tipo_documento', 'CC');
        $numDoc    = (string) $this->post('numero_documento', '');
        $nombre    = (string) $this->post('nombre_completo', '');
        $telefono  = (string) $this->post('telefono', '');
        $email     = (string) $this->post('email', '');
        $direccion = (string) $this->post('direccion', '');
        $estado    = (string) $this->post('estado', 'ACTIVO');

        if (mb_strlen($numDoc) < 3 || mb_strlen($nombre) < 3) {
            Session::flash('error', 'Datos inválidos al actualizar el cliente.');
            $this->redirect('/clientes');
        }

        if ($this->clienteModel->documentExists($numDoc, $clienteId)) {
            Session::flash('error', "El documento '{$numDoc}' ya está asignado a otro cliente.");
            $this->redirect('/clientes');
        }

        $this->clienteModel->update($clienteId, [
            'tipo_documento'   => $tipoDoc,
            'numero_documento' => $numDoc,
            'nombre_completo'  => $nombre,
            'telefono'         => $telefono,
            'email'            => $email,
            'direccion'        => $direccion,
            'estado'           => in_array($estado, ['ACTIVO', 'INACTIVO'], true) ? $estado : 'ACTIVO',
        ]);

        Session::flash('success', 'Información del cliente actualizada.');
        $this->redirect('/clientes');
    }

    /**
     * Endpoint AJAX usado por el modal "Cliente Rápido" dentro del Punto de Venta (POS)
     * para crear un cliente sin recargar la página ni perder los productos del carrito.
     */
    public function storeRapidoAjax(): void
    {
        $tipoDoc  = (string) $this->post('tipo_documento', 'CC');
        $numDoc   = (string) $this->post('numero_documento', '');
        $nombre   = (string) $this->post('nombre_completo', '');
        $telefono = (string) $this->post('telefono', '');
        $email    = (string) $this->post('email', '');

        if (mb_strlen($numDoc) < 3 || mb_strlen($nombre) < 3) {
            $this->json([
                'ok'      => false,
                'message' => 'El número de documento y el nombre completo son obligatorios.',
            ], 422);
        }

        if ($this->clienteModel->documentExists($numDoc)) {
            $this->json([
                'ok'      => false,
                'message' => "Ya existe un cliente con el documento '{$numDoc}'.",
            ], 422);
        }

        $nuevoId = $this->clienteModel->create([
            'tipo_documento'   => $tipoDoc,
            'numero_documento' => $numDoc,
            'nombre_completo'  => $nombre,
            'telefono'         => $telefono,
            'email'            => $email,
            'direccion'        => null,
        ]);

        $this->json([
            'ok'      => true,
            'message' => 'Cliente registrado y seleccionado en el POS.',
            'cliente' => [
                'id'   => $nuevoId,
                'text' => "[{$tipoDoc} {$numDoc}] {$nombre}",
            ],
        ]);
    }
}
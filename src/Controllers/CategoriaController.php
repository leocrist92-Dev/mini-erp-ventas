<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\CategoriaModel;

/**
 * Controlador CRUD para la clasificación de productos por categorías.
 */
class CategoriaController extends Controller
{
    private CategoriaModel $categoriaModel;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->categoriaModel = new CategoriaModel($db);
    }

    public function index(): void
    {
        $this->view('categorias/index', [
            'pageTitle'  => 'Categorías de Productos',
            'categorias' => $this->categoriaModel->allWithProductCount(),
        ]);
    }

    public function store(): void
    {
        $nombre      = (string) $this->post('nombre', '');
        $descripcion = (string) $this->post('descripcion', '');

        if (mb_strlen($nombre) < 3) {
            Session::flash('error', 'El nombre de la categoría debe tener al menos 3 caracteres.');
            $this->redirect('/categorias');
        }

        if ($this->categoriaModel->nameExists($nombre)) {
            Session::flash('error', "Ya existe una categoría registrada con el nombre '{$nombre}'.");
            $this->redirect('/categorias');
        }

        $this->categoriaModel->create([
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
            'estado'      => 'ACTIVO',
        ]);

        Session::flash('success', 'Categoría creada correctamente.');
        $this->redirect('/categorias');
    }

    public function update(string $id): void
    {
        $catId       = (int) $id;
        $nombre      = (string) $this->post('nombre', '');
        $descripcion = (string) $this->post('descripcion', '');
        $estado      = (string) $this->post('estado', 'ACTIVO');

        if (mb_strlen($nombre) < 3) {
            Session::flash('error', 'El nombre de la categoría es obligatorio (mín. 3 caracteres).');
            $this->redirect('/categorias');
        }

        if ($this->categoriaModel->nameExists($nombre, $catId)) {
            Session::flash('error', "El nombre '{$nombre}' ya está en uso por otra categoría.");
            $this->redirect('/categorias');
        }

        if (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
            $estado = 'ACTIVO';
        }

        $this->categoriaModel->update($catId, [
            'nombre'      => $nombre,
            'descripcion' => $descripcion,
            'estado'      => $estado,
        ]);

        Session::flash('success', 'Categoría actualizada correctamente.');
        $this->redirect('/categorias');
    }
}
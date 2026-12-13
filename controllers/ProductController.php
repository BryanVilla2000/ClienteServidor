<?php

/**
 * Controlador del Módulo Gestionar Productos del Gym
 *
 * Acciones: index, create, store, edit, update, delete,
 *           sell (formulario de venta), storeSale (POST), sales (historial).
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/ProductValidator.php';

class ProductController extends BaseController
{
    protected const ROUTE = 'product';

    /** @var Product */
    private $model;

    /** @var Member */
    private $memberModel;

    public function __construct()
    {
        $this->model = new Product();
        $this->memberModel = new Member();
    }

    public function index()
    {
        $this->render('products/index', [
            'products'   => $this->model->getAll(),
            'categories' => ProductValidator::CATEGORIES,
        ]);
    }

    public function create()
    {
        $this->render('products/form', ['values' => ['min_stock' => 5], 'product' => null] + $this->formOptions());
    }

    public function store()
    {
        $this->requirePost();
        $errors = $this->validate($_POST);

        if (empty($errors)) {
            $this->model->create(ProductValidator::normalize($_POST));
            $this->redirect('index', ['success' => 'created']);
        }

        $this->render('products/form', ['values' => $_POST, 'product' => null, 'errors' => $errors]
            + $this->formOptions());
    }

    public function edit()
    {
        $product = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->render('products/form', ['values' => $product, 'product' => $product] + $this->formOptions());
    }

    public function update()
    {
        $this->requirePost();
        $product = $this->findOrRedirect($_POST['id'] ?? null, [$this->model, 'getById']);
        $errors = $this->validate($_POST, (int) $product['id']);

        if (empty($errors)) {
            $this->model->update($product['id'], ProductValidator::normalize($_POST));
            $this->redirect('index', ['success' => 'updated']);
        }

        $this->render('products/form', [
            'values'  => array_merge($product, $_POST),
            'product' => $product,
            'errors'  => $errors,
        ] + $this->formOptions());
    }

    /**
     * Elimina un producto (no se permite si ya tiene ventas registradas)
     */
    public function delete()
    {
        $product = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);

        if ($this->model->delete($product['id'])) {
            $this->redirect('index', ['success' => 'deleted']);
        }
        $this->redirect('index', ['error' => 'product_has_sales']);
    }

    /**
     * GET: formulario de venta
     */
    public function sell()
    {
        $product = $this->findOrRedirect($_GET['id'] ?? null, [$this->model, 'getById']);
        $this->render('products/sell', [
            'product' => $product,
            'values'  => ['quantity' => 1],
            'members' => $this->memberOptions(),
        ]);
    }

    /**
     * POST: registra la venta. Precio y stock se leen de la BD en el SERVIDOR.
     */
    public function storeSale()
    {
        $this->requirePost();
        $product = $this->findOrRedirect($_POST['product_id'] ?? null, [$this->model, 'getById']);
        $errors = ProductValidator::validateSale($_POST);

        $memberId = Validator::str($_POST, 'member_id') === '' ? null : (int) $_POST['member_id'];
        if (!isset($errors['member_id']) && $memberId !== null && !$this->memberModel->getById($memberId)) {
            $errors['member_id'] = 'El miembro seleccionado no existe';
        }
        if ($product['status'] !== 'active') {
            $errors['quantity'] = 'El producto está inactivo y no se puede vender';
        } elseif (
            !isset($errors['quantity'])
            && !ProductValidator::hasStock((int) $product['stock'], (int) $_POST['quantity'])
        ) {
            $errors['quantity'] = 'Stock insuficiente: solo hay ' . (int) $product['stock'] . ' unidades';
        }

        if (empty($errors)) {
            if ($this->model->sell($product['id'], (int) $_POST['quantity'], $memberId)) {
                $this->redirect('sales', ['success' => 'sold']);
            }
            $errors['quantity'] = 'Stock insuficiente (otra venta se registró al mismo tiempo)';
        }

        $this->render('products/sell', [
            'product' => $product,
            'values'  => $_POST,
            'members' => $this->memberOptions(),
            'errors'  => $errors,
        ]);
    }

    /**
     * GET: historial de ventas
     */
    public function sales()
    {
        $this->render('products/sales', [
            'sales' => $this->model->getSales(),
            'total' => $this->model->salesTotal(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = ProductValidator::validate($data);
        $sku = strtoupper(trim(Validator::str($data, 'sku')));
        if (!isset($errors['sku']) && $this->model->skuExists($sku, $excludeId)) {
            $errors['sku'] = 'Ya existe un producto con ese SKU';
        }
        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return ['categories' => ProductValidator::CATEGORIES, 'statuses' => ProductValidator::STATUSES];
    }
}

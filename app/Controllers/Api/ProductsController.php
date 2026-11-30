<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\Product;
use App\Services\Helpers\ResponseHelper;
use Phalcon\Filter\Validation;
use Phalcon\Filter\Validation\Validator\Between;
use Phalcon\Filter\Validation\Validator\InclusionIn;
use Phalcon\Filter\Validation\Validator\Numericality;
use Phalcon\Filter\Validation\Validator\StringLength;
use Phalcon\Http\ResponseInterface;
use Phalcon\Messages\Messages;
use Phalcon\Mvc\Controller;

class ProductsController extends Controller
{
    protected function serializeProduct(Product $product): array
    {
        return $product->toArray();
    }

    protected function getJsonData(): ?array
    {
        $body = $this->request->getJsonRawBody(true);
        if (!is_array($body)) {
            return null;
        }

        return [
            'name' => is_string($body['name'] ?? null) ? trim($body['name']) : '',
            'sale_price' => is_numeric($body['sale_price'] ?? null) ? (float) $body['sale_price'] : null,
        ];
    }

    protected function validateIndex(array $data): bool|Messages
    {
        $validator = new Validation();
        $validator->add(
            'page',
            new Between([
                'minimum' => 1,
                'maximum' => 32767,
                'message' => 'Page must be an integer greater than or equal to 1',
            ])
        );
        $validator->add(
            'per_page',
            new Between([
                'minimum' => 1,
                'maximum' => 1000,
                'message' => 'Per page must be an integer between 1 and 1000',
            ])
        );
        $validator->add(
            'unassigned',
            new InclusionIn([
                'domain' => ['0', '1'],
                'message' => 'Unassigned must be 0 or 1',
                'allowEmpty' => true,
            ])
        );

        return $validator->validate($data)->count() > 0 ? $validator->getMessages() : false;
    }

    public function indexAction(): ResponseInterface
    {
        $data = [
            'page' => $this->request->getQuery('page', 'int', 1),
            'per_page' => $this->request->getQuery('per_page', 'int', 10),
            'unassigned' => $this->request->getQuery('unassigned', 'string', ''),
        ];

        $messages = $this->validateIndex($data);
        if ($messages) {
            return ResponseHelper::validationError($this->response, $messages);
        }

        $unassigned = $data['unassigned'] === '1';
        $result = $this->productService->list(
            $data['page'],
            $data['per_page'],
            $unassigned
        );

        return $this->response
            ->setStatusCode(200)
            ->setJsonContent($result);
    }

    protected function validateCreate(array $data): bool|Messages
    {
        $validator = new Validation();
        $validator->add(
            'name',
            new StringLength([
                'min' => 1,
                'max' => 255,
                'messageMaximum' => 'Name must not exceed 255 characters',
            ])
        );
        $validator->add(
            'sale_price',
            new Numericality([
                'message' => 'Sale price must be numeric',
            ])
        );
        $validator->add(
            'sale_price',
            new Between([
                'minimum' => 0,
                'maximum' => PHP_FLOAT_MAX,
                'message' => 'Price must be positive',
            ])
        );

        return $validator->validate($data)->count() > 0 ? $validator->getMessages() : false;
    }

    public function createAction(): ResponseInterface
    {
        $data = $this->getJsonData();
        if ($data === null) {
            return ResponseHelper::badRequestError($this->response, 'Invalid JSON body');
        }

        $messages = $this->validateCreate($data);
        if ($messages) {
            return ResponseHelper::validationError($this->response, $messages);
        }

        $result = $this->productService->create(
            $data['name'],
            (float) $data['sale_price']
        );

        return $this->response
            ->setStatusCode(201)
            ->setJsonContent($this->serializeProduct($result));
    }

    public function updateAction($id): ResponseInterface
    {
        $data = $this->getJsonData();
        if ($data === null) {
            return ResponseHelper::badRequestError($this->response, 'Invalid JSON body');
        }

        $messages = $this->validateCreate($data);
        if ($messages) {
            return ResponseHelper::validationError($this->response, $messages);
        }

        $result = $this->productService->update(
            (int) $id,
            $data['name'],
            (float) $data['sale_price']
        );

        return $this->response
            ->setStatusCode(200)
            ->setJsonContent($this->serializeProduct($result));
    }

    public function getAction($id): ResponseInterface
    {
        $result = $this->productService->get((int) $id);
        return $this->response
            ->setStatusCode(200)
            ->setJsonContent($this->serializeProduct($result));
    }

    public function deleteAction($id): ResponseInterface
    {
        $this->productService->delete((int) $id);
        return $this->response
            ->setStatusCode(204);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\Helpers\ResponseHelper;
use Phalcon\Mvc\Controller;
use Phalcon\Filter\Validation;
use Phalcon\Filter\Validation\Validator\Between;
use Phalcon\Filter\Validation\Validator\InclusionIn;
use Phalcon\Filter\Validation\Validator\StringLength;
use Phalcon\Filter\Validation\Validator\Callback;
use Phalcon\Filter\Validation\Validator\Numericality;
use Phalcon\Messages\Messages;
use Phalcon\Http\ResponseInterface;
use App\Models\Preset;

class PresetsController extends Controller
{
    protected function serializePreset(Preset $preset): array
    {
        $data = $preset->toArray();
        $data['products'] = $preset->getRelated('products')->toArray();
        return $data;
    }

    protected function getJsonData(): ?array
    {
        $body = $this->request->getJsonRawBody(true);
        if (!is_array($body)) {
            return null;
        }
        $data = [
            'name' => is_string($body['name'] ?? null) ? trim((string) $body['name']) : '',
            'price' => is_numeric($body['price'] ?? null) ? (float) $body['price'] : null,
            'products' => $body['products'] ?? [],
        ];

        return $data;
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
                'maximum' => 10,
                'message' => 'Per page must be an integer between 1 and 10',
            ])
        );
        $validator->add(
            'status',
            new InclusionIn([
                'domain' => Preset::STATUSES,
                'message' => 'Status must be one of the following: ' . implode(', ', Preset::STATUSES),
                'allowEmpty' => true,
            ])
        );
        $validator->add(
            'sort',
            new InclusionIn([
                'domain' => ['products_total_price', 'products_count'],
                'message' => 'Sort by must be one of the following: products_total_price, products_count',
            ])
        );
        $validator->add(
            'order',
            new InclusionIn([
                'domain' => ['asc', 'desc'],
                'message' => 'Sort dir must be one of the following: asc, desc',
            ])
        );
        return $validator->validate($data)->count() > 0 ? $validator->getMessages() : false;
    }

    public function indexAction(): ResponseInterface
    {
        $data = [
            'page' => $this->request->getQuery('page', 'int', 1),
            'per_page' => $this->request->getQuery('per_page', 'int', 10),
            'status' => $this->request->getQuery('status', 'string', ''),
            'sort' => $this->request->getQuery('sort', 'string', 'products_total_price'),
            'order' => $this->request->getQuery('order', 'string', 'desc'),
        ];

        $messages = $this->validateIndex($data);

        if ($messages) {
            return ResponseHelper::validationError($this->response, $messages);
        }

        $result = $this->presetService->list(...array_values($data));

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
            'price',
            new Numericality([
                'message' => 'Price must be numeric',
            ])
        );
        $validator->add(
            'price',
            new Between([
                'minimum' => 0,
                'maximum' => PHP_FLOAT_MAX,
                'message' => 'Price must be positive',
            ])
        );
        $validator->add(
            'products',
            new Callback([
                'callback' => function ($data) {
                    if (!is_array($data['products'])) {
                        return false;
                    }
                    foreach ($data['products'] as $product) {
                        if (!is_int($product) || $product <= 0) {
                            return false;
                        }
                    }
                    return true;
                },
                'message' => 'Products must be an array of ids',
            ])
        );
        $validator->add(
            'products',
            new Callback([
                'callback' => function ($data) {
                    if (count($data['products']) < 1) {
                    return false;
                    }
                    return true;
                },
                'message' => 'Preset must have at least one product',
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

        $result = $this->presetService->create(
            $data['name'],
            (float) $data['price'],
            $data['products']
        );

        return $this->response
            ->setStatusCode(201)
            ->setJsonContent($this->serializePreset($result));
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

        $result = $this->presetService->update(
            (int) $id,
            $data['name'],
            (float) $data['price'],
            $data['products']
        );

        return $this->response
            ->setStatusCode(200)
            ->setJsonContent($this->serializePreset($result));
    }

    public function getAction($id): ResponseInterface
    {
        $result = $this->presetService->get((int) $id);
        return $this->response
            ->setStatusCode(200)
            ->setJsonContent($this->serializePreset($result));
    }

    public function deleteAction($id): ResponseInterface
    {
        $this->presetService->delete((int) $id);
        return $this->response
            ->setStatusCode(204);
    }

    public function bookAction($id): ResponseInterface
    {
        $result = $this->presetService->book((int) $id);
        return $this->response
            ->setStatusCode(200)
            ->setJsonContent($this->serializePreset($result));
    }
}

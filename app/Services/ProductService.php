<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Models\Preset;
use App\Models\Product;
use Phalcon\Contracts\Db\Adapter\Adapter as DbAdapter;
use Phalcon\Paginator\Adapter\Model as ModelPaginator;

class ProductService
{
    private DbAdapter $db;
    private PresetService $presetService;

    public function __construct(DbAdapter $db, PresetService $presetService)
    {
        $this->db = $db;
        $this->presetService = $presetService;
    }

    public function list(int $page, int $perPage, bool $unassigned = false): array
    {
        $params = [
            'order' => 'id ASC',
        ];
        if ($unassigned) {
            $params['conditions'] = 'preset_id IS NULL';
        }

        $paginator = new ModelPaginator([
            'model' => Product::class,
            'parameters' => $params,
            'limit' => $perPage,
            'page' => $page,
        ]);
        $result = $paginator->paginate();

        return [
            'data' => $result->getItems(),
            'meta' => [
                'page' => $result->getCurrent(),
                'per_page' => $result->getLimit(),
                'total' => $result->getTotalItems(),
                'total_pages' => $result->getLast(),
            ],
        ];
    }

    public function get(int $id): Product
    {
        $product = Product::findFirst($id);
        if (!$product) {
            throw new NotFoundException('Product not found');
        }

        return $product;
    }

    public function create(string $name, float $salePrice): Product
    {
        $product = new Product();
        $product->name = $name;
        $product->sale_price = $salePrice;

        if (!$product->save()) {
            throw new \Exception('Failed to create product');
        }

        $product->refresh();

        return $product;
    }

    public function update(int $id, string $name, float $salePrice): Product
    {
        $this->db->begin();
        try {
            $product = Product::findFirst([
                'conditions' => 'id = :id:',
                'bind' => ['id' => $id],
                'for_update' => true,
            ]);
            if (!$product instanceof Product) {
                throw new NotFoundException('Product not found');
            }

            $product->name = $name;
            $product->sale_price = $salePrice;

            if (!$product->save()) {
                throw new \Exception('Failed to update product');
            }

            if ($product->preset_id !== null) {
                $preset = Preset::findFirst([
                    'conditions' => 'id = :id:',
                    'bind' => ['id' => (int) $product->preset_id],
                    'for_update' => true,
                ]);
                if ($preset) {
                    $this->presetService->recalculate((int) $preset->id);
                }
            }

            $this->db->commit();
            $product->refresh();

            return $product;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $this->db->begin();
        try {
            $product = Product::findFirst([
                'conditions' => 'id = :id:',
                'bind' => ['id' => $id],
                'for_update' => true,
            ]);
            if (!$product instanceof Product) {
                throw new NotFoundException('Product not found');
            }

            $presetId = $product->preset_id !== null ? (int) $product->preset_id : null;

            if ($presetId !== null) {
                $preset = Preset::findFirst([
                    'conditions' => 'id = :id:',
                    'bind' => ['id' => $presetId],
                    'for_update' => true,
                ]);
                if ($preset) {
                    if ($preset->status === Preset::STATUS_BOOKED) {
                        throw new ConflictException('Cannot delete product from a booked preset');
                    }
                }
            }

            if (!$product->delete()) {
                throw new \Exception('Failed to delete product');
            }

            if ($presetId !== null) {
                $this->presetService->recalculate($presetId);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}

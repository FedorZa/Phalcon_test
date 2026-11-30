<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Models\Preset;
use App\Models\Product;
use Phalcon\Contracts\Db\Adapter\Adapter as DbAdapter;
use Phalcon\Paginator\Adapter\Model as ModelPaginator;

class PresetService
{
    private DbAdapter $db;

    public function __construct(DbAdapter $db)
    {
        $this->db = $db;
    }

    /**
     * Summary of list
     * @param int $page
     * @param int $perPage
     * @param string $status
     * @param string $sort
     * @param string $order
     * @return array
     */
    public function list(int $page, int $perPage, string $status, string $sort, string $order): array
    {
        $params = [
            'order' => $sort . ' ' . $order . ', id ' . $order,
        ];
        if ($status !== '') {
            $params['conditions'] = 'status = :status:';
            $params['bind'] = ['status' => $status];
        }
        $paginator = new ModelPaginator([
            'model' => Preset::class,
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

    public function get(int $id): Preset
    {
        $preset = Preset::findFirst($id);
        if (!$preset) {
            throw new NotFoundException('Preset not found');
        }
        return $preset;
    }

    public function create(string $name, float $price, array $productIDs): Preset
    {
        return $this->store(null, $name, $price, $productIDs);
    }



    public function update(int $id, string $name, float $price, array $productIDs): Preset
    {
        return $this->store($id, $name, $price, $productIDs);
    }

    public function store(?int $id, string $name, float $price, array $productIDs): Preset
    {

        $this->db->begin();
        try {
            if ($id !== null) {
                $preset = Preset::findFirst([
                    'conditions' => 'id = :id:',
                    'bind' => ['id' => $id],
                    'for_update' => true,
                ]);
                if (!$preset instanceof Preset) {
                    throw new NotFoundException('Preset not found');
                }
            } else {
                $preset = new Preset();
                $preset->status = Preset::STATUS_AVAILABLE;
            }

            $preset->name = $name;
            $preset->price = $price;

            $products = [];
            sort($productIDs);
            foreach ($productIDs as $productID) {
                if ($id !== null) {
                    $product = Product::findFirst([
                        'conditions' => 'id = :id: AND (preset_id IS NULL OR preset_id = :preset_id:)',
                        'bind' => ['id' => $productID, 'preset_id' => $id],
                        'for_update' => true,
                    ]);
                } else {
                    $product = Product::findFirst([
                        'conditions' => 'id = :id: AND preset_id IS NULL',
                        'bind' => ['id' => $productID],
                        'for_update' => true,
                    ]);
                }

                if (!$product instanceof Product) {
                    throw new ConflictException('Product ' . $productID . ' not found or already in a preset');
                }
                $products[$product->id] = $product;
            }

            if ($id !== null) {
                $preset->getRelated('products')->update([
                    'preset_id' => null,
                ]);
            }

            if (!$preset->save()) {
                throw new \Exception('Failed to save preset');
            }

            $count = 0;
            $totalPrice = 0.0;
            foreach ($products as $product) {
                $count++;
                $totalPrice += (float) $product->sale_price;
                $product->refresh();
                $product->preset_id = $preset->id;
                if (!$product->save()) {
                    throw new \Exception('Failed to add product ' . $product->id . ' to preset');
                }
            }


            $preset->products_total_price = $totalPrice;
            $preset->products_count = $count;

            if (!$preset->save()) {
                throw new \Exception('Failed to save preset totals');
            }

            $this->db->commit();
            $preset->refresh();

            return $preset;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function recalculate(int $preset_id): Preset
    {
        $preset = Preset::findFirst($preset_id);
        if (!$preset instanceof Preset) {
            throw new NotFoundException('Preset not found');
        }
        $count = 0;
        $totalPrice = 0;
        foreach ($preset->getRelated('products') as $product) {
            $count++;
            $totalPrice += $product->sale_price;
        }
        $preset->products_total_price = $totalPrice;
        $preset->products_count = $count;
        if (!$preset->save()) {
            throw new \Exception('Failed to recalculate preset');
        }
        return $preset;
    }



    public function delete(int $id): void
    {
        $this->db->begin();
        try {
            $preset = Preset::findFirst([
                'conditions' => 'id = :id:',
                'bind' => ['id' => $id],
                'for_update' => true,
            ]);
            if (!$preset instanceof Preset) {
                throw new NotFoundException('Preset not found');
            }
            $preset->getRelated('products')->update([
                'preset_id' => null,
            ]);
            if (!$preset->delete()) {
                throw new \Exception('Failed to delete preset');
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function book(int $id): Preset
    {
        $sql = 'UPDATE presets
                SET status = :booked_status,
                    booked_at = UTC_TIMESTAMP(),
                    updated_at = UTC_TIMESTAMP()
                WHERE id = :id
                  AND status = :available_status';

        $executed = $this->db->execute($sql, [
            'booked_status' => Preset::STATUS_BOOKED,
            'available_status' => Preset::STATUS_AVAILABLE,
            'id' => $id,
        ]);

        if (!$executed) {
            throw new \Exception('Failed to book preset');
        }

        if ($this->db->affectedRows() === 1) {
            $preset = Preset::findFirst($id);
            if (!$preset) {
                throw new NotFoundException('Preset not found');
            }

            return $preset;
        }

        $preset = Preset::findFirst($id);
        if (!$preset) {
            throw new NotFoundException('Preset not found');
        }

        throw new ConflictException('Preset is already booked');
    }
}

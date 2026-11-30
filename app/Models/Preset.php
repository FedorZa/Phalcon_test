<?php

declare(strict_types=1);

namespace App\Models;

use Phalcon\Filter\Validation;
use Phalcon\Filter\Validation\Validator\InclusionIn;
use Phalcon\Filter\Validation\Validator\Numericality;
use Phalcon\Filter\Validation\Validator\PresenceOf;
use Phalcon\Filter\Validation\Validator\StringLength;
use Phalcon\Mvc\Model;

/**
 * @property int|null         $id
 * @property string           $name
 * @property string           $price
 * @property string           $status
 * @property int              $products_count
 * @property string           $products_total_price
 * @property string|null      $booked_at
 * @property string           $created_at
 * @property string           $updated_at
 * @property Product[]|\Phalcon\Mvc\Model\ResultsetInterface $products
 */
class Preset extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_BOOKED = 'booked';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_AVAILABLE,
        self::STATUS_BOOKED,
    ];

    public $id;
    public $name;
    public $price;
    public $status;
    public $products_count;
    public $products_total_price;
    public $booked_at;
    public $created_at;
    public $updated_at;

    public function initialize(): void
    {
        $this->setSource('presets');

        $this->hasMany(
            'id',
            Product::class,
            'preset_id',
            [
                'alias' => 'products',
                'foreignKey' => [
                    'message' => 'Cannot delete preset because it still has products assigned',
                ],
            ]
        );

        $this->skipAttributesOnCreate(['created_at', 'updated_at']);
        $this->skipAttributesOnUpdate(['created_at', 'updated_at']);
    }

    public function validation(): bool
    {
        $validator = new Validation();

        $validator->add(
            'name',
            new PresenceOf([
                'message' => 'Name is required',
            ])
        );

        $validator->add(
            'name',
            new StringLength([
                'max' => 255,
                'messageMaximum' => 'Name must not exceed 255 characters',
            ])
        );

        $validator->add(
            'price',
            new PresenceOf([
                'message' => 'Price is required',
            ])
        );

        $validator->add(
            'price',
            new Numericality([
                'message' => 'Price must be numeric',
            ])
        );

        $validator->add(
            'status',
            new InclusionIn([
                'domain' => self::STATUSES,
                'message' => 'Status must be one of the following: ' . implode(', ', self::STATUSES),
                'allowEmpty' => true,
            ])
        );

        return $this->validate($validator);
    }

    public function beforeValidationOnCreate(): void
    {
        if ($this->status === null || $this->status === '') {
            $this->status = self::STATUS_AVAILABLE;
        }
    }
}

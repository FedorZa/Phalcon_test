<?php

declare(strict_types=1);

namespace App\Models;

use Phalcon\Filter\Validation;
use Phalcon\Filter\Validation\Validator\Numericality;
use Phalcon\Filter\Validation\Validator\PresenceOf;
use Phalcon\Filter\Validation\Validator\StringLength;
use Phalcon\Mvc\Model;

/**
 * @property int|null    $id
 * @property int|null    $preset_id
 * @property string      $name
 * @property string      $sale_price
 * @property string      $created_at
 * @property string      $updated_at
 * @property Preset|null $preset
 */
class Product extends Model
{
    public $id;
    public $preset_id;
    public $name;
    public $sale_price;
    public $created_at;
    public $updated_at;

    public function initialize(): void
    {
        $this->setSource('products');

        $this->belongsTo(
            'preset_id',
            Preset::class,
            'id',
            [
                'alias' => 'preset',
                'foreignKey' => [
                    'allowNulls' => true,
                    'message' => 'The selected preset does not exist',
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
            'sale_price',
            new PresenceOf([
                'message' => 'Sale price is required',
            ])
        );

        $validator->add(
            'sale_price',
            new Numericality([
                'message' => 'Sale price must be numeric',
            ])
        );

        return $this->validate($validator);
    }
}

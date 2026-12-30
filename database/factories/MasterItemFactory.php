<?php

namespace Database\Factories;

use App\Models\MasterItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MasterItem>
 */
class MasterItemFactory extends Factory
{
    protected $model = MasterItem::class;

    public function definition()
    {
        return [
            'kode' => str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'nama' => fake()->words(2, true),
            'harga_beli' => fake()->numberBetween(0, 100000),
            'laba' => fake()->numberBetween(0, 50),
            'supplier' => fake()->randomElement(['Tokopaedi', 'Bukulapuk', 'TokoBagas', 'E Commurz', 'Blublu']),
            'jenis' => fake()->randomElement(['Obat', 'Alkes', 'Matkes', 'Umum', 'ATK']),
            'foto' => null,
        ];
    }
}

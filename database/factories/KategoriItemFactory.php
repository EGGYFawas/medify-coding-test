<?php

namespace Database\Factories;

use App\Models\KategoriItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\KategoriItem>
 */
class KategoriItemFactory extends Factory
{
    protected $model = KategoriItem::class;

    public function definition()
    {
        return [
            'nama' => fake()->unique()->words(2, true),
            'kode' => strtoupper(fake()->unique()->bothify('KAT-###')),
        ];
    }
}

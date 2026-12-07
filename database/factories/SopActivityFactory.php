<?php

namespace Database\Factories;

use App\Models\Sop;
use App\Models\SopActivity;
use App\Models\SopExecutor;
use Illuminate\Database\Eloquent\Factories\Factory;

class SopActivityFactory extends Factory
{
    protected $model = SopActivity::class;

    public function definition()
    {
        return [
            'sop_id' => Sop::factory(),
            'urutan' => $this->faker->numberBetween(1, 100),
            'uraian' => $this->faker->sentence,
            'executor_id' => SopExecutor::factory(),
            'shape' => 'process',
            'input' => $this->faker->sentence,
            'waktu' => '1 jam',
            'output' => $this->faker->sentence,
            'keterangan' => $this->faker->sentence,
        ];
    }
}

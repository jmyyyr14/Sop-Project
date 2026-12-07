<?php

namespace Database\Factories;

use App\Models\Sop;
use App\Models\SopExecutor;
use Illuminate\Database\Eloquent\Factories\Factory;

class SopExecutorFactory extends Factory
{
    protected $model = SopExecutor::class;

    public function definition()
    {
        return [
            'sop_id' => Sop::factory(),
            'nama' => $this->faker->name,
            'urutan' => 1,
        ];
    }
}

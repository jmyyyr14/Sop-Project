<?php

namespace Database\Factories;

use App\Models\Sop;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SopFactory extends Factory
{
    protected $model = Sop::class;

    public function definition()
    {
        return [
            'user_id' => User::factory()->create()->id,
            'status' => 'draft',
            'current_version' => 0,
            'kategori' => 'reguler',
            'bagian_tim_kerja' => 'Teknik',
            'nomor_sop' => 'SOP-'.$this->faker->numberBetween(100, 999),
            'nama_sop' => $this->faker->sentence(5),
            'tgl_pembuatan' => $this->faker->date,
            'tgl_revisi' => $this->faker->date,
            'tgl_efektif' => $this->faker->date,
            'pengesah_jabatan' => 'Kepala BPS Kabupaten Bangka Barat',
            'dasar_hukum' => $this->faker->randomElement([$this->faker->sentence, $this->faker->paragraph]),
            'kualifikasi_pelaksana' => $this->faker->randomElement([$this->faker->sentence, $this->faker->paragraph]),
            'keterkaitan' => $this->faker->randomElement([$this->faker->sentence, $this->faker->paragraph]),
            'peralatan' => $this->faker->randomElement([$this->faker->sentence, $this->faker->paragraph]),
            'peringatan' => $this->faker->randomElement([$this->faker->sentence, $this->faker->paragraph]),
            'pencatatan_pendataan' => $this->faker->randomElement([$this->faker->sentence, $this->faker->paragraph]),
        ];
    }
}

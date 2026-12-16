<?php

namespace Database\Factories;

use App\Enums\GlassIllustration;
use App\Enums\WorkshopGradient;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Workshop> */
class WorkshopFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($title),
            'title' => Str::title($title),
            'description' => fake()->sentence(12),
            'category' => fake()->randomElement(['donnees', 'algo', 'reseaux', 'ia', 'securite']),
            'gradient' => fake()->randomElement(WorkshopGradient::cases()),
            'illustration' => fake()->randomElement(GlassIllustration::cases()),
            'duration_minutes' => fake()->numberBetween(60, 300),
            'position' => 0,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published_at' => null]);
    }
}

<?php

namespace Tests\Feature\Api\V1;

use App\Models\Workshop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkshopTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_only_published_workshops_in_order(): void
    {
        Workshop::factory()->create(['slug' => 'b', 'position' => 2]);
        Workshop::factory()->create(['slug' => 'a', 'position' => 1]);
        Workshop::factory()->draft()->create(['slug' => 'brouillon']);

        $this->getJson('/api/v1/workshops')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'a')
            ->assertJsonStructure(['data' => [['id', 'slug', 'title', 'description', 'lessonsCount', 'durationMinutes', 'gradient', 'illustration', 'progress']]]);
    }

    public function test_it_hides_draft_workshops(): void
    {
        Workshop::factory()->draft()->create(['slug' => 'brouillon']);

        $this->getJson('/api/v1/workshops/brouillon')->assertNotFound();
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }
}

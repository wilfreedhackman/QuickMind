<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsContent;
use Tests\TestCase;

class QaCardTest extends TestCase
{
    use BuildsContent, RefreshDatabase;

    public function test_cards_can_be_reviewed(): void
    {
        $user = $this->student();
        $workshop = $this->workshopWithLessons(1);
        $card = $this->qaCard($workshop);

        $this->actingAs($user)->getJson("/api/v1/workshops/{$workshop->slug}/qa-cards")
            ->assertOk()->assertJsonPath('data.0.shortTitle', 'Index')->assertJsonPath('data.0.lastVerdict', null);

        $this->actingAs($user)->postJson("/api/v1/qa-cards/{$card->id}/reviews", ['verdict' => 'a_revoir'])
            ->assertCreated()->assertJsonPath('data.nextReviewOn', now()->addDay()->toDateString());
        $this->actingAs($user)->postJson("/api/v1/qa-cards/{$card->id}/reviews", ['verdict' => 'peut-etre'])
            ->assertUnprocessable()->assertJsonValidationErrors('verdict');

        $this->actingAs($user)->getJson("/api/v1/workshops/{$workshop->slug}/qa-cards")->assertJsonPath('data.0.lastVerdict', 'a_revoir');
    }
}

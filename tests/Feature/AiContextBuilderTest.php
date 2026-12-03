<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ai\AiContextBuilder;
use App\Services\Recovery\RecoveryEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AiContextBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_build_for_caches_the_context_per_user(): void
    {
        $user = User::factory()->create();

        $builder = app(AiContextBuilder::class);

        $first = $builder->buildFor($user);
        $second = $builder->buildFor($user);

        $this->assertSame($first, $second);
        $this->assertTrue(Cache::has('ai-context:v03:user:'.$user->id));
    }

    public function test_check_in_evidence_is_fresh_even_when_context_is_cached(): void
    {
        $user = User::factory()->create();
        $builder = app(AiContextBuilder::class);
        $this->assertSame('unknown', $builder->buildFor($user)['athlete_state']['subjective']['status']);
        app(\App\Services\Health\DailyCheckInService::class)->save($user, [
            'date' => today()->toDateString(), 'sleep_quality' => 2, 'energy' => 2,
            'soreness' => 4, 'mood' => 3, 'motivation' => 3,
        ]);
        $this->assertSame('concern', $builder->buildFor($user)['athlete_state']['subjective']['status']);
        $this->assertSame('check_in_required', $builder->buildFor($user)['athlete_state']['readiness_review']['status']);
    }

    public function test_daily_context_expires_at_midnight(): void
    {
        $user = User::factory()->create();
        $builder = app(AiContextBuilder::class);
        $beforeMidnight = Carbon::create(2026, 12, 3, 23, 59, 45);

        $this->travelTo($beforeMidnight, function () use ($builder, $user) {
            $this->assertSame('2026-12-03', $builder->buildFor($user)['as_of_date']);
        });

        $this->travelTo($beforeMidnight->copy()->addSeconds(20), function () use ($builder, $user) {
            $this->assertSame('2026-12-04', $builder->buildFor($user)['as_of_date']);
        });
    }

    public function test_context_excludes_scores_and_breakdowns_with_insufficient_data(): void
    {
        $user = User::factory()->create();
        $date = today()->subDay();
        $history = app(RecoveryEngine::class)->calculateAndStoreForDate($user, $date);
        $history['recovery']['model']->update(['interpretable_score' => 73]);

        $context = app(AiContextBuilder::class)->buildFor($user);

        $this->assertNull($context['today']['readiness']);
        $this->assertNull($context['recovery']['score']);
        $this->assertNull($context['recovery']['score_breakdown']);
        $this->assertNull($context['recovery']['readiness_score']);
        $this->assertNull($context['recovery']['readiness_breakdown']);
        $this->assertSame(
            [['date' => $date->toDateString(), 'score' => 73]],
            $context['recovery']['history_14d'],
        );
    }

    public function test_build_for_isolates_cache_between_users(): void
    {
        $userA = User::factory()->create(['name' => 'Alice']);
        $userB = User::factory()->create(['name' => 'Bob']);

        $builder = app(AiContextBuilder::class);

        $this->assertSame('Alice', $builder->buildFor($userA)['user_name']);
        $this->assertSame('Bob', $builder->buildFor($userB)['user_name']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Health\DailyCheckInService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DailyCheckInServiceTest extends TestCase
{
    use RefreshDatabase;

    private function input(): array
    {
        return ['date' => Carbon::today()->toDateString(), 'sleep_quality' => 4,
            'energy' => 3, 'soreness' => 2, 'mood' => 4, 'motivation' => 5];
    }

    public function test_check_in_updates_without_duplicates_and_is_user_scoped(): void
    {
        $service = app(DailyCheckInService::class);
        $a = User::factory()->create();
        $b = User::factory()->create();
        $service->save($a, $this->input());
        $service->save($a, array_replace($this->input(), ['energy' => 1, 'user_id' => $b->id]));
        $this->assertDatabaseCount('daily_check_ins', 1);
        $this->assertSame(1, $service->forDate($a, Carbon::today())->energy);
        $this->assertNull($service->forDate($b, Carbon::today()));
        $service->save($b, $this->input());
        $this->assertDatabaseCount('daily_check_ins', 2);
        $this->assertSame(3, $service->forDate($b, Carbon::today())->energy);
    }

    public function test_out_of_range_value_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(DailyCheckInService::class)->save(User::factory()->create(),
            array_replace($this->input(), ['soreness' => 6]));
    }

    public function test_future_date_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(DailyCheckInService::class)->save(User::factory()->create(),
            array_replace($this->input(), ['date' => Carbon::tomorrow()->toDateString()]));
    }
}

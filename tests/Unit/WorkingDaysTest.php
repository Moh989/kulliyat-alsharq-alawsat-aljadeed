<?php

namespace Tests\Unit;

use App\Support\WorkingDays;
use Carbon\Carbon;
use Tests\TestCase;

class WorkingDaysTest extends TestCase
{
    public function test_five_working_days_skip_friday_and_saturday(): void
    {
        $received=Carbon::parse('2026-11-29 10:00:00','Asia/Baghdad');
        $deadline=WorkingDays::deadline($received);
        $this->assertSame('2026-12-06 10:00:00',$deadline->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-29',$received->toDateString());
    }

    public function test_the_schedule_can_follow_the_colleges_approved_operating_days(): void
    {
        config(['institution.working_days'=>[0,1,2,3,4,6]]);
        $this->assertSame('2026-12-02',WorkingDays::deadline(Carbon::parse('2026-11-26'))->toDateString());
    }
    public function test_the_business_date_follows_baghdad_when_storage_uses_utc(): void
    {
        $received=Carbon::parse('2026-11-26 22:30:00','UTC');
        $deadline=WorkingDays::deadline($received);
        $this->assertSame('2026-12-02 22:30:00',$deadline->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-03',$deadline->copy()->timezone('Asia/Baghdad')->toDateString());
    }

}

<?php

namespace Tests\Unit;

use App\Models\Shift;
use App\Services\ShiftResolverService;
use Carbon\CarbonImmutable;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ShiftResolverServiceTest extends TestCase
{
    use RefreshDatabase;

    private ShiftResolverService $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        config(['operations.business_timezone' => 'Asia/Jakarta']);
        $this->seed(ShiftSeeder::class);
        $this->resolver = new ShiftResolverService;
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function boundaryTimes(): array
    {
        return [
            'shift 1 start' => ['2026-10-27 07:00:00', 'SHIFT_1'],
            'shift 1 mid' => ['2026-10-27 10:30:00', 'SHIFT_1'],
            'shift 1 last second' => ['2026-10-27 14:59:59', 'SHIFT_1'],
            'shift 2 start' => ['2026-10-27 15:00:00', 'SHIFT_2'],
            'shift 2 last second' => ['2026-10-27 22:59:59', 'SHIFT_2'],
            'shift 3 start' => ['2026-10-27 23:00:00', 'SHIFT_3'],
            'shift 3 before midnight' => ['2026-10-27 23:45:00', 'SHIFT_3'],
            'shift 3 at midnight' => ['2026-10-28 00:00:00', 'SHIFT_3'],
            'shift 3 early morning' => ['2026-10-28 03:15:00', 'SHIFT_3'],
            'shift 3 last second' => ['2026-10-28 06:59:59', 'SHIFT_3'],
        ];
    }

    #[DataProvider('boundaryTimes')]
    public function test_resolves_primary_shift_at_business_time_boundaries(string $localTime, string $expectedCode): void
    {
        $instant = CarbonImmutable::parse($localTime, 'Asia/Jakarta');

        $this->assertSame($expectedCode, $this->resolver->getCurrentShift($instant)?->code);
    }

    public function test_utc_instant_is_converted_to_business_timezone_before_matching(): void
    {
        // 01:00 UTC == 08:00 WIB (Shift 1), not 01:00 (Shift 3).
        $utcInstant = CarbonImmutable::parse('2026-10-27 01:00:00', 'UTC');

        $this->assertSame('SHIFT_1', $this->resolver->getCurrentShift($utcInstant)?->code);
    }

    public function test_overnight_shift_after_midnight_belongs_to_previous_business_date(): void
    {
        $night = Shift::where('code', 'SHIFT_3')->firstOrFail();
        $morning = Shift::where('code', 'SHIFT_1')->firstOrFail();

        $this->assertSame('2026-10-27', $this->resolver->getShiftDate($night, CarbonImmutable::parse('2026-10-27 23:30:00', 'Asia/Jakarta')));
        $this->assertSame('2026-10-27', $this->resolver->getShiftDate($night, CarbonImmutable::parse('2026-10-28 03:00:00', 'Asia/Jakarta')));
        $this->assertSame('2026-10-28', $this->resolver->getShiftDate($morning, CarbonImmutable::parse('2026-10-28 08:00:00', 'Asia/Jakarta')));
    }

    public function test_resolves_handover_chain_between_primary_shifts(): void
    {
        $shift1 = Shift::where('code', 'SHIFT_1')->firstOrFail();
        $shift2 = Shift::where('code', 'SHIFT_2')->firstOrFail();
        $shift3 = Shift::where('code', 'SHIFT_3')->firstOrFail();

        $this->assertSame('SHIFT_3', $this->resolver->getPrecedingShift($shift1)?->code);
        $this->assertSame('SHIFT_1', $this->resolver->getPrecedingShift($shift2)?->code);
        $this->assertSame('SHIFT_2', $this->resolver->getPrecedingShift($shift3)?->code);

        $this->assertSame('SHIFT_2', $this->resolver->getFollowingShift($shift1)?->code);
        $this->assertSame('SHIFT_3', $this->resolver->getFollowingShift($shift2)?->code);
        $this->assertSame('SHIFT_1', $this->resolver->getFollowingShift($shift3)?->code);
    }

    public function test_inactive_shift_is_never_resolved(): void
    {
        Shift::where('code', 'SHIFT_1')->update(['is_active' => false]);

        // 10:00 WIB falls back to the Standby shift when Shift 1 is disabled.
        $this->assertSame('SHIFT_4', $this->resolver->getCurrentShift(CarbonImmutable::parse('2026-10-27 10:00:00', 'Asia/Jakarta'))?->code);
    }
}

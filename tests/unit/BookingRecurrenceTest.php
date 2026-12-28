<?php

declare(strict_types=1);

use App\Models\SettingModel;
use App\Services\BookingService;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BookingRecurrenceTest extends CIUnitTestCase
{
    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        cache()->save('app_translations_id', [], 300);
        cache()->save('app_translations_en', [], 300);

        $mockSettings = new class () extends SettingModel {
            public function __construct()
            {
            }

            public function getAllKeyValue(): array
            {
                return [
                    'booking_min_advance_minutes' => '15',
                    'booking_max_advance_days'    => '7',
                    'booking_max_recurring_days'  => '90',
                ];
            }
        };
        Factories::injectMock('models', SettingModel::class, $mockSettings);

        $this->service = new BookingService();
    }

    private function requireRecurrenceModule(): void
    {
        if (! class_exists(\App\Enterprise\RecurrenceManager::class)) {
            $this->markTestSkipped('Modul Enterprise RecurrenceManager tidak disertakan di edisi publik.');
        }
    }

    public function testMonthlyRecurrenceClampsEndOfMonthWithoutSkippingFebruary(): void
    {
        $this->requireRecurrenceModule();
        $res = $this->service->expandRecurrenceDates('2026-01-31', 'monthly', '2026-04-30');

        $this->assertTrue($res['ok']);
        $this->assertSame(
            ['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30'],
            $res['dates']
        );
    }

    public function testWeekdaysRecurrenceSkipsWeekendsAndRejectsWeekendStart(): void
    {
        $this->requireRecurrenceModule();
        $weekendStart = $this->service->expandRecurrenceDates('2026-12-12', 'weekdays', '2026-12-18');
        $this->assertFalse($weekendStart['ok']);

        $workweek = $this->service->expandRecurrenceDates('2026-12-14', 'weekdays', '2026-12-20');
        $this->assertTrue($workweek['ok']);
        $this->assertSame(
            ['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17', '2026-12-18'],
            $workweek['dates']
        );
    }

    public function testRecurrenceEnforcesMinimumTwoAndMaximumTwentyFourSessions(): void
    {
        $this->requireRecurrenceModule();
        $tooShort = $this->service->expandRecurrenceDates('2026-12-14', 'weekly', '2026-12-18');
        $this->assertFalse($tooShort['ok']);

        $overCap = $this->service->expandRecurrenceDates('2026-12-14', 'daily', '2027-01-20');
        $this->assertFalse($overCap['ok']);
    }

    public function testValidateBookingTimeWindowAllowsOngoingExtensionAndRecurringHorizon(): void
    {
        $ref    = new ReflectionClass(BookingService::class);
        $method = $ref->getMethod('validateBookingTimeWindow');

        // 1. Ongoing meeting extension (unchanged start_time in the past, future end_time) passes
        $nowTs = time();
        if ((int) date('H', $nowTs) < 23) {
            $today     = date('Y-m-d', $nowTs);
            $pastStart = date('H:i:00', $nowTs - 600);
            $futureEnd = date('H:i:00', $nowTs + 1800);
            if ($pastStart < $futureEnd) {
                $existingOngoing = [
                    'meeting_date' => $today,
                    'start_time'   => $pastStart,
                ];
                $err = $method->invoke($this->service, $today, $pastStart, $futureEnd, $existingOngoing, false);
                $this->assertNull($err, 'Ongoing meeting duration extension with unchanged start slot must pass');
            }
        }

        // 2. Single booking beyond 7-day limit is rejected, while recurring series within 90-day horizon passes
        $datePlus30 = date('Y-m-d', strtotime('+30 days'));
        $singleErr  = $method->invoke($this->service, $datePlus30, '10:00:00', '11:00:00', null, false);
        $this->assertNotNull($singleErr, 'Single booking at +30d must fail when booking_max_advance_days=7');

        $recurringErr = $method->invoke($this->service, $datePlus30, '10:00:00', '11:00:00', null, true);
        $this->assertNull($recurringErr, 'Recurring booking at +30d must pass when booking_max_recurring_days=90');

        // 3. Editing a single session belonging to a recurring series at +30d also passes
        $existingSeriesRow = [
            'meeting_date'        => $datePlus30,
            'start_time'          => '10:00:00',
            'recurrence_group_id' => 'REC-20261210-ABCDEF',
        ];
        $rescheduleSeriesErr = $method->invoke($this->service, $datePlus30, '13:00:00', '14:00:00', $existingSeriesRow, false);
        $this->assertNull($rescheduleSeriesErr, 'Rescheduling a single session inside a recurring series within 90d must pass');
    }
}

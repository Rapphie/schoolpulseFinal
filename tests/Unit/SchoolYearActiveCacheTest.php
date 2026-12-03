<?php

namespace Tests\Unit;

use App\Models\SchoolYear;
use App\Models\SchoolYearQuarter;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchoolYearActiveCacheTest extends TestCase
{
    public function test_active_year_is_memoized_across_calls(): void
    {
        $first = SchoolYear::getRealActive();
        $this->assertNotNull($first);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $second = SchoolYear::getRealActive();

        $this->assertSame($first->id, $second->id);
        $this->assertCount(0, DB::getQueryLog(), 'second resolution must not hit the database');
    }

    public function test_saving_a_school_year_invalidates_the_memo(): void
    {
        $this->assertNotNull(SchoolYear::getRealActive());

        $newYear = SchoolYear::create([
            'name' => '2090-2091-cache-test',
            'start_date' => '2090-06-01',
            'end_date' => '2091-03-31',
            'is_active' => true,
        ]);

        $this->assertSame($newYear->id, SchoolYear::getRealActive()->id);
    }

    public function test_saving_a_quarter_invalidates_the_memo(): void
    {
        $active = SchoolYear::getRealActive();
        $this->assertNotNull($active);

        $otherYear = SchoolYear::create([
            'name' => '2091-2092-cache-test',
            'start_date' => '2091-06-01',
            'end_date' => '2092-03-31',
            'is_active' => false,
        ]);

        SchoolYearQuarter::create([
            'school_year_id' => $otherYear->id,
            'quarter' => 1,
            'name' => 'First Quarter',
            'start_date' => '2091-06-01',
            'end_date' => '2091-08-31',
            'is_manually_set_active' => true,
        ]);

        $this->assertSame($otherYear->id, SchoolYear::getRealActive()->id);
    }
}

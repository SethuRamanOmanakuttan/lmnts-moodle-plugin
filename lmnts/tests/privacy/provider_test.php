<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Privacy provider unit tests for local_lmnts.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\tests\provider_testcase;

/**
 * Unit tests for {@see provider}.
 *
 * @covers \local_lmnts\privacy\provider
 */
final class provider_test extends provider_testcase {

    /**
     * Verify external location metadata includes all transmitted fields.
     */
    public function test_get_metadata(): void {
        $collection = new collection('local_lmnts');
        $result = provider::get_metadata($collection);
        $items = $result->get_collection();

        $this->assertCount(1, $items);
        $item = reset($items);
        $this->assertEquals('lmnts_saas', $item->get_name());
        $fields = $item->get_privacy_fields();
        $this->assertArrayHasKey('userid', $fields);
        $this->assertArrayHasKey('courseid', $fields);
        $this->assertArrayHasKey('cmid', $fields);
        $this->assertArrayHasKey('modname', $fields);
        $this->assertArrayHasKey('activityname', $fields);
        $this->assertArrayHasKey('eventname', $fields);
        $this->assertArrayHasKey('timecreated', $fields);
        $this->assertArrayHasKey('score', $fields);
        $this->assertArrayHasKey('attempt', $fields);
    }
}

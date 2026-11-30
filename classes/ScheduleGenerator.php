<?php

require_once __DIR__ . '/Employee.php';
require_once __DIR__ . '/Shift.php';
require_once __DIR__ . '/Assignment.php';

class ScheduleGenerator{
    public static function generate($user_id, $start_date, $end_date)
    {
        $start = strtotime($start_date);

        // Only generate schedules for a Monday-Sunday week.
        if ($start === false ||
            date('Y-m-d', $start) !== $start_date ||
            date('w', $start) !== '1' ||
            date('Y-m-d', strtotime('+6 days', $start)) !== $end_date) {
            throw new InvalidArgumentException("Invalid week.");
        }

        $pdo = db();

        $shifts = Shift::getAll($user_id, $start_date, $end_date);

        $worked_minutes = [];
        $scheduled = [];

        $assigned_count = 0;
        $unfilled_positions = 0;

        // Find available and qualified employees for each shift.
        for ($i = 0; $i < count($shifts); $i++) {

            $day = date('w', strtotime($shifts[$i]['shift_date']));

            $shifts[$i]['candidates'] = Employee::getAvailableForShift(
                $user_id,
                $shifts[$i]['role_id'],
                $day,
                $shifts[$i]['start_time'],
                $shifts[$i]['end_time']
            );
        }

        $pdo->beginTransaction();

        try {
            Assignment::clearWeek($user_id, $start_date, $end_date);

            while (count($shifts) > 0) {

                // Select the shift with the fewest spare candidates.
                $index = self::findHardestShift($shifts);

                $shift = $shifts[$index];

                unset($shifts[$index]);

                $duration = self::getMinutes($shift['end_time'])
                          - self::getMinutes($shift['start_time']);

                $filled = 0;

                while ($filled < $shift['required_employees']) {

                    $best_id = null;
                    $best_score = null;

                    foreach ($shift['candidates'] as $employee) {

                        $id = $employee['id'];

                        $worked = $worked_minutes[$id] ?? 0;

                        // Check maximum weekly hours.
                        if ($worked + $duration >
                            $employee['max_hours'] * 60) {
                            continue;
                        }

                        // Check for overlapping shifts.
                        if (self::hasOverlap(
                            $shift, $scheduled[$id] ?? []
                        )) {
                            continue;
                        }

                        // Prefer employees who are furthest below
                        // their preferred hours relative to their goal.
                        $target = max(1, $employee['preferred_hours'] * 60);

                        $score = ($worked + $duration) / $target;

                        if ($best_id === null || $score < $best_score) {
                            $best_id = $id;
                            $best_score = $score;
                        }
                    }

                    // No eligible employee remains.
                    if ($best_id === null) {
                        break;
                    }

                    if (!Assignment::create(
                        $user_id, $best_id, $shift['id']
                    )) {
                        throw new Exception("Assignment failed.");
                    }

                    $worked_minutes[$best_id] =
                        ($worked_minutes[$best_id] ?? 0) + $duration;

                    $scheduled[$best_id][] = $shift;

                    $filled++;
                    $assigned_count++;
                }

                $unfilled_positions +=
                    $shift['required_employees'] - $filled;
            }

            $assignments = Assignment::getAll(
                $user_id, $start_date, $end_date
            );

            $pdo->commit();

            return [
                'assigned_count' => $assigned_count,
                'unfilled_positions' => $unfilled_positions,
                'assignments' => $assignments
            ];

        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function getMinutes($time)
    {
        $parts = explode(':', $time);

        return (int)$parts[0] * 60 + (int)$parts[1];
    }

    private static function hasOverlap($shift, $employee_shifts)
    {
        foreach ($employee_shifts as $existing) {

            if ($shift['shift_date'] === $existing['shift_date'] &&
                $shift['start_time'] < $existing['end_time'] &&
                $shift['end_time'] > $existing['start_time']) {
                return true;
            }
        }

        return false;
    }

    private static function findHardestShift($shifts)
    {
        $selected = null;
        $fewest = null;

        foreach ($shifts as $index => $shift) {

            $difference = count($shift['candidates'])
                        - $shift['required_employees'];

            if ($selected === null || $difference < $fewest) {
                $selected = $index;
                $fewest = $difference;
            }
        }

        return $selected;
    }
}
<?php

require_once __DIR__ . '/../database/db.php';

class Assignment
{
    public static function create($user_id, $employee_id, $shift_id)
    {
        $pdo = db();

        // Verify ownership and employee qualifications.
        $statement = $pdo->prepare(
            "SELECT e.id FROM employees e
             JOIN shifts s ON e.user_id = s.user_id
             JOIN employee_roles er ON e.id = er.employee_id
             AND s.role_id = er.role_id
             WHERE e.id = ? AND s.id = ?
             AND e.user_id = ?"
        );

        $statement->execute([
            $employee_id,
            $shift_id,
            $user_id
        ]);

        if (!$statement->fetch()) {
            return false;
        }

        $statement = $pdo->prepare(
            "INSERT INTO assignments (employee_id, shift_id)
             VALUES (?, ?)"
        );

        return $statement->execute([
            $employee_id,
            $shift_id
        ]);
    }

    public static function getAll($user_id, $start_date, $end_date)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT a.id, a.employee_id, a.shift_id,
             e.first_name, e.last_name,
             s.shift_date, s.start_time, s.end_time,
             s.role_id, r.name AS role_name
             FROM assignments a
             JOIN employees e ON a.employee_id = e.id
             JOIN shifts s ON a.shift_id = s.id
             JOIN roles r ON s.role_id = r.id
             WHERE s.user_id = ? AND e.user_id = ?
             AND r.user_id = ?
             AND s.shift_date BETWEEN ? AND ?
             ORDER BY s.shift_date, s.start_time, e.last_name"
        );

        $statement->execute([
            $user_id,
            $user_id,
            $user_id,
            $start_date,
            $end_date
        ]);

        return $statement->fetchAll();
    }

    public static function clearWeek($user_id, $start_date, $end_date)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "DELETE FROM assignments
             WHERE shift_id IN (
                 SELECT id FROM shifts
                 WHERE user_id = ?
                 AND shift_date BETWEEN ? AND ?
             )"
        );

        $statement->execute([
            $user_id,
            $start_date,
            $end_date
        ]);

        return $statement->rowCount();
    }
}
<?php

require_once __DIR__ . '/../database/db.php';

class Availability
{
    public static function create($user_id, $employee_id,
                                  $day_of_week, $start_time, $end_time)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "INSERT INTO availability
             (employee_id, day_of_week, start_time, end_time)
             SELECT id, ?, ?, ?
             FROM employees
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([
            $day_of_week,
            $start_time,
            $end_time,
            $employee_id,
            $user_id
        ]);

        return $statement->rowCount() > 0;
    }

    public static function getAll($user_id, $employee_id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT a.*
             FROM availability a
             JOIN employees e ON a.employee_id = e.id
             WHERE a.employee_id = ? AND e.user_id = ?
             ORDER BY a.day_of_week, a.start_time"
        );

        $statement->execute([$employee_id, $user_id]);

        return $statement->fetchAll();
    }

    public static function update($user_id, $id,
                                  $day_of_week, $start_time, $end_time)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "UPDATE availability
             SET day_of_week = ?, start_time = ?, end_time = ?
             WHERE id = ?
             AND employee_id IN (
                 SELECT id FROM employees WHERE user_id = ?
             )"
        );

        $statement->execute([
            $day_of_week,
            $start_time,
            $end_time,
            $id,
            $user_id
        ]);

        return $statement->rowCount() > 0;
    }

    public static function delete($user_id, $id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "DELETE FROM availability
             WHERE id = ?
             AND employee_id IN (
                 SELECT id FROM employees WHERE user_id = ?
             )"
        );

        $statement->execute([$id, $user_id]);

        return $statement->rowCount() > 0;
    }
}
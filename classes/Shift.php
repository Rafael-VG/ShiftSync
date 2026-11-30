<?php

require_once __DIR__ . '/../database/db.php';

class Shift
{
    public static function create($user_id, $role_id, $shift_date,
                                  $start_time, $end_time, $required_employees)
    {
        if (!self::checkRole($user_id, $role_id)) {
            return false;
        }

        $pdo = db();

        $statement = $pdo->prepare(
            "INSERT INTO shifts
             (user_id, role_id, shift_date, start_time,
             end_time, required_employees)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        return $statement->execute([
            $user_id,
            $role_id,
            $shift_date,
            $start_time,
            $end_time,
            $required_employees
        ]);
    }

    public static function getAll($user_id, $start_date, $end_date)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT s.*, r.name AS role_name
             FROM shifts s
             JOIN roles r ON s.role_id = r.id
             WHERE s.user_id = ? AND r.user_id = ?
             AND s.shift_date BETWEEN ? AND ?
             ORDER BY s.shift_date, s.start_time, s.id"
        );

        $statement->execute([
            $user_id,
            $user_id,
            $start_date,
            $end_date
        ]);

        return $statement->fetchAll();
    }

    public static function update($user_id, $id, $role_id,
                                  $shift_date, $start_time, $end_time,
                                  $required_employees)
    {
        if (!self::checkRole($user_id, $role_id)) {
            return false;
        }

        $pdo = db();

        $statement = $pdo->prepare(
            "UPDATE shifts
             SET role_id = ?, shift_date = ?, start_time = ?,
             end_time = ?, required_employees = ?
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([
            $role_id,
            $shift_date,
            $start_time,
            $end_time,
            $required_employees,
            $id,
            $user_id
        ]);

        return $statement->rowCount() > 0;
    }

    public static function delete($user_id, $id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "DELETE FROM shifts
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([$id, $user_id]);

        return $statement->rowCount() > 0;
    }

    private static function checkRole($user_id, $role_id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT id FROM roles
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([$role_id, $user_id]);

        return $statement->fetch() !== false;
    }
}
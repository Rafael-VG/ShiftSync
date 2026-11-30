<?php

require_once __DIR__ . '/../database/db.php';

class Employee
{
    public static function create($user_id, $first_name, $last_name, $email, $max_hours, $preferred_hours)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "INSERT INTO employees
            (user_id, first_name, last_name, email, max_hours, preferred_hours)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        return $statement->execute([
            $user_id,
            $first_name,
            $last_name,
            $email,
            $max_hours,
            $preferred_hours
        ]);
    }

    public static function getAll($user_id, $search = '', $min_hours = 0, $page = 1)
    {
        $pdo = db();

        $limit = 10;
        $offset = ($page - 1) * $limit;
        $search = '%' . strtolower($search) . '%';

        $statement = $pdo->prepare(
            "SELECT * FROM employees
             WHERE user_id = ?
             AND (LOWER(first_name) LIKE ?
             OR LOWER(last_name) LIKE ?
             OR LOWER(email) LIKE ?)
             AND max_hours >= ?
             ORDER BY last_name, first_name, id
             LIMIT ? OFFSET ?"
        );

        $statement->bindValue(1, $user_id, PDO::PARAM_INT);
        $statement->bindValue(2, $search);
        $statement->bindValue(3, $search);
        $statement->bindValue(4, $search);
        $statement->bindValue(5, $min_hours, PDO::PARAM_INT);
        $statement->bindValue(6, $limit + 1, PDO::PARAM_INT);
        $statement->bindValue(7, $offset, PDO::PARAM_INT);

        $statement->execute();

        $employees = $statement->fetchAll();

        // Retrieve one extra record to check if another page exists.
        $has_more = count($employees) > $limit;

        if ($has_more) {
            array_pop($employees);
        }

        return [
            'employees' => $employees,
            'page' => $page,
            'has_more' => $has_more
        ];
    }

    public static function update($user_id, $id, $first_name, $last_name, $email, $max_hours, $preferred_hours)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "UPDATE employees
             SET first_name = ?, last_name = ?, email = ?,
             max_hours = ?, preferred_hours = ?
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([
            $first_name,
            $last_name,
            $email,
            $max_hours,
            $preferred_hours,
            $id,
            $user_id
        ]);

        return $statement->rowCount() > 0;
    }

    public static function delete($user_id, $id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "DELETE FROM employees
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([$id, $user_id]);

        return $statement->rowCount() > 0;
    }

    public static function getAvailableForShift($user_id, $role_id,
                                            $day, $start_time, $end_time)
{
    $pdo = db();

    $statement = $pdo->prepare(
        "SELECT DISTINCT e.id, e.max_hours, e.preferred_hours
         FROM employees e
         JOIN employee_roles er ON e.id = er.employee_id
         JOIN availability a ON e.id = a.employee_id
         WHERE e.user_id = ?
         AND er.role_id = ?
         AND a.day_of_week = ?
         AND a.start_time <= ?
         AND a.end_time >= ?
         ORDER BY e.id"
    );

    $statement->execute([
        $user_id,
        $role_id,
        $day,
        $start_time,
        $end_time
    ]);

    return $statement->fetchAll();
}
}
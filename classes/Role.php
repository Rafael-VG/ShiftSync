<?php

require_once __DIR__ . '/../database/db.php';

class Role
{
    public static function create($user_id, $name)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "INSERT INTO roles (user_id, name)
             VALUES (?, ?)"
        );

        return $statement->execute([$user_id, $name]);
    }

    public static function getAll($user_id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT * FROM roles
             WHERE user_id = ?
             ORDER BY name"
        );

        $statement->execute([$user_id]);

        return $statement->fetchAll();
    }

    public static function update($user_id, $id, $name)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "UPDATE roles SET name = ?
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([$name, $id, $user_id]);

        return $statement->rowCount() > 0;
    }

    public static function delete($user_id, $id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "DELETE FROM roles
             WHERE id = ? AND user_id = ?"
        );

        $statement->execute([$id, $user_id]);

        return $statement->rowCount() > 0;
    }

    private static function checkOwnership($user_id, $employee_id, $role_id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT e.id FROM employees e
             JOIN roles r ON e.user_id = r.user_id
             WHERE e.id = ? AND r.id = ?
             AND e.user_id = ?"
        );

        $statement->execute([
            $employee_id, $role_id, $user_id
        ]);

        return $statement->fetch() !== false;
    }

    public static function assignRole($user_id, $employee_id, $role_id)
    {
        if (!self::checkOwnership($user_id, $employee_id, $role_id)) {
            return false;
        }

        $pdo = db();

        $statement = $pdo->prepare(
            "INSERT INTO employee_roles (employee_id, role_id)
             VALUES (?, ?)"
        );

        return $statement->execute([$employee_id, $role_id]);
    }

    public static function removeRole($user_id, $employee_id, $role_id)
    {
        if (!self::checkOwnership($user_id, $employee_id, $role_id)) {
            return false;
        }

        $pdo = db();

        $statement = $pdo->prepare(
            "DELETE FROM employee_roles
             WHERE employee_id = ? AND role_id = ?"
        );

        $statement->execute([$employee_id, $role_id]);

        return $statement->rowCount() > 0;
    }

    public static function getEmployeeRoles($user_id, $employee_id)
    {
        $pdo = db();

        $statement = $pdo->prepare(
            "SELECT r.id, r.name
             FROM roles r
             JOIN employee_roles er ON r.id = er.role_id
             JOIN employees e ON er.employee_id = e.id
             WHERE e.id = ? AND e.user_id = ?
             AND r.user_id = ?
             ORDER BY r.name"
        );

        $statement->execute([
            $employee_id, $user_id, $user_id
        ]);

        return $statement->fetchAll();
    }
}
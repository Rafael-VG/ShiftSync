<?php

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Employee.php';
require_once __DIR__ . '/../classes/Role.php';
require_once __DIR__ . '/../classes/Availability.php';
require_once __DIR__ . '/../classes/Shift.php';
require_once __DIR__ . '/../classes/Assignment.php';
require_once __DIR__ . '/../classes/ScheduleGenerator.php';

function respond($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function readText($data, $key, $allow_empty = false)
{
    $value = $data[$key] ?? '';

    if (!is_string($value)) {
        respond(['error' => "Invalid $key."], 400);
    }

    $value = trim($value);

    if ((!$allow_empty && $value === '') ||
        strlen($value) > 255) {
        respond(['error' => "Invalid $key."], 400);
    }

    return $value;
}

function getInt($data, $key, $min = 1,
                $max = 2147483647, $default = null)
{
    $value = $data[$key] ?? $default;

    if (!is_int($value) && !is_string($value)) {
        respond(['error' => "Invalid $key."], 400);
    }

    $value = filter_var($value, FILTER_VALIDATE_INT);

    if ($value === false || $value < $min || $value > $max) {
        respond(['error' => "Invalid $key."], 400);
    }

    return $value;
}

function readDate($data, $key)
{
    $value = readText($data, $key);
    $time = strtotime($value);

    if ($time === false || date('Y-m-d', $time) !== $value) {
        respond(['error' => "Invalid $key."], 400);
    }

    return $value;
}

function getTime($data, $key)
{
    $value = readText($data, $key);

    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $value)) {
        respond(['error' => "Invalid $key."], 400);
    }

    return $value;
}

function getWeek($data)
{
    $start = readDate($data, 'start_date');
    $end = readDate($data, 'end_date');

    if (date('w', strtotime($start)) !== '1' ||
        date('Y-m-d', strtotime('+6 days', strtotime($start))) !== $end) {
        respond(['error' => 'Select a Monday-Sunday week.'], 400);
    }

    return [$start, $end];
}

function finishChange($success, $message, $status = 200)
{
    if (!$success) {
        respond(['error' => 'Record not found or operation not allowed.'], 404);
    }

    respond(['message' => $message], $status);
}

function handleManagerRequest($action, $method)
{
    $methods = [
        'createEmployee' => 'POST',
        'getEmployees' => 'GET',
        'updateEmployee' => 'PUT',
        'deleteEmployee' => 'DELETE',

        'createRole' => 'POST',
        'getRoles' => 'GET',
        'updateRole' => 'PUT',
        'deleteRole' => 'DELETE',

        'assignRole' => 'POST',
        'removeRole' => 'DELETE',
        'getEmployeeRoles' => 'GET',

        'createAvailability' => 'POST',
        'getAvailability' => 'GET',
        'updateAvailability' => 'PUT',
        'deleteAvailability' => 'DELETE',

        'createShift' => 'POST',
        'getShifts' => 'GET',
        'updateShift' => 'PUT',
        'deleteShift' => 'DELETE',

        'generateSchedule' => 'POST',
        'getSchedule' => 'GET'
    ];

    if (!isset($methods[$action])) {
        return;
    }

    if ($method !== $methods[$action]) {
        header('Allow: ' . $methods[$action]);
        respond(['error' => 'Method not allowed.'], 405);
    }

    if (!isset($_SESSION['user_id'])) {
        respond(['error' => 'Please log in.'], 401);
    }

    $user_id = $_SESSION['user_id'];

    if ($method === 'GET') {
        $data = $_GET;
    } else {
        if (($_SERVER['CONTENT_TYPE'] ?? '') !== 'application/json') {
            respond(['error' => 'JSON content required.'], 415);
        }

        $data = json_decode(file_get_contents('php://input'), true);

        if (!is_array($data)) {
            respond(['error' => 'Invalid JSON.'], 400);
        }
    }

    switch ($action) {

        // EMPLOYEES

        case 'createEmployee':
        case 'updateEmployee':

            $first = readText($data, 'first_name');
            $last = readText($data, 'last_name');
            $email = strtolower(readText($data, 'email'));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                respond(['error' => 'Invalid email address.'], 400);
            }

            $max = getInt($data, 'max_hours', 1, 40);
            $preferred = getInt($data, 'preferred_hours', 0, $max);

            if ($action === 'createEmployee') {
                $success = Employee::create(
                    $user_id, $first, $last, $email, $max, $preferred
                );

                finishChange($success, 'Employee created.', 201);
            }

            $id = getInt($data, 'id');

            $success = Employee::update(
                $user_id, $id, $first, $last, $email, $max, $preferred
            );

            finishChange($success, 'Employee updated.');
            break;

        case 'getEmployees':

            $search = readText($data, 'search', true);
            $min = getInt($data, 'min_hours', 0, 40, 0);
            $page = getInt($data, 'page', 1, 1000000, 1);

            respond(Employee::getAll(
                $user_id, $search, $min, $page
            ));
            break;

        case 'deleteEmployee':

            $id = getInt($data, 'id');

            finishChange(
                Employee::delete($user_id, $id),
                'Employee deleted.'
            );
            break;


        // ROLES

        case 'createRole':

            $name = readText($data, 'name');

            finishChange(
                Role::create($user_id, $name),
                'Role created.', 201
            );
            break;

        case 'getRoles':

            respond(Role::getAll($user_id));
            break;

        case 'updateRole':

            $id = getInt($data, 'id');
            $name = readText($data, 'name');

            finishChange(
                Role::update($user_id, $id, $name),
                'Role updated.'
            );
            break;

        case 'deleteRole':

            $id = getInt($data, 'id');

            finishChange(
                Role::delete($user_id, $id),
                'Role deleted.'
            );
            break;


        // EMPLOYEE ROLES

        case 'assignRole':

            $employee_id = getInt($data, 'employee_id');
            $role_id = getInt($data, 'role_id');

            finishChange(
                Role::assignRole($user_id, $employee_id, $role_id),
                'Role assigned.', 201
            );
            break;

        case 'removeRole':

            $employee_id = getInt($data, 'employee_id');
            $role_id = getInt($data, 'role_id');

            finishChange(
                Role::removeRole($user_id, $employee_id, $role_id),
                'Role removed.'
            );
            break;

        case 'getEmployeeRoles':

            $employee_id = getInt($data, 'employee_id');

            respond(Role::getEmployeeRoles($user_id, $employee_id));
            break;


        // AVAILABILITY

        case 'createAvailability':
        case 'updateAvailability':

            $day = getInt($data, 'day_of_week', 0, 6);
            $start = getTime($data, 'start_time');
            $end = getTime($data, 'end_time');

            if ($end <= $start) {
                respond(['error' => 'End time must be after start time.'], 400);
            }

            if ($action === 'createAvailability') {

                $employee_id = getInt($data, 'employee_id');

                finishChange(
                    Availability::create(
                        $user_id, $employee_id, $day, $start, $end
                    ),
                    'Availability created.', 201
                );
            }

            $id = getInt($data, 'id');

            finishChange(
                Availability::update(
                    $user_id, $id, $day, $start, $end
                ),
                'Availability updated.'
            );
            break;

        case 'getAvailability':

            $employee_id = getInt($data, 'employee_id');

            respond(Availability::getAll($user_id, $employee_id));
            break;

        case 'deleteAvailability':

            $id = getInt($data, 'id');

            finishChange(
                Availability::delete($user_id, $id),
                'Availability deleted.'
            );
            break;


        // SHIFTS

        case 'createShift':
        case 'updateShift':

            $role_id = getInt($data, 'role_id');
            $date = readDate($data, 'shift_date');
            $start = getTime($data, 'start_time');
            $end = getTime($data, 'end_time');
            $required = getInt($data, 'required_employees', 1);

            if ($end <= $start) {
                respond(['error' => 'End time must be after start time.'], 400);
            }

            if ($action === 'createShift') {

                finishChange(
                    Shift::create(
                        $user_id, $role_id, $date,
                        $start, $end, $required
                    ),
                    'Shift created.', 201
                );
            }

            $id = getInt($data, 'id');

            finishChange(
                Shift::update(
                    $user_id, $id, $role_id, $date,
                    $start, $end, $required
                ),
                'Shift updated.'
            );
            break;

        case 'getShifts':

            $week = getWeek($data);

            respond(Shift::getAll(
                $user_id, $week[0], $week[1]
            ));
            break;

        case 'deleteShift':

            $id = getInt($data, 'id');

            finishChange(
                Shift::delete($user_id, $id),
                'Shift deleted.'
            );
            break;


        // SCHEDULE

        case 'generateSchedule':

            $week = getWeek($data);

            respond(ScheduleGenerator::generate(
                $user_id, $week[0], $week[1]
            ));
            break;

        case 'getSchedule':

            $week = getWeek($data);

            respond([
                'shifts' => Shift::getAll(
                    $user_id, $week[0], $week[1]
                ),
                'assignments' => Assignment::getAll(
                    $user_id, $week[0], $week[1]
                )
            ]);
            break;
    }
}

try {
    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];

    if (!is_string($action)) {
        respond(['error' => 'Invalid action.'], 400);
    }
    
    handleManagerRequest($action, $method);

    if ($action === 'getSession') {
        if ($method !== 'GET') {
            header('Allow: GET');
            respond(['error' => 'Method not allowed.'], 405);
        }

        if (!isset($_SESSION['user_id'])) {
            respond(['error' => 'Please log in.'], 401);
        }

        respond(['user_id' => $_SESSION['user_id']]);
    }

    if (!in_array($action, ['register', 'login', 'logout'])) {
        respond(['error' => 'Invalid action.'], 404);
    }

    if ($method !== 'POST') {
        header('Allow: POST');
        respond(['error' => 'Method not allowed.'], 405);
    }

    if (($_SERVER['CONTENT_TYPE'] ?? '') !== 'application/json') {
        respond(['error' => 'JSON content required.'], 415);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        respond(['error' => 'Invalid JSON.'], 400);
    }

    switch ($action) {

        case 'register':

            $first_name = $data['first_name'] ?? '';
            $last_name = $data['last_name'] ?? '';
            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';

            if (!is_string($first_name) || !is_string($last_name) || !is_string($email) || !is_string($password)) {
                respond(['error' => 'Invalid input.'], 400);
            }

            $first_name = trim($first_name);
            $last_name = trim($last_name);
            $email = strtolower(trim($email));

            if ($first_name === '' || $last_name === '' || $email === '' || $password === '') {
                respond(['error' => 'All fields are required.'], 400);
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                respond(['error' => 'Invalid email address.'], 400);
            }

            if (strlen($password) < 8 || strlen($password) > 72) {
                respond(['error' => 'Password must be 8 to 72 bytes.'], 400);
            }

            $success = User::register(
                $first_name,
                $last_name,
                $email,
                $password
            );

            if (!$success) {
                respond(['error' => 'Email already exists.'], 409);
            }

            respond(['message' => 'Registration successful.'], 201);

            break;

        case 'login':

            $email = $data['email'] ?? '';
            $password = $data['password'] ?? '';

            if (!is_string($email) || !is_string($password)) {
                respond(['error' => 'Invalid input.'], 400);
            }

            $email = strtolower(trim($email));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 72) {
                respond(['error' => 'Invalid login input.'], 400);
            }

            $user_id = User::login($email, $password);

            if ($user_id === false) {
                respond(['error' => 'Incorrect email or password.'], 401);
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user_id;

            respond(['message' => 'Login successful.']);

            break;

        case 'logout':

            $_SESSION = [];
            session_destroy();

            setcookie(session_name(), '', time() - 3600, '/');

            respond(['message' => 'Logout successful.']);

            break;
    }

} catch (PDOException $e) {
    error_log($e->getMessage());

    if ($e->getCode() == '23505') {
        respond(['error' => 'This record already exists.'], 409);
    }

    if ($e->getCode() == '23503' || $e->getCode() == '23514') {
        respond(['error' => 'Invalid record or relationship.'], 400);
    }

    respond(['error' => 'A database error occurred.'], 500);

} catch (Exception $e) {
    error_log($e->getMessage());

    respond(['error' => 'An internal server error occurred.'], 500);
}

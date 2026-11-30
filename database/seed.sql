BEGIN;

-- ==========================================
-- DEMO MANAGER
-- ==========================================

INSERT INTO users (
    first_name, last_name, email, password_hash
)
VALUES (
    'Demo',
    'Manager',
    'demo@shiftsync.example',
    '$2y$12$tljhjZWI0B9FnSp328sqAuAdvLvqckbQVozSf1tbrtNEOkZ64ZuFK'
)
ON CONFLICT (email) DO NOTHING;


-- ==========================================
-- EMPLOYEES
-- ==========================================

INSERT INTO employees (
    user_id, first_name, last_name,
    email, max_hours, preferred_hours
)
SELECT u.id, e.first_name, e.last_name,
       e.email, e.max_hours, e.preferred_hours
FROM users u
CROSS JOIN (
    VALUES
        ('Alex', 'Smith', 'alex@example.com', 40, 35),
        ('Jordan', 'Lee', 'jordan@example.com', 30, 25),
        ('Taylor', 'Jones', 'taylor@example.com', 25, 20),
        ('Chris', 'Brown', 'chris@example.com', 40, 32),
        ('Morgan', 'Davis', 'morgan@example.com', 30, 25),
        ('Jamie', 'Wilson', 'jamie@example.com', 25, 20),
        ('Casey', 'Miller', 'casey@example.com', 40, 30),
        ('Sam', 'Moore', 'sam@example.com', 35, 30),
        ('Riley', 'Clark', 'riley@example.com', 25, 15),
        ('Cameron', 'Lewis', 'cameron@example.com', 40, 35),
        ('Drew', 'Walker', 'drew@example.com', 30, 25),
        ('Avery', 'Hall', 'avery@example.com', 20, 15)

) AS e(
    first_name, last_name, email,
    max_hours, preferred_hours
)

WHERE u.email = 'demo@shiftsync.example'

ON CONFLICT (user_id, email) DO NOTHING;


-- ==========================================
-- ROLES
-- ==========================================

INSERT INTO roles (user_id, name)
SELECT u.id, r.name
FROM users u
CROSS JOIN (
    VALUES
        ('Barista'),
        ('Shift Supervisor'),
        ('Trainer')
) AS r(name)

WHERE u.email = 'demo@shiftsync.example'

ON CONFLICT (user_id, name) DO NOTHING;


-- ==========================================
-- BARISTA QUALIFICATIONS
-- ==========================================

-- All 12 employees can work as baristas.

INSERT INTO employee_roles (employee_id, role_id)
SELECT e.id, r.id
FROM employees e
JOIN users u ON e.user_id = u.id
JOIN roles r ON e.user_id = r.user_id

WHERE u.email = 'demo@shiftsync.example'
AND r.name = 'Barista'
AND e.email IN (
    'alex@example.com',
    'jordan@example.com',
    'taylor@example.com',
    'chris@example.com',
    'morgan@example.com',
    'jamie@example.com',
    'casey@example.com',
    'sam@example.com',
    'riley@example.com',
    'cameron@example.com',
    'drew@example.com',
    'avery@example.com'
)

ON CONFLICT (employee_id, role_id) DO NOTHING;


-- ==========================================
-- SHIFT SUPERVISOR QUALIFICATIONS
-- ==========================================

INSERT INTO employee_roles (employee_id, role_id)
SELECT e.id, r.id
FROM employees e
JOIN users u ON e.user_id = u.id
JOIN roles r ON e.user_id = r.user_id

WHERE u.email = 'demo@shiftsync.example'
AND r.name = 'Shift Supervisor'
AND e.email IN (
    'alex@example.com',
    'chris@example.com',
    'casey@example.com',
    'cameron@example.com'
)

ON CONFLICT (employee_id, role_id) DO NOTHING;


-- ==========================================
-- TRAINER QUALIFICATIONS
-- ==========================================

INSERT INTO employee_roles (employee_id, role_id)
SELECT e.id, r.id
FROM employees e
JOIN users u ON e.user_id = u.id
JOIN roles r ON e.user_id = r.user_id

WHERE u.email = 'demo@shiftsync.example'
AND r.name = 'Trainer'
AND e.email IN (
    'alex@example.com',
    'jordan@example.com',
    'morgan@example.com',
    'sam@example.com'
)

ON CONFLICT (employee_id, role_id) DO NOTHING;


-- ==========================================
-- EMPLOYEE AVAILABILITY
-- ==========================================

-- Sunday = 0
-- Monday = 1
-- Tuesday = 2
-- Wednesday = 3
-- Thursday = 4
-- Friday = 5
-- Saturday = 6

INSERT INTO availability (
    employee_id, day_of_week, start_time, end_time
)

SELECT e.id, d.day,
       a.start_time::TIME,
       a.end_time::TIME

FROM employees e
JOIN users u ON e.user_id = u.id

JOIN (
    VALUES

        -- Opening supervisors

        ('alex@example.com', '04:30', '13:00', 1, 5),
        ('chris@example.com', '04:30', '13:00', 3, 6),
        ('chris@example.com', '04:30', '13:00', 0, 0),

        -- Closing supervisors

        ('casey@example.com', '12:00', '21:00', 1, 5),
        ('cameron@example.com', '12:00', '21:00', 4, 6),
        ('cameron@example.com', '12:00', '21:00', 0, 0),

        -- Opening baristas

        ('morgan@example.com', '04:30', '13:00', 0, 4),
        ('jamie@example.com', '04:30', '12:00', 2, 6),

        -- Peak and midday baristas

        ('jordan@example.com', '07:00', '15:00', 1, 5),
        ('sam@example.com', '07:00', '16:00', 3, 6),
        ('sam@example.com', '07:00', '16:00', 0, 0),

        -- Closing baristas

        ('taylor@example.com', '13:00', '21:00', 1, 5),
        ('drew@example.com', '13:00', '21:00', 4, 6),
        ('drew@example.com', '13:00', '21:00', 0, 0),
        ('riley@example.com', '12:00', '21:00', 1, 6),
        ('avery@example.com', '14:00', '21:00', 5, 6),
        ('avery@example.com', '14:00', '21:00', 0, 0)

) AS a(
    email, start_time, end_time,
    first_day, last_day
)

ON e.email = a.email

CROSS JOIN (
    VALUES (0), (1), (2), (3), (4), (5), (6)
) AS d(day)

WHERE u.email = 'demo@shiftsync.example'
AND d.day BETWEEN a.first_day AND a.last_day

ON CONFLICT (
    employee_id, day_of_week, start_time, end_time
) DO NOTHING;


-- ==========================================
-- WEEKLY STORE SHIFTS
-- ==========================================

-- Store opens at 5:00 AM.
-- Store closes at 8:30 PM.
-- Opening employees arrive at 4:30 AM.
-- Closing employees leave at 9:00 PM.

INSERT INTO shifts (
    user_id, role_id, shift_date,
    start_time, end_time, required_employees
)

SELECT u.id, r.id,
       d.shift_date::DATE,
       s.start_time::TIME,
       s.end_time::TIME,

       -- Add another peak barista on busy days.

       CASE
           WHEN d.busy_day = 1 AND s.peak_shift = 1
           THEN s.required_employees + 1
           ELSE s.required_employees
       END

FROM users u
JOIN roles r ON u.id = r.user_id

JOIN (
    VALUES

        -- Opening shift supervisor
        ('Shift Supervisor', '04:30', '12:30', 1, 0),

        -- Opening baristas
        ('Barista', '04:30', '10:30', 2, 0),

        -- Morning peak baristas
        ('Barista', '08:00', '14:00', 2, 1),

        -- Closing shift supervisor
        ('Shift Supervisor', '12:30', '21:00', 1, 0),

        -- Closing baristas
        ('Barista', '14:00', '21:00', 2, 0)

) AS s(
    role_name, start_time, end_time,
    required_employees, peak_shift
)

ON r.name = s.role_name

CROSS JOIN (
    VALUES
        ('2026-11-30', 0),
        ('2026-12-01', 0),
        ('2026-12-02', 0),
        ('2026-12-03', 0),
        ('2026-12-04', 1),
        ('2026-12-05', 1),
        ('2026-12-06', 1)

) AS d(shift_date, busy_day)

WHERE u.email = 'demo@shiftsync.example'

ON CONFLICT (
    user_id, role_id, shift_date, start_time, end_time
) DO NOTHING;


-- ==========================================
-- BARISTA TRAINING SHIFTS
-- ==========================================

-- Additional trainers on Wednesday and Friday.

INSERT INTO shifts (
    user_id, role_id, shift_date,
    start_time, end_time, required_employees
)

SELECT u.id, r.id,
       d.shift_date::DATE,
       '09:00'::TIME,
       '13:00'::TIME,
       1

FROM users u
JOIN roles r ON u.id = r.user_id

CROSS JOIN (
    VALUES
        ('2026-12-02'),
        ('2026-12-04')
) AS d(shift_date)

WHERE u.email = 'demo@shiftsync.example'
AND r.name = 'Trainer'

ON CONFLICT (
    user_id, role_id, shift_date, start_time, end_time
) DO NOTHING;


COMMIT;
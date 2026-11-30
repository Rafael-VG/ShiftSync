CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS employees (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    email TEXT NOT NULL,
    max_hours INTEGER NOT NULL CHECK (max_hours BETWEEN 1 AND 40),
    preferred_hours INTEGER NOT NULL CHECK (preferred_hours BETWEEN 0 AND max_hours),
    UNIQUE (user_id, email)
);

CREATE TABLE IF NOT EXISTS roles (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name TEXT NOT NULL,
    UNIQUE (user_id, name)
);

CREATE TABLE IF NOT EXISTS employee_roles (
    id SERIAL PRIMARY KEY, 
    employee_id INTEGER NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    role_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    UNIQUE(employee_id, role_id)
);

CREATE TABLE IF NOT EXISTS availability (
    id SERIAL PRIMARY KEY,
    employee_id INTEGER NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    day_of_week INTEGER NOT NULL CHECK (day_of_week BETWEEN 0 AND 6),
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    CHECK (end_time > start_time),
    UNIQUE (employee_id, day_of_week, start_time, end_time)    
);

CREATE TABLE IF NOT EXISTS shifts(
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role_id INTEGER NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    shift_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    required_employees INTEGER NOT NULL CHECK (required_employees > 0),
    CHECK (end_time > start_time),
    UNIQUE (user_id, role_id, shift_date, start_time, end_time)
);

CREATE TABLE IF NOT EXISTS assignments(
    id SERIAL PRIMARY KEY, 
    employee_id INTEGER NOT NULL REFERENCES employees(id) ON DELETE CASCADE,
    shift_id INTEGER NOT NULL REFERENCES shifts(id) ON DELETE CASCADE,
    UNIQUE (employee_id, shift_id)
);

CREATE INDEX IF NOT EXISTS idx_employees_user
ON employees(user_id);

CREATE INDEX IF NOT EXISTS  idx_roles_user
ON roles(user_id);

CREATE INDEX IF NOT EXISTS idx_employees_roles_role
ON employee_roles(role_id);

CREATE INDEX IF NOT EXISTS idx_assignments_shift
ON assignments(shift_id); 

CREATE INDEX IF NOT EXISTS idx_availability_employee_day
ON availability(employee_id, day_of_week);

CREATE INDEX IF NOT EXISTS idx_shifts_user_date
ON shifts(user_id, shift_date);

CREATE INDEX IF NOT EXISTS idx_shifts_role
ON shifts(role_id);
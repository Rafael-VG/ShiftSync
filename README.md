# ShiftSync
### Employee Scheduling and Optimization Platform

SWE 432 – Web Application Development Final Project

## Project Overview

ShiftSync is a web application designed to help managers create weekly employee schedules. The application was inspired by my experience working as a Shift Supervisor at Starbucks and the challenges of managing employee availability, staffing requirements, and working hours.

## Features

- Manager registration, login, and logout.
- Employee management.
- Employee search, filtering, and pagination.
- Role and qualification management.
- Employee availability management.
- Weekly shift management.
- Automatic schedule generation.
- Staffing coverage and shortage analysis.
- Employee workload analysis.

## Technologies Used

- HTML
- CSS
- JavaScript
- PHP
- PostgreSQL
- Docker
- Git and GitHub
- Render

## Scheduling Algorithm

The PHP scheduling algorithm generates employee assignments based on role qualifications, availability, maximum weekly hours, and preferred weekly hours.

It prioritizes shifts with fewer eligible employees, prevents overlapping assignments, and attempts to distribute working hours fairly.

The algorithm uses a greedy approach and does not guarantee a globally optimal schedule.

## Staffing Analytics

The JavaScript analytics algorithm evaluates the generated schedule by calculating:

- Total required, filled, and unfilled positions.
- Staffing coverage percentage.
- Staffing shortages and missing labor hours.
- Scheduled employee hours.
- Differences between scheduled and preferred hours.
- Scheduling conflicts and maximum-hour violations.

## Database

The PostgreSQL database contains seven tables for managing users, employees, roles, employee qualifications, availability, shifts, and assignments.

The schema and seed files are located inside the database directory. Database credentials are provided through the DATABASE_URL environment variable.

## Deployment

The application is deployed on Render using Docker. The database schema and demonstration data are automatically initialized during the initial deployment.

Website: https://shiftsync-p37h.onrender.com/shift.html

## Demo Account

Email: demo@shiftsync.example

Password: ShiftDemo123!

Select November 30, 2026, as the starting date and click Generate Schedule.

## Demo Results

- Employees: 12
- Roles: 3
- Shifts: 37
- Required positions: 61
- Filled positions: 49
- Unfilled positions: 12
- Staffing coverage: 80.3%
- Average deviation from preferred hours: 3.38 hours

All demonstration employee information is fictional.

## Limitations

- The schedule must be regenerated after changing scheduling requirements.
- The scheduling algorithm does not guarantee that every position will be filled.
// Convert a time into minutes.
function getMinutes(time) {

    const parts = time.split(":");

    return Number(parts[0]) * 60 + Number(parts[1]);
}

// Calculate the duration of a shift in hours.
function getHours(start, end) {

    return (getMinutes(end) - getMinutes(start)) / 60;
}

// Create a table row safely.
function addRow(table, values) {

    const row = document.createElement("tr");

    for (const value of values) {

        const cell = document.createElement("td");

        cell.textContent = value;

        row.appendChild(cell);
    }

    table.appendChild(row);
}

// Analyze and rank shifts by staffing shortages.
function analyzeCoverage(shifts, assignments) {

    const table = document.getElementById("coverageTable");

    table.textContent = "";

    const results = [];

    let totalRequired = 0;
    let totalFilled = 0;

    for (const shift of shifts) {

        let assigned = 0;

        for (const assignment of assignments) {

            if (assignment.shift_id == shift.id) {
                assigned++;
            }
        }

        const required = Number(shift.required_employees);

        const shortage = Math.max(0, required - assigned);

        const duration = getHours(
            shift.start_time, shift.end_time
        );

        const missingHours = shortage * duration;

        results.push({
            shift: shift,
            assigned: assigned,
            shortage: shortage,
            missingHours: missingHours
        });

        totalRequired += required;
        totalFilled += Math.min(required, assigned);
    }

    // Prioritize shifts missing the most labor hours.
    results.sort(function (a, b) {

        return b.missingHours - a.missingHours;
    });

    for (const result of results) {

        const shift = result.shift;

        addRow(table, [
            shift.shift_date,
            shift.role_name,
            shift.start_time.substring(0, 5),
            shift.end_time.substring(0, 5),
            shift.required_employees,
            result.assigned,
            result.shortage,
            result.missingHours.toFixed(2)
        ]);
    }

    const output = document.getElementById("coverageRate");

    if (totalRequired === 0) {

        output.textContent = "No shifts scheduled.";

    } else {

        const coverage = totalFilled / totalRequired * 100;

        output.textContent =
            "Staffing coverage: " + coverage.toFixed(1) + "%";
    }
}

// Detect overlapping employee assignments.
function hasConflict(assignments) {

    for (let i = 0; i < assignments.length; i++) {

        for (let j = i + 1; j < assignments.length; j++) {

            const first = assignments[i];
            const second = assignments[j];

            if (first.shift_date === second.shift_date) {

                const firstStart = getMinutes(first.start_time);
                const firstEnd = getMinutes(first.end_time);

                const secondStart = getMinutes(second.start_time);
                const secondEnd = getMinutes(second.end_time);

                if (firstStart < secondEnd &&
                    secondStart < firstEnd) {

                    return true;
                }
            }
        }
    }

    return false;
}

// Analyze employee workload and preferred hours.
function analyzeWorkload(employees, assignments) {

    const table = document.getElementById("workloadTable");

    table.textContent = "";

    const results = [];

    let totalDifference = 0;

    for (const employee of employees) {

        let hours = 0;

        const employeeAssignments = [];

        for (const assignment of assignments) {

            if (assignment.employee_id == employee.id) {

                hours += getHours(
                    assignment.start_time,
                    assignment.end_time
                );

                employeeAssignments.push(assignment);
            }
        }

        const preferred = Number(employee.preferred_hours);
        const maximum = Number(employee.max_hours);

        const difference = Math.abs(hours - preferred);

        let status = "At preferred hours";

        if (hours > maximum) {

            status = "Exceeds maximum hours";

        } else if (hours > preferred) {

            status = "Above preferred hours";

        } else if (hours < preferred) {

            status = "Below preferred hours";
        }

        if (hasConflict(employeeAssignments)) {

            status += " | Overlapping shifts";
        }

        results.push({
            employee: employee,
            hours: hours,
            preferred: preferred,
            maximum: maximum,
            difference: difference,
            status: status
        });

        totalDifference += difference;
    }

    // Prioritize employees furthest from their preferred hours.
    results.sort(function (a, b) {

        return b.difference - a.difference;
    });

    for (const result of results) {

        addRow(table, [
            result.employee.first_name + " " +
                result.employee.last_name,
            result.hours.toFixed(2),
            result.preferred,
            result.maximum,
            result.difference.toFixed(2),
            result.status
        ]);
    }

    const output = document.getElementById("workloadSummary");

    if (employees.length === 0) {

        output.textContent = "No employees available.";

    } else {

        const average = totalDifference / employees.length;

        output.textContent =
            "Average deviation from preferred hours: " +
            average.toFixed(2) + " hours.";
    }
}

// Execute both analytics algorithms.
export function updateAnalytics(shifts, assignments, employees) {

    analyzeCoverage(shifts, assignments);

    analyzeWorkload(employees, assignments);
}

// Clear analytics when logging out.
export function clearAnalytics() {

    document.getElementById("coverageTable").textContent = "";
    document.getElementById("workloadTable").textContent = "";
    document.getElementById("coverageRate").textContent = "";
    document.getElementById("workloadSummary").textContent = "";
}
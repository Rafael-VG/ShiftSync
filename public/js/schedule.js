import { apiRequest } from "./api.js";

import {
    updateAnalytics,
    clearAnalytics
} from "./analytics.js";

import { getAllEmployees } from "./employees.js";

const weekForm = document.getElementById("weekForm");
const shiftForm = document.getElementById("shiftForm");

const weekStart = document.getElementById("weekStart");
const shiftTable = document.getElementById("shiftTable");
const scheduleTable = document.getElementById("scheduleTable");
const generateButton = document.getElementById("generateButton");

let startDate = "";
let endDate = "";

// Convert a JavaScript date into YYYY-MM-DD.
function formatDate(date) {

    const year = date.getFullYear();

    const month = String(date.getMonth() + 1).padStart(2, "0");

    const day = String(date.getDate()).padStart(2, "0");

    return year + "-" + month + "-" + day;
}

// Select Monday of the current week.
export async function initializeSchedule() {

    const today = new Date();

    const day = today.getDay();

    const difference = (day + 6) % 7;

    today.setDate(today.getDate() - difference);

    weekStart.value = formatDate(today);

    await loadWeek();
}

// Load the selected Monday-Sunday week.
async function loadWeek(event) {

    if (event) {
        event.preventDefault();
    }

    if (weekStart.value === "") {
        showScheduleMessage("Select a starting date.", true);
        return;
    }

    const start = new Date(weekStart.value + "T00:00:00");

    if (start.getDay() !== 1) {

        showScheduleMessage("Select a Monday.", true);
        return;
    }

    const end = new Date(start);

    end.setDate(end.getDate() + 6);

    startDate = formatDate(start);
    endDate = formatDate(end);

    document.getElementById("weekRange").textContent =
        startDate + " to " + endDate;

    shiftForm.reset();

    shiftForm.elements["shift_date"].min = startDate;
    shiftForm.elements["shift_date"].max = endDate;

    try {

        await loadSchedule();

    } catch (error) {

        showScheduleMessage(error.message, true);
    }
}

// Retrieve shifts and employee assignments.
export async function loadSchedule() {

    if (startDate === "" || endDate === "") {
        return;
    }

    const result = await apiRequest("getSchedule", "GET", {
        start_date: startDate,
        end_date: endDate
    });

    displayShifts(result.shifts);
    displaySchedule(result.assignments);

    updateDashboard(result.shifts, result.assignments);

    const employees = await getAllEmployees();

    updateAnalytics(
        result.shifts,
        result.assignments,
        employees
    );
}

// Display all shifts for the selected week.
function displayShifts(shifts) {

    shiftTable.textContent = "";

    for (const shift of shifts) {

        const row = document.createElement("tr");

        const values = [
            shift.shift_date,
            shift.role_name,
            shift.start_time.substring(0, 5),
            shift.end_time.substring(0, 5),
            shift.required_employees
        ];

        for (const value of values) {

            const cell = document.createElement("td");
            cell.textContent = value;
            row.appendChild(cell);
        }

        const actions = document.createElement("td");

        const editButton = document.createElement("button");
        editButton.textContent = "Edit";

        editButton.addEventListener("click", function () {
            editShift(shift);
        });

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Delete";

        deleteButton.addEventListener("click", function () {
            deleteShift(shift.id);
        });

        actions.appendChild(editButton);
        actions.appendChild(deleteButton);

        row.appendChild(actions);
        shiftTable.appendChild(row);
    }
}

// Create or update a shift.
async function saveShift(event) {

    event.preventDefault();

    const id = shiftForm.elements["id"].value;

    const data = {
        role_id: shiftForm.elements["role_id"].value,
        shift_date: shiftForm.elements["shift_date"].value,
        start_time: shiftForm.elements["start_time"].value,
        end_time: shiftForm.elements["end_time"].value,
        required_employees:
            shiftForm.elements["required_employees"].value
    };

    try {

        let result;

        if (id === "") {

            result = await apiRequest("createShift", "POST", data);

        } else {

            data.id = id;

            result = await apiRequest("updateShift", "PUT", data);
        }

        shiftForm.reset();

        await loadSchedule();

        showScheduleMessage(
            result.message + " Regenerate the schedule."
        );

    } catch (error) {

        showScheduleMessage(error.message, true);
    }
}

// Populate the form with an existing shift.
function editShift(shift) {

    shiftForm.elements["id"].value = shift.id;

    shiftForm.elements["role_id"].value = shift.role_id;

    shiftForm.elements["shift_date"].value = shift.shift_date;

    shiftForm.elements["start_time"].value =
        shift.start_time.substring(0, 5);

    shiftForm.elements["end_time"].value =
        shift.end_time.substring(0, 5);

    shiftForm.elements["required_employees"].value =
        shift.required_employees;
}

// Delete an existing shift.
async function deleteShift(id) {

    if (!confirm("Delete this shift and its assignments?")) {
        return;
    }

    try {

        const result = await apiRequest("deleteShift", "DELETE", {
            id: id
        });

        shiftForm.reset();

        await loadSchedule();

        showScheduleMessage(result.message);

    } catch (error) {

        showScheduleMessage(error.message, true);
    }
}

// Execute the PHP scheduling algorithm.
async function generateSchedule() {

    if (startDate === "" || endDate === "") {

        showScheduleMessage("Select a week first.", true);
        return;
    }

    if (!confirm("Generate and replace this week's schedule?")) {
        return;
    }

    generateButton.disabled = true;

    try {

        const result = await apiRequest("generateSchedule", "POST", {
            start_date: startDate,
            end_date: endDate
        });

        await loadSchedule();

        showScheduleMessage(
            "Schedule generated. " +
            result.assigned_count + " positions filled, " +
            result.unfilled_positions + " positions unfilled."
        );

    } catch (error) {

        showScheduleMessage(error.message, true);

    } finally {

        generateButton.disabled = false;
    }
}

// Display generated employee assignments.
function displaySchedule(assignments) {

    scheduleTable.textContent = "";

    for (const assignment of assignments) {

        const row = document.createElement("tr");

        const values = [
            assignment.first_name + " " + assignment.last_name,
            assignment.shift_date,
            assignment.role_name,
            assignment.start_time.substring(0, 5),
            assignment.end_time.substring(0, 5)
        ];

        for (const value of values) {

            const cell = document.createElement("td");
            cell.textContent = value;
            row.appendChild(cell);
        }

        scheduleTable.appendChild(row);
    }
}

// Update the dashboard statistics.
function updateDashboard(shifts, assignments) {

    let required = 0;
    let filled = 0;

    for (const shift of shifts) {

        const needed = Number(shift.required_employees);

        required += needed;

        let assigned = 0;

        for (const assignment of assignments) {

            if (assignment.shift_id == shift.id) {
                assigned++;
            }
        }

        filled += Math.min(needed, assigned);
    }

    document.getElementById("totalRequired").textContent = required;

    document.getElementById("totalAssigned").textContent = filled;

    document.getElementById("totalUnfilled").textContent =
        required - filled;
}

function showScheduleMessage(message, isError = false) {

    const output = document.getElementById("message");

    output.textContent = message;

    if (isError) {
        output.className = "error";
    } else {
        output.className = "success";
    }
}

// Clear scheduling information on logout.
export function clearSchedule() {

    weekForm.reset();
    shiftForm.reset();

    startDate = "";
    endDate = "";

    shiftTable.textContent = "";
    scheduleTable.textContent = "";

    document.getElementById("weekRange").textContent = "";

    updateDashboard([], []);

    clearAnalytics();
}

weekForm.addEventListener("submit", loadWeek);

shiftForm.addEventListener("submit", saveShift);

shiftForm.addEventListener("reset", function () {
    shiftForm.elements["id"].value = "";
});

generateButton.addEventListener("click", generateSchedule);
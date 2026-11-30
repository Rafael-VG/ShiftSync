import { loadEmployeeRoles } from "./roles.js";
import { apiRequest } from "./api.js";
import {
    loadAvailability,
    resetAvailabilityForm
} from "./availability.js";

const employeeForm = document.getElementById("employeeForm");
const searchForm = document.getElementById("searchForm");
const employeeTable = document.getElementById("employeeTable");

let page = 1;
let search = "";
let minHours = 0;

// Retrieve and display employees.
export async function loadEmployees() {

    const result = await apiRequest("getEmployees", "GET", {
        search: search,
        min_hours: minHours,
        page: page
    });

    employeeTable.textContent = "";

    for (const employee of result.employees) {

        const row = document.createElement("tr");

        const values = [
            employee.first_name + " " + employee.last_name,
            employee.email,
            employee.max_hours,
            employee.preferred_hours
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
            editEmployee(employee);
        });

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Delete";

        deleteButton.addEventListener("click", function () {
            deleteEmployee(employee.id);
        });

        actions.appendChild(editButton);
        actions.appendChild(deleteButton);

        row.appendChild(actions);
        employeeTable.appendChild(row);
    }

    document.getElementById("pageNumber").textContent =
        "Page " + page;

    document.getElementById("previousPage").disabled = page === 1;

    document.getElementById("nextPage").disabled = !result.has_more;
}

// Create or update an employee.
async function saveEmployee(event) {

    event.preventDefault();

    const id = employeeForm.elements["id"].value;

    const data = {
        first_name: employeeForm.elements["first_name"].value,
        last_name: employeeForm.elements["last_name"].value,
        email: employeeForm.elements["email"].value,
        max_hours: employeeForm.elements["max_hours"].value,
        preferred_hours: employeeForm.elements["preferred_hours"].value
    };

    try {

        let result;

        if (id === "") {

            result = await apiRequest("createEmployee", "POST", data);

        } else {

            data.id = id;

            result = await apiRequest("updateEmployee", "PUT", data);
        }

        employeeForm.reset();

        page = 1;

        await loadEmployees();
        await loadEmployeeOptions();
        await loadEmployeeRoles();

        showEmployeeMessage(result.message);

        resetAvailabilityForm();
        await loadAvailability();

    } catch (error) {

        showEmployeeMessage(error.message, true);
    }
}

// Fill the form with existing employee information.
function editEmployee(employee) {

    employeeForm.elements["id"].value = employee.id;
    employeeForm.elements["first_name"].value = employee.first_name;
    employeeForm.elements["last_name"].value = employee.last_name;
    employeeForm.elements["email"].value = employee.email;
    employeeForm.elements["max_hours"].value = employee.max_hours;
    employeeForm.elements["preferred_hours"].value =
        employee.preferred_hours;
}

// Delete an employee.
async function deleteEmployee(id) {

    if (!confirm("Delete this employee?")) {
        return;
    }

    try {

        const result = await apiRequest(
            "deleteEmployee", "DELETE", { id: id }
        );

        employeeForm.reset();

        page = 1;

        await loadEmployees();
        await loadEmployeeOptions();
        await loadEmployeeRoles();

        showEmployeeMessage(result.message);

        resetAvailabilityForm();
        await loadAvailability();

    } catch (error) {

        showEmployeeMessage(error.message, true);
    }
}

// Search and filter employees.
async function searchEmployees(event) {

    event.preventDefault();

    search = searchForm.elements["search"].value;
    minHours = searchForm.elements["min_hours"].value || 0;

    page = 1;

    await refreshEmployeeTable();
}

async function previousPage() {

    if (page > 1) {
        page--;
        await refreshEmployeeTable();
    }
}

async function nextPage() {

    page++;
    await refreshEmployeeTable();
}

async function refreshEmployeeTable() {

    try {
        await loadEmployees();
    } catch (error) {
        showEmployeeMessage(error.message, true);
    }
}

// Retrieve employees across all pages.
export async function getAllEmployees() {

    const employees = [];

    let currentPage = 1;
    let hasMore = true;

    while (hasMore) {

        const result = await apiRequest("getEmployees", "GET", {
            page: currentPage
        });

        for (const employee of result.employees) {
            employees.push(employee);
        }

        hasMore = result.has_more;
        currentPage++;
    }

    return employees;
}

// Populate employee dropdown menus.
export async function loadEmployeeOptions() {

    const employees = await getAllEmployees();

    const selects = [
        document.getElementById("roleEmployeeSelect"),
        document.getElementById("availabilityEmployeeSelect")
    ];

    for (const select of selects) {

        const previousValue = select.value;

        select.textContent = "";

        const placeholder = document.createElement("option");

        placeholder.value = "";
        placeholder.textContent = "Select an employee";

        select.appendChild(placeholder);

        for (const employee of employees) {

            const option = document.createElement("option");

            option.value = employee.id;
            option.textContent =
                employee.first_name + " " + employee.last_name;

            select.appendChild(option);

            if (option.value === previousValue) {
                option.selected = true;
            }
        }
    }
}

function showEmployeeMessage(message, isError = false) {

    const output = document.getElementById("message");

    output.textContent = message;

    if (isError) {
        output.className = "error";
    } else {
        output.className = "success";
    }
}

export function clearEmployees() {

    employeeForm.reset();
    searchForm.reset();

    page = 1;
    search = "";
    minHours = 0;

    employeeTable.textContent = "";

    document.getElementById("roleEmployeeSelect").textContent = "";
    document.getElementById("availabilityEmployeeSelect").textContent = "";
}

employeeForm.addEventListener("submit", saveEmployee);
searchForm.addEventListener("submit", searchEmployees);

employeeForm.addEventListener("reset", function () {
    employeeForm.elements["id"].value = "";
});

document.getElementById("previousPage")
    .addEventListener("click", previousPage);

document.getElementById("nextPage")
    .addEventListener("click", nextPage);
import { apiRequest } from "./api.js";
import { loadRoles, clearRoles } from "./roles.js";
import { clearAvailability } from "./availability.js";

import {
    loadEmployees,
    loadEmployeeOptions,
    clearEmployees
} from "./employees.js";

import {
    initializeSchedule,
    clearSchedule
} from "./schedule.js";


const loginForm = document.getElementById("loginForm");
const registerForm = document.getElementById("registerForm");
const logoutButton = document.getElementById("logoutButton");

const authSection = document.getElementById("authSection");
const managerSection = document.getElementById("managerSection");

// Display success or error messages.
function showMessage(message, isError = false) {

    const output = document.getElementById("message");

    output.textContent = message;

    if (isError) {
        output.className = "error";
    } else {
        output.className = "success";
    }
}

async function showManager() {

    authSection.hidden = true;
    managerSection.hidden = false;
    logoutButton.hidden = false;

    try {

        await loadEmployees();
        await loadEmployeeOptions();
        await loadRoles();
        await initializeSchedule();
    
    } catch (error) {
    
        showMessage(error.message, true);
    }

}

function showAuth() {

    authSection.hidden = false;
    managerSection.hidden = true;
    logoutButton.hidden = true;

    clearEmployees();
    clearRoles();
    clearAvailability();
    clearSchedule();
}

async function register(event) {

    event.preventDefault();

    const data = {
        first_name: registerForm.elements["first_name"].value,
        last_name: registerForm.elements["last_name"].value,
        email: registerForm.elements["email"].value,
        password: registerForm.elements["password"].value
    };

    try {

        const result = await apiRequest("register", "POST", data);

        showMessage(result.message);
        registerForm.reset();

    } catch (error) {

        showMessage(error.message, true);
    }
}

async function login(event) {

    event.preventDefault();

    const data = {
        email: loginForm.elements["email"].value,
        password: loginForm.elements["password"].value
    };

    try {

        const result = await apiRequest("login", "POST", data);

        loginForm.reset();

        showMessage(result.message);
        await showManager();


    } catch (error) {

        showMessage(error.message, true);
    }
}

async function logout() {

    try {

        const result = await apiRequest("logout", "POST");

        showAuth();
        showMessage(result.message);

    } catch (error) {

        showMessage(error.message, true);
    }
}

// Check whether the manager already has an active session.
async function checkSession() {

    try {

        await apiRequest("getSession");

        await showManager();

    } catch (error) {

        showAuth();

        if (error.message !== "Please log in.") {
            showMessage(error.message, true);
        }
    }
}

loginForm.addEventListener("submit", login);
registerForm.addEventListener("submit", register);
logoutButton.addEventListener("click", logout);

checkSession();
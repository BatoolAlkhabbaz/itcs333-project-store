'use strict';

if (!document.getElementById('product-list')) {
    document.removeEventListener('DOMContentLoaded', loadProducts);
}

const registerForm = document.getElementById('register-form');
const loginForm = document.getElementById('login-form');

if (registerForm) {
    registerForm.addEventListener('submit', async function(event) { 
        event.preventDefault();

        hideBanner();

        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        const response = await apiFetch('/api/auth/register', {

        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        
        body: JSON.stringify({
        username: username,
        password: password
    })

});

if (!response) {
    return;
}

const responseBody = await response.json();

if (response.status === 201) {
    window.location.href = 'login.html';
    return;
}

if (responseBody.error === 'USERNAME_TAKEN') {
    showBanner('Username is already taken.');
} 
else if (responseBody.error === 'VALIDATION') {
    showBanner('Please enter a valid username and password.');
} 
else {
    showBanner('Registration failed. Please try again.');
}

    });
}


if (loginForm) {
    loginForm.addEventListener('submit', async function(event) {
        event.preventDefault();
        hideBanner();

        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        const response = await apiFetch('/api/auth/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            
            body: JSON.stringify({
                username: username,
                password: password
            })
        });

        if (!response) {
            return;
        }
        
        const responseBody = await response.json();

        if (response.status === 200) {
            window.location.href = '../index.html';
            return;
        }

        if (responseBody.error === 'INVALID_CREDENTIALS') {
            showBanner('Invalid username or password.');
        } 
        else {
            showBanner('Login failed. Please try again.');
        }

    });
}

const navigation = document.getElementById('nav');

if (navigation) {
    loadCurrentUser();
}

async function loadCurrentUser() {
    const response = await apiFetch('/api/auth/me');

    if (!response) {
        return;
    }

    if (response.status === 200) {
        const currentUser = await response.json();
        showUserNavigation(currentUser);
    } 
    else if (response.status === 401) {
        showGuestNavigation();
    } 
    else {
        showBanner('Unable to check login status.');
    }
}

function showGuestNavigation() {
    navigation.innerHTML = `
        <a href="m1_auth/login.html">Login</a>
        |
        <a href="m1_auth/register.html">Register</a>
    `;
}

function showUserNavigation(currentUser) {
    navigation.innerHTML = '';

    const welcomeMessage = document.createElement('span');
    welcomeMessage.textContent = 'Welcome, ' + currentUser.username;

    const logoutButton = document.createElement('button');
    logoutButton.textContent = 'Logout';
    logoutButton.type = 'button';

    logoutButton.addEventListener('click', logoutUser);

    navigation.appendChild(welcomeMessage);
    navigation.appendChild(logoutButton);
}

async function logoutUser() {
    const response = await apiFetch('/api/auth/logout', {
        method: 'POST'
    });

    if (!response) {
        return;
    }

    if (response.status === 200) {
        showGuestNavigation();
    } 
    else {
        showBanner('Logout failed. Please try again.');
    }
}
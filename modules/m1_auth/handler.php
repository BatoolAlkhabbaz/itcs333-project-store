<?php
declare(strict_types=1);

/**
 * ITCS333 Project starter — m1_auth handler (module under construction).
 * Implement the endpoints in contracts/ for your module.
 * The routing context is in $GLOBALS['__route'] ('area', 'rest', 'uri').
 * Use db() from src/db.php and the helpers in src/http.php.
 */


//stores the path of the required process[/register /log in /log out /me])
$rest = $GLOBALS['__route']['rest'] ?? '';

//stores request type (GET / POST)
$method = http_method();
//DB connection 
$pdo = db();

// TODO: implement your module's endpoints here (see contracts/).

//A. Register
if ($method === 'POST' && $rest === '/register') {

    $requestBody = json_body();

    $username = trim ( (string) ($requestBody['username'] ?? '') ); 
    $password = (string) ($requestBody['password'] ?? '');
    //A4. is Admin ? 
    $isAdmin = !empty($requestBody['is_admin']) ? 1 : 0;

    //A1. Validation
    $validationErrors = [];

    if ($username === '') {
        $validationErrors['username'] = 'required';
        }

    if ($password === '') {
        $validationErrors['password'] = 'required'; 
        }
        
    if (!empty($validationErrors)) {
        send_error(422, 'VALIDATION', [
            'fields' => $validationErrors]);
            }


    //A2. Duplicate username
    $statement = $pdo -> prepare (
    'SELECT id FROM users WHERE username= ?'
    );
    
    $statement -> execute ([$username]);
    
    $existingUser = $statement -> fetch();
    
    if ($existingUser !== false) {
    send_error(409, 'USERNAME_TAKEN');
    }
    
    //A3. hash the password 
    $passwordHash = password_hash ($password, PASSWORD_DEFAULT);

    //A5. insert the new user into the DB 
    $userId = db_insert_and_get_id ($pdo, 'users', [
        'username' => $username,
        'password_hash' => $passwordHash,
        'is_admin' => $isAdmin 
    ]);
    

    send_json(201, [
        'id' => $userId,
        'username' => $username,
        'is_admin' => $isAdmin
        ]);

}

//B. Login 
if ($method === 'POST' && $rest === '/login')  {
    
    $requestBody = json_body();

    $username =  trim((string) ($requestBody['username'] ?? ''));
    $password = (string) ($requestBody['password'] ?? '');

    //B1. search for the user
    $statement = $pdo -> prepare (
        'SELECT id, username, password_hash, is_admin FROM users WHERE username = ?'
        );

    $statement -> execute ([$username]);
    
    $user = $statement -> fetch();

    //B2. authentication and password verfying
    //Authentication failed in 2 cases: 
    // if the user does not exit in DB
    // or if the user exit in DB but the password is incorrect
    if ($user === false || !password_verify($password, $user['password_hash'])) {
        send_error(401, 'INVALID_CREDENTIALS');
    }

    //B3. create the session 
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];

    //successful login response
    send_json(200, [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'is_admin' => (int) $user['is_admin'],
        'token' => session_id()
    ]);

}

//C. Me
if ($method === 'GET' && $rest === '/me') { 
    
    //C1. user is authenticated ?
    if (empty($_SESSION['user_id'])) {
        send_error(401, 'AUTH_REQUIRED');
    }

    //C2. retrieve the authenticated user
    $statement = $pdo -> prepare (
        'SELECT id, username, is_admin FROM users WHERE id = ?'
    );

    $statement -> execute ([$_SESSION['user_id']]);
    $user = $statement -> fetch();

    //C3. user still exist DB ?
    if ($user === false) {
        send_error(401, 'AUTH_REQUIRED');
    }

    send_json(200, [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'is_admin' => (int) $user['is_admin']
    ]);

}

//D. Logout 
if ($method === 'POST' && $rest === '/logout') {
    
    //D1. clear session data
    $_SESSION = [];

    //D2. destroy the session 
    session_destroy();

    //logout response
    send_json(200, [
        'ok' => true
    ]);

}

send_error(404, 'NOT_FOUND');

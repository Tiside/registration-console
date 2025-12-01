<?php


$userJson = file_get_contents("users.json");

$users = json_decode($userJson, true);

$date = date("Y-m-d H:i:s");

$passwordJson = file_get_contents("passwords.json");
$passwords = json_decode($passwordJson, true);

function incrementId(&$users)
{
    if (empty($users)) {
        return 1;
    }
    $lastUser = end($users);
    return $lastUser["id"] + 1;
}

function generateCode()
{
    $codes = fopen("codes.txt", "w");
    $code = [];
    for ($i = 0; $i < 4; $i++) {
        $code[] = rand(0, 9);
    }
    fwrite($codes, implode(" ", $code));
    fclose($codes);
}

function addNewUser(&$users, $id, $login, $mail, $password, $date)
{
    $password = password_hash($password, PASSWORD_DEFAULT);
    $users[] = [
        "id" => $id,
        "nickname" => $login,
        "email" => $mail,
        "password_hash" => $password,
        "date" => $date,
    ];
    file_put_contents("users.json", json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function checkUser(&$users, $mail, $password)
{
    foreach ($users as $user) {
        if ($user["email"] == $mail && password_verify($password, $user["password_hash"])) {
            return $user;
        }
    }
    return false;
}


function generatePassword($lenght, $isNumber = false, $isSpecial = false)
{
    $letters = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
    $numbers = "0123456789";
    $special = "!@#$%^&*()-_=+[]{};:,.<>/?|/'\"`";
    $passwordChars = [];
    $password = [];
    for ($i = 0; $i < $lenght; $i++) {
        $randomLetters = rand(0, strlen($letters) - 1);
        $passwordChars[] = $letters[$randomLetters];
    }

    if ($isNumber) {
        for ($i = 0; $i < $lenght; $i++) {
            $randomNumber = rand(0, strlen($numbers) - 1);
            $passwordChars[] = $numbers[$randomNumber];
        }
    }

    if ($isSpecial) {
        for ($i = 0; $i < $lenght; $i++) {
            $randomSpecial = rand(0, strlen($special) - 1);
            $passwordChars[] = $special[$randomSpecial];
        }
    }

    for ($i = 0; $i < $lenght; $i++) {
        $passwordAll = rand(0, count($passwordChars) - 1);
        $password[] = $passwordChars[$passwordAll];
    }

    return implode("", $password);
}

function saveGeneratedPassword(&$passwords, $id, $password, $date)
{
    $passwords[] = [
        "user_id" => $id,
        "password" => $password,
        "date" => $date,
    ];
    file_put_contents("passwords.json", json_encode($passwords, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function showAllUserPasswords(&$passwords, $id)
{
    foreach ($passwords as $password) {
        if ($password["user_id"] == $id) {
            echo "1." . $password["password"] . "\n";
        }
    }
}


while (true) {
    echo
    "1 - Login     --|
2 - Register  --|
3 - Leave     --|\n";

    $selection = readline("Choose what you want: ");

    if ($selection == 1) {
        while (true) {
            $userMail = readLine("Enter the email address of the user: ");
            $userPassword = readLine("Enter the password of the user: ");
            $loggedUser = checkUser($users, $userMail, $userPassword);
            if ($loggedUser) {
                $currentUserid = $loggedUser["id"];
                echo "You successfully logged in.\n";
                echo "Welcome " . $loggedUser["nickname"] . ".\n";
                while (true) {
                    echo
                    "You can: \n";
                    echo "1 - Generate password \n";
                    echo "2 - Check password strength \n";
                    echo "3 - show all my passwords \n";
                    echo "4 - log out \n";
                    $userSelection = readLine("Choose what you want: ");

                    if ($userSelection == 1) {
                        $userLenght = (int)readLine("Lenght of the password: ");

                        $useNumbers = readline("Do you want use numbers? [y/n] ");
                        $isNumber = strtolower($useNumbers) == "y";

                        $useSpecial = readline("Do you want use special characters? [y/n] ");
                        $isSpecial = strtolower($useSpecial) == "y";

                        $password = generatePassword($userLenght, $isNumber, $isSpecial);

                        echo "your generated password: " . $password . "\n";
                        $savePassword = readLine("Do you want save password? [y/n] \n");
                        if (strtolower($savePassword) == "y") {
                            saveGeneratedPassword($passwords, $currentUserid, $password, $date);
                            echo "your password successfully saved.\n";
                        } else {
                            continue;
                        }
                    }

                    if ($userSelection == 2){
                        echo "choose what password you want check strength \n";
                        showAllUserPasswords($passwords, $currentUserid);

                    }

                    if ($userSelection == 3) {
                        showAllUserPasswords($passwords, $currentUserid);
                    }

                    if ($userSelection == 4) {
                        break;
                    }
                }


                break;
            } else {
                echo "Try again \n";
                continue;
            }
        }

    }

    if ($selection == "2") {
        $registred = false;
        while ($registred === false) {
            $userLogin = readline("Login: ");
            $loginExists = false;
            foreach ($users as $user) {
                if ($userLogin == $user["nickname"]) {
                    $loginExists = true;
                    echo "This login already exists. \n";
                    echo "Try again. \n";
                    break;
                }
            }
            if ($loginExists === false) {
                $userMail = readline("Mail: ");
                $mailExists = false;
                foreach ($users as $user) {
                    if ($userMail == $user["email"]) {
                        $mailExists = true;
                        echo "This mail already exists. \n";
                        echo "Try again. \n";
                        break;
                    }
                }
                if ($mailExists === false) {
                    while (true) {
                        $userPassword = readline("Password: ");
                        $userPasswordRepeat = readline("Repeat Password: ");
                        $samePassword = false;
                        if ($userPassword !== $userPasswordRepeat) {
                            echo "Wrong password. \n";
                        } else {
                            generateCode();
                            echo "Now you need write code from codes.txt. \n ";
                            while (true) {
                                $entercode = readline("Enter each number with a space: ");
                                $code = fopen("codes.txt", "r");
                                $codeFromFile = trim(fgets($code));
                                if ($entercode == $codeFromFile) {
                                    echo "You successfully registered. \n";
                                    fclose($code);
                                    $id = incrementId($users);
                                    addNewUser($users, $id, $userLogin, $userMail, $userPassword, $date);
                                    break;
                                } else {
                                    generateCode();
                                    echo "Wrong code. \n";
                                    echo "Try again with new code.\n";
                                    continue;
                                }
                            }
                            break;
                        }
                    }
                    break;

                }

            }
        }


    }
    if ($selection == "3") {
        break;
    }

}
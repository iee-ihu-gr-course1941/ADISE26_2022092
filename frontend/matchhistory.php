<?php 
    //ini_set('display_errors', 1);
    //error_reporting(E_ALL);
    
    session_start();

    if (empty($_SESSION["auth"])) {
        header("Location: ../");
        exit;
    }
    
    $uid = $_SESSION["uid"] ?? "";
    $token = $_SESSION["token"] ?? "";

    require_once __DIR__ . "/../config.php";

    $ch = require __DIR__ . "/../curlinit.php";

    $users = [];

    curl_setopt_array($ch, [
            CURLOPT_URL => "$apiurl/users",
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "X-Token: $token"
            ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $data = json_decode($response, true);

    if(empty($data)){
        $usersstatus = "Error Fetching Users";
    }elseif(empty($data["users"])){
        $usersstatus = $data["message"];
    }else{
        $usersstatus = $data["message"];
        $users = $data["users"];
    }

    
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Match History</h1>
    <div>
        <a href="home.php">Home</a>
        <a href="play.php">Play</a>
        <a href="matchhistoy.php">Match History</a>
        <a href="about.php">About</a>
    </div>

    <form id="createform" method="POST">
        <input type="hidden" name="color" class="dropdown-value" value="">
        <div>
            <button>Users</button>
            <p id="users"><?= $usersstatus ?></p>

            <div class="dropdown">
                <button type="button" class="dropdownbtn">Color</button>
                <div class="dropdown-content dropdownmenu">
                    <?php foreach($users as $user):?>
                        <p class="dropdown-item" data-id="<?= $users["uid"] ?>"> <?= $users["uid"] ?> </p>
                    <?php endforeach;  ?>
                </div>
            </div>
        </div>
    </form>
    
    <script src="dropdown.js"></script>
</body>
</html>

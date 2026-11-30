<?php 
    //ini_set('display_errors', 1);
    //error_reporting(E_ALL);
    //TODO select a user and get his matchhistory
    //TODO otherwise display entire match history
    
    session_start();

    if (empty($_SESSION["auth"])) {
        header("Location: ../");
        exit;
    }
    
    $uid = $_SESSION["uid"] ?? "";
    $token = $_SESSION["token"] ?? "";

    require_once __DIR__ . "/../config.php";

    $users = [];
    $games = [];

    $usersstatus = "";
    $gamesstatus = "";
    $selecteduid = $_GET["uid"] ?? "";

    $ch = require __DIR__ . "/../curlinit.php";

    curl_setopt_array($ch, [
        CURLOPT_URL => "$apiurl/users",
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "X-Token: $token"
        ]
    ]);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($response, true);

    if($httpcode !== 200){
        $usersstatus = "Error Fetching Users";
    }else{
        $usersstatus = $data["message"];
        if(!empty($data["users"])){
            $users = $data["users"];
        }
    }

    $ch = require __DIR__ . "/../curlinit.php";
    $gamesurl = !empty($selecteduid) ? "$apiurl/matchhistory/" . urlencode($selecteduid) : "$apiurl/matchhistory";
    
    curl_setopt_array($ch, [
            CURLOPT_URL => $gamesurl,
            CURLOPT_HTTPHEADER => [
                "Accept: application/json",
                "X-Token: $token"
            ],
    ]);

    $gamesresponse = curl_exec($ch);
    $gameshttpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    $gamesdata = json_decode($gamesresponse, true);

    if($gameshttpcode !== 200){
        $gamesstatus = "Error Fetching Users";
    }else{
        $gamesstatus = $gamesdata["message"];
        if(!empty($gamesdata["games"])){
            $games = $gamesdata["games"];
        }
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
        <a href="index.php">Home</a>
        <a href="play.php">Play</a>
        <a href="matchhistory.php">Match History</a>
        <a href="about.php">About</a>
    </div>

    <form method="GET">
        <input type="hidden" name="uid" class="dropdown-value" value="<?= $selecteduid ?>">

        <div class ="dropdown-row">
            <div>
                <p id="users"><?= $usersstatus ?></p>
                <div class="dropdown">
                    <button type="button" class="dropdownbtn">Users</button>
                    <button type="submit">Show History</button>
                    <div class="dropdown-content dropdownmenu always-open">
                        <?php $i = 0?>
                        <?php foreach($users as $user):?>
                            <p class="dropdown-item" data-id="<?= $user["uid"] ?>"> 
                                <?= $user["uid"] ?>,
                                Wins: <?= $user["wins"] ?> 
                            </p>
                            <?php $i++ ?>
                        <?php endforeach;  ?>
                    </div>
                </div>
                
                
            </div>
            <div>
                <p id="history"><?= $gamesstatus ?></p>

                <div class="dropdown">
                    <button type="button" class="dropdownbtn">Games</button>
                    <div class="dropdown-content dropdownmenu">
                        <?php foreach($games as $game):?>
                            <p class="dropdown-item"> 
                                Game ID: <?= $game["id"] ?>,
                                Status: <?= $game["status"] ?>,
                                Created At: <?= $game["created_at"] ?>,
                                Red: <?= $game["red"] ?>,
                                Blue: <?= $game["blue"] ?>,
                                Winner: <?= $game["winner"] ?>
                            </p>
                        <?php endforeach;  ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
    
    <script src="dropdown.js"></script>
</body>
</html>

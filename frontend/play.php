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

    $createstatus = "";
    $joinstatus = "";
    $deletestatus = "";

    if($_SERVER["REQUEST_METHOD"] === "POST"){

        $action = $_POST["action"] ?? "";

        if($action  === "create"){
            $color = !empty($_POST["color"]) ? $_POST["color"] : "r";

            curl_setopt_array($ch, [
                CURLOPT_URL => "$apiurl/games",
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    "Content-Type: application/json",
                    "X-Token: $token"
                ],
                CURLOPT_POSTFIELDS => json_encode(["color" => $color]) //TODO CHANGE THIS
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            curl_close($ch);
            
            $data = json_decode($response, true);

            if(empty($data)){
                $createstatus = "Error Creating Game";
            }elseif(empty($data["game"])){
                $createstatus = $data["message"];
            }else{
                header("Location: game.php");
                exit;
            }

        }elseif($action === "join"){
            $gameid = $_POST["gameid"] ?? "";

            if(empty($gameid)){
                $joinstatus = "Please select a game first.";
                curl_close($ch);
            }else{
                curl_setopt_array($ch, [
                    CURLOPT_URL => "$apiurl/games/$gameid",
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => [
                        "Accept: application/json",
                        "Content-Type: application/json",
                        "X-Token: $token",
                        "X-HTTP-Method-Override: PATCH"
                    ]
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $data = json_decode($response, true);

                if(empty($data)){
                    $joinstatus = "Error Joining Game";
                }elseif(empty($data["game"])){
                    $joinstatus = $data["message"];
                }else{
                    header("Location: game.php");
                    exit;
                }
            }
        }elseif($action === "delete"){
            $gameid = $_POST["gameid"] ?? "";

            if(empty($gameid)){
                $deletestatus = "No waiting game to delete";
                curl_close($ch);
            }else{
                curl_setopt_array($ch, [
                    CURLOPT_URL => "$apiurl/games/$gameid",
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => [
                        "Accept: application/json",
                        "Content-Type: application/json",
                        "X-Token: $token",
                        "X-HTTP-Method-Override: DELETE"
                    ]
                ]);

                $response = curl_exec($ch);
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $data = json_decode($response, true);

                if($code === 200){
                    $deletestatus = $data["message"] ?? "Game Deleted Successfully";
                }else{
                    $deletestatus = $data["message"] ?? "Could Not Delete Game";
                }
            }
        }
    }

    $ch = require __DIR__ . "/../curlinit.php";

    $games = [];

    curl_setopt_array($ch, [
            CURLOPT_URL => "$apiurl/games",
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "X-Token: $token"
            ],
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if($response !== false && $httpCode === 200){
        $decoded = json_decode($response, true);    
        if(empty($decoded["games"])){
            $games = [];
        }else{
            $games = $decoded["games"];
        }
    }

    $userWaitingGame = null;
    foreach($games as $g){
        if(is_array($g) && isset($g["id"]) && ($g["red"] === $uid || $g["blue"] === $uid)){
            $userWaitingGame = $g;
            break;
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Play</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Play</h1>
    <div>
        <a href="home.php">Home</a>
        <a href="play.php">Play</a>
        <a href="matchhistory.php">Match History</a>
        <a href="about.php">About</a>
    </div>

    <form id="createform" method="POST">
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="color" class="dropdown-value" value="">
        <div>
            <button>Create Game</button>
            <div class="dropdown">
                <button type="button" class="dropdownbtn">Color</button>
                <div class="dropdown-content dropdownmenu">
                    <p class="dropdown-item" data-id="r">RED</p>
                    <p class="dropdown-item" data-id="b">BLUE</p>
                </div>
            </div>
            <p id = "createstatus"><?= $createstatus ?></p>
        </div>
    </form>

    <form id="joinform" method="POST">
        
        <input type="hidden" name="action" value="join">
        <input type="hidden" name="gameid" class="dropdown-value" value="">

        <button>Join Game</button>
        <p id="joinstatus"><?= $joinstatus ?></p>

        <div class="dropdown">
            <button type="button" class="dropdownbtn">Games</button>
            <?php if(empty($games)): ?>
                <p>No games available</p>
            <?php else: ?>
                <div class="dropdown-content dropdownmenu">
                    <?php foreach($games as $game):?>
                        <?php if(is_array($game) && isset($game["id"])): ?>
                            <?php if($game["red"] !== $uid && $game["blue"] !== $uid): ?>
                                <p class="dropdown-item" data-id="<?= $game["id"] ?>">
                                    Game #<?= (string) $game["id"] ?>
                                    - Status:<?= $game["status"] ?>
                                </p>
                            <?php endif;?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if($userWaitingGame !== null): ?>
        <form id="deleteform" method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="gameid" value="<?= htmlspecialchars((string) $userWaitingGame["id"]) ?>">
            <button>Delete Waiting Game (#<?= htmlspecialchars((string) $userWaitingGame["id"]) ?>)</button>
        </form>
    <?php endif; ?>
    <p id="deletestatus"><?= htmlspecialchars($deletestatus) ?></p>

    <script src="dropdown.js"></script>
</body>
</html>


<?php
    session_start();
    if (empty($_SESSION["auth"])) {
        header("Location: ../");
        exit;
    }

    $uid = $_SESSION["uid"] ?? "";
    $token = $_SESSION["token"] ?? "";
    require_once __DIR__ . "/../config.php";

    $statusmsg = "";
    $game = null;

    if($_SERVER["REQUEST_METHOD"] === "POST"){
        $action = $_POST["action"] ?? "";

        if($action === "move" && !empty($_POST["move"])){

            $ch = require __DIR__ . "/../curlinit.php";

            curl_setopt_array($ch, [
                CURLOPT_URL => "$apiurl/play",
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(["move" => $_POST["move"]]),
                CURLOPT_HTTPHEADER => [
                    "Accept: application/json",
                    "Content-Type: application/json",
                    "X-Token: $token"
                ]
            ]);

            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $data = json_decode($response, true);
            $statusmsg = $data["message"] ?? "Move submitted";

            if(!empty($data["game"])){
                $game = $data["game"];
            }
        }elseif ($action === "forfeit" && !empty($_POST["id"])){
            $gameid = $_POST["id"];

            $ch = require __DIR__ . "/../curlinit.php";

            curl_setopt_array($ch, [
                CURLOPT_URL => "$apiurl/play/$gameid",
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    "Accept: application/json",
                    "X-Token: $token",
                    "X-HTTP-Method-Override: PATCH"
                ]
            ]);

            $response = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($response, true);
            $statusmsg = $data["message"];

            if(!empty($data["game"])){
                $game = $data["game"];
            }
        }
    }

    

    if($game === null){
        $ch = require __DIR__ . "/../curlinit.php";
        $endpoint = !empty($_GET["id"]) ? "$apiurl/games/" . (int)$_GET["id"] : "$apiurl/play";

        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_HTTPHEADER => [
                "Accept: application/json",
                "X-Token: $token" 
            ]
        ]);

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($httpcode === 200) {
            $game = $data["game"] ?? (!empty($data["id"]) ? $data : null);
        }

        if ($game !== null) {
            if ($game["status"] === "finished" && !empty($game["winner"])) {
                $winneruid = ($game["winner"] === "r") ? $game["red"] : $game["blue"];
                $statusmsg = ($winneruid === $uid) ? "You win!" : "You lost!";
            } elseif (empty($statusmsg)) {
                $statusmsg = "Game #{$game['id']} ({$game['status']})";
            }
        } elseif (empty($statusmsg)) {
            $statusmsg = $data["message"] ?? "";
        }
    }

    if (isset($_GET["poll"])) {
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode([
            "status" => $game["status"] ?? "none",
            "board_state" => $game["board_state"] ?? "",
            "message" => $statusmsg
        ]);
        exit;
    }

    if ($game === null) {
        header("Location: play.php");
        exit;
    }

    $boardStateStr = $game["board_state"] ?? "e1/e9 - - r 10/10";
    $parts = explode(" ", trim($boardStateStr));
    [$redPos, $bluePos] = explode("/", $parts[0] ?? "e1/e9");
    $hWalls = ($parts[1] ?? "-") === "-" ? [] : explode(",", $parts[1]);
    $vWalls = ($parts[2] ?? "-") === "-" ? [] : explode(",", $parts[2]);
    $activeColor = $parts[3] ?? "r";
    [$redWalls, $blueWalls] = explode("/", $parts[4] ?? "10/10");

    $turnLabel = "-";

    $isMyTurn = false;
    if ($game && ($game["status"] ?? "") === "playing") {
        $isMyTurn = ($activeColor === "r" && ($game["red"] ?? "") === $uid)
                 || ($activeColor === "b" && ($game["blue"] ?? "") === $uid);
    }
    $shouldPoll = $game && in_array($game["status"] ?? "", ["waiting", "playing"], true) && !$isMyTurn;

    if ($game) {
        $turnPlayer = ($activeColor === "r") ? ($game["red"] ?? "Waiting...") : ($game["blue"] ?? "Waiting...");
        $colorName = ($activeColor === "r") ? "Red" : "Blue";
        $turnLabel = "$colorName ($turnPlayer)";
    }

    $jsState = [
        "redPos" => $redPos,
        "bluePos" => $bluePos,
        "hWalls" => $hWalls,
        "vWalls" => $vWalls
    ];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quoridor Board</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Quoridor</h1>
    <div>
        <a href="index.php">Home</a>
        <a href="play.php">Play</a>
        <a href="matchhistory.php">Match History</a>
        <a href="about.php">About</a>
    </div>

    <div class="board-wrapper">
        <div class="board-coords">
            <div class="row-labels" id="row-labels"></div>
            <div id="board"
                data-id="<?= $game['id'] ?? '' ?>"
                data-red="<?=$redPos ?>"
                data-blue="<?= $bluePos ?>"
                data-hwalls="<?= implode(",", $hWalls) ?>"
                data-vwalls="<?= implode(",", $vWalls) ?>"
                data-state="<?= $boardStateStr ?>"
                data-status="<?= $game['status'] ?? "" ?>"
                data-poll="<?= $shouldPoll ? '1' : '0' ?>">
            </div>
            <div></div>
            <div class="col-labels" id="col-labels"></div>
        </div>

        <div>
            <p id="status"><?= $statusmsg ?></p>
            <p>Turn: <strong id="turn"><?= $turnLabel ?></strong></p>
            <p>Red Walls: <span id="red-walls"><?= $redWalls ?></span> | Blue Walls: <span id="blue-walls"><?= $blueWalls ?></span></p>
            <p>Selected Move: <strong id="selected-move">-</strong></p>
            <button type="button" id="forfeit-btn">Forfeit</button>

            <form method="POST" id="game-form">
                <input type="hidden" name="action" id="action-input" value="move">
                <input type="hidden" name="move" id="move-input">
                <input type="hidden" name="id" value="<?= ($game["id"] ?? 0) ?>">
            </form>
        </div>
    </div>

    <script src="board.js"></script>
    <script src="poll.js"></script>
</body>
</html>
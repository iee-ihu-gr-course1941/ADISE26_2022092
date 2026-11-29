<?php
    session_start();
    if (empty($_SESSION["auth"])) {
        header("Location: ../");
        exit;
    }

    $uid = $_SESSION["uid"] ?? "";
    $token = $_SESSION["token"] ?? "";
    require_once __DIR__ . "/../config.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quoridor Board</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime('style.css') ?>">
</head>
<body>

    <h1>Quoridor</h1>
    <div>
        <a href="home.php">Home</a>
        <a href="play.php">Play</a>
        <a href="matchhistory.php">Match History</a>
        <a href="about.php">About</a>
    </div>

    <div class="board-wrapper">
        <div class="board-coords">
            <div class="row-labels" id="row-labels"></div>
            <div id="board"></div>
            <div></div>
            <div class="col-labels" id="col-labels"></div>
        </div>

        <div>
            <p id="status">Loading game...</p>
            <p>Turn: <strong id="turn">-</strong></p>
            <p>Red Walls: <span id="red-walls">10</span> | Blue Walls: <span id="blue-walls">10</span></p>
            <p>Selected Move: <strong id="selected-move">-</strong></p>
            <button type="button" id="forfeit-btn">Forfeit</button>
        </div>
    </div>

    <script src="board.js?v=<?= filemtime('board.js') ?>"></script>
</body>
</html>
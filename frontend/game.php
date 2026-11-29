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
    <link rel="stylesheet" href="style.css">
  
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
        <div id="board"></div>

        <div>
            <p id="status">Loading game...</p>
            <p>Turn: <strong id="turn">-</strong></p>
            <p>Red Walls: <span id="red-walls">10</span> | Blue Walls: <span id="blue-walls">10</span></p>
            <p>Selected Move: <strong id="selected-move">-</strong></p>
            <button type="button" id="forfeit-btn">Forfeit</button>
        </div>
    </div>

    <script>
        const cols = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'];
        const boardEl = document.getElementById('board');

        // Build 17x17 grid (r = 0..16, c = 0..16)
        for (let r = 0; r < 17; r++) {
            for (let c = 0; c < 17; c++) {
                const div = document.createElement('div');
                const isEvenRow = r % 2 === 0;
                const isEvenCol = c % 2 === 0;

                const colLetter = cols[Math.floor(c / 2)];
                const rowNum = 9 - Math.floor(r / 2);

                if (isEvenRow && isEvenCol) {

                    const coord = `${colLetter}${rowNum}`;
                    div.className = 'cell';
                    div.dataset.coord = coord;
                    div.textContent = coord;
                    div.addEventListener('click', () => sendMove(coord));

                } else if (isEvenRow && !isEvenCol) {

                    div.className = 'groove-v';
                    div.dataset.wall = `${colLetter}${rowNum}v`;
                    div.addEventListener('click', () => sendMove(`${colLetter}${rowNum}v`));

                } else if (!isEvenRow && isEvenCol) {
                    div.className = 'groove-h';
                    div.dataset.wall = `${colLetter}${rowNum}h`;
                    div.addEventListener('click', () => sendMove(`${colLetter}${rowNum}h`));

                } else {

                    div.className = 'groove-x';
                    div.dataset.cross = `${colLetter}${rowNum}`;

                }

                boardEl.appendChild(div);
            }
        }

        function renderBoard(state) {

            document.querySelectorAll('.pawn-r, .pawn-b').forEach(el => el.remove());
            document.querySelectorAll('.wall-placed').forEach(el => el.classList.remove('wall-placed'));

            if (state.redPos) {
                const cell = document.querySelector(`.cell[data-coord="${state.redPos}"]`);
                if (cell) {
                    const pawn = document.createElement('div');
                    pawn.className = 'pawn-r';
                    cell.appendChild(pawn);
                }
            }

            if (state.bluePos) {
                const cell = document.querySelector(`.cell[data-coord="${state.bluePos}"]`);
                if (cell) {
                    const pawn = document.createElement('div');
                    pawn.className = 'pawn-b';
                    cell.appendChild(pawn);
                }
            }

            if (Array.isArray(state.walls)) {
                state.walls.forEach(w => highlightWall(w, true));
            }
        }

        function highlightWall(notation, placed = false) {
            const col = notation[0];
            const row = parseInt(notation[1], 10);
            const dir = notation[2]; // 'v' or 'h'
            const colIdx = cols.indexOf(col);

            if (dir === 'v') {

                const g1 = document.querySelector(`.groove-v[data-wall="${col}${row}v"]`);
                const g2 = document.querySelector(`.groove-v[data-wall="${col}${row - 1}v"]`);
                const cross = document.querySelector(`.groove-x[data-cross="${col}${row}"]`);
                [g1, g2, cross].forEach(el => el && placed && el.classList.add('wall-placed'));

            } else if (dir === 'h') {

                const nextCol = cols[colIdx + 1];
                const g1 = document.querySelector(`.groove-h[data-wall="${col}${row}h"]`);
                const g2 = document.querySelector(`.groove-h[data-wall="${nextCol}${row}h"]`);
                const cross = document.querySelector(`.groove-x[data-cross="${col}${row}"]`);
                [g1, g2, cross].forEach(el => el && placed && el.classList.add('wall-placed'));

            }
        }

        async function sendMove(move) {
            document.getElementById('selected-move').textContent = move;
            console.log('Sending move:', move);
        }

        renderBoard({
            redPos: 'e1',
            bluePos: 'e9',
            walls: ['e2v', 'c4h']
        });
    </script>
</body>
</html>
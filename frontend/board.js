const cols = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'];
const boardEl = document.getElementById('board');
const rowLabelsEl = document.getElementById('row-labels');
const colLabelsEl = document.getElementById('col-labels');

for (let r = 9; r >= 1; r--) {
    const span = document.createElement('span');
    span.textContent = r;
    rowLabelsEl.appendChild(span);
}

cols.forEach(col => {
    const span = document.createElement('span');
    span.textContent = col;
    colLabelsEl.appendChild(span);
});

//9x9 grid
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
            div.addEventListener('click', () => sendMove(coord));
        } else if (isEvenRow && !isEvenCol) {
            const wallCoord = `${colLetter}${rowNum}v`;
            div.className = 'groove-v';
            div.dataset.wall = wallCoord;
            div.addEventListener('click', () => sendMove(wallCoord));
        } else if (!isEvenRow && isEvenCol) {
            const hRowNum = 9 - Math.ceil(r / 2);
            const wallCoord = `${colLetter}${hRowNum}h`;
            div.className = 'groove-h';
            div.dataset.wall = wallCoord;
            div.addEventListener('click', () => sendMove(wallCoord));
        } else {
            const hRowNum = 9 - Math.ceil(r / 2);
            div.className = 'groove-x';
            div.dataset.cross = `${colLetter}${hRowNum}`;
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

    if (Array.isArray(state.hWalls)) {
        state.hWalls.forEach(sq => highlightWall(`${sq}h`, true));
    }

    if (Array.isArray(state.vWalls)) {
        state.vWalls.forEach(sq => highlightWall(`${sq}v`, true));
    }
}

function highlightWall(notation, placed = false) {
    const col = notation[0];
    const row = parseInt(notation[1], 10);
    const dir = notation[2]; // 'v' or 'h'
    const colIdx = cols.indexOf(col);

    if (dir === 'v') {
        const g1 = document.querySelector(`.groove-v[data-wall="${col}${row}v"]`);
        const g2 = document.querySelector(`.groove-v[data-wall="${col}${row + 1}v"]`);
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
    document.getElementById('action-input').value = 'move';
    document.getElementById('move-input').value = move;
    document.getElementById('game-form').submit();
}

const forfeitBtn = document.getElementById('forfeit-btn');
if (forfeitBtn) {
    forfeitBtn.addEventListener('click', () => {
        document.getElementById('action-input').value = 'forfeit';
        document.getElementById('game-form').submit();
    });
}

renderBoard({
    redPos: boardEl.dataset.red || 'e1',
    bluePos: boardEl.dataset.blue || 'e9',
    hWalls: boardEl.dataset.hwalls ? boardEl.dataset.hwalls.split(',') : [],
    vWalls: boardEl.dataset.vwalls ? boardEl.dataset.vwalls.split(',') : []
});
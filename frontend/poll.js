(() => {
    const board = document.getElementById("board");
    if (!board || board.dataset.poll !== "1"){
        return;
    } 

    const gameId = board.dataset.id;
    const currentState = board.dataset.state;
    const currentStatus = board.dataset.status;

    const timer = setInterval(async () => {
        try {
            const res = await fetch(`game.php?poll=1&id=${gameId}`, { cache: "no-store" });
            if (!res.ok) return;
            const data = await res.json();

            if (data.status === "none") {
                clearInterval(timer);
                window.location.href = "play.php";
                return;
            }

            if (data.board_state !== currentState || data.status !== currentStatus) {
                clearInterval(timer);
                window.location.href = `game.php?id=${gameId}`;
            }

        } catch (err) {
            // Retry on next tick
        }
    }, 3000);
})();
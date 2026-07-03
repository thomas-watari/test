document.addEventListener('DOMContentLoaded', function () {
    var boardEl = document.getElementById('board');
    var statusEl = document.getElementById('status-message');
    var resetBtn = document.getElementById('reset-button');
    var size = parseInt(boardEl.dataset.size, 10);

    var STATUS_LABELS = {
        player_win: 'あなたの勝ちです！',
        ai_win: 'コンピュータの勝ちです。',
        draw: '引き分けです。',
        playing: 'あなたの番です（黒番）'
    };

    function renderBoard(board, status) {
        boardEl.dataset.status = status;
        statusEl.textContent = STATUS_LABELS[status] || '';
        statusEl.className = 'status status-' + status;

        var cells = boardEl.children;
        for (var r = 0; r < size; r++) {
            for (var c = 0; c < size; c++) {
                var idx = r * size + c;
                var cell = cells[idx];
                cell.classList.remove('stone-black', 'stone-white');
                var v = board[r][c];
                if (v === 1) {
                    cell.classList.add('stone-black');
                } else if (v === 2) {
                    cell.classList.add('stone-white');
                }
            }
        }
    }

    boardEl.addEventListener('click', function (e) {
        var cell = e.target.closest('.cell');
        if (!cell || boardEl.dataset.status !== 'playing') {
            return;
        }
        if (cell.classList.contains('stone-black') || cell.classList.contains('stone-white')) {
            return;
        }

        var row = parseInt(cell.dataset.row, 10);
        var col = parseInt(cell.dataset.col, 10);

        fetch('move.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ row: row, col: col })
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.ok) {
                    renderBoard(data.board, data.status);
                }
            });
    });

    resetBtn.addEventListener('click', function () {
        fetch('reset.php', { method: 'POST' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.ok) {
                    renderBoard(data.board, data.status);
                }
            });
    });
});

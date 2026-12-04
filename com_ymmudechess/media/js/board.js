'use strict';

(() => {
    const cfg = Joomla.getOptions('com_ymmudechess.board');
    if (!cfg || !cfg.gameId) {
        return;
    }

    const root = cfg.root || '';
    let chess;
    let board;
    let COLOR = null;
    let myColor = cfg.playerColor || null;
    const orientation = cfg.orientation || 'w';
    let pollAfter = 0;
    let loadedMoveCount = -1;
    let moveList = [];
    let polling = false;
    let thinking = false;
    let pollTimer = null;
    let clkW = null, clkB = null, clkBase = 0, clkTurn = 'w', clkOn = false;
    let stockfishWorker = null;
    let sfResolve = null;
    let sfBest = null;

    const statusEl = () => document.getElementById('ymmudechess-status');
    const movesBody = () => document.getElementById('ymmudechess-moves-body');

    function setStatus(text) {
        const el = statusEl();
        if (el) {
            el.textContent = text;
        }
    }

    function fmtClock(ms) {
        ms = Math.max(0, ms);
        const s = Math.floor(ms / 1000);
        const m = Math.floor(s / 60);
        const r = s % 60;
        const base = m + ':' + String(r).padStart(2, '0');

        return ms < 20000 ? base + '.' + Math.floor((ms % 1000) / 100) : base;
    }

    function renderClock() {
        if (!clkOn) {
            return;
        }

        const wrap = document.getElementById('ymmudechess-clocks');

        if (wrap) {
            wrap.classList.add('on');
        }

        const running = cfg.status === 'active';
        const dt = running ? performance.now() - clkBase : 0;
        const ew = document.getElementById('ymm-clock-time-w');
        const eb = document.getElementById('ymm-clock-time-b');

        if (ew) {
            ew.textContent = fmtClock(clkW - (clkTurn === 'w' ? dt : 0));
        }

        if (eb) {
            eb.textContent = fmtClock(clkB - (clkTurn === 'b' ? dt : 0));
        }

        const cw = document.getElementById('ymm-clock-w');
        const cb = document.getElementById('ymm-clock-b');

        if (cw) {
            cw.classList.toggle('active', running && clkTurn === 'w');
        }

        if (cb) {
            cb.classList.toggle('active', running && clkTurn === 'b');
        }
    }

    function fenTurn(fen) {
        const parts = String(fen || '').trim().split(/\s+/);

        return parts[1] === 'b' ? 'b' : 'w';
    }

    function syncClock(d) {
        const t = d && d.clock;

        if (!t || !(t.tc_min > 0)) {
            return;
        }

        clkOn = true;
        clkW = t.white_ms;
        clkB = t.black_ms;
        clkTurn = d.turn === 'b' || d.turn === 'w' ? d.turn : fenTurn(d.current_fen);
        clkBase = performance.now();
        renderClock();
    }

    setInterval(renderClock, 250);

    function endpoint(task, query) {
        let url = root + '?option=com_ymmudechess&task=game.' + task;

        if (task !== 'poll' && task !== 'create' && (!query || query.indexOf('id=') === -1)) {
            url += '&id=' + encodeURIComponent(cfg.gameId);
        }

        if (query) {
            url += query;
        }

        return url;
    }

    async function request(task, options) {
        const opts = options || {};
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
        };

        if (opts.token) {
            headers['X-CSRF-Token'] = cfg.csrfToken;
        }

        if (opts.body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(endpoint(task, opts.query), {
            method: opts.method || 'GET',
            credentials: 'same-origin',
            headers,
            body: opts.body === undefined ? undefined : JSON.stringify(opts.body),
        });

        return response.json();
    }

    function uciFrom(square) {
        if (!square || square.length < 2) {
            return null;
        }

        return square.toLowerCase();
    }

    function legalMove(from, to) {
        if (!chess) {
            return false;
        }

        const fromUci = uciFrom(from);
        const toUci = uciFrom(to);

        if (!fromUci || !toUci) {
            return false;
        }

        try {
            const moves = chess.moves({ square: fromUci, verbose: true });

            return moves.some((m) => m.to === toUci);
        } catch (e) {
            return false;
        }
    }

    function turnFromFen(fen) {
        return (fen || '').split(' ')[1] || 'w';
    }

    function refreshFromFen(fen, animated) {
        if (board && fen) {
            board.setPosition(fen, animated).catch(() => {});
        }

        if (chess && fen) {
            try {
                chess.load(fen);
            } catch (e) {}
        }
    }

    function renderMoves(list) {
        const body = movesBody();
        if (!body) {
            return;
        }

        body.innerHTML = '';
        const rows = [];
        const items = list || [];

        for (let i = 0; i < items.length; i += 2) {
            const number = Math.floor(i / 2) + 1;
            const white = items[i] ? items[i].san : '';
            const black = items[i + 1] ? items[i + 1].san : '';
            rows.push([number, white, black]);
        }

        rows.forEach((row) => {
            const tr = document.createElement('tr');
            const numberTd = document.createElement('td');
            numberTd.textContent = row[0] + '.';
            const whiteTd = document.createElement('td');
            whiteTd.textContent = row[1];
            const blackTd = document.createElement('td');
            blackTd.textContent = row[2];
            tr.append(numberTd, whiteTd, blackTd);
            body.appendChild(tr);
        });
    }

    function canMove() {
        if (!chess || !myColor) {
            return false;
        }

        if (cfg.status !== 'active') {
            return false;
        }

        return turnFromFen(chess.fen()) === myColor && !thinking;
    }

    function updateStatus() {
        if (!chess) {
            return;
        }

        if (cfg.status !== 'active') {
            if (cfg.status === 'finished') {
                setStatus(cfg.texts.gameOver);
            } else if (cfg.status === 'draw') {
                setStatus(cfg.texts.draw);
            } else if (cfg.status === 'waiting') {
                setStatus(cfg.texts.waitingTitle);
            }

            return;
        }

        if (cfg.type === 'bot') {
            setStatus(!thinking ? cfg.texts.yourTurn : cfg.texts.botThinking);

            return;
        }

        setStatus(canMove() ? cfg.texts.yourTurn : cfg.texts.opponentTurn);
    }

    function enableMoveInputIfLegal() {
        if (!board) {
            return;
        }

        window.__dbg = window.__dbg || {};
        window.__dbg.canMove = canMove();
        window.__dbg.myColor = myColor;
        window.__dbg.turn = chess ? turnFromFen(chess.fen()) : null;
        window.__dbg.cfgStatus = cfg.status;
        window.__dbg.boardSet = !!board;
        try {
            if (canMove()) {
                if (!window.__moveInputOn) {
                    board.enableMoveInput(handleMoveInput, myColor === 'w' ? COLOR.white : COLOR.black);
                    window.__moveInputOn = true;
                }
                window.__dbg.enabled = true;
            } else {
                if (window.__moveInputOn) {
                    board.disableMoveInput();
                    window.__moveInputOn = false;
                }
                window.__dbg.enabled = false;
            }
        } catch (e) {
            window.__dbg.err = String(e);
        }

        updateStatus();
    }

    function handleMoveInput(event) {
        (window.__evlog = window.__evlog || []).push('EVT:' + event.type + ':' + (event.squareFrom || event.square || '') + '>' + (event.squareTo || ''));
        if (event.type === 'moveInputStarted' || event.type === 'validateMoveInput' || event.type === 'moveInputCanceled') {
            return true;
        }

        if (event.type !== 'moveInputFinished' || !event.squareFrom || !event.squareTo) {
            return false;
        }

        if (!legalMove(event.squareFrom, event.squareTo)) {
            return false;
        }

        cashMove(event.squareFrom, event.squareTo);

        return true;
    }

    async function fetchMoves() {
        const data = await request('poll', {
            query: '&id=' + encodeURIComponent(cfg.gameId) + '&after=0',
        });

        if (data && data.ok && Array.isArray(data.moves)) {
            if (data.current_fen) {
                cfg.currentFen = data.current_fen;
            }

            moveList = data.moves;
            loadedMoveCount = data.move_count || moveList.length;

            return moveList;
        }

        return [];
    }

    async function cashMove(from, to) {
        if (!canMove()) {
            return;
        }

        const move = chess.move({ from: uciFrom(from), to: uciFrom(to), promotion: 'q' });

        if (!move) {
            setStatus(cfg.texts.invalidMove);

            return;
        }

        let uci = move.from + move.to;

        if (move.promotion) {
            uci += move.promotion;
        }

        board.disableMoveInput();
        const response = await request('move', {
            method: 'POST',
            token: true,
            body: { uci, san: move.san },
        }).catch(() => ({ ok: false }));

        if (response && response.ok && response.current_fen) {
            cfg.status = response.status;
            cfg.currentFen = response.current_fen;
            if (response.clock) syncClock(response);
            pollAfter = response.move_count || 0;
            refreshFromFen(response.current_fen, true);
        } else {
            chess.undo();
            setStatus((response && response.error) || cfg.texts.invalidMove);
        }

        enableMoveInputIfLegal();
        schedulePoll(350);
    }

    async function poll() {
        if (polling || thinking) {
            return;
        }

        polling = true;

        try {
            const data = await request('poll', {
                query: '&id=' + encodeURIComponent(cfg.gameId) + '&after=' + pollAfter,
            });

            if (!data || !data.ok) {
                return;
            }

            cfg.status = data.status;
            if (data.clock) syncClock(data);
            cfg.type = data.type;

            if (data.current_fen) {
                cfg.currentFen = data.current_fen;
                refreshFromFen(data.current_fen, true);
            }

            if (Array.isArray(data.moves) && data.moves.length) {
                const last = data.moves[data.moves.length - 1];
                pollAfter = data.move_count || 0;

                if (cfg.type === 'bot' && last && last.player_color === 'b') {
                    sfStop();
                }
            }

            if (Number(data.move_count || 0) !== loadedMoveCount) {
                await fetchMoves();
            }

            renderMoves(moveList);
            enableMoveInputIfLegal();

            if (cfg.type === 'bot' && cfg.status === 'active' && turnFromFen(chess && chess.fen() ? chess.fen() : '') === 'b') {
                runStockfish();
            }

            schedulePoll();
        } catch (e) {
            schedulePoll();
        } finally {
            polling = false;
        }
    }

    function schedulePoll(delay) {
        if (pollTimer) {
            clearTimeout(pollTimer);
        }

        pollTimer = setTimeout(poll, typeof delay === 'number' ? delay : (cfg.pollMs || 2500));
    }

    async function runStockfish() {
        if (thinking || cfg.type !== 'bot' || cfg.status !== 'active') {
            return;
        }

        if (!chess || turnFromFen(chess.fen()) !== 'b') {
            return;
        }

        thinking = true;
        enableMoveInputIfLegal();
        setStatus(cfg.texts.botThinking);

        const fen = chess.fen();
        const bestUci = await getBestMove(fen, cfg.botMovetime || 900);
        thinking = false;

        if (bestUci) {
            const botMove = chess.move({ from: bestUci.slice(0, 2), to: bestUci.slice(2, 4), promotion: bestUci[4] || 'q' });

            if (botMove) {
                const response = await request('move', {
                    method: 'POST',
                    token: true,
                    body: { uci: bestUci, san: botMove.san },
                }).catch(() => ({ ok: false }));

                if (response && response.ok && response.current_fen) {
                    cfg.status = response.status;
                    cfg.currentFen = response.current_fen;
                    pollAfter = response.move_count || 0;
                    refreshFromFen(response.current_fen, true);
                }
            }
        }

        enableMoveInputIfLegal();
        schedulePoll(300);
    }

    function getBestMove(fen, movetime) {
        return new Promise((resolve) => {
            stopWorker();
            stockfishWorker = new Worker('/media/com_ymmudechess/js/stockfish-worker.js');
            sfResolve = resolve;
            sfBest = null;

            stockfishWorker.onmessage = (event) => {
                const msg = event.data || {};

                if (msg.type === 'line') {
                    const line = msg.line || '';

                    if (line.startsWith('bestmove')) {
                        const parts = line.split(/\s+/);
                        sfBest = parts[1] || null;
                        finishSf();
                    }
                }
            };

            stockfishWorker.postMessage({ command: 'uci' });
            stockfishWorker.postMessage({ command: 'position fen ' + fen });
            stockfishWorker.postMessage({ command: 'go movetime ' + movetime });
        });
    }

    function finishSf() {
        const resolve = sfResolve;
        sfResolve = null;
        stopWorker();

        if (resolve) {
            resolve(sfBest);
        }
    }

    function sfStop() {
        stopWorker();
    }

    function stopWorker() {
        if (stockfishWorker) {
            try {
                stockfishWorker.postMessage({ command: 'stop' });
                stockfishWorker.postMessage({ command: 'quit' });
                stockfishWorker.terminate();
            } catch (e) {}

            stockfishWorker = null;
        }
    }

    async function runAction(action) {
        const button = document.querySelector('[data-ymmudaction="' + action + '"]');

        if (button) {
            button.disabled = true;
        }

        try {
            let response;

            if (action === 'join') {
                response = await request('join', { method: 'POST', token: true, body: {} });
            } else {
                response = await request('action', { method: 'POST', token: true, body: { action } });
            }

            if (response && response.ok) {
                if (response.new_game_id) {
                    window.location.href = root + '?option=com_ymmudechess&view=board&id=' + response.new_game_id;

                    return;
                }

                if (action === 'join') {
                    window.location.reload();

                    return;
                }

                cfg.status = response.status;
                updateStatus();
                window.location.reload();
            } else if (response && response.error) {
                setStatus(response.error);
            }
        } catch (e) {
            setStatus(e && e.message ? e.message : cfg.texts.invalidMove);
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest ? event.target.closest('[data-ymmudaction]') : null;

        if (!button) {
            return;
        }

        event.preventDefault();
        const action = button.getAttribute('data-ymmudaction');
        const statuses = (button.getAttribute('data-statuses') || '').split(/\s+/).filter(Boolean);

        if (statuses.length && !statuses.includes(cfg.status || '')) {
            return;
        }

        runAction(action);
    });

    // ---------------- match chat (independent of board polling) ----------------
    let chatAfter = 0;
    let chatTimer = null;
    let chatBusy = false;
    let chatFirst = true;
    let chatCanPost = false;

    function chatEl(id) {
        return document.getElementById(id);
    }

    function chatNotice(text) {
        const el = chatEl('ymm-chat-notice');

        if (!el) {
            return;
        }

        el.textContent = text || '';
        el.style.display = text ? 'block' : 'none';
    }

    function chatSetEnabled(on) {
        const input = chatEl('ymm-chat-input');
        const send = chatEl('ymm-chat-send');

        if (input) {
            input.disabled = !on;
        }

        if (send) {
            send.disabled = !on;
        }
    }

    function chatTime(sql) {
        if (!sql) {
            return '';
        }

        const d = new Date(String(sql).replace(' ', 'T') + 'Z');

        if (isNaN(d.getTime())) {
            return '';
        }

        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function chatLine(m) {
        const row = document.createElement('div');
        row.className = 'ymm-chat-msg' + (m.mine ? ' mine' : '')
            + (m.color === 'w' ? ' white' : (m.color === 'b' ? ' black' : ''));

        const meta = document.createElement('div');
        meta.className = 'ymm-chat-meta';

        const who = document.createElement('span');
        who.className = 'ymm-chat-who';
        who.textContent = m.handle || 'Guest';

        const when = document.createElement('span');
        when.className = 'ymm-chat-when';
        when.textContent = chatTime(m.created);

        meta.appendChild(who);
        meta.appendChild(when);

        const body = document.createElement('div');
        body.className = 'ymm-chat-text';
        body.textContent = m.message;

        row.appendChild(meta);
        row.appendChild(body);

        return row;
    }

    function chatSchedule(delay) {
        if (chatTimer) {
            clearTimeout(chatTimer);
        }

        chatTimer = setTimeout(chatFetch, typeof delay === 'number' ? delay : (cfg.chatPollMs || 3000));
    }

    async function chatFetch() {
        const log = chatEl('ymm-chat-log');

        if (!log || chatBusy) {
            return;
        }

        chatBusy = true;

        try {
            const data = await request('chat', {
                query: '&id=' + encodeURIComponent(cfg.gameId) + '&after=' + chatAfter,
            });

            if (data && data.ok) {
                chatCanPost = !!data.can_post;
                chatSetEnabled(chatCanPost);
                chatNotice(data.notice || '');

                const list = Array.isArray(data.messages) ? data.messages : [];

                if (list.length) {
                    const empty = log.querySelector('.ymm-chat-empty');

                    if (empty) {
                        empty.remove();
                    }

                    const atBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 60;
                    list.forEach(function (m) { log.appendChild(chatLine(m)); });

                    if (chatFirst || atBottom) {
                        log.scrollTop = log.scrollHeight;
                    }
                } else if (chatFirst) {
                    const empty = document.createElement('div');
                    empty.className = 'ymm-chat-empty';
                    empty.textContent = log.dataset.empty || '';
                    log.appendChild(empty);
                }

                chatAfter = Math.max(chatAfter, Number(data.last_id || 0));
                chatFirst = false;
            }
        } catch (e) {
            // transient network failure: keep polling, never kill the chat
        } finally {
            chatBusy = false;
            chatSchedule();
        }
    }

    async function chatSend(event) {
        event.preventDefault();

        const input = chatEl('ymm-chat-input');
        const send = chatEl('ymm-chat-send');
        const log = chatEl('ymm-chat-log');

        if (!input || !chatCanPost) {
            return;
        }

        const text = input.value.trim();

        if (!text) {
            input.focus();

            return;
        }

        if (send) {
            send.disabled = true;
        }

        try {
            const res = await request('chatsend', { method: 'POST', token: true, body: { message: text } });

            if (res && res.ok) {
                input.value = '';
                chatNotice('');
                chatSchedule(150);
            } else {
                chatNotice((res && res.error) || (log && log.dataset.failed) || 'Could not send message.');
            }
        } catch (e) {
            chatNotice((log && log.dataset.failed) || 'Could not send message.');
        } finally {
            if (send) {
                send.disabled = !chatCanPost;
            }

            input.focus();
        }
    }

    function initChat() {
        if (!chatEl('ymm-chat-log')) {
            return;
        }

        const form = chatEl('ymm-chat-form');

        if (form) {
            form.addEventListener('submit', chatSend);
        }

        chatSetEnabled(false);
        chatFetch();
    }

    async function init() {
        const ChessModule = await import('/media/com_ymmudechess/vendor/cm-chessboard/src/Chessboard.js');
        const ChessJsModule = await import('/media/com_ymmudechess/vendor/chess.js/chess.js');

        COLOR = ChessModule.COLOR;
        const Chess = ChessJsModule.Chess;

        chess = new Chess(cfg.currentFen || cfg.initialFen || ChessModule.FEN.start);
        window.__moveInputOn = false;
        board = new ChessModule.Chessboard(document.getElementById('ymmudechess-board'), {
            position: chess.fen(),
            orientation: orientation === 'b' ? COLOR.black : COLOR.white,
            responsive: true,
            assetsUrl: '/media/com_ymmudechess/vendor/cm-chessboard/assets/',
            style: {
                borderType: null,
                pieces: {
                    type: 'svgSprite',
                    file: 'pieces/standard.svg',
                    tileSize: 40,
                },
            },
        });

        refreshFromFen(chess.fen(), false);
        await fetchMoves();
        renderMoves(moveList);
        updateStatus();
        enableMoveInputIfLegal();

        if (cfg.type === 'bot' && cfg.status === 'active' && turnFromFen(chess.fen()) === 'b') {
            runStockfish();
        }

        schedulePoll();
    }

    function boot() {
        initChat();
        init();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();

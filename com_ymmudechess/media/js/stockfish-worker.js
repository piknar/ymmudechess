'use strict';

let engine = null;
let linesBuffer = '';
let pending = [];

function ready() {
    if (!engine) {
        engine = new Worker(self.engineUrl || '/media/com_ymmudechess/vendor/stockfish/stockfish-19-lite-single.js');
        engine.onmessage = (event) => {
            if (event.data && event.data.progressPort) {
                const port = event.data.progressPort;
                if (port && typeof port.postMessage === 'function') {
                    port.onmessage = ({ data }) => {
                        if (data && typeof data === 'object') {
                            self.postMessage({ type: 'progress', data });
                        }
                    };
                }
                return;
            }
            self.postMessage({ type: 'line', line: String(event.data) });
        };
    }
    return engine;
}

function send(command) {
    const worker = ready();
    worker.postMessage(command);
}

self.onmessage = (event) => {
    const data = typeof event.data === 'string' ? { command: event.data } : event.data;
    if (!data || !data.command) {
        return;
    }
    send(data.command);
};

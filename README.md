# Ymmude Chess

Joomla 6 extension bundle providing a full-featured on-site chess experience:

- **com_ymmudechess** — component with a cm-chessboard click-to-move board, chess.js rules engine and a Stockfish WASM bot
- **mod_ymmudechess** — site module (default / quickplay / leaderboard layouts)
- **plg_content_ymmudechess** — content shortcode plugin (`{ymmudechess ...}`)

## Installation

Install the bundled package **`pkg_ymmudechess.zip`** via *System → Install → Extensions* in Joomla. All constituent extensions ship inside the package.

## Requirements

- Joomla 6.x
- PHP 8.3+

## Licensing

The bundled **Stockfish** engine (WASM) is licensed under **GPL-3.0**; its license file is retained in the vendor directories together with cm-chessboard and chess.js licenses.

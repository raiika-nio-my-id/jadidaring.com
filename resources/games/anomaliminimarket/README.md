# Anomali Mini Market (game in git)

Single-player horror cashier game in the style of *Papers, Please*: a pure 2D cashier desk (no shop floor, no
walking, no restocking). Five nights, Senin to Jumat Kliwon; each night the manager (Pak Darto) leaves a memo that
announces ONE new detector:

| Night | New detector | Anomalies added |
|---|---|---|
| 1 Senin | KTP check (built-in 3-step tutorial; hook: 3rd customer's status is MENINGGAL) | nama, tgl lahir, JK, status, foto |
| 2 Selasa | glass fridge + floor spotlight | no reflection, floating feet, no shadow, red eyes |
| 3 Rabu | UV torch + EDC (payment desk) | fake/wet money, QRIS ghost, odd price tag, weird item, wrong spoken total |
| 4 Kamis | wall clock + thermometer + Tanya | clock backwards, cold, odd answer |
| 5 Jumat Kliwon | dupa (aroma) + folklore | pocong, kuntilanak, genderuwo, tuyul, glitch photo; boss "Penunggu 03.33" |

Boss (night 5, 03:33): P1 the KTP mutates live (tap a field while it is wrong, 4 hits); P2 five timed sabotages
(lights -> Senter UV, EDC Rp666.666 -> Batal EDC, drawer -> Tutup laci, mimicked face -> TOLAK); P3 timing seal
"TUTUP TOKO" (3 hits). Endings: Subuh Sejati (clean run), Subuh Datang, Toko Disegel, Kasir Baru (lost).

Served at https://jadidaring.com/game/anomaliminimarket inside the site layout; see `docs/games-in-git.md`.

- `src/game.js` pure sim (`window.AM`, node-testable: `tests/js/anomaliminimarket.test.cjs`); `src/render.js` canvas
  art (`window.AR`: scene, seeded modular characters, signature characters, KTP photo, boss seal); `src/app.js` DOM
  glue (`window.AMApp`). All art is code-drawn, no image assets.
- `src/ship/*.js` is the shipped copy of `src/{game,render,app}.js`; regenerate it with `SHIP=squeeze` (or
  `SHIP=terser`) after editing. Shared kit (name gate, hub snippet, base css, kit.js): `resources/games/_jdkit/`.
- Player name: shared name gate (`JDNG_CFG.inputs = #nameInput`), locked to the account name by
  `public/js/account-name.js` (guests = Tamu). No server player data: progress is `localStorage`
  `anomaliminimarket.progress` = `{v:2, unlocked, nights:{n:{best,stars,done}}, ends}`; players with the old v1 keys
  (`anomaliminimarket.unlock` / `.tut`) start with night 2 unlocked. Mute: `anomaliminimarket.mute`.
- Dev/test jump: `AMApp.start(5, { boss: true })` in the console.

## Build

```
SHIP=squeeze node resources/games/anomaliminimarket/build.cjs
node --test tests/js/anomaliminimarket.test.cjs
env -u ADMIN_API_SECRET php vendor/bin/phpunit tests/Feature/GitGamesTest.php
```

Rollback: revert the commit (the v1 2.5D build is in git history).

## v2.1 (no-scroll desk + reveal)
- Desk shows compact cards (KTP / Struk / Uang-EDC); tapping opens `#docModal` with the full doc, where marking works as before (close via ✕, tap outside, or Esc). Gameplay never scrolls (checked headless at 360x740, 740x360, 1280x800).
- `AM.revealOf(c)` builds the "Kamu kelewatan" card from `evidence(c, true)`: each real anomaly with what was wrong + where to look + its mark key (highlighted). Shown (game paused, tap to continue) after a served ghost, a vanished ghost, a rejected human ("Semua normal — orang ini manusia") and catches with unmarked tells. `G.misses` feeds the night-result recap.

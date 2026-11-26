# Pizza Hut — Digital Game

A kiosk-ready, touch-first brand activation game. Players register, choose a pizza, study its toppings, then have a timed round (60 seconds by default, changeable in the admin panel) to tap the right toppings as they fall. Every topping they catch lands on their pizza and stays there. The pizza then goes through a printed-style order receipt and an animated oven bake, and the round ends on a result screen with a leaderboard. An admin panel controls pizzas, ingredients, scoring, timing, brand files, players, leaderboard and vouchers.

**Stack:** Laravel 12 · MySQL 8 · Blade · Tailwind CSS 3 · Alpine.js · GSAP 3 · Vite · Chart.js (admin only). There are no paid libraries, and no React, Vue or jQuery.

> **Branding:** the app ships with **labelled placeholders** wherever the Pizza Hut logo appears. Only official files from Pizza Hut's brand kit may be used. See [Brand asset handover](#brand-asset-handover).

---

## Contents

1. [Requirements](#requirements)
2. [Local setup](#local-setup)
3. [Environment variables](#environment-variables)
4. [Brand asset handover](#brand-asset-handover)
5. [Admin panel](#admin-panel)
6. [Kiosk setup](#kiosk-setup)
7. [Deployment (VPS / cPanel)](#deployment)
8. [How scoring and anti-cheat work](#scoring-and-anti-cheat)
9. [Privacy](#privacy)
10. [Testing and QA](#testing-and-qa)
11. [Project structure](#project-structure)
12. [Troubleshooting](#troubleshooting)

---

## Requirements

| | Version |
|---|---|
| PHP | 8.2 or newer, with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` and `bcmath`/`ctype`/`xml` (standard Laravel set) |
| MySQL | 8.0 or newer (MariaDB 10.6 or newer also works) |
| Composer | 2.x |
| Node.js | 20 or newer (only needed to **build** the front end; the server doesn't need Node) |

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# set DB_DATABASE / DB_USERNAME / DB_PASSWORD and ADMIN_PASSWORD in .env
php artisan migrate --seed
php artisan storage:link
npm install
npm run build          # or `npm run dev` while working on the front end
php artisan serve      # http://127.0.0.1:8000
```

The seeders create:

- **4 pizzas:** Pepperoni Delight, Veggie Supreme, Chicken BBQ and Margherita. These are placeholder names; rename them to real menu items in the admin panel.
- **10 toppings** and **6 "wrong" items**, each with an SVG icon.
- **Default settings**, from `config/game.php`.
- **An admin user**, using `ADMIN_EMAIL` and `ADMIN_PASSWORD` from `.env`.

| URL | What |
|---|---|
| `/` | Kiosk landing / attract screen |
| `/leaderboard` | Public leaderboard (`?screen=1` for a second big screen) |
| `/admin` | Admin panel (log in with the seeded admin) |

## Environment variables

Standard Laravel variables apply. These matter for this app:

| Variable | Default | Notes |
|---|---|---|
| `APP_URL` | — | Must be the public URL; QR codes and asset links use it. |
| `APP_DEBUG` | `true` | **Set to `false` in production.** When `true`, the oven also shows a *Skip* button to everyone. |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | `admin@example.com` / — | Seeded admin account. Choose a strong password, and change it after the first login (Admin → Profile). |
| `GAME_TIMEZONE` | `Asia/Colombo` | Times are stored in UTC. This sets what counts as "today" on the leaderboard and the times shown on receipts and in the admin panel. |
| `SESSION_DRIVER` | `database` | Game ownership is tied to the browser session. |
| `QUEUE_CONNECTION` | `sync` | **No queue worker is needed.** |

There is no scheduler or cron job either.

## Brand asset handover

Copy the official files from Pizza Hut's brand kit into `public/assets/brand/`:

| File | Used for |
|---|---|
| `pizzahut-logo.svg` | Primary logo: receipt, light backgrounds |
| `pizzahut-logo-white.svg` | Header, loading screen, oven plaque, admin sidebar (dark and red backgrounds) |
| `favicon.png` | Browser tab and home-screen icon |
| `key-visual.jpg` | Campaign key visual / share image |
| `og-image.jpg` | Social share image (1200 × 630) |

Alternatively, upload the logo, white logo and key visual from **Admin → Settings → Pizza Hut brand**. Uploads override the files above and take effect immediately.

Every placeholder renders at the logo's real footprint, so the layout doesn't shift when the real file arrives. The logo component sizes by height only and never stretches, recolours, rotates or adds effects to the logo.

**Colours.** `config/brand.php` contains placeholder hex values marked `TODO`. Replace them with the official values from the brand guidelines:

- red
- red-dark
- black
- white
- gold (accent)

All Tailwind `brand-*` colours and CSS variables come from this one file.

**Fonts.** Bangers (display) and Poppins (body) are bundled with the app, so the game works offline and makes no Google Fonts request. Both are SIL OFL licensed. To use Pizza Hut's official typeface instead:

1. Put the `.woff2` files in `public/assets/brand/fonts/`.
2. Register them in `config/brand.php` under `fonts.local_files`.
3. Set `fonts.display` and `fonts.body` to the new family names.

**Sounds.** All game sounds are synthesised in the browser, so no audio files are needed. To use licensed audio, drop files named after each sound into `public/assets/sounds/`, in mp3, ogg or wav. See the README in that folder for the list.

**Pizza photos.** Official menu photos are uploaded per pizza in Admin → Pizzas. Use a square image, ideally with a transparent background. Without a photo, the game draws the pizza itself.

## Admin panel

`/admin`. Only users with `is_admin = 1` can sign in, and public admin sign-up is disabled.

- **Dashboard:**
  - Games, players, average score and top score (today and all time).
  - Plays per hour today and per day for the last 14 days. Each chart also has a table view.
  - Most-played pizzas, voucher stock and the latest games.
- **Players / Game sessions:**
  - Search, date filters (booth timezone), status and pizza filters.
  - **CSV export** that opens in Excel.
  - A session detail page with the server-calculated score, the event log and the pizza as built.
  - "Delete player & data" for deletion requests.
- **Leaderboard:**
  - Remove or restore individual entries.
  - "Reset today's leaderboard" hides today's entries but keeps the records.
- **Pizzas:** name, official photo, active flag, order, and the **recipe** (which toppings, how many of each).
- **Ingredients:** toppings and wrong items, with PNG/WebP icon upload and the sparkle colour.
- **Settings:** every game value, grouped:
  - timing and scoring
  - difficulty and spawning
  - players and kiosk
  - vouchers
  - brand files and links

  Changes apply from the next screen the kiosk loads.
- **Vouchers:**
  - Generate unique codes, or import a list or CSV.
  - See who received each code and mark codes redeemed.
  - Export as CSV.
  - Each player (mobile number) gets at most one voucher.

```bash
php artisan vouchers:generate 500 --prefix=PH   # same as the admin "Generate" form
```

## Kiosk setup

The game is built for a **1920×1080 touch screen**. It also works on phones and tablets.

1. Run a Chromium-based browser (Chrome or Edge) in kiosk mode, pointed at the site:

   ```text
   chrome.exe --kiosk https://game.example.com/ ^
     --autoplay-policy=no-user-gesture-required ^
     --overscroll-history-navigation=0 ^
     --disable-pinch ^
     --noerrdialogs --disable-session-crashed-bubble --disable-infobars ^
     --check-for-update-interval=31536000
   ```

   - `--autoplay-policy=no-user-gesture-required` lets the oven and result sounds play straight away after a page change. Without it, browsers may keep a new page silent until it is tapped.
   - `--overscroll-history-navigation=0` and `--disable-pinch` stop swipe-back and pinch-zoom on touch screens.
   - On Windows, put this shortcut in `shell:startup` and turn on auto-login, so the kiosk recovers after a power cut.

2. **Hardware acceleration must be on**, which is the browser default. The animations are built to run on the GPU.
3. **Idle reset:** after `idle_timeout` seconds (default 60) without a touch, a "Still there?" countdown appears. Then the kiosk clears the player and returns to the start. The landing, prepare, play, oven and leaderboard screens are exempt, because they move on by themselves.
4. There is a **fullscreen button** in the header if you aren't using `--kiosk`. The 🔊 button mutes sounds, and the setting is remembered per device.
5. **Second screen:** open `/leaderboard?screen=1`. It refreshes every 15 s (configurable) and alternates between today and all time.

## Deployment

### VPS (Nginx + PHP-FPM)

```bash
git clone … /var/www/pizza-hut-game && cd /var/www/pizza-hut-game
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://…, DB_*, ADMIN_*
npm ci && npm run build            # or build locally and upload public/build/
php artisan migrate --force --seed
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
```

Point the Nginx `root` at `public/` and use the standard Laravel `try_files $uri $uri/ /index.php?$query_string;` block. Serve the site over **HTTPS**. The app trusts `X-Forwarded-*` headers, so it works behind a load balancer.

**When you update the app:**

1. `git pull`
2. `composer install --no-dev -o`
3. `npm ci && npm run build`
4. `php artisan migrate --force`
5. Re-run the three `*:cache` commands.

### cPanel / shared hosting

1. Upload the project **outside** `public_html`, for example `~/pizza-hut-game`.
2. Point the domain's document root at `~/pizza-hut-game/public`. If the host won't allow that, move the contents of `public/` into `public_html` and update the two paths in `index.php`.
3. Build the front end locally (`npm ci && npm run build`) and upload `public/build/`. Shared hosts usually have no Node.
4. Use cPanel's terminal, or *Setup PHP App* / SSH, to run:
   - `composer install --no-dev -o`
   - `php artisan key:generate`
   - `php artisan migrate --force --seed`
   - `php artisan storage:link`
   - the three cache commands

   If symlinks are disabled, copy `storage/app/public` to `public/storage` instead.
5. Choose PHP 8.2 or newer in *MultiPHP Manager*.

There is **no queue worker or cron job to configure.**

## Scoring and anti-cheat

- **Points:**
  - +10 per correct topping and −5 per wrong item; the score never goes below 0.
  - Combo: 3 correct in a row gives ×2 for 5 s.
  - +50 bonus when every required topping reaches its count.

  All these values can be changed in Settings.
- **The browser never sends a score.** It sends the round's event log (time, item, caught or missed) and the topping positions. The server **recalculates the score** in `app/Services/ScoreCalculator.php`, which mirrors `resources/js/game/scoring.js`.
- The server records `started_at`. A finish is rejected if it arrives more than 2 s early or 10 s late, contains unknown items, has more events than could possibly spawn, or would exceed the maximum possible score.
- Each round can be finished once. The game API is limited to 12 requests per minute per session and IP, uses CSRF protection, and only works for the browser that registered the player.
- Reloading mid-round doesn't restart the round; the player goes back to the start. Topping positions are cleaned up so only toppings that were actually caught are saved.

## Privacy

- Public screens show **first names and masked mobiles only**, for example `071****567`. The QR share page shows the first name, pizza and score, never the mobile number.
- Full player details, including mobile, email and city, appear only in the admin panel and its CSV exports. Treat those exports as personal data.
- "Delete player & data" (Admin → Players → player) removes a player and all of their games.
- Marketing consent is recorded separately from terms consent, and you can filter by it in the admin panel.

## Testing and QA

```bash
php artisan test
```

112 feature and unit tests (610 assertions) run against an in-memory SQLite database. They cover:

- **Registration and play flow:** validation, play limits, ownership, kiosk reset.
- **Server-side scoring and anti-cheat:** timing window, plausibility checks, single finish, a client score being ignored.
- **Receipt, oven and result**, including **exact topping positions carried from the game to the receipt, the oven and the result**.
- **Leaderboard:** best score per player, tied ranks, booth-timezone days, hidden entries.
- **Vouchers:** one per player, sold out, generate and import.
- **Admin:** authorisation on every page, CRUD, uploads, CSV export with formula-injection protection, settings validation, malicious SVG rejection.
- **Branding:** title, header, footer and logo placeholder present on every public screen.

### Performance and Lighthouse

Measured in headless Edge (no GPU) against the production build:

| Page | Lighthouse (mobile / desktop) |
|---|---|
| Register | perf 82 / 97 · a11y 100 · best practices 100 · SEO 100 |
| Leaderboard | perf 87 / 98 · a11y 100 · best practices 100 · SEO 100 |
| Landing | a11y 100 · best practices 100 · SEO 100; performance is lower (about 50 on mobile) because the attract screen runs continuous hero animation by design |

- **Gameplay** on a 412×915 phone viewport with the CPU **throttled 4×** (approximating a mid-range Android) and **no GPU**: **58–60 FPS mid-round** with 16.8 ms 95th-percentile frames. It dipped to about 50 FPS at the 20-second warning.
- **Performance work in this release:**
  - Bundled the fonts, removing render-blocking Google Fonts.
  - Replaced blurred decorative lights with gradients.
  - Kept frosted-glass blur for kiosk-size screens only.
  - Moved pulsing glows and the orbiting hero toppings to GPU-friendly transform and opacity animation.
  - Removed per-frame filters from moving sprites.
  - Paused background animation during a round.
  - Put animated oven flames on their own small layers.
- **Verify on the actual kiosk PC and a real mid-range Android phone before launch.** Open `/play` after registering, then use DevTools → Performance with the frame-rate meter.

**Reduced motion:** with the OS "reduce motion" setting on, the page transitions are skipped, decorative animation stops, the oven becomes a short fade, and the score and stars appear without animating. Gameplay itself still works normally. This was checked end to end.

## Project structure

```text
app/
  Http/Controllers/        public flow, Api/GameApiController, Admin/*
  Http/Middleware/         EnsureGameSessionOwner, EnsureUserIsAdmin, SecurityHeaders
  Services/                GameSessionService, GameRoundService (start/finish + anti-cheat),
                           ScoreCalculator, ReceiptBuilder, LeaderboardService, VoucherService,
                           SettingsService (DB settings → config/game.php defaults)
  Support/                 Csv, QrCode, Uploads, MobileMask
  View/Components/         GameLayout, PizzaRender (procedural SVG pizza, saved layouts)
config/brand.php           brand name, colours (TODO), asset paths, fonts
config/game.php            every game setting's default, type, group and label
resources/js/
  app.js                   kiosk bundle (Alpine, GSAP, transitions, idle, pages)
  admin.js                 admin bundle (Alpine, Chart.js)
  game/                    Game, Spawner, Item, Pizza, Hud, Audio, Effects, scoring
  oven/                    OvenScene (GSAP timeline), Embers
resources/views/pages/     landing, register, choose, prepare, play, receipt, bake, result,
                           leaderboard, share
resources/views/admin/     admin screens
public/assets/             ingredient SVGs, brand/ (official files go here), sounds/
```

## Troubleshooting

| Symptom | Fix |
|---|---|
| Logo still shows "Pizza Hut logo here" | Add the official files to `public/assets/brand/` (exact names above) or upload them in Settings. If you use cached config/views, clear them with `php artisan view:clear`. |
| Uploaded images or icons don't show | Run `php artisan storage:link`, and check that `APP_URL` matches the real URL. |
| "That round was interrupted" | The page was reloaded mid-round. This is by design (anti-cheat); tap START. |
| Round rejected as too early or late | The server clock or timezone is wrong, or the tab was hidden for a long time. Keep the kiosk clock synced (NTP). |
| No sound on the oven/result screens | Launch the browser with `--autoplay-policy=no-user-gesture-required`, and check the 🔊 toggle. |
| Leaderboard "today" looks off by hours | Set `GAME_TIMEZONE` to the booth's timezone and run `php artisan config:cache`. |
| Settings changes don't appear | The kiosk applies them on the next page load; tap through to a new screen. |

### Not included / next steps

- Official brand colours, logo files and typeface still need to be supplied (see the TODOs in `config/brand.php`).
- The optional Pizza Hut **pizza-box reveal** and the **cheese-stretch** effect in the oven scene were not built. Nor was an admin-uploaded MP4/Lottie override for the oven.
- No Content-Security-Policy header is set, because Alpine.js evaluates inline expressions. The other security headers are set.

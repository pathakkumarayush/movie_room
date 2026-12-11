# Movie Room Application (`room_movie`)

A synchronized virtual Movie Room web application built with **Laravel 13**, **PHP 8.4**, **MySQL (`room_movie`)**, **Laravel Reverb**, **Laravel Echo**, **Bootstrap 5**, and **Vanilla JavaScript**.

## Architecture Highlights

- **Layered Design:** Thin Controllers -> Action Classes (`DB::transaction`) -> Services -> Repository Interfaces (`Contracts/*`) -> Eloquent Repositories -> MySQL.
- **Zero-Trust Participant Identity:** Guests join without mandatory registration via display name and receive an HTTP-only encrypted cookie (`room_participant_{slug}`) backed by a SHA-256 `session_token_hash` in MySQL.
- **Guest + Host Reverb Auth:** `RoomBroadcastAuthController` authorizes both authenticated hosts and cookie-backed guest participants on `presence-room.{slug}`, `private-room.{slug}.host`, and `private-participant.{id}`.
- **Centralized Domain Exceptions:** Custom exceptions (`RoomNotFoundException`, `RoomAlreadyEndedException`, `UnauthorizedRoomActionException`, `ParticipantMutedException`, `ChatDisabledException`, `InvalidPlaybackActionException`) render consistently in `bootstrap/app.php`.

## Local Setup (XAMPP / Windows)

1. Start **MySQL** in XAMPP and ensure databases `room_movie` and `room_movie_test` exist.
2. Verify `.env` uses `DB_DATABASE=room_movie` and `BROADCAST_CONNECTION=reverb`.
3. Install dependencies and run migrations:
   ```powershell
   composer install
   npm install
   php artisan migrate
   npm run build
   ```
4. Start the three development processes in separate terminals:
   ```powershell
   php artisan serve
   php artisan reverb:start
   npm run dev
   ```
5. Run the automated PHPUnit test suite:
   ```powershell
   php artisan test
   ```

## Vanilla JavaScript Module Guide (`resources/js/modules/`)

- **`api.js`**: Fetch API wrapper that automatically attaches `X-CSRF-TOKEN`, sends cookies (`credentials: 'same-origin'`), and converts backend `DomainException` payloads into structured JS errors.
- **`websocket.js`**: Connects Laravel Echo to Laravel Reverb, binds presence/private channels, and monitors Pusher `state_change` events to trigger server state reconciliation upon reconnect.
- **`playback.js`**:
  - **Loop Prevention (`isApplyingRemoteState`)**: Temporarily suppresses host DOM `play`/`pause`/`seeked` handlers while applying incoming WebSocket updates so programmatic changes do not trigger feedback loops.
  - **Drift & Late-Join Sync**: Computes expected playback position using `current_time_seconds + ((Date.now() - server_timestamp_ms) / 1000) * playback_rate` and seeks only when drift exceeds `1.5` seconds.
  - **Monotonic Version Guard**: Discards any `PlaybackUpdated` event whose `version <= lastVersion` to ignore stale/out-of-order WebSocket frames.
  - **Autoplay Policy Fallback**: Catches browser `NotAllowedError` when starting playback for a viewer without a prior click, switches `<video>` to `muted = true` to keep sync, and displays a "Click to Unmute Audio" button.
- **`chat.js`**: Renders messages strictly via `document.createElement` and `textContent` (never `innerHTML` with user text) to guarantee XSS immunity, and enforces UI state on `MessageDeleted`, `ParticipantMuted`, and `ChatStatusUpdated`.
- **`participant.js`**: Drives the guest join/request-access screen, subscribes waiting guests to `private-participant.{id}` for instant auto-entry when approved, and renders the live host moderation list.
- **`room.js`**: Coordinates room initialization, invite link copying, host settings toggles, leave flow, and full UI lockdown on `RoomEnded`.

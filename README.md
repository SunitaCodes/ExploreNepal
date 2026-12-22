# ExploreNepal

A Nepal tourism website built as a **sixth‑semester academic project**. It is a
complete, working PHP application that runs on **XAMPP** (Apache + MySQL/MariaDB)
and opens in a browser at:

```
http://localhost/explorenepal/
```

There is **no Node.js, npm, React, Vite or separate build step**. The finished
application is plain **PHP 8 + HTML + CSS + vanilla JavaScript + MySQL/MariaDB**,
exactly like a classic XAMPP project.

---

## 1. Features

### Public site
- **Home page** with a Nepal travel hero, destination search box, popular
  destination cards, average rating / review counts and links to details.
- **Destinations listing** (`?page=destinations`) with keyword search, category
  and region filters, budget & difficulty filters, sorting and pagination.
- **Destination detail** pages with photo, description, location, activities,
  best season, suggested duration, budget, difficulty, rating summary, review
  list, similar destinations and an embedded OpenStreetMap location map.
- **About** page explaining the project and the recommendation technique.
- **Route planner** (`?page=routes`) – choose a start, a destination and any
  number of stops and get an ordered route summary with estimated distance,
  travel time and cost.
- **Login** and **Register** pages.

### Signed‑in users
- **Dashboard** with a travel‑preference form (interests, budget, trip duration,
  activities) and immediately refreshed personalised recommendations.
- **Personalised recommendations** page using the hybrid engine (see §6).
- **Favourite** destinations (toggle on any destination page).
- **Add / edit / delete their own reviews and star ratings** on destinations.

### Admin
- **Protected admin dashboard** for managing users, destinations, reviews and
  saved routes.
- Add, edit and delete destinations.
- Moderate reviews (publish / mark pending / delete).
- Change user roles and status, delete users.
- Admin access is enforced **server‑side** in `AdminController::guard()`, not by
  merely hiding links.

### Security
- Passwords hashed with **`password_hash()`** and verified with
  **`password_verify()`** – plaintext passwords are never stored.
- Secure PHP sessions (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id()` on
  login) and logout.
- All database access through **PDO prepared statements** (emulation disabled).
- **CSRF tokens** on every state‑changing form.
- Output escaped with `e()` (`htmlspecialchars`) to prevent XSS.
- Server‑side input validation via a `Validator` class.
- Friendly 404 / 500 pages and empty / loading states.

---

## 2. Quick start (XAMPP on Windows)

> Assume XAMPP is installed (default path `C:\xampp`).

### Step 1 — Copy the project into `htdocs`
Copy the whole `explorenepal` folder into XAMPP's web root so the path becomes:

```
C:\xampp\htdocs\explorenepal
```

The folder must contain `index.php` directly (i.e.
`C:\xampp\htdocs\explorenepal\index.php`).

### Step 2 — Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** next to **Apache** and
**MySQL**. Both indicators should turn green.

### Step 3 — Create and import the database
1. Open **phpMyAdmin** at <http://localhost/phpmyadmin>.
2. Click **New** (left sidebar) and create a database named **`explorenepal`**
   with collation `utf8mb4_unicode_ci`.
   *(You can skip this step — the SQL file creates the database itself.)*
3. Select the database, open the **Import** tab, choose
   `database/explorenepal.sql` from the project and click **Go**.

The SQL file creates the database (if missing), all seven tables and inserts
realistic sample data (15 destinations, 5 demo users, favourites, reviews,
interactions and two saved routes).

### Step 4 — Configure the database connection (only if needed)
Copy the template:

```powershell
cd C:\xampp\htdocs\explorenepal
copy .env.example .env
```

Then edit `.env` if your MySQL user/password differ from the XAMPP defaults:

```ini
APP_URL=http://localhost/explorenepal
APP_DEBUG=true
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=explorenepal
DB_USER=root
DB_PASS=
```

> The defaults already match a fresh XAMPP install (`root` with an empty
> password), so the site runs **even if you do not create a `.env` file** — see
> [app/config/config.php](app/config/config.php).

### Step 5 — Open the site
Browse to:

```
http://localhost/explorenepal/
```

The home page loads and all navigation, search, filtering, login, reviews,
recommendations, routes and admin features work. No `npm`, no build step, no
extra server.

---

## 3. Demo accounts

These accounts are **actually created by `database/explorenepal.sql`**. Passwords
are shown here only because this is a local academic demo — change them for any
real use.

| Role  | Name                | Email                     | Username | Password    |
|-------|---------------------|---------------------------|----------|-------------|
| Admin | ExploreNepal Admin  | `admin@explorenepal.test` | `admin`  | `Admin@123` |
| User  | Ram Bahadur Thapa   | `ram@example.com`         | `ram`    | `User@123`  |
| User  | Sita Sharma         | `sita@example.com`        | `sita`   | `User@123`  |
| User  | Bikas Gurung        | `bikas@example.com`       | `bikas`  | `User@123`  |
| User  | Gita Adhikari       | `gita@example.com`        | `gita`   | `User@123`  |

Login accepts **either the email or the username**. The admin account can open
`http://localhost/explorenepal/index.php?page=admin`.

The seeded users already have favourites, reviews and interactions, so the
collaborative part of the recommender has data to work with out of the box.

---

## 4. Folder structure

```
explorenepal/
├── index.php                 # single front controller / entry point
├── .env.example              # config template (no real secrets)
├── README.md
├── app/
│   ├── bootstrap.php         # bootstrapping: config, autoload, session
│   ├── helpers.php           # e(), url(), page_url(), asset(), stars() …
│   ├── config/
│   │   └── config.php        # app + DB + recommendation weights
│   ├── classes/              # OOP layer
│   │   ├── Database.php      # PDO singleton wrapper
│   │   ├── Model.php         # abstract base model
│   │   ├── User.php
│   │   ├── Destination.php
│   │   ├── Preference.php
│   │   ├── Favorite.php
│   │   ├── Review.php
│   │   ├── Route.php         # route planning + Haversine distance
│   │   ├── Interaction.php   # view / favourite / review / rating signals
│   │   ├── Recommendation.php# hybrid recommendation engine (see §6)
│   │   ├── Auth.php          # login / permissions
│   │   ├── Session.php
│   │   ├── Csrf.php
│   │   ├── Flash.php
│   │   ├── Validator.php
│   │   ├── View.php          # template renderer
│   │   ├── Router.php        # ?page=… router
│   │   └── Controller.php    # base controller
│   ├── controllers/          # thin controllers (Home, Auth, Destination,
│   │                         # Review, Recommendation, Route, Dashboard, Admin)
│   └── views/                # page templates
│       ├── layout/           # header.php, footer.php
│       ├── partials/         # destination-card, reviews, pagination, admin-nav
│       ├── auth/, destinations/, admin/, errors/
│       └── home.php, about.php, dashboard.php, recommendations.php, routes.php
├── database/
│   └── explorenepal.sql      # schema + seed data (import this file)
└── public/
    └── assets/
        ├── css/style.css     # blue-and-white responsive theme
        └── js/main.js        # nav toggle, flash dismiss, confirm dialogs …
```

---

## 5. Object‑oriented structure

- **`Database`** — a singleton wrapper around **PDO**. It exposes `query()`,
  `fetch()`, `fetchAll()`, `fetchColumn()`, `insert()`, `execute()` and
  transaction helpers. Every model receives this same connection, so the whole
  app shares one PDO instance with `ATTR_EMULATE_PREPARES => false`.
- **`Model`** — abstract base class holding the shared `Database` instance and
  providing `find()` / `count()`; each concrete model implements `table()`.
- **Models** (`User`, `Destination`, `Preference`, `Favorite`, `Review`, `Route`,
  `Interaction`) each own one domain entity and contain **all** the SQL for it
  using prepared statements.
- **`Auth`** — session‑backed authentication and authorisation (`check()`,
  `login()`, `logout()`, `requireLogin()`, `requireAdmin()`).
- **`Recommendation`** — the recommender, kept completely separate from the
  presentation layer; it consumes the models and returns ranked results with
  scores and explanations.
- **Controllers** extend `Controller` and stay thin: read input, call models,
  pass data to a view. `Controller::view()` shares the current user, admin flag,
  active page and flash messages with every template.
- **`Router`** maps `?page=…` to a controller method, so the app works from any
  sub‑folder of `htdocs` **without mod_rewrite** (no `.htaccess` required).

Bootstrap flow: `index.php` → `app/bootstrap.php` (loads config, registers an
autoloader for `app/classes` and `app/controllers`, starts the secure session,
loads helpers) → routes are registered → `Router::dispatch()` runs the matched
controller.

---

## 6. Hybrid recommendation algorithm

Implemented entirely in [app/classes/Recommendation.php](app/classes/Recommendation.php).
The final, normalised score is a weighted blend:

```
hybrid = w_content · contentScore  +  w_collab · collabScore
```

The weights live in `.env` / `app/config/config.php`:

```ini
REC_CONTENT_WEIGHT=0.6
REC_COLLAB_WEIGHT=0.4
```

When one signal is unavailable (e.g. a brand‑new user has no ratings) the engine
re‑normalises the remaining weight so the score stays in `[0, 1]`.

### a) Content‑based filtering
The user's saved preferences (interests, activities, budget, trip duration) are
compared to each destination's attributes. Six features are combined with fixed
weights:

| Feature          | Weight | How it is compared                                    |
|------------------|--------|-------------------------------------------------------|
| Category match   | 0.30   | destination category ∈ user interests                 |
| Activity match   | 0.25   | Jaccard similarity of the two activity sets           |
| Region match     | 0.15   | destination region ∈ user interests                   |
| Budget match     | 0.15   | 1.0 exact · 0.5 neighbouring level · 0 otherwise      |
| Duration match   | 0.10   | `1 − normalised difference` in trip length            |
| Difficulty match | 0.05   | `1 − normalised difference` in difficulty rank        |

The result is the **content score**, a value in `[0, 1]`.

### b) Collaborative filtering (user‑based)
A **user × destination** matrix is built from explicit ratings plus implicit
interactions (view = 1, favourite = 3, review = 4, rating = 5 — see
`Interaction::WEIGHTS`). For every other user the **cosine similarity** of the
shared rating vectors is computed:

```
             dot(a, b)
sim(a,b) = ─────────────────
           ‖a‖ · ‖b‖
```

The top neighbours are used to predict a score for the target user (mean‑centred
weighted average):

```
              Σ sim(u,n) · (score(n,i) − mean(n))
pred(u,i) =  ──────────────────────────────────────  +  mean(u)
                       Σ | sim(u,n) |
```

The prediction is min‑max normalised into `[0, 1]` to become the **collaborative
score**.

### c) Combination, fallback and explanations
- **Combination** — content and collaborative scores are blended with the
  configurable weights above.
- **Fallback** — a user with no preferences and no interactions (a brand‑new
  account) receives a pure content‑based / popularity ranking, so the page is
  never empty.
- **Explanations** — each recommendation carries a short, human‑readable reason
  (e.g. “Matches your interest in trekking · popular with travellers like you”)
  plus the normalised `0–100` score shown on the card.

---

## 7. Route planner notes

The route planner orders your start point, stops and destination, then estimates
distance with the **Haversine** formula between the known places in
`Route::PLACES`. A road factor of **1.28** and an average speed of **35 km/h**
give the road distance and travel time; a rough per‑km cost is also shown.

> **These are offline estimates, not live navigation data.** No external routing
> API key is required and the interface does not claim the result is live.
> The page clearly labels the output as an estimate.

---

## 8. Database schema (7 tables)

| Table         | Purpose                                                          |
|---------------|------------------------------------------------------------------|
| `users`       | accounts, role (`user`/`admin`), status                          |
| `destinations`| Nepal destinations with category, region, budget, difficulty …   |
| `preferences` | per‑user travel preferences (interests, budget, duration, acts)  |
| `favorites`   | user ↔ destination favourites                                    |
| `reviews`     | star rating + comment, with moderation `status`                  |
| `routes`      | saved routes (start, destination, stops as JSON, distances)      |
| `interactions`| implicit signals (view / favourite / review / rating + weight)   |

All foreign keys use `ON DELETE CASCADE`; tables are InnoDB with `utf8mb4`.

Seeded destinations include **Pokhara, Mustang, Chitwan, Lumbini, Kathmandu,
Everest Base Camp, Bhaktapur, Rara Lake, Nagarkot, Ghandruk, Bandipur, Annapurna
Base Camp, Janakpur, Ilam and Manaslu Circuit**.

---

## 9. Troubleshooting

| Problem | Fix |
|---|---|
| “Database connection failed” | Make sure **MySQL** is running in XAMPP and that `DB_NAME`, `DB_USER`, `DB_PASS` in `.env` match your setup. |
| “Access denied for user 'root'” | Set `DB_PASS` in `.env` to your MySQL root password (often empty on XAMPP). |
| Blank page / PHP errors | Set `APP_DEBUG=true` in `.env` to see detailed messages, or check `C:\xampp\apache\logs\error.log`. |
| Styles missing | Confirm `public/assets/css/style.css` exists and open the site via `http://localhost/explorenepal/` (not by opening the file directly). |
| Port 80 in use | Change Apache's port in XAMPP and use `http://localhost:8080/explorenepal/` (update `APP_URL` in `.env`). |
| 404 on every link | Make sure the folder is `C:\xampp\htdocs\explorenepal` with `index.php` directly inside it. |

---

## 10. Requirements

- XAMPP with **PHP 8.0+** and **MySQL 5.7+ / MariaDB 10.4+** (developed on
  PHP 8.2 and MariaDB 10.4). No Composer, no npm, no Node.js.

---

## 11. License / academic use

Created as a sixth‑semester academic project for demonstration and learning.
Destination photographs are loaded from a remote text‑to‑image service; when
offline, `main.js` provides a placeholder fallback so cards never render broken.

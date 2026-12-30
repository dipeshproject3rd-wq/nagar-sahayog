# Nagar Sahayog

**A Municipal Complaint System With Automatic Location Detection and Photo-Based Duplicate Detection**

Citizens report problems such as potholes, uncollected garbage, broken streetlights and blocked drains with a photo and a map location. Municipal staff track, assign and resolve them, and every step is recorded. For potholes, the system compares the new photo with nearby open complaints to catch the same pothole being reported many times.


---

## Contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Installation (Windows)](#installation-windows)
- [Google sign-in setup](#google-sign-in-setup)
- [Running the app](#running-the-app)
- [Demo accounts](#demo-accounts)
- [Configuration](#configuration)
- [Testing](#testing)
- [Evaluating duplicate detection](#evaluating-duplicate-detection)
- [Project structure](#project-structure)
- [Security and privacy](#security-and-privacy)
- [Changes from the proposal](#changes-from-the-proposal)
- [Known limitations and future work](#known-limitations-and-future-work)

---

## Features

### Citizens
- Register with **email and password**, or **Continue with Google**
- File a complaint with a category, description, photo, ward number and landmark
- **Automatic location:** read from the photo's GPS (EXIF), then the device location, then a pin placed on the map. The pin can always be dragged.
- **Duplicate check for potholes:** if a similar photo was reported nearby, the citizen can follow the existing complaint instead of filing a new one
- Track each complaint's status and read staff notes on a timeline

### Municipal staff
- Dashboard with counts by status and category
- Filterable complaint list (status, category, ward, assignee, possible duplicates)
- Update the status of complaints **assigned to them**, with notes
- Map of all complaints, coloured by status

### Administrators
- Everything staff can do, plus update any complaint
- Assign complaints to staff
- Review suspected duplicates: **merge** or **keep separate**
- Manage categories (including which ones use duplicate detection)
- **Create staff and administrator accounts.** The person sets their own password from an emailed link.
- Activate and deactivate users (accounts are never deleted)

### Complaint workflow

```
pending ──► in_progress ──► resolved
   │             │
   ├──► rejected ┘   (admin only, note required)
   └──► duplicate    (only through the admin's merge action)
```

Every status change and assignment is recorded with **who**, **when** and an optional **note**. A note is required for *resolved* and *rejected*.

---

## Tech stack

| Layer | Technology |
|---|---|
| Language | PHP 8.4.1 or newer (developed on 8.5) |
| Framework | Laravel 13 |
| Database | MySQL 8 / MariaDB (XAMPP for local development) |
| Authentication | Laravel Fortify (custom Blade views) + Laravel Socialite (Google) |
| Front end | Blade, Tailwind CSS 4, Vite, vanilla JavaScript |
| Maps | Leaflet 1.9 + OpenStreetMap tiles (no API key) |
| Image processing | Intervention Image 3 (GD) |
| Perceptual hashing | jenssegers/imagehash (difference hash by default) |
| GPS extraction | PHP `exif_read_data()` |
| Tests | PHPUnit (unit + feature, in-memory SQLite) |

---

## How it works

### Submitting a complaint

```
Browser                                         Server
───────                                         ──────
1. Choose photo ──── POST /complaints/uploads ──► save original on the PRIVATE disk
                                                  read EXIF GPS from the original
                                                  make a clean 1600 px JPEG (metadata removed)
                                                  compute a perceptual hash
                 ◄── { token, exif location or null }

2. Location: photo GPS → device location → pin on the map (always draggable)

3. Submit (pothole category):
                 ──── POST /complaints/duplicates/check ──► open complaints, same category,
                                                            within 50 m, Hamming distance ≤ 10
                 ◄── matching complaints
   "Same problem" → follow the existing complaint
   "Different"    → submit; the server re-checks and flags it for admin review

4.               ──── POST /complaints ──► validate, re-check duplicates, store photos,
                                           create complaint + image + log in one transaction
```

### Duplicate detection

1. The display copy of each photo is reduced to a 64-bit **difference hash** (dHash): the image is shrunk to 9×8 grey pixels, and each bit records whether a pixel is brighter than its neighbour.
2. Two photos are compared by **Hamming distance**, the number of bits that differ (0 means identical).
3. A new pothole report is matched against **open** complaints in the **same category** within **50 m** (haversine distance, with a bounding-box pre-filter in SQL).
4. A match needs a Hamming distance **≤ 10** by default. The threshold and radius can be tuned from evaluation data (see [Evaluating duplicate detection](#evaluating-duplicate-detection)).

---

## Requirements

- PHP **8.4.1 or newer** with the extensions `exif`, `gd`, `fileinfo`, `mbstring`, `pdo_mysql`, `openssl`, `intl`, `bcmath`, `zip`
- Composer 2
- Node.js 20+ and npm
- MySQL 8 or MariaDB
- Git

> **Windows note:** XAMPP's bundled PHP is 8.2, which is too old. Use [Laravel Herd](https://herd.laravel.com) (or another PHP 8.4.1+ build) for PHP, and XAMPP only for MySQL. Make sure `where php` shows the new PHP first.

`php.ini` settings for phone photos:

```ini
upload_max_filesize = 12M
post_max_size = 14M
memory_limit = 256M
upload_tmp_dir = "C:\php-tmp"
sys_temp_dir = "C:\php-tmp"
```

---

## Installation (Windows)

```powershell
git clone https://github.com/dipeshproject3rd-wq/nagar-sahayog.git
cd nagar-sahayog

composer install
npm install
npm run build

copy .env.example .env
php artisan key:generate
```

Create the database (with XAMPP MySQL running):

```sql
CREATE DATABASE nagar_sahayog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nagar'@'localhost' IDENTIFIED BY 'change-this-password';
GRANT ALL PRIVILEGES ON nagar_sahayog.* TO 'nagar'@'localhost';
FLUSH PRIVILEGES;
```

Edit `.env`:

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nagar_sahayog
DB_USERNAME=nagar
DB_PASSWORD=change-this-password

MAIL_MAILER=log
```

Then:

```powershell
php artisan migrate --seed
php artisan storage:link
```

`--seed` creates the five default categories and, when `APP_ENV=local`, three demo accounts.

---

## Google sign-in setup

Google sign-in is optional. The button only appears when a Client ID is configured.

1. In [Google Cloud Console](https://console.cloud.google.com), create a project.
2. Set up the **OAuth consent screen** (External). Either add test users or publish the app (only the name and email scopes are used).
3. Create an **OAuth client** of type **Web application**, with the authorized redirect URI:
   `http://localhost:8000/auth/google/callback`
4. Add the credentials to `.env`:

   ```dotenv
   GOOGLE_CLIENT_ID=your-client-id
   GOOGLE_CLIENT_SECRET=your-client-secret
   ```

5. Run `php artisan config:clear`.

Rules:
- Only **citizens** can use Google sign-in. Staff and administrator accounts always use email and password.
- Only Google accounts with a **verified email** are accepted.
- New Google users are asked for their mobile number once.
- If the same email already exists as a citizen account, the Google login is linked to it.

---

## Running the app

Each time:

1. Start **MySQL** (XAMPP Control Panel).
2. Run `php artisan serve`.
3. Open **http://localhost:8000**.

After changing CSS or JavaScript, run `npm run build` (or keep `npm run dev` running).

With `MAIL_MAILER=log`, emails (verification links, password resets, staff invitations) are written to `storage/logs/laravel.log` instead of being sent.

### Testing from a phone

Browsers only share location on HTTPS pages, so use a temporary tunnel:

```powershell
cloudflared tunnel --url http://localhost:8000
```

Set `APP_URL` to the printed `https://…trycloudflare.com` address, run `php artisan config:clear`, and restart `php artisan serve`. For Google sign-in, also add `https://…trycloudflare.com/auth/google/callback` to the OAuth client's redirect URIs.

---

## Demo accounts

Created by `php artisan migrate --seed` **only** when `APP_ENV=local`:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@nagar.test` | `password` |
| Municipal staff | `staff@nagar.test` | `password` |
| Citizen | `citizen@nagar.test` | `password` |

For a real deployment, create the first administrator interactively. The password is never stored in a file:

```powershell
php artisan nagar:create-admin
```

---

## Configuration

Project settings live in `config/nagar.php` and can be overridden in `.env`:

| Variable | Default | Meaning |
|---|---|---|
| `NAGAR_DUPLICATE_THRESHOLD` | `10` | Maximum Hamming distance (out of 64 bits) for two pothole photos to count as the same |
| `NAGAR_DUPLICATE_RADIUS` | `50` | Only open complaints within this many metres are compared |
| `NAGAR_HASH_ALGORITHM` | `difference` | `difference`, `perceptual`, `average` or `block`. Choose before going live. |
| `NAGAR_UPLOAD_MAX_KB` | `10240` | Maximum photo size (10 MB) |
| `NAGAR_MAP_LAT` / `NAGAR_MAP_LNG` / `NAGAR_MAP_ZOOM` | Birtamod | Where maps start |
| `NAGAR_SERVICE_AREA_ENABLED` | `true` | Reject complaints outside the bounding box below |
| `NAGAR_SERVICE_MIN_LAT` … `NAGAR_SERVICE_MAX_LNG` | approx. Birtamod | Municipality bounding box |
| `NAGAR_MUNICIPALITY_NAME` | `Birtamod Municipality` | Shown on pages |
| `NAGAR_WARD_COUNT` | `10` | Number of wards |
| `APP_TIMEZONE` | `Asia/Kathmandu` | Time zone for dates |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | empty | Enables "Continue with Google" |

---

## Testing

```powershell
php artisan test
```

The suite uses an in-memory SQLite database, so MySQL doesn't need to be running. It contains **44 tests** covering:

- EXIF GPS conversion and Hamming distance (unit)
- Complaint submission, photo storage, the service area and fake-location protection
- Duplicate detection, following an existing complaint, and admin merging
- Role and ownership rules (citizen / staff / admin), email verification, deactivated accounts
- The status workflow, required notes and the activity log
- Google sign-in (mocked) and admin-created staff accounts with set-password links

---

## Evaluating duplicate detection

The `nagar:evaluate-duplicates` command measures **precision**, **recall** and **F1** on a labelled photo set, using the same processing pipeline as the app.

1. Photograph 20–25 potholes, 3–4 times each, with the camera's location on. Copy them by USB cable, because messaging apps remove GPS data.
2. Arrange them with **one folder per pothole**:

   ```
   storage/app/private/evaluation-set/
     pothole-01/  IMG_1001.jpg  IMG_1002.jpg  IMG_1003.jpg
     pothole-02/  ...
   ```

3. Run:

   ```powershell
   php artisan nagar:evaluate-duplicates storage/app/private/evaluation-set
   php artisan nagar:evaluate-duplicates storage/app/private/evaluation-set --algorithms=difference,perceptual,average,block --radius=30
   ```

The command prints the best threshold for each algorithm and test ("hash only" vs "hash + radius") and writes `pairs.csv` and `thresholds.csv` to `storage/app/private/evaluation-results/`.

To avoid over-fitting, choose the threshold on one half of the potholes and report the scores on the other half.

---

## Project structure

```
app/
  Console/Commands/       nagar:create-admin, nagar:evaluate-duplicates, nagar:prune-temp-uploads
  Enums/                  ComplaintStatus (workflow), LocationSource, UserRole
  Http/Controllers/
    Auth/                 Google sign-in, complete profile
    Citizen/              complaints, photo upload, duplicate check, follow complaint
    Admin/                dashboard, complaints, status, assignment, duplicates, map, categories, users
  Http/Middleware/        role check, active-account check, profile completeness
  Http/Requests/          form validation
  Models/                 User, Category, Complaint, ComplaintImage, ComplaintStatusLog
  Notifications/          StaffInvitation (set-password link)
  Policies/               ComplaintPolicy
  Services/
    Photos/               ExifGpsReader, PerceptualHasher, PhotoProcessor, TemporaryUploadStore
    Complaints/           DuplicateDetector, ComplaintSubmissionService
  Support/                Geo (haversine, bounding box, service area), MapConfig
config/nagar.php          project settings
resources/js/             complaint form, maps (Leaflet)
resources/views/          Blade pages (auth, citizen, admin)
tests/                    unit and feature tests
```

---

## Security and privacy

- **Photo privacy:** original photos (which may contain GPS and device details) are stored on the **private** disk and never served publicly. The public copy is re-encoded at a maximum of 1600 px with all metadata removed.
- **Roles can't be self-assigned:** `role` and `is_active` aren't mass-assignable. Public registration and Google sign-in always create citizens.
- **Staff accounts** are created by administrators. The person sets their own password through a one-time link, so administrators never handle staff passwords.
- **Google sign-in** only accepts verified emails, is refused for staff and admin accounts, and removes an unverified password registered on the same email (prevents account pre-hijacking).
- **Authorization:** citizens only see complaints they filed or follow; staff only update complaints assigned to them; admin pages are admin-only.
- **Server-side checks:** duplicate detection and location sources are always re-checked on the server. A claimed "photo GPS" location is only accepted if it matches the photo's real GPS.
- **Abuse protection:** rate limits on login, uploads, duplicate checks and submissions; CSRF protection; a lock against double submission.
- **Deactivated accounts** are logged out on their next request, and accounts are never deleted.
- `.env` (database password, app key, Google secret) is never committed.

---

## Changes from the proposal

1. **Laravel Breeze → Laravel Fortify with custom Blade views.** Breeze is no longer Laravel's starter kit; Fortify provides the same login, registration, password reset and email verification.
2. **Bootstrap / Tailwind → Tailwind CSS only**, since Tailwind 4 ships with Laravel 13.
3. **Added Google sign-in for citizens** (Laravel Socialite) to make registration easier.
4. **Staff accounts are created by administrators** and activated through a set-password link, instead of staff self-registering.
5. **Title changed, with the mentor's approval (#1).** The original title promised automated pothole detection, but the system compares photos with each other to find duplicate reports and does not recognize what a photo shows. Automated pothole detection is now future work.

---

## Known limitations and future work

- The system does not check whether a photo filed as a pothole really shows a pothole. A trained object-detection model could warn the citizen, suggest the right category and estimate severity, with staff able to override it.
- Perceptual hashes work best for near-identical photos. Photos of the same pothole from very different angles may not match; local feature matching (ORB/SIFT) or image embeddings could improve recall.
- The service area is a rectangle; a real municipal boundary polygon would be more accurate.
- Citizens aren't notified when a complaint's status changes (email or SMS notifications).
- The interface is English-only; a Nepali translation would improve accessibility.
- OpenStreetMap's public tile server suits light use only; heavy traffic needs a tile provider.

---

## License

Developed as an academic project. All rights reserved by the author unless stated otherwise.
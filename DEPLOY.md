# Deploying KidLink (December 2026 revision)

This guide is for the team member who deploys the revised KidLink to the existing Render web service and Supabase project. Read it once from start to end before you begin. Plan for about 30 minutes, at a time when nobody is using the site.

## 1. What is in the handoff folder

| File | What it is |
|---|---|
| `KidLink-<version>.bundle` | The full Git history of the revised code. You push this to GitHub (section 4). |
| `DEPLOY.md` | This guide. The same file is also inside the code. |

The package never contains `.env`, database backups, `vendor/`, or any password. Do not add them, and never upload a `.env` file to GitHub or Render.

## 2. What this deploy changes

- **Code:** all panel revisions (R1 to R6), sections named by age group, the sign-in attempt limit, and security updates of Laravel and Symfony.
- **Super Admin feedback of 4 December (R7 to R10):** child profile filters and sorting, printable attendance reports that show every record, linking an existing parent or guardian from a list, recommendations grouped by child, page links on every analytics list, the account name in the archive dialog, and production PHP settings so phone photos upload.
- **New look (UI revision, 15 December 2026):** every screen follows the client's Figma design: one shared sidebar and header for all roles, the new colours, new dashboards for the Super Admin, CDWs and parents, and the new Child Mode game picker and game screens. The games keep their levels, Practice stage and scoring. There are no new settings to add on Render. Figma items that need new features are listed separately for the client and are not part of this deploy.
- **Uploads:** child photos may now be up to 10 MB (they are cropped to 512 by 512 pixels when saved). Attendance proofs stay at 4 MB. The Docker image now uses PHP's production settings with upload limits above both, so a file that is too large gets a clear KidLink message instead of failing.
- **Database:** on its first start the new version runs **34 database migrations** automatically (`docker/entrypoint.sh` runs `php artisan migrate --force`). They add school years, sections, guardians, enrollments, attendance sheets and corrections, the ECCD reference tables, and the expert system tables, plus two indexes that keep the game score pages fast, and they convert the existing records into the new structure. Existing users, children, attendance, and ECCD records are kept.
- **Rehearsal:** done on 4 December 2026 with that day's production backup, restored into a local PostgreSQL 17.6 copy, and repeated on 15 December 2026 with this version. All 34 pending migrations ran (54 to 88 applied) with no errors. Every existing table kept its row count (43 users, 32 children, 817 attendance rows, 1,096 ECCD records), and 390 page loads as the Super Admin, both CDWs and two parents gave no server errors. The migrations create the school years 2025-2026 and 2026-2027 as **drafts** with three terms each, 2026-2027 enrollments for 31 children and guardian records for the families, but **no sections**, and 9 children still have no guardian. Section 7 sets these up.
- **Photos and attendance proofs** move to the private Supabase Storage bucket `kidlink-media`. Render's own disk is erased on every deploy and restart, so photos uploaded before this deploy may already be gone; those children show the mascot until a new photo is uploaded.
- **If a migration fails**, the container now stops instead of starting with a half-updated database. Render then marks the deploy as failed and keeps the previous version running. Go to section 8.

## 3. Before you start (all must be true)

1. **A fresh backup was taken today** by the project lead, just before the deploy, and confirmed readable. Do not deploy without it.
2. Supabase **Data API is off** (Integrations, then Data API). Done on 4 December 2026.
3. The private Storage bucket **`kidlink-media`** exists (Storage, then Files). Done on 4 December 2026.
4. A Supabase **S3 access key** exists (Storage, then S3, then Access keys), and the person editing Render has its key ID and secret. The secret is shown only once when the key is created; if it was lost, create a new key and delete the old one. Created and tested on 4 December 2026: `kidlink:media-check` wrote, read, compared and deleted a private test image in `kidlink-media` with this key.
5. Users were told the site will be unavailable for about 15 minutes.

## 4. Put the code on GitHub

You need Git installed. Open a terminal in the handoff folder.

**Case A (most likely): Render already deploys from your GitHub repository.** The revised code has its own new history, so push it as a **new branch** instead of overwriting `main`:

```bash
git clone KidLink-<version>.bundle kidlink
cd kidlink
git log --oneline -1
git ls-files | grep -E '(^|/)\.env'
git remote set-url origin https://github.com/<owner>/<repo>.git
git push -u origin main:revision-2026-12
```

- `git log` must show the version in the file name.
- `git ls-files | grep -E '(^|/)\.env'` must list only `.env.example` and `.env.local.example`.
- Never use `git push --force`.

**Case B: you are starting a new repository.** Create an empty **private** repository on GitHub (no README, no license), then run the same commands but push with `git push -u origin main`.

## 5. Render settings

Open the Render dashboard, then the `kidlink` web service.

### 5a. Environment (Environment tab)

**Keep these exactly as they are now. Do not change or regenerate them:**
`APP_KEY`, `APP_URL`, `APP_ENV` (`production`), `APP_DEBUG` (`false`), `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`, `LOG_CHANNEL`, `LOG_LEVEL`, `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`.
Changing `APP_KEY` signs everyone out and makes encrypted values unreadable. Changing the `DB_` values points the site at a different database.

**Add these seven (new):**

| Key | Value |
|---|---|
| `KIDLINK_MEDIA_DISK` | `s3` |
| `AWS_DEFAULT_REGION` | `ap-southeast-1` |
| `AWS_BUCKET` | `kidlink-media` |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` |
| `AWS_ENDPOINT` | `https://qhnlklkmwcyrponbqdyv.storage.supabase.co/storage/v1/s3` |
| `AWS_ACCESS_KEY_ID` | the S3 access key ID from Supabase |
| `AWS_SECRET_ACCESS_KEY` | the S3 secret from Supabase |

Type the key ID and secret straight into Render. Do not put them in chat, documents, or the repository.

**Optional settings** (leave them out to use the default):

| Key | Default | Meaning |
|---|---|---|
| `KIDLINK_LOGIN_MAX_ATTEMPTS` | `5` | Wrong passwords allowed per email and device before a pause |
| `KIDLINK_LOGIN_DECAY_SECONDS` | `60` | Length of that pause, in seconds |
| `KIDLINK_CENTER_NAME` | `KidLink Child Development Center` | Center name printed on records |
| `KIDLINK_CENTER_BARANGAY`, `KIDLINK_CENTER_MUNICIPALITY`, `KIDLINK_CENTER_PROVINCE`, `KIDLINK_CENTER_REGION` | empty | Center address printed on records |
| `KIDLINK_ATTENDANCE_LATE_CUTOFF` | `08:30` | Arrival time after which a child counts as late |
| `KIDLINK_STUDENT_SESSION_TIMEOUT` | `15` | Minutes before an idle Child Mode session ends |
| `KIDLINK_MEDIA_MAX_UPLOAD_KB` | `10240` | Largest child photo, in KB (10 MB) |
| `KIDLINK_ATTENDANCE_PROOF_MAX_KB` | `4096` | Largest attendance proof, in KB (4 MB) |
| `PHP_UPLOAD_MAX_FILESIZE` | `20M` | PHP's own limit per uploaded file. Keep it above both KidLink limits. |
| `PHP_POST_MAX_SIZE` | `24M` | PHP's limit for a whole form. Keep it above `PHP_UPLOAD_MAX_FILESIZE`. |
| `PHP_MEMORY_LIMIT` | `256M` | Memory per request, used when photos are resized |

The other `KIDLINK_` settings are listed in `config/kidlink/*.php` with their defaults.

`render.yaml` lists the same keys, but Render reads it only for services created from a Blueprint. For a service created by hand, add the keys in the dashboard as above.

### 5b. Build and deploy settings (Settings tab)

- **Case A:** set **Branch** to `revision-2026-12`.
- **Case B:** connect the new repository and branch `main`. If Render does not let you change the repository of the existing service, create a new Web Service from the new repository (Docker, Singapore region), copy every environment variable from the old service, and set `APP_URL` to the new address. Suspend the old service only after the new one passes section 7.
- Runtime: Docker, Dockerfile path `./Dockerfile`, health check path `/up`.
- Turn **Auto-Deploy off** for this first deploy, so nothing starts before you are ready.

## 6. Deploy

1. Click **Manual Deploy**, then **Deploy latest commit**.
2. Open **Logs**. The build installs packages (a few minutes). On start you should see `Running migrations.` followed by 34 lines ending in `DONE`, then Apache starting.
3. If you see `ERROR: php artisan migrate failed`, stop here. Do not redeploy. Copy the error lines and go to section 8.

## 7. After-deploy checklist

Use a private (incognito) browser window. Report each result to the project lead.

1. `https://<your site>/up` shows the green "Application up" page.
2. **Super Admin:** sign in. Child profiles lists the same 32 children as before.
3. **Super Admin, first setup, in this order** (CDWs cannot record attendance or ECCD until sub-step 6):
    1. **Center settings:** check every value (center name and address, enrollment age range, late cutoff, grace days) and save.
    2. **School years, 2026-2027 (draft):** check the first and last days (the migration set 1 June 2026 to 31 May 2027), the three assessment term dates, and add the holidays to the calendar.
    3. **Add the two sections** "2 - 3 years old" and "3 years old to 4 years old and 11 months", and assign one CDW to each.
    4. **Enrollments, Unplaced children:** place all 31 children in their suggested sections. Do this **before** activating: once a year is active, a CDW only sees children placed in that CDW's sections.
    5. One child is enrolled only in 2025-2026. If the child still attends, add a 2026-2027 enrollment from the child's Enrollments tab and place them. Leave 2025-2026 as a draft; it keeps the history.
    6. **Activate 2026-2027.**
    7. **Children needing a guardian:** link a guardian for each of the 9 children with "Link an existing parent or guardian".
4. **CDW:** sign in. Today's attendance page opens for the CDW's own section. A child's ECCD record opens.
5. **Parent:** sign in. Dashboard, results, milestones, and attendance open without errors. Open **Child Mode**, pick a game and play one round.
6. **Photo storage:** on a test child (with consent recorded), upload a normal phone photo (2 to 6 MB; before this revision anything over 2 MB failed on Render), check that it shows, then remove it. In Supabase, open Storage, then `kidlink-media`: the photo appears under `children/photos/` after upload and disappears after removal. If the upload fails, open Render's Logs and look for the storage error, then recheck the seven storage settings in section 5a.
7. **Sign-in limit:** five wrong passwords for one test account show "Too many sign-in attempts"; after a minute the right password works.
8. Turn **Auto-Deploy** back on only if the team wants every push to deploy.

> **Nightly expert rules:** the rules are scheduled to run every night at 02:00, but the Render web service only runs the web server, so that nightly run does not happen. The rules still run after each submitted attendance sheet, after each finalized ECCD evaluation, and when the Super Admin presses Run rules now. To add the nightly run, create a Render Cron Job from the same repository that runs `php artisan kidlink:expert-run` once a day with the same environment variables.

## 8. If something goes wrong

- **The deploy failed during migrations:** the previous version is still serving. The database may be partly migrated. Do not retry. Send the error lines to the project lead, who decides whether to restore the backup.
- **The deploy succeeded but pages show errors or data looks wrong:** in Render, **Suspend** the service so no new data is written, then contact the project lead.
- **Do not use Render's Rollback by itself.** After the migrations ran, the old code does not match the new database. A rollback only works together with restoring the backup taken before the deploy, which the project lead does. Anything entered after the deploy is lost by a restore.

## 9. Privacy (RA 10173)

Database backups, child photos, and attendance proofs are personal data. Keep backups only on the project lead's computer, never in GitHub, chat, or shared drives. Keep the storage bucket private and never turn on "Public bucket".

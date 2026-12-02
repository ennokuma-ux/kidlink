KidLink targeted fixes

First Super Admin

After the schema is deployed, run this from the project root on the intended server:

  php artisan kidlink:create-super-admin admin@example.com --first=First --last=Last

The command asks for the password twice without displaying it. It uses the minimum
length in config/kidlink/ui.php and refuses an email already in use. If omitted,
the name options default to Super and Admin. The seeder remains available for local
development.

Sign in and open the Super Admin dashboard. Review the dates of any imported draft,
then activate the school year before CDWs start recording. The same dashboard links
to section assignments, the school calendar and center settings.

Build the CSS

With Node.js installed, run .\scripts\build-css.ps1 from the project root.
The script uses npx to run Tailwind CSS 3.4.19.
Without Node.js, pass the path to the official 3.4.19 standalone CLI:
  .\scripts\build-css.ps1 -TailwindCli 'C:\path\to\tailwindcss.exe'
Both commands compile resources/css/app.css to public/css/tailwind.css.

Included files:
- public/css/kidlink-theme.css: consistent orange primary action styling, hover, focus, active, and disabled states; avoids recoloring pale orange surfaces.
- app/Http/Middleware/PreventDuplicateSubmission.php: cache backend failures no longer block form submissions; duplicate submissions return a clearer message.
- app/Http/Controllers/AnnouncementController.php: announcement publishing returns clearer database/schema error guidance.
- app/Exceptions/Handler.php: clearer JSON error messages for common HTTP/server failures.
- app/Services/LevelCompletionRecorder.php: explicitly calculates awarded level points from accuracy and caps them at 100.
- public/js/kidlink-game.js: shows the final accuracy-based score out of 100 and displays useful server/network errors with retry guidance.

Deployment:
1. Extract these files into the root of your KidLink repository, preserving the folder paths.
2. Commit and push to the branch connected to Render.
3. Wait for the Render deployment to finish successfully.
4. Test publishing an announcement and completing a game level.

Scoring rule:
Final score = round((correct answers / (total questions + mistakes)) * 100), clamped to 0-100.
A completed level can award no more than 100 points. Existing stored scores are not rewritten by this patch.

Validation performed: PHP syntax checks passed for all modified PHP files; Node syntax check passed for the modified game JavaScript. Full Laravel integration tests were not run because this ZIP does not include the vendor dependencies or a test suite.

Demo data (local only, never production)
- On a machine using a local SQLite .env (see .env.local.example): php artisan migrate:fresh --seed, then php artisan db:seed --class=DemoSeeder
- Accounts: admin@kidlink.test (Super Admin), teacher@kidlink.test (CDW Maria Santos), cdw2@kidlink.test (CDW Jose Reyes), parent@kidlink.test (guardian Ana Dela Cruz), lia@kidlink.test (Lia's Child Mode account); password as in DatabaseSeeder.

Scheduled KidLink jobs on Render

Create a Render Cron Job from the same repository and runtime as the web
service. Give it the same application configuration and database connection.
Use the command php artisan schedule:run. Set the cron expression to
* * * * * so Laravel can run kidlink:expert-run at EXPERT_NIGHTLY_AT
(default 02:00 in the application's timezone). The Super Admin can also run
the rules on demand from the Recommendations page.

The same cron job runs kidlink:notify-eccd-due daily at
NOTIFICATIONS_ECCD_DUE_AT (default 06:30) and kidlink:prune-notifications
weekly. Pruning removes records read more than NOTIFICATIONS_RETENTION_DAYS
ago (default 180 days).
Render setup: https://render.com/docs/cronjobs

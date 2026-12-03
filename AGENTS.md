# KidLink engineering rules

These rules apply to every change in this repository, whether written by a person, by Codex, or by Claude. Read them before starting any task.

## 1. Core qualities (every change must satisfy all four)

1. **Scalable.** Query in SQL, not in PHP loops. Paginate every list that can grow (students, attendance, notifications, logs). Eager-load relations to avoid N+1 queries. Add indexes for every foreign key and every column used in a filter or sort. Never load "all students" or "all parents" into memory for a dropdown; use search endpoints or paginated pickers.
2. **Configurable.** No magic numbers or hard-coded lists in controllers or views. Put tunables in `config/kidlink/*.php` (read from `.env` where an operator may need to change them) and put reference data (ECCD checklist items, scoring tables, expert rules, sections) in database tables seeded from versioned files under `database/data/`. If a CDW or the Super Admin may need to change a value, it belongs in a settings table with an admin screen, not in code.
3. **Modular.** Organize by feature module under `app/Modules/<Module>/` where practical (for example `SchoolYear`, `Enrollment`, `Profiling`, `Attendance`, `Eccd`, `ExpertSystem`, `Notifications`, `Audit`). Controllers stay thin: validate with a Form Request, authorize with a Policy, delegate business logic to an Action or Service class, return a view or redirect. Use PHP backed enums for every status or type value. Modules talk to each other through services and events, not by reaching into each other's tables.
4. **Readable.** Descriptive names, small methods, one responsibility per class. Match the existing code style. A panelist reading a controller should understand the flow in one pass.

### Comments: one line per function

- Every function, method, and named closure (PHP, JavaScript, and scripts) has **exactly one comment, one line long**, directly above its signature. Example:
  ```php
  // Saves today's attendance for the CDW's own section.
  public function store(StoreAttendanceRequest $request): RedirectResponse
  ```
- No multi-line docblocks on functions, and no extra comment lines inside a function body. If a function needs more explanation than one line, split it into smaller, well-named functions.
- Put type information in native PHP types (parameter, return, and property types), not in `@param` or `@return` tags.
- This applies to every function a task creates or changes. Existing functions are brought in line when a task touches them; a full retrofit is its own task, done only after the repository is under version control.

## 2. Writing style

- **Never use the em dash character (U+2014)** when generating code or any text: code, comments, UI text, translations, documentation, reports, commit messages, test names, task prompts, and replies. Use a comma, colon, semicolon, parentheses, or a new sentence instead. For numeric ranges use a plain hyphen (`2-4 years`), not the en dash.
- All user-facing text goes through translation files in `lang/en`, `lang/fil`, `lang/hil`. Add the English string and placeholder Filipino and Hiligaynon strings (copy English and mark with a `// TODO translate` comment) when a proper translation is not available.
- The official term for the teacher role in UI text is **Child Development Worker (CDW)**. The code role name stays `teacher`.

## 3. Safety rules (non-negotiable)

- **Never connect to the production database.** The `.env` file points to a live Supabase database. Do not run `php artisan migrate`, `db:seed`, `tinker`, or any command that opens a database connection using `.env`. Use the test suite (SQLite in memory, configured in `phpunit.xml`) or a local `.env.local` SQLite file only.
- Never edit or print secrets from `.env`. Never commit `.env`.
- **Never edit a migration that already exists.** Production has already run them. Schema changes are always new, additive migrations. Data migrations must be reversible (`down()` restores the previous state) and must not delete data.
- Never use `onDelete('cascade')` on tables that hold records of what happened (attendance, ECCD evaluations, audit logs, notifications history). Use `restrictOnDelete()` or `nullOnDelete()` and archive instead of delete.
- Do not delete files outside the scope of the current task.

## 4. Domain rules (from the panel review and the data sources)

- The **Super Admin** is the starting point of the system: a school year must be created and activated before sections, enrollments, attendance, or ECCD evaluations can be recorded. Only one school year is active at a time.
- **Attendance is not editable** after submission. A CDW records attendance for the current school day only (center settings may allow a short grace period; the default is 0 days), for children enrolled in their own section. Changing a submitted record requires a correction request with a reason, approved by the Super Admin. The original value is never overwritten without a trace; every change is written to the audit log.
- **ECCD checklist** follows the official ECCD Checklist booklets (`../ECCD-Checklist-Child-s-Record-1.pdf`: 0 to 3.0 years; `../ECCD-Checklist-Child-s-Record-2.pdf`: 3 years 1 month to 5 years). Items, domains, administration rules, and scoring tables are reference data under `database/data/eccd/`, never code. Every enrolled child is due one finalized evaluation per school-year term. The instrument is chosen from the child's age on the test date (30-day months, no rounding). Record 1 uses the current age window (0-4, 5-8, 9-12, 13-18, 19-24, 25-36 months) and follows the Infants Section, optional starting point, and stop-after-five-hyphens rules. If an earlier term already has a finalized evaluation for that window, the next is a term re-check. History keeps every evaluation and the printed booklet shows the latest finalized evaluation in each window. Record 2 maps evaluations 1, 2, and 3 to terms 1, 2, and 3, with all items given. An item marked not present needs a comment. Scaled and standard scores come only from the Administration Manual tables; never invent them. A finalized evaluation is locked.
- **Child profiling** is basic information and a photo: name, sex, date of birth, address (barangay, municipality or city, province, region), handedness. **Parent profiling** holds each guardian's name, relationship, date of birth (age is computed), occupation, educational attainment, and contact. The ECCD record's Sociodemographic Profile page is assembled from both, plus a snapshot taken at each assessment (number of siblings, birth order, presently studying and school).
- **Child photos** are personal data under the Data Privacy Act (RA 10173): stored on a private disk chosen by config (never `public/`), served only through an authorized route, uploaded only with recorded parent consent, and replaced by the mascot when absent.
- **Games**: level difficulty, tutorial content, and audio settings (tracks, volumes, defaults) are data or config, never hard-coded per controller. The tutorial is a separate unscored Practice stage before Level 1. Difficulty rises in named tiers.
- **Expert system** rules are data in `database/data/expert/rules.json` (condition, recommendation, severity, source), with the official ECCD Council rules first and draft rules marked as awaiting validation. No recommendation threshold lives in PHP. Generated recommendations are stored with the facts that triggered them and must be reviewed (accepted or dismissed, with a note) by the CDW. The system never makes the final decision.

## 5. Testing and definition of done

- Every new feature has Feature tests covering the happy path, authorization (wrong role, another CDW's data), and validation failures.
- Run `php vendor/bin/phpunit` before finishing. Do not leave newly failing tests. If an old test is obsolete because the panel asked for different behavior, update it and say so in the summary.
- Run `php -l` on every changed PHP file.
- Every function you created or changed has exactly one one-line comment above it (section 1, Comments).
- No em dash in any changed file. Check with `rg -n "\x{2014}" <changed files>`; it must print nothing.
- Finish every task with a short summary: what changed, files touched, migrations added, tests run and their result, anything left undone.

## 6. Scope discipline

- Do only the task you were given. Note unrelated problems in the summary instead of fixing them.
- Prefer extending existing components and services over creating parallel copies.
- Keep the existing visual identity (navy and orange palette) unless the task is the UI/UX redesign.

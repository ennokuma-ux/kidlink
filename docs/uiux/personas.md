# KidLink personas

These draft personas describe the four roles for Chapter 3. The defense build establishes what each role could do. The goals, devices and frustrations are working assumptions for interviews and observation.

## Super Admin

- **Goals.** Keep the center's records in order, start each school year with the correct sections and staff, and make sure account requests and changes reach a decision.
- **Frustrations to check.** Account management opens first, and year and section appear as fields on a child account. The Super Admin has to infer whether the center is ready to start recording for a new year. `9b68d93:app/Http/Controllers/Auth/LoginController.php:55`, `9b68d93:resources/views/admin/users.blade.php:283`, `9b68d93:resources/views/components/admin_sidebar.blade.php:25`.
- **Devices.** A desktop or laptop for setting up and checking records. A phone for checking a queue while away from the desk.
- **Tasks.** Set up the active school year and assign sections to Child Development Workers (CDWs) in the target design. In the defense build, manage active and archived accounts, approve or reject requests, and open analytics. `9b68d93:routes/web.php:99`, `9b68d93:routes/web.php:105`, `9b68d93:resources/views/admin/account-requests.blade.php:51`.
- **Done.** Exactly one school year is active, each section has the intended CDW, and each reviewed request shows its decision and who made it.

[TEAM: Validate the Super Admin's duties, devices and review routine with the person who runs the center's records.]

## Child Development Worker (CDW)

- **Goals.** Keep a class roster current, record attendance while supervising many children, and finish each assessment with a reliable record for follow-up.
- **Frustrations to check.** Time is limited. Attendance presents a wide table with small radio controls, and the ECCD checklist asks the CDW to choose an age band before marking items. `9b68d93:resources/views/teacher/attendance.blade.php:101`, `9b68d93:resources/views/teacher/attendance.blade.php:132`, `9b68d93:resources/views/teacher/eccd.blade.php:19`.
- **Devices.** Often a phone in class, with a shared laptop or tablet available for longer tasks when the center has one.
- **Tasks.** Request a child or guardian account, record daily attendance, assess a child with the ECCD checklist, assign games and supervise play. `9b68d93:resources/views/components/teacher_sidebar.blade.php:30`, `9b68d93:resources/views/teacher/accounts.blade.php:38`, `9b68d93:resources/views/layouts/teacher.blade.php:51`.
- **Done.** The right child is on the right roster, the register confirms the correct date and statuses, and the saved assessment shows the observations and any next action.

[TEAM: Observe a CDW at work and validate class size, interruptions, phone use and the steps that take the most time.]

## Guardian

- **Goals.** Find their own child's progress and attendance, know what to discuss with the CDW, and hand the device to the child for supervised play. Digital familiarity varies, and the guardian may prefer Filipino or Hiligaynon.
- **Frustrations to check.** The guardian may have to distinguish Results from Milestones and reselect a child when moving between them. Results and Milestones use separate navigation links, and the child chooser writes the selection to the current page URL. `9b68d93:resources/views/components/parent_sidebar.blade.php:27`, `9b68d93:resources/views/components/child_selector.blade.php:20`.
- **Devices.** A personal or shared phone. A tablet or home computer when available.
- **Tasks.** Choose a language and a linked child, read milestones, game results, attendance and announcements, and open Child Mode. `9b68d93:resources/views/layouts/parent.blade.php:57`, `9b68d93:resources/views/components/parent_sidebar.blade.php:22`, `9b68d93:resources/views/components/child_selector.blade.php:1`.
- **Done.** The guardian can identify the child on screen, explain one observation in their own words, and name the next step or identify the CDW to ask.

[TEAM: Validate device sharing, preferred languages, digital familiarity and how guardians currently receive and understand progress reports.]

## Child, age 2-5

- **Goals.** Recognize a game, know what to touch, try a move and stop when ready. This persona assumes a child who cannot read yet and an adult who stays present throughout play.
- **Frustrations to check.** A child may miss a small level marker, need the adult to read the tutorial, or find a drag difficult. `9b68d93:resources/views/components/stage-select.blade.php:71`, `9b68d93:resources/views/components/tutorial-stage.blade.php:102`, `9b68d93:resources/views/student/games/shapes/play.blade.php:289`.
- **Devices.** An adult's phone or a center tablet placed within reach.
- **Tasks.** Choose an assigned game by its picture, follow a demonstration, try a move, ask for help or try again, and hand the device back to the adult to leave Child Mode. The defense home shows the assigned games, and the Shapes tutorial uses a mascot and a pointing cue. `9b68d93:app/Http/Controllers/Student/HomeController.php:35`, `9b68d93:resources/views/student/home.blade.php:120`, `9b68d93:resources/views/components/tutorial-stage.blade.php:329`.
- **Done.** The child makes a move and understands the feedback from pictures or speech. The child can pause or stop and the adult takes the device back.

[TEAM: Observe supervised play across ages 2-5 and validate which icons, words, gestures and kinds of help children understand.]

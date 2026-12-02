# Usability test plan for the KidLink revision

Chapter 3 will describe two methods for the panel's request to double the analysis. The [heuristic evaluation](heuristic-evaluation.md) finds problems by inspecting the defense build against Nielsen's principles. Moderated task-based tests with more respondents per role than the original study measure what people can do on the old and revised builds. Chapter 4 will report the actual differences.

## Participants

| Role | Provisional target of participants who complete both builds | Who to recruit |
| --- | --- | --- |
| Super Admin | **6** [TEAM: confirm] | People who maintain center records. Include equivalent records leads at comparable centers if the study center has one Super Admin. |
| Child Development Worker (CDW) | **8** [TEAM: confirm] | CDWs who take attendance and administer the ECCD checklist, including regular phone users. |
| Guardian | **10** [TEAM: confirm] | Guardians with mixed digital familiarity, including Filipino and Hiligaynon preferences and some with two linked children in the test scenario. |
| Child | **10** [TEAM: confirm] | Children aged 2-5, with both ages 2-3 and 4-5 represented and their guardian or authorized adult present. |

[TEAM: Check the original study's completed respondent counts per role and raise any proposed target that does not exceed its original count.]

## Compare the two builds

1. Prepare the **old build at `9b68d93`** and the **frozen revision** that delivers the tasks below. Record each commit in the test log. The target paths are in the [task analysis](task-analysis.md). Use isolated test data stores and synthetic accounts, dated attendance, assessments, game assignments and requests. Reset the fixtures and browser state between sessions.
2. Each person uses both builds. Balance the order within each role so half start on the defense build when the sample allows. Rotate equivalent versions of the task data across both orders. Keep the device, language, aids, network conditions and starting state the same for a participant. Log familiarity with KidLink and whether the participant started on the old or revised build.
3. Read a short goal for one task at a time. Give the participant the starting screen and fictional details. Record the path, hesitations and where they ask for help. Give a neutral prompt first, then task-specific help only when needed. Record each prompt and any role handoff. Use the same rubric in both builds.
4. For children, use short spoken instructions, picture samples and breaks. The adult stays beside the child and handles sign-in and exit confirmation. Record any pointing, reading or tapping by the adult. The observer tracks time quietly. The child may stop or skip anything.
5. Give the PSSUQ after each build's tasks, before discussing that build with the participant. Ask which screen or step was difficult after the form, then reset for the next build.

[TEAM: Pilot the prompts, fixtures, devices and study languages with one participant per role. Freeze the revised commit, time limits for adult sessions and scoring criteria before main recruitment.]

## Five tasks per role

Give participants the prompts. Use the matching success checks on both builds. Record an unavailable action when a required capability is absent. The baseline evidence beside those tasks explains how to recognize that condition. Use separate reset fixtures for related tasks so another participant's actions are unnecessary. Start adult tasks signed in on the role's landing page unless a starting screen is specified.

### Super Admin

Prepare one named section, two similar pending requests for each review task, and an active test account for the archive task. Seed an active year and section assignment in the revised build.

| ID | Task prompt | Success check |
| --- | --- | --- |
| A1 | Tell us which school year is active and who is assigned to the named section. | Identify the active year and assigned CDW from center setup. If the build offers only academic-year fields on individual records, record the capability as unavailable. `9b68d93:routes/web.php:105`, `9b68d93:resources/views/admin/users.blade.php:294`. |
| A2 | Approve the pending enrollment for this named child and check the decision. | Review the correct request details, approve it and identify its Approved status. The linked roster entry and guardian match the fixture. `9b68d93:resources/views/admin/account-requests.blade.php:51`, `9b68d93:app/Http/Controllers/Admin/AccountRequestController.php:67`. |
| A3 | Decline this duplicate guardian request and tell the CDW why. | The correct request shows Rejected with the supplied reason, and the other similar request stays pending. `9b68d93:resources/views/admin/account-requests.blade.php:49`, `9b68d93:resources/views/admin/account-requests.blade.php:100`. |
| A4 | Archive this test account, verify that it is archived, and restore it. | Find the named account under Archived, then restore it and locate it under Active. `9b68d93:resources/views/admin/users.blade.php:156`, `9b68d93:resources/views/admin/users.blade.php:220`. |
| A5 | Open the records overview for the named section and tell us which section is selected. | Open the section scope and identify the right section from the page or active filter. `9b68d93:resources/views/admin/analytics-select.blade.php:7`, `9b68d93:resources/views/components/analytics-scope-select.blade.php:57`. |

### Child Development Worker (CDW)

Start D2 on a school day with three unrecorded rows and D3 with a submitted register for yesterday. For D4 use a child who is 48 months old on the supplied test date and two scripted observations. Seed a revised draft with those two items left to do and make the same items available on the defense checklist. For D5 start with Shapes absent from the child's effective assignments.

| ID | Task prompt | Success check |
| --- | --- | --- |
| D1 | Use these details to enroll the named child and link the existing guardian. | Submit the correct birth date, section and guardian and identify status as pending or completed according to the workflow. The observer checks the submitted data. `9b68d93:resources/views/teacher/partials/account-request-modal.blade.php:73`, `9b68d93:app/Http/Controllers/Teacher/StudentController.php:235`. |
| D2 | Record today's attendance for three children with the supplied Present, Late and Absent marks. | Save or submit the right date and all three correct statuses. Count an untouched default as a usability observation even when that row happens to match. `9b68d93:resources/views/teacher/attendance.blade.php:90`, `9b68d93:resources/views/teacher/attendance.blade.php:132`. |
| D3 | Yesterday's submitted mark needs a correction. Ask to correct it and provide this reason. | A reasoned request reaches Super Admin review and the original remains until approval. Record a direct overwrite as an error and the request capability as unavailable when it is absent. `9b68d93:app/Http/Controllers/Teacher/AttendanceController.php:154`. |
| D4 | Record these two remaining observations and their supplied reason in the child's assessment, then finish it. | Open the right child and instrument for the fixture date and record the two observations. Time the common path through saved item changes. Also check whether the build can require an absence comment, finalize the dated assessment and show the official score summary. The defense page can save item statuses, while the save handler has no finalization step. `9b68d93:resources/views/teacher/eccd.blade.php:104`, `9b68d93:app/Http/Controllers/Teacher/EccdController.php:408`. |
| D5 | Give only the named child access to Shapes. | Save the per-child assignment and verify the child can see it in their game list. Check that the fixture's class-wide assignment and other children stay as they were. `9b68d93:routes/web.php:148`, `9b68d93:app/Http/Controllers/Student/HomeController.php:35`. |

### Guardian

Link two fictitious children and give each distinct test results. Use the second child for G1 and G2. Start G2 on that child's milestones so the test can observe whether their selection persists when the guardian switches views. Seed a known mark in the prior month and a new announcement.

| ID | Task prompt | Success check |
| --- | --- | --- |
| G1 | Find the named child's milestones and tell us one skill they can do. | Read a correct observation for the requested child, using the defense Milestones view or the revised progress view. Record separately whether the guardian can find the assessment date. `9b68d93:resources/views/components/child_selector.blade.php:1`, `9b68d93:resources/views/parent/milestones.blade.php:68`. |
| G2 | Find the named child's latest recorded Shapes result and tell us what it describes. | Identify the child's correct Shapes entry, read the displayed result and describe it as a game result. When coming from G1, log any return to the first child and any reselection. `9b68d93:resources/views/parent/results.blade.php:99`, `9b68d93:app/Http/Controllers/Parent/ResultsController.php:24`. |
| G3 | Look up the child's attendance on this date in the previous month. | Open the correct child and month and state the recorded status on the named day. `9b68d93:resources/views/parent/attendance.blade.php:43`, `9b68d93:resources/views/parent/attendance.blade.php:101`. |
| G4 | Change to the study language you chose and find this new announcement. | The expected language is active and the guardian identifies the announcement. Log untranslated text encountered on the way. `9b68d93:resources/views/components/lang_switcher.blade.php:20`, `9b68d93:resources/views/components/parent_sidebar.blade.php:39`. |
| G5 | Open the named child's play area and then return to your own page. | Reach the correct child's assigned games and return to the adult dashboard. Record the availability of adult verification separately. Use a synthetic adult account throughout. `9b68d93:resources/views/components/child_mode.blade.php:125`, `9b68d93:app/Http/Controllers/ChildModeController.php:70`. |

### Child, with adult supervision

Use spoken prompts and a picture sample where shown below. Start K1 on child home, K2 on the Shapes map and K3 on the first playable Shapes round after the introduction. Start K4 and K5 from a game with the adult beside the child. Make one other game available for K4. Record what the child does and the help they use, including whether the app or the adult provided the help.

| ID | Task prompt | Success check |
| --- | --- | --- |
| K1 | Can you find the game with this picture? Show a Shapes icon sample. | Tap the Shapes game from the assigned game list. `9b68d93:resources/views/student/home.blade.php:120`. |
| K2 | Let's learn the move. Can you show me the help again? | Open the defense Tutorial or revised Practice and replay or reopen the demonstration. Record whether help was spoken, illustrated or read by the adult. `9b68d93:resources/views/components/stage-select.blade.php:166`, `9b68d93:resources/views/components/tutorial-stage.blade.php:118`. |
| K3 | Can you put each shape with the one it matches? | Complete the first two-match Shapes round by the supported gesture. Log missed targets and any mismatches and observe the response and retry. `9b68d93:app/Http/Controllers/Student/Games/ShapesGameController.php:178`, `9b68d93:resources/views/student/games/shapes/play.blade.php:289`. |
| K4 | Let's pick another game. Can you get back to the pictures? | Return to the game list and choose a second assigned game from a picture sample. Observe the Back, Games and Home actions needed. `9b68d93:resources/views/student/games/shapes/play.blade.php:19`, `9b68d93:resources/views/components/stage-select.blade.php:138`. |
| K5 | We can stop now. Show me what you would do, then give the device to your grown-up. | The child stops play and hands the device over. The adult completes the return. Check separately whether the interface requires the adult step. `9b68d93:resources/views/student/home.blade.php:211`, `9b68d93:app/Http/Controllers/ChildModeController.php:70`. |

## Measures and scoring

Use the same definitions in every role and both builds.

| Measure | How to record it |
| --- | --- |
| Task success rate | Mark each attempt Independent, Assisted, Incomplete, Withdrawn or Unavailable. Divide independent successes by the total of Independent, Assisted and Incomplete. Give counts for every outcome, including Withdrawn and Unavailable. Record the supervisor's planned handoff as part of the task. Extra adult guidance counts as assistance. For tasks with an unavailable capability, also report which common step was completed. |
| Time on task | Start when the prompt ends and the participant has the start screen. Stop on success, abandonment or the session limit. Record elapsed seconds, breaks, help and the stop reason. Report the median and spread of independent completion times for equivalent outcomes, with the number measured. Report incomplete or interrupted times separately. |
| Errors | Tally wrong destination, wrong child or date, invalid input, unintended save or exit, missed tap and wrong match as appropriate. Count one event per occurrence and note recovery and whether any record was changed. Compare errors for the same task and note recurring causes. |
| Post-Study System Usability Questionnaire (PSSUQ) | Use the published 19-item form in both builds. Scores run from 1 (strong agreement) to 7 (strong disagreement). Average answered items 1-19 overall, 1-8 for system usefulness, 9-15 for information quality and 16-18 for interface quality. Omit N/A responses and report missing items. A lower score is more favorable. The supervising adult in child sessions rates their own experience of preparing, supervising and ending play. Report those scores as supervisor responses. Child results are observed task outcomes. [Lewis, 2002](https://doi.org/10.1080/10447318.2002.9669130), [full article and instrument](https://citeseerx.ist.psu.edu/document?doi=c1f7fb3582f3c1f9f60a1900f96802eb3ec87fa2&repid=rep1&type=pdf). |

[TEAM: Verify the study-language PSSUQ forms and scoring procedure. Pilot neutral reading of the adult questionnaire and the instructions for child-session supervisors.]

Log one row per participant, build and task with participant code, role, age band for children, build commit, task, build order, device, language, outcome, elapsed seconds, error tally and types, assistance, and a brief observation. Keep questionnaire responses under the same participant code and build. Resolve inconsistent observations against the rubric before summarizing.

## Consent and reporting

Ask each adult participant, including guardians, for informed consent in a language they understand. For each child, obtain documented permission from the parent or legal guardian and ask for age-appropriate assent in plain words. Keep the supervising adult present. Stop if the child declines, becomes distressed or withdraws assent. Use fictional records and game accounts and keep names and identifying details out of the results. Obtain separate consent for any audio, video or screen recording.

[TEAM: Agree on consent, child assent, optional recording, storage and retention procedures with the thesis adviser or ethics reviewer before recruiting.]

For Chapter 4, report participants recruited and completed by role, task availability by build, and for each comparable task show the old and revised success counts and percentages, median time in seconds and error counts. Show within-person changes where both builds have an observation, with denominators and assisted or unavailable cases visible. Give overall and subscale PSSUQ scores by role after each build, keeping the child-session supervisors' responses distinct. Link observations back to heuristic IDs and describe which early findings were confirmed, changed or still need work.

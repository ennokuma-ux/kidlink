# Child-facing UX guidelines

KidLink designs the child experience for a pre-reader aged 2-5 with a supervising adult present. Apply these rules to the game list, level picker, Practice, play, hints, completion and exit. Apply the adult target size to the controls the guardian, Child Development Worker (CDW) or Super Admin uses during handoff.

## 1. Make every control easy to reach

Use hit areas of at least **64 by 64 CSS px for children** and **48 by 48 CSS px for adults**. Apply the minimum to the clickable or tappable area, including answers, close buttons, replay and navigation. Leave visible space between targets and keep them clear of neighboring actions. Offer a pair of taps when a game uses dragging.

These are KidLink design targets. [TEAM: cite] Add a published source for the preschool touch-size and spacing rationale. Phase 1 defines the size rule and uses it on child home cards. The stage and game controls need their own checks. `0be6568:resources/css/app.css:57`, `0be6568:resources/views/student/home.blade.php:48`.

## 2. Give directions through pictures and speech

Use a recognizable icon for the action and let the mascot demonstrate one move. Give every instruction a spoken version in the selected language, including choosing a game, making a move, getting help and returning home. Keep a large speaker icon in a predictable place so the child can replay the current instruction. Supply recorded speech where device speech is unavailable or cannot speak the selected language. Let the adult manage volume, and pause music during instructions so the words are clear. Keep the pictures and demonstration available when sound is off. Text can help the adult explain the move.

[TEAM: cite] Add a published source for instructions that combine pictures, demonstration and spoken prompts for pre-readers.

## 3. Let the child play at their own pace

Respond immediately to a move. Use a short, gentle signal when it fits, and show a calm retry or demonstration when it does not. Keep the child in the same activity after a miss. Provide a separate unscored **Practice** before Level 1 and increase difficulty through named tiers. End with a simple celebration and a clear choice to continue or go Home. Child screens have no timers, time penalties, loss screens or mistake totals.

[TEAM: cite] Add a published source for immediate supportive feedback and self-paced practice with preschool children.

## 4. Give color a second cue

Pair colors with a shape, pattern or visible label. Give a pre-reader a non-text cue where the difference matters. For instance, a matching pair can share the same pattern and a correct move can show a check and play a short sound. Make the second cue available from the first play session. [W3C WCAG 2.2 guidance on use of color](https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html).

Apply the second cue to color-based games too. Move any demonstration that depends on hue alone to an optional adult-led activity. Give the child a pattern-based game to choose and a neutral Skip control with an icon and spoken prompt. Describe the outcome in terms of the activity.

## 5. Keep one task and familiar navigation on each screen

Give each screen one main decision or action. Choose a game, watch or try a move, complete a round, or continue after play. Keep the Home, Help and Replay icons in predictable positions wherever each applies. Reserve detailed scores, streaks and history for the appropriate adult view. Let the child stop at any time and reach a clear handoff for the supervising adult.

[TEAM: cite] Add a published source for limited choices and consistent navigation with pre-readers.

## 6. Require the adult for exit and protect the play space

Let the adult select the child before handoff. Give the child an easy Stop or Home action. Require adult verification before returning to an adult account and keep that person's records out of the child session. Child screens contain no ads, purchases, external promotions, hidden exits, forced replay or rewards for staying longer. Give play and stop choices equal clarity.

[TEAM: cite] Add a published source for supervised handoff and safeguards against persuasive or deceptive design in child interfaces.

## Checks before the usability sessions

- Measure the actual tap areas on the study phone and tablet, including the stage, game, help, home and exit controls.
- Start on a fresh browser profile. Verify that the child can identify what to do from a picture or demonstration and can replay spoken directions for each screen in the study languages.
- Try an incorrect move, wait briefly, and take a break. Check that play can resume at the child's pace and a miss gives a calm way to try again.
- Check a color-matching round with color cues unavailable. The other cue should still support a correct match.
- Use Home and Stop from play. Check that the adult is required for the final handoff and that play offers no commercial or external destination.

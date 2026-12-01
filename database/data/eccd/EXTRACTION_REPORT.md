# ECCD Checklist extraction report

Both sources are the First Printing, January 2004. Record 1 uses `ECCD-Checklist-Child-s-Record-1.pdf` (24 pages) and Record 2 uses `ECCD-Checklist-Child-s-Record-2.pdf` (20 pages). The source page on each item is the one-based PDF page number.

## Item counts

| Domain | Record 1 | Record 1 optional start | Record 2 |
| --- | ---: | ---: | ---: |
| Gross Motor | 22 | 13 (p. 6) | 13 |
| Fine Motor | 14 | 5 (p. 8) | 11 |
| Self-Help | 10 | 4 (p. 10) | 27 |
| Receptive Language | 15 | 12 (p. 12) | 5 |
| Expressive Language | 22 | 10 (p. 13) | 8 |
| Cognitive | 18 | 9 (p. 16) | 21 |
| Social-Emotional | 14 | 5 (p. 18) | 24 |
| **Total** | **115** | | **109** |

## Source ambiguities and transcription decisions

- I extracted text with pypdfium2 and rendered the item tables on Record 1 pp. 4-19 and Record 2 pp. 4-16. The full-page text layer can group whole columns or emit them out of visual order. On Record 1 pp. 4 and 10 and Record 2 pp. 9 and 13-14, for example, the number, skill, or instruction can appear in separate runs. The rendered horizontal row rules and vertical column rules identified the cell for each part of the item. Blank evaluation and comment cells, table headings, and unnumbered "TOTAL SCORE" rows were omitted.
- The Record 1 optional starts follow the visible section headings in the table above. The p. 10 optional heading immediately precedes Self-Help #4. On pp. 11-12, Receptive Language #6-11 still belong to the Infants Section. The partly obscured optional heading on p. 12 sits immediately above #12. On p. 17, the repeated Cognitive heading continues the optional section from p. 16. The Record 2 Self-Help labels "Feeding sub-domain", "Dressing sub-domain", "Toilet Training sub-domain", and "Bathing sub-domain" on pp. 8-9 are unnumbered headings. The numbered items use the Record 2 section value of null.
- The rendered Record 1 p. 13 shows one Expressive Language #11. The text layer returned a second stray period in the number cell, which I discarded. The double row rule after #12 on p. 14 is one row boundary. Enlarged renders of Record 1 p. 14 and Record 2 p. 11 both read "hingi gatas". Record 2 Self-Help #16 on p. 8 reads "Removes sando". I kept the printed quotation marks, including the opening-style mark after "why" in Record 1 Expressive Language #21 and Record 2 #7.
- The text layer of Record 2 p. 5 returned the material "ball" after the throwing instructions. The render places it above the instructions in the same row, Gross Motor #10. Record 1 Fine Motor #2 on p. 8 puts the elicitation sentence between the material and procedure. I assigned each part to its own field.
- I used the two standard sentences, "Parental report will suffice." and "This must be elicited by the interviewer.", for the two Boolean fields. A false flag means its standard sentence is absent. Other instructions stay in the procedure field, including unlabelled caregiver questions and credit criteria, cup notes in Record 1 Self-Help #6 and Record 2 #7, the demonstration for Record 2 Self-Help #18, and the letter-name note in Record 2 Cognitive #21. The printed repetition of "right knee" in Record 2 Cognitive #19 is preserved.
- I removed line-break hyphens from "presenting" and "interviewer" in Record 1 Fine Motor #9-10, "development" on the examiner's notes pages, and "downstairs" in Record 2 Gross Motor #7. I retained the compound hyphens in "step-command" (Record 1 Receptive Language #9-10), "vowel-consonant" (Record 1 Expressive Language #10), and "three-word" (Record 1 Expressive Language #19 and Record 2 #5). The PDF text layer used the same control character for both kinds of hyphen.
- I rejoined slashes at wrapped line ends in Record 1 Gross Motor #10, Fine Motor #4 and #6, Self-Help #7, Receptive Language #2 and #11, and Cognitive #2. The same treatment applies to Record 2 Self-Help #22, Cognitive #1, and Social-Emotional #13. The extracted booklet text contained no U+2014 characters.
- The two p. 2 assessment tables return their age bands or ordinal labels out of order in the text layer. I used their visual top-to-bottom order and cross-checked Record 1's windows against its p. 24 chart. The schedule prose on Record 1 p. 2 recommends six-month intervals after age 12 months, and both charts show 25-36 months as the last window. The data uses the chart windows. On Record 1 p. 3, the text layer returns the check mark as "9". The render confirms a check mark, the same marking convention as Record 2 p. 3.
- The p. 1 covers group four address components under "Address:" and split the siblings label around its blank line. I stored the address components separately and joined the siblings label. Both covers print "Fathers Age:" and show a blank for sex. Handedness and studying have printed choices, and the school name follows a "Yes" answer. The examiner's notes on Record 1 p. 20 and Record 2 p. 17 have the same prompts, with minor differences in spacing around slashes. The shared labels use Record 1 spacing.
- The scaled-score plots (Record 1 pp. 22-23 and Record 2 p. 19) print a hyphen in the re-test label. The standard-score charts (Record 1 p. 24 and Record 2 p. 20) print "3 to 6 months". The scoring file uses the requested label "Re-test after 3-6 months".

## Wording and order compared with the app

I compared each item's text with the strings in `app/Http/Controllers/Teacher/EccdController.php`, using `$indicators0To3` for Record 1 (`indicator` values) and `$indicators` for Record 2. The 44 differences count literal text changes, including punctuation and quotation marks. The booklet and app share the same item order within every domain.

| Domain | Record 1 differences | Record 2 differences |
| --- | ---: | ---: |
| Gross Motor | 0 | 0 |
| Fine Motor | 0 | 1 |
| Self-Help | 0 | 10 |
| Receptive Language | 4 | 1 |
| Expressive Language | 8 | 6 |
| Cognitive | 3 | 6 |
| Social-Emotional | 1 | 4 |
| **Total** | **16** | **28** |

- Record 1's array declares Social-Emotional fourth, before Receptive Language, Expressive Language, and Cognitive. The booklet puts Social-Emotional seventh. The controller's separate `$domains` list uses the booklet order. Record 2's array also uses the booklet order.
- The Record 1 app age bands differ for seven items. The app calls Self-Help #4 an infant item and Receptive Language #6-11 optional items. The data uses the printed section boundaries.

### Record 1

#### Gross Motor

All item text matches.

#### Fine Motor

All item text matches.

#### Self-Help

All item text matches.

#### Receptive Language

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 4 | 11 | Infant smiles at a familiar voice, like when his mother talks to him. | Infant smiles at a familiar voice, like when his mother talks to him |
| 7 | 11 | Understands “no” | Understands "no" |
| 8 | 11 | Imitates adults’ playful sounds like coughing, lip smacking | Imitates adults' playful sounds like coughing, lip smacking |
| 9 | 11 | Follows one step-command (e.g. give) when gestures are used | Follows one step-command (e.g., give) when gestures are used |

#### Expressive Language

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 8 | 13 | Infant tries to imitate the caregiver’s vocalizations | Infant tries to imitate the caregiver's vocalizations |
| 11 | 13 | Uses sounds meaningfully to refer to specific objects/persons (e.g. “Mama” for his mother; “mamam” for water) | Uses sounds meaningfully to refer to specific objects/persons (e.g., "Mama" for his mother; "mamam" for water) |
| 12 | 14 | Chatters in a conversational tone without using real words. | Chatters in a conversational tone without using real words |
| 14 | 14 | Combines single words and gestures to make wants known (e.g., “out” while pointing to the door) | Combines single words and gestures to make wants known (e.g., "out" while pointing to the door) |
| 16 | 14 | Uses pronouns (e.g. I, me, ako, akin) | Uses pronouns (e.g., I, me, ako, akin) |
| 17 | 14 | Uses two- to three-word verb-noun combinations (e.g., hingi gatas) | Uses two- to three-word verb-noun combinations (e.g., bingi gatas) |
| 20 | 14 | Asks “what” questions | Asks "what" questions |
| 21 | 14 | Asks “who” and “why “ questions | Asks "who" and "why" questions |

#### Cognitive

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 7 | 15 | Infant eventually gets used to irritating or bothersome environmental sounds (e.g., tricycle, crowing of cock) | Infant eventually gets used to irritating or bothersome familiar sounds (e.g., tricycle, crowing of cock) |
| 14 | 16 | Imitates behavior seen just a few minutes earlier | Imitates behavior just seen a few minutes earlier |
| 15 | 16 | Offers object but will not release it | Offers an object but may not release it |

#### Social-Emotional

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 1 | 18 | Infant stops crying when mother picks him | Infant stops crying when mother picks him up |

### Record 2

#### Gross Motor

All item text matches.

#### Fine Motor

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 5 | 6 | Holds crayon with all the fingers of his hand making a fist (i.e., palmar grasp) | Holds crayon with all the fingers of his hand, making a fist (palmar grasp) |

#### Self-Help

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 1 | 8 | Feeds self with finger food (e.g. biscuits, bread) using fingers | Feeds self with finger foods (e.g., biscuits, bread) using fingers |
| 6 | 8 | Eats without need for spoonfeeding during any meal | Eats without need for spoon-feeding during any meal |
| 16 | 8 | Removes sando | Removes sandals |
| 17 | 9 | Dresses without assistance except for buttons and tying | Dresses without assistance except for buttoning and tying |
| 18 | 9 | Dresses without assistance including buttons and tying | Dresses without assistance, including buttoning and tying |
| 19 | 9 | Informs the adult only after he has already urinated (peed) or moved his bowels (poohed) in his underpants | Informs the adult only after he has already urinated or moved his bowels in his underpants |
| 20 | 9 | Informs the adult of need to urinate (pee) or move bowels (pooh-pooh) so he can be brought to a designated place (e.g., comfort room) | Informs the adult of the need to urinate or move bowels so he can be brought to a designated place |
| 21 | 9 | Goes to the designated place to urinate (pee) or move bowels (pooh) but sometimes still does this in his underpants | Goes to the designated place to urinate or move bowels but sometimes still does this in his underpants |
| 22 | 9 | Goes to the designated place to urinate (pee) or move bowels (pooh) and never does this in his underpants/wear anymore | Goes to the designated place to urinate or move bowels and never does this in his underpants/wear anymore |
| 23 | 9 | Wipes/cleans self after a bowel movement (pooh) | Wipes/cleans self after a bowel movement |

#### Receptive Language

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 4 | 10 | Follows one-step instructions that include simple prepositions (e.g., in, on, under, etc.) | Follows one-step instructions that include simple prepositions (e.g., in, on, under) |

#### Expressive Language

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 1 | 11 | Uses five to 20 recognizable words | Uses 5 to 20 recognizable words |
| 2 | 11 | Uses pronouns (e.g. I, me, ako, akin) | Uses pronouns (e.g., I, me, ako, akin) |
| 3 | 11 | Uses two- to three-word verb-noun combinations (e.g., hingi gatas) | Uses two- to three-word verb-noun combinations (e.g., bingi gatas) |
| 6 | 11 | Asks “what” questions | Asks "what" questions |
| 7 | 11 | Asks “who” and “why “ questions | Asks "who" and "why" questions |
| 8 | 11 | Gives account of recent experiences (with prompting) in order of occurrence using past tense | Gives an account of recent experiences, with prompting, in order of occurrence using past tense |

#### Cognitive

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 1 | 12 | Looks in the direction of fallen object | Looks in the direction of a fallen object |
| 6 | 12 | Exhibits simple “pretend” play (feeds, put doll to sleep) | Exhibits simple pretend play (e.g., feeds, puts doll to sleep) |
| 8 | 12 | Matches two to three colors | Matches 2 to 3 colors |
| 18 | 14 | Demonstrates an understanding of opposites by completing a statement (e.g., Ang aso ay malaki, ang daga ay \_\_\_\_.”) | Demonstrates an understanding of opposites by completing a statement |
| 20 | 14 | Can state what is silly or wrong with pictures (e.g., Ano ang mali sa larawang ito?) | Can state what is silly or wrong with pictures |
| 21 | 14 | Matches upper case letters; and matches lower case letters | Matches uppercase letters and matches lowercase letters |

#### Social-Emotional

| Item | PDF page | Booklet wording | App wording |
| ---: | ---: | --- | --- |
| 8 | 15 | Demonstrates respect for elders using terms like “po” and “opo” | Demonstrates respect for elders using terms like "po" and "opo" |
| 12 | 15 | Appropriately uses cultural gestures of greeting without much prompting (e.g., mano, bless, kiss, etc.) | Appropriately uses cultural gestures of greeting without much prompting (e.g., mano, bless, kiss) |
| 15 | 16 | Helps with family chores (e.g., wiping tables, watering plants, etc.) | Helps with family chores (e.g., wiping tables, watering plants) |
| 18 | 16 | Asks permission to play with toy being used by another | Asks permission to play with a toy being used by another |

## Pending from the team

- Supply the ECCD Checklist Administration Manual. The Raw Score to Scaled Score table belongs in `scaled_score_table`, the Sum of Scaled Scores to Standard Score table belongs in `standard_score_table`, and the official interpretation cut-offs belong in `interpretation_bands`. All three fields in `scoring.json` are null. The booklets contain plotting charts and scoring instructions. The conversion tables are in the separate manual.
- Resolved on 2026-12-02: the team confirmed Record 2 runs until age 6, so 37-71 months stands. Original note: confirm the upper age bound for Record 2. `record-2.json` uses 37-71 months (3 years 1 month through 5 years 11 months). The cover and standard-score chart run to age 5 (pp. 1, 20), and the introduction on p. 3 mentions testing until age 6.

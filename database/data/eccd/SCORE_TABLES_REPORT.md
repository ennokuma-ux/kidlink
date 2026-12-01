# ECCD Checklist score tables

The source files were read from page images rendered with pypdfium2 at 2.5x. Page numbers in `source_page` are 1-based PDF page numbers. The guide scans often contain two printed pages, so `interpretation.json` also records `printed_page`. [Score booklet](../../../../ECCD-Council-References/ECCD-Checklist_Table-of-Score.pdf) and [administration guide](../../../../ECCD-Council-References/How-to-Use-the-ECCD-Checklist-compressed.pdf).

## Score booklet pages

| PDF page | Contents | Fresh 5x comparison |
| --- | --- | --- |
| 1 | Cover | Cover inspected |
| 2 | Record 1 scaled-score grids for 0-3, 4-6, 7-9, and 10-12 months | All 532 cells matched |
| 3 | Record 1 scaled-score grids for 13-18, 19-24, 25-30, and 31-36 months | All 532 cells matched |
| 4 | Record 1 standard-score table, 91 rows | All 91 sum and score pairs matched |
| 5 | Record 2 divider | Divider inspected |
| 6 | Record 2 scaled-score grids for 3.1-4.0, 4.1-5.0, and 5.1-5.11 years | All 399 cells matched |
| 7 | Record 2 standard-score table, 70 rows | All 70 sum and score pairs matched |

The scaled-score grids use inclusive bounds in completed months and retain the printed headings. Record 2's bands convert to 37-48, 49-60, and 61-71 months. The guide introduction and recommended monitoring schedule both confirm the upper age limit of 5 years 11 months (guide PDF pp. 3 and 6, printed pp. iii and 4). The guide's shorter form description on PDF p. 10, printed p. 12, calls the upper age simply "5 years."

## Administration guide pages used

| PDF page | Printed page | Contents used |
| --- | --- | --- |
| 3 | iii | Record age limits and the seven domains |
| 6 | 4 | Routine monitoring intervals and age bands. All three rows matched the fresh render. |
| 11 | 14-15 | Raw-score tally and age-based scaled-score lookup. All 133 cells in the reproduced 7-9 month table matched the score booklet transcription. |
| 12 | 16-17 | Add the seven domain scaled scores and look up the total in the child's record table. Each record has one standard-score table shared by all its age bands. All five domain interpretation bands matched the fresh render. |
| 13 | 18-19 | Overall interpretation, monitoring after 3 or 6 months, when to report scores to a supervisor, and second-tier evaluation and referral. All five overall interpretation bands matched the fresh render. |
| 14 | 20 | Guidance on continued scheduled monitoring until age six and explaining scores to parents or caregivers |

The worked scores on printed pp. 16-18 match the Record 1 lookup pairs for sum 65 and standard score 93, and for sum 48 and standard score 72. The interpretation file uses open bounds for "69 and below" and "130 and above."

## Validation

- Record 1 covers 0-36 completed months across eight age bands and contains 539 raw-range mappings.
- Record 2 covers 37-71 completed months across three age bands and contains 196 raw-range mappings.
- The age bands cover both record age ranges without gaps or overlaps. All 77 domain columns have ascending scaled scores and non-decreasing, disjoint raw ranges. Each column covers every raw score from 0 through its item count.
- A second transcription from the fresh 5x renders was compared against the JSON. It matched all 1,463 scaled grid cells, including printed hyphens, and all 161 standard lookup pairs. The guide comparisons matched the reproduced example grid, the routine monitoring schedule, and both interpretation tables.
- The three file references in `scoring.json` resolve. The validation script `scores/validate_scores.py` and the second transcriptions are in the designated scratch directory. The script exited 0 with `--verify` using the requested Python executable and `-I`.
- PHPUnit passed 439 tests with 6,777 assertions using in-memory SQLite. The migration count is zero.

## Published standard-score omissions

The Record 1 table on score booklet p. 4 prints sums 21-110 and 112. A 10x detail shows `110 -> 148` immediately followed by `112 -> 150` and the table's bottom border. The two distinct and adjacent rows make a scan misread an unlikely explanation for the missing sum 111. The Record 2 table on p. 7 prints every sum from 29 to 98.

The printed limits also leave out possible low and high sums from the scaled grids. The full table borders and endpoints are visible on the fresh renders. The guide gives a theoretical sum range of 7-133 and directs readers to locate a matching row (guide PDF p. 12, printed pp. 16-17). Both standard tables print individual sums, represented by equal `sum_min` and `sum_max` values. The following sums have no published mapping.

| Record | Age band in completed months | Possible sums with no printed standard-score row |
| --- | --- | --- |
| 1 | 0-3 | 111, 113-127 |
| 1 | 4-6 | 20, 111, 113-130 |
| 1 | 7-9 | 15-20, 111, 113-124 |
| 1 | 10-12 | 9-20, 111, 113-116 |
| 1 | 13-18 | 9-20 |
| 1 | 19-24 | 12-20 |
| 1 | 25-30 | 12-20 |
| 1 | 31-36 | 12-20 |
| 2 | 37-48 | 12-28, 99-102 |
| 2 | 49-60 | 8-28 |
| 2 | 61-71 | 12-28 |

The script computed the sums by combining the printed scaled choices across the seven domains in each age grid.

## Cells rechecked for scan artifacts

| Score booklet page | Age band | Domain | Scaled score | Reading | Reason for recheck and result |
| --- | --- | --- | --- | --- | --- |
| 2 | 4-6 months | Fine Motor | 7 | `2` | A small speck sits to the left of the digit. The 5x crop shows a clear `2`. |
| 3 | 13-18 months | Social Emotional | 7 | `11` | A dot trails the digits. The 5x crop shows two ones and a stray speck. |
| 3 | 19-24 months | Fine Motor | 7 | `-` | A speck sits to the left of the centered hyphen. The 5x crop shows the hyphen clearly. |
| 3 | 19-24 months | Expressive Language | 16 | `21` | A dot trails the digits. The 5x crop shows `21` clearly. |
| 3 | 31-36 months | Expressive Language | 4 | `16` | The upper stroke of the second digit is faint. The 10x crop shows the lower loop and remaining stroke of the `6`. Adjacent values are `15` at scaled 3 and `17` at scaled 6. |
| 6 | 4.1-5.0 years | Fine Motor | 7 | `7` | A mark sits left of the digit. The 5x crop shows a clear `7`. |

All readings were resolved by the rechecks.

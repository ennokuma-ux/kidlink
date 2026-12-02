# KidLink expert system design

KidLink reads school records and applies rules to suggest actions for a Child Development Worker (CDW). The CDW sees the records behind each suggestion and can accept it or dismiss it with a reason. Any follow-up with a family, referral, or second-tier evaluation remains a staff decision.

## What the system reads

| Fact family | Records and evidence |
| --- | --- |
| ECCD results | The child's two latest finalized evaluations, including their dates and IDs, scaled and standard scores, and published interpretation bands. Rules can see a change in a domain or a low score that persists on or after the earlier band's monitoring date. Monitoring dates use calendar months. |
| Attendance | Submitted marks on school days in the child's active school year. The calendar skips weekends and closures. An unmarked or non-absent day breaks an absence streak. The rate counts late as present and excludes excused days. |
| Evaluation schedule | The same due-date calculation as the ECCD roster. A missed Record 1 window uses that window's final eligible day. The evidence includes the due date and the day the rules ran. |
| Games | Recent completed levels in each topic, with their level records and dates. Accuracy divides correct answers by the total plus recorded mistakes for each level and averages those results. |

The ECCD Council's published bands supply the monitoring intervals. The rule file records the printed referral limits. A consistency test compares those rules against the scorer's band-based referral decision. Draft evaluations, legacy ECCD observations, and draft attendance sheets do not supply facts.

## How the rules run

The engine starts with the child's recorded facts. It checks every active rule against those facts, once for the child or once per applicable domain or topic. Every IF condition must match. A missing or null value never matches. After each pass, newly matched rules can add facts to working memory. The next pass can use those new facts. For example, a low ECCD score asserts that supervisor reporting is recommended. LINK-01 then checks whether that fact and a low attendance rate occur together. The engine stops when no new rule fires or it reaches the configured pass limit.

Finalizing an ECCD evaluation checks that child after the transaction commits. Publishing a sheet checks its children after commit. The nightly command and the Super Admin's rate-limited manual button check enrollments in the active school year in batches. Both the rule evaluation and the persistence run synchronously.

## What gets saved and reviewed

A pending recommendation is unique to the child, rule, subject, and school year. A repeat run refreshes its explanation with the latest evidence. The record keeps the rule version and text, condition values, source records, and any rules that produced derived facts. If the conditions stop matching on a later run for the child, the pending record is resolved and kept in history.

The CDW can accept a pending recommendation and optionally write a note, or dismiss it with a required reason. A decision suppresses a repeat until the evidence changes. For a consecutive-absence recommendation, additional days in the same streak refresh the evidence while a new streak can produce a new recommendation. When the rule has no stable evidence key, a configurable snooze interval applies. The audit log records decisions, manual runs, and activation changes. The Super Admin can read all recommendations and toggle rules. Parents have no access to the recommendation pages.

## Adding a rule

Add a unique code and a version to `database/data/expert/rules.json`. Specify its source, status, severity, supported scope, conditions, and actions. For a new fact, add its definition and evidence to the relevant provider. Increment the version when editing a rule and add tests for the boundary and any derived facts. Synchronize the data with `kidlink:expert-sync` and regenerate [the Appendix L rule base](rule-base.md) with `kidlink:expert-rules-doc`. Removed codes become inactive and operator activation choices are preserved when a rule is synchronized.

The seven draft rules require review by a CDW and an ECCD expert. The rule texts currently have English only. Filipino and Hiligaynon use the English fallback, and the interface translations for these two locales are placeholders.

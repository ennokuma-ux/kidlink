@AGENTS.md

## Working agreement for Claude

### Codex is the programmer

Run Codex from this folder with the task prompt in a file passed on stdin:

```bash
codex exec -m gpt-6.2-sol -c model_reasoning_effort='"xhigh"' -s <read-only|workspace-write> --skip-git-repo-check -C <this folder> -o <result.md> - < task.md
```

- Use `-s read-only` for analysis and `-s workspace-write` for code.
- Codex reads `AGENTS.md` on its own, so the rules reach it without being pasted into the prompt.
- The revision plan is the shared doc "KidLink Revision Plan" (https://claude.ai/artifact/SmGu8K7FZhpRRfcCzfMRs5). Each Codex task maps to one phase or sub-phase of that plan. Codex cannot open the doc, so the prompt must include that phase's full spec.

### Work split (to save Claude usage)

| Codex (`gpt-6.2-sol`, `xhigh`) | Claude |
|---|---|
| Bulk reading and summarizing of the codebase | Plans and task specs |
| All code, scripts, migrations, and tests | Reviews Codex output and spot-checks its claims against the source |
| Mechanical refactors across many files | Runs the tests, `php -l`, and the em dash check |
|  | Small edits of a few lines, plus rule and doc files |
|  | Explanations and reports to the user |

Claude writes code itself only when Codex is unavailable or fails, or when the change is a few lines.

### Style, in short

- Every function has exactly one comment, one line long (`AGENTS.md`, section 1).
- Never use em dashes in code or in any text, replies included.

---
name: approval-checklist
description: Write and post the approval checklist on a merge or pull request: every commit's claim paired with its evidence and a one-step check for the approver. Use after opening an MR or PR, after every push to one, when asked for "the checklist", "approval comment" or "what should I verify", and before asking the owner to approve. Never approves.
---

# Approval checklist

The checklist is a comment on the MR that lets the owner approve by confirming a list instead of re-deriving the change. It is never an approval: agents never approve, 👍 or merge (see `docs/standards/branching-and-git-workflow.md` § Approval checklist).

## When

- Right after opening an MR, before asking for approval.
- Again after every push to it: a checklist names the head commit it was written against, and a new head makes it stale.

## Steps

1. **Collect the commits.** `git fetch` then `git log --no-merges --format='%h %s%n%b' origin/<target>..origin/<branch>`. For a stacked MR, use the branch it targets, not the trunk.
2. **List every claim.** Each commit message line that says the change does something is a claim. A claim a later commit supersedes is noted, not dropped.
3. **Find evidence for each claim, now.** Run the check; do not quote one from memory or an earlier session.
   - Run the gate against **the branch's own code**: a temporary worktree at `origin/<branch>`. A shared virtualenv, `vendor/` or editable install may import another branch's code and give false results; point the run at the worktree's sources.
   - Evidence is a command and its result, a test name that passes, a file and line, or a URL that answers. "Looks right" is not evidence.
   - Read the latest pipeline's jobs. Name a job that fails by design (`require-approval` before sign-off) as such; any other failure is reported with its cause.
4. **Give each claim a one-step check** the owner can run or open: a command, a test selector, a file to read, a job log.
5. **Say what was not verified and why**, the decisions only the owner can make, and anything left for later (including problems found while checking).
6. **Post it** as a comment, never as an approval:
   - GitLab: `glab mr note <iid> --message "$(cat checklist.md)"`
   - GitHub: `gh pr comment <number> --body-file checklist.md`
7. **Check the text before posting:** a public repo's comment carries no private names, hosts, plans or local paths.

## Format

```
## Approval checklist (prepared by <agent>; not an approval)

Head: `<sha>` on `<branch>` -> `<target>`. Written <date>. <Stack order if stacked.>

### What each commit says, and the evidence
| Commit | Claim | Evidence | Check it yourself |
|---|---|---|---|

### Checks run
| Check | Result |
|---|---|

### Not verified
### Decisions for you
### Left for later
### To approve
<Approve or 👍, retry require-approval if no webhook does it, merge when green.>
```

## Rules

- A claim without evidence is marked **unverified**; it is never left out or softened.
- A failing check is reported as failing. If it turns out to be your setup, say what you re-ran and the result.
- Write it fresh for this MR. Do not paste from a previous checklist without re-running its checks.

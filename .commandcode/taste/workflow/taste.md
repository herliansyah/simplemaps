# Taste — Git & Workflow

- Expects the agent to run git operations directly (stage relevant files and commit) when asked, e.g. "commit git" / "komitkan" — not just describe how to do it. Confidence: 0.9
- Works on Windows (cmd.exe / Laragon); shell heredocs are not supported, so multi-line commit messages should be written to a temp file and passed with `git commit -F`, or use `-m` flags. Confidence: 0.8
ventional Commits-style commit messages (e.g. `feat(ui): …`) with an Indonesian subject, body lines kept to ≤72 chars, and a `## File yang Diubah` section listing every changed file; the format is verified before committing. Confidence: 0.6
- Prefers staging only the relevant files explicitly rather than blanket `git add -A`, so tool-specific files (e.g. `.commandcode/settings.json`) never get swept into feature commits; explicitly confirmed when a later commit staged files individually "sesuai preferensi". Confidence: 0.8

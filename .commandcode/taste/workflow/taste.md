# Taste — Git & Workflow

- Expects the agent to run git operations directly (stage relevant files and commit) when asked, e.g. "commit git" / "komitkan" — not just describe how to do it. Confidence: 0.9
- Works on Windows (cmd.exe / Laragon); shell heredocs are not supported, so multi-line commit messages should be written to a temp file and passed with `git commit -F`, or use `-m` flags. Confidence: 0.8
ventional Commits-style commit messages (e.g. `feat(ui): …`) with an Indonesian subject, body lines kept to ≤72 chars, and a `## File yang Diubah` section listing every changed file; the format is verified before committing. Confidence: 0.6
- Prefers feature commits not to sweep tool-specific files (e.g. `.commandcode/settings.json`) into the commit via blanket `git add -A`; accidental staging of such files was flagged as something to fix. Confidence: 0.5

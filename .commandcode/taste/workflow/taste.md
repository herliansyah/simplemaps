# Taste — Git & Workflow

- Expects the agent to run git operations directly (stage relevant files and commit) when asked, e.g. "commit git" — not just describe how to do it. Confidence: 0.8
- Works on Windows (cmd.exe / Laragon); shell heredocs are not supported, so multi-line commit messages should be written to a temp file and passed with `git commit -F`, or use `-m` flags. Confidence: 0.8

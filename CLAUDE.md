# CLAUDE.md — AI Assistant Guide for Certificates

This file provides context and conventions for AI assistants (Claude Code and others) working in this repository.

---

## Project Overview

**Repository:** `jalexiscv/Certificates`
**Owner:** Jose Alexis Correa Valencia (jalexiscv@gmail.com)
**Purpose:** Certificate management project (details to be established as the project evolves)

> **Current Status:** This is a freshly initialized repository. As of 2026-02-26, the only file present is `README.md` with a placeholder title. All structure, stack, and conventions below should be treated as baseline guidance that grows with the project.

---

## Repository Structure

```
Certificates/
├── CLAUDE.md       # This file — AI assistant guide
└── README.md       # Project description (currently a placeholder)
```

As code is added, update this section to reflect the actual directory layout.

---

## Technology Stack

No stack has been committed yet. When one is chosen, document it here. Common candidates for a certificate management project include:

- **Backend:** PHP (CodeIgniter/Laravel), Python (Django/FastAPI), or Node.js (Express)
- **Frontend:** HTML/CSS/JS, Vue, or React
- **Database:** MySQL, PostgreSQL, or SQLite
- **Auth/PKI:** OpenSSL, Let's Encrypt, or a dedicated PKI library

Update this section when dependencies are added.

---

## Git Workflow

### Branches

| Branch | Purpose |
|--------|---------|
| `main` | Stable production-ready code |
| `master` | Legacy default (maps to `main`) |
| `claude/<session-id>` | AI-assisted feature/fix branches |

### Branch Naming Conventions

- AI-generated branches must follow: `claude/<description>-<session-id>`
- Feature branches: `feature/<short-description>`
- Bug fix branches: `fix/<short-description>`
- Hotfix branches: `hotfix/<short-description>`

### Commit Messages

Use the imperative form, present tense:

```
Add certificate generation endpoint
Fix expiry date validation logic
Update CLAUDE.md with stack details
```

- Keep the first line under 72 characters
- Add a blank line then a body for complex changes
- Reference issue numbers where applicable: `Fixes #42`

### Push Rules

- **Always** push to the designated `claude/` branch, never directly to `main`
- Use: `git push -u origin <branch-name>`
- If push fails due to network errors, retry up to 4 times with exponential backoff (2s, 4s, 8s, 16s)
- Never force-push to `main` or `master`
- Never skip hooks: avoid `--no-verify`

---

## Development Conventions

### General Principles

1. **Minimal changes** — only modify what is directly requested or clearly necessary
2. **No over-engineering** — avoid premature abstraction, feature flags, or hypothetical future requirements
3. **Security first** — validate at system boundaries; avoid SQL injection, XSS, command injection, and other OWASP Top 10 issues
4. **Reversibility** — prefer reversible actions; confirm before destructive operations
5. **No guessing URLs** — never generate or guess external URLs unless confident they are programming references

### File Operations

- Prefer editing existing files over creating new ones
- Do not create documentation (`.md`) files unless explicitly requested
- Do not add comments or docstrings to unchanged code
- Delete unused code completely rather than leaving commented-out stubs

### Security Considerations (Certificate Domain)

Given this is a certificates project, pay special attention to:

- **Private key handling** — never log, commit, or expose private keys or secrets
- **`.env` files** — must be in `.gitignore`; never commit credentials
- **Certificate validation** — always validate expiry, chain of trust, and revocation status
- **Crypto algorithms** — prefer modern algorithms (RSA 2048+, ECDSA P-256+, SHA-256+); avoid MD5, SHA-1, RC4

---

## Testing

No tests exist yet. When tests are added:

- Document the test framework here
- Run all tests before committing
- Do not mark tasks complete if tests are failing

---

## CI/CD

No CI/CD pipeline is configured. When one is added:

- Document the pipeline here (GitHub Actions, GitLab CI, etc.)
- Include how to trigger builds and where to check results

---

## Environment Setup

No setup steps exist yet. When the project is bootstrapped, document:

1. Prerequisites (language runtimes, tools)
2. Dependency installation commands
3. Environment variable requirements (`.env.example`)
4. Database setup / migrations
5. How to run locally

---

## AI Assistant Notes

- Read files before suggesting changes
- Do not batch completions — mark each task done immediately after finishing
- Confirm before any destructive git operations (reset, force-push, branch deletion)
- Use dedicated tools (Read, Edit, Write, Glob, Grep) rather than shell equivalents
- Do not push to branches other than the designated `claude/` branch without explicit user approval
- Keep this file up to date as the project evolves

---

*Last updated: 2026-02-26 — initial creation on empty repository*

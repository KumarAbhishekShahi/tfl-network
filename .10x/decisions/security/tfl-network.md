# Security
Threats: credential stuffing → throttle; CSRF → token on all POST + header for fetch; SQLi → prepared statements only (dynamic identifiers are code constants); XSS → e() everywhere + CSP; malicious upload → getimagesize + GD re-encode + random name + engine off; open redirect → intended URL must start with a single "/"; CSV formula injection guarded; session fixation → regenerate on login; secrets → config outside web root and git-ignored.
Residual: 'unsafe-inline'/'unsafe-eval' in CSP (needed by inline page scripts and vis/mermaid); single-user, no 2FA (phase 2).

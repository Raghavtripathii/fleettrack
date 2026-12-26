# FleetTrack Security Guide

## Security Overview

FleetTrack is a PHP 8.3 and MySQL 8.4 fleet tracking application.
This document maps implemented controls to OWASP risks and provides a
manual security verification checklist.

## Security Headers

Configured in public/.htaccess:

- Content-Security-Policy
- X-Frame-Options: DENY
- X-Content-Type-Options: nosniff
- Referrer-Policy: strict-origin-when-cross-origin
- Permissions-Policy

CSP permits inline scripts and styles for compatibility with existing UI.
Replace unsafe-inline with nonces or hashes as the frontend is hardened.

## OWASP Top 10 Mapping

| OWASP Risk | FleetTrack Controls | Verification |
|---|---|---|
| A01 Broken Access Control | Session authentication, device authentication, assigned vehicle checks | Try accessing another user's or vehicle's records |
| A02 Security Misconfiguration | Apache security headers, disabled directory listing, environment configuration | Inspect response headers and exposed files |
| A03 Injection | PDO prepared statements, parameterized queries | Test SQL injection strings in login and filters |
| A04 Insecure Design | Device ownership validation, API request limits, ping validation | Submit invalid IMEI and excessive requests |
| A05 Security Misconfiguration | CSP and other security headers | Check headers using browser DevTools or curl |
| A06 Vulnerable Components | Composer dependencies | Run composer audit |
| A07 Authentication Failures | Password hashing, login protections, device key validation | Test invalid login and API keys |
| A08 Software/Data Integrity | Git version control, CI and automated tests | Run lint, PHPUnit and PHPStan |
| A09 Logging and Monitoring | Audit logs, login attempts, device request records | Verify failed actions are logged |
| A10 SSRF | No general-purpose URL fetch endpoint documented | Review any future URL-fetching features before release |

This mapping is a review guide, not a certification or guarantee that every
OWASP category is fully mitigated.

## Security Self-Test Checklist

### SQL Injection
- [ ] Enter `' OR 1=1 -- ` in login and search fields.
- [ ] Verify authentication is not bypassed.
- [ ] Verify no SQL errors or database details appear in responses.
- [ ] Confirm database queries use prepared statements.

### Cross-Site Scripting (XSS)
- [ ] Submit `<script>alert(1)</script>` into vehicle and driver text fields.
- [ ] Confirm the payload is escaped when displayed.
- [ ] Verify CSP is present in HTTP responses.
- [ ] Check dashboard, reports and alert pages.

### CSRF
- [ ] Verify state-changing forms require CSRF tokens.
- [ ] Attempt a POST without a token.
- [ ] Verify logout, user creation, vehicle updates and alert acknowledgement.
- [ ] Verify API device authentication is separate from browser session authentication.

### IDOR / Access Control
- [ ] Attempt to view another vehicle using a modified record ID.
- [ ] Attempt to edit or assign another user's resources.
- [ ] Confirm access is checked server-side, not only in the UI.
- [ ] Confirm devices can only report their authenticated IMEI and assigned vehicle.

### Brute Force
- [ ] Attempt repeated invalid login requests.
- [ ] Verify login throttling or monitoring is effective.
- [ ] Verify device API request limits return HTTP 429 when exceeded.
- [ ] Verify disabled devices are rejected.

### API Key Abuse
- [ ] Submit a missing device key.
- [ ] Submit a malformed or incorrect key.
- [ ] Submit a key for an inactive device.
- [ ] Submit a key for an unassigned device.
- [ ] Confirm API keys are never printed in logs or committed to Git.
- [ ] Rotate a device key and verify the old key no longer works.

## Operational Security

- Keep .env out of version control.
- Use unique, strong database passwords.
- Use HTTPS in production.
- Keep PHP, Apache, MySQL and Composer dependencies patched.
- Disable APP_DEBUG in production.
- Back up databases and test restoration.
- Do not run load tests against production without approval.
- Review logs for authentication failures and unusual API traffic.

## Reporting

Report security problems privately to the project maintainer.
Do not publish credentials, personal data or exploitable details in public issues.

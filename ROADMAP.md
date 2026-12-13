# Hirelane upgrade path

Reuse PHP 8.2, server-rendered templates, PDO, session authentication, CSRF forms, the existing job/application relationship and activity timeline. Keep interview RSVP, account ownership and private attachments. The static demo cannot test these permissions.

1. Extend the schema additively. Separate privileged sign-in, enforce staff capabilities and log changes.
2. Add opt-in talent profiles, portfolio records, CV versions and reusable company identity.
3. Add approval and job details, discovery, history, candidate sourcing and invitations. Applications must remain explicit.
4. Deliver participant-restricted messages over server-sent events, extend ATS reporting and retain interview history.
5. Connect moderation, CMS, support, revenue and plan enforcement to the same database.
6. Validate isolated sessions and role boundaries. Verify actual providers in staging before enabling commercial traffic.

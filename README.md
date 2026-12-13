# Hirelane v3 | PHP recruitment marketplace

## InfinityFree deployment

See [the first installation and GitHub update guide](deploy/README.md) for hirelane.rf.gd. The local demo accounts never ship in the release archive.

## Quick start on Windows

1. Extract the entire ZIP to a private directory such as Documents. Keep it outside htdocs and public_html.
2. Install PHP 8.2+ with PDO SQLite and sessions, or use XAMPP with PHP 8.2+. The launcher checks C:\xampp\php\php.exe and otherwise uses php on PATH.
3. Double-click Start-Windows.bat. Keep the terminal open and visit http://127.0.0.1:8080/ in your browser. Linux and macOS users can run sh start.sh. Ctrl+C stops the server.
4. A local demo database is created at storage/demo.sqlite on first visit. It persists across restarts. The demo needs no Composer, Node.js or separate database server. If the port is busy, edit the launcher and use the matching port.

| Role | Path | Email |
| --- | --- | --- |
| Candidate | /?p=login | seeker@example.test |
| Employer | /?p=login | employer@example.test |
| Super Admin | /?p=stafflogin | admin@example.test |

All demo passwords are Demo@12345. The admin account only signs in on the dedicated staff page. Use separate browser profiles for simultaneous logins. Never expose demo mode on the internet. Use fictional information in the demo. Email verification and recovery messages for local testing are written to storage/demo-mail.txt.

## Test the two-way workflow

- Employer opens Find candidates, searches Figma and opens Aarav's profile. Select an open Pixelcraft job and send a personal invitation.
- Candidate opens Invitations and accepts. Applications remains empty until the candidate opens the job and submits the form. Try Messages from the invitation. Open the conversation in both sessions to test delivery and read receipts.
- Employer opens Applicants, views the submission and selects Interview. Add a future time in IST and a location or meeting link. Candidate opens Interviews to respond or import an ICS event. The estimate for a calendar event is 30 minutes.
- Use Profile for core fields and Career profile for education, positions, skills, projects, certificates, photo, default CV and privacy. New profiles are excluded from search by default. Recruiter search results are scoped to the employer for 30 days. Explicit applications grant that employer profile access. Do not include private information in public free-text fields.
- New employer accounts must save their location, company description and website in Profile, then submit Company details. A reviewer uses Admin panel → Companies → Review. The demo employer already has two open vacancies. Close one before publishing, or change the subscription as owner. Open and pending/scheduled slots count toward the cap. Calendar-month usage resets in IST. Changing company identity requests a fresh review.
- The owner can change approval requirements, modify pricing and limits, create coupons, edit pages and articles, resolve reports, assign staff and inspect activity. In Staff, use separate non-public addresses for delegated accounts. Reviewer and recruiter seats are separate from administrative staff. Add an existing employer under Team and assign an application to grant limited team access.
- CMS articles support a formatting toolbar and safe text markup. Save a draft, preview it and publish or schedule it. Public paths include /blog, /blog/your-slug, /pricing, /employers/pricing and /sitemap.xml. A published Page appears in the footer. Create a Category and use its title as the category field. The email template slug activity-update supports {{name}} and {{message}}.
- Billing starts with a configurable free plan. With checkout disabled, choosing paid access creates a support request. An authorized staff member can grant or change access under Subscriptions. Payment redirects cannot activate a plan.

## Deployment and migration

- This release is a development build. Review STATUS.md before going live. Use PHP 8.2+, PDO MySQL or SQLite, sessions and a writable storage directory outside the document root. Enable file uploads with upload_max_filesize at least 2M and post_max_size at least 4M. Keep display_errors off. Apache needs mod_rewrite and permission to read public/.htaccess, or configure equivalent routing to public/index.php. Serve only public/. Never serve the project root or the built-in demo server on the public internet.
- First back up the full database and storage/ together. Stop writes. For an upgrade preserve the existing storage/ directory and configuration. Copy the new code and run php install.php from the private root. This adds tables and initializes plans. The installer can print Already installed after completing a migration. Check any legacy accounts with role admin before migration because pre-v3 administrator accounts are provisioned as Super Admin. Existing companies must complete missing data. Demo migrations happen automatically. Restore both database and files together for rollback.
- For a clean production install use a fresh empty database, no demo files, and leave HIRE_DEMO unset. Set HIRE_URL to the full HTTPS origin without trailing slash. Default production storage is storage/portal.sqlite. Run php install.php in a private terminal and enter your owner email and a unique 12–72 character password. Entry is visible in the terminal. Sign in at /?p=stafflogin and enroll an authenticator under Security. Keep the authenticator secret and recovery mailbox protected. No default owner password is assigned outside demo.
- For MySQL 8 create an empty utf8mb4 database. Set HIRE_DSN=mysql:host=localhost;dbname=hirelane;charset=utf8mb4, HIRE_USER and HIRE_PASSWORD in the server environment, including web, CLI and cron. The installer translates auto-increment syntax. Do not import schema.sql directly for MySQL. Secrets are read via getenv. There is no automatic .env loader.
- Run php cron.php every minute with production database settings for timed job publishing, expiry and interview reminders. Scheduled CMS content is filtered on each request. For concurrent production messaging use multiple PHP-FPM workers and disable response buffering for ?p=stream. Messages are stored in SQL. EventSource streams are bounded to 20 seconds and reconnect. The single-worker PHP development server uses short reconnecting streams so writes can run. Other pages check a revision endpoint every five seconds and defer refresh during edits.
- Use regular encrypted backups and a tested restore process. Restrict access to the runtime DB, upload directory, mail outbox and logs. Remove unused files under a documented retention policy only after checking links from applications, messages and profiles.

## Optional providers

Enable only on staging after reviewing configuration. Real external credentials and test transactions were not available.

| Feature | Server setup |
| --- | --- |
| Verification and recovery | HIRE_FROM, HIRE_URL and working PHP mail transport. Configure SPF/DKIM at your provider. |
| Google sign-in | PHP cURL, GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET. Register HIRE_URL/?p=google as callback. Available for an existing email-confirmed nonstaff account without local two-factor authentication. |
| Mobile verification | PHP cURL, TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN and TWILIO_VERIFY_SID. Save an international phone number first. Use a test service and provider spending limits. |
| Résumé text | PHP Zip for DOCX. Optional composer install --no-dev in the private project root enables smalot/pdfparser. Review parser dependencies and isolate document processing before accepting untrusted files. Legacy DOC is download only. |
| Writing assistance | PHP cURL, OPENAI_API_KEY and OPENAI_MODEL supporting the Responses API. Tools sends only the facts provided after opt-in. Five successful requests per user per day. |
| Stripe test checkout | STRIPE_SECRET and STRIPE_WEBHOOK_SECRET. Endpoint HIRE_URL/?p=webhook&provider=Stripe. Subscribe to checkout.session.completed, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed and checkout.session.expired. |
| Razorpay test checkout | RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET and RAZORPAY_WEBHOOK_SECRET. Endpoint HIRE_URL/?p=webhook&provider=Razorpay. Use payment_link.paid, payment_link.expired and payment_link.cancelled. |

Select one provider under Settings only after installing PHP cURL and configuring HTTPS, sandbox credentials and webhook delivery. Checkout covers one monthly or annual prepaid term in INR. Payment records store paise. Validate gateway configuration and signed event fixtures in your test account first. Confirm amount, currency, order linkage and replay behavior. Leave checkout Off until the commercial and operational gaps in STATUS.md are addressed.

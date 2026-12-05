# Talent Freelancer

A free jobs and freelance marketplace for https://talentfreelancer.com, written in plain PHP and MySQL. It uses no frameworks and needs no Composer.

## Requirements
- PHP 7.4 or newer, with the PDO MySQL extension (most cPanel hosts have this)
- MySQL 5.7+ or MariaDB 10.3+
- Apache. The `.htaccess` files handle security, HTTPS and the sitemap URL.

## Run on your Mac (local testing)
```bash
brew install php mysql
cd "/Volumes/ESD-ISO/Talent Freelancer" && ./run-local.sh
```
Then open http://localhost:8000. The first run also creates a local admin login: `hello@talentfreelancer.com` / `Admin@12345`. The script starts MySQL, creates and imports the database, and writes `config.local.php`, which is for your Mac only. **Do not upload `config.local.php` to the live server.**

## Going live
See **[DEPLOY.md](DEPLOY.md)** for the full step-by-step guide: upload, database, email/SMTP, CAPTCHA, Google/LinkedIn login, cron jobs, backups and Google Search Console.

## Install (cPanel or any shared host)
1. **Create a database.** In cPanel, open *MySQL Databases*. Create a database and a user, then give the user ALL PRIVILEGES on the database.
2. **Import the schema.** In *phpMyAdmin*, select the database, go to *Import* and choose `database.sql`.
3. **Configure the site.** Edit `config.php` and set `DB_NAME`, `DB_USER` and `DB_PASS`. `SITE_URL` and `SITE_EMAIL` are already set.
4. **Upload the files** to `public_html/`. Upload every file except this README. `.htaccess` files are hidden, so make sure they are included.
5. **Make uploads writable.** `uploads/avatars/` must be writable by PHP. Permissions of 755 usually work; use 775 if needed.
6. **Turn on SSL.** Enable it in cPanel (*SSL/TLS Status* → AutoSSL). The site redirects all traffic to HTTPS.
7. **Create the admin account.** Choose one:
   - **With Terminal or SSH access**, run:
     ```
     php create-admin.php hello@talentfreelancer.com "YourStrongPassword" "Your Name"
     ```
   - **With phpMyAdmin only:** register a normal account on the site, then run:
     ```sql
     UPDATE users SET role = 'admin' WHERE email = 'hello@talentfreelancer.com';
     ```
   After you log in, the **Admin Dashboard** appears in the menu.
8. **Set up email.** In cPanel, create the mailbox `hello@talentfreelancer.com`. Contact-form messages are saved in the admin panel and also emailed to it.
9. **Submit the sitemap.** In Google Search Console, submit `https://talentfreelancer.com/sitemap.xml`.

## How it works
There are three dashboards:

| Role | What they do |
|---|---|
| **Admin** | Approves or rejects companies, jobs and candidate profiles, and can edit any of them. Manages users (suspend or delete), reads reports and contact messages, and follows a full activity log. The approval switches are in Settings. |
| **Employer** | Registers a company (with logo, details and contact privacy) and waits for admin approval. Then posts **unlimited** jobs; each new or edited job is reviewed by an admin before it goes live. Reviews applicants, downloads resumes, shortlists, hires and messages candidates. |
| **Job seeker / student** | Builds a profile with a guided builder (photo, headline, summary, skills, experience, education, languages, availability, links, PDF resume). The profile appears in Find Talent after admin approval. Applies to jobs and tracks each application's status. |

**Approval flow:** a company, job or profile is submitted, appears in the Admin → Approvals queue, and the admin approves it (it then becomes public) or rejects it with a reason. The user is notified either way and can fix the item and re-submit.

**Contact privacy:** company email and phone are hidden by default, and the employer can switch each one on separately. A candidate's phone and email are shown only to admins and to employers the candidate has applied to.

**Everything is free.** There are no packages, no limits on job posts, and no fees for applying or viewing profiles.

## Features
| Area | What's included |
|---|---|
| Accounts | Separate sign-up for Job Seeker and Employer (with company details), log in and out, change password, delete account |
| Admin panel | Overview stats and a 14-day chart, approval queue (with bulk approve), companies, job seekers, employers, jobs, applications, reports, contact messages, activity log, approval settings |
| Companies | Public company pages with a ✔ Approved badge, logo, about section, open jobs, and per-field email/phone visibility toggles. A companies directory |
| Jobs | Freelance projects plus full-time, part-time and contract jobs. Fields: category, skills, budget or salary, experience, remote/on-site/hybrid, deadline. Search, filters and sorting |
| Candidates | Guided profile builder with a strength meter, PDF resume (only logged-in employers and admins can open it), Find Talent directory (approved profiles only) |
| Hiring | Apply with a cover letter, bid and timeline. Shortlist, hire or decline. Contact applicants directly by email / WhatsApp / phone and schedule interviews in Google Calendar. Mark a job complete, then both sides leave reviews |
| Notifications | Bell icon with unread count, for approvals, applications, shortlisting and hiring |
| SEO | Meta and Open Graph tags, canonical URLs, dynamic `sitemap.xml`, `robots.txt`, FAQ structured data |
| Design | 3D animated hero, glass cards, dashboards, fully responsive, respects reduced-motion settings |

## Security
- Passwords are stored with `password_hash` (bcrypt)
- Every database query uses PDO prepared statements
- Every form has a CSRF token
- All output is escaped against XSS
- Sessions use secure, HttpOnly, SameSite cookies, and the session ID changes at login
- Login, sign-up, applications and reports are rate-limited
- Sign-up and contact forms have honeypot spam traps
- Image uploads are checked by their real MIME type and renamed at random. PHP cannot run inside `/uploads`
- Resumes cannot be opened by URL. They are served only through `resume.php`, after a permission check
- `/includes`, `config.php` and `database.sql` cannot be opened from the web

## Keeping it simple
The platform is only a listing board. It does **not** host chat, interviews, payments, gigs, company reviews or AI: users contact each other directly (email / WhatsApp / phone), and approval is a basic content check, not an identity or background check.

## More features
| Area | What's included |
|---|---|
| Email | SMTP sender built in (Brevo, Gmail or hosting mailbox): forgot/reset password, email verification, email notifications, and an Admin → Emails log |
| Security | Cloudflare Turnstile CAPTCHA on sign-up, contact and forgot-password forms; email verification is required before applying or posting jobs |
| SEO | URLs like `/job/12-junior-accountant`; Google for Jobs `JobPosting` data; Organization and WebSite data; canonical and Open Graph tags |
| Sharing | WhatsApp, LinkedIn, X, Facebook, Telegram and copy-link buttons on jobs, profiles and companies |
| Job alerts | Saved searches with a daily email digest (`cron/run.php`) and one-click unsubscribe |
| Social login | Google and LinkedIn sign-in (OpenID Connect) |
| Hindi | EN / हिं switcher; menu, home page, listings and auth pages are translated (`includes/lang-hi.php`) |
| Portfolio | Projects, images, links and certificates on candidate profiles |
| Analytics | Employer hiring funnel (views → applicants → shortlisted → hired), company page views, candidate profile views |
| PWA | Installable app, offline page, home-screen icon |
| Backups | `cron/backup.php` saves the database and uploads every day and keeps 14 days |

## Not included yet (suggested next steps)
- **Push notifications** to phones. This needs a Web Push library and VAPID keys.
- **Full Hindi translation** of the dashboards and admin panel.
- **File attachments** in proposals.
- **Portfolio gallery** on profiles.

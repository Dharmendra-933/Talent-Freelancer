# Going live on talentfreelancer.com

This guide is for a typical cPanel shared hosting account. It takes about 30–45 minutes the first time.

## 0. What you need
- Hosting with **PHP 7.4 or newer** (8.2+ recommended), MySQL/MariaDB, and Apache. In cPanel, use **MultiPHP Manager** to set PHP 8.3 for the domain.
- PHP extensions (normally on by default): `pdo_mysql`, `mbstring`, `curl`, `openssl`, `zip`, `iconv`.
- The domain `talentfreelancer.com` pointed at the hosting (nameservers or an A record).

## 1. Build the upload package (on your Mac)
```bash
cd "/Volumes/ESD-ISO/Talent Freelancer"
./scripts/make-release.sh          # creates ~/Desktop/talentfreelancer-release.zip
```
No Composer or extra libraries are needed on the server.

## 2. Upload
1. In cPanel, open **File Manager** and go to `public_html/`.
2. Upload `talentfreelancer-release.zip`, then right-click it and choose **Extract**. Delete the zip afterwards.
3. Click **Settings** in File Manager and tick **Show Hidden Files**, then check that `.htaccess` is present.
4. Set the permissions of `uploads/` and all its sub-folders to **755**. Use 775 if uploads fail.

## 3. Database
1. In cPanel, open **MySQL® Databases** and create the database (e.g. `user_talentfreelancer`) and a user with a strong password.
2. Give that user **ALL PRIVILEGES** on the database.
3. In **phpMyAdmin**, select the database, open **Import**, choose `database.sql` and click **Go**.
   (Upgrading an older install instead? Import the `migrate_v4.sql` … `migrate_v7.sql` files in order rather than `database.sql`.)

## 4. Configure `config.php`
Edit `public_html/config.php` in File Manager:

| Setting | What to put |
|---|---|
| `DB_NAME`, `DB_USER`, `DB_PASS` | From step 3 |
| `APP_SECRET` | Any long random string (40+ characters) |
| `MAIL_MODE` | Keep `smtp` |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` | See section 6 |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET` | See section 7 (optional but recommended) |
| `GOOGLE_*`, `LINKEDIN_*` | See section 8 (optional) |

Make sure **`config.local.php` is not on the server**. If it exists, the site would use your local Mac settings.

## 5. Admin account, SSL, first check
1. In cPanel, open **SSL/TLS Status** and run **AutoSSL** for the domain. The site forces HTTPS.
2. Create the admin account. Either:
   - with cPanel **Terminal** (or SSH):
     ```
     cd ~/public_html && php create-admin.php hello@talentfreelancer.com "YourStrongPassword" "Your Name"
     ```
   - or without Terminal: register on the site, then run this in phpMyAdmin:
     ```sql
     UPDATE users SET role='admin', email_verified_at=NOW() WHERE email='hello@talentfreelancer.com';
     ```
3. Open https://talentfreelancer.com, log in, and go to **Admin Dashboard → Settings**.

## 6. Email (required for password reset, verification and notifications)
Choose one of these:
- **Brevo (free, 300 emails/day):** create an account, open **SMTP & API → SMTP** and copy the login and SMTP key. Then set `SMTP_HOST` to `smtp-relay.brevo.com`, `SMTP_PORT` to `587` and `SMTP_SECURE` to `tls`. In Brevo, add `talentfreelancer.com` as a sender domain and add the DNS records it shows (SPF/DKIM) in cPanel **Zone Editor**.
- **Your hosting mailbox:** create `hello@talentfreelancer.com` in cPanel **Email Accounts**, then use the SMTP settings cPanel shows: usually your server host name, port `465` with `SMTP_SECURE` set to `ssl`, and the mailbox password.

Test it with **Forgot password** on the login page. Every email the site sends is listed in **Admin → Emails**, including any errors.

## 7. CAPTCHA (Cloudflare Turnstile – free)
1. Go to https://dash.cloudflare.com, open **Turnstile → Add widget**, and enter the domain `talentfreelancer.com`.
2. Copy the site key and the secret key into `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET`.

The register, contact and forgot-password forms are then protected.

## 8. Google / LinkedIn sign-in (optional)
- **Google:** in https://console.cloud.google.com, go to **APIs & Services → OAuth consent screen** and set it up (External, app name, support email). Then go to **Credentials → Create OAuth client ID** (type *Web application*) and add the redirect URI `https://talentfreelancer.com/oauth.php?provider=google`.
- **LinkedIn:** in https://www.linkedin.com/developers, create an app and add the product **Sign In with LinkedIn using OpenID Connect**. Under **Auth**, add the redirect URL `https://talentfreelancer.com/oauth.php?provider=linkedin`.

Put the client ID and secret into `config.php`. The buttons appear automatically.

## 9. Cron jobs (cPanel → Cron Jobs)
| Schedule | Command |
|---|---|
| Daily at 07:00 | `php /home/CPANELUSER/public_html/cron/run.php` – job alert emails and clean-up |
| Daily at 02:30 | `php /home/CPANELUSER/public_html/cron/backup.php` – database and uploads backup |

Replace `CPANELUSER` with your cPanel username. Backups are saved in `/home/CPANELUSER/backups/` (outside the website) and kept for 14 days. Also download a backup to your computer every week or so.

## 10. Google
1. In https://search.google.com/search-console, add the domain and verify it.
2. Submit `https://talentfreelancer.com/sitemap.xml`.
3. Test a live job page with https://search.google.com/test/rich-results. It should show a valid **Job posting**, which means your jobs can appear in Google for Jobs.

## 11. Go-live checklist
- [ ] HTTPS padlock shows, and `http://` redirects to `https://`
- [ ] `config.php` has `DEBUG` set to `false`, and `config.local.php` is not on the server
- [ ] Admin login works; the Settings switches are set the way you want
- [ ] Register a test seeker, and the verification email arrives
- [ ] Forgot password email arrives
- [ ] Post a test job as an employer, approve it as admin, and it appears on the site
- [ ] `https://talentfreelancer.com/includes/` and `/scripts/` show 404/403 (not files)
- [ ] Both cron jobs are added, and the first backup file appears in `~/backups`
- [ ] Sitemap submitted to Google

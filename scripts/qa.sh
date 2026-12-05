#!/bin/bash
# Talent Freelancer – automated end-to-end test of every role and feature.
# WARNING: resets the LOCAL database (talentfreelancer) to a fresh install. Never run against the live site.
# Usage: ./scripts/qa.sh            (local server must be running on http://localhost:8000)
export PATH="/opt/homebrew/bin:$PATH"
cd "$(dirname "$0")/.."
ROOT=$(pwd)
B=http://localhost:8000
W=$(mktemp -d)
cd "$W"
PASS=0; FAIL=0; FAILS=""
ok(){ if [ "$2" = "$3" ]; then PASS=$((PASS+1)); else FAIL=$((FAIL+1)); FAILS="$FAILS\n  ✗ $1 (expected '$3', got '$2')"; echo "  ✗ $1 (expected '$3', got '$2')"; fi; }
gt(){ if [ "$2" -ge "$3" ] 2>/dev/null; then PASS=$((PASS+1)); else FAIL=$((FAIL+1)); FAILS="$FAILS\n  ✗ $1 (expected >= $3, got '$2')"; echo "  ✗ $1 (expected >= $3, got '$2')"; fi; }
M(){ mysql -uroot talentfreelancer -N -e "$1" 2>/dev/null; }
tok(){ curl -s -b $1 -c $1 "$B/$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' -b $1 "$B/$2"; }
redir(){ curl -s -o /dev/null -w '%{redirect_url}' -b $1 "$B/$2" | sed "s#$B/##"; }
post(){ local j=$1 u=$2; shift 2; curl -s -b $j -c $j -o /dev/null -w '%{http_code} %{redirect_url}' "$@" "$B/$u" | sed "s#$B/##"; }
login(){ rm -f $1; local T=$(tok $1 login.php); post $1 login.php -d "csrf=$T&email=$2&password=$3" >/dev/null; }

# Test files: two small PNGs, a fake "PNG" containing PHP, and a minimal PDF
python3 - <<'PY'
import zlib, struct
def png(path, rgb):
    w = h = 64
    raw = b''.join(b'\x00' + bytes(rgb) * w for _ in range(h))
    ch = lambda t, d: struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
    open(path, 'wb').write(b'\x89PNG\r\n\x1a\n' + ch(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0)) + ch(b'IDAT', zlib.compress(raw)) + ch(b'IEND', b''))
png('t.png', (30, 120, 220)); png('t2.png', (220, 80, 60))
open('fake.png', 'w').write("<?php echo 'pwned'; ?>")
open('cv.pdf', 'wb').write(b'%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n')
PY

echo "== 0. Fresh install from database.sql =="
mysql -uroot -e "DROP DATABASE IF EXISTS talentfreelancer; CREATE DATABASE talentfreelancer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -uroot talentfreelancer < "$ROOT/database.sql"
(cd "$ROOT" && php create-admin.php hello@talentfreelancer.com "Admin@12345" "Site Admin" >/dev/null)
ok "tables created" "$(M "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='talentfreelancer'")" 18
ok "removed feature tables gone" "$(M "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='talentfreelancer' AND table_name IN ('messages','interviews','gigs','company_reviews','ai_usage')")" 0
ok "categories seeded" "$(M "SELECT COUNT(*) FROM categories")" 12

echo "== 1. Public pages (guest) =="
for u in "" jobs.php freelancers.php companies.php cv-templates.php "cv.php?demo=1" about.php contact.php safety.php terms.php privacy.php login.php register.php "register.php?type=employer" forgot-password.php sitemap.xml robots.txt manifest.json sw.js offline.html "?lang=hi"; do ok "guest GET /$u" "$(code cg "$u")" 200; done
for u in dashboard.php profile-edit.php notifications.php admin.php resume-import.php saved.php company-edit.php portfolio.php alerts.php "cv.php?id=1"; do ok "guest blocked /$u" "$(redir cg "$u" | cut -d? -f1)" login.php; done
ok "guest post-job -> register" "$(redir cg post-job.php | cut -d? -f1)" register.php
for u in messages.php interview.php gigs.php gig.php gig-edit.php ai.php company-review.php; do ok "removed page /$u" "$(code cg $u)" 404; done
for u in config.php config.local.php includes/functions.php cron/backup.php database.sql scripts/qa.sh; do r=$(code cg $u); [ "$r" = 403 -o "$r" = 404 ] && ok "protected /$u" 1 1 || ok "protected /$u" "$r" "403/404"; done
ok "404 job" "$(code cg 'job.php?id=999')" 404
ok "sitemap is XML" "$(curl -s $B/sitemap.xml | python3 -c 'import sys,xml.dom.minidom as m; m.parseString(sys.stdin.read()); print(1)' 2>/dev/null)" 1

echo "== 2. Registration, verification, login =="
T=$(tok cg register.php)
ok "rejects bad email" "$(curl -s -b cg -c cg -d "csrf=$T&account_type=seeker&name=X Y&email=bad&password=password123&agree=1" $B/register.php | grep -c 'valid email')" 1
ok "rejects short password" "$(curl -s -b cg -c cg -d "csrf=$T&account_type=seeker&name=X Y&email=a@b.com&password=123&agree=1" $B/register.php | grep -c 'at least 8')" 1
ok "requires terms" "$(curl -s -b cg -c cg -d "csrf=$T&account_type=seeker&name=X Y&email=a@b.com&password=password123" $B/register.php | grep -c 'accept the terms')" 1
ok "no CSRF -> 400" "$(curl -s -o /dev/null -w '%{http_code}' -d "account_type=seeker&name=X Y&email=a@b.com&password=password123&agree=1" $B/register.php)" 400
ok "honeypot" "$(curl -s -b cg -c cg -d "csrf=$T&account_type=seeker&name=Bot&email=bot@b.com&password=password123&agree=1&website_url=x" $B/register.php | grep -c 'Spam')" 1
T=$(tok ce 'register.php?type=employer')
ok "employer register" "$(post ce register.php -d "csrf=$T&account_type=employer&company_name=Sweet Bakes Pvt Ltd&industry=Food&website=https://sweetbakes.example&location=Pune, India&name=Rahul Mehta&phone=+91 98765 43210&email=rahul@sweetbakes.test&password=password123&agree=1")" "302 company-edit.php"
T=$(tok cg register.php)
ok "duplicate email" "$(curl -s -b cg -c cg -d "csrf=$T&account_type=seeker&name=Dup User&email=rahul@sweetbakes.test&password=password123&agree=1" $B/register.php | grep -c 'already exists')" 1
T=$(tok cs register.php)
ok "seeker register (XSS in name)" "$(post cs register.php -d "csrf=$T&account_type=seeker&name=Priya <script>alert(1)</script> Sharma&phone=9999911111&email=priya@test.com&password=password123&agree=1")" "302 profile-edit.php"
ok "verification email" "$(M "SELECT COUNT(*) FROM email_log WHERE to_email='priya@test.com' AND subject LIKE 'Verify your email%'")" 1
VLINK=$(M "SELECT body FROM email_log WHERE to_email='priya@test.com' ORDER BY id DESC LIMIT 1" | grep -o 'verify-email.php?token=[a-f0-9]*' | head -1)
ok "verify link" "$(redir cs "$VLINK")" dashboard.php
ok "priya verified" "$(M "SELECT email_verified_at IS NOT NULL FROM users WHERE email='priya@test.com'")" 1
M "UPDATE users SET email_verified_at = NOW() WHERE email_verified_at IS NULL"
T=$(tok cx login.php)
ok "wrong password" "$(curl -s -b cx -c cx -d "csrf=$T&email=priya@test.com&password=wrongpass1" $B/login.php | grep -c 'Incorrect email or password')" 1
login ca hello@talentfreelancer.com Admin@12345
ok "admin dashboard" "$(code ca admin.php)" 200

echo "== 3. Access control =="
ok "seeker -> admin 403" "$(code cs admin.php)" 403
ok "employer -> admin 403" "$(code ce admin.php)" 403
ok "seeker cannot post job" "$(redir cs post-job.php)" dashboard.php
ok "pending employer cannot post job" "$(redir ce post-job.php)" dashboard.php
ok "seeker cannot run admin actions" "$(code cs admin-action.php)" 403
gt "Approved wording (no Verified claims)" "$(curl -s $B/ | grep -c 'Approved companies')" 1
ok "no Verified claims on home" "$(curl -s $B/ | grep -c 'Verified')" 0

echo "== 4. Company approval =="
T=$(tok ca admin.php); post ca admin-action.php -d "csrf=$T&type=company&id=1&action=reject&note=Please add your website and logo" >/dev/null
ok "company rejected" "$(M "SELECT status FROM companies WHERE id=1")" rejected
gt "employer sees reason" "$(curl -s -b ce $B/dashboard.php | grep -c 'Please add your website and logo')" 1
T=$(tok ce company-edit.php)
ok "edit company + logo" "$(post ce company-edit.php -F "csrf=$T" -F "name=Sweet Bakes Pvt Ltd" -F "industry=Food" -F "company_size=11-50" -F "website=https://sweetbakes.example" -F "email=rahul@sweetbakes.test" -F "phone=+91 98765 43210" -F "location=Pune, India" -F "about=Family-run bakery chain with 6 outlets." -F "show_email=1" -F "logo=@t.png;type=image/png")" "302 dashboard.php"
ok "re-submitted as pending" "$(M "SELECT status FROM companies WHERE id=1")" pending
T=$(tok ce company-edit.php)
ok "fake image rejected" "$(curl -s -b ce -c ce -F "csrf=$T" -F "name=Sweet Bakes Pvt Ltd" -F "logo=@fake.png;type=image/png" $B/company-edit.php | grep -c 'Image must be')" 1
T=$(tok ca admin.php); post ca admin-action.php -d "csrf=$T&type=company&id=1&action=approve" >/dev/null
ok "company approved" "$(M "SELECT status FROM companies WHERE id=1")" approved
ok "email shown (toggle on)" "$(curl -s "$B/company.php?id=1" | grep -c 'rahul@sweetbakes.test')" 1
ok "phone hidden (toggle off)" "$(curl -s "$B/company.php?id=1" | grep -c '98765')" 0

echo "== 5. Jobs =="
T=$(tok ce post-job.php)
ok "post job" "$(post ce post-job.php --data-urlencode "description=We are hiring a junior accountant to manage daily bookkeeping, GST filing and invoices for our bakery chain." -d "csrf=$T&id=0&title=Junior Accountant (Tally %26 GST)&category_id=9&job_kind=fulltime&skills=Tally, GST, Excel&budget_type=fixed&budget_min=300&budget_max=500&experience=entry&location_type=onsite&location=Pune")" "302 job.php?id=1"
ok "pending job hidden" "$(code cg 'job.php?id=1')" 404
T=$(tok ce post-job.php); post ce post-job.php --data-urlencode "description=Earn money from home, just pay a small registration fee to start working with us today." -d "csrf=$T&id=0&title=Work from home data entry&category_id=8&job_kind=parttime&budget_type=fixed&experience=entry&location_type=remote" >/dev/null
T=$(tok ca admin.php); post ca admin-action.php -d "csrf=$T&type=job&id=2&action=reject&note=Jobs cannot ask applicants to pay" >/dev/null
ok "job 2 rejected" "$(M "SELECT status FROM jobs WHERE id=2")" rejected
T=$(tok ca admin.php); post ca admin-action.php -d "csrf=$T&type=job&ids[]=1&action=approve" >/dev/null
ok "job 1 live" "$(M "SELECT status FROM jobs WHERE id=1")" open
ok "pretty URL" "$(code cg 'job/1-junior-accountant')" 200
gt "listed on jobs.php" "$(curl -s $B/jobs.php | grep -c 'Junior Accountant')" 1
gt "JobPosting JSON-LD" "$(curl -s "$B/job/1-junior-accountant" | grep -c '"@type":"JobPosting"')" 1
gt "disclaimer on job" "$(curl -s "$B/job/1-junior-accountant" | grep -c 'only a listing platform')" 1
ok "SQL injection safe" "$(code cg "jobs.php?q=%27%20OR%201%3D1--%20&sort=budget%27")" 200
T=$(tok ce2 'register.php?type=employer'); post ce2 register.php -d "csrf=$T&account_type=employer&company_name=Other Co&name=Other Boss&email=other@co.test&password=password123&agree=1" >/dev/null
M "UPDATE users SET email_verified_at = NOW()"
ok "other employer cannot edit job" "$(code ce2 'post-job.php?id=1')" 403

echo "== 6. Candidate profile =="
T=$(tok cs profile-edit.php)
ok "save profile + photo + resume + entries" "$(post cs profile-edit.php -F "csrf=$T" -F "action=profile" -F "name=Priya Sharma" -F "phone=+91 99999 11111" -F "headline=B.Com Graduate | Accounts & GST" -F "location=Pune, India" -F "availability=immediate" -F "bio=Commerce graduate with internship experience in accounting." -F "skills=Tally Prime, GST Filing, MS Excel" -F "languages=English, Hindi" -F "email_notifications=1" -F "avatar=@t2.png;type=image/png" -F "resume=@cv.pdf;type=application/pdf" -F "exp[a][title]=Accounts Intern" -F "exp[a][company]=ABC Traders" -F "exp[a][type]=Internship" -F "exp[a][start]=2025-06" -F "exp[a][end]=2025-12" -F "edu[a][institution]=Pune University" -F "edu[a][degree]=B.Com" -F "edu[a][start_year]=2022" -F "edu[a][end_year]=2025")" "302 dashboard.php"
ok "XSS name replaced" "$(M "SELECT name FROM users WHERE id=3")" "Priya Sharma"
ok "entries saved" "$(M "SELECT COUNT(*) FROM experiences")$(M "SELECT COUNT(*) FROM educations")" 11
ok "profile pending + hidden" "$(code cg 'profile.php?id=3')" 404
T=$(tok ca admin.php); post ca admin-action.php -d "csrf=$T&type=profile&id=3&action=approve" >/dev/null
ok "profile public" "$(code cg 'talent/3-priya-sharma')" 200
ok "guest sees no phone" "$(curl -s "$B/talent/3-priya-sharma" | grep -c '99999')" 0
ok "guest sees no contact buttons" "$(curl -s "$B/talent/3-priya-sharma" | grep -c 'cb-mail')" 0
gt "in Find Talent" "$(curl -s $B/freelancers.php | grep -c 'Priya Sharma')" 1
for t in modern classic creative minimal; do ok "CV $t" "$(code cs "cv.php?t=$t")" 200; done
ok "employer (not applied) cannot open CV" "$(code ce 'cv.php?id=3')" 404

echo "== 7. Apply, hire, direct contact =="
T=$(tok cs 'job.php?id=1')
ok "apply" "$(post cs 'job.php?id=1' -d "csrf=$T&action=apply&job_id=1&cover_letter=I have completed an accounts internship and know Tally and GST filing well.&bid_amount=400&delivery_days=15")" "302 job.php?id=1"
ok "double apply message" "$(curl -s -L -b cs -c cs -d "csrf=$T&action=apply&job_id=1&cover_letter=Applying again to the same job just to test it." "$B/job.php?id=1" | grep -c 'already applied')" 1
ok "employer cannot apply" "$(curl -s -L -b ce2 -c ce2 -d "csrf=$(tok ce2 'job.php?id=1')&action=apply&job_id=1&cover_letter=I am an employer trying to apply to a job here." "$B/job.php?id=1" | grep -c 'Only job seeker')" 1
gt "employer sees Email button" "$(curl -s -b ce "$B/job.php?id=1" | grep -c 'cb-mail')" 1
gt "employer sees WhatsApp (91 added)" "$(curl -s -b ce "$B/job.php?id=1" | grep -c 'wa.me/919999911111')" 1
gt "Google Calendar interview link" "$(curl -s -b ce "$B/job.php?id=1" | grep -c 'calendar.google.com/calendar/render')" 1
ok "employer can now open CV" "$(code ce 'cv.php?id=3')" 200
gt "seeker sees company email contact" "$(curl -s -b cs "$B/job.php?id=1" | grep -c 'mailto:rahul@sweetbakes.test')" 1
T=$(tok ce 'job.php?id=1'); post ce proposal-action.php -d "csrf=$T&proposal_id=1&action=shortlist" >/dev/null
ok "shortlisted" "$(M "SELECT status FROM proposals WHERE id=1")" shortlisted
T=$(tok cs dashboard.php); post cs proposal-action.php -d "csrf=$T&proposal_id=1&action=accept" >/dev/null
ok "seeker cannot hire self" "$(M "SELECT status FROM proposals WHERE id=1")" shortlisted
T=$(tok ce 'job.php?id=1'); post ce proposal-action.php -d "csrf=$T&proposal_id=1&action=accept" >/dev/null
ok "hired" "$(M "SELECT status FROM proposals WHERE id=1")" accepted
T=$(tok ce 'job.php?id=1'); post ce proposal-action.php -d "csrf=$T&job_id=1&action=complete" >/dev/null
ok "completed" "$(M "SELECT status FROM jobs WHERE id=1")" completed
T=$(tok ce 'job.php?id=1'); post ce review.php -d "csrf=$T&job_id=1&reviewee_id=3&rating=5&comment=Excellent work" >/dev/null
T=$(tok cs 'job.php?id=1'); post cs review.php -d "csrf=$T&job_id=1&reviewee_id=2&rating=4&comment=Good employer" >/dev/null
ok "two reviews" "$(M "SELECT COUNT(*) FROM reviews")" 2
T=$(tok ce2 dashboard.php); post ce2 review.php -d "csrf=$T&job_id=1&reviewee_id=3&rating=1&comment=fake" >/dev/null
ok "stranger cannot review" "$(M "SELECT COUNT(*) FROM reviews")" 2
gt "seeker notifications" "$(M "SELECT COUNT(*) FROM notifications WHERE user_id=3")" 3
N=$(M "SELECT id FROM notifications WHERE user_id=3 ORDER BY id LIMIT 1")
ok "cannot open others' notification" "$(redir ce "notifications.php?open=$N")" ""

echo "== 8. Portfolio, job alerts =="
T=$(tok cs portfolio.php); post cs portfolio.php -d "csrf=$T&action=add&title=GST Filing Tracker&url=github.com/priya/gst-tracker&description=Excel tool" >/dev/null
ok "portfolio item" "$(M "SELECT url FROM portfolio_items")" "https://github.com/priya/gst-tracker"
T=$(tok cs jobs.php); post cs alerts.php -d "csrf=$T&action=create&q=Baker" >/dev/null
M "UPDATE job_alerts SET created_at = NOW() - INTERVAL 1 HOUR; UPDATE users SET email_notifications = 1"
T=$(tok ce post-job.php); post ce post-job.php --data-urlencode "description=We need an experienced baker for our new Kothrud outlet, morning shift, bread and cakes." -d "csrf=$T&id=0&title=Head Baker&category_id=12&job_kind=fulltime&budget_type=fixed&experience=expert&location_type=onsite&location=Pune" >/dev/null
JID=$(M "SELECT id FROM jobs WHERE title='Head Baker'")
T=$(tok ca admin.php); post ca admin-action.php -d "csrf=$T&type=job&id=$JID&action=approve" >/dev/null
ok "cron sends job alert" "$(cd "$ROOT" && php cron/run.php)" "Job alert emails sent: 1"

echo "== 9. Password reset, account, settings =="
T=$(tok cg forgot-password.php); post cg forgot-password.php -d "csrf=$T&email=rahul@sweetbakes.test" >/dev/null
RLINK=$(M "SELECT body FROM email_log WHERE to_email='rahul@sweetbakes.test' AND subject LIKE 'Reset your password%' ORDER BY id DESC LIMIT 1" | grep -o 'reset-password.php?token=[a-f0-9]*' | head -1)
TK=${RLINK#*token=}; T=$(tok cg "$RLINK")
ok "reset password" "$(post cg reset-password.php -d "csrf=$T&token=$TK&password=brandnew789&password2=brandnew789")" "302 login.php"
login ce rahul@sweetbakes.test brandnew789; ok "new password works" "$(code ce dashboard.php)" 200
ok "reset link single-use" "$(curl -s "$B/$RLINK" | grep -c 'invalid or has expired')" 1
T=$(tok ca 'admin.php?tab=seekers'); post ca admin-action.php -d "csrf=$T&type=user&id=3&action=ban" >/dev/null
login cx priya@test.com password123; ok "banned user blocked" "$(code cx dashboard.php)" 302
T=$(tok ca 'admin.php?tab=seekers'); post ca admin-action.php -d "csrf=$T&type=user&id=3&action=unban" >/dev/null
login cs priya@test.com password123; ok "restored user ok" "$(code cs dashboard.php)" 200
for t in overview approvals companies seekers employers jobs applications reports contacts activity emails settings; do ok "admin tab $t" "$(code ca "admin.php?tab=$t")" 200; done

echo "== 10. Admin update emails (info@amjamsolutions.com) =="
ok "every update emailed to admin" "$(M "SELECT COUNT(*) FROM email_log WHERE to_email='info@amjamsolutions.com'")" "$(M "SELECT COUNT(*) FROM activity_log")"
ok "no passwords in admin emails" "$(M "SELECT COUNT(*) FROM email_log WHERE to_email='info@amjamsolutions.com' AND (body LIKE '%password123%' OR body LIKE '%brandnew789%' OR body LIKE '%Admin@12345%')")" 0

echo
echo "RESULT: $PASS passed, $FAIL failed"
[ $FAIL -gt 0 ] && echo -e "FAILURES:$FAILS"
rm -rf "$W"

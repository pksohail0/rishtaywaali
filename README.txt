AMANAH PHP / MYSQL MVP FOR CPANEL
=================================

This is an early working MVP package, not the complete production platform. It includes member and partner registration, login, expanded member profile editing, manually reviewed private photo uploads, partner-tier profile viewing, one-time administrator bootstrap, and manual payment approval. Online payment processing, email/phone verification, automated renewals, direct messaging, automated photo text recognition, and legal/privacy review are not included.

PACKAGE CONTENTS
----------------
- install/amanah-schema.sql: import into the Amanah MySQL database using cPanel phpMyAdmin.
- PHP pages: landing, registration, login, dashboard, profile editing/search, admin payment approvals.
- app/bootstrap.php: shared PDO, session, CSRF, and access-control code.
- .htaccess: disables directory listing and blocks direct access to app/install folders and text/SQL files.

BEFORE UPLOAD
-------------
1. In cPanel MySQL Databases, create a database and database user, then grant the user privileges on that database.
2. Import install/amanah-schema.sql into that database with phpMyAdmin.
3. Upload the separate database.php configuration file to:
   /home/CPANEL_USER/amanah-private/database.php
   The amanah-private folder must be beside public_html, not inside it.
4. Upload and extract amanah-php-mvp.zip into the website document root (usually public_html).
5. Set private/database.php permissions to 600 or 640 if cPanel allows it.
6. Visit https://YOUR-DOMAIN/install-admin.php, enter the one-time setup key from the separate setup-key file, and create your administrator.
7. Immediately delete install-admin.php from the website document root using File Manager.
8. Log in as the administrator. Confirm member/partner payments manually before using the Admin page to activate each pending subscription.
9. Remove the install folder from the public document root after importing SQL, or keep it protected by .htaccess.

DATABASE HOST
-------------
The private config defaults to localhost. If your hosting provider gives a different MySQL host, edit database.php outside public_html and set its host value accordingly.

ACCESS RULES IN THIS MVP
------------------------
- Partner Level 1: no member-profile access.
- Partner Level 2: can view profiles whose members explicitly enabled sharing; no phone number.
- Partner Level 3: can view eligible profiles and phone number when the member enabled partner sharing. Direct messaging is not implemented.
- Members can turn sharing off from their profile. Hidden/draft profiles are not shown to partners.
- Admin payment activation is manual and lasts one month.

IMPORTANT
---------
- Do not upload database.php or the setup-key file inside public_html.
- Do not expose member data until you have approved the member sharing notice and operating policy.
- The first administrator setup page should be deleted immediately after the admin is created.
- Change the setup key after installation by removing setup_key_sha256 from private config; the bootstrap page cannot be reused after an admin exists.
- Back up the database and test on a staging subdomain before adding real member profiles.

PROFILE AND POLICY UPDATE (28 DECEMBER 2026)
--------------------------------------------
- Public landing pages no longer show sample/test member profiles or unverified member/marriage totals.
- Member profile editing includes age (calculated from date of birth), height, marital status, children, sect/madhab, prayer/practice level, languages, nationality and residence, city/country, education, profession, optional income range, family background, marriage timeline, relocation willingness, spouse requirements, about-me, and partner expectations.
- The profile completeness meter counts populated profile fields.
- Profile text is checked for common phone-number, email-address, and social-handle patterns. A separate phone field remains available under the existing Level 3 visibility rule.
- Photos are stored outside the public document root, re-encoded as JPEG to remove metadata, and stay private while pending review. An administrator must review each image for phone numbers, email addresses, social handles, and contact links before approving it. This is a human review, not OCR, and cannot guarantee detection of every detail.
- New installs: import install/amanah-schema.sql.
- Existing installs: take a database backup, then apply migrations/2026-12-28-profile-fields-photos.sql once. Do not import the reset schema to perform this upgrade.
- Administrator photo queue: admin-photo-review.php. Rejected photo files are deleted. Confirm the private amanah-private/profile-photos directory is writable by PHP and remains outside the web root.
- Terms, privacy, refund, contact, FAQ, safety, and community-guideline pages are working drafts. Contact and report/block channels are not configured; these pages must be completed before public launch.
- Photo uploads require PHP GD support. If GD is unavailable, the upload is refused.

PHASE 3 SEARCH (28 DECEMBER 2026)
--------------------------------
- Profile search supports every non-contact profile field, including age and height ranges. Phone numbers are intentionally excluded from search.
- Filters include verified members, profiles with an approved photo, and activity in the past day, week, or month.
- Results can be sorted by newest, last active, or compatibility (the percentage of entered criteria matched; not a relationship prediction).
- Signed-in users can save, load, and delete their own searches.
- Last-active timestamps are updated at most once per five minutes during authenticated activity.
- Administrators can set a member to verified only after the site's identity-check procedure has actually been completed. The current MVP does not collect verification documents or perform identity checks.
- New installs: import the updated install/amanah-schema.sql.
- Existing installs: back up first, then apply migrations/2026-12-28-profile-fields-photos.sql followed by migrations/2026-12-28-search-saved-searches.sql, each once.
PHASE 4 VERIFICATION AND PRIVACY (28 DECEMBER 2026)
--------------------------------------------------
- Email links are single-use, expire after 30 minutes, and are sent through the Resend API. The private config array must include public_base_url (HTTPS site URL), email_from (address on a verified Resend domain), and resend_api_key. Never place the API key in the website document root or source control. Resend acceptance is not proof of inbox delivery; verify a real recipient inbox on staging.
- Phone verification uses a six-digit, ten-minute OTP, hashed at rest with a five-attempt limit and one-minute resend throttle. Configure private config sms_sender as a callable accepting (E.164 phone, message) and returning true only when the SMS provider accepts delivery. No provider is bundled or configured by default; phone verification remains unavailable until this adapter is set up.
- Profile directory and profile/photo endpoints fail closed for unverified email or phone, unapproved moderation, hidden profiles, audience restrictions, and blocks. Owners and administrators retain access for account management/review.
- Profile text changes return to the moderation queue. Photos are private until content review; approved photos then enter a separate manual photo verification queue. The photo badge is not an ID badge. ID status is set manually by an administrator only after an actual identity check.
- Members control access for active members, eligible partners, and accepted Walis. Wali invitations expire after seven days and can be revoked. A Wali can accept with a new account or an existing account matching the invitation email. Wali access is profile-specific.
- Photo blur is generated at request time using GD; if GD is unavailable for a blur-protected photo, delivery fails closed. Photo moderation still requires human review.
- Reports enter admin-reports.php; blocks hide profiles mutually. Admin review queues are admin-moderation.php and admin-photo-review.php.
- New installs: use install/amanah-schema.sql. Existing installations: back up first and apply, once each, in order: profile-fields-photos, search-saved-searches, verification-privacy migrations. Do not import the schema over an existing database.
- Configure and verify outbound email and SMS on staging before inviting real members. The local package has not been deployed to the live site.

PHASE 5 INTEREST AND MESSAGING (28 DECEMBER 2026)
-------------------------------------------------
- Eligible members can send one active interest to a visible member profile; requests are rate limited. The recipient can accept or decline. Accepting creates a private conversation for the pair.
- Members can shortlist visible profiles. Interest inbox pages show incoming likes, sent interests, and accepted interests. Who viewed me comes from access logs; admins and blocked accounts are omitted.
- Chat is text-only after acceptance. It has a 4,000-byte cap and ten-message-per-minute sender cap. Contact details and links are rejected; likely English abuse is held for admin review. This basic filter does not detect all abuse or languages. Reports and blocks remain available.
- Admin held-message queue: admin-chat-review.php.
- New installs use install/amanah-schema.sql. Existing installs apply migrations/2026-12-28-interest-messaging.sql after verification-privacy, once. Back up first; do not import the schema over existing data.

PHASE 6 WALI / GUARDIAN (29 DECEMBER 2026)
------------------------------------------
- Members can invite Walis by verified-domain email through Resend or by SMS through private sms_sender. Phone invitations fail closed until a local SMS provider is configured. Invitation links expire after seven days.
- A Wali can accept grants from multiple members and manage each from wali-dashboard.php. Shortlist, introduction approval, and supervised chat permissions are separate per member and default off.
- Profile and shortlist visibility also require the member's visible_to_wali audience setting. Walis only see shortlist entries that they can independently view. A sender must opt in to a Wali profile preview before that Wali can review an individual introduction. The member must still accept to open chat.
- Supervised chat requires a join-chat grant from each member. Authorized Walis can read and send messages; blocks still end access.
- New installs use install/amanah-schema.sql. Existing installs apply migrations/2026-12-29-wali-guardian.sql after the Phase 5 migration, once. Full migration order: profile-fields-photos, search-saved-searches, verification-privacy, interest-messaging, wali-guardian. Back up first; never import the schema over an existing database.
- Local implementation only; the migration has not been run on live data and the package has not been deployed.
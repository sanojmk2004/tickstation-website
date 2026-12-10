# TickStation website

Static landing page (`index.html`) + a small PHP API (`api/`) for Google sign-in that creates the lead in the XRover CRM.

## Setup
1. Upload this folder to the TickStation domain's web root (or deploy from GitHub with the same cron-pull as xrover5.com).
2. Google Cloud Console → APIs & Services → Credentials → **Create OAuth client ID → Web application**.
   Authorised JavaScript origins: `https://YOUR-DOMAIN`. Copy the client ID.
3. Copy `api/config.sample.php` to `api/config.php`; paste the client ID and the CRM secret (CRM → TickStation page — the same secret the chart app uses).
4. In `index.html`, set `CFG.googleClientId` (same client ID) and, once the products exist in the CRM, `CFG.checkout.trial / premium / pro`
   to `https://crm.xrover5.com/buy.php?p=PRODUCT_ID`. Until then, the plan buttons open WhatsApp with the plan name.
5. The CRM must have the `web_signup` action (webhook/tickstation.php) — included in the CRM update.

## Flow
Google button → `api/google.php` verifies the ID token with Google → signed request to CRM `web_signup` → lead created
(source *website*, campaign *TickStation website*, auto-assigned) → visitor adds WhatsApp number + plan (`api/profile.php`) →
same lead updated (or merged into an existing customer with that number) → checkout link.
Terms, privacy (needed for the Google OAuth consent screen) and about pages included.

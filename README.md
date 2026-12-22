# VICIDIAL live call log webpage

## Files
- `index.html` — dashboard interface
- `api/call-logs.php` — server-side VICIDIAL API proxy
- `api/config.php` — private API settings

## Setup
1. Upload the folder to a PHP-enabled web server with PHP cURL enabled.
2. Change the password in `api/config.php` to the NEW rotated VICIDIAL password.
3. Protect `api/config.php` from direct web access. Prefer placing secrets outside the public web root, or configure the web server to deny requests for this file.
4. Open `index.html` through your web server (not as a `file://` page).
5. Click **Get Call Logs** and select your dates, agent, and call type.

The frontend calls `api/call-logs.php`. The PHP proxy adds the credentials server-side and calls the VICIDIAL API. Do not put credentials into HTML or JavaScript.

## Important transport note
The supplied VICIDIAL endpoint uses plain HTTP. The API password is therefore sent over an unencrypted connection between your PHP server and VICIDIAL. For production, enable HTTPS on VICIDIAL and update `api_url` to the HTTPS endpoint. Restrict access to this dashboard.

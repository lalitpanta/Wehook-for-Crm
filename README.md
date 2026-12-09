# MegaWebLink lead form

The form submits leads through `submit.php`. The handler forwards each lead to
the CRM and, after CRM acceptance, sends an email notification through Gmail
SMTP. SMTP notification failures are written to the PHP error log; they do not
cause an accepted lead to be resubmitted.

## Setup

1. Install PHP dependencies in the project directory:

   ```sh
   composer install --no-dev
   ```

2. Set these environment variables in the PHP hosting environment. For local
   development, a `.env` file in this directory is supported; do not make that
   file publicly accessible:

   - `CRM_API_KEY`: the CRM lead-intake API key.
   - `SMTP_PASSWORD`: the Gmail app password, without spaces.
   - `SMTP_USERNAME`: optional; defaults to `cadetlalit311@gmail.com`.
   - `SMTP_TO`: optional notification recipient; defaults to `SMTP_USERNAME`.
   - `SMTP_FROM`: optional sender address; defaults to `SMTP_USERNAME`.
   - `SMTP_HOST`: optional; defaults to `smtp.gmail.com`.
   - `SMTP_PORT`: optional; defaults to `587` with STARTTLS.

   The `.env` loader also accepts `email`, `password`, and `Api key` as aliases
   for `SMTP_USERNAME`, `SMTP_PASSWORD`, and `CRM_API_KEY`, respectively.
   Canonical variable names are preferred.

   Restart the PHP/web server after changing environment variables.

The PHP runtime must have the cURL and OpenSSL extensions enabled.

To run PHP's local development server safely with the `.env` file in this
directory, use `php -S 127.0.0.1:8000 -t . router.php`. The router blocks
requests for dotfiles; Apache is protected by the included `.htaccess`.

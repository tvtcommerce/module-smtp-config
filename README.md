# TVTCommerce_SmtpConfig

**Free** Magento 2.4.x admin extension from [TVT Commerce](https://tvtcommerce.com).

Replaces Magento's default PHP `mail()`/sendmail transport with real SMTP sending — the fix
for the classic "orders place fine but the confirmation email never arrives" problem, which is
almost always caused by the hosting server's `mail()` function being unauthenticated, rate
limited, or flagged as spam by receiving mail servers.

## What it does

- Overrides `Magento\Framework\Mail\TransportInterface` (see "How it works" below) so **every**
  email Magento sends — order confirmations, password resets, invoices, admin notifications,
  anything — goes out over real, authenticated SMTP instead of the server's local `mail()`.
- A **Provider** dropdown auto-fills Host, Port, and Encryption the instant you pick a
  well-known provider, so you only need a username and password/API key to get going:
  - **Gmail** (listed first, and the default)
  - Outlook / Office 365
  - Yahoo Mail
  - SendGrid
  - Mailgun
  - Zoho Mail
  - Amazon SES (defaults to the `us-east-1` region — edit **Host** manually for other regions)
  - Custom / Other (fill in every field by hand — e.g. a self-hosted relay)

  Every field stays fully editable after picking a preset, so you can fine-tune or fully
  override any of them.
- A **Send Test Email** button lives right at the bottom of the SMTP Config section itself
  (no separate admin page to hunt for) — enter a recipient (defaults to your own logged-in
  admin email) and click Send to confirm SMTP is actually working before relying on it for real
  store traffic. It always tests against the **saved** configuration, so save the form first if
  you just changed anything.
- Unlike Magento's own default mail transport (which always reports the same generic "Unable
  to send mail. Please try again later." regardless of cause), this module surfaces the
  **real** underlying error — wrong host, wrong port, bad credentials, TLS failure, etc. —
  directly as the result message, so you can actually diagnose what's wrong.
- **Leave "Enable SMTP Sending" set to No and this module does nothing at all** — Magento
  keeps sending mail exactly the way it always did.

## How it works

Magento resolves its `Magento\Framework\Mail\TransportInterface` through Magento's dependency
injection container every time it builds an email (`Magento\Framework\Mail\Template\
TransportBuilder::getTransport()`). This module registers a `<preference>` in `etc/di.xml` that
swaps in its own implementation (`Model\Mail\Transport`), which:

- When SMTP is **enabled**: builds an SMTP transport from your configured
  Host/Port/Encryption/Username/Password and sends through it.
- When SMTP is **disabled**: falls back to a plain "Sendmail" transport — i.e. stock, unmodified
  Magento behavior.

**Works across the whole Magento 2.4.x line automatically.** Magento 2.4.8 dropped Laminas Mail
entirely in favor of Symfony Mailer for its own default mail transport — so `Model\Mail\Transport`
detects at runtime which library is actually installed (`class_exists()` against Symfony Mailer,
then Laminas Mail) and sends through whichever one is present:

| Magento version | Library actually installed | Transport used |
|---|---|---|
| 2.4.7 and earlier | `laminas/laminas-mail` | `Laminas\Mail\Transport\Smtp` / `Sendmail` |
| 2.4.8 and later | `symfony/mailer` | `Symfony\Component\Mailer\Transport` (DSN-based) / `SendmailTransport` |

No composer dependency on either library is declared in this module's own `composer.json` — one
of them is already a transitive dependency of `magento/framework` itself for any given Magento
version, so requiring one explicitly here would just pull in the wrong (unused) package on the
other version range.

This is the same override mechanism every real "SMTP for Magento 2" extension uses — no core
files are patched, and no other module's mail sending needs to change.

## Installation

1. Copy (or clone) this module into your Magento installation, e.g.
   `<magento-root>/app/code/TVTCommerce/SmtpConfig`, **or** add it as a Composer path
   repository:

   ```json
   {
       "repositories": {
           "tvtcommerce-smtp-config": {
               "type": "path",
               "url": "../path/to/module-smtp-config"
           }
       }
   }
   ```

   then:

   ```bash
   composer require tvtcommerce/module-smtp-config:@dev
   ```

2. Enable the module and run setup upgrade:

   ```bash
   bin/magento module:enable TVTCommerce_SmtpConfig
   bin/magento setup:upgrade
   bin/magento cache:flush
   ```

3. Go to **Stores > Configuration > TVTCommerce > SMTP Config** (or click **TVT SMTP** in the
   admin menu, which links straight here) to configure your provider, credentials, and turn
   SMTP sending on. Save the form, then use the **Send Test Email** button at the bottom of the
   same section to confirm it actually works.

## Configuration reference

| Field | Path | Default |
|---|---|---|
| Enable SMTP Sending | `tvtcommerce_smtp/general/enabled` | No |
| Provider | `tvtcommerce_smtp/general/provider` | Gmail |
| SMTP Host | `tvtcommerce_smtp/general/host` | — |
| SMTP Port | `tvtcommerce_smtp/general/port` | 587 |
| Encryption | `tvtcommerce_smtp/general/encryption` | TLS |
| Username | `tvtcommerce_smtp/general/username` | — |
| Password | `tvtcommerce_smtp/general/password` | — |

**SMTP credentials (the Password field) are stored using Magento's own config encryption** —
the exact same mechanism (`Magento\Config\Model\Config\Backend\Encrypted`) used for any other
password field in the Magento admin (payment gateway keys, third-party API tokens, etc.).

> **SendGrid users:** the Username field is literally the string `apikey`, not an email
> address — put your actual SendGrid API key in the Password field.

## Permissions (ACL)

- `TVTCommerce_SmtpConfig::root` — root resource (ACL grouping only; no page of its own)
  - `TVTCommerce_SmtpConfig::send_test` — use the Send Test Email button
- `TVTCommerce_SmtpConfig::config` — nested under `Magento_Config::config`, controls access to
  the settings page (the menu item links here directly)

## Running the unit tests

`Model/ProviderPresets.php` (the host/port/encryption preset data behind the provider
dropdown's auto-fill) has zero Magento dependencies and is covered by a standalone PHPUnit
suite, isolated from the module's own Composer manifest (which requires `magento/module-*`
packages that need repo.magento.com credentials):

```bash
cd tests
composer install
vendor/bin/phpunit
```

## Also from TVT Commerce

This module is a free, focused tool for one job: getting real email delivery working. If
you're looking for more, TVT Commerce also builds **AI Copilot** — an in-admin AI assistant
that can help diagnose delivery issues conversationally (alongside answering questions and, with
your confirmation, performing actions across catalog, CMS, customers, and more), plus **AI
Merchandiser** for pricing, reorder, and dead-stock suggestions. Both are paid, more advanced
tools. Learn more at [tvtcommerce.com](https://tvtcommerce.com).

## License

MIT

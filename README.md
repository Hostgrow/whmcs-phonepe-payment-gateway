# PhonePe Payment Gateway for WHMCS

**A WHMCS payment gateway module to accept UPI, cards and netbanking on WHMCS invoices through the PhonePe Payment Gateway (Standard Checkout v2). Built by HOSTGROW.**

![WHMCS](https://img.shields.io/badge/WHMCS-8.x-1f6feb)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![Version](https://img.shields.io/badge/version-1.0.0-16a34a)
![Currency](https://img.shields.io/badge/currency-INR-f59e0b)

Upload the files, activate **PhonePe** in WHMCS, paste your PhonePe credentials, and your clients can pay invoices with PhonePe. You don't need to edit any code.

> **Download:** get `whmcs-phonepe-payment-gateway-v1.0.0.zip` from the **Releases** page of this repository, extract it in your WHMCS root folder, then follow Installation below. The module is free (MIT); you only need your own PhonePe merchant account.
>
> **More free WHMCS payment gateways by HOSTGROW:** [Razorpay](https://github.com/Hostgrow/whmcs-razorpay-payment-gateway), [PayU](https://github.com/Hostgrow/whmcs-payu-payment-gateway), [Cashfree](https://github.com/Hostgrow/whmcs-cashfree-payment-gateway), [Instamojo](https://github.com/Hostgrow/whmcs-instamojo-payment-gateway), [Stripe](https://github.com/Hostgrow/whmcs-stripe-payment-gateway), [PayPal](https://github.com/Hostgrow/whmcs-paypal-payment-gateway), [Paytm](https://github.com/Hostgrow/whmcs-paytm-payment-gateway), [CCAvenue](https://github.com/Hostgrow/whmcs-ccavenue-payment-gateway). Also see [WABA by Hostgrow for WHMCS](https://github.com/Hostgrow/hostgrowwaba-whmcs) and [HOSTGROW SMS for WHMCS](https://github.com/Hostgrow/hostgrowsms-whmcs).

---

## Contents

1. [Features](#features)
2. [How it works](#how-it-works)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Configuration](#configuration)
6. [Getting your PhonePe credentials](#getting-your-phonepe-credentials)
7. [Currency](#currency)
8. [Test payment](#test-payment)
9. [Going live](#going-live)
10. [What the customer sees](#what-the-customer-sees)
11. [How payments are verified](#how-payments-are-verified)
12. [No duplicate payments](#no-duplicate-payments)
13. [Logs](#logs)
14. [PhonePe API used](#phonepe-api-used)
15. [File structure](#file-structure)
16. [Security](#security)
17. [Troubleshooting](#troubleshooting)
18. [Upgrading, deactivating and removing](#upgrading-deactivating-and-removing)
19. [FAQ](#faq)
20. [Changelog](#changelog)
21. [Support](#support)
22. [License](#license)

---

## Features

- **Pay Now button on every invoice.** Clients click **Pay Now (PhonePe / UPI)** on the invoice page. The customer is sent to the PhonePe hosted payment page and comes back to WHMCS after paying.
- **Amount always comes from WHMCS.** Only the invoice ID leaves the browser. The module reads the balance from WHMCS on the server, so the amount cannot be changed by the customer.
- **Server-side verification.** The payment is confirmed with PhonePe before the invoice is marked paid (see [How payments are verified](#how-payments-are-verified)).
- **Amount and currency check.** If the paid amount does not match the invoice balance, nothing is applied and the log says *Amount Mismatch*.
- **No duplicate payments.** The same transaction is never applied twice, even if the customer refreshes the page.
- **Works with "Convert To For Processing".** Bill clients in any WHMCS currency and charge in the gateway currency.
- **Clear result pages in English.** *Payment Successful*, *Payment Failed* or *Payment Pending*, then an automatic redirect to the client area.
- **Test mode for safe testing**, and separate live credentials.
- **Full logging.** Every result in the Gateway Transaction Log; every API call in the Module Log with secrets masked.
- **Plays well with other gateways.** Each gateway is a separate module and they can all be active together.
- **Shows in Apps & Integrations** with its name, description and developer (from `whmcs.json`).

---

## How it works

```mermaid
sequenceDiagram
    participant C as Customer browser
    participant W as WHMCS
    participant M as Module (pay.php)
    participant G as PhonePe
    participant CB as Module (callback)
    W->>M: POST pay.php (invoice ID only)
    M->>G: POST oauth/token (client credentials)
    M->>G: POST checkout/v2/pay (amount in paise)
    G-->>M: redirectUrl
    M->>C: Redirect to the PhonePe page
    C->>G: Customer pays
    G->>CB: Customer returns: callback?order=INV…
    CB->>G: GET checkout/v2/order/{id}/status
    CB->>W: addInvoicePayment() → invoice Paid
```

1. The client opens an unpaid invoice whose payment method is **PhonePe** and clicks **Pay Now (PhonePe / UPI)**.
2. The browser posts only the **invoice ID** to `pay.php`. The module checks that the invoice is unpaid, uses this payment method and belongs to the signed-in client.
3. The module reads the **balance** from WHMCS, converts it if *Convert To For Processing* is set, and starts the payment with PhonePe.
4. The client pays on PhonePe.
5. PhonePe sends the client back to the module's callback file. The module **verifies the payment with PhonePe** and checks the amount.
6. The module calls WHMCS `addInvoicePayment()`. WHMCS marks the invoice paid and runs its usual steps: service activation, emails and receipts.
7. The client sees a result page and is sent to the client area (`clientarea.php`).

---

## Requirements

| Item | Needed |
|---|---|
| WHMCS | 8.x |
| PHP | 7.4 or newer, with the **cURL**, **OpenSSL** and **JSON** extensions |
| WHMCS System URL | Public **HTTPS** address (System Settings → General Settings → *WHMCS System URL*). All return URLs are built from it. |
| Outgoing HTTPS | WHMCS server → PhonePe API (port 443) |
| PhonePe account | Active merchant account with API credentials |

---

## Installation

1. **Download** the latest release zip from the **Releases** page, or clone this repository.
2. **Upload** the `modules` folder into your WHMCS root folder (where `configuration.php` is). The files go here:

   ```
   <your-whmcs>/modules/gateways/phonepe.php
   <your-whmcs>/modules/gateways/phonepe/
   <your-whmcs>/modules/gateways/callback/phonepe.php
   ```

   If you use the release zip, extract it in the WHMCS root folder. It already contains `modules/gateways/…`. No existing WHMCS file is replaced.

3. In WHMCS admin open **System Settings → Payment Gateways** (WHMCS 7: *Setup → Payments → Payment Gateways*).
4. Open the **All Payment Gateways** tab and click **PhonePe**. It moves to *Manage Existing Gateways*.
5. Fill in the settings (next section) and click **Save Changes**.
6. Make a small test invoice, open it in the client area and pay it (see [Test payment](#test-payment)).

---

## Configuration

Go to **System Settings → Payment Gateways → Manage Existing Gateways → PhonePe**.

| Setting | Required | What to enter |
|---|---|---|
| **Show on Order Form** | No | WHMCS setting. Tick to offer the gateway at checkout. |
| **Display Name** | Yes | The name clients see, e.g. `PhonePe` or `UPI / Cards (PhonePe)`. |
| **Client ID** | Yes | PhonePe Business Dashboard → **Developer Settings**. |
| **Client Secret** | Yes | Shown with the Client ID. |
| **Client Version** | Yes | Shown with the Client ID. Usually `1`. |
| **Test Mode (Sandbox)** | — | Tick to use the PhonePe sandbox (`api-preprod.phonepe.com`). Untick for live. |
| **Convert To For Processing** | If needed | WHMCS setting. See [Currency](#currency). |

**Test Mode ticked = sandbox, unticked = live.** Sandbox and live credentials are different; use the pair that matches the mode.

---

## Getting your PhonePe credentials

1. Sign in to the PhonePe Business Dashboard.
2. Open **Developer Settings** and copy the **Client ID, Client Secret and Client Version**.
3. For the sandbox, use the UAT / sandbox credentials PhonePe gives you during onboarding.

Keep the secret values private. They are stored in the WHMCS gateway settings and are masked in the Module Log.

---

## Currency

**INR only.** If some clients are billed in another currency, set **Convert To For Processing = INR** for this gateway.

How conversion works:

- In the gateway settings, **Convert To For Processing** picks the currency sent to the gateway.
- The module converts the invoice balance with the WHMCS exchange rate (System Settings → Currencies).
- After a verified payment, the **full invoice balance** is applied in the client's own currency.
- If an invoice is not in INR and no conversion is set, the client sees *"This payment method accepts payments in INR only…"* and the reason is written to **Utilities → Logs → Activity Log**.

---

## Test payment

1. Put **Test Mode** on and enter test credentials in the gateway settings.
2. Create a small invoice for a test client (Billing → Create Invoice), with this gateway as the payment method.
3. Log in as the client (or use *Login as Client*), open the invoice and click **Pay Now (PhonePe / UPI)**.
4. Use the test instruments from the PhonePe developer documentation in sandbox mode (the sandbox shows a simulator for UPI and cards).
5. You should see **Payment Successful**, and the invoice should be **Paid**.
6. Check **Billing → Gateway Transaction Log**: there should be a *Success* row.

---

## Going live

- [ ] Test Mode is **off** and **live** credentials are saved
- [ ] WHMCS System URL is your public **https://** address
- [ ] Your WHMCS domain is whitelisted with PhonePe (ask PhonePe support / your account manager).
- [ ] A small real payment works and the invoice is marked paid (refund it afterwards in the gateway dashboard)
- [ ] Module debug logging is switched off again (Utilities → Logs → Module Log)

---

## What the customer sees

| When | What the client sees |
|---|---|
| Invoice page | A **Pay Now (PhonePe / UPI)** button. |
| Starting the payment | The customer is sent to the PhonePe hosted payment page and comes back to WHMCS after paying. |
| Paid and verified | **Payment Successful** page, then redirect to the client area. |
| Failed, cancelled or amount mismatch | **Payment Failed** page, with a note to contact support if money was debited. |
| Not final yet | **Payment Pending** page. The invoice is updated when the payment is confirmed. |
| Problem before payment starts | **Unable to Start Payment** page with a short reason and a **Back to Client Area** button. Details for the admin go to the Activity Log. |

Result pages redirect after 5 seconds to `{WHMCS System URL}clientarea.php`, for example `https://billing.example.com/clientarea.php`.

---

## How payments are verified

The invoice is marked paid only when every check passes:

1. The return URL is **not trusted**. The module always calls the PhonePe **Order Status API** with your credentials.
2. The order `state` must be `COMPLETED`, with a `COMPLETED` payment detail.
3. The **amount** from PhonePe (paise) must equal the invoice balance.

Order IDs look like `INV147T179727609838`: `INV` + WHMCS invoice ID + `T` + time. You can search for them in the gateway dashboard.

---

## No duplicate payments

Before applying a payment, the module checks whether the PhonePe transaction ID is already recorded in WHMCS. If it is, nothing is added. This protects you when the customer refreshes the result page, presses Back, or the gateway calls the callback more than once.

If a payment arrives for an invoice that is already paid (for example the client paid twice in two tabs), it is **not** applied and the log shows *Paid But Invoice Not Unpaid* so you can refund or credit it.

---

## Logs

| Where | What it shows |
|---|---|
| **Billing → Gateway Transaction Log** | Result of every callback (statuses below). |
| **Utilities → Logs → Module Log** | Every PhonePe API request and response. Turn on *Enable Debug Logging* first. Secrets are masked. |
| **Utilities → Logs → Activity Log** | Why a payment could not start (missing keys, wrong currency …). |

Gateway Transaction Log statuses:

| Status | Meaning |
|---|---|
| `Success` | Payment completed and applied. |
| `Pending` | PhonePe still shows the order as `PENDING`. The invoice stays unpaid; check PhonePe and add the payment by hand if it completes. |
| `Failure: …` | The order failed or expired. The PhonePe state is shown after the colon. |
| `Error: auth` | The module could not get an access token. Check the credentials and Test Mode. |
| `Error: invalid order id` | The return URL did not contain a valid order ID. |
| `Amount Mismatch` | Paid amount or currency differs from the invoice balance. Nothing was applied. |
| `Paid But Invoice Not Unpaid` | Payment received for an invoice that is no longer unpaid. Review and refund or credit. |

---

## PhonePe API used

| Purpose | Method and URL |
|---|---|
| Access token (live) | `POST https://api.phonepe.com/apis/identity-manager/v1/oauth/token` |
| Create payment (live) | `POST https://api.phonepe.com/apis/pg/checkout/v2/pay` |
| Order status (live) | `GET https://api.phonepe.com/apis/pg/checkout/v2/order/{merchantOrderId}/status` |
| Sandbox base | `https://api-preprod.phonepe.com/apis/pg-sandbox/…` |

URLs that the module gives to the gateway (you don't need to enter them anywhere unless noted):

| URL | Address |
|---|---|
| Return URL (set automatically) | `https://YOUR-WHMCS/modules/gateways/callback/phonepe.php?order=…` |

---

## File structure

```
modules/gateways/
├── phonepe.php                # Settings, "Pay Now" button, gateway helpers
├── phonepe/
│   ├── pay.php             # Starts the payment (amount from the invoice)
│   ├── pg_helper.php       # Shared helper: invoice lookup, currency, apply payment, pages, logging
│   └── whmcs.json          # Module metadata for Apps & Integrations
└── callback/
    └── phonepe.php            # Receives the result from PhonePe, verifies it, marks the invoice paid
```

`pg_helper.php` is the same in every HOSTGROW gateway module, so you can install several of them together.

---

## Security

- **Amount from the server:** the browser sends only the invoice ID. The amount is never read from the browser.
- **Verified with PhonePe:** a return URL or posted status is never trusted on its own.
- **Owner check:** a signed-in client cannot start a payment for another client's invoice.
- **Payment method check:** a payment can start only for invoices that use this gateway.
- **Constant-time comparison** for signatures and hashes (`hash_equals`).
- **Secrets masked** in the Module Log.
- **Output escaping** on every page the module shows.
- **HTTPS** for every API call, with connect and request timeouts.

---

## Troubleshooting

Look at **Billing → Gateway Transaction Log** first, then the **Module Log** with debug logging on.

| Message / symptom | Meaning | Fix |
|---|---|---|
| *Module Not Activated* | The gateway is not activated. | Activate it in Payment Gateways. |
| *This payment method is not selected for this invoice* | The invoice uses another payment method. | Choose this method on the invoice page, or change it on the invoice in admin. |
| *This payment method is not configured yet* | Credentials are missing. | See Activity Log for which field, and fill it in. |
| *PhonePe authentication failed* | Wrong Client ID / Secret / Version, or sandbox credentials used in live mode (or the other way round). | Match the credentials to the Test Mode setting. |
| *This payment method accepts payments in INR only…* | The invoice currency is not INR. | Set **Convert To For Processing = INR**. |
| PhonePe page shows a domain or merchant error | Domain not whitelisted. | Ask PhonePe to whitelist your WHMCS domain. |
| *Payment Pending* page | PhonePe had not completed the order when the customer returned. | Check the order in PhonePe; add the payment in WHMCS if it completed. |
| *Amount Mismatch* in the log | The invoice changed between the start and the end of the payment, or the exchange rate changed. | Compare amounts in the log and add the payment by hand. |
| Callback returns 403 / 404 | Firewall, ModSecurity or Cloudflare blocks the callback, or the file was not uploaded. | Check `modules/gateways/callback/phonepe.php` exists and is not blocked. |
| Testing on localhost | The gateway cannot reach localhost. | Test on a public HTTPS domain (or a tunnel such as cloudflared). |

---

## Upgrading, deactivating and removing

- **Upgrade:** replace the files in `modules/gateways/` with the new release. Settings are kept.
- **Deactivate:** System Settings → Payment Gateways → Manage Existing Gateways → **PhonePe** → *Deactivate*. WHMCS asks which gateway should take over its invoices.
- **Remove completely:** deactivate, then delete `modules/gateways/phonepe.php`, the `modules/gateways/phonepe/` folder and `modules/gateways/callback/phonepe.php`.

---

## FAQ

**Does it store card or bank details?**  
No. The client pays on PhonePe. WHMCS and this module never see card numbers or bank logins.

**Does it receive PhonePe server-to-server webhooks?**  
No. Version 1.0 confirms the payment when the customer returns, using the Order Status API. If the customer closes the browser before returning, check the order in PhonePe and add the payment by hand.

**Will a client be charged twice if they refresh the page?**  
No. See [No duplicate payments](#no-duplicate-payments).

**Does it support refunds from WHMCS?**  
Not in version 1.0. Refund in the PhonePe dashboard and record it in WHMCS.

**Does it support automatic recurring charges?**  
No. Clients pay each invoice. WHMCS emails a payment link for each new invoice as usual.

---

## Changelog

### 1.0.0
- First public release: PhonePe payments for WHMCS invoices, server-side verification, amount check, duplicate protection, currency conversion, English result pages with redirect to the client area, Gateway / Module / Activity logging, Apps & Integrations metadata.

---

## Support

- Website: [hostgrow.in](https://hostgrow.in/)
- Phone / WhatsApp: +91 79054 45686
- Bugs and feature requests: open an issue in this repository. Include your WHMCS and PHP versions, and the matching row from the Gateway Transaction Log (hide names, emails, phone numbers and keys).

PhonePe account questions (activation, KYC, settlements, whitelisting) are handled by PhonePe support.

---

## License

Released under the [MIT License](LICENSE). You can use, change and share it freely.

PhonePe is a trademark of its owner. This module is not made or endorsed by PhonePe.

<?php

// The demo knowledge base: a fictional hosting platform called Harbor.
// Format: "## Heading" sections, blank-line paragraphs, "- " lists, ``` code.

return [
    [
        'title' => 'Refund policy', 'category' => 'Billing', 'author' => 'omar@example.test', 'tags' => 'refunds, billing, policy',
        'body' => <<<'TXT'
Harbor refunds unused subscription time when you ask within the refund window. This page explains who qualifies, how to ask and what we cannot refund.

## Refund window

The refund window is 14 days from the date of your first payment on a new plan. If you cancel inside the refund window, we return the full amount to the original payment method. Renewals are not covered by the refund window.

Refunds usually reach your bank within 5 to 10 business days. The delay depends on your bank, not on Harbor.

## How to request a refund

Open Billing, choose the invoice you want refunded and select Request refund. Add a short reason so the support team can review it quickly.

- Open Billing from the account menu.
- Choose the invoice and select Request refund.
- Confirm the reason and submit.

You will get an email when the refund is approved.

## Refunds for annual plans

Annual plans follow the same 14 day rule for the first payment. After that, we refund the unused full months if you cancel for a documented outage on our side, and we apply the refund as account credit unless you ask for the original payment method.

## What we cannot refund

Domain registrations, paid add-ons that were already provisioned and usage-based overage charges are not refundable. Taxes follow the invoice they were charged on.
TXT,
    ],
    [
        'title' => 'Understanding your invoice', 'category' => 'Billing', 'author' => 'omar@example.test', 'tags' => 'invoices, billing, tax',
        'body' => <<<'TXT'
Every invoice lists the plan, the billing period, usage charges and tax. This guide walks through each line so nothing on your statement is a surprise.

## Reading the line items

The first line is your plan price for the billing period. Add-ons appear on their own lines, and usage above your plan limit is grouped under Overage. Credits from earlier refunds show as a negative amount at the bottom.

## Proration

When you upgrade in the middle of a period, Harbor charges only the difference for the days left. The invoice shows the proration as two lines: a credit for the unused part of the old plan and a charge for the new one.

## Tax and VAT numbers

Add your VAT number under Billing settings before your next invoice is generated. We cannot change tax on an invoice that has already been issued, but we can issue a corrected invoice within 30 days.

## Download an invoice as PDF

Open Billing, select an invoice and choose Download PDF. Invoices are kept for as long as your account exists. Team admins can also send an invoice to an accountant by email.
TXT,
    ],
    [
        'title' => 'Update your credit card', 'category' => 'Billing', 'author' => 'omar@example.test', 'tags' => 'payments, billing, cards',
        'body' => <<<'TXT'
Keep your credit card current so renewals never fail. You can store one primary card and one backup card.

## Change the primary card

Go to Billing and select Payment methods. Choose Add card, enter the new details and set it as primary. The old credit card stays on file until you remove it.

## What happens when a payment fails

If a charge is declined, Harbor retries after 1 day, 3 days and 7 days. You get an email after each failed attempt. If every retry fails, the subscription moves to past due and deployments are paused, but your data is kept for 30 days.

## Cards we accept

We accept Visa, Mastercard and American Express. Prepaid cards often fail recurring charges, so we recommend a standard credit card or debit card.

## Security of stored cards

Harbor never stores full card numbers. The payment processor keeps the card and we keep only the last four digits and the expiry date.
TXT,
    ],
    [
        'title' => 'Cancel or pause a subscription', 'category' => 'Billing', 'author' => 'omar@example.test', 'tags' => 'subscription, billing, cancel',
        'body' => <<<'TXT'
You can cancel your subscription at any time from Billing. Your sites keep running until the end of the period you already paid for.

## Cancel at the end of the period

Select Cancel plan and choose At period end. You will not be charged again, and the plan switches to Free after the paid period ends.

## Pause instead of canceling

Pausing keeps your projects and domains but stops deployments for up to 3 months. A paused subscription is not billed. Resume it from Billing whenever you are ready.

## Export your data first

Before canceling, export your projects and logs. After 30 days on the Free plan, projects above the free limit are archived.
TXT,
    ],
    [
        'title' => 'Reset your password', 'category' => 'Account and security', 'author' => 'hana@example.test', 'tags' => 'password, login, security',
        'body' => <<<'TXT'
If you forgot your password, you can reset it in under a minute. The reset link works once and expires after 60 minutes.

## Reset from the sign-in page

Select Forgot password on the sign-in page and enter your account email. Harbor sends a reset link. Open it in the same browser and choose a new password with at least 12 characters.

## I did not get the email

Check your spam folder first. The email comes from the Harbor security address. If it is not there after 10 minutes, request a new link: only the newest link works.

## Accounts with two-factor authentication

Resetting your password does not turn off two-factor authentication. You will still need your authenticator app or a recovery code to sign in.

## Choosing a strong password

Use a passphrase of several unrelated words, or let your password manager generate one. Reusing a password from another site is the most common cause of account takeovers.
TXT,
    ],
    [
        'title' => 'Set up two-factor authentication', 'category' => 'Account and security', 'author' => 'hana@example.test', 'tags' => 'security, login, 2fa',
        'body' => <<<'TXT'
Two-factor authentication adds a second step to sign in, so a stolen password alone is not enough. Harbor supports authenticator apps and hardware security keys.

## Turn it on

Open Security settings and select Enable two-factor authentication. Scan the QR code with your authenticator app and enter the six digit code to confirm.

## Save your recovery codes

Harbor shows ten recovery codes once. Store them in a password manager. Each code works one time and is the only way back in if you lose your phone.

## Lost your device

Sign in with a recovery code, then remove the old device and add the new one. If you have no recovery codes left, contact support and we will verify your identity before turning two-factor authentication off.
TXT,
    ],
    [
        'title' => 'Team roles and permissions', 'category' => 'Account and security', 'author' => 'hana@example.test', 'tags' => 'teams, permissions, security',
        'body' => <<<'TXT'
Roles decide what each member of your team can see and change. Harbor has four roles: owner, admin, developer and viewer.

## What each role can do

- Owner: everything, including billing and deleting the team.
- Admin: manage members, domains and environment variables.
- Developer: deploy, roll back and read logs.
- Viewer: read-only access to projects and logs.

## Invite a teammate

Open Team settings, select Invite member and pick a role. The invitation expires after 7 days. You can change a role later without removing the person.

## Remove access quickly

Removing a member signs them out of every session at once and revokes their personal API keys. Deployments they started keep running.
TXT,
    ],
    [
        'title' => 'API keys and rotation', 'category' => 'API and webhooks', 'author' => 'omar@example.test', 'tags' => 'api, security, keys',
        'body' => <<<'TXT'
API keys authenticate requests to the Harbor API. Treat a key like a password: anyone who has it can act as you.

## Create a key

Open Developer settings and choose Create API key. Give the key a name and a scope. The full key is shown only once, so copy it into your secret store straight away.

## Send the key with each request

Pass the key as a bearer token in the Authorization header.

```
curl https://api.harbor.test/v1/projects \
  -H "Authorization: Bearer hbr_live_xxxxxxxx"
```

## Rotate a key without downtime

Create a second key, deploy it to your services, confirm requests succeed and then delete the old key. Harbor allows up to 5 active keys so you can overlap the two.

## A key leaked

Delete the key immediately. Deleted keys stop working within a few seconds. Check the audit log for requests you do not recognize.
TXT,
    ],
    [
        'title' => 'Webhook delivery and retries', 'category' => 'API and webhooks', 'author' => 'omar@example.test', 'tags' => 'webhooks, api, events',
        'body' => <<<'TXT'
Webhooks tell your server when something happens in Harbor, such as a finished deployment. Harbor sends an HTTP POST with a JSON body to the URL you register.

## Respond quickly

Return a 2xx status within 10 seconds. Do slow work in a queue after you have acknowledged the webhook. Any other response, or a timeout, counts as a failed delivery.

## Retry schedule

Failed webhooks are retried up to 6 times with growing delays: 1 minute, 5 minutes, 30 minutes, 2 hours, 6 hours and 24 hours. After the last retry the event is marked failed and shown in the delivery log.

## Verify the signature

Every webhook carries an HMAC signature header computed with your signing secret. Compute the same HMAC over the raw request body and compare the two values in constant time before you trust the payload.

## Handle duplicates

Retries mean your endpoint can receive the same event twice. Store the event id and ignore ids you have already processed.
TXT,
    ],
    [
        'title' => 'Rate limits', 'category' => 'API and webhooks', 'author' => 'omar@example.test', 'tags' => 'api, limits',
        'body' => <<<'TXT'
The Harbor API limits how many requests a key can send, to keep the service fast for everyone.

## Default limits

Each API key can make 600 requests per minute. Endpoints that start deployments allow 30 requests per minute. Limits are counted per key, not per IP address.

## Reading the rate limit headers

Every response includes the remaining quota and the time when the window resets. When you exceed the limit the API returns status 429 and a Retry-After header with the number of seconds to wait.

## Backing off

Wait for the time in Retry-After, then retry. If there is no header, use exponential backoff with a little random jitter so many clients do not retry at the same moment.

## Need more

Teams on the Scale plan can ask for higher limits from Developer settings.
TXT,
    ],
    [
        'title' => 'Deploy your first app', 'category' => 'Deployments', 'author' => 'hana@example.test', 'tags' => 'deploy, getting-started, cli',
        'body' => <<<'TXT'
This guide takes a Node or PHP app from your laptop to a live URL in about five minutes.

## Install the CLI

Install the Harbor command line tool and sign in. The login opens your browser once and stores a token on your machine.

```
npm install -g @harbor/cli
harbor login
```

## Create a project

Run the init command in your app folder. Harbor detects the framework, writes a harbor.json file and asks for a project name.

## Deploy

Run the deploy command. Harbor builds your app, runs the health check and switches traffic only when the new version is healthy.

```
harbor deploy --env production
```

## Check the logs

Stream the build and runtime logs with the logs command. A failed health check stops the release and leaves the previous version running.
TXT,
    ],
    [
        'title' => 'Rollbacks and release history', 'category' => 'Deployments', 'author' => 'hana@example.test', 'tags' => 'deploy, rollback, releases',
        'body' => <<<'TXT'
Every deployment creates a release. If a release misbehaves, you can go back to an earlier one in seconds.

## See your releases

Open the Releases tab. Each release shows the commit, who deployed it, the build time and whether the health check passed.

## Roll back

Select an earlier release and choose Roll back to this version. Harbor does not rebuild: it reuses the stored build, so the rollback takes a few seconds.

## What a rollback does not undo

A rollback changes the code and the configuration snapshot only. Database migrations are not reversed, so write migrations that old code can still run against.

## Retention

Harbor keeps the last 30 releases for each environment. Older builds are removed to save space.
TXT,
    ],
    [
        'title' => 'Custom domains and SSL certificates', 'category' => 'Deployments', 'author' => 'hana@example.test', 'tags' => 'domains, ssl, deploy',
        'body' => <<<'TXT'
Point your own domain at a Harbor project and we issue and renew the SSL certificate for you.

## Add the domain

Open the project, select Domains and enter your domain name. Harbor shows the DNS records to create at your registrar.

## DNS records

Create a CNAME record for subdomains such as www, and an ALIAS or A record for the bare domain. DNS changes usually take effect within minutes but can take up to 48 hours.

## SSL certificates

After DNS resolves, Harbor requests a free certificate automatically and renews it 30 days before it expires. If the certificate stays pending, check that no CAA record blocks our certificate authority.

## Redirect www to the bare domain

Choose your preferred host under Domains and enable redirect. Harbor sends a permanent redirect from the other host.
TXT,
    ],
    [
        'title' => 'Getting started with Harbor', 'category' => 'Getting started', 'author' => 'sara@example.test', 'tags' => 'getting-started, overview',
        'body' => <<<'TXT'
Harbor hosts web apps, APIs and background workers. This page is the shortest path from sign-up to a running project.

## Create your account

Sign up with your work email, verify it and pick a plan. The Free plan includes one project and one custom domain, with no credit card.

## Pick where to go next

- Deploy your first app with the command line tool.
- Add a custom domain and an SSL certificate.
- Invite your team and assign roles.
- Turn on two-factor authentication.

## Getting help

Search this knowledge base first. If you cannot find an answer, open a ticket from the Help menu and include the project name and the time the problem started.
TXT,
    ],
];

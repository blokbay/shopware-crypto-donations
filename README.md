# Blokbay Crypto Donations – Decentralized USDT & USDC Payments for Shopware 6

> **Decentralized crypto payment gateway** by [Blokbay](https://blokbay.com/crypto-payment-gateway): non-custodial, each payment is settled on the blockchain and goes straight to your own wallet, never to a Blokbay wallet. The 1% fee is withheld in the same transaction.

**All Blokbay crypto payment plugins and guides: https://blokbay.com/crypto-payment-gateway#plugins**

Accept crypto donations (USDT, USDC, ETH, BTC, SOL) straight to the wallet of your organization: Blokbay never holds the funds, fixed
fee of 1% per donation, no monthly cost, no documents to send.

- Donation page: `https://YOUR-SHOP/blokbay/donate`.
- Shopping Experiences: block "Crypto donate button" (category Commerce) with its own title, suggested amounts, currency, custom amount
  with minimum and maximum, purposes, button text, optional email field and thank-you message. Empty fields use the plugin settings.
- The page only sends which suggested amount was chosen, or the custom amount: the server reads the settings of the saved element again
  and checks the amount against the minimum and maximum, so amounts, currency and purposes cannot be changed in the page. Light limit of
  attempts from the same address.
- After paying, the donor comes back to a thank-you page; if the confirmation is still on its way the page asks the Blokbay API.
- Orders > Crypto donations: list with amount, purpose, status, optional email, coin, network and transaction, and the total received.

Requires the extension **Blokbay crypto payments** (BlokbayPayment 1.2 or later): the donation events arrive on its webhook URL (one
URL per Blokbay account). Shopware 6.7. You remain responsible for your fundraising and your obligations towards donors; no tax receipts.

---

# Blokbay Krypto-Spenden für Shopware 6 (Deutsch)

Krypto-Spenden direkt in das Wallet Ihrer Organisation: Spendenseite `/blokbay/donate` und Block „Crypto donate button“ in den
Erlebniswelten (Betragsvorschläge, freier Betrag mit Minimum und Maximum, Verwendungszweck, Dankesnachricht). Die Beträge werden auf dem
Server geprüft. Blokbay verwahrt nie Gelder, 1 % pro Spende. Übersicht unter Bestellungen > Crypto donations. Benötigt „Blokbay
Krypto-Zahlungen“ (gleiche Webhook-URL).

## Test mode

In the Blokbay dashboard ([Payments on your site](https://blokbay.com/dashboard/gateway)) turn on Test mode. It is off by default and turns off on its own after 24 hours. While it is on, the payments your site creates are test payments: the payment page says TEST, shows no address or QR code and has a "Simulate payment" button, which sends your site the usual payment.paid webhook with "test": true. No money moves and no fee is charged.

Warning: while test mode is on, real donations on your site can also be completed without any payment. Turn it off before you go back to real sales.

A real payment of 1 USD with USDC on Polygon or Base also stays available, for a few cents of network fee.

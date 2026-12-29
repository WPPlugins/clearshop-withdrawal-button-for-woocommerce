=== ClearShop Withdrawal Button for WooCommerce ===
Contributors: cleardatatools
Tags: withdrawal button, widerrufsbutton, omnibus, lowest price, legal guarantee
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

EU withdrawal button with official wording in 24 languages, legal guarantee notice and 30-day lowest price for WooCommerce.

== Description ==

Selling to consumers in the European Union? Three rules touch almost every online store. This plugin gives you a tool for each of them.

= 1. Withdrawal button =

Since 19 June 2026, online stores must let consumers withdraw from a contract online (Article 11a of Directive 2011/83/EU, added by Directive (EU) 2023/2673).

* A clear link on every page, in the customer account, next to each order and in order emails
* A short form in two steps: check the statement, then confirm
* Button texts taken from the official language versions of the law, in 24 languages, chosen by the language of the page
* An automatic email to the customer with the content, date and time of the withdrawal
* An email to you, a note in the order and a list of all withdrawals with the 14-day date
* Works for guests, without a login and without JavaScript
* An expired page never loses the text of the customer

= 2. Legal guarantee notice =

Since 27 September 2026, stores must show the harmonised EU notice about the legal guarantee (Implementing Regulation (EU) 2025/1960). Upload the official file for each language of your store. The plugin shows it on the pages of physical products and in the checkout.

= 3. Lowest price of the last 30 days =

When you announce a price reduction, you must show the lowest price of the 30 days before it (Article 6a of Directive 98/6/EC, known as Omnibus). The plugin records every price change of products and variations and shows the right price next to the sale price.

* Also works with scheduled sales and with prices changed by imports
* Never guesses: without earlier prices, nothing is shown

= Good to know =

* Works with the block checkout and the classic checkout, and with High-Performance Order Storage
* Works with WPML and Polylang
* No external services and no tracking. All data stays in your store
* Supports the WordPress tools to export and erase personal data
* Templates can be changed in your theme

= Pro =

The free plugin is complete. The separate plugin [ClearShop Withdrawal Button Pro](https://checkout.freemius.com/plugin/51653/plan/91681/) adds item selection for partial withdrawals, an own order status, deadline reminders, CSV export, product safety details (GPSR) and the GARAN label.

This plugin gives you technical tools. It does not make a store compliant by itself and is not legal advice. National rules can differ, so ask a lawyer when you are not sure.

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. The page with the withdrawal form is created for you, and the link appears at the bottom of every page.
3. Open WooCommerce > EU Shop Tools > Settings, and check the email address for new withdrawals.
4. Download the official guarantee notice from the European Commission, choose it in the settings and turn the notice on.
5. Send yourself a test withdrawal.

== Frequently Asked Questions ==

= Does the plugin refund the money? =

No. A withdrawal is a statement of the customer. You check it and refund the order in WooCommerce as usual.

= Can a customer withdraw without an account? =

Yes. The form asks for the name, the email address and the order number.

= What happens when the order number is wrong? =

The statement is still saved and confirmed, because it may be valid. You see "no matching order" in the list and can look for the order by hand. The customer is not told whether an order exists. This protects the data of other customers.

= Can I change the button texts? =

Yes, in the settings. When the fields are empty, the official wording is used.

= Why is no lowest price shown on my running sale? =

The plugin knows prices only from the day it was turned on. The text appears for reductions that start after that day.

= Several reductions one after another? =

By default each new reduction is compared with the 30 days before it. Some countries allow step-by-step reductions to use the price before the first one. Developers can turn this on with the filter `cseuc_progressive_reduction`.

= The link does not fit my design =

Turn off the link at the bottom and place `[cseuc_withdrawal_link]` in your footer, or add the page to your footer menu.

== Screenshots ==

1. The withdrawal form
2. The customer checks the statement and confirms
3. Receipt with date, time and reference
4. Lowest price of the last 30 days on a product page
5. List of withdrawals in WooCommerce
6. Settings

== Changelog ==

= 1.0.1 =
* Added a tab with information about the separate Pro plugin.

= 1.0.0 =
* First version.

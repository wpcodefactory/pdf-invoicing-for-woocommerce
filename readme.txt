=== PDF Invoices for WooCommerce: Packing Slips, Credit Notes & E-Invoices ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas, aegkr
Tags: woocommerce, pdf, invoice, credit note, packing list
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.0.1
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Good-looking PDF invoices and packing slips, attached to WooCommerce emails and ready in two minutes, with a live preview.

== Description ==

**PDF Invoices for WooCommerce** makes invoices and packing slips from your orders, attaches them to the WooCommerce emails and lets customers download them. Fill in your business details once, pick a template, and see the result next to your settings before you save.

### Main features ###

* **Ready templates**: Simple and Modern, with your logo, accent colour and the fields you choose. Or write your own HTML with our shortcodes.
* **Live preview** of any order while you change the settings.
* **Your business** details (name, address, VAT ID, registration number, logo, footer) in one place, used by every document.
* **Automatic or by hand**: make documents when an order is placed, paid or changes status, or from the order screen.
* **Email attachments** for any WooCommerce email, and a download link in customer emails that also works for guests.
* **My Account** downloads, by order status.
* **Numbering** with your own format, an optional yearly restart, and a lock so two orders never get the same number.
* **Keep issued documents unchanged**: the number and the PDF are stored when the document is made; "Regenerate" makes a new copy with the same number.
* **Every language**: DejaVu Sans prints Greek, Cyrillic and other letters; right-to-left layout.
* **AI helpers** (WPFactory AI credits, optional): match the template to your brand, check your invoice for missing legal details, translate the labels.
* Bulk download or print for many orders at once. HPOS compatible.

### Pro ###

[PDF Invoices Pro](https://wpfactory.com/item/pdf-invoicing-for-woocommerce/) adds:

* **E-invoices**: ZUGFeRD / Factur-X (PDF/A-3 with the XML inside) and XRechnung / Peppol UBL, for the German, French and Belgian rules.
* **Credit notes** for refunds, with their own numbers, and **proforma invoices**.
* **Payment QR code** (SEPA) or an order link QR on the invoice.
* **Document language per order** with WPML or Polylang.
* **Monthly archive**: a ZIP of last month's documents for your accountant, by email if you like.

### Feedback ###

* We are open to your suggestions and feedback. Thank you for using or trying out one of our plugins!
* [Visit plugin site](https://wpfactory.com/item/pdf-invoicing-for-woocommerce/).

== External services ==

This plugin can use WPFactory AI (https://ai.wpfactory.com), a service by WPFactory, for its AI features, paid with WPFactory credits. Nothing is sent until a site administrator connects the site on the AI Credits screen with an email address and a 6-digit code sent to it. When connecting, the site address and that email address are sent. After that, the text of each AI request the plugin makes is sent when a user starts it; WPFactory AI passes it to Anthropic, its AI provider, to produce the answer. WPFactory AI keeps only numbers about each request (tokens, credits, time), never its content. Terms: https://wpfactory.com/terms-conditions/#wpfactory-ai Privacy: https://wpfactory.com/privacy-policy/#wpfactory-ai

For this plugin, an AI request contains your store name and logo ("Match my brand"), your store country, currency, tax settings and the text of one invoice with the customer's name, email, phone and address replaced by placeholders ("Check my invoice"), or the label words of a document ("Translate labels"). It never contains customer names, emails or addresses.

== Installation ==

1. Upload the entire plugin folder to the `/wp-content/plugins/` directory, or install it from "Plugins > Add New".
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Open "WPFactory > PDF Invoices", fill in "Your business" and check the invoice preview.

== Frequently Asked Questions ==

= I updated from version 2. Did anything change for my invoices? =

No. Your documents, numbers, templates, emails and My Account buttons stay as they were. The settings moved from "WooCommerce > Settings > PDF Invoicing" to "WPFactory > PDF Invoices"; the old address takes you there. The new templates and options are there for you to switch on.

= Can I use my own design? =

Yes. Choose "Custom HTML (advanced)" as the template and write the header, content and footer with our shortcodes, as in version 2.

= Do customers get the invoice by email? =

Choose the emails on the document's "Emails and downloads" tab. You can also add a download link to customer emails, which works for guests too.

= My invoice shows strange characters instead of letters. =

Choose the font "DejaVu Sans (all languages)" on the Template tab. It prints Greek, Cyrillic and many other alphabets.

= Can I change an invoice after it was sent? =

With "Keep issued documents unchanged" on, the PDF stays as it was made. Use "Regenerate" on the order to make a new copy with the same number.

= Do I need AI credits? =

No. The AI helpers are optional, and nothing is sent until you connect.

== Changelog ==

= 3.0.1 - 27/12/2026 =
* Fix - Number format help: the year tag is `[doc_formatted_date datetime_format="Y"]`, and the "Next number" example now matches the PDF.
* Fix - `[refund_total]`, `[refund_reason]` and `[refund_nr]` outside `[each_refund]` print nothing instead of stopping the page.
* Fix - `[page_break]` and `[checkbox]` now work inside `[if]`, `[each_item]`, `[each_refund]`, `[translate]` and `[paragraph]`.
* Fix - `<tcpdf method="..." />` tags and `[page_break mode="tcpdf"]` work again for the methods in "Allowed TCPDF methods"; saving Custom HTML keeps them.
* Fix - Yearly restart: the first document of a new year starts at 1 even when no document was made since turning it on, and the running number box shows 1.
* Fix - Overview "made this month" counted only the 200 most recently changed orders.
* Fix - Packing slip weight can be turned off.
* Fix - Credit note made again (Pro): the credit note list uses the new file.
* Fix - "Language of each order" help no longer names TranslatePress.
* Fix - Adding a credit note or proforma (Pro) now says when it is made; the list shows "Automatic: every refund" for credit notes.
* Fix - "Translate labels" is hidden for the Custom HTML look.
* Tweak - QR code (Pro): one control per look, and a new "QR code holds" choice (payment details or order link).

= 3.0.0 - 22/12/2026 =
* New - New screens under WPFactory > PDF Invoices: Overview, Documents, Your business, Advanced. The old settings address takes you there.
* New - Simple and Modern templates with your logo, accent colour and the fields you choose. Custom HTML stays available.
* New - Live preview of any order next to the settings, before you save.
* New - Your business details (name, address, VAT ID, registration number, logo, footer) used by every document, with new shortcodes.
* New - Keep issued documents unchanged: the number and PDF are stored when made; Regenerate makes a new copy with the same number.
* New - Download link for customers in emails and on the thank-you page, also for guests. My Account downloads by order status.
* New - Yearly restart of document numbers.
* New - AI helpers on WPFactory AI credits: Match my brand, Check my invoice, Translate labels. Optional; nothing is sent before you connect.
* New - Pro: ZUGFeRD / Factur-X and XRechnung / Peppol e-invoices, credit notes for refunds, proforma invoices, payment QR code, document language per order (WPML, Polylang), monthly archive.
* Improved - New installs get a working invoice right away: made on Processing and Completed and attached to those emails.
* Fix - Emailed and bulk PDFs are written to a protected folder and removed after use, no longer left in the server's temp folder.
* Fix - Two orders arriving together can no longer get the same number.
* Fix - A PDF error no longer stops the page: the email goes out, and the order gets a note with the reason.
* Fix - Customers can only open documents shown to them in My Account.
* Fix - Footer text now shows on right-to-left documents.
* Dev - TCPDF updated to 6.11.4, FPDI to 2.6.12. Requires WordPress 6.4.
* Dev - New hooks for document types, templates, attachments and screens.
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.4).
* Tested up to: 7.2.

= 2.5.1 - 23/11/2026 =
* WC tested up to: 11.3.

= 2.5.0 - 25/10/2026 =
* Dev - The free plugin version can now handle an unlimited number of document types.
* Dev - Nonces added.
* Dev - Output escaped (including shortcodes).
* Dev - Shortcodes - `[prop]` - `order_func`, `item_func`, `item_product_func` - Only `get_` functions are now allowed.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.7).
* Dev - WPFactory Key Manager - Library updated (to v1.1.1).
* WC tested up to: 11.2.
* Tested up to: 7.1.
* Requires at least: 4.5.
* Requires PHP: 7.4.

= 2.4.8 - 24/05/2026 =
* WC tested up to: 10.7.
* Tested up to: 7.0.

= 2.4.7 - 23/01/2026 =
* Dev - Developers - `alg_wc_pdf_invoicing_get_doc_option` filter added.

= 2.4.6 - 22/12/2025 =
* Dev - Shortcodes - `[order_total_tax_percent]` - Algorithm updated; `total` attribute (added in v2.4.4) removed.

= 2.4.5 - 19/12/2025 =
* Dev - Shortcodes - `[line]` shortcode added.
* Dev - Content Options - Line color - Description tip added.

= 2.4.4 - 18/12/2025 =
* Dev - Footer Options - "Footer line color" option added.
* Dev - Shortcodes - `[prop]` - `multiple_find` and `multiple_replace` attributes added.
* Dev - Shortcodes - `[order_total_tax_percent]` - `total` attribute added (`subtotal` option).

= 2.4.3 - 15/12/2025 =
* Dev - Shortcodes - `[translate]` shortcode added (WPML, Polylang, TranslatePress).
* Dev - Shortcodes - Code refactoring.
* WC tested up to: 10.4.
* Tested up to: 6.9.

= 2.4.2 - 15/10/2025 =
* Dev - Shortcodes - `[order_total_tax_percent]` shortcode added.
* Dev - Shortcodes - Code refactoring.

= 2.4.1 - 06/10/2025 =
* Dev - WPFactory Recommendations - Library updated (to v1.0.6).
* Dev - Developers - Shortcodes - `alg_wc_pdf_invoicing_return_prop` filter - Pass object as third parameter.
* WC tested up to: 10.2.

= 2.4.0 - 09/09/2025 =
* Dev - Content Options - HTML content - Integrated a rich text editor.
* Dev - Content Options - HTML content - Added shortcode selector with search.
* Dev - Content Options - HTML content - Default value updated.
* Dev - Styling and Filtering Options - HTML content filters - Replace line breaks - Default to `yes`.
* Dev - Shortcodes - `[break]` shortcode added.
* Dev - Shortcodes - `[paragraph][/paragraph]` shortcode added.
* WC tested up to: 10.1.

= 2.3.0 - 02/07/2025 =
* Dev - Security - Output escaped.
* Dev - Security - Input sanitized.
* Dev - WPFactory Admin Menu - Library updated.
* Dev - WPFactory Admin Menu - Moved to the `init` hook.
* Dev - WPFactory Admin Menu - Icon added.
* Dev - WPFactory Recommendations - Moved to the `init` hook.
* Dev - WPFactory Key Manager - Library updated.
* Dev - WPFactory Key Manager - Moved to the `init` hook.
* Dev - Print.js library - Store locally.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* WC tested up to: 9.9.
* Tested up to: 6.8.

= 2.2.4 - 02/01/2025 =
* Dev - General - "View PDFs in a new tab" option added (defaults to `no`).
* Dev - Composer - `autoloader-suffix` param added.
* WC tested up to: 9.5.

= 2.2.3 - 04/12/2024 =
* Dev - Compatibility - "Min Max Step Quantity Limits Manager for WooCommerce" plugin decimal quantity compatibility added.
* Dev - Key Manager - Library updated.

= 2.2.2 - 21/11/2024 =
* Dev - Security - Output escaped.
* Dev - Recommendations - Library updated.
* Dev - Coding standards improved.
* Dev - Code refactoring.
* WC tested up to: 9.4.
* Tested up to: 6.7.
* Plugin name updated.

= 2.2.1 - 28/10/2024 =
* Dev - Admin settings descriptions updated.
* Dev - Code refactoring.

= 2.2.0 - 16/10/2024 =
* Dev - General - Advanced Options - "Early TCPDF load" option added (defaults to `no`).
* Dev - General - Advanced Options - "Allowed TCPDF methods" option added (defaults to an empty string).
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - "Key Manager" added.
* Dev - "Recommendations" added.
* Dev - TCPDF - Library updated (v6.7.6).
* Dev - Code refactoring.
* WC tested up to: 9.3.

= 2.1.4 - 31/07/2024 =
* WC tested up to: 9.1.
* Tested up to: 6.6.

= 2.1.3 - 28/05/2024 =
* Dev - Shortcodes - `[order_shipping_total_incl_tax]` shortcode added.
* Dev - Shortcodes - `[order_shipping_total_excl_tax]` shortcode alias (for the `[order_shipping_total]`) added.
* WC tested up to: 8.9.
* Tested up to: 6.5.
* WooCommerce added to the "Requires Plugins" (plugin header).

= 2.1.2 - 11/03/2024 =
* Dev - Shortcodes - `[order_billing_last_name]` shortcode added.
* Readme.txt - Tags - `woo commerce` tag removed.

= 2.1.1 - 07/03/2024 =
* Dev - Shortcodes - `[order_checkout_payment_url]` shortcode added.
* Dev - Code refactoring.

= 2.1.0 - 22/02/2024 =
* Dev - PHP 8.2 compatibility - "Creation of dynamic property is deprecated" notice fixed.
* Dev - Code refactoring.
* WC tested up to: 8.6.

= 2.0.1 - 02/02/2024 =
* Fix - HPOS compatibility - "Order list columns", "Order edit page meta box", "Order bulk actions".
* WC tested up to: 8.5.
* Tested up to: 6.4.

= 2.0.0 - 26/09/2023 =
* Dev - "High-Performance Order Storage (HPOS)" compatibility.
* Dev - Admin settings descriptions updated.
* Dev - Minor code refactoring.

= 1.9.3 - 26/09/2023 =
* WC tested up to: 8.1.
* Tested up to: 6.3.
* Plugin icon, banner updated.

= 1.9.2 - 21/06/2023 =
* Fix - Sequential counters on fresh installs issue fixed.

= 1.9.1 - 19/06/2023 =
* WC tested up to: 7.8.
* Tested up to: 6.2.

= 1.9.0 - 23/03/2023 =
* Dev - "Update counter" MySQL transaction code improved.
* Dev - "Create doc" button redesigned (using dashicon instead of text now).
* Dev - Developers - Shortcodes - `[each_item]` - `alg_wc_pdf_invoicing_shortcode_each_item_items`, `alg_wc_pdf_invoicing_shortcode_each_item_before_item`, `alg_wc_pdf_invoicing_shortcode_each_item_after_item` filters added.
* Dev - Code refactoring.
* WC tested up to: 7.5.

= 1.8.0 - 16/12/2022 =
* Fix - "Notice: Constant K_TCPDF_CALLS_IN_HTML already defined in..." fixed.
* Dev - General - Advanced Options - "Use custom config" option added (defaults to `yes`). It uses the `K_TCPDF_EXTERNAL_CONFIG` constant to load a custom `tcpdf_config.php` file.
* Dev - General - Advanced Options - Use custom config - "TCPDF methods in HTML" option added (defaults to `yes`). Sets the `K_TCPDF_CALLS_IN_HTML` constant.
* Dev - General - Advanced Options - "Set default images directory" option added (defaults to `yes`). Sets the `K_PATH_IMAGES` constant.
* Dev - Doc - Page Options - "Page foreground image" option added.
* Dev - Developers - `alg_wc_pdf_invoicing_create_docs` filter added.
* WC tested up to: 7.2.
* Tested up to: 6.1.

= 1.7.1 - 30/10/2022 =
* Dev - Shortcodes - `[prop]` - `subtract` and `divide` attributes added.

= 1.7.0 - 24/10/2022 =
* Dev - Now checking if classes (`TCPDF` and `\setasign\Fpdi\TcpdfFpdi`) exist before including the libraries.
* Dev - Shortcodes - `[each_item]` - Now checking if it's a valid `$order`.
* Dev - Developers - `alg_wc_pdf_invoicing_doc_created` and `alg_wc_pdf_invoicing_doc_removed` actions added.
* Dev - Minor code refactoring.
* Deploy script added.
* WC tested up to: 7.0.

= 1.6.0 - 01/08/2022 =
* Fix - Doc - Content Options - HTML content - Typo in the default value fixed.
* Dev - Doc - Page Options - "Page background image" option added.
* Dev - Shortcodes - `[page_break]` shortcode added.
* Dev - Shortcodes - `[each_item]` - `product_id` attribute added.
* Dev - Shortcodes - `[each_item]`, `[each_refund]` - `before` and `after` attributes added.
* Dev - It's now possible to call TCPDF methods in HTML with the `<tcpdf>` tag, e.g., `<tcpdf method="AddPage" />` (`K_TCPDF_CALLS_IN_HTML` constant set to `true`).
* Tested up to: 6.0.
* WC tested up to: 6.7.

= 1.5.0 - 14/04/2022 =
* Fix - Admin actions - Displaying actions for the `refunded` orders as well now.
* Dev - General - Advanced Options - Use monospace font - Now applied in the "Header text" and "Footer HTML content" settings as well.
* Dev - Doc - "Bulk actions" option added.
* Dev - Doc - "Styling and Filtering Options" settings section added: "HTML style" and "HTML content filters" options moved from the "Content Options" subsection.
* Dev - Doc - Page format - "Custom" (and "Custom width", "Custom height") values added.
* Dev - Doc - Create:
    * "On payment complete" trigger added.
    * "On checkout order processed" trigger added.
    * "On order partially refunded" trigger added.
* Dev - Doc - Emails - "Partially refunded order" email added.
* Dev - Doc - Footer:
    * "Footer height" option added.
    * "Footer text color" option added.
    * Footer HTML content - HTML is processed now. Option renamed (was "Footer text").
* Dev - Shortcodes - `[each_refund]` shortcode added.
* Dev - Shortcodes - `[prop]`:
    * `refund_nr` option added.
    * `refund_total` option added.
    * `refund_reason` option added.
    * `order_total_refunded` option added.
    * `order_total_tax_refunded` option added.
    * `order_total_shipping_refunded` option added.
    * `order_status` option added.
    * `order_total_items_qty` option added.
    * `order_total_excl_tax_excl_shipping` option added.
    * `item_product_image` option added.
    * `format` - `price` - Taking into account current order currency now.
    * `doc_formatted_date` - `add_days` attribute added.
    * `item_product_meta` - `use_parent` attribute added.
* Dev - `get_pdf()`: Checking if `K_PATH_IMAGES` is defined now.
* Dev - Merge PDFs: FPDI library (v2.3.6) added.
* Dev - "TCPDF" library updated to v6.4.4 (was v6.3.2).
* Dev - Code refactoring.
* WC tested up to: 6.4.
* Tested up to: 5.9.

= 1.4.0 - 09/08/2021 =
* Dev - General - Admin order edit page meta box added.
* Dev - General - Admin actions - "Print" button added.
* Dev - General - Admin actions - Images replaced with icons.
* Dev - General - Advanced Options - "Shortcode prefix" option added (defaults to empty string).
* Dev - General - Advanced Options - "Suppress errors" option added (defaults to `yes`).
* Dev - General - Advanced Options - "Use monospace font" option added (defaults to `no`).
* Dev - Page Options - "RTL" option added.
* Dev - Header Options - "Header text alignment" option added.
* Dev - Header Options - "Header text color" option added.
* Dev - Header Options - "Header line color" option added.
* Dev - Header Options - "Header image width" option added.
* Dev - Header Options - "Header image alignment" option added.
* Dev - Header Options - "Font" option added.
* Dev - Footer Options - "Font" option added.
* Dev - Content Options - "Line color" option added.
* Dev - Content Options - HTML content filters - "Balance tags" option added (defaults to `yes`).
* Dev - Content Options - HTML content filters - "Replace line breaks" option added (defaults to `no`).
* Dev - Content Options - "Font" option added.
* Dev - Shortcodes - `[prop]` - Aliases added for all properties. Now it's possible to use e.g., `[order_number]` instead of `[prop name="order_number"]`, etc. `[prop]` shortcodes replaced with aliases in doc settings default values.
* Dev - Shortcodes - `[prop]` - `order_tax_totals` option added.
* Dev - Shortcodes - `[prop]` - `order_subtotal_incl_tax` option added.
* Dev - Shortcodes - `[prop]` - `order_total_excl_shipping` option added.
* Dev - Shortcodes - `[prop]` - `item_single_incl_tax` option added.
* Dev - Shortcodes - `[prop]` - `doc_formatted_date` - `datetime_format` attribute added (defaults to `Y-m-d`).
* Dev - Shortcodes - `[prop]` - `order_formatted_date_created` - `datetime_format` attribute added (defaults to `Y-m-d`).
* Dev - Shortcodes - `[prop]` - `find` and `replace` attributes added.
* Dev - Shortcodes - `[current_time]` shortcode added.
* Dev - Shortcodes - `[checkbox]` shortcode added.
* Dev - Code refactoring.
* WC tested up to: 5.5.
* Tested up to: 5.8.

= 1.3.0 - 26/06/2021 =
* Fix - Shortcodes - `[prop]` - `order_func`, `item_func`, `item_product_func` - Now properly checking if function is callable.
* Fix - Spelling error fixed in "number to words" function for the Lithuanian language.
* Dev - Doc - "My account" option added.
* Dev - Admin - Orders list - Showing created documents for cancelled orders now.
* Dev - Admin - Settings restyled.
* Dev - Localization - `load_plugin_textdomain()` moved to the `init` action.
* Dev - Code refactoring.
* WC tested up to: 5.4.
* Tested up to: 5.7.

= 1.2.2 - 04/08/2020 =
* Dev - Adding order notes on doc creation and removal now. `alg_wc_pdf_invoicing_add_order_notes` filter added (defaults to `true`).
* WC tested up to: 4.3.

= 1.2.1 - 19/06/2020 =
* Dev - Doc - "Margin" options added.
* Dev - Shortcodes - `[each_item]` - Optional `type` attribute added (defaults to `line_item`).
* Dev - Shortcodes - `[prop]` - `order_total_items_count` - Optional `type` attribute added (defaults to `line_item`).
* Dev - Shortcodes - `[prop]` - Shortcodes are now processed in optional `add` and `multiply` attributes.
* WC tested up to: 4.2.
* Description updated in readme.txt

= 1.2.0 - 03/04/2020 =
* Fix - Shortcodes - Orders - Bulk actions (e.g., email attachments) fixed.
* Dev - Shortcodes - `[prop]` - `item_total_tax_percent` - Not applying `round()` anymore.
* Dev - Shortcodes - `[prop]` - `order_discount` option added.
* Dev - Shortcodes - `[prop]` - `order_discount_incl_tax` option added.
* Dev - Shortcodes - `[prop]` - `order_discount_tax` option added.
* Dev - Shortcodes - `[prop]` - `order_discount_percent` option added.
* Dev - Shortcodes - `[prop]` - `item_subtotal` option added.
* Dev - Shortcodes - `[prop]` - `item_subtotal_tax` option added.
* Dev - Shortcodes - `[prop]` - `item_discount` option added.
* Dev - Shortcodes - `[prop]` - `item_discount_incl_tax` option added.
* Dev - Shortcodes - `[prop]` - `item_discount_tax` option added.
* Dev - Shortcodes - `[prop]` - `item_discount_percent` option added.
* Dev - Shortcodes - `alg_wc_pdf_invoicing_return_prop` filter added.
* Dev - Admin settings descriptions updated.
* Tested up to: 5.4.
* WC tested up to: 4.0.

= 1.1.1 - 12/02/2020 =
* Fix - Emails - Possible "Too few arguments ..." error fixed.

= 1.1.0 - 04/02/2020 =
* Dev - Doc - "Enable header" option added.
* Dev - Doc - "Header font size" option added.
* Dev - Doc - "Enable footer" option added.
* Dev - Doc - "Footer text" option added.
* Dev - Doc - "Footer text alignment" option added.
* Dev - Doc - "Footer font size" option added.
* Dev - Doc - "Font size" option added.
* Dev - Admin settings restyled (divided into subsections).
* Dev - `Alg_WC_PDF_Invoicing_TCPDF` class added.
* Dev - Shortcodes - `[prop]` - `item_total_tax_percent` option added.
* Dev - Shortcodes - `[prop]` - `item_total_incl_tax` option added.
* Dev - Shortcodes - `[prop]` - `item_total_tax` option added.
* Dev - Shortcodes - `[prop]` - `order_subtotal` option added.
* Dev - Shortcodes - `[prop]` - `order_billing_first_name` option added.
* WC tested up to: 3.9.

= 1.0.2 - 21/01/2020 =
* Dev - Shortcodes - `before` and `after` attributes are now displayed for non-empty values only.

= 1.0.1 - 16/01/2020 =
* Fix - Shortcodes - `item_product` shortcodes fixed.
* Dev - Shortcodes - `[prop]` - `item_product_id` option added.
* Dev - Shortcodes - `[prop]` - `item_product_taxonomy` option added.

= 1.0.0 - 14/01/2020 =
* Initial Release.

== Upgrade Notice ==

= 1.0.0 =
This is the first release of the plugin.

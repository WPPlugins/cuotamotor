=== CuotaMotor ===
Contributors: interactivo
Tags: loan calculator, financing, installments, woocommerce, chile
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Loan calculator for Chilean stores: shows the monthly payment with its CAE and total cost of credit, and lets shoppers ask for the loan by WhatsApp.

== Description ==

CuotaMotor adds a "Calcular cuota" (calculate payment) button to product pages, so shoppers can estimate a loan for a motorcycle, a car or any other high-ticket item before they talk to a sales rep. It is built for Chilean stores: amounts in pesos, and the CAE (equivalent annual rate) and total cost of credit are shown next to every payment, as Chilean consumer law requires (Ley 19.496, art. 17 G).

= Features =

* One lender with its monthly rate, terms, minimum down payment, fees, monthly insurance and stamp tax.
* Per product: list price, financing price and bonus. It can also read those values from custom fields you already use.
* "Calcular cuota" button inside the price box and a mobile-friendly financing window.
* Optional "from" payment in the price box, always with its CAE and total cost.
* When the shopper is ready, "Solicitar por WhatsApp" and "Solicitar por correo" buttons open their own WhatsApp or email with a message that already includes the product, down payment, terms, payment, CAE and total cost.
* Shortcode: `[cuotamotor]` or `[cuotamotor producto="123"]`.
* Light or dark window and your brand color.

= Reference values only =

All calculations run on your own site with the values you enter. CuotaMotor is not a lender, does not grant credit and does not connect to any lender. The lender gives the official values when it evaluates each request.

= No personal data stored =

CuotaMotor does not collect, store or send any personal data. The WhatsApp and email buttons only open the shopper's own app with a pre-written message; nothing is sent until the shopper sends it.

= CuotaMotor Pro =

For dealers that work with several lenders, [CuotaMotor Pro](https://interactivo.cl/cuotamotor-simulador-de-credito-woocommerce/) adds several lenders chosen per product, balloon-payment credit, pre-approval requests with RUT validation stored in WordPress, email notifications, CSV export and consent texts for Chile's data protection law (Ley 21.719).

= For developers =

* Filters: `cuotamotor_capability`, `cuotamotor_post_types`, `cuotamotor_product_data`, `cuotamotor_summary_priority`.
* The calculation lives in PHP (`includes/class-cuotamotor-calc.php`) and JavaScript (`assets/js/cuotamotor.js`) and both must stay in sync.

== Installation ==

1. Upload the plugin through Plugins > Add New > Upload Plugin, or search for "CuotaMotor".
2. Activate it.
3. Go to CuotaMotor in the admin menu and enter your lender (rate, terms, down payment, fees and insurance) and your store's WhatsApp number or email.
4. Edit a product and fill in the "CuotaMotor" box (list price, financing price and bonus). The button appears on the product page.

== Frequently Asked Questions ==

= Is the payment shown an offer? =

No. It is a reference estimate calculated with the values you enter, and the window says so. The lender gives the official values.

= Does it work without WooCommerce? =

It is designed for WooCommerce product pages. Without WooCommerce it can be used on other post types through the `cuotamotor_post_types` filter and the shortcode.

= Where do shopper requests go? =

To your WhatsApp or email, through the shopper's own app. The plugin does not store them. If you need requests stored in WordPress, CuotaMotor Pro does that.

= Can I show more than one lender? =

This edition works with one lender. CuotaMotor Pro supports several lenders and lets you choose them per product.

== Screenshots ==

1. Settings: the lender's rate, terms, down payment, fees and insurance.

== Changelog ==

= 1.1.0 =
* Settings are now sanitized and validated field by field when saved; unexpected fields are discarded.
* Product fields accept amounts written with "$" and thousands separators.

= 1.0.5 =
* First release in the WordPress.org plugin directory.

== Upgrade Notice ==

= 1.1.0 =
Safer handling of the settings form.

= 1.0.5 =
First directory release.

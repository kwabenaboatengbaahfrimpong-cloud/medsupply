# MedSupply

MedSupply is an online shop for medical and surgical supplies in Ghana. Individuals can buy supplies by the pack, and clinics and pharmacies can apply for a business account to get bulk prices and reorder past orders. Staff manage stock, watch expiry dates, approve business licences and update deliveries.

**Live site:** http://169.239.251.102:442/~kwame.boateng/medsupply/

All products, accounts and orders on the site are made-up demonstration data. Payments use Paystack **test mode** only, so no real money is taken.

## What it does

- **Shop:** search and browse by category, view product details, add to cart, check out and track the delivery.
- **Business accounts:** clinics and pharmacies submit a licence reference. Once staff approve it, they see bulk prices and can reorder from their order history.
- **Staff tools:** add and edit products, adjust stock, see items close to expiry, approve or reject licences, and move orders through packed, out for delivery and delivered.
- **Payments:** Paystack's hosted checkout in test mode (card or Mobile Money). An order is confirmed only after the server checks the payment with Paystack.

## How it's built

| Part | Technology |
|---|---|
| Pages | HTML and CSS, rendered by PHP |
| Back end | PHP 8.2+, organised as model, view and controller |
| Database | MySQL (SQLite for local testing) |
| Payments | Paystack API, test mode |

| Folder | What's in it |
|---|---|
| `public/` | The only folder visible on the web: the entry point (`index.php`), stylesheet and images |
| `app/Controllers/` | `ShopController.php`: handles each page, sign-in, permissions and checkout |
| `app/Models/` | `Store.php`: products, prices, orders and stock, using the database |
| `app/Services/` | `Paystack.php`: talks to Paystack and checks payments |
| `app/Views/` | `page.php`: builds the HTML pages |
| `database/` | `schema.mysql.sql`: the MySQL tables (no data). `schema.sql` is the local SQLite version |
| `bin/` | `setup.php` creates the tables and sample data. `reconcile-paystack.php` rechecks payments that got interrupted |
| `tests/` | Automated tests |

## Run it on your own computer

You need PHP 8.2 or newer. From this folder:

```sh
php bin/setup.php
php -S 127.0.0.1:8127 -t public
```

Then open http://127.0.0.1:8127. This uses a local SQLite database with four demo accounts (`shopper@`, `clinic@`, `pharmacy@` and `admin@medsupply.test`), all with the password `MedSupplyDemo!24`. These are for local testing only and don't exist on the live site.

## Database

`database/schema.mysql.sql` creates the six tables: users, products, orders, order items, order events and product photos. It contains no data. On the live server, `bin/setup.php --school` creates the tables and the assessment accounts.

## Settings

Private settings (database login, Paystack test key) go in `config.local.php`, which is never uploaded publicly or committed. Copy `config.local.example.php` to make one.

## Tests

- `php tests/paystack.php` checks the payment rules without going online.
- `python3 tests/smoke.py http://127.0.0.1:8127` runs through the whole shop against a local copy. It creates test orders, so only use it on a throwaway database.

## AI declaration

**Overall split: 55% AI · 45% me.**

I designed MedSupply: the idea, the features, the business rules and the look. I directed AI tools to build it, then tested and corrected each version on the live server. The code itself was written by AI tools from my instructions. Product and hero images were made with AI image tools.

- **OpenAI Codex** wrote the PHP code, database schema, tests and page layout to my specifications, and helped review them.
- **Claude** helped with debugging, deploying to the school server, and polishing text.
- **ChatGPT** helped write the stylesheet.
- **My share:** the idea and proposal, features and business rules, design direction, testing and corrections, the walkthrough video and the client agreement.

The live site has a full AI declaration page, linked from every page's banner and footer.

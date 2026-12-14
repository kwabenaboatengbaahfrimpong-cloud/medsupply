"""AI contribution: Codex authored this local HTTP workflow test."""
import http.cookiejar
import json
import os
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

base = sys.argv[1]
assert urllib.parse.urlparse(base).hostname in {"127.0.0.1", "localhost"}, "Use local fixtures only"

def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

def request(browser, page, fields=None, *, status=200, **query):
    url = base + "/?" + urllib.parse.urlencode(dict(page=page, **query))
    data = None if fields is None else urllib.parse.urlencode(fields).encode()
    try:
        response = browser.open(url, data=data, timeout=10)
    except urllib.error.HTTPError as exc:
        response = exc
    with response:
        actual = response.code
        contents = response.read().decode()
        assert actual == status, (page, actual, status, contents[:200])
        return contents, response.geturl()

def post(browser, page, action, http_status=200, **fields):
    html, _ = request(browser, page, **({"id": fields["id"]} if page == "order" else {}))
    match = re.search(r'name="csrf" value="([a-f0-9]+)"', html)
    assert match, (page, "missing CSRF field")
    return request(browser, page, dict(action=action, csrf=match[1], **fields), status=http_status)

access_file = os.environ.get("MEDSUPPLY_TEST_ACCESS_FILE")
accounts = None
if access_file:
    with open(access_file, encoding="utf-8") as saved:
        accounts = json.load(saved)["accounts"]
    assert set(accounts) == {"admin", "shopper", "clinic", "pharmacy"}
    assert len({account["email"] for account in accounts.values()}) == 4
    assert len({account["password"] for account in accounts.values()}) == 4
    assert all(len(account["password"]) >= 32 for account in accounts.values())

def sign_in(browser, who):
    if accounts:
        post(browser, "signin", "signin", **accounts[who])
    else:
        post(browser, "signin", "signin", email=who + "@medsupply.test", password="MedSupplyDemo!24")

guest, clinic, admin, shopper = (client() for _ in range(4))
catalog, _ = request(guest, "catalog")
assert "Nitrile examination gloves" in catalog
if accounts:
    post(guest, "signin", "signin", http_status=422,
         email="admin@medsupply.test", password="MedSupplyDemo!24")
for asset in ("/site.css", "/media/medsupply.svg", "/media/clinic-supplies.webp"):
    with guest.open(base + asset, timeout=10) as static:
        assert static.code == 200 and static.read(1), asset
gloves = re.search(r'page=product&amp;id=(\d+)[^>]*>Nitrile examination gloves', catalog)
assert gloves, "sample gloves are not linked from catalog"
gloves_id = gloves[1]
detail, _ = request(guest, "product", id=gloves_id)
assert "Pack details" in detail and "Box of 100" in detail
request(guest, "product", status=404, id=999999)
request(guest, "catalog", {"action": "add", "id": gloves_id, "quantity": "1"}, status=403)
sign_in(clinic, "clinic")
post(clinic, "catalog", "add", id=gloves_id, quantity="5")
cart, _ = request(clinic, "cart")
assert "325.00" in cart
post(clinic, "cart", "checkout", http_status=422, address="Synthetic delivery address", method="momo", outcome="declined")
cart, _ = request(clinic, "cart")
assert "325.00" in cart
body, order_url = post(clinic, "cart", "checkout", address="Synthetic delivery address", method="momo", outcome="approved")
assert "Nitrile examination gloves" in body and "Confirmed" in body
order_id = urllib.parse.parse_qs(urllib.parse.urlparse(order_url).query)["id"][0]
sign_in(shopper, "shopper")
request(shopper, "order", status=404, id=order_id)
request(shopper, "admin", status=403)
sign_in(admin, "admin")
dashboard, _ = request(admin, "admin")
assert re.search(r'name="status" value="Confirmed".*?Mark packed', dashboard, re.S)
post(admin, "admin", "advance", id=order_id, status="Confirmed")
tracked, _ = request(clinic, "order", id=order_id)
assert "Packed" in tracked
post(clinic, "order", "reorder", id=order_id)
reordered, _ = request(clinic, "cart")
assert "Nitrile examination gloves" in reordered
import uuid
new = client()
email = f"clinic-{uuid.uuid4().hex[:10]}@medsupply.test"
post(new, "register", "register", name="Synthetic Applicant", email=email, password="PracticeOnly!777")
post(new, "account", "apply", business_name="Test Health Centre", licence="DEMO-LICENCE-123")
view, _ = request(new, "account")
assert "pending" in view.lower()
dash, _ = request(admin, "admin")
pending = re.search(r'Test Health Centre.*?name="id" value="(\d+)"', dash, re.S)
assert pending, "could not locate the synthetic application on admin screen"
post(admin, "admin", "review", id=pending[1], decision="approved")
view, _ = request(new, "account")
assert "approved" in view.lower()
from datetime import datetime, timedelta, timezone
today = datetime.now(timezone.utc).date()
item_name = "Synthetic Inventory " + uuid.uuid4().hex[:8]
fields = dict(name=item_name, category="Workwear", description="A practice item",
              pack="One pack", price="15.50", bulk_price="12.25", bulk_min="5",
              stock="14", expiry=(today + timedelta(days=7)).isoformat(), active="1")
post(shopper, "catalog", "save_product", http_status=403, **fields)
admin_view, _ = post(admin, "admin", "save_product", **fields)
assert item_name in admin_view and '14 in stock' in admin_view
def expiry_panel(html):
    panel = re.search(r'<section[^>]*aria-labelledby="expiry-alerts"[^>]*>(.*?)</section>', html, re.S)
    assert panel, "inventory expiry alert panel is missing"
    return panel[1]
assert item_name in expiry_panel(admin_view) and "Expires soon" in expiry_panel(admin_view)
far_name = item_name + " Far"
post(admin, "admin", "save_product", **(fields | dict(name=far_name, expiry=(today + timedelta(days=31)).isoformat())))
admin_view, _ = request(admin, "admin")
assert far_name in admin_view and far_name not in expiry_panel(admin_view)
catalog, _ = request(guest, "catalog", search=item_name)
product = re.search(r'page=product&amp;id=(\d+)[^>]*>' + re.escape(item_name), catalog)
assert product, "new product is not linked from catalog"
detail, _ = request(guest, "product", id=product[1])
assert "14 available" in detail
fields.update(stock="9", expiry=(today - timedelta(days=1)).isoformat())
admin_view, _ = post(admin, "admin", "save_product", id=product[1], **fields)
assert item_name in expiry_panel(admin_view) and "Expired" in expiry_panel(admin_view)
request(guest, "product", status=404, id=product[1])
print("Passed: catalog, CSRF, sign-in, bulk pricing, checkout, ownership, fulfilment, reorder, licence approval, inventory and expiry.")

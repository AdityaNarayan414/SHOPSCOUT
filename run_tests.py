import requests
import re
from bs4 import BeautifulSoup
import sys

BASE_URL = "http://localhost/NEWSHOPSCOUT"

def print_result(feature, result):
    print(f"{feature.ljust(25)} | {result}")

def extract_csrf(html):
    match = re.search(r'name="csrf_token"\s+value="([^"]+)"', html)
    if match:
        return match.group(1)
    match = re.search(r'content="([^"]+)"\s+name="csrf-token"', html)
    if match:
        return match.group(1)
    return ""

session = requests.Session()

print("Feature                   | Result")
print("--------------------------|--------")

try:
    # 1. Login as Customer (we need to register one or just get a session)
    # First, let's just visit login to get CSRF
    res = session.get(f"{BASE_URL}/login.php")
    csrf = extract_csrf(res.text)
    
    # We will just register a new customer to ensure we have access
    import time
    user_email = f"cust_{int(time.time())}@test.com"
    res = session.post(f"{BASE_URL}/register.php", data={
        "name": "Test Cust",
        "email": user_email,
        "password": "password",
        "role": "customer",
        "csrf_token": csrf
    })
    
    # Login as this customer
    res = session.get(f"{BASE_URL}/login.php")
    csrf = extract_csrf(res.text)
    res = session.post(f"{BASE_URL}/login.php", data={
        "email": user_email,
        "password": "password",
        "csrf_token": csrf
    })
    
    # TEST 1: Save Location
    res = session.post(f"{BASE_URL}/customer/location.php", data={
        "action": "manual",
        "address": "Test Address",
        "csrf_token": csrf
    }, allow_redirects=False)
    
    if res.status_code == 302 and "home.php" in res.headers.get("Location", ""):
        print_result("Save Location", "PASS")
    else:
        print_result("Save Location", f"FAIL (Status: {res.status_code}, Location: {res.headers.get('Location')})")

    # TEST 2: Search Product
    res = session.get(f"{BASE_URL}/customer/search.php?q=test")
    if res.status_code == 200 and "Search Results" in res.text:
        print_result("Search Product", "PASS")
    else:
        print_result("Search Product", f"FAIL (Status: {res.status_code})")

    # We need a product ID to test Product pages and Cart. Let's create a shopkeeper and add a product.
    session_seller = requests.Session()
    seller_email = f"shop_{int(time.time())}@test.com"
    
    res = session_seller.get(f"{BASE_URL}/register.php")
    csrf_seller = extract_csrf(res.text)
    session_seller.post(f"{BASE_URL}/register.php", data={
        "name": "Test Seller", "email": seller_email, "password": "password", "role": "shopkeeper", "csrf_token": csrf_seller
    })
    
    res = session_seller.get(f"{BASE_URL}/login.php")
    csrf_seller = extract_csrf(res.text)
    session_seller.post(f"{BASE_URL}/login.php", data={
        "email": seller_email, "password": "password", "csrf_token": csrf_seller
    })
    
    # Setup Shop
    res = session_seller.get(f"{BASE_URL}/seller/shop_setup.php")
    csrf_seller = extract_csrf(res.text)
    session_seller.post(f"{BASE_URL}/seller/shop_setup.php", data={
        "name": "Test Shop", "address": "123 Test St", "description": "Test", "phone": "1234567890", "opening_hours": "9-5", "delivery_available": "on", "csrf_token": csrf_seller
    })
    
    # TEST 10: Add Product
    res = session_seller.get(f"{BASE_URL}/seller/products.php")
    csrf_seller = extract_csrf(res.text)
    
    res = session_seller.post(f"{BASE_URL}/seller/products.php", data={
        "action": "add", "title": "Test Product", "price": "100", "stock": "50", "category_id": "1", "description": "Test Desc", "image_url": "", "csrf_token": csrf_seller
    }, allow_redirects=False)
    
    if res.status_code in [200, 302]:
        print_result("Add Product", "PASS")
    else:
        print_result("Add Product", f"FAIL (Status: {res.status_code})")
        
    # Get product ID by scraping seller/products.php
    res = session_seller.get(f"{BASE_URL}/seller/products.php")
    product_id_match = re.search(r'name="product_id" value="(\d+)"', res.text)
    product_id = product_id_match.group(1) if product_id_match else "1"
    
    # Get shop ID 
    res = session_seller.get(f"{BASE_URL}/seller/store.php")
    csrf_seller = extract_csrf(res.text)

    # TEST 11: Edit Product
    res = session_seller.post(f"{BASE_URL}/seller/products.php", data={
        "action": "edit", "product_id": product_id, "title": "Test Product Updated", "price": "150", "stock": "40", "category_id": "1", "description": "Test Desc", "image_url": "", "csrf_token": csrf_seller
    }, allow_redirects=False)
    if res.status_code in [200, 302]:
        print_result("Edit Product", "PASS")
    else:
        print_result("Edit Product", f"FAIL (Status: {res.status_code})")
        
    # TEST 13: Update Shop Profile
    res = session_seller.post(f"{BASE_URL}/seller/store.php", data={
        "update_shop": "1", "name": "Test Shop Updated", "address": "123 Test St", "description": "Test", "phone": "1234567890", "opening_hours": "9-5", "delivery_available": "on", "csrf_token": csrf_seller
    }, allow_redirects=False)
    if res.status_code in [200, 302] and "Object Not Found" not in res.text:
        print_result("Update Shop Profile", "PASS")
    else:
        print_result("Update Shop Profile", f"FAIL (Status: {res.status_code})")
        
    # TEST 14: Open Orders
    res = session_seller.get(f"{BASE_URL}/seller/orders.php")
    if res.status_code == 200:
        print_result("Open Orders", "PASS")
    else:
        print_result("Open Orders", f"FAIL (Status: {res.status_code})")
        
    # Back to Customer Flow
    res = session.get(f"{BASE_URL}/customer/product.php?id={product_id}")
    csrf = extract_csrf(res.text)
    
    if res.status_code == 200:
        print_result("Open Product", "PASS")
    else:
        print_result("Open Product", f"FAIL (Status: {res.status_code})")
        
    # TEST 4: Add To Cart
    res = session.post(f"{BASE_URL}/api/cart_action.php", data={
        "action": "add", "product_id": product_id, "quantity": "1", "csrf_token": csrf, "ajax": "1"
    })
    if res.status_code == 200 and "success" in res.text:
        print_result("Add To Cart", "PASS")
    else:
        print_result("Add To Cart", f"FAIL (Status: {res.status_code}, Response: {res.text})")
        
    # Find cart_id
    res = session.get(f"{BASE_URL}/customer/cart.php")
    csrf = extract_csrf(res.text)
    cart_id_match = re.search(r'name="cart_id" value="(\d+)"', res.text)
    cart_id = cart_id_match.group(1) if cart_id_match else "1"

    # TEST 5: Increase Quantity
    res = session.post(f"{BASE_URL}/api/cart_action.php", data={
        "action": "update", "cart_id": cart_id, "quantity": "2", "csrf_token": csrf
    }, allow_redirects=False)
    if res.status_code in [200, 302] and "cart.php" in res.headers.get("Location", ""):
        print_result("Increase Quantity", "PASS")
    else:
        print_result("Increase Quantity", f"FAIL (Status: {res.status_code}, Location: {res.headers.get('Location')})")
        
    # TEST 6: Decrease Quantity
    res = session.post(f"{BASE_URL}/api/cart_action.php", data={
        "action": "update", "cart_id": cart_id, "quantity": "1", "csrf_token": csrf
    }, allow_redirects=False)
    if res.status_code in [200, 302] and "cart.php" in res.headers.get("Location", ""):
        print_result("Decrease Quantity", "PASS")
    else:
        print_result("Decrease Quantity", f"FAIL (Status: {res.status_code})")
        
    # TEST 8: Checkout
    res = session.post(f"{BASE_URL}/customer/checkout.php", data={
        "payment_method": "Cash on Delivery", "delivery_address": "123 Main St", "csrf_token": csrf
    }, allow_redirects=False)
    if res.status_code in [200, 302] and "order_success.php" in res.headers.get("Location", ""):
        print_result("Checkout", "PASS")
    else:
        print_result("Checkout", f"FAIL (Status: {res.status_code}, Location: {res.headers.get('Location')})")
        
    # Re-add for remove test
    res = session.post(f"{BASE_URL}/api/cart_action.php", data={
        "action": "add", "product_id": product_id, "quantity": "1", "csrf_token": csrf, "ajax": "1"
    })
    res = session.get(f"{BASE_URL}/customer/cart.php")
    csrf = extract_csrf(res.text)
    cart_id_match = re.search(r'name="cart_id" value="(\d+)"', res.text)
    cart_id = cart_id_match.group(1) if cart_id_match else "1"

    # TEST 7: Remove Item
    res = session.post(f"{BASE_URL}/api/cart_action.php", data={
        "action": "remove", "cart_id": cart_id, "csrf_token": csrf
    }, allow_redirects=False)
    if res.status_code in [200, 302] and "cart.php" in res.headers.get("Location", ""):
        print_result("Remove Item", "PASS")
    else:
        print_result("Remove Item", f"FAIL (Status: {res.status_code})")
        
    # TEST 9: Visit Shop
    # We need shop_id
    res = session.get(f"{BASE_URL}/customer/product.php?id={product_id}")
    shop_id_match = re.search(r'shop\.php\?id=(\d+)', res.text)
    shop_id = shop_id_match.group(1) if shop_id_match else "1"
    
    res = session.get(f"{BASE_URL}/customer/shop.php?id={shop_id}")
    if res.status_code == 200:
        print_result("Visit Shop", "PASS")
    else:
        print_result("Visit Shop", f"FAIL (Status: {res.status_code})")
        
    # TEST 15: Update Order Status
    res = session_seller.get(f"{BASE_URL}/seller/orders.php")
    csrf_seller = extract_csrf(res.text)
    order_id_match = re.search(r'name="order_id" value="(\d+)"', res.text)
    order_id = order_id_match.group(1) if order_id_match else "1"
    
    res = session_seller.post(f"{BASE_URL}/seller/orders.php", data={
        "action": "update_status", "order_id": order_id, "status": "Shipped", "csrf_token": csrf_seller
    }, allow_redirects=False)
    if res.status_code in [200, 302]:
        print_result("Update Order Status", "PASS")
    else:
        print_result("Update Order Status", f"FAIL (Status: {res.status_code})")
        
    # TEST 12: Delete Product
    res = session_seller.post(f"{BASE_URL}/seller/products.php", data={
        "action": "delete", "product_id": product_id, "csrf_token": csrf_seller
    }, allow_redirects=False)
    if res.status_code in [200, 302]:
        print_result("Delete Product", "PASS")
    else:
        print_result("Delete Product", f"FAIL (Status: {res.status_code})")

except Exception as e:
    print(f"Test script failed with exception: {str(e)}")

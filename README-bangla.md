# Minasa — E-commerce Management System (PHP + MySQL, XAMPP)

পুরনো Supabase/JavaScript সাইটটা এখন পুরোপুরি **PHP + MySQL** এ, সাথে নতুন ৪টা ফিচার: **শপিং কার্ট, স্টক ম্যানেজমেন্ট, কাস্টমার রেজিস্ট্রেশন/লগইন, প্রিন্টযোগ্য ইনভয়েস**।

## চালানোর নিয়ম (XAMPP)

1. `minasa` ফোল্ডারটা `C:\xampp\htdocs\` এর ভেতরে রাখো (পাথ: `C:\xampp\htdocs\minasa`)।
2. XAMPP Control Panel এ **Apache** আর **MySQL** **Start** করো।
3. `http://localhost/phpmyadmin` → **Import** ট্যাব → `database.sql` → **Import**।
   > আগে v1 ইমপোর্ট করে থাকলে: phpMyAdmin এ `minasa_db` ডাটাবেসটা **Drop** করে তারপর নতুন `database.sql` ইমপোর্ট করো (অর্ডারের টেবিল কাঠামো বদলেছে)।
4. `http://localhost/minasa/setup.php` এ admin বানাও, তারপর `setup.php` **ডিলিট** করো।
5. সাইট: `http://localhost/minasa/` · অ্যাডমিন: `http://localhost/minasa/admin/login.php`

> ফোল্ডারের নাম `minasa` ছাড়া অন্য কিছু হলে `config.php` এর `BASE_URL` বদলাও। MySQL এ পাসওয়ার্ড দেওয়া থাকলে `DB_PASS` বদলাও।

## নতুন ফিচারগুলো কীভাবে কাজ করে

**১. শপিং কার্ট**
- প্রোডাক্ট কার্ডে **Add to cart** (পেজ রিলোড ছাড়াই, উপরে কার্টের সংখ্যা বদলায়)। প্রোডাক্ট পেজে পরিমাণ দিয়ে **Add to cart** বা **Buy now**।
- কার্ট পেজে পরিমাণ বদল, আইটেম বাদ, কার্ট খালি করা যায়। অফার পেজ থেকে যোগ করলে অফার প্রাইস প্রযোজ্য হয়।
- চেকআউটে এক অর্ডারে একাধিক আইটেম। ডেলিভারি চার্জ পুরো অর্ডারে একবার (Settings থেকে বদলানো যায়)। পেমেন্ট: Cash on Delivery।
- কার্ট session এ থাকে, তাই লগইন ছাড়াই (guest) কেনা যায়। শুধু লগইন করা কাস্টমারদের কিনতে দিতে চাইলে `checkout.php` এর শুরুতে `require_customer('checkout.php');` লিখে দিলেই হবে।

**২. স্টক ম্যানেজমেন্ট**
- প্রতিটা প্রোডাক্টের `stock` আছে (Admin → Products এ দেওয়া/বদলানো যায়)।
- অর্ডার হলে স্টক নিজে কমে। স্টক শেষ হলে কার্ডে **Out of stock** দেখায় আর কেনা যায় না; ৫ বা কম থাকলে **Only N left**।
- অর্ডার **Cancel** করলে স্টক ফেরত আসে; cancelled অর্ডার আবার চালু করলে স্টক আবার কাটে (স্টক না থাকলে আটকে দেয়)।
- দুজন একসাথে শেষ পিস কিনতে গেলে একজনই পায় (transaction + row lock)। আমি ৪ জন একসাথে চেষ্টা করিয়ে টেস্ট করেছি।
- Analytics এ **Low / out of stock** কার্ড আছে, ক্লিক করলে শুধু কম-স্টকের প্রোডাক্ট দেখায়।

**৩. কাস্টমার রেজিস্ট্রেশন ও লগইন**
- `register.php`, `login.php`, `account.php`। পাসওয়ার্ড `password_hash` দিয়ে হ্যাশ করা।
- লগইন করা কাস্টমারের চেকআউটে নাম/ফোন/ঠিকানা নিজে বসে যায়। Account পেজে প্রোফাইল এডিট, পাসওয়ার্ড বদল আর **Order history** আছে।
- Admin → **Customers** ট্যাবে সব কাস্টমার, কতটা অর্ডার, মোট কত টাকার কিনেছে।

**৪. ইনভয়েস**
- অর্ডারের পর **View / Print invoice**, Account এর অর্ডার তালিকা আর Admin → Orders → **Invoice** থেকে খোলে। **Print** বাটনে প্রিন্ট বা PDF হিসেবে সেভ করা যায়।
- ইনভয়েসে প্রোডাক্টের নাম/দাম **অর্ডারের সময়ের কপি** হিসেবে সেভ থাকে, তাই পরে প্রোডাক্ট এডিট বা ডিলিট করলেও পুরনো ইনভয়েস ঠিক থাকে।
- ইনভয়েস শুধু অ্যাডমিন, অর্ডারের মালিক কাস্টমার, অথবা যে guest এই session এ অর্ডার দিয়েছে সে-ই দেখতে পারে। ID আন্দাজ করে অন্যের ইনভয়েস দেখা যায় না।

## পুরনো ডেটা আনা (Supabase → MySQL)

1. Supabase → **Table Editor** → প্রতিটা টেবিলে **Export → CSV**: `categories`, `products`, `orders`, `store_settings`, `offer_pages`, `offer_items`
2. ফাইলের নাম ঠিক এরকম রাখো (যেমন `products.csv`), `minasa/import/` ফোল্ডারে রাখো।
3. Admin → **Settings** → **Import from Supabase CSV**।
   - পুরনো সাইটে stock ছিল না, তাই ইমপোর্টের সময় সব প্রোডাক্টের জন্য একটা stock সংখ্যা দিতে হয় (পরে আলাদাভাবে বদলানো যাবে)।
   - পুরনো প্রতিটা অর্ডার নতুন কাঠামোতে ১টা অর্ডার + ১টা আইটেম হয়ে আসে, স্টক এতে কমে না।
   - "ছবি download" টিক দিলে ছবি `uploads/` এ নেমে আসে।
- পুরনো admin পাসওয়ার্ড আনা যায় না, নতুন admin বানাতে হবে।
- ইমপোর্ট শুধু খালি ডাটাবেসে চলে (ডুপ্লিকেট এড়াতে)।
- আমি নমুনা CSV দিয়ে টেস্ট করেছি। আসল export এর কলামের নাম আলাদা হলে এরর আসতে পারে।

## ডাটাবেস (স্যারকে দেখানোর জন্য)

| টেবিল | কাজ / সম্পর্ক |
|---|---|
| `admins` | অ্যাডমিন লগইন |
| `customers` | কাস্টমার অ্যাকাউন্ট (email unique, হ্যাশ করা পাসওয়ার্ড) |
| `categories` | ক্যাটাগরি |
| `products` | পণ্য + `stock` → `category_id` (FK) |
| `product_images` | এক পণ্যের অনেক ছবি → `product_id` (FK, CASCADE) |
| `orders` | অর্ডার হেডার (গ্রাহকের তথ্য, subtotal, delivery, total, status) → `customer_id` (FK, guest হলে NULL) |
| `order_items` | অর্ডারের আইটেম (এক অর্ডারে অনেক) → `order_id` (FK, CASCADE), `product_id` (FK) |
| `offer_pages` / `offer_items` | অফার পেজ ও অফার প্রাইস (many-to-many) |
| `store_settings` | ডেলিভারি চার্জ, মেসেজ, হোমপেজ hero |

## সিকিউরিটি (স্যারকে বলার মতো পয়েন্ট)

- সব SQL **PDO prepared statements** (SQL injection থেকে সুরক্ষা), সব আউটপুট `htmlspecialchars` (XSS থেকে সুরক্ষা)
- সব ফর্মে **CSRF token**, পাসওয়ার্ড `password_hash/verify`, লগইনে `session_regenerate_id`
- **দাম আর ডেলিভারি চার্জ সার্ভারে** হিসাব হয়। ব্রাউজার থেকে পাঠানো দাম বিশ্বাস করা হয় না
- অর্ডার প্লেসমেন্ট **database transaction** এ, ওভারসেল ঠেকাতে `SELECT … FOR UPDATE`
- লগইনের পর redirect শুধু সাইটের নিজের পেজে (open-redirect আটকানো)
- ছবি আপলোডে আসল ফাইল টাইপ চেক; `uploads/` ও `import/` ফোল্ডারে `.htaccess` দিয়ে সুরক্ষা

## ফোল্ডার

```
minasa/
├── index.php  product.php  offers.php  offer.php      ← শপ পেজ
├── cart.php  cart_action.php  checkout.php  order_success.php
├── register.php  login.php  logout.php  account.php   ← কাস্টমার
├── invoice.php                                         ← প্রিন্টযোগ্য ইনভয়েস
├── search.php  setup.php  config.php  database.sql
├── includes/   (functions, header, footer)
├── admin/      (login, analytics, products, categories, orders, order, customers, offers, settings, import)
├── assets/     (css, js)
├── uploads/    (আপলোড করা ছবি)
└── import/     (Supabase CSV রাখার জায়গা)
```

## এখনও নেই (দরকার হলে পরে যোগ করা যাবে)
অনলাইন পেমেন্ট (bKash/কার্ড), ইমেইল/SMS নোটিফিকেশন, পাসওয়ার্ড রিসেট (forgot password), অনলাইন হোস্টিং।

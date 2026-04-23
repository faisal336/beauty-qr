# QR Menu Builder — Handoff Prompt

Copy everything below this line and paste into new Claude Code chat:

---

## PROJECT: QR Menu Builder (Laravel)

I have a fresh Laravel project set up. Build the complete QR Menu Builder SaaS app inside it. This is a product that lets restaurant owners create digital menus accessible via QR code. Target market: Lahore, Pakistan restaurants. Hosted on Hostinger Business plan.

## TECH STACK
- **Backend:** Laravel (PHP) with Blade + Livewire
- **Styling:** Tailwind CSS
- **Database:** MySQL
- **QR Code:** `simplesoftwareio/simple-qrcode`
- **Image Processing:** `intervention/image`
- **PDF Export:** `barryvdh/laravel-dompdf`
- **Auth:** Laravel Breeze (already installed)
- **Dynamic UI:** Livewire (already installed)

## WHAT TO BUILD

### 1. DATABASE MIGRATIONS
Create these tables:

**restaurants**
- id, user_id (foreign), name, slug (unique), logo, phone, whatsapp, address, city, description, theme (default: 'classic'), custom_domain (nullable), plan_type (enum: free/basic/pro/premium), trial_ends_at, is_active, timestamps

**categories**
- id, restaurant_id (foreign), name, sort_order (default 0), is_active (default true), timestamps

**menu_items**
- id, category_id (foreign), name, description (nullable), price (decimal 8,2), image (nullable), is_available (default true), is_featured (default false), sort_order (default 0), timestamps

**plans**
- id, name, slug, price (decimal 8,2), billing_cycle (monthly), max_items, features (JSON), is_active, timestamps

**subscriptions**
- id, restaurant_id (foreign), plan_id (foreign), starts_at, ends_at, status (enum: active/expired/cancelled), timestamps

**qr_codes**
- id, restaurant_id (foreign), label (e.g. "Table 1"), slug (unique), scan_count (default 0), is_active, timestamps

### 2. ELOQUENT MODELS
- Restaurant (belongsTo User, hasMany Categories, hasMany QrCodes, hasOne Subscription)
- Category (belongsTo Restaurant, hasMany MenuItems)
- MenuItem (belongsTo Category)
- Plan (hasMany Subscriptions)
- Subscription (belongsTo Restaurant, belongsTo Plan)
- QrCode (belongsTo Restaurant)
- Add slug auto-generation for Restaurant and QrCode

### 3. RESTAURANT DASHBOARD (Auth Required)
Routes prefix: `/dashboard`

**Pages:**
- `/dashboard` — Overview (restaurant name, total items, total scans, subscription status)
- `/dashboard/profile` — Edit restaurant profile (name, logo upload, phone, whatsapp, address, city, description)
- `/dashboard/menu` — Menu builder:
  - Add/edit/delete categories with drag-drop reordering
  - Add/edit/delete menu items within categories
  - Upload item photo, set name, description, price
  - Toggle item availability (in stock / out of stock)
  - Toggle featured items
- `/dashboard/qr-code` — QR Code management:
  - Generate QR code for restaurant's public menu URL
  - Download QR as PNG
  - Download print-ready PDF card (styled with restaurant logo + QR)
  - Create table-specific QR codes (Table 1, Table 2, etc.)
- `/dashboard/analytics` — Basic scan analytics (total scans, scans per day chart, scans per QR code)
- `/dashboard/settings` — Choose menu theme (classic/modern/minimal), manage subscription

**Dashboard UI:**
- Clean sidebar navigation
- Responsive (works on mobile too — owner might manage from phone)
- Use Livewire for dynamic interactions (add/remove items without page reload)

### 4. PUBLIC MENU PAGE (No Auth)
Route: `/{restaurant-slug}` or `/menu/{restaurant-slug}`

**What customers see when they scan QR:**
- Restaurant logo, name, description at top
- Category tabs/sections with smooth scroll
- Menu items with photo, name, description, price
- Items marked as unavailable show as greyed out with "Not Available" badge
- Featured items highlighted
- WhatsApp order button (floating) — opens WhatsApp with pre-filled message: "Hi, I'd like to order from [Restaurant Name]"
- Call button (tap to call restaurant)
- Mobile-first design — this is THE most important page, must look beautiful on phones
- Fast loading — optimize images, lazy load

**3 Menu Themes:**
1. **Classic** — Clean white background, traditional menu look, serif fonts
2. **Modern** — Dark/gradient header, card-based items, rounded corners, sans-serif
3. **Minimal** — Ultra clean, no borders, just text and photos, lots of whitespace

### 5. QR CODE GENERATION
- Use `simplesoftwareio/simple-qrcode` to generate QR codes
- QR points to: `https://yourdomain.com/{restaurant-slug}`
- Generate downloadable PNG (high res for printing)
- Generate print-ready PDF card with:
  - Restaurant logo at top
  - "Scan for Menu" text
  - QR code in center
  - Restaurant name at bottom
  - Designed to be printed as a table tent card

### 6. IMAGE UPLOAD
- Menu item photos uploaded via dashboard
- Use `intervention/image` to:
  - Resize to max 800x800
  - Compress to optimize loading speed
  - Store in `public/uploads/menu-items/`
- Restaurant logo upload (resize to 200x200)
- Store in `public/uploads/logos/`

### 7. SEEDER — 3 DEMO MENUS
Create DatabaseSeeder with 3 demo restaurants:

**Demo 1: "Lahore Karahi House"** (Desi restaurant)
- Categories: BBQ, Karahi, Biryani, Drinks, Desserts
- 5-6 items per category with prices in PKR

**Demo 2: "Urban Bites Cafe"** (Burger/cafe)
- Categories: Burgers, Wraps, Fries & Sides, Shakes, Coffee
- 4-5 items per category

**Demo 3: "Mithai & Chai Corner"** (Dessert/chai)
- Categories: Chai, Mithai, Snacks, Cold Drinks
- 4-5 items per category

Use placeholder images (generate colored placeholder boxes or use picsum).

### 8. ROUTES STRUCTURE
```
Public:
GET /{slug}                    → PublicMenuController@show (public menu page)
GET /qr/{qr-slug}/scan        → QrScanController@scan (track scan + redirect to menu)

Auth (Dashboard):
GET /dashboard                 → DashboardController@index
GET /dashboard/profile         → ProfileController@edit
PUT /dashboard/profile         → ProfileController@update
Resource /dashboard/categories → CategoryController (CRUD)
Resource /dashboard/menu-items → MenuItemController (CRUD)
GET /dashboard/qr-code         → QrCodeController@index
POST /dashboard/qr-code        → QrCodeController@generate
GET /dashboard/qr-code/pdf     → QrCodeController@downloadPdf
GET /dashboard/analytics       → AnalyticsController@index
GET /dashboard/settings        → SettingsController@edit
PUT /dashboard/settings        → SettingsController@update
```

### 9. MIDDLEWARE
- Create `EnsureRestaurantExists` middleware — redirect to profile setup if user hasn't created restaurant yet
- Create `CheckSubscription` middleware — check if trial/subscription is active

### 10. KEY DETAILS
- Currency: PKR (Pakistani Rupees) — display as "Rs. 1,500"
- WhatsApp links format: `https://wa.me/{phone}?text={encoded-message}`
- Default trial period: 30 days from signup
- Slug format: lowercase, hyphens (e.g., "lahore-karahi-house")
- Track QR scans: increment counter + log timestamp for analytics
- Menu page must load fast on 3G — lazy load images, minimal JS

## BUILD ORDER
1. Migrations + Models
2. Auth (Breeze is installed, just wire up restaurant creation on first login)
3. Dashboard — Profile page
4. Dashboard — Menu builder (categories + items)
5. Public menu page with 3 themes
6. QR code generation + PDF
7. Analytics page
8. Seeders with 3 demo menus
9. Polish & test on mobile

## IMPORTANT
- Use Tailwind CSS for all styling
- Use Livewire for dynamic dashboard interactions
- Mobile-first design everywhere
- Keep it simple — this is an MVP, don't over-engineer
- Pakistani context: Urdu-friendly (but UI in English), PKR currency, WhatsApp is primary communication

# Raj Krupa Mango Farm - Official Android Application (Android Studio Project)

Complete Android Studio WebView / TWA container supporting **all 5 isolated login portals**:
- **Customer App**: `/app/index.php` (Storefront, Login-Gated Cart & Wishlist, SMS OTP, UPI QR Deep-Links to GPay/PhonePe/Paytm, PDF Invoices, Live Tracking)
- **Staff App**: `/app/index.php?mode=staff&portal=team`
- **Admin App**: `/app/index.php?mode=admin&portal=team`
- **Super Admin App**: `/app/index.php?mode=super_admin&portal=team`
- **Owner App**: `/app/index.php?mode=owner&portal=team`

## Mobile REST API v1 (`api/mobile_v1.php`) for Android & Future iOS Native Apps
All native Android (Kotlin/Java Retrofit) and future iOS (Swift/Flutter) apps connect securely via HMAC-SHA256 Bearer Tokens (`Authorization: Bearer <token>`) on `/api/mobile_v1.php`:
- **Public**: `?action=ping`, `?action=products&q=...`, `?action=offers`, `?action=track_order&id=...`
- **Auth Token Issue**: `POST ?action=auth_login_customer`, `POST ?action=auth_login_role`
- **Customer Endpoints**: `?action=customer_profile`, `?action=customer_orders`, `?action=customer_notifications`
- **Staff / Admin / Owner Endpoints**: `?action=staff_queue`, `POST ?action=staff_update_order`, `?action=admin_dashboard`, `?action=owner_security_logs`

## How to Build APK / AAB in Android Studio
1. Open `android_app/` in **Android Studio**.
2. Open `app/src/main/res/values/strings.xml` and update `app_start_url`:
   - Local XAMPP Emulator testing: `http://10.0.2.2/raj_krupa_mango_farm/app/index.php`
   - Live Production Server: `https://yourdomain.com/app/index.php`
3. Wait for Gradle Sync, then click **Build → Build Bundle(s) / APK(s) → Build APK(s)**.
4. Note: Android Studio & Android SDK are required to compile the `.apk` binary locally or in CI.

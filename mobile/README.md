# Rayyan's Corner customer app

Flutter app for online orders and table orders only. Admin and POS stay on the website.

## Run

The API key is stored in `lib/secrets.dart`. That file is local and is not committed. If it is missing, copy `lib/secrets.example.dart` to `lib/secrets.dart` and fill in the same API URL and key the website uses.

```powershell
cd mobile
flutter pub get
flutter run
```

Android needs the Android SDK. This computer can also run the Windows or Chrome targets from Flutter.

## What it covers

- Branch menu and table menu
- Item sizes, extras, notes, and cart
- Sign in, sign up, or continue as a guest
- Signed-in WhatsApp stays locked at checkout
- Campaign, cashback, redeem PIN, and order tracking

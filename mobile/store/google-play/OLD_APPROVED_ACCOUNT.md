# Publish on your older approved Play Console account (Option C)

The Play app on the **new** account uses `az.rayyanscorner.rayyans_corner`.  
This branch uses a **new package** for your **old** approved developer account:

**`az.rayyanscorner.app`**

You will have two Play listings if both exist; only install one customer app in production long term.

---

## 1. Firebase (required for push)

1. [Firebase Console](https://console.firebase.google.com/) → project **rayyanscorner**
2. **Add app** → **Android**
3. Package name: **`az.rayyanscorner.app`**
4. Download **`google-services.json`**
5. Replace: `mobile/android/app/google-services.json`  
   (File may list **two** `client` blocks — old + new package — that is OK.)

---

## 2. Old Play Console

1. Sign in to your **approved** developer account
2. **Create app** → package **`az.rayyanscorner.app`** (must match exactly)
3. Upload the release AAB built after step 1
4. Use listing copy from `store/google-play/az/`

---

## 3. Build AAB

```powershell
cd mobile
flutter build appbundle --release
```

Output: `build/app/outputs/bundle/release/app-release.aab`

---

## Security

Do **not** share Google passwords in chat. Complete Play Console steps yourself, or stay logged in and ask for step-by-step guidance only.
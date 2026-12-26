# Google Play — Rayyan's Corner (az)

## Listing mətnləri

Azərbaycan mətnlər: `az/title.txt`, `az/short_description.txt`, `az/full_description.txt`

## Skrinşotlar

`az/screenshots/` — telefon ölçüləri üçün PNG faylları və təlimat.

## Release build

```powershell
cd mobile
flutter pub get
flutter build appbundle --release
```

Çıxış: `build/app/outputs/bundle/release/app-release.aab`

APK (birbaşa paylamaq üçün):

```powershell
flutter build apk --release
```

Çıxış: `build/app/outputs/flutter-apk/app-release.apk`

## İmza (Play Store üçün)

Hal-hazırda `android/app/build.gradle.kts` debug imza ilə release qurur — Play-yə yükləmədən əvvəl release keystore lazımdır.

1. Keystore yaradın (bir dəfə):

```powershell
keytool -genkey -v -keystore rayyans-corner-upload.keystore -alias upload -keyalg RSA -keysize 2048 -validity 10000
```

2. `android/key.properties` yaradın (git-ə daxil etməyin):

```properties
storePassword=***
keyPassword=***
keyAlias=upload
storeFile=../rayyans-corner-upload.keystore
```

3. `build.gradle.kts`-də release `signingConfig` release keystore-a bağlayın.

## Play Console yükləmə

1. [Google Play Console](https://play.google.com/console) → Tətbiq → İstehsal / Daxili test
2. **Yeni buraxılış** → App bundle yükləyin (`app-release.aab`)
3. **Store presence** → Azərbaycan dili: `az/` mətn fayllarını kopyalayın
4. Skrinşotları `az/screenshots/` qovluğundan yükləyin
5. Məzmun reytinqi, məxfilik siyasəti URL (saytınız) və tətbiq ikonunu tamamlayın

Avtomatik yükləmə üçün Google Play Developer API + xidmət hesabı JSON lazımdır; əl ilə yükləmə yuxarıdakı addımlarla mümkündür.
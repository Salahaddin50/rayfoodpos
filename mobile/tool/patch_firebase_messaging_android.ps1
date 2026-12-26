# One-time fix for firebase_messaging 17.0.1 Android compile on some JDK/Gradle setups.
# Adds the static import for FlutterFirebasePlugin.cachedThreadPool in the pub-cache plugin.
$plugin = Join-Path $env:LOCALAPPDATA "Pub\Cache\hosted\pub.dev\firebase_messaging-17.0.1\android\src\main\java\io\flutter\plugins\firebase\messaging\FlutterFirebaseMessagingPlugin.java"
if (-not (Test-Path $plugin)) {
    Write-Error "firebase_messaging 17.0.1 not found in pub cache. Run 'flutter pub get' first."
    exit 1
}
$text = Get-Content -Raw $plugin
$needle = "import static io.flutter.plugins.firebase.core.FlutterFirebasePluginRegistry.registerPlugin;"
$insert = "import static io.flutter.plugins.firebase.core.FlutterFirebasePlugin.cachedThreadPool;`r`n$needle"
if ($text -notmatch "FlutterFirebasePlugin.cachedThreadPool") {
    $text = $text.Replace($needle, $insert)
    Set-Content -Path $plugin -Value $text -NoNewline
    Write-Host "Patched firebase_messaging Android plugin."
} else {
    Write-Host "Already patched."
}
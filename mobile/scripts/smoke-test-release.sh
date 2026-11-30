#!/usr/bin/env bash
# Starts the release build, shrunk by R8, on the running emulator and presses "Se connecter".
#
# A missing R8 rule only shows at run time: the app crashes when it starts, or when Retrofit
# builds its first request and kotlinx.serialization looks up a serializer by name. The release
# build points at https://triage.invalid/ (a name that never resolves), so the login goes
# through Retrofit and the JSON encoding, then must end on the "server unreachable" message,
# with no crash. Run from mobile/, after ./gradlew :app:assembleRelease, with one emulator started.
#
# On failure, build/release-smoke/ holds the screen, its accessibility tree and the log.
set -euo pipefail

PACKAGE=fr.triage.mobile
UNSIGNED_APK=app/build/outputs/apk/release/app-release-unsigned.apk
OUT=build/release-smoke
mkdir -p "$OUT"

fail() {
    echo "ÉCHEC : $*"
    adb exec-out screencap -p > "$OUT/ecran.png" || true
    adb logcat -d > "$OUT/logcat.txt" || true
    adb logcat -d -b crash || true
    exit 1
}

# The accessibility tree of the screen, the way UI Automator sees it.
dump_screen() {
    adb shell uiautomator dump /sdcard/ui.xml > /dev/null 2>&1 || true
    adb exec-out cat /sdcard/ui.xml > "$OUT/ui.xml" 2> /dev/null || true
}

wait_for_text() {
    for _ in $(seq 1 30); do
        dump_screen
        if grep -qF "$1" "$OUT/ui.xml"; then
            return 0
        fi
        sleep 1
    done
    fail "« $1 » n'est jamais apparu à l'écran"
}

# Center of the Nth node (1 by default) whose attributes contain $1, as "x y".
center_of() {
    grep -o '<node [^>]*>' "$OUT/ui.xml" | grep -F -- "$1" | sed -n "${2:-1}p" \
        | sed -E 's/.*bounds="\[([0-9]+),([0-9]+)\]\[([0-9]+),([0-9]+)\]".*/\1 \2 \3 \4/' \
        | awk '{ print int(($1 + $3) / 2), int(($2 + $4) / 2) }'
}

tap() {
    [ -n "$1" ] || fail "élément introuvable à l'écran"
    # shellcheck disable=SC2086 # "x y" must become two arguments
    adb shell input tap $1
}

# In the CI, the release build runs in the background while the emulator starts: wait for it.
# (release-build.status holds its exit code.) Locally, build it first, as said above.
if [ -f release-build.started ]; then
    for _ in $(seq 1 600); do
        [ -f release-build.status ] && break
        sleep 1
    done
    [ -f release-build.status ] || fail "la compilation de la version publiée dure plus de 10 minutes"
    if [ "$(cat release-build.status)" != "0" ]; then
        tail -n 80 release-build.log
        fail "la compilation de la version publiée a échoué"
    fi
    grep -E "BUILD (SUCCESSFUL|FAILED)" release-build.log
fi

# R8 really ran: it writes the mapping of the renamed classes.
[ -s app/build/outputs/mapping/release/mapping.txt ] || fail "la version publiée n'a pas été réduite par R8"

# Android installs signed packages only, and the release build has no signing configuration:
# sign it with a throwaway key made for this run.
rm -f "$OUT/ci.keystore"
keytool -genkeypair -noprompt -keystore "$OUT/ci.keystore" -storepass android -keypass android \
    -alias ci -keyalg RSA -keysize 2048 -validity 1 -dname CN=CI > /dev/null 2>&1
BUILD_TOOLS=$(ls -d "$ANDROID_HOME"/build-tools/* | sort -V | tail -n 1)
"$BUILD_TOOLS/apksigner" sign --ks "$OUT/ci.keystore" --ks-pass pass:android \
    --out "$OUT/app-release.apk" "$UNSIGNED_APK"

adb install -r "$OUT/app-release.apk"
adb logcat -c
adb shell am start -W -n "$PACKAGE/.MainActivity"

# 1. The app starts on the login screen.
wait_for_text "Se connecter"

# 2. Fill in the two fields (the e-mail address, then the password).
tap "$(center_of 'class="android.widget.EditText"' 1)"
adb shell input text "technicien@triage.invalid"
dump_screen
tap "$(center_of 'class="android.widget.EditText"' 2)"
adb shell input text "motdepasse"

# The keyboard may now cover the button: close it (Back closes the keyboard only when it is
# open, so it is pressed only then), then read the screen again to find the button.
# Read into a file first: "adb ... | grep -q" can kill adb on the first match (SIGPIPE), and under
# pipefail the test would then be false.
adb shell dumpsys input_method > "$OUT/input-method.txt"
grep -iE 'inputshown' "$OUT/input-method.txt" || true
if grep -qE 'mInputShown=true|mIsInputShown=true' "$OUT/input-method.txt"; then
    adb shell input keyevent KEYCODE_BACK
    sleep 1
fi
dump_screen
tap "$(center_of 'text="Se connecter"')"

# 3. Retrofit built the request and could not reach the server: the app says so, and lives on.
wait_for_text "Impossible de joindre le serveur"

if ! adb shell pidof "$PACKAGE" > /dev/null; then
    fail "l'application s'est arrêtée"
fi
adb logcat -d -b crash > "$OUT/crash.txt"
if grep -qF "$PACKAGE" "$OUT/crash.txt"; then
    fail "l'application a planté"
fi

adb exec-out screencap -p > "$OUT/ecran.png"
echo "La version publiée réduite par R8 démarre et appelle l'API sans planter."

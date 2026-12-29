set -euo pipefail

root="$PWD"
fixture="$(mktemp -d)"
trap 'rm -rf "$fixture"' EXIT
export HOME="$fixture"
export GIT_ALLOW_PROTOCOL=file
git clone -q --bare --no-hardlinks "$root" "$fixture/source.git"
git clone -q --no-hardlinks "$fixture/source.git" "$fixture/public_html"
cd "$fixture/public_html"
target="$(git rev-parse HEAD)"
previous="$(git rev-parse HEAD^)"
git --git-dir=../source.git update-ref refs/heads/master "$previous"
git checkout -q --detach "$previous"
mkdir ../security ../vendor
touch ../security/config.php ../security/replica.my.cnf ../security/bottoken.ini ../vendor/autoload.php

deploy() {
    TARGET="$1" bash "$root/.github/scripts/deploy-production.sh"
}

reject() {
    if deploy "$1" > "$fixture/log" 2>&1; then
        echo 'Release unexpectedly accepted.'
        exit 1
    fi
    test "$(git rev-parse HEAD)" = "$previous"
}

reject master
reject "$target"
git --git-dir=../source.git update-ref refs/heads/master "$target"
mv ../vendor/autoload.php ../vendor/absent
reject "$target"
mv ../vendor/absent ../vendor/autoload.php
printf 'private-value' >> index.php
reject "$target"
git add index.php
reject "$target"
git restore --source=HEAD --staged --worktree index.php
printf 'private-value' > php/oauth2-config.php
reject "$target"
grep -q 'local changes' "$fixture/log"
if grep -Eq 'private-value|oauth2-config' "$fixture/log"; then exit 1; fi
mv php/oauth2-config.php "$fixture/saved"
added="$(git diff --name-only --diff-filter=A "$previous" "$target" -- .github/scripts | head -n 1)"
if [[ -n "$added" ]]; then
    mkdir -p .github/scripts
    printf '/%s\n' "$added" >> .git/info/exclude
    printf 'keep' > "$added"
    reject "$target"
    grep -Fxq keep "$added"
    mv "$added" "$fixture/ignored"
fi
printf 'keep' > local.log
deploy "$target" > "$fixture/log"
grep -Fxq "PRODUCTION_PREVIOUS=$previous" "$fixture/log"
grep -Fxq "PRODUCTION_DEPLOYED=$target" "$fixture/log"
test "$(git rev-parse HEAD)" = "$target"
grep -Fxq keep local.log
deploy "$target" > "$fixture/retry"
if deploy "$previous" > "$fixture/log" 2>&1; then
    echo 'A release must not downgrade production.'
    exit 1
fi
test "$(git rev-parse HEAD)" = "$target"
echo 'Production release checks passed.'

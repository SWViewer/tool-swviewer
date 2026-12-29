set -euo pipefail

root="$PWD"
fixture="$(mktemp -d)"
trap 'rm -rf "$fixture"' EXIT
export HOME="$fixture"
git clone -q --local --no-hardlinks "$root" "$fixture/public_html"
cd "$fixture/public_html"
git update-ref refs/remotes/origin/master HEAD

report() {
    bash "$root/.github/scripts/read-production.sh" | node "$root/.github/scripts/production-inventory.mjs"
}

if printf '%s\0 M index.php\0-\0' "$(git rev-parse HEAD)" | node "$root/.github/scripts/production-inventory.mjs" 2>/dev/null; then
    exit 1
fi

report > "$fixture/clean"
grep -Fq 'No local changes reported by Git.' "$fixture/clean"
printf 'translation' >> i18n/de.json
git add i18n/de.json
git restore --worktree --source=HEAD i18n/de.json
printf 'private-value' >> index.php
git add index.php
printf 'private-value' >> index.php
printf 'private-value' >> i18n/en.json
mv beta.php "$fixture/beta.php"
printf 'private-value' > php/oauth2-config.php
printf 'private-value' > 'unknown-secret.php'
printf 'private-value' > 'unknown-secret.log'
printf 'private-value' > 'unknown-secret with spaces'
cp .git/index "$fixture/index"
git --no-optional-locks status --porcelain -z --ignored -uall > "$fixture/before"
report > "$fixture/report"
cmp .git/index "$fixture/index"
git --no-optional-locks status --porcelain -z --ignored -uall > "$fixture/after"
cmp "$fixture/before" "$fixture/after"
grep -Fq '| `MM` | `index.php`' "$fixture/report"
grep -Fq '| ` D` | `beta.php`' "$fixture/report"
grep -Fq '| `??` | `php/oauth2-config.php`' "$fixture/report"
grep -Fq '| `MM` | `i18n/de.json` | Working file matches master' "$fixture/report"
grep -Fq '| ` M` | `i18n/en.json` | Review' "$fixture/report"
grep -Fq '2 untracked, 1 ignored' "$fixture/report"
if grep -Eq 'unknown-secret|private-value|::warning::' "$fixture/report"; then
    exit 1
fi
echo 'Production inventory checks passed.'

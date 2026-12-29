set -euo pipefail

[[ "$TARGET" =~ ^[0-9a-f]{40}$ ]] || exit 1
cd "$HOME/public_html"
[[ -d .git && -z "$(git rev-parse --show-prefix)" ]]

check_clean() {
    local changes
    changes="$(git --no-optional-locks status --porcelain=v1 --untracked-files=all)"
    if [[ -n "$changes" ]]; then
        echo "Production has local changes. Run Inventory production and reconcile them before deploying."
        exit 1
    fi
}

check_clean
previous="$(git rev-parse --verify HEAD)"
for file in ../vendor/autoload.php ../security/config.php ../security/replica.my.cnf ../security/bottoken.ini; do
    if [[ ! -f "$file" || ! -r "$file" ]]; then
        echo "Production dependencies or configuration are unavailable."
        exit 1
    fi
done

git fetch --no-tags --no-recurse-submodules origin refs/heads/master
if ! git rev-list --first-parent FETCH_HEAD | grep -Fx "$TARGET" >/dev/null; then
    echo "The selected commit is outside the production branch history."
    exit 1
fi
if ! git merge-base --is-ancestor "$previous" "$TARGET"; then
    echo "Refusing to move production backwards or replace divergent history."
    exit 1
fi

check_clean
[[ "$(git rev-parse HEAD)" == "$previous" ]]
echo "PRODUCTION_PREVIOUS=$previous"
git checkout --quiet --detach --no-overwrite-ignore "$TARGET"
[[ "$(git rev-parse HEAD)" == "$TARGET" ]]
check_clean
echo "PRODUCTION_DEPLOYED=$TARGET"

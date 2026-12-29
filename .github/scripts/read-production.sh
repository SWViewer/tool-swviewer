set -euo pipefail

cd "$HOME/public_html"
[[ -d .git && -z "$(git rev-parse --show-prefix)" ]]
head="$(git rev-parse --verify HEAD)"
printf '%s\0' "$head"
git --no-optional-locks -c core.fsmonitor=false status --porcelain=v1 -z --no-renames --ignored -uall |
while IFS= read -r -d '' entry; do
    path="${entry:3}"
    blob=-
    if [[ "$path" =~ ^i18n/[a-z0-9-]+\.json$ && ! -L i18n && -f "$path" && ! -L "$path" ]]; then
        blob="$(git hash-object --no-filters -- "$path")"
    fi
    printf '%s\0%s\0' "$entry" "$blob"
done
[[ "$(git rev-parse --verify HEAD)" == "$head" ]]
printf 'complete\0'

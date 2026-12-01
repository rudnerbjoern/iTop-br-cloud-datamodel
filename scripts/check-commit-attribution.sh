#!/bin/sh
# Install as pre-push, or pass --check and a revision range for CI.
set -eu
export GIT_NO_REPLACE_OBJECTS=1

check_commits() {
    # This reviewed root commit identifies the owner's established Git identity.
    root=471a5a2bfbbf5c600f81f3dedeb8c1e8327de636
    owner=$(git show -s --format='%an <%ae>' "$root") || return 1
    owner_name=$(git show -s --format='%an' "$root") || return 1
    revisions=$(git rev-list "$1") || return 1
    for oid in $revisions; do
        metadata=$(git show -s --format='%an <%ae>%n%cn <%ce>%n%B' "$oid") || return 1
        if ! printf '%s\n' "$metadata" | awk -v owner="$owner" -v name="$owner_name" '
            function approved(value) {
                return value == owner ||
                    value == name " <20190986+rudnerbjoern@users.noreply.github.com>" ||
                    value == name " <rudnerbjoern@users.noreply.github.com>"
            }
            NR == 1 && !approved($0) { exit 1 }
            NR == 2 && !approved($0) && $0 != "GitHub <noreply@github.com>" { exit 1 }
            NR > 2 && tolower($0) ~ /^[[:space:]]*co-authored-by[[:space:]]*:/ {
                sub(/^[^:]*:[[:space:]]*/, "")
                sub(/[[:space:]]+$/, "")
                if (!approved($0)) exit 1
            }
        '; then
            echo "Unapproved author, committer or co-author in commit $oid." >&2
            return 1
        fi
    done
}

if [ "${1:-}" = "--check" ]; then
    [ "$#" -eq 2 ] || exit 2
    check_commits "$2"
    exit $?
fi

# Check full ancestry on every published ref, including existing tags and new branches.
while read -r local_ref local_oid remote_ref remote_oid; do
    case "$local_oid" in *[!0]*) ;; *) continue ;; esac
    tip=$(git rev-parse --verify "${local_oid}^{commit}") || exit 1
    check_commits "$tip" || exit 1
done

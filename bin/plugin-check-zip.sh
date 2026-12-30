#!/usr/bin/env bash
#
# Plugin Check against the built zip, installed under the wp.org slug: the
# review wp.org runs. The repo folder is named for the repo, so checking it
# reports a text domain mismatch on every __() and scans files the zip never
# ships. Release gate in release.yml, and run by ci.yml on every push.
#
# `wp plugin check` exits 0 whatever it finds, so the ERROR count is the gate;
# warnings print and do not block.
#
# `wp-env run` can answer "Environment not initialized" on a GitHub runner
# straight after a successful `start`; retrying `start` plus a `wp cli info`
# probe is what WordPress's own plugin-check-action does.
# `--update` pulls the newest plugin-check zip instead of a stale cached copy.
set -euo pipefail

npm run plugin-zip
for attempt in 1 2 3; do
	if npx wp-env start --update && npx wp-env run cli wp cli info; then
		break
	fi
	echo "wp-env not ready (attempt $attempt of 3), retrying"
	sleep 15
done
npx wp-env run cli wp plugin install \
	"/var/www/html/wp-content/plugins/$(basename "$PWD")/roxyapi.zip" --force

report=$(mktemp)
trap 'rm -f "$report"' EXIT
npx wp-env run cli wp plugin check roxyapi --severity=5 --format=json > "$report"
cat "$report"
if grep -q '"type":"ERROR"' "$report"; then
	echo "::error::Plugin Check found errors in roxyapi.zip. WordPress.org would reject this release."
	exit 1
fi

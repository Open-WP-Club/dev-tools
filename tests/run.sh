#!/bin/sh
# Self-test: the good fixture passes every check, the bad fixture fails each
# check it is built to fail, and owc-hooks installs working hooks.
set -u
root=$(cd "$(dirname "$0")/.." && pwd)
check="$root/bin/owc-check"
failures=0

expect() { # expect <0|1> <fixture> <owc-check args...>
	want=$1 fixture=$2
	shift 2
	( cd "$root/tests/fixtures/$fixture" && php "$check" "$@" ) >/dev/null 2>&1
	got=$?
	[ "$got" -ne 0 ] && got=1
	if [ "$got" -eq "$want" ]; then
		echo "ok   $fixture $*"
	else
		echo "FAIL $fixture $* (exit $got, expected $want)"
		failures=$((failures + 1))
	fi
}

expect 0 good-plugin --skip=audit
for name in files secrets header license guard phpcs; do
	expect 1 bad-plugin --only=$name
done
expect 0 bad-plugin --only=lint

# Baselines are written with relative paths, so they match on CI too. (The
# baseline plugin reads phpcs.baseline.xml next to the project's vendor/, so
# matching itself can only be tried in a real plugin checkout.)
tmp=$(mktemp -d)
cp -R "$root/tests/fixtures/bad-plugin/." "$tmp/"
sed -i.bak "s#../../../phpstan/#$root/phpstan/#" "$tmp/phpstan.neon.dist" && rm "$tmp/phpstan.neon.dist.bak"
mkdir -p "$tmp/vendor/bin"
for tool in phpcs phpstan; do ln -s "$root/vendor/bin/$tool" "$tmp/vendor/bin/$tool"; done
( cd "$tmp" && php "$check" --baseline >/dev/null 2>&1 )
if grep -q 'file="includes/output.php"' "$tmp/phpcs.baseline.xml" 2>/dev/null && ! grep -q 'file="/' "$tmp/phpcs.baseline.xml"; then
	echo "ok   baseline paths are relative"
else
	echo "FAIL baseline paths are not relative"
	failures=$((failures + 1))
fi
rm -rf "$tmp"

# Hooks: install into a throwaway repository and block a bad commit.
tmp=$(mktemp -d)
cp -R "$root/tests/fixtures/good-plugin/." "$tmp/"
mkdir -p "$tmp/vendor/bin"
ln -s "$check" "$tmp/vendor/bin/owc-check"
for tool in phpcs phpcbf phpstan; do ln -s "$root/vendor/bin/$tool" "$tmp/vendor/bin/$tool"; done
sed -i.bak "s#../../../phpstan/#$root/phpstan/#" "$tmp/phpstan.neon.dist" && rm "$tmp/phpstan.neon.dist.bak"
(
	cd "$tmp" || exit 1
	git init -q && git config user.email test@example.invalid && git config user.name test
	unset CI
	php "$root/bin/owc-hooks" install >/dev/null
	printf 'vendor/\n' > .gitignore
	git add -A && git commit -qm good || { echo "FAIL hooks: the good commit was blocked"; exit 1; }
	printf '<?php\necho $_GET["x"];\n' > includes/bad.php
	git add includes/bad.php
	if git commit -qm bad >/dev/null 2>&1; then
		echo "FAIL hooks: the bad commit went through"
		exit 1
	fi
	echo "ok   hooks block a bad commit"
	php "$root/bin/owc-hooks" uninstall >/dev/null
	[ ! -f .git/hooks/pre-commit ] || { echo "FAIL hooks: uninstall left pre-commit"; exit 1; }
	echo "ok   hooks uninstall"
) || failures=$((failures + 1))
rm -rf "$tmp"

[ "$failures" -eq 0 ] && echo "All self-tests passed" || echo "$failures self-test(s) failed"
exit "$failures"

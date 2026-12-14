#!/bin/sh
# AI contribution: Codex assembled the isolated MySQL and HTTP release rehearsal.
set -eu
cd "$(dirname "$0")/.."
case "$(docker context inspect --format '{{.Endpoints.docker.Host}}')" in
  unix://*) ;;
  *) echo 'Use a local Docker engine for the disposable assessment rehearsal.' >&2; exit 1 ;;
esac
if [ -n "${DOCKER_HOST:-}" ]; then
  case "$DOCKER_HOST" in
    unix://*) ;;
    *) echo 'Do not use a remote Docker host for this rehearsal.' >&2; exit 1 ;;
  esac
fi
umask 077
work=$(mktemp -d)
sqlite_pid=''; mysql_pid=''; fixture="medsupply-school-fixture-$(php -r 'echo bin2hex(random_bytes(8));')"
cleanup() {
    if [ -n "$sqlite_pid" ]; then kill "$sqlite_pid" 2>/dev/null || true; fi
    if [ -n "$mysql_pid" ]; then kill "$mysql_pid" 2>/dev/null || true; fi
    docker rm -f "$fixture" >/dev/null 2>&1 || true
    rm -rf "$work"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM
port() { python3 -c 'import socket; s=socket.socket(); s.bind(("127.0.0.1",0)); print(s.getsockname()[1])'; }
http_ready() {
    for n in $(seq 1 40); do
        if curl -fsS "$1" > /dev/null 2>&1; then return 0; fi
        sleep .15
    done
    return 1
}
reject() {
    if "$@" > "$work/rejected.log" 2>&1; then
        echo 'An operation that should have been refused succeeded.' >&2
        exit 1
    fi
}

unset MEDSUPPLY_PUBLIC_BASE_URL MEDSUPPLY_PUBLIC_ORIGIN MEDSUPPLY_TEST_ACCESS_FILE
export MEDSUPPLY_ENV=local MEDSUPPLY_PAYMENT_MODE=mock MEDSUPPLY_DSN="sqlite:$work/local.sqlite"
php bin/setup.php
php bin/setup.php
lport=$(port)
php -S "127.0.0.1:$lport" -t public > "$work/sqlite-http.log" 2>&1 & sqlite_pid=$!
http_ready "http://127.0.0.1:$lport"
python3 tests/smoke.py "http://127.0.0.1:$lport"

pw=$(php -r 'echo bin2hex(random_bytes(24));')
runtime_pw=$(php -r 'echo bin2hex(random_bytes(24));')
MYSQL_ROOT_PASSWORD="$pw" docker run --name "$fixture" --pull=never --rm -d -e MYSQL_ROOT_PASSWORD \
    -e MYSQL_DATABASE=medsupply_fixture -e MYSQL_ROOT_HOST=% -p 127.0.0.1::3306 \
    --tmpfs /var/lib/mysql mysql:8.4 >/dev/null
dbport=$(docker port "$fixture" 3306/tcp | awk -F: '{ print $NF }')
dbcli() { MYSQL_PWD="$pw" docker exec -i -e MYSQL_PWD "$fixture" mysql -uroot "$@"; }
for n in $(seq 1 70); do
    if dbcli --protocol=TCP -e 'SELECT 1' >/dev/null 2>&1; then break; fi
    sleep 1
done
dbcli -N -e 'SELECT VERSION();'
dbcli medsupply_fixture < database/schema.mysql.sql
test "$(dbcli -N medsupply_fixture -e 'SELECT count(*) FROM information_schema.tables WHERE table_schema=DATABASE();')" = 6
test "$(dbcli -N medsupply_fixture -e 'SELECT count(*) FROM ms_users;')" = 0
printf '%s\n' 'Literal SQL import: six MySQL tables, zero seeded users.'

export MEDSUPPLY_ENV=school MEDSUPPLY_DSN="mysql:host=127.0.0.1;port=$dbport;dbname=medsupply_fixture;charset=utf8mb4"
export MEDSUPPLY_DB_USER=root MEDSUPPLY_DB_PASSWORD="$pw"
reject php bin/setup.php
reject env MEDSUPPLY_DSN="sqlite:$work/local.sqlite" php bin/setup.php --school "$work/rejected.json"
test ! -e "$work/rejected.json"
mkdir "$work/too-open"; chmod 755 "$work/too-open"
reject php bin/setup.php --school "$work/too-open/access.json"
test "$(dbcli -N medsupply_fixture -e 'SELECT count(*) FROM ms_users;')" = 0
test "$(dbcli -N medsupply_fixture -e 'SELECT count(*) FROM ms_products;')" = 0
printf '%s\n' keep > "$work/preexisting.json"
reject php bin/setup.php --school "$work/preexisting.json"
test "$(cat "$work/preexisting.json")" = keep
ln -s "$work/preexisting.json" "$work/preexisting-link.json"
reject php bin/setup.php --school "$work/preexisting-link.json"
test "$(cat "$work/preexisting.json")" = keep
test "$(dbcli -N medsupply_fixture -e 'SELECT count(*) FROM ms_users;')" = 0
php bin/setup.php --school "$work/access.json"
python3 -c 'import os, stat, sys; assert stat.S_IMODE(os.stat(sys.argv[1]).st_mode) == 0o600' "$work/access.json"
test "$(dbcli -N medsupply_fixture -e 'SELECT COUNT(*) FROM ms_users;')" = 4
test "$(dbcli -N medsupply_fixture -e 'SELECT COUNT(*) FROM ms_products;')" = 8
test "$(dbcli -N medsupply_fixture -e 'SELECT COUNT(DISTINCT password_hash) FROM ms_users;')" = 4
reject php bin/setup.php --school "$work/reissue.json"
test ! -e "$work/reissue.json"

# Test HTTP with a separate DML-only database identity and a real nested document root.
dbcli <<SQL
CREATE USER 'medruntime'@'%' IDENTIFIED BY '$runtime_pw';
GRANT SELECT, INSERT, UPDATE ON medsupply_fixture.* TO 'medruntime'@'%';
SQL
export MEDSUPPLY_DB_USER=medruntime MEDSUPPLY_DB_PASSWORD="$runtime_pw"
mkdir "$work/www"
ln -s "$PWD/public" "$work/www/medsupply"
sport=$(port)
php -S "127.0.0.1:$sport" -t "$work/www" > "$work/mysql-http.log" 2>&1 & mysql_pid=$!
http_ready "http://127.0.0.1:$sport/medsupply/"
curl -fsS -D "$work/headers" "http://127.0.0.1:$sport/medsupply/" >/dev/null
grep -Eqi '^Set-Cookie: MEDSUPPLYSESSID=.*path=/medsupply/; HttpOnly; SameSite=Lax' "$work/headers"
MEDSUPPLY_TEST_ACCESS_FILE="$work/access.json" python3 tests/smoke.py "http://127.0.0.1:$sport/medsupply"
for path in database/schema.mysql.sql bin/setup.php app/bootstrap.php README.md var/demo.sqlite; do
    status=$(curl -sS -o /dev/null -w '%{http_code}' "http://127.0.0.1:$sport/medsupply/$path")
    if [ "$status" != 404 ]; then printf 'Expected 404, got %s for %s\n' "$status" "$path" >&2; exit 1; fi
done
printf '%s\n' 'School bootstrap safeguards, 0600 access bundle, nested-path HTTP and private source paths passed.'

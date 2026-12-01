#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${CTG_HTTP_BASE_URL:-http://127.0.0.1:8080}"
FIXTURE_JSON="${CTG_HTTP_FIXTURES:?CTG_HTTP_FIXTURES is required}"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

value_from_json() {
  php -r '$x=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR); echo $x[$argv[2]];' "$FIXTURE_JSON" "$1"
}
hidden_value() {
  grep -o "name=\"$1\" value=\"[^\"]*\"" "$2" | head -n 1 | sed -E 's/.*value=\"([^\"]*)\"/\1/'
}
data_csrf() {
  grep -o 'data-csrf="[^"]*"' "$1" | head -n 1 | cut -d '"' -f 2
}
assert_http() {
  local expected="$1"; shift
  local actual
  actual="$(curl -sS -o "$TMP_DIR/response" -w '%{http_code}' "$@")"
  if [[ "$actual" != "$expected" ]]; then
    echo "Expected HTTP $expected, got $actual: $*" >&2
    cat "$TMP_DIR/response" >&2
    exit 1
  fi
}
login() {
  local email="$1" jar="$2"
  touch "$jar"
  curl -sS -c "$jar" -b "$jar" "$BASE_URL/?page=login" -o "$TMP_DIR/login.html"
  local csrf
  csrf="$(hidden_value _csrf "$TMP_DIR/login.html")"
  [[ -n "$csrf" ]] || { echo "Login CSRF token missing" >&2; exit 1; }
  curl -sS -c "$jar" -b "$jar" -D "$TMP_DIR/login.headers" -o "$TMP_DIR/login.body" \
    --data-urlencode "_csrf=$csrf" --data-urlencode "email=$email" \
    --data-urlencode "password=QA-Integration-Password-2026!" "$BASE_URL/?page=login"
  grep -q '303' "$TMP_DIR/login.headers" || { echo "Login did not redirect for $email" >&2; cat "$TMP_DIR/login.body" >&2; exit 1; }
}

ADMIN_ID="$(value_from_json admin_user_id)"
STAFF_ID="$(value_from_json staff_user_id)"
CLIENT_A_ID="$(value_from_json client_a_user_id)"
CLIENT_B_ID="$(value_from_json client_b_user_id)"
PROJECT_A_ID="$(value_from_json project_a_id)"
PROJECT_B_ID="$(value_from_json project_b_id)"
TASK_ID="$(value_from_json task_id)"
CONVERSATION_A_ID="$(value_from_json conversation_a_id)"
CONVERSATION_B_ID="$(value_from_json conversation_b_id)"
INTERNAL_ATTACHMENT_ID="$(value_from_json internal_attachment_id)"

# Unauthenticated API calls must fail closed.
assert_http 401 "$BASE_URL/?page=messaging-api&action=conversations"

# Admin can authenticate and access the admin portal.
login qa-admin@example.test "$TMP_DIR/admin.cookies"
assert_http 200 -b "$TMP_DIR/admin.cookies" "$BASE_URL/?page=admin"
curl -sS -b "$TMP_DIR/admin.cookies" "$BASE_URL/?page=admin&section=conversations" -o "$TMP_DIR/admin-chat.html"
grep -q 'data-admin-messaging' "$TMP_DIR/admin-chat.html"

# Staff has projects.view, but sees only projects assigned to that team member.
login qa-staff@example.test "$TMP_DIR/staff.cookies"
curl -sS -b "$TMP_DIR/staff.cookies" "$BASE_URL/?page=admin&section=projects" -o "$TMP_DIR/staff-projects.html"
grep -q 'QA Client A Project' "$TMP_DIR/staff-projects.html"
if grep -q 'QA Client B Private Project' "$TMP_DIR/staff-projects.html"; then
  echo "Staff can see an unassigned project." >&2; exit 1
fi
curl -sS -b "$TMP_DIR/staff.cookies" "$BASE_URL/?page=admin&section=tasks&project_id=$PROJECT_A_ID" -o "$TMP_DIR/staff-tasks.html"
STAFF_CSRF="$(hidden_value _csrf "$TMP_DIR/staff-tasks.html")"
curl -sS -b "$TMP_DIR/staff.cookies" -c "$TMP_DIR/staff.cookies" -D "$TMP_DIR/task-status.headers" -o "$TMP_DIR/task-status.body" \
  --data-urlencode "_csrf=$STAFF_CSRF" --data-urlencode "section=tasks" --data-urlencode "action=task-status" \
  --data-urlencode "id=$TASK_ID" --data-urlencode "status=in_progress" "$BASE_URL/?page=admin"
grep -q '303' "$TMP_DIR/task-status.headers" || { echo "Staff task transition failed" >&2; cat "$TMP_DIR/task-status.body" >&2; exit 1; }

# Customer A sees only its own project, correct progress, and a single messaging root.
login qa-client-a@example.test "$TMP_DIR/client-a.cookies"
curl -sS -b "$TMP_DIR/client-a.cookies" "$BASE_URL/?page=client-portal" -o "$TMP_DIR/client-a.html"
grep -q 'QA Client A Project' "$TMP_DIR/client-a.html"
grep -q '50%' "$TMP_DIR/client-a.html"
[[ "$(grep -o 'data-client-messaging' "$TMP_DIR/client-a.html" | wc -l | tr -d ' ')" == "1" ]]
if grep -q 'QA Client B Private Project' "$TMP_DIR/client-a.html"; then
  echo "Customer A can see customer B project." >&2; exit 1
fi

# Admin can send internal notes; customer A must still not receive them.
ADMIN_CHAT_CSRF="$(data_csrf "$TMP_DIR/admin-chat.html")"
INTERNAL_CODE="$(curl -sS -b "$TMP_DIR/admin.cookies" -H "X-CSRF-Token: $ADMIN_CHAT_CSRF" -H 'Content-Type: application/json' \
  -d "{\"conversation_id\":$CONVERSATION_A_ID,\"body\":\"QA admin internal note\",\"is_internal\":true}" \
  -o "$TMP_DIR/internal-send.json" -w '%{http_code}' "$BASE_URL/?page=messaging-api&action=send-message")"
[[ "$INTERNAL_CODE" == "201" ]] || { echo "Admin internal note failed: $INTERNAL_CODE" >&2; cat "$TMP_DIR/internal-send.json" >&2; exit 1; }

# Messaging API: participant can read public messages, never internal notes or other client conversations.
assert_http 200 -b "$TMP_DIR/client-a.cookies" "$BASE_URL/?page=messaging-api&action=messages&conversation_id=$CONVERSATION_A_ID"
cp "$TMP_DIR/response" "$TMP_DIR/messages.json"
grep -q 'QA public team message' "$TMP_DIR/messages.json"
if grep -q 'QA internal note must stay private' "$TMP_DIR/messages.json" || grep -q 'QA admin internal note' "$TMP_DIR/messages.json"; then
  echo "Internal message leaked to customer." >&2; exit 1
fi
assert_http 403 -b "$TMP_DIR/client-a.cookies" "$BASE_URL/?page=messaging-api&action=messages&conversation_id=$CONVERSATION_B_ID"
assert_http 403 -b "$TMP_DIR/client-a.cookies" "$BASE_URL/?page=messaging-api&action=download-attachment&attachment_id=$INTERNAL_ATTACHMENT_ID"

# CSRF is enforced for write APIs.
assert_http 419 -b "$TMP_DIR/client-a.cookies" -X POST -H 'Content-Type: application/json' -d '{"conversation_id":1,"body":"missing csrf"}' "$BASE_URL/?page=messaging-api&action=send-message"

# Customer can open/reuse its own conversation and send a public message.
CLIENT_CSRF="$(data_csrf "$TMP_DIR/client-a.html")"
[[ -n "$CLIENT_CSRF" ]] || { echo "Client messaging CSRF token missing" >&2; exit 1; }
OPEN_CODE="$(curl -sS -b "$TMP_DIR/client-a.cookies" -H "X-CSRF-Token: $CLIENT_CSRF" -H 'Content-Type: application/json' \
  -d "{\"project_id\":$PROJECT_A_ID}" -o "$TMP_DIR/open.json" -w '%{http_code}' \
  "$BASE_URL/?page=messaging-api&action=create-conversation")"
[[ "$OPEN_CODE" == "201" ]] || { echo "Conversation open failed: $OPEN_CODE" >&2; cat "$TMP_DIR/open.json" >&2; exit 1; }
CONVERSATION_ID="$(php -r '$x=json_decode(file_get_contents($argv[1]),true); echo $x["conversation_id"]??0;' "$TMP_DIR/open.json")"
SEND_CODE="$(curl -sS -b "$TMP_DIR/client-a.cookies" -H "X-CSRF-Token: $CLIENT_CSRF" -H 'Content-Type: application/json' \
  -d "{\"conversation_id\":$CONVERSATION_ID,\"body\":\"QA HTTP public message\"}" -o "$TMP_DIR/send.json" -w '%{http_code}' \
  "$BASE_URL/?page=messaging-api&action=send-message")"
[[ "$SEND_CODE" == "201" ]] || { echo "Client message send failed: $SEND_CODE" >&2; cat "$TMP_DIR/send.json" >&2; exit 1; }
MESSAGE_ID="$(php -r '$x=json_decode(file_get_contents($argv[1]),true); echo $x["message_id"]??0;' "$TMP_DIR/send.json")"

# Customer cannot mark a message as an internal note.
assert_http 403 -b "$TMP_DIR/client-a.cookies" -X POST -H "X-CSRF-Token: $CLIENT_CSRF" -H 'Content-Type: application/json' \
  -d "{\"conversation_id\":$CONVERSATION_ID,\"body\":\"forbidden internal\",\"is_internal\":true}" \
  "$BASE_URL/?page=messaging-api&action=send-message"

# Upload and download a harmless text attachment through the private storage path.
printf 'QA attachment payload' > "$TMP_DIR/qa.txt"
UPLOAD_CODE="$(curl -sS -b "$TMP_DIR/client-a.cookies" -H "X-CSRF-Token: $CLIENT_CSRF" \
  -F "message_id=$MESSAGE_ID" -F "file=@$TMP_DIR/qa.txt;type=text/plain" \
  -o "$TMP_DIR/upload.json" -w '%{http_code}' "$BASE_URL/?page=messaging-api&action=upload-attachment")"
[[ "$UPLOAD_CODE" == "201" ]] || { echo "Attachment upload failed: $UPLOAD_CODE" >&2; cat "$TMP_DIR/upload.json" >&2; exit 1; }
ATTACHMENT_ID="$(php -r '$x=json_decode(file_get_contents($argv[1]),true); echo $x["attachment_id"]??0;' "$TMP_DIR/upload.json")"
assert_http 200 -b "$TMP_DIR/client-a.cookies" "$BASE_URL/?page=messaging-api&action=download-attachment&attachment_id=$ATTACHMENT_ID"
grep -q 'QA attachment payload' "$TMP_DIR/response"

# Customer B must not see customer A's project or conversation.
login qa-client-b@example.test "$TMP_DIR/client-b.cookies"
curl -sS -b "$TMP_DIR/client-b.cookies" "$BASE_URL/?page=client-portal" -o "$TMP_DIR/client-b.html"
grep -q 'QA Client B Private Project' "$TMP_DIR/client-b.html"
if grep -q 'QA Client A Project' "$TMP_DIR/client-b.html"; then
  echo "Customer B can see customer A project." >&2; exit 1
fi
assert_http 403 -b "$TMP_DIR/client-b.cookies" "$BASE_URL/?page=messaging-api&action=messages&conversation_id=$CONVERSATION_A_ID"

# Contact and project-request forms persist records without requiring email delivery.
touch "$TMP_DIR/guest.cookies"
curl -sS -c "$TMP_DIR/guest.cookies" -b "$TMP_DIR/guest.cookies" "$BASE_URL/?page=contact" -o "$TMP_DIR/contact.html"
CONTACT_CSRF="$(hidden_value _csrf "$TMP_DIR/contact.html")"
CONTACT_NONCE="$(hidden_value submission_token "$TMP_DIR/contact.html")"
curl -sS -L -c "$TMP_DIR/guest.cookies" -b "$TMP_DIR/guest.cookies" -o "$TMP_DIR/contact-result.html" \
  --data-urlencode "_csrf=$CONTACT_CSRF" --data-urlencode "submission_token=$CONTACT_NONCE" \
  --data-urlencode "name=QA Contact" --data-urlencode "email=qa-contact@example.test" \
  --data-urlencode "subject=QA HTTP contact" --data-urlencode "message=Contact persistence smoke test" \
  "$BASE_URL/?page=contact"
grep -q 'پیام شما با موفقیت در سامانه ثبت شد' "$TMP_DIR/contact-result.html"

curl -sS -c "$TMP_DIR/guest.cookies" -b "$TMP_DIR/guest.cookies" "$BASE_URL/?page=request-project" -o "$TMP_DIR/request.html"
REQUEST_CSRF="$(hidden_value _csrf "$TMP_DIR/request.html")"
REQUEST_NONCE="$(hidden_value submission_token "$TMP_DIR/request.html")"
curl -sS -L -c "$TMP_DIR/guest.cookies" -b "$TMP_DIR/guest.cookies" -o "$TMP_DIR/request-result.html" \
  --data-urlencode "_csrf=$REQUEST_CSRF" --data-urlencode "submission_token=$REQUEST_NONCE" \
  --data-urlencode "name=QA Request" --data-urlencode "email=qa-request@example.test" \
  --data-urlencode "title=QA HTTP project request" --data-urlencode "description=Project request persistence smoke test" \
  --data-urlencode "currency=IRR" "$BASE_URL/?page=request-project"
grep -q 'درخواست شما ثبت شد. پس از بررسی با شما تماس می‌گیریم.' "$TMP_DIR/request-result.html"

REQUEST_ID="$(php -r '$pdo=new PDO(getenv("CTG_MARIADB_DSN"),getenv("CTG_MARIADB_USER"),getenv("CTG_MARIADB_PASSWORD"));$q=$pdo->prepare("SELECT id FROM project_requests WHERE title=?");$q->execute(["QA HTTP project request"]);echo (int)$q->fetchColumn();')"
[[ "$REQUEST_ID" -gt 0 ]] || { echo "Project request was not persisted" >&2; exit 1; }
for STATUS in reviewing accepted; do
  curl -sS -b "$TMP_DIR/admin.cookies" -c "$TMP_DIR/admin.cookies" -D "$TMP_DIR/request-status.headers" -o "$TMP_DIR/request-status.body" \
    --data-urlencode "_csrf=$ADMIN_CHAT_CSRF" --data-urlencode "section=requests" --data-urlencode "action=request-status" \
    --data-urlencode "id=$REQUEST_ID" --data-urlencode "status=$STATUS" "$BASE_URL/?page=admin"
  grep -q '303' "$TMP_DIR/request-status.headers" || { echo "Request transition to $STATUS failed" >&2; cat "$TMP_DIR/request-status.body" >&2; exit 1; }
done
for attempt in 1 2; do
  curl -sS -b "$TMP_DIR/admin.cookies" -c "$TMP_DIR/admin.cookies" -D "$TMP_DIR/request-convert.headers" -o "$TMP_DIR/request-convert.body" \
    --data-urlencode "_csrf=$ADMIN_CHAT_CSRF" --data-urlencode "section=requests" --data-urlencode "action=request-convert" \
    --data-urlencode "id=$REQUEST_ID" "$BASE_URL/?page=admin"
  grep -q '303' "$TMP_DIR/request-convert.headers" || { echo "Accepted request conversion failed" >&2; cat "$TMP_DIR/request-convert.body" >&2; exit 1; }
done
PROJECT_COUNT="$(php -r '$pdo=new PDO(getenv("CTG_MARIADB_DSN"),getenv("CTG_MARIADB_USER"),getenv("CTG_MARIADB_PASSWORD"));$q=$pdo->prepare("SELECT COUNT(*) FROM projects WHERE request_id=?");$q->execute([(int)$argv[1]]);echo (int)$q->fetchColumn();' "$REQUEST_ID")"
[[ "$PROJECT_COUNT" == "1" ]] || { echo "Request conversion was not idempotent: $PROJECT_COUNT projects" >&2; exit 1; }

echo "HTTP smoke passed: auth, admin/client portal, scoped project access, messaging, internal-note privacy, CSRF, attachments, contact and project-request persistence."

# K06 support-message AWS KMS operations

Status: v0.3.7 implementation on PR #19 branch; live AWS account and key policy are not provisioned or verified. This is not production activation.

## Runtime selection

Production must explicitly select:

- `KUYUMCU_SUPPORT_KEY_PROVIDER=aws-kms`
- `AWS_REGION` — same region as the KMS key.
- `KUYUMCU_SUPPORT_KMS_KEY_ID` — preferably a stable KMS alias such as `alias/kuyumcu-support`.
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` and, for temporary credentials, `AWS_SESSION_TOKEN`. Supply short-lived STS credentials through the runtime secret/identity platform; never commit credentials or put long-lived access keys in source control.
- Optional `KUYUMCU_SUPPORT_KMS_ENDPOINT` — HTTPS only; omit for the standard regional AWS endpoint.

The provider calls only KMS `GenerateDataKey(AES_256)` and `Decrypt`. The encryption context binds the ticket, message, customer, purpose and schema. The KMS key ARN returned by AWS is hashed into the stored 16-byte key reference. The plaintext DEK is used for AES-256-GCM and zeroed in process memory; the opaque KMS ciphertext is stored in `support_message.wrapped_key`.

`KUYUMCU_SUPPORT_KEY_PROVIDER=local-test` is allowed only when `KUYUMCU_SUPPORT_ALLOW_LOCAL_TEST=1` is explicitly set. CI sets this opt-in for its disposable fixture. Never set the local-test opt-in in production. With no valid provider configuration, buyer support fails closed.

## Authorized transcript reader

The K06 candidate exposes `GET /api/v1/admin/support/tickets/{id}/messages`. It requires a current platform-admin session and the separate `support.transcript.read` entitlement. Ticket and message rows are locked while the access decision and per-message audit rows are committed, serializing the read against retention redaction. The audit digest binds the actor, ticket/message and exact ciphertext envelope; plaintext is never written to audit. Only non-redacted envelopes are decrypted. Redacted rows return markers. The request must also supply a 64-character lowercase SHA-256 `X-Access-Reason-Digest` for the approved access case; this digest is folded into the ticket/message/ciphertext audit digest, while plaintext rationale is never stored. The digest records a claimed case reference but does not itself prove independent legal approval. The route is bounded to 100 messages and has no file-export capability.

When PHP-FPM runs with `clear_env = yes` (recommended), explicitly allowlist the four transcript connection variables in the application pool:
`env[KUYUMCU_SUPPORT_TRANSCRIPT_READER_USER] = $KUYUMCU_SUPPORT_TRANSCRIPT_READER_USER`,
`env[KUYUMCU_SUPPORT_TRANSCRIPT_READER_PASSWORD] = $KUYUMCU_SUPPORT_TRANSCRIPT_READER_PASSWORD`,
`env[KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_USER] = $KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_USER`,
and `env[KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_PASSWORD] = $KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_PASSWORD`.
Do not disable `clear_env` globally. Pass only the required DB and short-lived KMS environment variables to the application pool. The disposable CI FPM configuration explicitly tests this allowlist.

The reader uses separate database accounts:
- `KUYUMCU_SUPPORT_TRANSCRIPT_READER_USER/PASSWORD` (optional `..._HOST`, default `localhost`) — only the support-ticket/message columns needed for transcript decryption plus INSERT on `ops.audit_event`.
- `KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_USER/PASSWORD` (optional `..._HOST`) — only admin session, admin status/epoch, admin-role membership/permissions and permission-code SELECTs.

Provision both accounts from the protected database-administration environment with:
`php bin/provision-support-transcript.php`

The command requires `KUYUMCU_MIGRATION_DSN`, `KUYUMCU_MIGRATION_USER`, `KUYUMCU_MIGRATION_PASSWORD`, `KUYUMCU_DB_PREFIX`, both transcript account names and passwords. Passwords must be at least 24 characters; account names must be distinct. The command creates new users only and never silently reuses existing accounts. The permission is seeded, but it must be assigned only to an explicitly approved admin role through the normal role-governance process. Never give the reader DB account to a human operator or grant it KMS administration.


## KMS key and IAM policy

Create a symmetric encryption KMS key in the selected region, enable automatic rotation, and create a stable alias. Restrict the runtime role to that key and only:

- `kms:GenerateDataKey`
- `kms:Decrypt`

Use key-policy/IAM conditions to constrain the encryption context schema to `kuyumcu.support-message.v1` and the purpose to the buyer-support allow-list: `order`, `payment`, `delivery`, `product`, `account`, `other`. Do not grant KMS key administration to the application runtime role. Key administrators and application operators should be separate principals.

## Readiness check

After injecting the production role's short-lived credentials and key alias into the runtime environment, run:

`php bin/support-kms-check.php`

The check performs a GenerateDataKey/Decrypt round trip with a random context, compares the recovered key in memory, zeroes both plaintext keys and prints no key material. A successful result proves only that this runtime principal can use the configured key; it does not prove rotation, deletion, CloudTrail, backup purge or DR.

## Retention and outstanding controls

Migration 0015 stores the opaque wrapped key. The retention worker clears both message ciphertext and wrapped key after expiry, unless a legal hold is active. This is live-database key-envelope erasure only. Backups and replicas must follow a tested purge/expiry policy; a retained backup containing the wrapped key can still be decrypted while the KMS key remains enabled.

The KMS provider's Decrypt method is now consumed by the admin-entitled, per-message-audited transcript read route and tested through a disposable local envelope fixture plus deterministic fake KMS transport. File export is not implemented. Live AWS key policy/rotation/deletion evidence, CloudTrail review, legal approval, backup purge and measured restore tests remain K06 acceptance gates.

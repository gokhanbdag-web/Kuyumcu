# K06 support-message AWS KMS operations

Status: implementation on PR #19 branch; live AWS account and key policy are not provisioned or verified. This is not production activation.

## Runtime selection

Production must explicitly select:

- `KUYUMCU_SUPPORT_KEY_PROVIDER=aws-kms`
- `AWS_REGION` — same region as the KMS key.
- `KUYUMCU_SUPPORT_KMS_KEY_ID` — preferably a stable KMS alias such as `alias/kuyumcu-support`.
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` and, for temporary credentials, `AWS_SESSION_TOKEN`. Supply short-lived STS credentials through the runtime secret/identity platform; never commit credentials or put long-lived access keys in source control.
- Optional `KUYUMCU_SUPPORT_KMS_ENDPOINT` — HTTPS only; omit for the standard regional AWS endpoint.

The provider calls only KMS `GenerateDataKey(AES_256)` and `Decrypt`. The encryption context binds the ticket, message, customer, purpose and schema. The KMS key ARN returned by AWS is hashed into the stored 16-byte key reference. The plaintext DEK is used for AES-256-GCM and zeroed in process memory; the opaque KMS ciphertext is stored in `support_message.wrapped_key`.

`KUYUMCU_SUPPORT_KEY_PROVIDER=local-test` is allowed only when `KUYUMCU_SUPPORT_ALLOW_LOCAL_TEST=1` is explicitly set. CI sets this opt-in for its disposable fixture. Never set the local-test opt-in in production. With no valid provider configuration, buyer support fails closed.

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

The KMS provider's Decrypt method is implemented and tested with a deterministic fake transport, but no authorized support transcript read/export route currently consumes it. Transcript access audit, export controls, live AWS key policy/rotation/deletion evidence, CloudTrail review, backup purge and measured restore tests remain K06 acceptance gates.

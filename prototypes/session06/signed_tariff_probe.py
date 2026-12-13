"""Session 06 isolated signature/quote candidate; not a Hub, provider or production ledger."""
import copy
import hashlib
import hmac
import json
import secrets
from decimal import Decimal, ROUND_HALF_UP

# Disposable independent test keys; not a production key format or trust protocol.
ADMISSION_KEY = secrets.token_bytes(32)
QUOTE_KEY = secrets.token_bytes(32)


def canonical(value):
    return json.dumps(value, sort_keys=True, separators=(',', ':'), ensure_ascii=True,
                      allow_nan=False).encode('ascii')


def seal(purpose, payload, key):
    message = {'purpose': purpose, 'payload': copy.deepcopy(payload)}
    return {**message, 'signature': hmac.new(key, canonical(message), hashlib.sha256).hexdigest()}


def read(envelope, purpose, key):
    if not isinstance(envelope, dict) or set(envelope) != {'purpose', 'payload', 'signature'}:
        raise ValueError('envelope')
    if envelope['purpose'] != purpose or not isinstance(envelope['payload'], dict):
        raise ValueError('purpose')
    message = {'purpose': purpose, 'payload': envelope['payload']}
    if not isinstance(envelope['signature'], str) or not hmac.compare_digest(
        hmac.new(key, canonical(message), hashlib.sha256).hexdigest(), envelope['signature']
    ):
        raise ValueError('signature')
    return copy.deepcopy(envelope['payload'])


def digest(value):
    return hashlib.sha256(canonical(value)).hexdigest()


def amount(value):
    return format(Decimal(value).quantize(Decimal('0.01'), rounding=ROUND_HALF_UP), 'f')


def candidate(admission, scope, policy, order, now):
    claims = read(admission, 'category-admission-fixture-v1', ADMISSION_KEY)
    expected = {**scope, 'category': policy['category'], 'distribution': policy['distribution'],
                'schema': policy['schema'], 'authority_epoch': policy['authority_epoch']}
    if set(claims) != set(expected) | {'event', 'expires'} or any(
        type(claims[k]) is not type(v) or claims[k] != v for k, v in expected.items()
    ):
        raise ValueError('scope or version')
    if (type(claims['expires']) is not int or not now < claims['expires'] or
        not isinstance(claims['event'], str) or not claims['event'] or
        policy['state'] != 'active' or not policy['ancestor_active'] or
        policy['matches'] != 1 or not policy['authorized_inheritance']):
        raise ValueError('admission not current')
    if order['tenant'] != scope['tenant'] or order['category'] != policy['category'] or not order['captured']:
        raise ValueError('order context')
    # Amounts are integer minor units in this fixture. Policy is trusted fixture input,
    # never a request-provided rate. Real tax, rounding and basis remain separately open.
    if type(order['basis_minor']) is not int or not 0 <= order['basis_minor'] <= 10**14:
        raise ValueError('basis')
    base = Decimal(order['basis_minor']) / 100
    commission = amount(base * Decimal(policy['rate']))
    return {'scope': copy.deepcopy(scope), 'order': copy.deepcopy(order),
            'admission_digest': digest(admission), 'policy_digest': digest(policy),
            'category': policy['category'], 'source_category': policy['source_category'],
            'tariff_version': policy['tariff_version'], 'rate': policy['rate'],
            'commission': commission, 'commission_tax': amount(Decimal(commission) * Decimal(policy['tax_rate'])),
            'tax_rule_version': policy['tax_rule_version'], 'rounding_version': policy['rounding_version']}


def verify_quote(quote, admission, scope, policy, order, now):
    got = read(quote, 'local-tariff-quote-fixture-v1', QUOTE_KEY)
    expected = candidate(admission, scope, policy, order, now)
    if canonical(got) != canonical(expected):
        raise ValueError('quote context changed')
    return got


def proof():
    scope = dict(app='source-app', sector='jewelry', tenant='tenant-a', actor='actor-a',
                 device='device-a', store='store-a', connection='connection-a',
                 target='kuyumcu', capability='own-online-order')
    policy = dict(category='child', source_category='parent', distribution=2, schema=3,
                  authority_epoch=4, state='active', ancestor_active=True, matches=1,
                  authorized_inheritance=True, tariff_version=5, rate='0.03000000',
                  tax_rate='0.20', tax_rule_version=6, rounding_version=7)
    order = dict(tenant='tenant-a', order='order-a', line='line-a', offer='offer-a',
                 category='child', currency='TRY', basis_minor=10000, captured=True)
    now = 100
    claims = {**scope, 'category': 'child', 'distribution': 2, 'schema': 3,
              'authority_epoch': 4, 'event': 'event-a', 'expires': 200}
    admission = seal('category-admission-fixture-v1', claims, ADMISSION_KEY)
    quote = seal('local-tariff-quote-fixture-v1', candidate(admission, scope, policy, order, now), QUOTE_KEY)
    count = 0

    def ok(label, condition):
        nonlocal count
        if not condition:
            raise AssertionError(label)
        count += 1
        print('PASS signed tariff:', label)

    def deny(label, a=admission, q=quote, s=scope, p=policy, o=order, t=now):
        try:
            verify_quote(q, a, s, p, o, t)
        except ValueError:
            ok(label, True)
            return
        raise AssertionError(label)

    result = verify_quote(quote, admission, scope, policy, order, now)
    ok('synthetic exact decimal and explicit inherited tariff',
       result['commission'] == '3.00' and result['commission_tax'] == '0.60' and result['source_category'] == 'parent')
    for field in scope:
        deny('verified scope changed: '+field, s={**scope, field: 'different'})
    for field, value in dict(distribution=3, schema=4, authority_epoch=5, state='withdrawn',
                             ancestor_active=False, matches=2, authorized_inheritance=False,
                             tariff_version=6, rate='0.04', tax_rule_version=7,
                             rounding_version=8, source_category='child', tax_rate='0.10').items():
        deny('current policy changed: '+field, p={**policy, field: value})
    for field, value in dict(tenant='tenant-b', order='order-b', line='line-b', offer='offer-b',
                             category='other', currency='EUR', basis_minor=10001, captured=False,
                             ).items():
        deny('trusted order changed: '+field, o={**order, field: value})
    deny('expiry boundary', t=200)
    deny('negative basis', o={**order, 'basis_minor': -1})
    deny('bool basis rejected', o={**order, 'basis_minor': True})
    deny('unbounded basis rejected', o={**order, 'basis_minor': 10**14+1})
    deny('admission signature tampered', a={**admission, 'signature': '0'*64})
    deny('quote signature tampered', q={**quote, 'signature': '0'*64})
    deny('quote purpose separation', q=admission)
    deny('wrong issuer key', a=seal('category-admission-fixture-v1', claims, QUOTE_KEY))
    deny('different signed event cannot reuse old quote', a=seal('category-admission-fixture-v1', {**claims, 'event':'event-b'}, ADMISSION_KEY))
    deny('unknown claim even if signed', a=seal('category-admission-fixture-v1', {**claims, 'extra':True}, ADMISSION_KEY))
    deny('type-confused version even if signed', a=seal('category-admission-fixture-v1', {**claims, 'schema':'3'}, ADMISSION_KEY))
    deny('signed but inconsistent amount', q=seal('local-tariff-quote-fixture-v1', {**result, 'commission':'0.00'}, QUOTE_KEY))
    ok('historical evidence remains byte-identical', canonical(result) == canonical(read(quote, 'local-tariff-quote-fixture-v1', QUOTE_KEY)))
    print(f'Signed tariff fixture: {count} distinct checks; persistent replay, MariaDB transaction/locking, real trust and Hub remain OPEN.')


if __name__ == '__main__':
    proof()

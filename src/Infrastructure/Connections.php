<?php
declare(strict_types=1);
namespace Kuyumcu\Infrastructure;
use PDO;
use RuntimeException;

enum Domain: string
{
    case Identity = 'identity';
    case Catalog = 'catalog';
    case Erp = 'erp';
    case Commerce = 'commerce';
    case Ops = 'ops';
}

final class Connections
{
    public function __construct(private readonly string $prefix)
    {
        if (!preg_match('/\A[a-z][a-z0-9_]{0,30}\z/D', $prefix)) {
            throw new RuntimeException('Invalid namespace');
        }
    }
    public function open(Domain $domain): PDO
    {
        return $this->connect($domain,'KUYUMCU_' . strtoupper($domain->value) . '_');
    }
    public function catalogSync(): PDO
    {
        return $this->connect(Domain::Catalog,'KUYUMCU_CATALOG_SYNC_');
    }
    /** Read-only public projection of signed Hub variants. */
    public function publicVariantReader(): PDO
    {
        return $this->connect(Domain::Catalog,'KUYUMCU_PUBLIC_VARIANT_READER_');
    }
    public function support(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_SUPPORT_');
    }
    public function enrollmentIssuer(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_ENROLLMENT_');
    }
    public function supportConsent(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_SUPPORT_CONSENT_');
    }
    public function supportAuthority(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_SUPPORT_AUTHORITY_');
    }
    public function registration(bool $support): PDO
    {
        return $this->connect($support?Domain::Ops:Domain::Identity,$support?'KUYUMCU_SUPPORT_REGISTRATION_':'KUYUMCU_ADMIN_REGISTRATION_');
    }
    public function warehouseReader(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_WAREHOUSE_READER_');
    }
    public function sellerVerification(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_SELLER_VERIFICATION_');
    }
    public function httpAuth(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_HTTP_AUTH_');
    }
    public function http(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_HTTP_');
    }
    public function buyerSupport(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_BUYER_SUPPORT_');
    }
    public function buyerSupportIdentity(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_BUYER_SUPPORT_IDENTITY_');
    }
    public function supportRetention(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_SUPPORT_RETENTION_');
    }
    public function supportGovernance(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_SUPPORT_GOVERNANCE_');
    }
    public function supportGovernanceIdentity(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_SUPPORT_GOVERNANCE_IDENTITY_');
    }
    public function supportTranscriptReader(): PDO
    {
        return $this->connect(Domain::Ops,'KUYUMCU_SUPPORT_TRANSCRIPT_READER_');
    }
    public function supportTranscriptIdentity(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_SUPPORT_TRANSCRIPT_IDENTITY_');
    }
    /** Dedicated tenant product writer with read-only catalog authority. */
    public function productService(): PDO
    {
        return $this->connect(Domain::Erp,'KUYUMCU_PRODUCT_SERVICE_');
    }
    /** Independent identity reader used for product/media session and entitlement checks. */
    public function productMediaIdentity(): PDO
    {
        return $this->connect(Domain::Identity,'KUYUMCU_PRODUCT_MEDIA_IDENTITY_');
    }
    /** Dedicated insert/read-only account for tenant private media metadata. */
    public function productMediaWriter(): PDO
    {
        return $this->connect(Domain::Erp,'KUYUMCU_PRODUCT_MEDIA_WRITER_');
    }

    private function connect(Domain $domain,string $key): PDO
    {
        $host = getenv('KUYUMCU_DB_HOST');
        $port = getenv('KUYUMCU_DB_PORT') ?: '3306';
        $user = getenv($key . 'USER');
        $pass = getenv($key . 'PASSWORD');
        if (!$host || !preg_match('/\A[a-zA-Z0-9.:-]+\z/D', $host) || !ctype_digit($port) || (int)$port < 1 || (int)$port > 65535 || !$user || $pass === false || $pass === '') {
            throw new RuntimeException('Domain configuration missing or invalid');
        }
        $db = new PDO("mysql:host=$host;port=$port;dbname={$this->prefix}_{$domain->value};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec("SET time_zone = '+00:00'");
        $db->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        return $db;
    }
}

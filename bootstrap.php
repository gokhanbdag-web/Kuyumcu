<?php
declare(strict_types=1);

require_once __DIR__ . '/src/Infrastructure/Connections.php';
require_once __DIR__ . '/src/Application/Runtime.php';

require_once __DIR__ . '/src/Identity/Realm.php';
require_once __DIR__ . '/src/Identity/Principal.php';
require_once __DIR__ . '/src/Identity/PasswordFactor.php';
require_once __DIR__ . '/src/Identity/AuthorizationGate.php';
require_once __DIR__ . '/src/Identity/Credentials.php';
require_once __DIR__ . '/src/Identity/StaffPolicy.php';
require_once __DIR__ . '/src/Identity/WarehouseStockReader.php';
require_once __DIR__ . '/src/Identity/AdminPolicy.php';
require_once __DIR__ . '/src/Identity/SellerVerification.php';
require_once __DIR__ . '/src/Identity/IdentityServices.php';

require_once __DIR__ . '/src/Identity/Totp.php';
require_once __DIR__ . '/src/Identity/WebAuthnAssertion.php';
require_once __DIR__ . '/src/Identity/WebAuthnRegistration.php';
require_once __DIR__ . '/src/Identity/PrivilegedRegistration.php';
require_once __DIR__ . '/src/Identity/FactorRotation.php';
require_once __DIR__ . '/src/Identity/FactorEnrollment.php';
require_once __DIR__ . '/src/Identity/DeviceProof.php';
require_once __DIR__ . '/src/Identity/SessionStore.php';
require_once __DIR__ . '/src/Identity/StaffRequestProof.php';
require_once __DIR__ . '/src/Catalog/HubCatalogIdentity.php';
require_once __DIR__ . '/src/Http/ProductService.php';
require_once __DIR__ . '/src/Media/PrivateMediaStore.php';
require_once __DIR__ . '/src/Http/ProductMediaUploadService.php';
require_once __DIR__ . '/src/Http/PublicVariantReader.php';
require_once __DIR__ . '/src/Identity/SessionRotation.php';
require_once __DIR__ . '/src/Identity/LoginService.php';
require_once __DIR__ . '/src/Identity/SupportService.php';
require_once __DIR__ . '/src/Http/AwsKmsDataKeyProvider.php';
require_once __DIR__ . '/src/Http/BuyerSupportService.php';
require_once __DIR__ . '/src/Http/SupportRetentionWorker.php';
require_once __DIR__ . '/src/Http/SupportLegalHoldService.php';
require_once __DIR__ . '/src/Http/SupportTranscriptReader.php';

use Kuyumcu\Application\Runtime;
use Kuyumcu\Infrastructure\Connections;

function kuyumcu_runtime(): Runtime
{
    if (PHP_VERSION_ID < 80500 || PHP_VERSION_ID >= 80600 || !extension_loaded('pdo_mysql')) {
        throw new RuntimeException('PHP 8.5 with PDO MySQL required');
    }
    $prefix = getenv('KUYUMCU_DB_PREFIX');
    if ($prefix === false || $prefix === '') {
        throw new RuntimeException('Database namespace required');
    }
    return new Runtime(new Connections($prefix));
}

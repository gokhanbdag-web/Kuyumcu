<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/src/Media/PrivateMediaStore.php';

use Kuyumcu\Media\PrivateMediaStore;

function mediaCheck(bool $ok,string $label): void
{
    if(!$ok)throw new RuntimeException($label);
    echo "PASS ".$label.PHP_EOL;
}
function mediaRejects(callable $work,string $label): void
{
    try{$work();}catch(Throwable){mediaCheck(true,$label);return;}
    throw new RuntimeException('Expected rejection: '.$label);
}
$root=sys_get_temp_dir().'/kuyumcu-private-media-'.bin2hex(random_bytes(8));
mkdir($root,0700);
$source=$root.'/source.png';
$pdf=$root.'/certificate.pdf';
$large=$root.'/large.bin';
$link=$root.'/source-link.png';
$storeRoot=$root.'/private';
$publicRoot=$root.'/public';
mkdir($publicRoot,0700);
$originalDocumentRoot=$_SERVER['DOCUMENT_ROOT']??null;
$t1=random_bytes(16);$t2=random_bytes(16);
try{
    $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/ldcAAAAASUVORK5CYII=',true);
    if(!is_string($png)||file_put_contents($source,$png)===false)throw new RuntimeException('Could not create PNG fixture');
    file_put_contents($pdf,"%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    file_put_contents($large,str_repeat('x',PrivateMediaStore::MAX_BYTES+1));
    if(!symlink($source,$link))throw new RuntimeException('Could not create symlink fixture');

    $store=new PrivateMediaStore($storeRoot);
    $image=$store->put($source,$t1,'product_image','pending_review');
    $tenantPath=$storeRoot.DIRECTORY_SEPARATOR.bin2hex($t1);
    $imagePath=$tenantPath.DIRECTORY_SEPARATOR.$image['object_key'];
    mediaCheck(strlen($image['id'])===16&&strlen($image['sha256'])===32,'media identity and digest are binary fixed length');
    mediaCheck($image['asset_kind']==='product_image'&&$image['mime_type']==='image/png'&&$image['access_state']==='pending_review','image MIME and review state are explicit');
    mediaCheck((fileperms($storeRoot)&0777)===0700&&(fileperms($tenantPath)&0777)===0700&&(fileperms($imagePath)&0777)===0600,'private media directory and file permissions are restrictive');
    mediaCheck(hash_file('sha256',$imagePath)===bin2hex($image['sha256']),'stored object digest matches the returned metadata');
    mediaCheck($store->exists($t1,$image['object_key']),'tenant can resolve its own private media object');
    mediaCheck(!$store->exists($t2,$image['object_key'])&&!$store->delete($t2,$image['object_key']),'different tenant cannot resolve or delete another tenant object');
    mediaCheck($store->exists($t1,$image['object_key']),'foreign tenant delete leaves the original media intact');

    $certificate=$store->put($pdf,$t1,'certificate','private');
    $certificatePath=$tenantPath.DIRECTORY_SEPARATOR.$certificate['object_key'];
    mediaCheck($certificate['mime_type']==='application/pdf'&&$certificate['access_state']==='private','certificate is stored as a private PDF');
    mediaCheck((fileperms($certificatePath)&0777)===0600,'certificate document is owner-only');
    mediaCheck($store->delete($t1,$certificate['object_key'])&&!$store->exists($t1,$certificate['object_key']),'tenant can remove its own private temporary asset');

    mediaRejects(fn()=>$store->put($pdf,$t1,'product_image'),'PDF cannot be stored as a product image');
    mediaRejects(fn()=>$store->put($source,$t1,'certificate','pending_review'),'certificate cannot enter a review or public state');
    mediaRejects(fn()=>$store->put($link,$t1,'product_image'),'symlink media source is rejected');
    mediaRejects(fn()=>$store->put($large,$t1,'product_image'),'media source over 20 MiB is rejected before decoding');
    mediaRejects(fn()=>$store->put($source,'short-tenant-id','product_image'),'malformed tenant identity is rejected');
    $_SERVER['DOCUMENT_ROOT']=$publicRoot;
    mediaRejects(fn()=>new PrivateMediaStore($publicRoot.DIRECTORY_SEPARATOR.'media'),'private media root inside document root is rejected');
    if($originalDocumentRoot===null)unset($_SERVER['DOCUMENT_ROOT']);else $_SERVER['DOCUMENT_ROOT']=$originalDocumentRoot;

    mediaCheck(!$store->exists($t1,str_repeat('z',64)),'invalid object key is never resolved');
    echo "Private media storage fixture completed".PHP_EOL;
}finally{
    if($originalDocumentRoot===null)unset($_SERVER['DOCUMENT_ROOT']);else $_SERVER['DOCUMENT_ROOT']=$originalDocumentRoot;
    foreach([$source,$pdf,$large,$link] as $file)if(is_file($file)||is_link($file))@unlink($file);
    if(is_dir($storeRoot)){
        foreach(glob($storeRoot.'/*')?:[] as $tenantDir){
            if(is_dir($tenantDir)){
                foreach(glob($tenantDir.'/*')?:[] as $file)@unlink($file);
                @rmdir($tenantDir);
            }
        }
        @rmdir($storeRoot);
    }
    if(is_dir($publicRoot.DIRECTORY_SEPARATOR.'media'))@rmdir($publicRoot.DIRECTORY_SEPARATOR.'media');
    @rmdir($publicRoot);
    @rmdir($root);
}

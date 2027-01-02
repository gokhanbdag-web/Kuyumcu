<?php
declare(strict_types=1);

// Check the actual TLS responses, not just a second inventory of route names.
function checkK12Response(string $path,string $method,int $code,string $headers,array $data): void
{
    static $apis=[];
    $routePath=parse_url($path,PHP_URL_PATH);
    if(!is_string($routePath)||$routePath==='')$routePath=$path;
    // Query aliases are rejected except for the explicitly paginated product and variant list routes.
    if($path!==$routePath&&!in_array($routePath,['/api/v1/staff/products','/api/v1/public/variants'],true)){
        if($code!==404)throw new RuntimeException('Unexpected query-bearing route');
        return;
    }
    $buyerSupport=$routePath==='/api/v1/buyer/support/requests';
    $v1Api=in_array($routePath,['/api/v1/staff/products','/api/v1/staff/media','/api/v1/public/variants'],true);
    if ($buyerSupport||$v1Api) {
        $api=$apis['v1']??=json_decode(file_get_contents(dirname(__DIR__,2).'/contracts/openapi-v1.json'),true,64,JSON_THROW_ON_ERROR);
        $key=$buyerSupport?'/buyer/support/requests':substr($routePath,7);
    } else {
        $api=$apis['k12']??=json_decode(file_get_contents(dirname(__DIR__,2).'/contracts/k12.openapi.json'),true,64,JSON_THROW_ON_ERROR);
        $key=preg_replace('~^/api/v1/staff/stock/(?:[0-9a-f]{32}/){3}[0-9a-f]{32}$~D',
            '/api/v1/staff/stock/{tenant}/{branch}/{warehouse}/{bucket}',$routePath);
        $key=preg_replace('~^/api/v1/admin/support/tickets/[0-9a-f-]{36}/messages$~D',
            '/api/v1/admin/support/tickets/{id}/messages',$key);
    }
    $resolve=static function(array $item)use($api):array {
        if (!isset($item['$ref'])) return $item;
        $parts=explode('/',$item['$ref']);
        return $api['components'][$parts[2]][$parts[3]] ?? throw new RuntimeException('Missing contract reference');
    };
    $route=$api['paths'][$key]??null;
    if (!$route) {
        if ($code!==404) throw new RuntimeException('Unexpected route');
        return;
    }
    if ($code===405) $method=array_key_first($route);
    $response=$resolve($route[$method]['responses'][$code]??throw new RuntimeException("Undocumented $method response $code"));
    foreach ($response['headers']??[] as $name=>$definition) {
        $header=$resolve($definition);
        if (!preg_match('/^'.preg_quote($name,'/').':\s*([^\r\n]+)/mi',$headers,$m)) throw new RuntimeException("Missing $name");
        if ($name==='Allow' && $m[1]!==strtoupper($method)) throw new RuntimeException('Wrong method');
        if ($name==='Retry-After' && (!ctype_digit($m[1]) || (int)$m[1]<1 || (int)$m[1]>60)) throw new RuntimeException('Invalid retry');
    }
    if (!preg_match('/^cache-control: no-store\r?$/mi',$headers) ||
        !preg_match('~^content-type: application/json; charset=utf-8\r?$~mi',$headers)) throw new RuntimeException('Unsafe response headers');
    $schema=$resolve($response['content']['application/json']['schema']);
    if (array_diff($schema['required'],array_keys($data)) || array_diff_key($data,$schema['properties'])) {
        throw new RuntimeException('Response field mismatch '.$path.' '.$code.' actual='.implode(',',array_keys($data)).' required='.implode(',',$schema['required']).' allowed='.implode(',',array_keys($schema['properties'])));
    }
    foreach ($data as $field=>$value) {
        $def=$schema['properties'][$field];
        if ((isset($def['const']) && $value!==$def['const']) ||
            (isset($def['enum']) && !in_array($value,$def['enum'],true)) ||
            (($def['type']??null)==='string' && !is_string($value)) ||
            (isset($def['pattern']) && !preg_match('~'.$def['pattern'].'~D',$value))) {
            throw new RuntimeException("Invalid response field $field");
        }
    }
    if (!$v1Api && $code>=400 && isset($data['error']) && $data['error']!==$response['description']) throw new RuntimeException('Error contract mismatch');
}

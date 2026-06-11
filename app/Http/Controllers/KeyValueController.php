<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class KeyValueController extends Controller
{
    private $clusterNodes = [
        '8001' => 'http://127.0.0.1:8001/api',
        '8002' => 'http://127.0.0.1:8002/api',
        '8003' => 'http://127.0.0.1:8003/api',
    ];

   
    public function set(Request $request)
    {
        $key = $request->input('key');
        $value = $request->input('value');
        $incomingVersion = $request->input('version', 1); // النسخة القادمة
        $isReplication = $request->input('replicated', false);

        if (!$key || is_null($value)) {
            return response()->json(['status' => 'error', 'message' => 'Key and Value are required.'], 400);
        }

        $currentPort = $request->getPort();
        $localKeyData = "node_" . $currentPort . "_" . $key . "_data";
        $localKeyVersion = "node_" . $currentPort . "_" . $key . "_version";

       
        $currentLocalVersion = Cache::get($localKeyVersion, 0);

       
        if ($incomingVersion >= $currentLocalVersion) {
            
           
            if (!$isReplication) {
                $incomingVersion = $currentLocalVersion + 1;
            }

            
            Cache::forever($localKeyData, $value);
            Cache::forever($localKeyVersion, $incomingVersion);
            
            logger("[NODE {$currentPort}] Saved V{$incomingVersion} -> {$key}: {$value}");

            // النسخ المتطابق للبقية
            if (!$isReplication) {
                foreach ($this->clusterNodes as $port => $url) {
                    if ($port != $currentPort) {
                        try {
                            Http::timeout(2)->asJson()->post("{$url}/set", [
                                'key' => $key,
                                'value' => $value,
                                'version' => $incomingVersion, // نرسل رقم النسخة ليفحصها السيرفر الآخر
                                'replicated' => true 
                            ]);
                        } catch (\Exception $e) {
                            logger("[NODE {$currentPort}] Failed to replicate to Port {$port}");
                        }
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => "Key [{$key}] saved as Version {$incomingVersion} on Node {$currentPort}."
            ]);
        }

        // إذا كانت النسخة القادمة قديمة (Outdated Data)، ارفضها!
        return response()->json([
            'status' => 'ignored',
            'message' => "Request ignored. Local version (V{$currentLocalVersion}) is newer than incoming version (V{$incomingVersion})."
        ], 409);
    }

    
    public function get(Request $request, $key)
    {
        $currentPort = $request->getPort();
        $localKeyData = "node_" . $currentPort . "_" . $key . "_data";
        $localKeyVersion = "node_" . $currentPort . "_" . $key . "_version";

        if (!Cache::has($localKeyData)) {
            return response()->json([
                'status' => 'error',
                'message' => "Key [{$key}] not found on Node {$currentPort}."
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'node_port' => $currentPort,
            'key' => $key,
            'value' => Cache::get($localKeyData),
            'version' => Cache::get($localKeyVersion) // نعيد للمستخدم رقم النسخة الحالي
        ]);
    }

public function clusterStatus()
{
    $status = [];
    foreach (['8001', '8002', '8003'] as $port) {
        // جلب حالة كل سيرفر من الكاش
        $status[$port] = Cache::get("node_status_{$port}", 'UNKNOWN (Run health check first)');
    }

    return response()->json([
        'cluster_status' => $status,
        'monitored_by_node' => request()->getPort()
    ]);
}
}
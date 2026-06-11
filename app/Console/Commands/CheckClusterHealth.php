<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class CheckClusterHealth extends Command
{
   
    protected $signature = 'cluster:health';
    protected $description = 'Check the health of all nodes in the cluster via Heartbeats';

    private $clusterNodes = [
        '8001' => 'http://127.0.0.1:8001/api',
        '8002' => 'http://127.0.0.1:8002/api',
        '8003' => 'http://127.0.0.1:8003/api',
    ];

    public function handle()
    {
       
        $this->info("Starting Cluster Health Check...");

        foreach ($this->clusterNodes as $port => $url) {
            try {
               
               
                $response = Http::timeout(0.5)->get("{$url}/get/health_check");
                 
                Cache::forever("node_status_{$port}", 'ALIVE');
                $this->info("Node on Port {$port} is ALIVE.");
            } catch (\Exception $e) {
               
                Cache::forever("node_status_{$port}", 'DEAD');
                $this->error("Node on Port {$port} is DEAD!");
            }
        }
    }
}
<?php

namespace App\Http\Controllers;

use App\Services\WalletSoapService;
use Illuminate\Http\Request;
use Laminas\Soap\AutoDiscover;
use Laminas\Soap\Server;

class SoapController extends Controller
{
    public function wsdl()
    {
        $autodiscover = $this->configureAutoDiscover();
        
        header('Content-Type: application/xml');
        $autodiscover->handle();
        exit;
    }

    public function handle(Request $request)
    {
        // Generate WSDL locally to avoid HTTP loopback issues in Docker/Container environments
        $autodiscover = $this->configureAutoDiscover();
        
        // Save WSDL to a temporary file
        $wsdl = $autodiscover->generate();
        $wsdlFile = sys_get_temp_dir() . '/wallet.wsdl';
        $wsdl->dump($wsdlFile);

        // Initialize Server with the local WSDL file
        $server = new Server($wsdlFile, [
            'cache_wsdl' => WSDL_CACHE_NONE,
        ]);
        
        $server->setClass(WalletSoapService::class);
        
        // Handle the request
        $response = $server->handle();
        
        return response($response)->header('Content-Type', 'application/xml');
    }

    private function configureAutoDiscover(): AutoDiscover
    {
        $autodiscover = new AutoDiscover();
        $autodiscover->setClass(WalletSoapService::class);
        $autodiscover->setUri(route('soap.handle')); // The endpoint where the SOAP server listens
        $autodiscover->setServiceName('WalletService');

        return $autodiscover;
    }
}

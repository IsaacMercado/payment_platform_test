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
        $autodiscover = new AutoDiscover();
        $autodiscover->setClass(WalletSoapService::class);
        $autodiscover->setUri(route('soap.handle')); // The endpoint where the SOAP server listens
        $autodiscover->setServiceName('WalletService');
        
        header('Content-Type: application/xml');
        $autodiscover->handle();
        exit;
    }

    public function handle(Request $request)
    {
        // The URL of the WSDL
        $wsdl = route('soap.wsdl');

        $server = new Server($wsdl, [
            'cache_wsdl' => WSDL_CACHE_NONE,
        ]);
        
        $server->setClass(WalletSoapService::class);
        
        // Handle the request
        $response = $server->handle();
        
        return response($response)->header('Content-Type', 'application/xml');
    }
}

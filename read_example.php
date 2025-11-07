<?PHP

 declare(strict_types=1);

 require __DIR__ . '/src/Bacnet/I18n/Translator.php';
 require __DIR__ . '/src/Bacnet/Exception/BacnetException.php';
 require __DIR__ . '/src/Bacnet/Transport/UdpTransport.php';
 require __DIR__ . '/src/Bacnet/Encoder.php';
 require __DIR__ . '/src/Bacnet/Parser.php';
require __DIR__ . '/src/Bacnet/Client.php';

 $ip = '192.168.1.130';
 $aoInstance = 191; 
 $boInstance = 140; 
 $client = new Client();

 $analog = $client->readAnalogOutputPresentValue($ip, $aoInstance);
 $binary = $client->readBinaryPresentValue($ip, 4, $boInstance);

 echo $analog . "\n";
 echo ($binary ? 'TRUE' : 'FALSE');

?>

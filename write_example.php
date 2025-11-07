<?PHP

 declare(strict_types=1);

 require __DIR__ . '/src/Bacnet/I18n/Translator.php';
 require __DIR__ . '/src/Bacnet/Exception/BacnetException.php';
 require __DIR__ . '/src/Bacnet/Transport/UdpTransport.php';
 require __DIR__ . '/src/Bacnet/Encoder.php';
 require __DIR__ . '/src/Bacnet/Parser.php';
require __DIR__ . '/src/Bacnet/Client.php';

 $ip = '192.168.1.130';
 $objectInstance = 191;
 $priority = 12;

 $client = new Client();

 $client->writeAnalogOutputPresentValue($ip, $objectInstance, 50.0, $priority);

?>


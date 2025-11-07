<?PHP

declare(strict_types=1);

final class Client
{
 public const BACNET_IP_PORT = 47808;
 public const OBJECT_ANALOG_OUTPUT = 1;
 public const PROPERTY_PRESENT_VALUE = 85;

 private ?string $defaultIp = null;
 private int $defaultPort = self::BACNET_IP_PORT;
 private int $defaultTimeoutMs = 1500;
 private int $defaultNetworkPriority = 0;
 private UdpTransport $transport;

 public function __construct(?string $defaultIp = null, int $defaultPort = self::BACNET_IP_PORT, int $defaultTimeoutMs = 1500, int $defaultNetworkPriority = 0)
 {
  $this->defaultIp = $defaultIp;
  $this->defaultPort = $defaultPort;
  $this->defaultTimeoutMs = $defaultTimeoutMs;
  $this->defaultNetworkPriority = $defaultNetworkPriority & 0x03;
  $this->transport = new UdpTransport();
 }

 public function writeAnalogOutputPresentValue(string $ip, int $instance, float $value, int $priority = 12, int $port = self::BACNET_IP_PORT, ?int $invokeId = null): void
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildWritePropertyAPDUReal(self::OBJECT_ANALOG_OUTPUT, $instance, self::PROPERTY_PRESENT_VALUE, $value, $priority, $invoke);
  $npdu = Encoder::buildNPDU(true, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  $this->transport->send($ip, $port, $bvlc);
 }

 public function readAnalogOutputPresentValue(string $ip, int $instance, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): float
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildReadPropertyAPDU(self::OBJECT_ANALOG_OUTPUT, $instance, self::PROPERTY_PRESENT_VALUE, $invoke);
  $npdu = Encoder::buildNPDU(true, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  return Parser::parseReadPropertyAckReal($resp, $invoke);
 }

 public function writePropertyReal(string $ip, int $objectType, int $instance, int $propertyId, float $value, ?int $priority = null, bool $awaitAck = false, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): bool
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildWritePropertyAPDUReal($objectType, $instance, $propertyId, $value, $priority, $invoke);
  $npdu = Encoder::buildNPDU($awaitAck, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  if(!$awaitAck) {
   $this->transport->send($ip, $port, $bvlc);
   return true;
  }
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  Parser::parseSimpleAck($resp, $invoke, 0x0F);
  return true;
 }

 public function writePropertyBoolean(string $ip, int $objectType, int $instance, int $propertyId, bool $value, ?int $priority = null, bool $awaitAck = false, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): bool
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildWritePropertyAPDUBool($objectType, $instance, $propertyId, $value, $priority, $invoke);
  $npdu = Encoder::buildNPDU($awaitAck, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  if(!$awaitAck) {
   $this->transport->send($ip, $port, $bvlc);
   return true;
  }
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  Parser::parseSimpleAck($resp, $invoke, 0x0F);
  return true;
 }

 public function writeBinaryPresentValue(string $ip, int $objectType, int $instance, bool $active, ?int $priority = null, bool $awaitAck = false, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): bool
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $enum = $active ? 1 : 0;
  $apdu = Encoder::buildWritePropertyAPDUEnumerated($objectType, $instance, self::PROPERTY_PRESENT_VALUE, $enum, $priority, $invoke);
  $npdu = Encoder::buildNPDU($awaitAck, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  if(!$awaitAck) {
   $this->transport->send($ip, $port, $bvlc);
   return true;
  }
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  Parser::parseSimpleAck($resp, $invoke, 0x0F);
  return true;
 }

 public function readBinaryPresentValue(string $ip, int $objectType, int $instance, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): bool
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildReadPropertyAPDU($objectType, $instance, self::PROPERTY_PRESENT_VALUE, $invoke);
  $npdu = Encoder::buildNPDU(true, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  $val = Parser::parseReadPropertyAckEnumerated($resp, $invoke);
  return $val === 1;
 }

 public function readPropertyReal(string $ip, int $objectType, int $instance, int $propertyId, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): float
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildReadPropertyAPDU($objectType, $instance, $propertyId, $invoke);
  $npdu = Encoder::buildNPDU(true, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  return Parser::parseReadPropertyAckReal($resp, $invoke);
 }

 public function readPropertyBoolean(string $ip, int $objectType, int $instance, int $propertyId, int $port = self::BACNET_IP_PORT, int $timeoutMs = 1500, ?int $invokeId = null): bool
 {
  $invoke = $invokeId ?? random_int(1, 250);
  $apdu = Encoder::buildReadPropertyAPDU($objectType, $instance, $propertyId, $invoke);
  $npdu = Encoder::buildNPDU(true, $this->defaultNetworkPriority);
  $bvlc = Encoder::buildBVLC($npdu . $apdu);
  $resp = $this->transport->sendAndReceive($ip, $port, $bvlc, $timeoutMs);
  return Parser::parseReadPropertyAckBoolean($resp, $invoke);
 }
}



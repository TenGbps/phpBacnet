<?PHP

declare(strict_types=1);

final class UdpTransport
{
 public function send(string $ip, int $port, string $payload): void
 {
  $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
  if($sock === false) {
   throw new BacnetException(Translator::t('socket_create_failed'));
  }
  try {
   socket_set_option($sock, SOL_SOCKET, SO_REUSEADDR, 1);
   $sent = @socket_sendto($sock, $payload, strlen($payload), 0, $ip, $port);
   if($sent === false || $sent !== strlen($payload)) {
    throw new BacnetException(Translator::t('socket_send_failed'));
   }
  } finally {
   socket_close($sock);
  }
 }

 public function sendAndReceive(string $ip, int $port, string $payload, int $timeoutMs): string
 {
  $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
  if($sock === false) {
   throw new BacnetException(Translator::t('socket_create_failed'));
  }
  try {
   socket_set_option($sock, SOL_SOCKET, SO_REUSEADDR, 1);
   $sec = intdiv($timeoutMs, 1000);
   $usec = ($timeoutMs % 1000) * 1000;
   socket_set_option($sock, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $sec, 'usec' => $usec]);
   $sent = @socket_sendto($sock, $payload, strlen($payload), 0, $ip, $port);
   if($sent === false || $sent !== strlen($payload)) {
    throw new BacnetException(Translator::t('socket_send_failed'));
   }
   $buf = '';
   $from = '';
   $portOut = 0;
   $len = @socket_recvfrom($sock, $buf, 8192, 0, $from, $portOut);
   if($len === false || $len === 0) {
    throw new BacnetException(Translator::t('no_response_timeout'));
   }
   return substr($buf, 0, $len);
  } finally {
   socket_close($sock);
  }
 }
}



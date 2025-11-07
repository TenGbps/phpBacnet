<?PHP

declare(strict_types=1);

final class Translator
{
 private static ?array $fr = null;
 private static ?array $en = null;
 private static string $locale = 'fr';
 private static bool $initialized = false;

 private static function load(): void
 {
  if(self::$initialized) {
   return;
  }
  $base = dirname(__DIR__, 3) . '/lang';
  $fr = @include $base . '/fr.php';
  $en = @include $base . '/en.php';
  self::$fr = is_array($fr) ? $fr : [];
  self::$en = is_array($en) ? $en : [];
  $env = getenv('BACNET_LANG');
  if(is_string($env) && ($env === 'fr' || $env === 'en')) {
   self::$locale = $env;
  }
  self::$initialized = true;
 }

 private static function replace(string $text, array $params): string
 {
  foreach($params as $k => $v) {
   $text = str_replace('{' . $k . '}', (string)$v, $text);
  }
  return $text;
 }

 public static function setLocale(string $locale): void
 {
  if($locale !== 'fr' && $locale !== 'en') {
   return;
  }
  self::$locale = $locale;
 }

 public static function t(string $key, array $params = []): string
 {
  self::load();
  $fr = self::replace(self::$fr[$key] ?? $key, $params);
  $en = self::replace(self::$en[$key] ?? $key, $params);
  if(self::$locale === 'fr') {
   return $fr !== $key ? $fr : $en;
  }
  return $en !== $key ? $en : $fr;
 }
}



<?PHP

declare(strict_types=1);

final class Encoder
{
 public static function encodeObjectIdentifier(int $objectType, int $instance): string
 {
  $objectTypeMasked = $objectType & 0x03FF;
  $instanceMasked = $instance & 0x3FFFFF;
  $value = ($objectTypeMasked << 22) | $instanceMasked;
  return pack('N', $value);
 }

 public static function encodeTagHeader(int $tagNumber, bool $isContext, int $lengthCode): string
 {
  $header = (($tagNumber & 0x0F) << 4) | ($isContext ? 0x08 : 0x00) | ($lengthCode & 0x07);
  return pack('C', $header);
 }

 public static function encodeOpeningTag(int $tagNumber): string
 {
  return self::encodeTagHeader($tagNumber, true, 6);
 }

 public static function encodeClosingTag(int $tagNumber): string
 {
  return self::encodeTagHeader($tagNumber, true, 7);
 }

 public static function encodeContextUnsigned(int $tagNumber, int $value): string
 {
  if($value < 0) {
   throw new BacnetException(Translator::t('unsigned_value_negative'));
  }
  if($value <= 0xFF) {
   return self::encodeTagHeader($tagNumber, true, 1) . pack('C', $value);
  }
  if($value <= 0xFFFF) {
   return self::encodeTagHeader($tagNumber, true, 2) . pack('n', $value);
  }
  if($value <= 0xFFFFFFFF) {
   return self::encodeTagHeader($tagNumber, true, 4) . pack('N', $value);
  }
  throw new BacnetException(Translator::t('unsupported_unsigned_length'));
 }

 public static function encodeApplicationReal(float $value): string
 {
  return pack('C', 0x44) . pack('G', $value);
 }

 public static function encodeApplicationBoolean(bool $value): string
 {
  return pack('C', $value ? 0x11 : 0x10);
 }

 public static function encodeApplicationEnumerated(int $value): string
 {
  if($value < 0) {
   throw new BacnetException(Translator::t('unsigned_value_negative'));
  }
  if($value <= 0xFF) {
   return pack('C', 0x91) . pack('C', $value);
  }
  if($value <= 0xFFFF) {
   return pack('C', 0x92) . pack('n', $value);
  }
  if($value <= 0xFFFFFFFF) {
   return pack('C', 0x94) . pack('N', $value);
  }
  throw new BacnetException(Translator::t('unsupported_unsigned_length'));
 }

 public static function buildNPDU(bool $dataExpectingReply, int $networkPriority): string
 {
  $npdu = pack('C', 0x01);
  $control = 0x00;
  if($dataExpectingReply) {
   $control |= 0x04;
  }
  $control |= ($networkPriority & 0x03);
  $npdu .= pack('C', $control);
  return $npdu;
 }

 public static function buildBVLC(string $npdu): string
 {
  $bvlcType = 0x81;
  $bvlcFunction = 0x0A;
  $length = 4 + strlen($npdu);
  return pack('C', $bvlcType) . pack('C', $bvlcFunction) . pack('n', $length) . $npdu;
 }

 public static function buildWritePropertyAPDUReal(int $objectType, int $objectInstance, int $propertyId, float $realValue, ?int $priority, int $invokeId): string
 {
  $apdu = pack('C', 0x00) . pack('C', 0x04) . pack('C', $invokeId & 0xFF) . pack('C', 0x0F);
  $apdu .= self::encodeTagHeader(0, true, 4) . self::encodeObjectIdentifier($objectType, $objectInstance);
  if($propertyId <= 0xFF) {
   $apdu .= self::encodeTagHeader(1, true, 1) . pack('C', $propertyId);
  } else if($propertyId <= 0xFFFF) {
   $apdu .= self::encodeTagHeader(1, true, 2) . pack('n', $propertyId);
  } else {
   $apdu .= self::encodeTagHeader(1, true, 4) . pack('N', $propertyId);
  }
  $apdu .= self::encodeOpeningTag(3);
  $apdu .= self::encodeApplicationReal($realValue);
  $apdu .= self::encodeClosingTag(3);
  if($priority !== null) {
   if($priority < 1 || $priority > 16) {
    throw new BacnetException(Translator::t('priority_out_of_range'));
   }
   $apdu .= self::encodeContextUnsigned(4, $priority);
  }
  return $apdu;
 }

 public static function buildWritePropertyAPDUBool(int $objectType, int $objectInstance, int $propertyId, bool $boolValue, ?int $priority, int $invokeId): string
 {
  $apdu = pack('C', 0x00) . pack('C', 0x04) . pack('C', $invokeId & 0xFF) . pack('C', 0x0F);
  $apdu .= self::encodeTagHeader(0, true, 4) . self::encodeObjectIdentifier($objectType, $objectInstance);
  if($propertyId <= 0xFF) {
   $apdu .= self::encodeTagHeader(1, true, 1) . pack('C', $propertyId);
  } else if($propertyId <= 0xFFFF) {
   $apdu .= self::encodeTagHeader(1, true, 2) . pack('n', $propertyId);
  } else {
   $apdu .= self::encodeTagHeader(1, true, 4) . pack('N', $propertyId);
  }
  $apdu .= self::encodeOpeningTag(3);
  $apdu .= self::encodeApplicationBoolean($boolValue);
  $apdu .= self::encodeClosingTag(3);
  if($priority !== null) {
   if($priority < 1 || $priority > 16) {
    throw new BacnetException(Translator::t('priority_out_of_range'));
   }
   $apdu .= self::encodeContextUnsigned(4, $priority);
  }
  return $apdu;
 }

 public static function buildWritePropertyAPDUEnumerated(int $objectType, int $objectInstance, int $propertyId, int $enumValue, ?int $priority, int $invokeId): string
 {
  $apdu = pack('C', 0x00) . pack('C', 0x04) . pack('C', $invokeId & 0xFF) . pack('C', 0x0F);
  $apdu .= self::encodeTagHeader(0, true, 4) . self::encodeObjectIdentifier($objectType, $objectInstance);
  if($propertyId <= 0xFF) {
   $apdu .= self::encodeTagHeader(1, true, 1) . pack('C', $propertyId);
  } else if($propertyId <= 0xFFFF) {
   $apdu .= self::encodeTagHeader(1, true, 2) . pack('n', $propertyId);
  } else {
   $apdu .= self::encodeTagHeader(1, true, 4) . pack('N', $propertyId);
  }
  $apdu .= self::encodeOpeningTag(3);
  $apdu .= self::encodeApplicationEnumerated($enumValue);
  $apdu .= self::encodeClosingTag(3);
  if($priority !== null) {
   if($priority < 1 || $priority > 16) {
    throw new BacnetException(Translator::t('priority_out_of_range'));
   }
   $apdu .= self::encodeContextUnsigned(4, $priority);
  }
  return $apdu;
 }

 public static function buildReadPropertyAPDU(int $objectType, int $objectInstance, int $propertyId, int $invokeId): string
 {
  $apdu = pack('C', 0x00) . pack('C', 0x04) . pack('C', $invokeId & 0xFF) . pack('C', 0x0C);
  $apdu .= self::encodeTagHeader(0, true, 4) . self::encodeObjectIdentifier($objectType, $objectInstance);
  if($propertyId <= 0xFF) {
   $apdu .= self::encodeTagHeader(1, true, 1) . pack('C', $propertyId);
  } else if($propertyId <= 0xFFFF) {
   $apdu .= self::encodeTagHeader(1, true, 2) . pack('n', $propertyId);
  } else {
   $apdu .= self::encodeTagHeader(1, true, 4) . pack('N', $propertyId);
  }
  return $apdu;
 }
}



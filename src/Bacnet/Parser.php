<?PHP

declare(strict_types=1);

final class Parser
{
 public static function parseSimpleAck(string $resp, int $expectedInvokeId, int $expectedServiceChoice): void
 {
  if(strlen($resp) < 10) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  if(ord($resp[0]) !== 0x81) {
   throw new BacnetException(Translator::t('invalid_bvlc_type'));
  }
  $bvlcFunction = ord($resp[1]);
  if($bvlcFunction === 0x00) {
   if(strlen($resp) < 6) {
    throw new BacnetException(Translator::t('invalid_bvlc_length'));
   }
   $code = unpack('ncode', substr($resp, 4, 2))['code'];
   throw new BacnetException(Translator::t('bvlc_result_code', ['code' => $code]));
  }
  if($bvlcFunction !== 0x0A && $bvlcFunction !== 0x0B) {
   throw new BacnetException(Translator::t('invalid_bvlc_function'));
  }
  $offset = 4;
  if(ord($resp[$offset++]) !== 0x01) {
   throw new BacnetException(Translator::t('invalid_npdu_version'));
  }
  $control = ord($resp[$offset++]);
  if($control & 0x80) {
   throw new BacnetException(Translator::t('unexpected_network_layer_message'));
  }
  if($control & 0x20) {
   throw new BacnetException(Translator::t('routing_dnet_unsupported'));
  }
  if($control & 0x08) {
   throw new BacnetException(Translator::t('routing_snet_unsupported'));
  }
  if($offset + 3 > strlen($resp)) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  $apduType = ord($resp[$offset++]);
  if($apduType !== 0x20) {
   $hi = $apduType & 0xF0;
   if($hi === 0x40) {
    throw new BacnetException(Translator::t('error_apdu_received'));
   }
   if($hi === 0x60) {
    throw new BacnetException(Translator::t('reject_apdu_received'));
   }
   if($hi === 0x70) {
    throw new BacnetException(Translator::t('abort_apdu_received'));
   }
   throw new BacnetException(Translator::t('unexpected_apdu'));
  }
  $invokeId = ord($resp[$offset++]);
  if($invokeId !== ($expectedInvokeId & 0xFF)) {
   throw new BacnetException(Translator::t('unexpected_invoke_id'));
  }
  $svc = ord($resp[$offset++]);
  if($svc !== ($expectedServiceChoice & 0xFF)) {
   throw new BacnetException(Translator::t('unexpected_service_ack'));
  }
 }

 public static function parseReadPropertyAckReal(string $resp, int $expectedInvokeId): float
 {
  if(strlen($resp) < 10) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  if(ord($resp[0]) !== 0x81) {
   throw new BacnetException(Translator::t('invalid_bvlc_type'));
  }
  $offset = 4;
  if(ord($resp[$offset++]) !== 0x01) {
   throw new BacnetException(Translator::t('invalid_npdu_version'));
  }
  $control = ord($resp[$offset++]);
  if($control & 0x20) {
   throw new BacnetException(Translator::t('routing_dnet_unsupported'));
  }
  if($control & 0x08) {
   throw new BacnetException(Translator::t('routing_snet_unsupported'));
  }
  if($offset + 3 > strlen($resp)) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  $apduType = ord($resp[$offset++]);
  $invokeId = ord($resp[$offset++]);
  $serviceChoice = ord($resp[$offset++]);
  if(($apduType & 0xF0) !== 0x30) {
   $hi = $apduType & 0xF0;
   if($hi === 0x50) {
    throw new BacnetException(Translator::t('segmentack_not_supported'));
   }
   if($hi === 0x40) {
    throw new BacnetException(Translator::t('error_apdu_received'));
   }
   if($hi === 0x60) {
    throw new BacnetException(Translator::t('reject_apdu_received'));
   }
   if($hi === 0x70) {
    throw new BacnetException(Translator::t('abort_apdu_received'));
   }
   throw new BacnetException(Translator::t('unexpected_apdu'));
  }
  if($invokeId !== ($expectedInvokeId & 0xFF)) {
   throw new BacnetException(Translator::t('unexpected_invoke_id'));
  }
  if($serviceChoice !== 0x0C) {
   throw new BacnetException(Translator::t('unexpected_service_ack'));
  }
  $len = strlen($resp);
  $inValue = false;
  while($offset < $len) {
   $byte = ord($resp[$offset++]);
   $tagNumber = ($byte >> 4) & 0x0F;
   $isContext = ($byte & 0x08) !== 0;
   $l = $byte & 0x07;
   if($isContext && $l === 6) {
    if($tagNumber === 3) {
     $inValue = true;
     continue;
    }
    continue;
   }
   if($isContext && $l === 7) {
    if($tagNumber === 3 && $inValue) {
     break;
    }
    continue;
   }
   if(!$isContext && $inValue) {
    if($byte === 0x44) {
     if($offset + 4 > $len) {
      throw new BacnetException(Translator::t('invalid_real_length'));
     }
     $real = unpack('Gv', substr($resp, $offset, 4))['v'];
     return $real;
    } else {
     if($l === 5) {
      if($offset + 4 > $len) {
       throw new BacnetException(Translator::t('insufficient_data'));
      }
      $offset += 4;
     } else {
      if($offset + $l > $len) {
       throw new BacnetException(Translator::t('insufficient_data'));
      }
      $offset += $l;
     }
     continue;
    }
   } else {
    if($l === 5) {
     if($offset + 4 > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += 4;
    } else if($l <= 4) {
     if($offset + $l > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += $l;
    } else {
     continue;
    }
   }
  }
  throw new BacnetException(Translator::t('real_not_found'));
 }

 public static function parseReadPropertyAckBoolean(string $resp, int $expectedInvokeId): bool
 {
  if(strlen($resp) < 10) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  if(ord($resp[0]) !== 0x81) {
   throw new BacnetException(Translator::t('invalid_bvlc_type'));
  }
  $offset = 4;
  if(ord($resp[$offset++]) !== 0x01) {
   throw new BacnetException(Translator::t('invalid_npdu_version'));
  }
  $control = ord($resp[$offset++]);
  if($control & 0x20) {
   throw new BacnetException(Translator::t('routing_dnet_unsupported'));
  }
  if($control & 0x08) {
   throw new BacnetException(Translator::t('routing_snet_unsupported'));
  }
  if($offset + 3 > strlen($resp)) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  $apduType = ord($resp[$offset++]);
  $invokeId = ord($resp[$offset++]);
  $serviceChoice = ord($resp[$offset++]);
  if(($apduType & 0xF0) !== 0x30) {
   $hi = $apduType & 0xF0;
   if($hi === 0x40) {
    throw new BacnetException(Translator::t('error_apdu_received'));
   }
   if($hi === 0x60) {
    throw new BacnetException(Translator::t('reject_apdu_received'));
   }
   if($hi === 0x70) {
    throw new BacnetException(Translator::t('abort_apdu_received'));
   }
   throw new BacnetException(Translator::t('unexpected_apdu'));
  }
  if($invokeId !== ($expectedInvokeId & 0xFF)) {
   throw new BacnetException(Translator::t('unexpected_invoke_id'));
  }
  if($serviceChoice !== 0x0C) {
   throw new BacnetException(Translator::t('unexpected_service_ack'));
  }
  $len = strlen($resp);
  $inValue = false;
  while($offset < $len) {
   $byte = ord($resp[$offset++]);
   $tagNumber = ($byte >> 4) & 0x0F;
   $isContext = ($byte & 0x08) !== 0;
   $l = $byte & 0x07;
   if($isContext && $l === 6) {
    if($tagNumber === 3) {
     $inValue = true;
     continue;
    }
    continue;
   }
   if($isContext && $l === 7) {
    if($tagNumber === 3 && $inValue) {
     break;
    }
    continue;
   }
   if(!$isContext && $inValue) {
    if($byte === 0x10) {
     return false;
    }
    if($byte === 0x11) {
     return true;
    }
    if($l === 5) {
     if($offset + 4 > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += 4;
    } else {
     if($offset + $l > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += $l;
    }
    continue;
   } else {
    if($l === 5) {
     if($offset + 4 > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += 4;
    } else if($l <= 4) {
     if($offset + $l > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += $l;
    } else {
     continue;
    }
   }
  }
  throw new BacnetException(Translator::t('boolean_not_found'));
 }

 public static function parseReadPropertyAckEnumerated(string $resp, int $expectedInvokeId): int
 {
  if(strlen($resp) < 10) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  if(ord($resp[0]) !== 0x81) {
   throw new BacnetException(Translator::t('invalid_bvlc_type'));
  }
  $offset = 4;
  if(ord($resp[$offset++]) !== 0x01) {
   throw new BacnetException(Translator::t('invalid_npdu_version'));
  }
  $control = ord($resp[$offset++]);
  if($control & 0x20) {
   throw new BacnetException(Translator::t('routing_dnet_unsupported'));
  }
  if($control & 0x08) {
   throw new BacnetException(Translator::t('routing_snet_unsupported'));
  }
  if($offset + 3 > strlen($resp)) {
   throw new BacnetException(Translator::t('missing_apdu'));
  }
  $apduType = ord($resp[$offset++]);
  $invokeId = ord($resp[$offset++]);
  $serviceChoice = ord($resp[$offset++]);
  if(($apduType & 0xF0) !== 0x30) {
   throw new BacnetException(Translator::t('unexpected_apdu'));
  }
  if($invokeId !== ($expectedInvokeId & 0xFF)) {
   throw new BacnetException(Translator::t('unexpected_invoke_id'));
  }
  if($serviceChoice !== 0x0C) {
   throw new BacnetException(Translator::t('unexpected_service_ack'));
  }
  $len = strlen($resp);
  $inValue = false;
  while($offset < $len) {
   $byte = ord($resp[$offset++]);
   $tagNumber = ($byte >> 4) & 0x0F;
   $isContext = ($byte & 0x08) !== 0;
   $l = $byte & 0x07;
   if($isContext && $l === 6) {
    if($tagNumber === 3) {
     $inValue = true;
     continue;
    }
    continue;
   }
   if($isContext && $l === 7) {
    if($tagNumber === 3 && $inValue) {
     break;
    }
    continue;
   }
   if(!$isContext && $inValue) {
    if(($byte & 0xF8) === 0x90) {
     $lv = $byte & 0x07;
     if($lv === 1) {
      if($offset + 1 > $len) {
       throw new BacnetException(Translator::t('insufficient_data'));
      }
      return ord($resp[$offset]);
     }
     if($lv === 2) {
      if($offset + 2 > $len) {
       throw new BacnetException(Translator::t('insufficient_data'));
      }
      return unpack('nv', substr($resp, $offset, 2))['v'];
     }
     if($lv === 4) {
      if($offset + 4 > $len) {
       throw new BacnetException(Translator::t('insufficient_data'));
      }
      return unpack('Nv', substr($resp, $offset, 4))['v'];
     }
     throw new BacnetException(Translator::t('unsupported_unsigned_length'));
    }
    if($l === 5) {
     if($offset + 4 > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += 4;
    } else {
     if($offset + $l > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += $l;
    }
    continue;
   } else {
    if($l === 5) {
     if($offset + 4 > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += 4;
    } else if($l <= 4) {
     if($offset + $l > $len) {
      throw new BacnetException(Translator::t('insufficient_data'));
     }
     $offset += $l;
    } else {
     continue;
    }
   }
  }
  throw new BacnetException(Translator::t('boolean_not_found'));
 }
}



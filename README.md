# phpBacnet

## 🧠 Minimalist and Robust BACnet/IP Client for PHP 8  
**By TenGbps**

---

### 🚀 Overview

**phpBacnet** is a minimalist yet robust **BACnet/IP client** implemented in **pure PHP 8**, focusing on direct object access via **ReadProperty** and **WriteProperty** services.  

It provides a clean, high-level API for **REAL (float)** and **BOOLEAN (bool)** object types, featuring straightforward UDP transport, bilingual error handling, and full compliance with **BACnet/IP Annex J** “Original-Unicast-NPDU”.

---

### ⚙️ Key Features

- 📝 **Read/Write REAL** (float) and **BOOLEAN** (bool) object properties  
- 🔁 **Confirmed Services:** ReadProperty (12) and WriteProperty (15)  
- 📡 **Direct UDP** transport (“Original-Unicast-NPDU”, BVLC type 0x81, function 0x0A)  
- ⚠️ **Clear error handling** through `BacnetException`  
- 🌐 **Bilingual error messages (FR/EN)** via `Translator`  
- 💬 **Language selection** via environment variable or code  
- ✅ **SimpleACK / ComplexACK parsing** with invoke ID tracking  
- 🔒 **No external dependencies** — runs on stock PHP 8 with sockets  

---

### 🗂️ Directory Structure

```
src/
 ├── Bacnet/
 │   ├── Client.php                # High-level API
 │   ├── Encoder.php               # APDU/NPDU/BVLC encoding
 │   ├── Parser.php                # ACK parsing and value extraction
 │   ├── Transport/UdpTransport.php# UDP send/receive
 │   ├── Exception/BacnetException.php # Custom exception
 │   └── I18n/Translator.php       # i18n support
 ├── lang/
 │   ├── fr.php
 │   └── en.php
 ├── read_example.php
 └── write_example.php
```

---

### ⚡ Quick Installation

Requirements:
- PHP 8.0+  
- `sockets` extension enabled  

Clone the repository and run the included examples:

```bash
git clone https://github.com/tengbps/phpBacnet.git
cd phpBacnet
php read_example.php
```

---

### 🌍 Language Selection

- **Default:** French  
- **Environment variable:**

  ```bash
  BACNET_LANG=en php read_example.php
  ```

- **Programmatically:**

  ```php
  Translator::setLocale('en');
  ```

---

### 🧩 Client API

All methods throw `BacnetException` on network or protocol errors.

#### Write Analog Output

```php
writeAnalogOutputPresentValue(
    string $ip,
    int $instance,
    float $value,
    int $priority = 12,
    int $port = 47808,
    ?int $invokeId = null
): void
```

Writes a `REAL` to `analogOutput:<instance>.Present_Value` via WriteProperty.

#### Read Analog Output

```php
readAnalogOutputPresentValue(
    string $ip,
    int $instance,
    int $port = 47808,
    int $timeoutMs = 1500,
    ?int $invokeId = null
): float
```

Reads `Present_Value` (REAL) from `analogOutput:<instance>`.

#### Generic Read/Write Methods

```php
writePropertyReal(string $ip, int $objectType, int $instance, int $propertyId,
                  float $value, ?int $priority = null,
                  bool $awaitAck = false, int $port = 47808,
                  int $timeoutMs = 1500, ?int $invokeId = null): bool

writePropertyBoolean(string $ip, int $objectType, int $instance, int $propertyId,
                     bool $value, ?int $priority = null,
                     bool $awaitAck = false, int $port = 47808,
                     int $timeoutMs = 1500, ?int $invokeId = null): bool

readPropertyReal(string $ip, int $objectType, int $instance, int $propertyId,
                 int $port = 47808, int $timeoutMs = 1500,
                 ?int $invokeId = null): float

readPropertyBoolean(string $ip, int $objectType, int $instance, int $propertyId,
                    int $port = 47808, int $timeoutMs = 1500,
                    ?int $invokeId = null): bool
```

---

### 🔢 Useful Tables

**Object Types**
| Type | Name |
|------|------|
| 0 | Analog Input (AI) |
| 1 | Analog Output (AO) |
| 2 | Analog Value (AV) |
| 4 | Binary Output (BO) |
| 5 | Binary Value (BV) |

**Common Properties**
| ID | Name | Type |
|----|------|------|
| 85 | Present_Value | REAL / BOOLEAN |
| 81 | Out_Of_Service | BOOLEAN |

---

### 💡 Examples

**Write a REAL value (priority 12):**
```bash
php write_example.php 12.34
```

**Read a REAL value:**
```bash
php read_example.php
```

**Write a BOOLEAN TRUE with SimpleACK:**
```php
require 'src/Bacnet/Client.php';
$client = new Client();
$client->writePropertyBoolean('192.168.1.130', 4, 140, 85, true, 12, true);
```

**Read a BOOLEAN value:**
```php
$val = (new Client())->readPropertyBoolean('192.168.1.130', 4, 140, 85);
echo $val ? 'TRUE' : 'FALSE';
```

---

### ⚠️ Error Handling

All anomalies (network timeouts, malformed BVLC/NPDU/APDU, invalid service choice, invoke ID mismatch) throw `BacnetException`.  
Messages are bilingual (FR/EN), with automatic fallback.

---

### 🧠 Technical Details & Assumptions

- **BVLC:** Type 0x81, Function 0x0A (Original-Unicast-NPDU)  
- **NPDU:** Version 1, non-routed (no DNET/SNET/Hop Count)  
- **APDU:** Confirmed-Request, Max APDU=1024 (0x04)  
- **Supported Tags:** REAL (0x44 IEEE754), BOOLEAN (0x10/0x11)  
- **No segmentation**, **no broadcast**, **no BBMD/Foreign-Device**  
- Intended for **direct unicast** to local BACnet/IP devices  

---

### 🧭 Best Practices

- Use consistent **priorities** (1 = highest, 16 = lowest).  
  Typical operator/supervision priority: **8–12**.  
- Check **`Out_Of_Service`** before overriding outputs.  
- Works best in **non-routed (local)** BACnet/IP environments.  

---

### 👏 Credits

Developed by **TenGbps**  
Minimal, clear, and production-ready — designed for integrators, automation engineers, and BACnet enthusiasts who want a **pure-PHP client** without bulky dependencies.
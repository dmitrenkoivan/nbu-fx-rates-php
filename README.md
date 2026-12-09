# NBU Official Exchange Rates — PHP (5.0 – 8.4)

## English

A zero-dependency **PHP (5.0 through 8.4)** script to import and display the **latest (or historical) official UAH exchange rates** live from the **National Bank of Ukraine (`bank.gov.ua`)**, working in both **CLI** and **Web** modes without any local database.

### Requirements
- **PHP `5.0 – 8.4`**
- **Extensions:** `curl` (or `allow_url_fopen` enabled in `php.ini`), `json` (built-in on PHP 5.2–8.4) or `xml` (for PHP 5.0–5.1 fallback).
- **Ubuntu / Kubuntu install:**
  ```bash
  sudo apt update && sudo apt install -y php-cli php-curl php-xml
  ```

### PHP 5.0 – 8.4 Compatibility Notes
- Uses classic `array(...)` syntax (no PHP 5.4+ `[...]`), no PHP 7.0+ type hints/null-coalescing (`??`), and no PHP 8.2+ deprecated `${var}` interpolation or dynamic object properties.
- Automatically uses `?json` + `json_decode()` on **PHP 5.2 – 8.4**, and falls back to NBU's XML endpoint + `xml_parser_create()` on **PHP 5.0 – 5.1**.
- Supports both `cURL` and `file_get_contents` (`allow_url_fopen`).

### Quickstart
```bash
# CLI: major currencies (USD, EUR, PLN, GBP, CHF)
php nbu_rates.php

# CLI: specific currencies, all currencies, or historical date
php nbu_rates.php USD EUR PLN
php nbu_rates.php --all
php nbu_rates.php --date=20261209 --json

# Web: open in browser via PHP built-in server (or Apache/Nginx)
php -S localhost:8000 nbu_rates.php
# Then visit http://localhost:8000/?all=1 or http://localhost:8000/?cc=USD,EUR
```

---

## Українською

Скрипт на **PHP (сумісний з версіями від 5.0 до 8.4)** без зовнішніх бібліотек для імпорту та відображення **поточного (останнього) або історичного офіційного курсу гривні** з API **Національного банку України (`bank.gov.ua`)** у режимі **CLI** та **Веб** без локальної бази даних.

### Вимоги
- **PHP `5.0 – 8.4`**
- **Розширення:** `curl` (або увімкнений `allow_url_fopen` у `php.ini`), `json` (вбудований у PHP 5.2–8.4) або `xml` (резерв для PHP 5.0–5.1).
- **Встановлення на Ubuntu / Kubuntu:**
  ```bash
  sudo apt update && sudo apt install -y php-cli php-curl php-xml
  ```

### Примітки щодо сумісності з PHP 5.0 – 8.4
- Використовує класичний синтаксис `array(...)` (без `[...]` із PHP 5.4+), без типізації та `??` із PHP 7.0+, і без застарілих конструкцій PHP 8.2+.
- На **PHP 5.2 – 8.4** використовує `?json` + `json_decode()`, а на **PHP 5.0 – 5.1** автоматично переходить на XML-ендпоінт НБУ + `xml_parser_create()`.
- Підтримує як `cURL`, так і `file_get_contents`.

### Швидкий старт
```bash
# CLI: основні валюти (USD, EUR, PLN, GBP, CHF)
php nbu_rates.php

# CLI: вибіркові валюти, усі валюти або конкретна дата
php nbu_rates.php USD EUR PLN
php nbu_rates.php --all
php nbu_rates.php --date=20261209 --json
```

---

## Common NBU Currency Codes / Основні коди валют НБУ (ISO 4217)

| Code (`cc`) | Numeric (`r030`) | Currency (EN) | Валюта (UA) |
|---|---|---|---|
| `USD` | `840` | US Dollar | Долар США |
| `EUR` | `978` | Euro | Євро |
| `PLN` | `985` | Polish Zloty | Злотий |
| `GBP` | `826` | British Pound Sterling | Фунт стерлінгів |
| `CHF` | `756` | Swiss Franc | Швейцарський франк |
| `CAD` | `124` | Canadian Dollar | Канадський долар |
| `CZK` | `203` | Czech Koruna | Чеська крона |
| `HUF` | `348` | Hungarian Forint | Форинт |
| `RON` | `946` | Romanian Leu | Румунський лей |
| `MDL` | `498` | Moldovan Leu | Молдовський лей |
| `SEK` | `752` | Swedish Krona | Шведська крона |
| `NOK` | `578` | Norwegian Krone | Норвезька крона |
| `DKK` | `208` | Danish Krone | Данська крона |
| `JPY` | `392` | Japanese Yen | Єна |
| `CNY` | `156` | Chinese Yuan | Юань Женьміньбі |
| `TRY` | `949` | Turkish Lira | Турецька ліра |
| `AUD` | `036` | Australian Dollar | Австралійський долар |
| `XAU` | `959` | Gold (1 troy oz) | Золото |
| `XDR` | `960` | Special Drawing Rights (IMF) | СПЗ (МВФ) |

## License & Legal Notice / Ліцензія та правова інформація

- **Code License:** [MIT License](./LICENSE).
- **Data Source:** Live official exchange rates from [National Bank of Ukraine Open Data](https://bank.gov.ua/en/about/open-data) (`bank.gov.ua`).

## Related Projects

- [nbu-fx-rates](https://github.com/dmitrenkoivan/nbu-fx-rates) — Python CLI & CSV/JSON exporter for NBU official exchange rates
- [nbu-fx-rates-web](https://github.com/dmitrenkoivan/nbu-fx-rates-web) — Light HTML + JavaScript live viewer ([live demo](https://dmitrenkoivan.github.io/nbu-fx-rates-web/))
- [ua-bank-lookup](https://github.com/dmitrenkoivan/ua-bank-lookup) — Live Ukrainian bank lookup via NBU (`bank.gov.ua`)
- [iban-bank-lookup](https://github.com/dmitrenkoivan/iban-bank-lookup) — Multi-country live IBAN bank lookup (OpenIBAN + NBU)

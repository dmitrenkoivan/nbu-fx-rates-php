<?php
/**
 * EN: Import and display the latest official UAH exchange rates from NBU (bank.gov.ua).
 *     Compatible with PHP 5.0 through PHP 8.4 (CLI and Web).
 * UA: Імпорт та відображення поточного офіційного курсу гривні з API НБУ (bank.gov.ua).
 *     Сумісний з PHP від 5.0 до 8.4 (CLI та веб-режим).
 */

define('NBU_EXCHANGE_BASE', 'https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange');

function nbu_default_currencies()
{
    return array('USD', 'EUR', 'PLN', 'GBP', 'CHF');
}

function nbu_http_get($url, $timeout)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int)$timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, 'nbu-fx-rates-php/0.1');
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            throw new Exception('HTTP request failed: ' . ($err ? $err : 'status ' . $code));
        }
        return $body;
    }

    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'timeout' => (int)$timeout,
            'header' => "User-Agent: nbu-fx-rates-php/0.1\r\n"
        )
    ));
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        throw new Exception('HTTP request failed via file_get_contents');
    }
    return $body;
}

function nbu_parse_xml_rates($xmlBody)
{
    // Fallback for PHP 5.0 - 5.1 where json_decode() is not available.
    $parser = xml_parser_create('UTF-8');
    xml_parser_set_option($parser, XML_OPTION_CASE_FOLDING, 0);
    xml_parser_set_option($parser, XML_OPTION_SKIP_WHITE, 1);
    $vals = array();
    $index = array();
    xml_parse_into_struct($parser, $xmlBody, $vals, $index);
    xml_parser_free($parser);

    $rates = array();
    $current = null;
    foreach ($vals as $node) {
        $tag = isset($node['tag']) ? $node['tag'] : '';
        $type = isset($node['type']) ? $node['type'] : '';
        if ($tag === 'currency' && $type === 'open') {
            $current = array();
        } elseif ($tag === 'currency' && $type === 'close') {
            if ($current !== null) {
                $rates[] = $current;
            }
            $current = null;
        } elseif ($current !== null && $type === 'complete') {
            $val = isset($node['value']) ? $node['value'] : '';
            if ($tag === 'rate') {
                $current[$tag] = (float)$val;
            } elseif ($tag === 'r030') {
                $current[$tag] = (int)$val;
            } else {
                $current[$tag] = $val;
            }
        }
    }
    return $rates;
}

function nbu_fetch_rates($dateYyyymmdd, $timeout)
{
    $useJson = function_exists('json_decode');
    $params = array();
    if ($dateYyyymmdd !== '') {
        $params[] = 'date=' . rawurlencode($dateYyyymmdd);
    }
    if ($useJson) {
        $params[] = 'json';
    }
    $url = NBU_EXCHANGE_BASE . (count($params) > 0 ? '?' . implode('&', $params) : '');
    $body = nbu_http_get($url, $timeout);

    if ($useJson) {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new Exception('Invalid JSON returned by NBU API');
        }
        return $data;
    }
    return nbu_parse_xml_rates($body);
}

function nbu_filter_rates($rates, $codes)
{
    if (count($codes) === 0) {
        return $rates;
    }
    $wanted = array();
    foreach ($codes as $c) {
        $clean = strtoupper(trim($c));
        if ($clean !== '') {
            $wanted[$clean] = true;
        }
    }
    $out = array();
    foreach ($rates as $row) {
        $cc = isset($row['cc']) ? strtoupper($row['cc']) : '';
        if (isset($wanted[$cc])) {
            $out[] = $row;
        }
    }
    return $out;
}

function nbu_esc($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function nbu_run_cli($argv)
{
    $args = array_slice($argv, 1);
    $showAll = false;
    $asJson = false;
    $date = '';
    $codes = array();

    foreach ($args as $arg) {
        if ($arg === '--all') {
            $showAll = true;
        } elseif ($arg === '--json') {
            $asJson = true;
        } elseif (preg_match('/^--date=(\d{8})$/', $arg, $m)) {
            $date = $m[1];
        } else {
            $codes[] = $arg;
        }
    }

    try {
        $all = nbu_fetch_rates($date, 15);
        $rates = $showAll ? $all : nbu_filter_rates($all, count($codes) > 0 ? $codes : nbu_default_currencies());
    } catch (Exception $e) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        return 1;
    }

    if ($asJson && function_exists('json_encode')) {
        echo json_encode($rates) . "\n";
        return 0;
    }

    if (count($rates) === 0) {
        echo "No matching NBU exchange rates found.\n";
        return 1;
    }

    $exDate = isset($rates[0]['exchangedate']) ? $rates[0]['exchangedate'] : '-';
    echo "NBU Official Exchange Rates (Date: " . $exDate . ")\n";
    foreach ($rates as $r) {
        $cc = isset($r['cc']) ? $r['cc'] : '';
        $r030 = isset($r['r030']) ? $r['r030'] : '';
        $rate = isset($r['rate']) ? (float)$r['rate'] : 0.0;
        $txt = isset($r['txt']) ? $r['txt'] : '';
        echo sprintf("  %-4s (%-3s) | %9.4f UAH | %s\n", $cc, $r030, $rate, $txt);
    }
    return 0;
}

function nbu_run_web()
{
    $showAll = isset($_GET['all']) && $_GET['all'] === '1';
    $date = isset($_GET['date']) && preg_match('/^\d{8}$/', $_GET['date']) ? $_GET['date'] : '';
    $ccParam = isset($_GET['cc']) ? trim($_GET['cc']) : '';
    $codes = $ccParam !== '' ? explode(',', $ccParam) : nbu_default_currencies();

    $error = '';
    $rates = array();
    try {
        $all = nbu_fetch_rates($date, 15);
        $rates = $showAll ? $all : nbu_filter_rates($all, $codes);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    if (isset($_GET['format']) && $_GET['format'] === 'json' && function_exists('json_encode')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($error !== '' ? array('error' => $error) : $rates);
        return;
    }

    header('Content-Type: text/html; charset=utf-8');
    $exDate = (count($rates) > 0 && isset($rates[0]['exchangedate'])) ? $rates[0]['exchangedate'] : '-';
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>NBU Exchange Rates (PHP)</title></head><body>\n";
    echo "<h2>NBU Official Exchange Rates / Офіційний курс НБУ (bank.gov.ua)</h2>\n";
    if ($error !== '') {
        echo '<p style="color:red">Error / Помилка: ' . nbu_esc($error) . "</p></body></html>";
        return;
    }
    echo '<p>Date / Дата: <b>' . nbu_esc($exDate) . '</b> | <a href="?all=0">Major / Основні</a> | <a href="?all=1">All / Усі</a></p>' . "\n";
    echo "<table border=\"1\" cellpadding=\"6\" cellspacing=\"0\"><tr><th>Code</th><th>R030</th><th>Currency / Валюта</th><th>Rate (UAH)</th></tr>\n";
    foreach ($rates as $r) {
        echo '<tr><td><b>' . nbu_esc($r['cc']) . '</b></td><td>' . nbu_esc($r['r030']) . '</td><td>' . nbu_esc($r['txt']) . '</td><td align="right">' . number_format((float)$r['rate'], 4, '.', '') . "</td></tr>\n";
    }
    echo "</table></body></html>\n";
}

if (php_sapi_name() === 'cli') {
    exit(nbu_run_cli(isset($argv) ? $argv : array('nbu_rates.php')));
} else {
    nbu_run_web();
}

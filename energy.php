<?php
header('Content-Type: application/json');

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

const SESSION_PREFIX = 'JSESSIONID=';
const EM_PASSWORD = '1234567';

// Authentificate and returns all session cookies.
function authenticate($password) {
  $url = 'http://energiemanager.home/rs/login?login';
  $data = json_encode([$password]);
  
  $options = [
      'http' => [
          'header' => "Content-Type: application/json\r\n",
          'method' => 'POST',
          'content' => $data
      ]
  ];
  
  $context = stream_context_create($options);
  $response = file_get_contents($url, false, $context);
  
  if ($response === FALSE) {
      throw new Exception('Authentication request failed');
  }
  
  // Parse response headers to extract session cookie
  $sessions = [];
  foreach ($http_response_header as $header) {
    if (stripos($header, 'set-cookie:') === 0) {
      $cookie_value = trim(substr($header, 11)); // Remove 'set-cookie: '
      if (strpos($cookie_value, SESSION_PREFIX) === 0) {
        $session = substr($cookie_value, strlen(SESSION_PREFIX));
        $semicolon_pos = strpos($session, ';');
        if ($semicolon_pos !== false) {
          $session = substr($session, 0, $semicolon_pos);
        }
        $sessions[] = $session;
      }
    }
  }
  return $sessions;
}

// Retrieve the raw energy json. 
function getEnergy($session_id, $start_time, $end_time) {
  $url = 'http://energiemanager.home/rs/transparency?getEnergy';
  $params = [intval($start_time), intval($end_time)];
  $data = json_encode($params);
  
  $options = [
    'http' => [
      'header' => "Content-Type: application/json\r\n" .
                 "Cookie: " . SESSION_PREFIX . $session_id . "\r\n",
      'method' => 'POST',
      'content' => $data
    ]
  ];
  
  $context = stream_context_create($options);
  $response = file_get_contents($url, false, $context);
  
  if ($response === FALSE) {
    throw new Exception('Energy request failed');
  }
  
  $json_response = json_decode($response, true);
  return $json_response['result'];
}

// Take the raw energy JSON and transform into something home-assistant
// can consume.
function transformEnergyData($energyData) {
  // Input is already the energy array content
  if (!is_array($energyData)) {
    throw new Exception('Input must be an array');
  }
  
  // Create the transformed structure
  $transformed = [
    'since' => $energyData['since'],
    'until' => $energyData['until'],
    'own_consum' => $energyData['own_consum'],
    'autarky' => $energyData['autarky'],
    'total_consumption' => null,
    'energy_in' => null,
    'energy_out' => null,
    'production' => null
  ];
  
  // Map the chart data based on type
  foreach ($energyData['chart'] as $item) {
    switch ($item['type']) {
      case 0:
        $transformed['total_consumption'] = $item['energy'];
        break;
      case 1:
        $transformed['energy_in'] = $item['energy'];
        break;
      case 2:
        $transformed['energy_out'] = $item['energy'];
        break;
      case 3:
        $transformed['production'] = $item['energy'];
        break;
    }
  }
  return $transformed;
}

// Get the timestamp of the previous 4AM moment before the input
// timestamp.
function getPrevious4AM($timestamp) {
  // Create DateTime object from timestamp
  $date = new DateTime();
  $date->setTimestamp($timestamp);
  
  // Set time to 4:00 AM on the same date
  $date->setTime(4, 0, 0);
  
  // If 4:00 AM on this date is after the input timestamp,
  // go back one day to get the previous 4:00 AM
  if ($date->getTimestamp() > $timestamp) {
    $date->modify('-1 day');
  }
  
  return $date->getTimestamp();
}


function main() {
  try {
    $sessions = authenticate(EM_PASSWORD);
    
    if (empty($sessions)) {
      throw new Exception('No session found');
    }        
    $now = time();
    
    $energy = getEnergy($sessions[1], getPrevious4AM($now), $now);
    
    echo json_encode([
      'status' => 'success',
      'timestamp' => $now,
      'energy' => transformEnergyData($energy),
    ]);
      
  } catch (Exception $e) {
    http_response_code(200);
    $debug_info[] = 'ERROR: ' . $e->getMessage();
    
    // Include debug trace and error details
    echo json_encode([
      'status' => 'error',
      'message' => $e->getMessage(),
      'trace' => $e->getTraceAsString()
    ]);
  }
}

// Execute the main function
main();
?>
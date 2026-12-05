<?php

// URL for the API
$url = "https://api.bnm.gov.my/public/exchange-rate/";

// Set headers
$options = [
    "http" => [
        "header" => "Accept: application/vnd.BNM.API.v1+json"
    ]
];

$context = stream_context_create($options);

// Send the request to the API
$response = file_get_contents($url, false, $context);

// Parse the response JSON
$payload = json_decode($response, true);

// Loop through the data list to find the USD currency
$buying_rate = null;
foreach ($payload['data'] as $item) {
    if ($item['currency_code'] === 'USD') {
        $buying_rate = $item['rate']['buying_rate'];
        break;
    }
}

// Display the buying rate
if ($buying_rate !== null) {
    echo "USD Buying Rate: " . $buying_rate;
} else {
    echo "USD rate not found!";
}

// Handle potential "N/A" values when formatting.
$formattedConvertedAmount = ($buying_rate !== "N/A" && $buying_rate !== "Error") ? number_format($buying_rate, 2) : $buying_rate;

?>

<?php
// // Define the API endpoint
// $apiUrl = 'https://api.exchangerate-api.com/v4/latest/USD';

// // Fetch exchange rate data
// $response = @file_get_contents($apiUrl); // Suppress warnings

// // Check if the response is valid
// if ($response !== false) {
//     $data = json_decode($response, true);

//     // Extract the MYR exchange rate
//     if (isset($data['rates']['MYR'])) {
//         $exchangeRate = $data['rates']['MYR'];
//         $amountInUSD = 130;
//         $convertedAmount = $amountInUSD * $exchangeRate;
//     } else {
//         $exchangeRate = "N/A";
//         $convertedAmount = "N/A";
//     }
// } else {
//     $exchangeRate = "Error fetching data";
//     $convertedAmount = "Error";
// }

// // Handle potential "N/A" values when formatting.
// $formattedConvertedAmount = ($convertedAmount !== "N/A" && $convertedAmount !== "Error") ? number_format($convertedAmount, 2) : $convertedAmount;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>USD to MYR Exchange Rate</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f7fa;
            color: #333;
        }
        .exchange-rate {
            margin-top: 20px;
            font-size: 24px;
            color: #3498db;
        }
    </style>
</head>
<body>
    <h1>Current USD to MYR Exchange Rate</h1>
    <div class="exchange-rate">
        1 USD = <?= htmlspecialchars($exchangeRate) ?> MYR
    </div>
    <h2>Conversion for 130 USD</h2>
    <div class="exchange-rate">
        130 USD = <?= htmlspecialchars($formattedConvertedAmount)*130 ?> MYR
    </div>
</body>
</html>
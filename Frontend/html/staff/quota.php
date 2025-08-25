<?php
$api_key = "7885e602904c28bbaae1026e060cc63b907ace34LpflXTRueodmzCF4jz662oZbH"; // Replace with your actual Textbelt API key
$phone_number = "7326046682"; // Replace with recipient's phone number
$message = "Hello, this is a test message from Textbelt!";

$url = "https://textbelt.com/text";
$data = array(
    "phone" => $phone_number,
    "message" => $message,
    "key" => $api_key
);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

echo $response;
?>


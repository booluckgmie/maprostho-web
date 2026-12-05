<?php
//billplz.php
class Billplz {
    private $api_key;
    private $base_url = "https://www.billplz.com/api/v3/";

    public function __construct($api_key) {
        $this->api_key = $api_key;
    }

    public function createBill($data) {
        return $this->request("bills", $data);
    }

    private function request($endpoint, $data) {
        $url = $this->base_url . $endpoint;
        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $this->api_key . ":");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HEADER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Add this line for SSL (for development, consider true in production)
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); // Add this line for SSL (for development, consider true in production)

        $response = curl_exec($ch);

        // Check for cURL errors
        if(curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return [['error' => 'cURL Error: ' . $error], []];
        }

        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $header = substr($response, 0, $header_size);
        $body = substr($response, $header_size);

        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return [
            ['status_code' => $status_code],
            json_decode($body, true)
        ];
    }

    public function toArray($response) {
        // Response is already in the correct format [header, body]
        return $response;
    }
}
?>
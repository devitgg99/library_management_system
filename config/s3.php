<?php
// AWS S3 Configuration
// Fill in your AWS S3 details here to enable S3 uploading.
// If left empty, the application will automatically fall back to local folder upload.
define('S3_KEY', '');      // Your AWS Access Key ID
define('S3_SECRET', '');   // Your AWS Secret Access Key
define('S3_REGION', 'us-east-1');   // e.g. 'us-east-1', 'ap-southeast-1'
define('S3_BUCKET', '');   // Your S3 Bucket Name

class S3Uploader {
    private $key;
    private $secret;
    private $region;
    private $bucket;

    public function __construct() {
        $this->key = defined('S3_KEY') ? S3_KEY : '';
        $this->secret = defined('S3_SECRET') ? S3_SECRET : '';
        $this->region = defined('S3_REGION') ? S3_REGION : '';
        $this->bucket = defined('S3_BUCKET') ? S3_BUCKET : '';
    }

    /**
     * Check if all S3 configurations are provided.
     */
    public function isConfigured() {
        return !empty($this->key) && !empty($this->secret) && !empty($this->region) && !empty($this->bucket);
    }

    /**
     * Upload a file to S3.
     * 
     * @param string $filePath Local path of the file (e.g. $_FILES['book_image']['tmp_name'])
     * @param string $destinationPath Target filename in the S3 bucket (e.g. 'covers/mybook.jpg')
     * @param string $mimeType File MIME type
     * @return array Array with success, url (if success), and error (if failed)
     */
    public function upload($filePath, $destinationPath, $mimeType = 'application/octet-stream') {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'S3 credentials or bucket not configured.'
            ];
        }

        $fileData = @file_get_contents($filePath);
        if ($fileData === false) {
            return [
                'success' => false,
                'error' => 'Failed to read local temporary file.'
            ];
        }

        $host = "{$this->bucket}.s3.{$this->region}.amazonaws.com";
        $endpoint = "https://{$host}/{$destinationPath}";
        
        $amzDate = gmdate('Ymd\THis\Z');
        $date = gmdate('Ymd');
        
        $headers = [
            'Host' => $host,
            'Content-Type' => $mimeType,
            'x-amz-content-sha256' => hash('sha256', $fileData),
            'x-amz-date' => $amzDate,
            'x-amz-acl' => 'public-read'
        ];

        // Sort headers alphabetically
        ksort($headers);
        
        $canonicalHeaders = "";
        $signedHeaders = "";
        foreach ($headers as $k => $v) {
            $canonicalHeaders .= strtolower($k) . ":" . trim($v) . "\n";
            $signedHeaders .= strtolower($k) . ";";
        }
        $signedHeaders = rtrim($signedHeaders, ';');
        
        // S3 uses URL encoded path
        $urlEncodedPath = '/' . implode('/', array_map('rawurlencode', explode('/', $destinationPath)));
        
        $canonicalRequest = "PUT\n" . $urlEncodedPath . "\n\n" . $canonicalHeaders . "\n" . $signedHeaders . "\n" . hash('sha256', $fileData);
        
        $credentialScope = "{$date}/{$this->region}/s3/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);
        
        // Signature calculation
        $kDate = hash_hmac('sha256', $date, "AWS4" . $this->secret, true);
        $kRegion = hash_hmac('sha256', $this->region, $kDate, true);
        $kService = hash_hmac('sha256', "s3", $kRegion, true);
        $kSigning = hash_hmac('sha256', "aws4_request", $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);
        
        $authorization = "AWS4-HMAC-SHA256 Credential={$this->key}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";
        
        $curlHeaders = [];
        foreach ($headers as $k => $v) {
            $curlHeaders[] = "{$k}: {$v}";
        }
        $curlHeaders[] = "Authorization: {$authorization}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $endpoint);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fileData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        // 200 OK is success for S3 PUT
        if ($httpCode === 200) {
            return [
                'success' => true,
                'url' => $endpoint
            ];
        }
        
        return [
            'success' => false,
            'error' => "S3 Upload failed with HTTP Code {$httpCode}. Response: " . substr($response, 0, 500)
        ];
    }
}

/**
 * Helper function to handle image uploads.
 * If S3 is configured, uploads to S3. Otherwise, saves locally.
 * 
 * @param array $file The $_FILES['input_name'] array
 * @return array [success => bool, url => string, error => string]
 */
function handle_image_upload($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'No file uploaded or upload error occurred.'];
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.'];
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFilename = 'book_' . uniqid() . '.' . $extension;

    $s3 = new S3Uploader();
    if ($s3->isConfigured()) {
        // Upload to S3
        $s3Path = 'book-covers/' . $newFilename;
        $result = $s3->upload($file['tmp_name'], $s3Path, $file['type']);
        if ($result['success']) {
            return [
                'success' => true,
                'url' => $result['url'],
                'storage' => 'S3'
            ];
        } else {
            // S3 failed, log it and let it fall back to local upload
            error_log("S3 Upload Failed: " . $result['error']);
        }
    }

    // Fallback/Default: Local Upload
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $destination = $uploadDir . $newFilename;
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Return local relative path (from root directory)
        return [
            'success' => true,
            'url' => 'uploads/' . $newFilename,
            'storage' => 'Local'
        ];
    }

    return ['success' => false, 'error' => 'Failed to save file to local directory.'];
}
?>

<?php
require __DIR__ . '/vendor/autoload.php'; // Ensure Google Client Library is loaded

use Google\Client;
use Google\Service\Drive;

// Google API credentials
$CLIENT_ID = 'client_id';
$CLIENT_SECRET = 'secret';
$REFRESH_TOKEN = 'ref_token';
$REDIRECT_URI = 'https://developers.google.com/oauthplayground';

// ID of the shared drive where the folder will be created
// Select the Shared Drive an the last part is the ID
// https://drive.google.com/drive/u/5/folders/0AJGlnvVie7raUk9PVA
$sharedDriveId = '0AJGlnvVie7raUk9PVA'; // Replace with the actual shared drive ID


// Initialize the Google Client
$client = new Client();
$client->setClientId($CLIENT_ID);
$client->setClientSecret($CLIENT_SECRET);
$client->setRedirectUri($REDIRECT_URI);
$client->refreshToken($REFRESH_TOKEN);

// Create the Drive service
$driveService = new Google\Service\Drive($client);

// Validate inputs
if (!isset($_POST['domain'])) {
//     respondWithJson(['status' => 'error', 'message' => 'Missing required parameters: domain.']);
}
elseif (!isset($_POST['auth-code'])) {
//     respondWithJson(['status' => 'error', 'message' => 'Missing required parameters: auth-code.']);
}
elseif (empty($_FILES['file']['name'])) {
//     respondWithJson(['status' => 'error', 'message' => 'Missing required parameter: file.']);
}
// if (!isset($_POST['domain'], $_POST['auth-code']) || empty($_FILES['file']['name'])) {
//     respondWithJson(['status' => 'error', 'message' => 'Missing required parameters.']);
// }

$domain = trim($_POST['domain']);
$authCode = trim($_POST['auth-code']);
$fileTmpPath = $_FILES['file']['tmp_name'];
$fileName = $_FILES['file']['name'];
$mimeType = mime_content_type($fileTmpPath) ?: 'application/octet-stream';

// Validate auth code
if ($authCode !== 'DARMIST Lab') {
    respondWithJson(['status' => 'error', 'message' => 'Invalid authorization code.']);
}

// Function to create a folder or find an existing one in the shared drive
function getOrCreateFolderInSharedDrive($driveService, $folderName, $sharedDriveId) {
    $query = "mimeType='application/vnd.google-apps.folder' and name='$folderName' and trashed=false and '$sharedDriveId' in parents";

    $response = $driveService->files->listFiles([
        'q' => $query,
        'spaces' => 'drive',
        'fields' => 'files(id, name)',
        'includeItemsFromAllDrives' => true,
        'supportsAllDrives' => true,
    ]);

    if (count($response->getFiles()) > 0) {
        return $response->getFiles()[0]; // Return the existing folder
    }

    // Folder does not exist; create it
    $folderMetadata = new Drive\DriveFile([
        'name' => $folderName,
        'mimeType' => 'application/vnd.google-apps.folder',
        'parents' => [$sharedDriveId]
    ]);

    return $driveService->files->create($folderMetadata, [
        'fields' => 'id',
        'supportsAllDrives' => true
    ]);
}

try {
    // Get or create the folder for the domain in the shared drive
    $folder = getOrCreateFolderInSharedDrive($driveService, $domain, $sharedDriveId);
    $folderId = $folder->id;

    // Check if a file with the same name already exists in the folder
    $query = "name='$fileName' and '$folderId' in parents and trashed=false";
    $existingFiles = $driveService->files->listFiles([
        'q' => $query,
        'spaces' => 'drive',
        'fields' => 'files(id)',
        'includeItemsFromAllDrives' => true,
        'supportsAllDrives' => true
    ]);

    // Delete the existing file if found
    if (count($existingFiles->getFiles()) > 0) {
        $existingFileId = $existingFiles->getFiles()[0]->getId();
        $driveService->files->delete($existingFileId, ['supportsAllDrives' => true]);
    }

    // Prepare metadata for the file
    $fileMetadata = new Drive\DriveFile([
        'name' => $fileName,
        'parents' => [$folderId]
    ]);

    // Initialize resumable upload
    $client = $driveService->getClient();
    $httpClient = $client->authorize();

    $response = $httpClient->post(
        'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&supportsAllDrives=true',
        [
            'headers' => [
                'X-Upload-Content-Type' => $mimeType,
                'X-Upload-Content-Length' => filesize($fileTmpPath),
            ],
            'json' => $fileMetadata->toSimpleObject(),
        ]
    );

    $uploadUrl = $response->getHeader('Location')[0] ?? null;

    if (!$uploadUrl) {
        throw new Exception('Failed to initialize resumable upload.');
    }

    // Upload file in chunks
    $chunkSizeBytes = 256 * 1024; // 256 KB per chunk
    $fileSize = filesize($fileTmpPath);
    $handle = fopen($fileTmpPath, "rb");
    $bytesUploaded = 0;

    while (!feof($handle)) {
        $chunk = fread($handle, $chunkSizeBytes);
        $startByte = $bytesUploaded;
        $endByte = $bytesUploaded + strlen($chunk) - 1;

        $headers = [
            'Content-Length' => strlen($chunk),
            'Content-Range' => "bytes $startByte-$endByte/$fileSize"
        ];

        $chunkResponse = $httpClient->put($uploadUrl, [
            'headers' => $headers,
            'body' => $chunk,
        ]);

        $bytesUploaded += strlen($chunk);
    }

    fclose($handle);

    $fileId = json_decode($chunkResponse->getBody(), true)['id'];
    respondWithJson(['status' => 'success', 'message' => 'File uploaded successfully.', 'fileId' => $fileId]);
} catch (Exception $e) {
    respondWithJson(['status' => 'error', 'message' => $e->getMessage()]);
}

// Function to send JSON response
function respondWithJson($response) {
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
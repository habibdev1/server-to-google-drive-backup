<?php
require __DIR__ . '/vendor/autoload.php'; // Ensure Google Client Library is loaded

use Google\Client;
use Google\Service\Drive;

// Google API credentials
$CLIENT_ID = 'client_id';
$CLIENT_SECRET = 'secret';
$REFRESH_TOKEN = 'ref_token';
$REDIRECT_URI = 'https://developers.google.com/oauthplayground';

// Initialize the Google Client
$client = new Client();
$client->setClientId($CLIENT_ID);
$client->setClientSecret($CLIENT_SECRET);
$client->setRedirectUri($REDIRECT_URI);
$client->refreshToken($REFRESH_TOKEN);

// Create the Drive service
$driveService = new Google\Service\Drive($client);

// Directory on the server to scan for backup files
$directoryPath = '/var/public/ahsanhabib_space/ahsanhabib.space/www/php/CV/';

// Check if the directory exists
if (!is_dir($directoryPath)) {
    die('Directory not found.');
}

// Get all files in the directory
$files = glob($directoryPath . '/*');

/*
foreach ($files as $filePath) {
    if (is_file($filePath)) {
        $fileName = basename($filePath);
        $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';

        try {
            // Create file metadata for Google Drive
            $fileMetadata = new Drive\DriveFile([
                'name' => $fileName
            ]);

            $content = file_get_contents($filePath);

            // Upload the file
            $driveFile = $driveService->files->create($fileMetadata, [
                'data' => $content,
                'mimeType' => $mimeType,
                'uploadType' => 'multipart',
            ]);

            echo "File '$fileName' uploaded successfully with ID: {$driveFile->id}\n";

            // Optionally delete the file after upload
            // unlink($filePath);

        } catch (Exception $e) {
            echo "Error uploading '$fileName': " . $e->getMessage() . "\n";
        }
    }
}*/

// Function to create a folder or find an existing one
function getOrCreateFolder($driveService, $folderName, $parentFolderId = null) {
    $query = "mimeType='application/vnd.google-apps.folder' and name='$folderName' and trashed=false";
    if ($parentFolderId) {
        $query .= " and '$parentFolderId' in parents";
    }

    $response = $driveService->files->listFiles(['q' => $query]);
    if (count($response->getFiles()) > 0) {
        return $response->getFiles()[0]; // Return the existing folder
    }

    // Folder does not exist; create it
    $folderMetadata = new Drive\DriveFile([
        'name' => $folderName,
        'mimeType' => 'application/vnd.google-apps.folder',
        'parents' => $parentFolderId ? [$parentFolderId] : []
    ]);

    return $driveService->files->create($folderMetadata, ['fields' => 'id']);
}

// Main script logic
$rootFolderName = 'Server Backups'; // Name of the main folder
$dateFolderName = date("Y-m-d h:i:s"); // Subfolder named by the current date

try {
    // Get or create the root folder
    $rootFolder = getOrCreateFolder($driveService, $rootFolderName);
    $rootFolderId = $rootFolder->id;

    // Get or create the date-specific subfolder
    $dateFolder = getOrCreateFolder($driveService, $dateFolderName, $rootFolderId);
    $dateFolderId = $dateFolder->id;

    // Upload files to the date-specific subfolder
    foreach ($files as $filePath) {
        if (is_file($filePath)) {
            $fileName = basename($filePath);
            $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';

            $fileMetadata = new Drive\DriveFile([
                'name' => $fileName,
                'parents' => [$dateFolderId] // Specify the folder ID for the upload
            ]);
            $content = file_get_contents($filePath);

            try {
                $driveFile = $driveService->files->create($fileMetadata, [
                    'data' => $content,
                    'mimeType' => $mimeType,
                    'uploadType' => 'multipart',
                ]);

                echo "File '$fileName' uploaded successfully to folder with ID: {$dateFolderId}\n";
            } catch (Exception $e) {
                echo "Error uploading '$fileName': " . $e->getMessage() . "\n";
            }
        }
    }
} catch (Exception $e) {
    echo "Error handling folders: " . $e->getMessage() . "\n";
}

?>
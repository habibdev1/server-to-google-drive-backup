# Server to Google Drive Backup Solution

This project provides a robust and automated solution for backing up website data from a server to Google Drive. It leverages PHP scripts for Google Drive API interaction and shell scripts for automation, allowing for daily backups organized by domain and date.

## Features

*   **Automated Website Backups:** Regularly archives website `www` directories.
*   **Google Drive Integration:** Uploads backup archives directly to Google Drive.
*   **Organized Storage:** Creates dedicated folders for "Server Backups" and then subfolders for each domain, further organizing by date and time (YYYY-MM-DD HH:MM:SS).
*   **Shared Drive Support:** `google-drive-backup.php` supports uploading to Google Shared Drives.
*   **Resumable Uploads:** Handles large file uploads efficiently using resumable upload capabilities.
*   **Simple Authentication:** Utilizes a basic authentication code for upload requests.
*   **Logging:** Records upload responses for monitoring and debugging.

## Project Structure

*   `deploy_to_drive.php`: PHP script to upload files from a local server path to a personal Google Drive, organized by date.
*   `google-drive-backup.php`: PHP endpoint that receives files via POST request and uploads them to a specified Google Shared Drive, creating domain-specific folders.
*   `google-drive-backup.sh`: Bash script client for `google-drive-backup.php`, sending files with domain and authentication details.
*   `web-storage-backup-daily.sh`: Automation script that iterates through a list of domains, archives their `www` directories, and initiates the upload process using `google-drive-backup.sh`.
*   `.gitignore`: Specifies intentionally untracked files to ignore.
*   `Google Drive API to Upload, View & Download.docx` / `Google Drive API to Upload, View & Download.pdf`: Documentation related to Google Drive API usage.

## Setup and Configuration

### 1. Google API Credentials

Both `deploy_to_drive.php` and `google-drive-backup.php` require Google API credentials.

*   **`CLIENT_ID`**, **`CLIENT_SECRET`**: Obtain these from the Google Cloud Console by creating a new OAuth 2.0 Client ID for a Web application.
*   **`REDIRECT_URI`**: Set this to `https://developers.google.com/oauthplayground` during the initial setup to generate a refresh token.
*   **`REFRESH_TOKEN`**: Generate a refresh token using the OAuth 2.0 Playground. This token allows your application to obtain new access tokens without user intervention.

**Important Security Note:** Store your `CLIENT_SECRET` and `REFRESH_TOKEN` securely and do not expose them publicly. For production environments, consider using environment variables or a secure configuration management system instead of hardcoding them in the scripts.

### 2. PHP Dependencies

The PHP scripts use the Google Client Library for PHP. Install it via Composer:

```bash
composer require google/apiclient:^2.0
```

Ensure `vendor/autoload.php` is correctly referenced in your PHP scripts.

### 3. `deploy_to_drive.php` Configuration

*   Update `$CLIENT_ID`, `$CLIENT_SECRET`, `$REDIRECT_URI`, and `$REFRESH_TOKEN` with your Google API credentials.
*   Set `$directoryPath` to the absolute path on your server where the files to be backed up are located (e.g., `/var/public/ahsanhabib_space/ahsanhabib.space/www/php/CV/`).
*   Adjust `$rootFolderName` (e.g., `'Server Backups'`) as desired for the main folder on your Google Drive.

### 4. `google-drive-backup.php` Configuration

*   Update `$CLIENT_ID`, `$CLIENT_SECRET`, `$REFRESH_TOKEN`, and `$REDIRECT_URI` with your Google API credentials.
*   Set `$sharedDriveId` to the ID of your Google Shared Drive where backups should be stored. You can find this ID in the URL when viewing the shared drive in Google Drive (e.g., `https://drive.google.com/drive/u/5/folders/YOUR_SHARED_DRIVE_ID`).
*   The `$authCode` (`DARMIST Lab` by default) acts as a simple pre-shared key for authentication. **For enhanced security, consider implementing a more robust authentication mechanism.**

### 5. `google-drive-backup.sh` Configuration

*   Update `API_URL` if your `google-drive-backup.php` script is hosted at a different location.
*   Ensure `AUTH_CODE` matches the one configured in `google-drive-backup.php`.
*   `LOG_FILE` can be adjusted to your preferred log file path.

### 6. `web-storage-backup-daily.sh` Configuration

*   Modify the `domains1` and `domains2` arrays to include the actual domains and their corresponding directory names on your server. `domains1` should contain the actual domain names (e.g., `darmist.com`), and `domains2` should contain the sanitized folder names (e.g., `darmist_com`) where the websites are located under `/var/public/`.
*   Ensure the path to `google-drive-backup.sh` (`/var/scripts/google-drive-backup.sh` by default) is correct.
*   This script assumes your website directories are structured like `/var/public/{domain_sanitized}/{domain_name}/www`. Adjust the `cd` command if your server's directory structure is different.

## Usage

### Manual Backup (using `deploy_to_drive.php`)

To perform a one-time backup of the directory specified in `deploy_to_drive.php`:

```bash
php deploy_to_drive.php
```

### Manual Backup (using `google-drive-backup.sh` and `google-drive-backup.php`)

To manually upload a file for a specific domain:

```bash
DOMAIN="yourdomain.com" FILE_PATH="/path/to/your/backup.tar.gz" ./google-drive-backup.sh
```

Ensure `google-drive-backup.php` is accessible via the `API_URL` configured in `google-drive-backup.sh`.

### Automated Daily Backups

To set up daily automated backups, you would typically add `web-storage-backup-daily.sh` to your server's cron job.

Edit your crontab:

```bash
crontab -e
```

Add a line similar to the following to run the script daily (e.g., at 2:00 AM):

```cron
0 2 * * * /bin/bash /path/to/your/web-storage-backup-daily.sh >> /var/log/web-storage-backup.log 2>&1
```

Replace `/path/to/your/web-storage-backup-daily.sh` with the actual path to your script and `/var/log/web-storage-backup.log` with your desired log file.

## Technologies Used

*   PHP
*   Bash Scripting
*   Google Drive API
*   Google Client Library for PHP
*   `curl` (for HTTP requests)
*   `tar` (for archiving)

## Contributing

Feel free to fork this repository, submit pull requests, or open issues for suggestions and improvements.

## License

[Consider adding a license here, e.g., MIT, Apache 2.0, GPL.]
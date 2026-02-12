#!/bin/bash

# Variables
API_URL="https://darmist.com/php/drive/google-drive-backup.php"
AUTH_CODE="DARMIST Lab"

LOG_FILE="google-drive-backup-daily.log"
CURRENT_DATE=$(date '+%Y-%m-%d %H:%M:%S')
FILE_NAME=$(basename "$FILE_PATH")


# Check if the file exists
if [ ! -f "$FILE_PATH" ]; then
    echo "Error: File '$FILE_PATH' not found!"
    exit 1
fi

# Upload the file using curl
response=$(curl -s -X POST "$API_URL" \
    -F "domain=$DOMAIN" \
    -F "auth-code=$AUTH_CODE" \
    -F "file=@$FILE_PATH")

# Log the response
echo "[$CURRENT_DATE] Domain: $DOMAIN, File: $FILE_NAME, Response: $response" >> "$LOG_FILE"

<?php
/**
 * Vimeo Video Downloader
 *
 * This script downloads all videos from your Vimeo account in the highest available quality.
 * Requirements: PHP 7.0+, Composer (to install dependencies)
 */

// Include the Vimeo PHP SDK (you need to install this via Composer first)
// Run: composer require vimeo/vimeo-api
require_once 'vendor/autoload.php';

use Vimeo\Vimeo;

// Configuration
$config = [
    'client_id'     => '',         // Replace with your Vimeo API client ID
    'client_secret' => '',     // Replace with your Vimeo API client secret
    'access_token'  => '',      // Replace with your access token
    'download_dir'  => './downloaded_videos/',   // Directory where videos will be saved
];

// Create download directory if it doesn't exist
if (!file_exists($config['download_dir'])) {
    mkdir($config['download_dir'], 2770, true);
}

// Initialize the Vimeo client
$client = new Vimeo($config['client_id'], $config['client_secret'], $config['access_token']);

// Function to get all videos from the user's account
function getAllVideos($client) {
    $videos = [];
    $page = 1;
    $per_page = 100; // Maximum allowed by Vimeo API

    do {
        echo "Fetching page $page of videos...\n";

        $response = $client->request('/me/videos', [
            'per_page' => $per_page,
            'page' => $page,
            'fields' => 'uri,name,download,pictures'
        ]);

        if ($response['status'] !== 200) {
            echo "Error fetching videos: " . json_encode($response['body']) . "\n";
            break;
        }

        $currentPageVideos = $response['body']['data'];
        $videos = array_merge($videos, $currentPageVideos);

        // Check if there are more pages
        $hasNextPage = !empty($response['body']['paging']['next']);
        $page++;

    } while ($hasNextPage);

    return $videos;
}

// Function to find the highest quality download link
function getHighestQualityDownloadLink($video) {
    // Check if download links are available
    if (empty($video['download'])) {
        return null;
    }

    // Sort download options by quality (size)
    $downloadOptions = $video['download'];
    usort($downloadOptions, function($a, $b) {
        return $b['size'] - $a['size']; // Sort by size in descending order
    });

    // Return the highest quality link
    return $downloadOptions[0]['link'];
}

// Function to download a file
function downloadFile($url, $savePath) {
    echo "Downloading: $savePath\n";

    $fp = fopen($savePath, 'w+');

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $success = curl_exec($ch);

    if (!$success) {
        echo "cURL Error: " . curl_error($ch) . "\n";
    }

    curl_close($ch);
    fclose($fp);

    return $success;
}

// Main execution
echo "Starting Vimeo video download process...\n";

// Step 1: Get all videos from the account
$videos = getAllVideos($client);
echo "Found " . count($videos) . " videos in your account.\n";

// Step 2: Download each video
$successful = 0;
$failed = 0;

foreach ($videos as $index => $video) {
    $videoId = str_replace('/videos/', '', $video['uri']);
    $videoName = $video['name'];
    $sanitizedName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $videoName); // Sanitize filename

    echo "\nProcessing video " . ($index + 1) . "/" . count($videos) . ": $videoName (ID: $videoId)\n";

    // Get the highest quality download link
    $downloadLink = getHighestQualityDownloadLink($video);

    if ($downloadLink) {
        // Determine file extension (typically mp4)
        $extension = 'mp4';
        $savePath = $config['download_dir'] . $sanitizedName . '_' . $videoId . '.' . $extension;

        //check if file already exists
        if (file_exists($savePath)) {
            echo "File already exists: $savePath. Skipping download.\n";
            $successful++;
            continue;
        }

        // Download the video
        if (downloadFile($downloadLink, $savePath)) {
            echo "Successfully downloaded: $videoName\n";
            $successful++;
        } else {
            echo "Failed to download: $videoName\n";
            $failed++;
        }
    } else {
        echo "No download links available for this video. Make sure download access is enabled in your Vimeo account settings.\n";
        $failed++;
    }
}

echo "\nDownload process completed.\n";
echo "Summary: $successful videos downloaded successfully, $failed videos failed.\n";
echo "Videos saved to: " . realpath($config['download_dir']) . "\n";
?>
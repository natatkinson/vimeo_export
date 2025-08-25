# vimeo_export

Export all your videos from Vimeo easily.

## Overview
`vimeo_export` is a simple PHP script that allows you to export/download all your videos from your Vimeo account. This tool is useful for backup, migration, or archiving purposes.

## Features
- Export all videos from your Vimeo account
- Download videos in original quality
- Simple command-line usage
- No dependencies except PHP and Composer

## Requirements
- PHP 7.4 or higher
- Composer
- Vimeo API access token

## Installation
1. Clone this repository:
	```bash
	git clone https://github.com/natatkinson/vimeo_export.git
	cd vimeo_export
	```
2. Install dependencies:
	```bash
	composer install
	```

## Usage
1. Obtain a Vimeo API access token from [Vimeo Developer Portal](https://developer.vimeo.com/).
2. Run the export script:
	```bash
	php vimeo.php --token=YOUR_VIMEO_ACCESS_TOKEN
	```
	Replace `YOUR_VIMEO_ACCESS_TOKEN` with your actual token.

## License
MIT

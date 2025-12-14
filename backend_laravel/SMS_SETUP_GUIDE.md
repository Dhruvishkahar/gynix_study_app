# SMS Service Setup Guide

This guide will help you set up SMS service for OTP verification.

## Current Implementation

Currently, the SMS service logs OTPs to the Laravel log file for development purposes. To send actual SMS messages, you need to configure one of the following services:

## Option 1: MSG91 (Recommended - Free Tier Available)

1. Sign up at [MSG91](https://msg91.com/)
2. Get your Auth Key from the dashboard
3. Add to `.env` file:
   ```
   MSG91_AUTH_KEY=482832Ti0jMuAfrgyr693d4590P1
   MSG91_SENDER_ID=EDUAPP
   ```
4. Uncomment the MSG91 code in `app/Services/SmsService.php`

## Option 2: TextLocal (Free Tier Available)

1. Sign up at [TextLocal](https://www.textlocal.in/)
2. Get your API Key from the dashboard
3. Add to `.env` file:
   ```
   TEXTLOCAL_API_KEY=your_api_key_here
   TEXTLOCAL_SENDER=EDUAPP
   ```
4. Uncomment the TextLocal code in `app/Services/SmsService.php`

## Option 3: Twilio (Free $15.50 Credit)

1. Sign up at [Twilio](https://www.twilio.com/)
2. Get your Account SID and Auth Token
3. Add to `.env` file:
   ```
   TWILIO_SID=your_sid_here
   TWILIO_AUTH_TOKEN=your_token_here
   TWILIO_PHONE_NUMBER=your_twilio_number
   ```
4. Add Twilio SDK: `composer require twilio/sdk`
5. Update `app/Services/SmsService.php` to use Twilio

## Option 4: Firebase Phone Authentication (Recommended for Flutter)

For a more integrated solution with Flutter, consider using Firebase Phone Authentication directly in the Flutter app. This doesn't require backend SMS service.

## Development Mode

For development/testing, OTPs are logged to `storage/logs/laravel.log`. Check the log file to see the OTP codes.

## Running Migrations

After setting up, run the migrations:

```bash
php artisan migrate
```

This will:
- Add `mobile` column to `users` table
- Create `otps` table for OTP storage

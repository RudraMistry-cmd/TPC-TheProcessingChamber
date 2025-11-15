# Google OAuth Setup for Render Deployment

## Problem
Google Sign-In shows "Error 400: origin_mismatch" on Render because:
1. The OAuth credentials aren't set in Render environment variables
2. The Render URL isn't registered in Google Cloud Console

## Solution

### Step 1: Get Your Render URL
Your app is deployed at: `https://tpc-theprocessingchamber.onrender.com`

### Step 2: Register URLs in Google Cloud Console

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Select your project (The Processing Chamber)
3. Navigate to **APIs & Services** → **Credentials**
4. Click your OAuth 2.0 Web Application client
5. Under **Authorized JavaScript origins**, ensure these are saved:
   - `http://localhost`
   - `https://tpc-theprocessingchamber.onrender.com`
   
6. Under **Authorized redirect URIs**, ensure these are COMPLETE (not truncated):
   - `http://localhost/the-processing-chamber/auth/google-callback.php`
   - `http://localhost/the-processing-chamber/auth/gmail-callback.php`
   - `https://tpc-theprocessingchamber.onrender.com/auth/google-callback.php`
   - `https://tpc-theprocessingchamber.onrender.com/auth/gmail-callback.php`

7. Click **Save**

### Step 3: Set Environment Variables on Render

1. Go to your Render Dashboard: https://dashboard.render.com/
2. Select the **processing-chamber-web** service
3. Click **Environment**
4. Add/Update these variables:
   - `GOOGLE_CLIENT_ID`: (Copy from Google Cloud Console OAuth client)
   - `GOOGLE_CLIENT_SECRET`: (Copy from Google Cloud Console OAuth client)
5. Click **Save Changes**

The service will automatically redeploy with the new credentials.

### Step 4: Test

1. Go to https://tpc-theprocessingchamber.onrender.com/pages/login.php
2. The Google Sign-In button should now work
3. If it still shows an error, check:
   - Browser Console (F12) for specific error messages
   - Render Logs for any configuration issues

## Troubleshooting

**"Error 400: origin_mismatch"**
- URLs in Google Cloud Console are incomplete or mismatched
- Verify the exact URLs above are saved (especially redirect URIs must end in `.php`)

**Google Sign-In button not visible**
- `GOOGLE_CLIENT_ID` is empty on Render
- Check Render environment variables are set

**"Invalid credential" error**
- `GOOGLE_CLIENT_SECRET` might be wrong
- Verify both ID and SECRET are copied correctly from Google Cloud Console

## Local Development
Local development uses the hardcoded fallback Client ID for convenience:
- Client ID: `264001304223-1qk2ehs1djsgg9dve0j8jagaj9c77non.apps.googleusercontent.com`
- This works for `http://localhost` only
- Production (Render) requires explicit environment variables

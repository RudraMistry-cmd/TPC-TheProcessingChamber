# 🔄 Update Existing Render Deployment

This guide helps you update your already-deployed Processing Chamber with the new files and configuration.

## Current Situation
- ✅ App already deployed on Render
- ✅ GitHub pushed with new files
- ⚠️ Render service needs updating

---

## Quick Update Steps

### Step 1: Trigger Redeploy from Render Dashboard

1. **Go to Render Dashboard**
   - https://dashboard.render.com

2. **Select Your Web Service**
   - Click on `processing-chamber` (or your service name)

3. **Manual Deploy**
   - Scroll down → Click **Manual Deploy**
   - Select **Deploy latest commit**
   - Wait for build to complete (watch logs)

**OR** Just push new code:
```bash
git push origin main
# Render auto-deploys on push if enabled
```

---

### Step 2: Update Environment Variables

In your Render Web Service → **Environment** tab, ensure these are set:

```
DB_HOST           = (from database info)
DB_NAME           = processing_chamber
DB_USER           = (from database info)
DB_PASS           = (from database info - **KEEP SAFE**)
SITE_URL          = https://<your-render-url>.onrender.com
GOOGLE_CLIENT_ID        = your_google_client_id
GOOGLE_CLIENT_SECRET    = your_google_client_secret
```

**⚠️ Important:** Don't paste secrets in plain text anywhere. Use Render's environment variable system.

---

### Step 3: Verify Database Connection

1. In Render Dashboard → Your Web Service → **Logs**
2. Look for messages like:
   ```
   ✅ Database connected!
   ```

If you see database errors:
- Double-check DB credentials are correct
- Verify database service is running
- Check that web service depends on database

---

### Step 4: Test the Deployment

Once deployment is green ✅:

1. **Visit your app:**
   ```
   https://<your-service-name>.onrender.com
   ```

2. **Test key features:**
   - ✓ Homepage loads
   - ✓ Login page works
   - ✓ Google Sign-In button appears
   - ✓ OTP email sends
   - ✓ Admin panel accessible

3. **Check logs for errors:**
   ```
   Render Dashboard → Logs → Filter for errors
   ```

---

## If Deployment Fails

### Build Fails with "Command not found"
```
Error: bash: build.sh: command not found
```
**Solution:**
1. Go to Web Service → **Settings**
2. Change **Build Command** to:
   ```
   composer install --no-dev --optimize-autoloader
   ```

### Database Connection Timeout
```
Error: SQLSTATE[HY000]: General error: 2006 MySQL has gone away
```
**Solution:**
1. Ensure database service is created and running
2. Check DB credentials in environment variables
3. Redeploy web service
4. Add health check to database in Render

### Google OAuth Fails
```
Error: token_verify_failed or invalid_token
```
**Solution:**
1. Update Google Cloud Console with new Render URL:
   - Authorized JavaScript origins:
     ```
     https://<your-service-name>.onrender.com
     ```
   - Authorized redirect URIs:
     ```
     https://<your-service-name>.onrender.com/auth/gmail-callback.php
     https://<your-service-name>.onrender.com/pages/google-otp.php
     ```

---

## Render Service Dependencies

Make sure your Web Service is connected to your Database:

1. **Web Service → Settings**
2. **Database** section
3. Should show: `processing-chamber-db`
4. If not:
   - Click **Add Database**
   - Select your database service

This auto-sets DB environment variables.

---

## Monitoring After Update

### View Real-time Logs
```
Dashboard → Web Service → Logs → Live tail
```

### Monitor Performance
```
Dashboard → Metrics
- CPU usage
- Memory usage
- Request count
```

### Set Up Alerts (Optional)
```
Dashboard → Settings → Alerts
- Set threshold for failures
- Get notifications on deploy issues
```

---

## Force Full Redeploy (If Needed)

If logs show old code:

1. **Web Service → Settings → General**
2. Click **Clear Build Cache**
3. Click **Manual Deploy → Deploy latest commit**

This clears cached files and rebuilds from scratch.

---

## Verify New Files Are Active

Check that new config is being used:

1. **In Render Logs**, look for:
   ```
   ✅ Build completed successfully!
   ✅ PHP server started on 0.0.0.0:10000
   ```

2. **Access your app** and check logs for:
   ```
   SITE_URL=https://<your-url>.onrender.com
   DB_HOST=<database-host>
   ```

---

## Database Backup Before Update

⚠️ **Important:** Before major updates, backup your database:

1. **If using Render Postgres:**
   - Dashboard → Database → **Backups** tab
   - Manual backup not available on free tier
   - Backups auto-create daily on paid plans

2. **Export Data (MySQL/Postgres):**
   ```bash
   # Render provides connection string in database info
   # Use your local mysql/psql client to dump data
   ```

---

## Rollback to Previous Version

If update breaks something:

1. **Render Dashboard → Deploys** tab
2. Click on previous deployment
3. Click **Redeploy**
4. Render reverts to that commit

---

## Next: Monitor & Maintain

- ✅ Check logs daily for errors
- ✅ Monitor disk/memory usage
- ✅ Test email delivery regularly
- ✅ Keep GitHub updated with fixes

---

## Support

**Need help?**
- Check Render logs first
- Review `RENDER-DEPLOYMENT.md` in your repo
- Check Google Cloud Console for OAuth issues
- See common errors section below

---

## Common Error Messages & Fixes

| Error | Cause | Fix |
|-------|-------|-----|
| `Connection refused` | DB not ready | Wait 30s, redeploy |
| `Invalid token` | Google OAuth misconfigured | Update auth URLs in Google Cloud |
| `Permission denied /logs` | Directory not writable | Build script fixes permissions |
| `502 Bad Gateway` | PHP crashed | Check error logs for crash reason |
| `503 Service Unavailable` | Service restarting | Wait for deployment to finish |

---

**You're all set! Your deployment is updated! 🎉**

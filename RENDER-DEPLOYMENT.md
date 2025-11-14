# 🚀 Deploy The Processing Chamber to Render

This guide walks you through deploying your PHP application to Render.

## Prerequisites

✅ **Required:**
- GitHub account with repository pushed
- Render account (free at render.com)
- Google OAuth credentials (Client ID & Secret)
- MySQL database (Render provides free tier)

---

## Step 1: Prepare Your Repository

### 1a. Ensure all changes are committed
```bash
cd c:\xampp\htdocs\the-processing-chamber
git status
git add .
git commit -m "Prepare for Render deployment"
git push origin main
```

### 1b. Verify these files exist in your repository:
```
✓ Dockerfile (or render.yaml for simpler setup)
✓ build.sh (build script)
✓ composer.json (PHP dependencies)
✓ .env.example (configuration template)
✓ All PHP source files
```

---

## Step 2: Create Render Account & Connect GitHub

1. Go to **https://render.com**
2. Click **Sign Up** → Use GitHub (easier)
3. Authorize Render to access your GitHub account
4. Accept permissions

---

## Step 3: Deploy Using render.yaml (Recommended)

### Option A: Using render.yaml (Easiest)

1. In Render Dashboard → Click **New +**
2. Select **Web Service** → Connect your GitHub repo
3. Configure settings:
   - **Name**: `processing-chamber`
   - **Branch**: `main`
   - **Root Directory**: Leave empty (or `.`)
   - **Build Command**: `bash build.sh`
   - **Start Command**: `php -S 0.0.0.0:10000`
4. Select **Free Plan**
5. Click **Create Web Service**

### Option B: Using Docker (More reliable)

If Docker deployment works better:

1. New **Web Service** → Connect GitHub repo
2. Select **Docker** as Environment
3. Configure:
   - **Name**: `processing-chamber`
   - **Region**: Choose closest to you
4. Click **Create Web Service**

---

## Step 4: Add Database Service

1. **New +** → **PostgreSQL** (or **MySQL**)
2. Configure:
   - **Name**: `processing-chamber-db`
   - **Database Name**: `processing_chamber`
   - **User**: `postgres` (auto-created)
   - **Plan**: Free ($0/month)
3. Click **Create Database**

---

## Step 5: Set Environment Variables

### In Render Dashboard:

1. Go to your **Web Service**
2. Settings → **Environment**
3. Add these variables:

```
DB_HOST          = <copy from database service info>
DB_NAME          = processing_chamber
DB_USER          = <copy from database service info>
DB_PASS          = <copy from database service info>
SITE_URL         = https://<your-app-name>.onrender.com
GOOGLE_CLIENT_ID = <your Google OAuth Client ID>
GOOGLE_CLIENT_SECRET = <your Google OAuth Client Secret>
```

**To find database credentials:**
1. Go to your Database service in Render
2. Click **Info** tab
3. Copy the connection details

---

## Step 6: Connect Database to Web Service

1. Go to Web Service → **Environment**
2. Under **Database** section
3. Select **processing-chamber-db**
4. Render will auto-add these variables:
   - `DB_HOST`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`

---

## Step 7: Deploy!

1. Render will **automatically detect** the render.yaml
2. Click **Deploy** or just push to GitHub (auto-deploys)
3. Watch the build logs in real-time
4. Once green ✅ → Your app is live!

---

## Step 8: Verify Deployment

1. Check your app URL: `https://<your-app-name>.onrender.com`
2. Test login functionality
3. Test Google OAuth sign-in
4. Check logs: Dashboard → **Logs** tab

---

## Troubleshooting

### Build fails with "composer not found"
**Solution**: Ensure `build.sh` has correct path to composer
```bash
apt-get update && apt-get install -y composer
```

### Database connection timeout
**Solution**: 
- Verify DB credentials are correct
- Check database service is running
- Allow enough time for build (can take 5-10 min first time)

### Google OAuth redirects fail
**Solution**:
1. Go to Google Cloud Console
2. Add Render URL to **Authorized JavaScript origins**:
   ```
   https://<your-app-name>.onrender.com
   ```
3. Add callback URL to **Authorized redirect URIs**:
   ```
   https://<your-app-name>.onrender.com/auth/gmail-callback.php
   https://<your-app-name>.onrender.com/pages/google-otp.php
   ```

### Email not sending
**Solution**:
- Verify Gmail OAuth credentials are set in Render environment
- Check logs for email errors: Dashboard → **Logs**
- Ensure sender email is authorized in Google Cloud Console

### Static files not loading
**Solution**:
- Check `/assets` folder exists in repo
- Verify URL paths use `SITE_URL` constant
- Check .htaccess rewrites are correct

---

## Monitoring & Maintenance

### View Logs
```
Dashboard → Your Service → Logs
```

### Monitor Performance
```
Dashboard → Metrics (CPU, Memory, Network)
```

### Update Code
1. Commit changes locally
2. Push to GitHub: `git push origin main`
3. Render auto-deploys (check logs)

### Database Backups
- Render provides daily backups on paid plans
- Free plan: Manual backup recommended

---

## Environment Variables Reference

| Variable | Required | Example |
|----------|----------|---------|
| `DB_HOST` | Yes | `dpg-abc123.render-db.onrender.com` |
| `DB_NAME` | Yes | `processing_chamber` |
| `DB_USER` | Yes | `postgres` |
| `DB_PASS` | Yes | `your_secure_password` |
| `SITE_URL` | Yes | `https://yourapp.onrender.com` |
| `GOOGLE_CLIENT_ID` | Yes | `123456789-abc.apps.googleusercontent.com` |
| `GOOGLE_CLIENT_SECRET` | Yes | `GOCSPX_abc123xyz` |

---

## Costs

**Free Tier Includes:**
- ✅ Web Service (PHP + Apache)
- ✅ MySQL/PostgreSQL Database
- ✅ 0.5 GB RAM
- ✅ Auto-scaling
- ✅ SSL/HTTPS

**When services spin down:** After 15 minutes of inactivity, services go to sleep. They wake up automatically on next request (5-10 second delay).

**To keep running 24/7:** Upgrade to paid plan ($7+/month)

---

## Support & Resources

- **Render Docs**: https://render.com/docs
- **PHP Support**: https://render.com/docs/deploy-php
- **Database Docs**: https://render.com/docs/databases
- **GitHub Issues**: Report problems in your repo

---

## Next Steps

After deployment:

1. ✅ Test all features
2. ✅ Set up custom domain (optional)
3. ✅ Enable auto-deploys on push
4. ✅ Monitor logs regularly
5. ✅ Plan database backups

**Congratulations! 🎉 Your app is live on Render!**

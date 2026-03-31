# Git remote – IRME.IN custom ecommerce

This repo is set up with a remote for the **irme.in custom ecommerce** project.

## Remote

- **Name:** `origin`  
- **URL:** Replace with your actual repo URL (GitHub / GitLab / Bitbucket).

## Set or change remote URL

```bash
# Set origin (first time)
git remote add origin https://github.com/YOUR_USERNAME/irme-in-custom-ecommerce.git

# Or change existing origin
git remote set-url origin https://github.com/YOUR_USERNAME/irme-in-custom-ecommerce.git
```

## Push

```bash
git push -u origin main
# or
git push -u origin master
```

## What’s excluded (see .gitignore)

- Large media: `videos/`, `simg/` (folders kept via `.gitkeep`)
- Log files: `*.log`, `logs/*.log`
- Third-party: `admin/vendors/`, `center/vendor/`, `node_modules/`

Restore large assets and vendors on the server or locally as needed.

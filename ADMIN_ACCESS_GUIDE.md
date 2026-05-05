# Admin Access Guide

## Secret Admin Dashboard Access

The admin dashboard is now hidden from the public. Only you (the admin) will know how to access it.

### How to Access Your Dashboard

Use this secret admin URL:

```
http://localhost/portfolio_db/admin/access.php?key=CS-Admin-2024-Secret
```

**Or use the quick access link:**

```
http://localhost/portfolio_db/admin/?key=CS-Admin-2024-Secret
```

### Changing Your Secret Code

To change the secret access code, edit this file:
- File: `admin/access.php`
- Find the line: `$SECRET_KEY = 'CS-Admin-2024-Secret';`
- Change `'CS-Admin-2024-Secret'` to your own secret code

Example:
```php
$SECRET_KEY = 'MyUniqueSecretCode123!';
```

### Important Notes

1. **Keep this URL secret** - Only you should know it
2. **Don't share the access code** - It directly logs you into the dashboard
3. **Change the default code** - The default secret code is shown above
4. **Bookmark this URL** - Save it in your browser for quick access
5. **Once logged in** - You'll have full access to manage your projects

### What's Hidden Now

- ❌ Admin login page (removed)
- ❌ Admin registration page (removed) 
- ❌ "Admin Portal" link from public site (removed)
- ✅ Secret admin dashboard access (via secret URL)

### Dashboard Features

Once you're logged in, you can:
- Upload and manage projects
- Add/edit project details
- Upload images and videos
- Manage categories
- View contact messages
- Logout when done

---

**Need to manage your portfolio? Use your secret admin URL above!**

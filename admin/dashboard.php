<?php
require_once __DIR__ . '/../config.php';
requireAdmin();

$db = getDB();

// Stats
$totalProjects  = $db->query('SELECT COUNT(*) FROM projects WHERE is_published=1')->fetchColumn();
$totalMessages  = $db->query('SELECT COUNT(*) FROM contacts WHERE is_read=0')->fetchColumn();
$totalMedia     = $db->query('SELECT COUNT(*) FROM project_media')->fetchColumn();
$totalViews     = $db->query('SELECT SUM(view_count) FROM projects')->fetchColumn() ?: 0;

// Recent projects
$projects = $db->query("SELECT p.*, c.name AS category FROM projects p LEFT JOIN categories c ON p.category_id=c.id ORDER BY p.created_at DESC LIMIT 10")->fetchAll();

// Categories for form
$categories = $db->query('SELECT * FROM categories ORDER BY name')->fetchAll();

// Recent messages
$messages = $db->query('SELECT * FROM contacts ORDER BY created_at DESC LIMIT 5')->fetchAll();

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Admin Dashboard — CreativeStudio</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet" />
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --orange:#ff6b00;--orange-light:#ff8c38;--orange-dark:#cc5500;
  --orange-glow:rgba(255,107,0,0.2);
  --black:#0a0a0a;--black-mid:#111;--black-soft:#1a1a1a;
  --grey-dark:#222;--grey:#444;--grey-light:#888;
  --border:rgba(255,255,255,0.08);--white:#fff;
  --white-mid:rgba(255,255,255,0.55);
  --sidebar-w:260px;--topbar-h:68px;
  --font-d:'Syne',sans-serif;--font-m:'Space Mono',monospace;--font-b:'DM Sans',sans-serif;
  --radius:12px;--shadow:0 8px 32px rgba(0,0,0,0.4);
}
html,body{height:100%;font-family:var(--font-b);background:var(--black);color:var(--white);overflow-x:hidden;}
a{color:inherit;text-decoration:none;}
button{cursor:pointer;border:none;background:none;font:inherit;}
img{max-width:100%;display:block;}

/* Layout */
.layout{display:flex;min-height:100vh;}

/* Sidebar */
.sidebar{
  width:var(--sidebar-w);flex-shrink:0;
  background:var(--black-mid);border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  position:fixed;top:0;left:0;bottom:0;z-index:100;
  transition:transform .3s ease;
}
.sidebar-logo{
  padding:1.5rem 1.5rem;
  font-family:var(--font-d);font-size:1.5rem;font-weight:800;
  border-bottom:1px solid var(--border);letter-spacing:-1px;
  color:var(--white);
}
.sidebar-logo span{color:var(--orange);}
.sidebar-label{
  padding:.75rem 1.5rem .3rem;
  font-family:var(--font-m);font-size:.6rem;color:var(--grey-light);
  letter-spacing:2px;text-transform:uppercase;
}
.nav-item{
  display:flex;align-items:center;gap:.75rem;
  padding:.7rem 1.5rem;margin:0 .75rem;border-radius:var(--radius);
  color:var(--white-mid);font-size:.9rem;
  transition:background .2s,color .2s;cursor:pointer;
}
.nav-item:hover,.nav-item.active{background:rgba(255,107,0,.1);color:var(--orange);}
.nav-item.active{font-weight:600;}
.nav-icon{font-size:1.1rem;width:20px;text-align:center;}
.sidebar-footer{margin-top:auto;padding:1rem 1.5rem;border-top:1px solid var(--border);}
.admin-info{display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;}
.admin-avatar{
  width:36px;height:36px;border-radius:50%;background:var(--orange);
  display:flex;align-items:center;justify-content:center;
  font-family:var(--font-m);font-size:.75rem;font-weight:700;flex-shrink:0;
}
.admin-name{font-size:.85rem;font-weight:600;}
.admin-role{font-size:.72rem;color:var(--grey-light);}
.btn-logout{
  display:flex;align-items:center;gap:.5rem;width:100%;padding:.6rem .9rem;
  border:1px solid var(--border);border-radius:var(--radius);
  color:var(--white-mid);font-size:.8rem;transition:all .2s;
}
.btn-logout:hover{border-color:var(--orange);color:var(--orange);}

/* Main */
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;}
.topbar{
  height:var(--topbar-h);
  background:rgba(10,10,10,.8);backdrop-filter:blur(20px);
  border-bottom:1px solid var(--border);
  padding:0 2rem;display:flex;align-items:center;gap:1rem;
  position:sticky;top:0;z-index:50;
}
.topbar-title{font-family:var(--font-d);font-size:1.1rem;font-weight:700;}
.topbar-right{margin-left:auto;display:flex;align-items:center;gap:.75rem;}
.btn-view-site{
  display:flex;align-items:center;gap:.5rem;
  padding:.5rem 1.1rem;border:1px solid var(--border);border-radius:50px;
  color:var(--white-mid);font-family:var(--font-m);font-size:.72rem;
  transition:all .2s;
}
.btn-view-site:hover{border-color:var(--orange);color:var(--orange);}
.content{padding:2rem;flex:1;}

/* Stats */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.25rem;margin-bottom:2rem;}
.stat-card{
  background:var(--black-soft);border:1px solid var(--border);
  border-radius:var(--radius);padding:1.5rem;
  position:relative;overflow:hidden;
  transition:border-color .2s,transform .2s;
}
.stat-card:hover{border-color:rgba(255,107,0,.3);transform:translateY(-2px);}
.stat-card::before{
  content:'';position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,var(--orange-dark),var(--orange));
}
.stat-label{font-family:var(--font-m);font-size:.68rem;color:var(--grey-light);letter-spacing:1px;text-transform:uppercase;margin-bottom:.5rem;}
.stat-val{font-family:var(--font-d);font-size:2.2rem;font-weight:800;color:var(--orange);}
.stat-icon{position:absolute;bottom:1rem;right:1rem;font-size:2rem;opacity:.15;}

/* Section panels */
.panel{background:var(--black-soft);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:2rem;}
.panel-header{padding:1.25rem 1.5rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:1rem;}
.panel-title{font-family:var(--font-d);font-size:1rem;font-weight:700;}
.panel-actions{margin-left:auto;display:flex;gap:.5rem;}
.panel-body{padding:1.5rem;}

/* Add Project form */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
.form-full{grid-column:1/-1;}
.form-g{display:flex;flex-direction:column;gap:.35rem;}
.form-g label{font-family:var(--font-m);font-size:.68rem;color:var(--white-mid);letter-spacing:.5px;}
.form-g input,.form-g select,.form-g textarea{
  background:var(--black-mid);border:1px solid var(--border);
  border-radius:8px;color:var(--white);padding:.7rem .9rem;
  font-family:var(--font-b);font-size:.88rem;outline:none;
  transition:border-color .2s,box-shadow .2s;
}
.form-g input:focus,.form-g select:focus,.form-g textarea:focus{border-color:var(--orange);box-shadow:0 0 0 3px var(--orange-glow);}
.form-g select option{background:var(--black-mid);}
.form-g textarea{resize:vertical;}

/* Drop zone */
.dropzone{
  border:2px dashed var(--border);border-radius:var(--radius);
  padding:2rem;text-align:center;cursor:pointer;
  transition:border-color .2s,background .2s;
  color:var(--white-mid);
}
.dropzone.drag{border-color:var(--orange);background:rgba(255,107,0,.05);}
.dropzone:hover{border-color:var(--orange);}
.dropzone input[type=file]{display:none;}
.dz-icon{font-size:2.5rem;margin-bottom:.75rem;opacity:.5;}
.dz-title{font-family:var(--font-m);font-size:.78rem;letter-spacing:.5px;margin-bottom:.3rem;}
.dz-sub{font-size:.78rem;}
.preview-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:.75rem;margin-top:1rem;}
.preview-item{
  position:relative;aspect-ratio:1;border-radius:8px;overflow:hidden;
  background:var(--grey-dark);border:1px solid var(--border);
}
.preview-item img,.preview-item video{width:100%;height:100%;object-fit:cover;}
.preview-remove{
  position:absolute;top:4px;right:4px;width:22px;height:22px;
  background:rgba(0,0,0,.7);border-radius:50%;color:#fff;
  font-size:.7rem;display:flex;align-items:center;justify-content:center;
  cursor:pointer;transition:background .2s;
}
.preview-remove:hover{background:var(--orange);}
.preview-badge{
  position:absolute;bottom:0;left:0;right:0;
  background:rgba(0,0,0,.6);font-size:.6rem;
  font-family:var(--font-m);color:var(--white-mid);
  padding:2px 6px;text-align:center;letter-spacing:.5px;
}

/* Buttons */
.btn{
  display:inline-flex;align-items:center;gap:.5rem;
  padding:.6rem 1.3rem;border-radius:50px;
  font-family:var(--font-m);font-size:.75rem;font-weight:700;
  letter-spacing:.5px;transition:all .2s;
}
.btn-primary{background:var(--orange);color:#fff;}
.btn-primary:hover{background:var(--orange-light);transform:translateY(-1px);box-shadow:0 8px 24px var(--orange-glow);}
.btn-ghost{border:1px solid var(--border);color:var(--white-mid);}
.btn-ghost:hover{border-color:var(--orange);color:var(--orange);}
.btn-danger{background:rgba(255,68,68,.1);border:1px solid rgba(255,68,68,.3);color:#ff6b6b;}
.btn-danger:hover{background:rgba(255,68,68,.2);}
.btn-sm{padding:.35rem .75rem;font-size:.68rem;}

/* Projects table */
.proj-table{width:100%;border-collapse:collapse;}
.proj-table th{
  font-family:var(--font-m);font-size:.65rem;color:var(--grey-light);
  letter-spacing:1px;text-transform:uppercase;
  padding:.75rem 1rem;text-align:left;border-bottom:1px solid var(--border);
}
.proj-table td{padding:.75rem 1rem;border-bottom:1px solid rgba(255,255,255,.04);vertical-align:middle;}
.proj-table tr:last-child td{border:none;}
.proj-table tr:hover td{background:rgba(255,255,255,.02);}
.proj-thumb{width:48px;height:36px;border-radius:6px;object-fit:cover;background:var(--grey-dark);}
.proj-thumb-ph{width:48px;height:36px;border-radius:6px;background:linear-gradient(135deg,#1a1a1a,#222);display:flex;align-items:center;justify-content:center;color:rgba(255,107,0,.4);font-size:1.2rem;}
.badge{display:inline-block;padding:.2rem .6rem;border-radius:50px;font-family:var(--font-m);font-size:.62rem;letter-spacing:.5px;}
.badge-pub{background:rgba(76,175,80,.12);color:#66bb6a;border:1px solid rgba(76,175,80,.2);}
.badge-draft{background:rgba(255,255,255,.06);color:var(--grey-light);border:1px solid var(--border);}
.badge-feat{background:rgba(255,107,0,.12);color:var(--orange);border:1px solid rgba(255,107,0,.2);}

/* Messages */
.msg-item{padding:1rem;border-bottom:1px solid var(--border);display:flex;align-items:flex-start;gap:.75rem;}
.msg-item:last-child{border:none;}
.msg-avatar{width:36px;height:36px;border-radius:50%;background:var(--orange);display:flex;align-items:center;justify-content:center;font-family:var(--font-m);font-size:.7rem;flex-shrink:0;}
.msg-name{font-size:.88rem;font-weight:600;margin-bottom:.15rem;}
.msg-email{font-size:.75rem;color:var(--grey-light);margin-bottom:.3rem;}
.msg-preview{font-size:.82rem;color:var(--white-mid);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.msg-time{font-family:var(--font-m);font-size:.62rem;color:var(--grey-light);margin-left:auto;white-space:nowrap;}

/* Toggle switch */
.toggle-wrap{display:flex;align-items:center;gap:.75rem;}
.toggle{position:relative;width:44px;height:24px;flex-shrink:0;}
.toggle input{opacity:0;width:0;height:0;}
.toggle-track{
  position:absolute;inset:0;background:var(--grey-dark);border-radius:50px;
  cursor:pointer;transition:background .2s;
}
.toggle input:checked + .toggle-track{background:var(--orange);}
.toggle-track::before{
  content:'';position:absolute;width:18px;height:18px;
  border-radius:50%;background:#fff;top:3px;left:3px;
  transition:transform .2s;
}
.toggle input:checked + .toggle-track::before{transform:translateX(20px);}
.toggle-label{font-size:.82rem;color:var(--white-mid);}

/* Alert */
.alert-box{padding:.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-family:var(--font-m);font-size:.78rem;}
.alert-success{background:rgba(76,175,80,.08);border:1px solid rgba(76,175,80,.25);color:#66bb6a;}
.alert-error{background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.25);color:#ff6b6b;}

/* Views */
.view{display:none;}.view.active{display:block;}
.tab-btn{display:flex;align-items:center;gap:.5rem;padding:.6rem 1rem;border-radius:8px;color:var(--white-mid);transition:all .2s;width:100%;}
.tab-btn:hover{background:rgba(255,107,0,.08);color:var(--white);}
.tab-btn.active{background:rgba(255,107,0,.12);color:var(--orange);}

@media(max-width:768px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);}
  .main{margin-left:0;}
  .stats-grid{grid-template-columns:1fr 1fr;}
  .form-grid{grid-template-columns:1fr;}
}
</style>
</head>
<body>

<div class="layout">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">CS<span>.</span></div>

  <div style="padding:.75rem .75rem 0;">
    <div class="sidebar-label">Menu</div>
    <nav>
      <div class="tab-btn nav-item active" id="tab-overview" onclick="showView('overview',this)">
        <span class="nav-icon">📊</span> Overview
      </div>
      <div class="tab-btn nav-item" id="tab-add" onclick="showView('add',this)">
        <span class="nav-icon">➕</span> Add Project
      </div>
      <div class="tab-btn nav-item" id="tab-projects" onclick="showView('projects',this)">
        <span class="nav-icon">🗂</span> All Projects
      </div>
      <div class="tab-btn nav-item" id="tab-messages" onclick="showView('messages',this)">
        <span class="nav-icon">💬</span> Messages
        <?php if($totalMessages > 0): ?><span class="badge badge-feat"><?= $totalMessages ?></span><?php endif; ?>
      </div>
    </nav>
  </div>

  <div class="sidebar-footer">
    <div class="admin-info">
      <div class="admin-avatar">AD</div>
      <div>
        <div class="admin-name">Admin</div>
        <div class="admin-role">Administrator</div>
      </div>
    </div>
    <a href="logout.php" class="btn-logout">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Logout
    </a>
  </div>
</aside>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <div class="topbar-title" id="topbarTitle">Dashboard Overview</div>
    <div class="topbar-right">
      <a href="../index.html" target="_blank" class="btn-view-site">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        View Portfolio
      </a>
    </div>
  </div>

  <div class="content">
    <div id="alertBanner" style="display:none;"></div>

    <!-- ── OVERVIEW ── -->
    <div class="view active" id="view-overview">
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Published Projects</div>
          <div class="stat-val"><?= $totalProjects ?></div>
          <div class="stat-icon">🗂</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">New Messages</div>
          <div class="stat-val"><?= $totalMessages ?></div>
          <div class="stat-icon">💬</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Media Files</div>
          <div class="stat-val"><?= $totalMedia ?></div>
          <div class="stat-icon">🖼</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Views</div>
          <div class="stat-val"><?= number_format($totalViews) ?></div>
          <div class="stat-icon">👁</div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 320px;gap:1.5rem;">
        <div class="panel">
          <div class="panel-header">
            <div class="panel-title">Recent Projects</div>
            <div class="panel-actions">
              <button class="btn btn-primary btn-sm" onclick="showView('add',document.getElementById('tab-add'))">+ Add New</button>
            </div>
          </div>
          <div class="panel-body" style="padding:0;">
            <table class="proj-table">
              <thead>
                <tr><th>Project</th><th>Category</th><th>Status</th><th>Date</th><th>Actions</th></tr>
              </thead>
              <tbody>
                <?php foreach(array_slice($projects,0,6) as $p): ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:.75rem;">
                      <div class="proj-thumb-ph">◈</div>
                      <span style="font-size:.88rem;font-weight:600;"><?= htmlspecialchars($p['title']) ?></span>
                    </div>
                  </td>
                  <td><span style="font-size:.8rem;color:var(--white-mid);"><?= htmlspecialchars($p['category'] ?? '—') ?></span></td>
                  <td>
                    <span class="badge <?= $p['is_published'] ? 'badge-pub' : 'badge-draft' ?>">
                      <?= $p['is_published'] ? 'Published' : 'Draft' ?>
                    </span>
                    <?php if($p['is_featured']): ?><span class="badge badge-feat" style="margin-left:.25rem;">★ Featured</span><?php endif; ?>
                  </td>
                  <td style="font-size:.78rem;color:var(--grey-light);"><?= date('M j, Y', strtotime($p['created_at'])) ?></td>
                  <td>
                    <button class="btn btn-danger btn-sm" onclick="deleteProject(<?= $p['id'] ?>, this)">Delete</button>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($projects)): ?>
                <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--grey-light);font-family:var(--font-m);font-size:.8rem;">No projects yet. Add your first one!</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel">
          <div class="panel-header"><div class="panel-title">Recent Messages</div></div>
          <?php foreach(array_slice($messages,0,4) as $m): ?>
          <div class="msg-item">
            <div class="msg-avatar"><?= strtoupper(substr($m['name'],0,2)) ?></div>
            <div style="flex:1;min-width:0;">
              <div class="msg-name"><?= htmlspecialchars($m['name']) ?></div>
              <div class="msg-email"><?= htmlspecialchars($m['email']) ?></div>
              <div class="msg-preview"><?= htmlspecialchars($m['message']) ?></div>
            </div>
            <div class="msg-time"><?= date('M j', strtotime($m['created_at'])) ?></div>
          </div>
          <?php endforeach; ?>
          <?php if(empty($messages)): ?>
          <div style="padding:2rem;text-align:center;color:var(--grey-light);font-family:var(--font-m);font-size:.78rem;">No messages yet.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ── ADD PROJECT ── -->
    <div class="view" id="view-add">
      <div class="panel">
        <div class="panel-header"><div class="panel-title">Add New Project</div></div>
        <div class="panel-body">
          <form id="addProjectForm" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>"/>
            <div class="form-grid">
              <div class="form-g form-full">
                <label>Project Title *</label>
                <input type="text" name="title" placeholder="e.g. Nexus Brand Identity" required maxlength="200"/>
              </div>
              <div class="form-g">
                <label>Category</label>
                <select name="category_id">
                  <option value="">— Select category —</option>
                  <?php foreach($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-g">
                <label>Client Name</label>
                <input type="text" name="client_name" placeholder="e.g. Acme Corp" maxlength="150"/>
              </div>
              <div class="form-g form-full">
                <label>Description</label>
                <textarea name="description" rows="4" placeholder="Describe this project in detail…" maxlength="2000"></textarea>
              </div>
              <div class="form-g">
                <label>Project Date</label>
                <input type="date" name="project_date"/>
              </div>
              <div class="form-g">
                <label>Tags (comma separated)</label>
                <input type="text" name="tags" placeholder="branding, logo, identity"/>
              </div>
              <div class="form-g form-full">
                <div class="toggle-wrap">
                  <label class="toggle">
                    <input type="checkbox" name="is_featured" value="1"/>
                    <div class="toggle-track"></div>
                  </label>
                  <span class="toggle-label">Mark as Featured</span>
                  &nbsp;&nbsp;
                  <label class="toggle">
                    <input type="checkbox" name="is_published" value="1" checked/>
                    <div class="toggle-track"></div>
                  </label>
                  <span class="toggle-label">Publish immediately</span>
                </div>
              </div>

              <!-- Drop zone -->
              <div class="form-g form-full">
                <label>Media Files (images & videos)</label>
                <div class="dropzone" id="dropzone" onclick="document.getElementById('mediaFiles').click()">
                  <div class="dz-icon">🖼</div>
                  <div class="dz-title">DROP FILES HERE OR CLICK TO BROWSE</div>
                  <div class="dz-sub" style="font-size:.78rem;color:var(--grey-light);">
                    Images: JPG, PNG, WEBP, GIF, SVG — Videos: MP4, WEBM, MOV — Max 50 MB each
                  </div>
                  <input type="file" id="mediaFiles" name="media[]" multiple accept="image/*,video/mp4,video/webm,video/mov"/>
                </div>
                <div class="preview-grid" id="previewGrid"></div>
              </div>
            </div>

            <div style="margin-top:1.5rem;display:flex;gap:.75rem;flex-wrap:wrap;">
              <button type="submit" class="btn btn-primary" id="submitBtn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                Save Project
              </button>
              <button type="reset" class="btn btn-ghost" onclick="clearPreviews()">Clear Form</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- ── ALL PROJECTS ── -->
    <div class="view" id="view-projects">
      <div class="panel">
        <div class="panel-header">
          <div class="panel-title">All Projects</div>
          <div class="panel-actions">
            <button class="btn btn-primary btn-sm" onclick="showView('add',document.getElementById('tab-add'))">+ Add New</button>
          </div>
        </div>
        <div class="panel-body" style="padding:0;" id="allProjectsTable">
          <!-- Loaded via JS -->
        </div>
      </div>
    </div>

    <!-- ── MESSAGES ── -->
    <div class="view" id="view-messages">
      <div class="panel">
        <div class="panel-header"><div class="panel-title">Contact Messages</div></div>
        <div id="messagesContainer">
          <?php
          $allMsgs = $db->query('SELECT * FROM contacts ORDER BY created_at DESC LIMIT 50')->fetchAll();
          foreach($allMsgs as $m): ?>
          <div class="msg-item" style="padding:1.25rem 1.5rem;">
            <div class="msg-avatar"><?= strtoupper(substr($m['name'],0,2)) ?></div>
            <div style="flex:1;min-width:0;">
              <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.2rem;">
                <div class="msg-name"><?= htmlspecialchars($m['name']) ?></div>
                <?php if(!$m['is_read']): ?><span class="badge badge-feat" style="font-size:.58rem;">NEW</span><?php endif; ?>
              </div>
              <div class="msg-email"><?= htmlspecialchars($m['email']) ?></div>
              <?php if($m['subject']): ?><div style="font-size:.8rem;color:var(--orange);margin-bottom:.3rem;"><?= htmlspecialchars($m['subject']) ?></div><?php endif; ?>
              <div style="font-size:.85rem;color:var(--white-mid);line-height:1.6;"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
            </div>
            <div class="msg-time"><?= date('M j Y, H:i', strtotime($m['created_at'])) ?></div>
          </div>
          <?php endforeach; ?>
          <?php if(empty($allMsgs)): ?>
          <div style="padding:3rem;text-align:center;color:var(--grey-light);font-family:var(--font-m);font-size:.8rem;">No messages yet.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div><!-- /content -->
</div><!-- /main -->
</div><!-- /layout -->

<script>
// View switching
function showView(id, btn) {
  document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
  document.querySelectorAll('.tab-btn,.nav-item').forEach(b => b.classList.remove('active'));
  document.getElementById('view-' + id).classList.add('active');
  if (btn) btn.classList.add('active');
  const titles = {overview:'Dashboard Overview',add:'Add New Project',projects:'All Projects',messages:'Messages'};
  document.getElementById('topbarTitle').textContent = titles[id] || 'Dashboard';
  if (id === 'projects') loadAllProjects();
}

// Show alert
function showAlert(msg, type='success') {
  const el = document.getElementById('alertBanner');
  el.innerHTML = `<div class="alert-box alert-${type}">${msg}</div>`;
  el.style.display = 'block';
  setTimeout(() => el.style.display = 'none', 5000);
}

// Drop zone
const dz    = document.getElementById('dropzone');
const input = document.getElementById('mediaFiles');
const pg    = document.getElementById('previewGrid');
let   allFiles = [];

dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('drag'); });
dz.addEventListener('dragleave', () => dz.classList.remove('drag'));
dz.addEventListener('drop', e => {
  e.preventDefault(); dz.classList.remove('drag');
  handleFiles([...e.dataTransfer.files]);
});
input.addEventListener('change', () => handleFiles([...input.files]));

function handleFiles(files) {
  files.forEach(f => {
    if (!f.type.startsWith('image/') && !f.type.startsWith('video/')) return;
    allFiles.push(f);
    const div = document.createElement('div');
    div.className = 'preview-item';
    const isVideo = f.type.startsWith('video/');
    const src = URL.createObjectURL(f);
    div.innerHTML = isVideo
      ? `<video src="${src}" muted style="width:100%;height:100%;object-fit:cover;"></video><div class="preview-badge">VIDEO</div>`
      : `<img src="${src}" alt="${f.name}"/><div class="preview-badge">${(f.size/1024/1024).toFixed(1)}MB</div>`;
    const rm = document.createElement('div');
    rm.className = 'preview-remove'; rm.textContent = '✕';
    rm.addEventListener('click', () => {
      allFiles = allFiles.filter(ff => ff !== f);
      div.remove();
    });
    div.appendChild(rm);
    pg.appendChild(div);
  });
  // Build new FileList-like structure
  const dt = new DataTransfer();
  allFiles.forEach(f => dt.items.add(f));
  input.files = dt.files;
}

function clearPreviews() { pg.innerHTML = ''; allFiles = []; }

// Submit form
document.getElementById('addProjectForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = document.getElementById('submitBtn');
  btn.textContent = 'Saving…'; btn.disabled = true;

  const fd = new FormData(this);
  try {
    const res  = await fetch('save_project.php', { method:'POST', body:fd });
    const data = await res.json();
    if (data.success) {
      showAlert('✓ Project saved successfully!');
      this.reset(); clearPreviews();
      showView('overview', document.getElementById('tab-overview'));
    } else {
      showAlert(data.error || 'Failed to save.', 'error');
    }
  } catch(err) {
    showAlert('Network error. Check server connection.', 'error');
  } finally {
    btn.textContent = 'Save Project'; btn.disabled = false;
  }
});

// Load all projects
async function loadAllProjects() {
  const container = document.getElementById('allProjectsTable');
  container.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--grey-light);">Loading…</div>';
  try {
    const res  = await fetch('../api/projects.php?limit=100');
    const data = await res.json();
    const projects = data.projects || [];
    if (!projects.length) {
      container.innerHTML = '<div style="padding:2rem;text-align:center;color:var(--grey-light);font-family:var(--font-m);font-size:.8rem;">No projects found.</div>';
      return;
    }
    container.innerHTML = `<table class="proj-table">
      <thead><tr><th>Title</th><th>Category</th><th>Client</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
        ${projects.map(p => `
        <tr>
          <td style="font-size:.88rem;font-weight:600;">${p.title}</td>
          <td style="font-size:.8rem;color:var(--white-mid);">${p.category || '—'}</td>
          <td style="font-size:.8rem;color:var(--white-mid);">${p.client_name || '—'}</td>
          <td>
            <span class="badge ${p.is_published ? 'badge-pub' : 'badge-draft'}">${p.is_published ? 'Published' : 'Draft'}</span>
            ${p.is_featured ? '<span class="badge badge-feat" style="margin-left:.25rem;">★</span>' : ''}
          </td>
          <td style="font-size:.75rem;color:var(--grey-light);">${new Date(p.created_at).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'})}</td>
          <td><button class="btn btn-danger btn-sm" onclick="deleteProject(${p.id},this)">Delete</button></td>
        </tr>`).join('')}
      </tbody>
    </table>`;
  } catch {
    container.innerHTML = '<div style="padding:2rem;text-align:center;color:#ff6b6b;font-family:var(--font-m);font-size:.8rem;">Failed to load projects.</div>';
  }
}

// Delete project
async function deleteProject(id, btn) {
  if (!confirm('Delete this project and all its media? This cannot be undone.')) return;
  btn.textContent = '…'; btn.disabled = true;
  try {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('csrf_token', '<?= $csrf ?>');
    const res  = await fetch('delete_project.php', { method:'POST', body:fd });
    const data = await res.json();
    if (data.success) {
      showAlert('Project deleted.');
      btn.closest('tr').remove();
    } else {
      showAlert(data.error || 'Delete failed.', 'error');
      btn.textContent = 'Delete'; btn.disabled = false;
    }
  } catch {
    showAlert('Network error.', 'error');
    btn.textContent = 'Delete'; btn.disabled = false;
  }
}
</script>
</body>
</html>

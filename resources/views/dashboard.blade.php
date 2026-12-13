<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QA Studio — Desktop Workbench</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f3f4f6; color: #1f2937; }
        .container { max-width: 1280px; margin: 0 auto; padding: 24px; }
        header { background: #1a3c5a; color: #fff; padding: 18px 24px; border-radius: 8px 8px 0 0; margin-bottom: 20px; }
        header h1 { font-size: 24px; font-weight: 700; }
        header p { opacity: 0.9; font-size: 13px; margin-top: 4px; }
        .tabs { display: flex; flex-wrap: wrap; gap: 8px; background: #e5e7eb; border-radius: 8px; padding: 4px; margin-bottom: 20px; }
        .tab { padding: 10px 18px; border: none; background: transparent; cursor: pointer; border-radius: 6px; font-size: 14px; font-weight: 500; color: #4b5563; transition: all 0.2s; }
        .tab.active { background: #fff; color: #1a3c5a; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .tab-content { display: none; background: #fff; border-radius: 8px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .tab-content.active { display: block; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 20px; margin-top: 16px; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .card h3 { font-size: 16px; font-weight: 600; margin-bottom: 12px; color: #1a3c5a; }
        .card p { font-size: 13px; color: #6b7280; line-height: 1.5; }
        .notice { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 6px; font-size: 13px; margin-top: 8px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 8px; }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
        th { font-weight: 600; color: #374151; }
        .btn { background: #1a3c5a; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 500; }
        .btn:hover { background: #15334c; }
        .btn-secondary { background: #e5e7eb; color: #374151; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px; text-decoration: none; display: inline-block; }
        .btn-secondary:hover { background: #d1d5db; }
        .btn-danger { background: #dc2626; color: #fff; border: none; padding: 6px 10px; border-radius: 6px; cursor: pointer; font-size: 12px; }
        .btn-danger:hover { background: #b91c1c; }
        .status-indicator { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; }
        .status-ok { background: #10b981; }
        .status-err { background: #ef4444; }
        pre { background: #f3f4f6; padding: 12px; border-radius: 6px; font-size: 12px; overflow-x: auto; white-space: pre-wrap; }
        .mt-8 { margin-top: 8px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; color: #374151; }
        .form-group input, .form-group select { width: 100%; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #1a3c5a; }
        .dropzone { border: 2px dashed #cbd5e1; border-radius: 8px; padding: 14px; text-align: center; color: #64748b; font-size: 13px; cursor: pointer; margin-bottom: 10px; }
        .dropzone.dragover { border-color: #1a3c5a; background: #f8fafc; }
        .log-output { background: #1e293b; color: #e2e8f0; padding: 12px; border-radius: 6px; font-family: 'Consolas', monospace; font-size: 12px; max-height: 240px; overflow-y: auto; margin-top: 10px; white-space: pre-wrap; }
        .preview-box { border: 1px solid #e5e7eb; border-radius: 8px; min-height: 240px; display: flex; align-items: center; justify-content: center; color: #6b7280; padding: 12px; overflow: auto; background: #f8fafc; }
        .preview-box svg { max-width: 100%; height: auto; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>KYC & AI Media Studio — Admin Dashboard</h1>
            <p>Legitimate Admin Panel · Users · KYC Status · AI Video Jobs · Laravel 12 Backend</p>
            <div style="margin-top:10px; display:flex; gap:10px; align-items:center;">
                <span style="opacity:0.9; font-size:13px;">
                    Signed in as <strong><?= e(Auth::user()?->name ?? 'User') ?></strong>
                    (<?= e(Auth::user()?->role ?? 'user') ?>)
                </span>
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn" style="padding:6px 12px; font-size:12px;">Sign out</button>
                </form>
            </div>
        </header>

        <div class="tabs">
            <button class="tab active" onclick="openTab(event, 'devices')">Devices (AVD)</button>
            <button class="tab" onclick="openTab(event, 'video-builder')">Video Builder</button>
            <button class="tab" onclick="openTab(event, 'qa-fixtures')">QA IDs &amp; Document Fixtures</button>
            <button class="tab" onclick="openTab(event, 'settings')">Settings</button>
            <button class="tab" onclick="openTab(event, 'admin')">Admin</button>
        </div>

        <!-- Devices Tab -->
        <div id="devices" class="tab-content active">
            <h3>Android Emulator (AVD) Manager</h3>
            <p>Provision AVDs from profiles, start/stop emulators, install test APKs, and capture adb logcat.</p>

            <div class="grid">
                <div class="card">
                    <h3>Binary Health</h3>
                    <div id="devices-doctor"><pre>Checking...</pre></div>
                    <button class="btn mt-8" onclick="checkDevicesDoctor()">Run Doctor Check</button>
                </div>

                <div class="card">
                    <h3>Available AVDs &amp; Connected Devices</h3>
                    <table id="devices-table">
                        <thead>
                            <tr><th>Name</th><th>Status</th><th>Serial</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4">Loading devices...</td></tr>
                        </tbody>
                    </table>
                    <button class="btn-secondary mt-8" onclick="loadDevices()">Refresh Devices</button>
                </div>

                <div class="card">
                    <h3>Provision AVD from Config</h3>
                    <div class="form-group">
                        <label>Config Profile (virtual-device/avd-configs/)</label>
                        <select id="avd-config-select"></select>
                    </div>
                    <div class="form-group">
                        <label>Custom AVD Name (optional)</label>
                        <input type="text" id="avd-create-name" placeholder="Leave blank to use profile name">
                    </div>
                    <button class="btn mt-8" onclick="createAvdFromConfig()">Create AVD</button>
                </div>

                <div class="card">
                    <h3>Start AVD</h3>
                    <div class="form-group">
                        <label>AVD Name</label>
                        <input type="text" id="avd-name" value="pixel_api35_qa">
                    </div>
                    <div class="form-group">
                        <label>Boot Snapshot (optional)</label>
                        <input type="text" id="avd-snapshot" placeholder="e.g. default_boot">
                    </div>
                    <div class="row-2">
                        <div class="form-group">
                            <label>GPU Mode</label>
                            <select id="avd-gpu">
                                <option value="host">host</option>
                                <option value="auto">auto</option>
                                <option value="swiftshader_indirect">swiftshader_indirect</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>RAM (MB)</label>
                            <input type="number" id="avd-ram" value="2048" min="512" max="16384">
                        </div>
                    </div>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#4b5563;">
                        <input type="checkbox" id="avd-headless"> Headless (-no-window)
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#4b5563; margin-top:4px;">
                        <input type="checkbox" id="avd-wipe"> Wipe data
                    </label>
                    <button class="btn mt-8" onclick="startAvd()">Start AVD</button>
                </div>

                <div class="card">
                    <h3>Install &amp; Launch APK</h3>
                    <div class="form-group">
                        <label>Device Serial</label>
                        <input type="text" id="install-serial" placeholder="emulator-5554">
                    </div>
                    <div class="form-group">
                        <label>Quick-Pick APK (virtual-device/snapshots/)</label>
                        <select id="snapshot-apk-select" onchange="if(this.value) document.getElementById('install-apk').value = this.value">
                            <option value="">-- Select APK in snapshots/ --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>APK Path</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="install-apk" placeholder="C:\path\to\app.apk">
                            <button type="button" class="btn-secondary electron-only" style="display:none; white-space:nowrap;" onclick="pickDesktopFile('install-apk', [{name:'Android APK', extensions:['apk']}])">Browse</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Package / Activity</label>
                        <input type="text" id="install-pkg" placeholder="com.example.app/.MainActivity">
                    </div>
                    <button class="btn mt-8" onclick="installApk()">Install &amp; Launch</button>
                </div>

                <div class="card">
                    <h3>Logcat Viewer</h3>
                    <div class="form-group">
                        <label>Device Serial</label>
                        <input type="text" id="logcat-serial" placeholder="emulator-5554">
                    </div>
                    <div class="form-group">
                        <label>Tag Filter (optional)</label>
                        <input type="text" id="logcat-filter" placeholder="e.g. ReactNativeJS">
                    </div>
                    <button class="btn mt-8" onclick="streamLogs()">Capture Logcat</button>
                    <div id="logcat-output" class="log-output">No logs captured yet.</div>
                </div>
            </div>
        </div>

        <!-- Video Builder Tab -->
        <div id="video-builder" class="tab-content">
            <h3>Image-to-Video Pipeline (FFmpeg)</h3>
            <p>Convert PNG/JPEG/WebP images into H.264 .mp4 videos (slideshows or Ken Burns motion) with optional background audio.</p>

            <div class="grid">
                <div class="card">
                    <h3>Configure Render</h3>
                    <div id="video-dropzone" class="dropzone" onclick="document.getElementById('video-files').click()">
                        Click or drag &amp; drop PNG / JPEG / WebP images here
                        <input type="file" id="video-files" multiple accept=".png,.jpg,.jpeg,.webp" style="display:none" onchange="uploadVideoImages(this.files)">
                    </div>
                    <div id="video-staged-list" style="font-size:12px; color:#475569; margin-bottom:10px;">No images staged.</div>

                    <div class="row-2">
                        <div class="form-group">
                            <label>Mode</label>
                            <select id="video-mode">
                                <option value="slideshow">Slideshow (concat / xfade)</option>
                                <option value="ken_burns">Motion (Ken Burns zoompan)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Resolution</label>
                            <select id="video-resolution">
                                <option value="1280x720">1280x720 (16:9)</option>
                                <option value="1080x1920">1080x1920 (9:16)</option>
                                <option value="1920x1080">1920x1080 (Full HD)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row-2">
                        <div class="form-group">
                            <label>Seconds per Image</label>
                            <input type="number" id="video-duration" value="5" min="1" max="60">
                        </div>
                        <div class="form-group">
                            <label>Transition</label>
                            <select id="video-transition">
                                <option value="fade">fade</option>
                                <option value="dissolve">dissolve</option>
                                <option value="wipeleft">wipeleft</option>
                                <option value="wiperight">wiperight</option>
                                <option value="none">none</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Upload Background Audio (optional: mp3, wav, aac, m4a)</label>
                        <input type="file" id="video-audio-file" accept=".mp3,.wav,.aac,.m4a,.ogg" onchange="uploadAudioFile(this.files[0])">
                    </div>
                    <div class="form-group">
                        <label>Audio Path (auto-filled on upload or enter local path)</label>
                        <input type="text" id="video-audio" placeholder="Optional path to audio file">
                    </div>
                    <button class="btn mt-8" onclick="queueVideoRender()">Queue Render</button>
                </div>

                <div class="card">
                    <h3>Render Status &amp; Preview</h3>
                    <div id="video-status"><pre>Idle.</pre></div>
                    <div id="video-progress" style="height:10px; background:#e5e7eb; border-radius:5px; margin-top:10px; overflow:hidden; display:none;">
                        <div id="video-progress-bar" style="height:100%; width:0%; background:#1a3c5a; transition: width 0.3s;"></div>
                    </div>
                    <div id="video-player-wrap" style="margin-top:12px; display:none;">
                        <video id="video-player" controls style="width:100%; border-radius:6px; background:#000;"></video>
                    </div>
                </div>

                <div class="card">
                    <h3>Completed Renders</h3>
                    <table id="renders-table">
                        <thead>
                            <tr><th>Name</th><th>Size</th><th>Created</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4">Loading renders...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <h3>Render Job History (SQLite) &amp; FFmpeg Doctor</h3>
                    <div id="video-doctor"><pre>Checking...</pre></div>
                    <button class="btn-secondary mt-8" onclick="checkVideoDoctor()">Check FFmpeg</button>
                    <table id="video-history-table" style="margin-top:12px;">
                        <thead>
                            <tr><th>Output</th><th>Mode</th><th>Status</th><th>Progress</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4">Loading history...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Admin Tab -->
        <div id="admin" class="tab-content">
            <h3>Admin Dashboard — KYC &amp; AI Media Studio</h3>
            <p>Review registered users, KYC verification statuses, AI video-generation jobs, and recent activity history.</p>

            <div class="grid">
                <div class="card">
                    <h3>System Stats</h3>
                    <div id="admin-stats"><pre>Loading stats...</pre></div>
                    <button class="btn-secondary mt-8" onclick="loadAdminData()">Refresh Admin Data</button>
                </div>

                <div class="card">
                    <h3>Recent Activity History</h3>
                    <table id="admin-activity-table">
                        <thead><tr><th>Type</th><th>Actor</th><th>Summary</th><th>Time</th></tr></thead>
                        <tbody><tr><td colspan="4">Loading activity...</td></tr></tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-8">
                <h3>Registered Users</h3>
                <div class="row-2">
                    <div class="form-group">
                        <input type="text" id="admin-users-search" placeholder="Search users by name or email..." oninput="loadAdminUsers()">
                    </div>
                </div>
                <table id="admin-users-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Joined</th></tr></thead>
                    <tbody><tr><td colspan="6">Loading users...</td></tr></tbody>
                </table>
            </div>

            <div class="grid mt-8">
                <div class="card">
                    <h3>KYC Verifications</h3>
                    <div class="row-2">
                        <div class="form-group">
                            <input type="text" id="admin-kyc-search" placeholder="Search user or reference..." oninput="loadAdminVerifications()">
                        </div>
                        <div class="form-group">
                            <select id="admin-kyc-status" onchange="loadAdminVerifications()">
                                <option value="">All statuses</option>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="needs_attention">Needs attention</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                    </div>
                    <table id="admin-kyc-table">
                        <thead><tr><th>User</th><th>Reference</th><th>Status</th><th>Reviewed</th></tr></thead>
                        <tbody><tr><td colspan="4">Loading verifications...</td></tr></tbody>
                    </table>
                </div>

                <div class="card">
                    <h3>AI Video Jobs</h3>
                    <div class="row-2">
                        <div class="form-group">
                            <input type="text" id="admin-jobs-search" placeholder="Search user or job ID..." oninput="loadAdminVideoJobs()">
                        </div>
                        <div class="form-group">
                            <select id="admin-jobs-status" onchange="loadAdminVideoJobs()">
                                <option value="">All statuses</option>
                                <option value="processing">Processing</option>
                                <option value="completed">Completed</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                    </div>
                    <table id="admin-jobs-table">
                        <thead><tr><th>User</th><th>Job ID</th><th>Preset</th><th>Status</th></tr></thead>
                        <tbody><tr><td colspan="4">Loading jobs...</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- QA Fixtures Tab -->
        <div id="qa-fixtures" class="tab-content">
            <h3>Synthetic QA IDs, Driver's Licenses &amp; Document Fixtures</h3>
            <div class="notice">
                <strong>QA TEST CARD — NOT A VALID DOCUMENT:</strong> All generated ID cards, driver's licenses, and document pages are generic, non-country fictional placeholders with a mandatory full-canvas diagonal watermark for UI layout, upload-flow, and OCR pipeline testing only.
            </div>

            <div class="grid">
                <div class="card">
                    <h3>Fixture Studio Builder</h3>
                    <div class="form-group">
                        <label>Document / Card Template (Non-Country)</label>
                        <select id="fixture-type" onchange="updateFixtureDefaults()">
                            <option value="id_card">Generic QA ID Card</option>
                            <option value="drivers_license">Generic QA Driver's License</option>
                            <option value="passport_id">Generic QA Passport ID</option>
                            <option value="document">Generic QA Document Page</option>
                            <option value="verification">QA Verification Card</option>
                        </select>
                    </div>
                    <div class="row-2">
                        <div class="form-group">
                            <label>Reference ID</label>
                            <input type="text" id="fixture-id" value="QA-ID-000123">
                        </div>
                        <div class="form-group">
                            <label>Sample Name</label>
                            <input type="text" id="fixture-name" value="QA Test User">
                        </div>
                    </div>
                    <div class="row-2">
                        <div class="form-group">
                            <label>Sample DOB (Test)</label>
                            <input type="text" id="fixture-dob" value="1990-01-15">
                        </div>
                        <div class="form-group">
                            <label>Classes / Division / Category</label>
                            <input type="text" id="fixture-detail" value="QA Sandbox Division">
                        </div>
                    </div>
                    <div class="row-2">
                        <div class="form-group">
                            <label>Test Issue Date</label>
                            <input type="text" id="fixture-issued" value="2026-01-01">
                        </div>
                        <div class="form-group">
                            <label>Test Expiry Date</label>
                            <input type="text" id="fixture-expiry" value="2030-01-01">
                        </div>
                    </div>
                    <div class="row-2">
                        <div class="form-group">
                            <label>Theme Color</label>
                            <select id="fixture-color">
                                <option value="#1e3a8a">Navy Blue</option>
                                <option value="#0f766e">Teal</option>
                                <option value="#4c1d95">Deep Violet</option>
                                <option value="#334155">Slate</option>
                                <option value="#1a3c5a">QA Studio Blue</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Export Format</label>
                            <select id="fixture-format">
                                <option value="svg">SVG (Vector)</option>
                                <option value="png">PNG (requires ext-gd)</option>
                                <option value="jpeg">JPEG (requires ext-gd)</option>
                            </select>
                        </div>
                    </div>
                    <button class="btn mt-8" onclick="generateFixture()">Generate Watermarked Fixture</button>
                </div>

                <div class="card">
                    <h3>Live Fixture Preview</h3>
                    <div id="fixture-preview" class="preview-box">
                        No fixture generated yet.
                    </div>
                </div>

                <div class="card">
                    <h3>Saved Fixtures</h3>
                    <table id="fixtures-table">
                        <thead>
                            <tr><th>Name</th><th>Size</th><th>Created</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="4">Loading fixtures...</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="card">
                    <h3>Template Guardrails</h3>
                    <ul style="list-style: disc; padding-left: 20px; font-size: 13px; color: #4b5563; line-height: 1.6;">
                        <li>Strictly non-country, fictional sandbox layouts (no jurisdiction or authority).</li>
                        <li>Supports generic ID cards, driver's licenses, document pages, and verification cards.</li>
                        <li>No official seals, holograms, or ICAO MRZ check-digit generators.</li>
                        <li>Permanent diagonal watermark: "QA TEST CARD — NOT A VALID DOCUMENT".</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Settings Tab -->
        <div id="settings" class="tab-content">
            <h3>Settings &amp; Binary Configuration</h3>
            <p>Configure paths to adb, emulator, ffmpeg, and run binary health checks.</p>

            <div class="grid">
                <div class="card">
                    <h3>Tool Paths</h3>
                    <div class="form-group">
                        <label>adb Path</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="setting-adb" value="adb">
                            <button type="button" class="btn-secondary electron-only" style="display:none; white-space:nowrap;" onclick="pickDesktopFile('setting-adb', [{name:'Executable', extensions:['exe','*']}])">Browse</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>emulator Path</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="setting-emulator" value="emulator">
                            <button type="button" class="btn-secondary electron-only" style="display:none; white-space:nowrap;" onclick="pickDesktopFile('setting-emulator', [{name:'Executable', extensions:['exe','*']}])">Browse</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>ffmpeg Path</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="setting-ffmpeg" value="ffmpeg">
                            <button type="button" class="btn-secondary electron-only" style="display:none; white-space:nowrap;" onclick="pickDesktopFile('setting-ffmpeg', [{name:'Executable', extensions:['exe','*']}])">Browse</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>ANDROID_HOME</label>
                        <div style="display:flex; gap:6px;">
                            <input type="text" id="setting-android-home" placeholder="e.g. C:\Users\Name\AppData\Local\Android\Sdk">
                            <button type="button" class="btn-secondary electron-only" style="display:none; white-space:nowrap;" onclick="pickDesktopFolder('setting-android-home')">Browse</button>
                        </div>
                    </div>
                    <button class="btn mt-8" onclick="saveSettings()">Save Settings</button>
                </div>

                <div class="card">
                    <h3>Binary Health Checks</h3>
                    <table id="settings-doctor">
                        <thead>
                            <tr><th>Binary</th><th>Status</th><th>Version / Path</th></tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="3">Running checks...</td></tr>
                        </tbody>
                    </table>
                    <button class="btn mt-8" onclick="checkAllDoctor()">Run All Checks</button>
                </div>

                <div class="card">
                    <h3>About QA Studio</h3>
                    <p>Legitimate desktop QA and media-processing suite.</p>
                    <ul style="list-style: disc; padding-left: 20px; font-size: 13px; color: #4b5563; margin-top: 8px; line-height: 1.6;">
                        <li>Laravel 12 + NativePHP Desktop with SQLite storage.</li>
                        <li>Android SDK / AVD management via adb &amp; emulator.</li>
                        <li>FFmpeg image-to-video slideshow &amp; Ken Burns pipeline.</li>
                        <li>Generic, non-country synthetic QA ID / License / Document fixtures.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        let stagedImagePaths = [];
        let renderPollTimer = null;

        function openTab(evt, tabName) {
            var i, tabcontent, tablinks;
            try {
                tabcontent = document.getElementsByClassName("tab-content");
                for (i = 0; i < tabcontent.length; i++) {
                    tabcontent[i].style.display = "none";
                    tabcontent[i].classList.remove("active");
                }
                tablinks = document.getElementsByClassName("tab");
                for (i = 0; i < tablinks.length; i++) {
                    tablinks[i].classList.remove("active");
                }
                var target = document.getElementById(tabName);
                if (target) {
                    target.style.display = "block";
                    target.classList.add("active");
                }
                if (evt && evt.currentTarget) {
                    evt.currentTarget.classList.add("active");
                }
            } catch (e) {
                console.error("openTab error:", e);
            }
        }

        function updateFixtureDefaults() {
            const type = document.getElementById('fixture-type').value;
            const idInput = document.getElementById('fixture-id');
            const detailInput = document.getElementById('fixture-detail');
            if (type === 'drivers_license') {
                idInput.value = 'QA-DL-000123';
                detailInput.value = 'Class A, B (Test)';
                document.getElementById('fixture-color').value = '#0f766e';
            } else if (type === 'passport_id') {
                idInput.value = 'QA-PASS-000123';
                detailInput.value = 'QA Sandbox Booklet (Non-Official)';
                document.getElementById('fixture-color').value = '#4c1d95';
            } else if (type === 'document') {
                idInput.value = 'QA-DOC-000123';
                detailInput.value = 'General QA Document';
                document.getElementById('fixture-color').value = '#334155';
            } else if (type === 'id_card') {
                idInput.value = 'QA-ID-000123';
                detailInput.value = 'QA Sandbox Division';
                document.getElementById('fixture-color').value = '#1e3a8a';
            } else {
                idInput.value = 'QA-000123';
                detailInput.value = 'Verification Fixture';
                document.getElementById('fixture-color').value = '#1a3c5a';
            }
        }

        async function checkDevicesDoctor() {
            const res = await fetch('/api/devices/doctor');
            const data = await res.json();
            document.getElementById('devices-doctor').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
        }

        async function loadAvdConfigsAndSnapshots() {
            const cfgRes = await fetch('/api/devices/configs');
            const configs = await cfgRes.json();
            const cfgSelect = document.getElementById('avd-config-select');
            cfgSelect.innerHTML = '';
            configs.forEach(c => {
                cfgSelect.innerHTML += `<option value="${c}">${c}</option>`;
            });

            const snapRes = await fetch('/api/devices/snapshots');
            const snapData = await snapRes.json();
            const apkSelect = document.getElementById('snapshot-apk-select');
            apkSelect.innerHTML = '<option value="">-- Select APK in snapshots/ --</option>';
            (snapData.apks || []).forEach(a => {
                apkSelect.innerHTML += `<option value="${a.path}">${a.name}</option>`;
            });
        }

        async function createAvdFromConfig() {
            const config = document.getElementById('avd-config-select').value;
            const name = document.getElementById('avd-create-name').value || null;
            const res = await fetch('/api/devices/create', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({config, name})
            });
            const data = await res.json();
            alert(JSON.stringify(data, null, 2));
            loadDevices();
        }

        async function loadDevices() {
            const res = await fetch('/api/devices');
            const data = await res.json();
            const tbody = document.querySelector('#devices-table tbody');
            tbody.innerHTML = '';
            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No AVDs found.</td></tr>';
                return;
            }
            data.forEach(d => {
                const isUp = d.status === 'device';
                const statusClass = isUp ? 'status-ok' : 'status-err';
                const stopBtn = d.serial ? `<button class="btn-danger" onclick="stopAvd('${d.serial}')">Stop</button>` : '-';
                tbody.innerHTML += `
                    <tr>
                        <td>${d.name}</td>
                        <td><span class="status-indicator ${statusClass}"></span>${d.status}</td>
                        <td>${d.serial || '-'}</td>
                        <td>${stopBtn}</td>
                    </tr>`;
            });
        }

        async function startAvd() {
            const name = document.getElementById('avd-name').value;
            const snapshot = document.getElementById('avd-snapshot').value || null;
            const headless = document.getElementById('avd-headless').checked;
            const gpu = document.getElementById('avd-gpu').value;
            const ram = parseInt(document.getElementById('avd-ram').value, 10) || 2048;
            const wipe = document.getElementById('avd-wipe').checked;

            const res = await fetch('/api/devices/start', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({name, snapshot, headless, gpu, ram, wipe})
            });
            const data = await res.json();
            alert(JSON.stringify(data, null, 2));
            loadDevices();
        }

        async function stopAvd(serial) {
            const res = await fetch('/api/devices/stop', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({serial})
            });
            const data = await res.json();
            alert(JSON.stringify(data, null, 2));
            loadDevices();
        }

        async function installApk() {
            const serial = document.getElementById('install-serial').value;
            const apk = document.getElementById('install-apk').value;
            const pkg = document.getElementById('install-pkg').value;

            const res = await fetch('/api/devices/install', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({serial, apkPath: apk, package: pkg})
            });
            const data = await res.json();
            alert(JSON.stringify(data, null, 2));
        }

        async function streamLogs() {
            const serial = document.getElementById('logcat-serial').value;
            const filter = document.getElementById('logcat-filter').value || null;
            const output = document.getElementById('logcat-output');
            output.textContent = 'Capturing logcat...';

            const res = await fetch('/api/devices/logs', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({serial, filter})
            });
            const data = await res.json();
            output.textContent = data.success ? (data.logs || '(empty)') : JSON.stringify(data, null, 2);
        }

        async function uploadVideoImages(files) {
            if (!files || files.length === 0) return;
            const formData = new FormData();
            for (const file of files) {
                formData.append('images[]', file);
            }
            const res = await fetch('/api/video/upload-batch', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                stagedImagePaths = data.paths;
                document.getElementById('video-staged-list').textContent = `${data.count} image(s) staged for render.`;
            } else {
                alert(JSON.stringify(data, null, 2));
            }
        }

        async function uploadAudioFile(file) {
            if (!file) return;
            const formData = new FormData();
            formData.append('audio', file);
            const res = await fetch('/api/video/upload-audio', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                document.getElementById('video-audio').value = data.path;
            } else {
                alert(JSON.stringify(data, null, 2));
            }
        }

        async function queueVideoRender() {
            if (stagedImagePaths.length === 0) {
                alert('Please upload/stage at least one PNG, JPEG, or WebP image first.');
                return;
            }
            const mode = document.getElementById('video-mode').value;
            const resolution = document.getElementById('video-resolution').value;
            const duration = parseFloat(document.getElementById('video-duration').value);
            const transition = document.getElementById('video-transition').value;
            const audio = document.getElementById('video-audio').value || null;

            const res = await fetch('/api/video/render', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({
                    images: stagedImagePaths,
                    mode,
                    resolution,
                    durationPerImage: duration,
                    transition,
                    audioPath: audio
                })
            });
            const data = await res.json();
            document.getElementById('video-status').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
            if (data.render_id) {
                document.getElementById('video-progress').style.display = 'block';
                pollRenderStatus(data.render_id);
            }
        }

        function pollRenderStatus(renderId) {
            if (renderPollTimer) clearInterval(renderPollTimer);
            renderPollTimer = setInterval(async () => {
                const res = await fetch(`/api/video/status/${renderId}`);
                if (!res.ok) return;
                const data = await res.json();
                document.getElementById('video-status').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                document.getElementById('video-progress-bar').style.width = (data.progress || 0) + '%';
                if (data.status === 'completed' || data.status === 'failed') {
                    clearInterval(renderPollTimer);
                    renderPollTimer = null;
                    loadRenders();
                    loadVideoHistory();
                    if (data.status === 'completed' && data.output_name) {
                        previewRender(data.output_name);
                    }
                }
            }, 1500);
        }

        function previewRender(filename) {
            const wrap = document.getElementById('video-player-wrap');
            const player = document.getElementById('video-player');
            player.src = '/api/video/preview/' + encodeURIComponent(filename);
            wrap.style.display = 'block';
        }

        async function checkVideoDoctor() {
            const res = await fetch('/api/video/doctor');
            const data = await res.json();
            document.getElementById('video-doctor').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
        }

        async function loadRenders() {
            const res = await fetch('/api/video/renders');
            const data = await res.json();
            const tbody = document.querySelector('#renders-table tbody');
            tbody.innerHTML = '';
            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No renders yet.</td></tr>';
                return;
            }
            data.forEach(r => {
                tbody.innerHTML += `<tr><td>${r.name}</td><td>${r.size} bytes</td><td>${r.created}</td><td><button class="btn-secondary" onclick="previewRender('${r.name}')">Preview</button> <a class="btn-secondary" href="${r.download_url}">Download</a></td></tr>`;
            });
        }

        async function loadVideoHistory() {
            const res = await fetch('/api/video/history');
            const data = await res.json();
            const tbody = document.querySelector('#video-history-table tbody');
            tbody.innerHTML = '';
            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No render jobs recorded yet.</td></tr>';
                return;
            }
            data.forEach(h => {
                tbody.innerHTML += `<tr><td>${h.output_name}</td><td>${h.mode}</td><td>${h.status}</td><td>${h.progress}%</td></tr>`;
            });
        }

        async function generateFixture() {
            const payload = {
                id: document.getElementById('fixture-id').value,
                name: document.getElementById('fixture-name').value,
                type: document.getElementById('fixture-type').value,
                dob: document.getElementById('fixture-dob').value,
                detail: document.getElementById('fixture-detail').value,
                issued_date: document.getElementById('fixture-issued').value,
                expiry_date: document.getElementById('fixture-expiry').value,
                accent_color: document.getElementById('fixture-color').value,
                format: document.getElementById('fixture-format').value,
            };

            const res = await fetch('/api/fixtures/generate', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            const preview = document.getElementById('fixture-preview');
            if (data.svg) {
                preview.innerHTML = data.svg;
            } else if (data.download_url && data.success) {
                preview.innerHTML = `<img src="${data.download_url}" alt="QA Fixture" style="max-width:100%; border-radius:6px;">`;
            } else {
                preview.innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
            }
            loadFixtures();
        }

        async function deleteFixture(filename) {
            const res = await fetch('/api/fixtures/' + encodeURIComponent(filename), { method: 'DELETE' });
            if (res.ok) {
                loadFixtures();
            }
        }

        async function loadFixtures() {
            const res = await fetch('/api/fixtures');
            const data = await res.json();
            const tbody = document.querySelector('#fixtures-table tbody');
            tbody.innerHTML = '';
            if (!data || data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No fixtures yet.</td></tr>';
                return;
            }
            data.forEach(f => {
                tbody.innerHTML += `<tr><td>${f.name}</td><td>${f.size} bytes</td><td>${f.created}</td><td><a class="btn-secondary" href="${f.download_url}">Download</a> <button class="btn-danger" onclick="deleteFixture('${f.name}')">Delete</button></td></tr>`;
            });
        }

        async function loadSettings() {
            const res = await fetch('/api/settings');
            const data = await res.json();
            document.getElementById('setting-adb').value = data.adb || 'adb';
            document.getElementById('setting-emulator').value = data.emulator || 'emulator';
            document.getElementById('setting-ffmpeg').value = data.ffmpeg || 'ffmpeg';
            document.getElementById('setting-android-home').value = data.android_home || '';
        }

        async function saveSettings() {
            const payload = {
                adb: document.getElementById('setting-adb').value,
                emulator: document.getElementById('setting-emulator').value,
                ffmpeg: document.getElementById('setting-ffmpeg').value,
                android_home: document.getElementById('setting-android-home').value,
            };
            const res = await fetch('/api/settings', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            alert(data.message || 'Settings saved.');
            checkAllDoctor();
        }

        async function checkAllDoctor() {
            const res = await fetch('/api/settings/doctor');
            const data = await res.json();
            const tbody = document.querySelector('#settings-doctor tbody');
            tbody.innerHTML = '';
            Object.entries(data).forEach(([key, val]) => {
                const ok = val.ok !== false;
                const detail = val.version || val.path || '-';
                tbody.innerHTML += `<tr><td>${key}</td><td><span class="status-indicator ${ok ? 'status-ok' : 'status-err'}"></span>${ok ? 'OK' : 'MISSING'}</td><td>${detail}</td></tr>`;
            });
        }

        const dropzone = document.getElementById('video-dropzone');
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            uploadVideoImages(e.dataTransfer.files);
        });

        async function pickDesktopFile(inputId, filters) {
            if (!window.qaDesktop) return;
            const picked = await window.qaDesktop.pickFile(filters);
            if (picked) document.getElementById(inputId).value = picked;
        }

        async function pickDesktopFolder(inputId) {
            if (!window.qaDesktop) return;
            const picked = await window.qaDesktop.pickDirectory();
            if (picked) document.getElementById(inputId).value = picked;
        }

        if (window.qaDesktop && window.qaDesktop.isElectron) {
            document.querySelectorAll('.electron-only').forEach(el => {
                el.style.display = 'inline-block';
            });
        }

        async function loadAdminStats() {
            const res = await fetch('/admin-api/stats', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) {
                document.getElementById('admin-stats').innerHTML = '<pre>Admin role required.</pre>';
                return;
            }
            const data = await res.json();
            document.getElementById('admin-stats').innerHTML = '<pre>' + JSON.stringify(data.stats, null, 2) + '</pre>';
        }

        async function loadAdminUsers() {
            const q = encodeURIComponent(document.getElementById('admin-users-search')?.value || '');
            const res = await fetch(`/admin-api/users?search=${q}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const tbody = document.querySelector('#admin-users-table tbody');
            tbody.innerHTML = '';
            if (!data.users || data.users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6">No users found.</td></tr>';
                return;
            }
            data.users.forEach(u => {
                tbody.innerHTML += `<tr><td>${u.id}</td><td>${u.name}</td><td>${u.email}</td><td>${u.phone || '-'}</td><td>${u.role}</td><td>${u.created_at.slice(0, 10)}</td></tr>`;
            });
        }

        async function loadAdminVerifications() {
            const q = encodeURIComponent(document.getElementById('admin-kyc-search')?.value || '');
            const status = encodeURIComponent(document.getElementById('admin-kyc-status')?.value || '');
            const res = await fetch(`/admin-api/verifications?search=${q}&status=${status}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const tbody = document.querySelector('#admin-kyc-table tbody');
            tbody.innerHTML = '';
            if (!data.verifications || data.verifications.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No verification sessions found.</td></tr>';
                return;
            }
            data.verifications.forEach(v => {
                tbody.innerHTML += `<tr><td>${v.user_name || '-'}</td><td>${v.provider_reference_id || v.applicant_id || '-'}</td><td>${v.status}</td><td>${v.reviewed_at ? v.reviewed_at.slice(0, 19) : '-'}</td></tr>`;
            });
        }

        async function loadAdminVideoJobs() {
            const q = encodeURIComponent(document.getElementById('admin-jobs-search')?.value || '');
            const status = encodeURIComponent(document.getElementById('admin-jobs-status')?.value || '');
            const res = await fetch(`/admin-api/video-jobs?search=${q}&status=${status}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const tbody = document.querySelector('#admin-jobs-table tbody');
            tbody.innerHTML = '';
            if (!data.video_jobs || data.video_jobs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No video jobs found.</td></tr>';
                return;
            }
            data.video_jobs.forEach(j => {
                tbody.innerHTML += `<tr><td>${j.user_name || '-'}</td><td>${j.provider_job_id || j.id}</td><td>${j.motion_preset || '-'}</td><td>${j.status}</td></tr>`;
            });
        }

        async function loadAdminActivity() {
            const res = await fetch('/admin-api/activity', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            const tbody = document.querySelector('#admin-activity-table tbody');
            tbody.innerHTML = '';
            if (!data.activity || data.activity.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4">No activity yet.</td></tr>';
                return;
            }
            data.activity.slice(0, 10).forEach(a => {
                tbody.innerHTML += `<tr><td>${a.type}</td><td>${a.actor}</td><td>${a.summary}</td><td>${a.timestamp.slice(0, 19)}</td></tr>`;
            });
        }

        function loadAdminData() {
            loadAdminStats();
            loadAdminUsers();
            loadAdminVerifications();
            loadAdminVideoJobs();
            loadAdminActivity();
        }

        loadDevices();
        loadAvdConfigsAndSnapshots();
        loadRenders();
        loadVideoHistory();
        loadFixtures();
        loadSettings();
        checkDevicesDoctor();
        checkVideoDoctor();
        checkAllDoctor();
        loadAdminData();
    </script>
</body>
</html>

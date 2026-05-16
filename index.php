<?php
// MikroTik Router Script Generator
// GitHub: CosmasAlor/wg-script

// Generate random password
function generatePassword($length = 12) {
    return bin2hex(random_bytes($length / 2));
}

// Generate WireGuard keys (placeholder - user should run 'wg genkey' on their system)
function getWireGuardKeys() {
    return [
        'private' => 'GENERATE_WITH: wg genkey',
        'public' => 'GENERATE_WITH: echo $private | wg pubkey'
    ];
}

$generated_script = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $router_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['router_name'] ?? 'router');
    $vps_ip = $_POST['vps_ip'] ?? '';
    $wg_port = $_POST['wg_port'] ?? '51820';
    $server_pub = $_POST['server_pub'] ?? '';
    $api_user = $_POST['api_user'] ?? 'mikhmon';
    $api_pass = !empty($_POST['api_pass']) ? $_POST['api_pass'] : generatePassword();
    
    $keys = getWireGuardKeys();
    $client_ip = '10.0.0.2/24';
    
    $script = "# MikroTik Router Configuration Script
# Router: {$router_name}
# Generated: " . date('Y-m-d H:i:s') . "

# ============================================
# PART 1: WIREGUARD SETUP
# ============================================

# Create WireGuard interface
/interface wireguard add name=\"wg_{$router_name}\" mtu=1420 private-key=\"{$keys['private']}\"

# Assign IP address
/ip address add address={$client_ip} interface=\"wg_{$router_name}\"

";
    
    if (!empty($vps_ip) && !empty($server_pub)) {
        $script .= "# Add VPS peer
/interface wireguard peers add \\
    interface=\"wg_{$router_name}\" \\
    public-key=\"{$server_pub}\" \\
    endpoint-address={$vps_ip} \\
    endpoint-port={$wg_port} \\
    allowed-address=0.0.0.0/0 \\
    persistent-keepalive=25s

# Add default route
/ip route add dst-address=0.0.0.0/0 gateway=\"wg_{$router_name}\" distance=1

";
    }
    
    $script .= "
# ============================================
# PART 2: API USER FOR MIKHMON
# ============================================

# Create API user group
/user group add name=\"mikhmon_api\" policy=\"api,local,!telnet,!ssh,!ftp,!winbox,!web,!rest-api\"

# Create API user
/user add name=\"{$api_user}\" group=mikhmon_api password=\"{$api_pass}\"

# Enable API service
/ip service enable api
/ip service set api port=8728

";
    
    if (!empty($vps_ip)) {
        $script .= "
# ============================================
# PART 3: FIREWALL RULES
# ============================================

# Allow WireGuard
/ip firewall filter add action=accept chain=input protocol=udp dst-port={$wg_port} comment=\"WireGuard\"

";
    }
    
    $script .= "
# ============================================
# ADD TO MIKHMON
# ============================================
Router IP: [Your Router IP]
Username: {$api_user}
Password: {$api_pass}

# ============================================
# VERIFICATION
# ============================================
# Check WireGuard: /interface wireguard peers print detail
# Check API: /user print where name={$api_user}
";
    
    $generated_script = $script;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikroTik Router Script Generator</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .card h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .form-group {
            margin-bottom: 16px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #555;
        }
        input, select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            background: #5a67d8;
        }
        .output {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            border-radius: 12px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            white-space: pre-wrap;
            max-height: 500px;
            overflow-y: auto;
        }
        .copy-btn {
            background: #10b981;
            margin-top: 12px;
            width: auto;
            padding: 10px 20px;
        }
        .copy-btn:hover {
            background: #059669;
        }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .row {
                grid-template-columns: 1fr;
            }
        }
        .info {
            background: #e0e7ff;
            padding: 12px;
            border-radius: 8px;
            margin-top: 16px;
            font-size: 12px;
            color: #3730a3;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🖥️ MikroTik Router Script Generator</h1>
            <p>Generate configuration scripts for new routers</p>
        </div>

        <div class="card">
            <form method="POST" action="">
                <div class="row">
                    <div>
                        <h2>📡 Router Configuration</h2>
                        <div class="form-group">
                            <label>Router Name (no spaces)</label>
                            <input type="text" name="router_name" required placeholder="branch-office-01">
                        </div>
                        <div class="form-group">
                            <label>VPS IP Address (for WireGuard)</label>
                            <input type="text" name="vps_ip" placeholder="123.456.789.0">
                        </div>
                        <div class="form-group">
                            <label>WireGuard Port</label>
                            <input type="text" name="wg_port" value="51820">
                        </div>
                        <div class="form-group">
                            <label>VPS Public Key</label>
                            <input type="text" name="server_pub" placeholder="VPS WireGuard public key">
                        </div>
                    </div>
                    
                    <div>
                        <h2>👤 API User Settings</h2>
                        <div class="form-group">
                            <label>API Username</label>
                            <input type="text" name="api_user" value="mikhmon">
                        </div>
                        <div class="form-group">
                            <label>API Password (leave blank to auto-generate)</label>
                            <input type="text" name="api_pass" placeholder="Auto-generated">
                        </div>
                        <div style="margin-top: 32px;">
                            <button type="submit">⚡ Generate Router Script</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <?php if ($generated_script): ?>
        <div class="card">
            <h2>📋 Generated Script</h2>
            <div class="output" id="scriptContent"><?php echo htmlspecialchars($generated_script); ?></div>
            <button class="copy-btn" onclick="copyToClipboard()">📋 Copy to Clipboard</button>
            <button class="copy-btn" style="background: #3b82f6; margin-left: 12px;" onclick="downloadScript()">💾 Download .rsc File</button>
            <div class="info">
                💡 <strong>How to use:</strong> Copy this script, then paste it into your MikroTik terminal (WinBox → New Terminal or SSH).
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function copyToClipboard() {
        const content = document.getElementById('scriptContent').innerText;
        navigator.clipboard.writeText(content).then(() => {
            alert('✅ Script copied to clipboard!');
        });
    }
    
    function downloadScript() {
        const content = document.getElementById('scriptContent').innerText;
        const blob = new Blob([content], {type: 'text/plain'});
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'mikrotik_script.rsc';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
    </script>
</body>
</html>

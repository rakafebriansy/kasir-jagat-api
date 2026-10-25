<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Jagat — Deployment & Setup Utility</title>
    <!-- Outfit Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --bg-dark: #060913;
            --bg-card: rgba(13, 20, 38, 0.45);
            --bg-card-hover: rgba(18, 28, 54, 0.6);
            --border-color: rgba(99, 102, 241, 0.15);
            --border-color-hover: rgba(99, 102, 241, 0.35);
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --primary-glow: rgba(99, 102, 241, 0.4);
            --accent: #a855f7;
            --success: #10b981;
            --success-glow: rgba(16, 114, 81, 0.3);
            --warning: #f59e0b;
            --warning-glow: rgba(245, 158, 11, 0.3);
            --danger: #ef4444;
            --danger-glow: rgba(239, 68, 68, 0.3);
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            --terminal-bg: #090d16;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(99, 102, 241, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(168, 85, 247, 0.08) 0%, transparent 40%);
            position: relative;
        }

        /* Ambient Glow effect background */
        body::before {
            content: '';
            position: absolute;
            top: -10%;
            left: 50%;
            transform: translateX(-50%);
            width: 80%;
            height: 300px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.12) 0%, transparent 70%);
            z-index: -1;
            pointer-events: none;
        }

        /* Glass Container styling */
        .container {
            width: 100%;
            max-width: 1000px;
            padding: 2.5rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 2rem;
            z-index: 1;
        }

        /* Header Styling */
        header {
            text-align: center;
            margin-bottom: 0.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .logo {
            font-size: 2.25rem;
            font-weight: 700;
            letter-spacing: -0.05em;
            background: linear-gradient(135deg, var(--text-main) 30%, #a855f7 70%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo-dot {
            width: 10px;
            height: 10px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 12px var(--primary);
            animation: pulse-glow 2s infinite;
        }

        header p {
            color: var(--text-muted);
            font-size: 1rem;
            font-weight: 400;
            max-width: 500px;
            line-height: 1.5;
        }

        /* Cards and Elements Styling */
        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 2rem;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .glass-card:hover {
            border-color: var(--border-color-hover);
            box-shadow: 0 15px 35px rgba(99, 102, 241, 0.05);
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-main);
        }

        .card-title svg {
            color: var(--primary);
            width: 20px;
            height: 20px;
        }

        /* Token Lock View Styling */
        #auth-view {
            max-width: 480px;
            width: 100%;
            margin: 0 auto;
            text-align: center;
        }

        .lock-icon-container {
            width: 70px;
            height: 70px;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.25);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem auto;
            color: var(--primary);
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.08);
            position: relative;
        }

        .lock-icon-container::after {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            border-radius: 50%;
            border: 1px solid transparent;
            background: linear-gradient(135deg, var(--primary), var(--accent)) border-box;
            -webkit-mask: linear-gradient(#fff 0 0) padding-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: destination-out;
            mask-composite: exclude;
            opacity: 0.5;
        }

        .lock-icon-container svg {
            width: 32px;
            height: 32px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            text-align: left;
            margin-bottom: 1.5rem;
        }

        label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-muted);
            letter-spacing: 0.03em;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper svg {
            position: absolute;
            left: 1rem;
            width: 18px;
            height: 18px;
            color: var(--text-muted);
            pointer-events: none;
            transition: color 0.3s ease;
        }

        input[type="password"], input[type="text"] {
            width: 100%;
            padding: 0.875rem 1rem 0.875rem 2.75rem;
            background: rgba(9, 13, 22, 0.6);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-main);
            font-size: 1rem;
            font-family: inherit;
            outline: none;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        input[type="password"]:focus, input[type="text"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 15px var(--primary-glow);
            background: rgba(9, 13, 22, 0.8);
        }

        input[type="password"]:focus + svg, input[type="text"]:focus + svg {
            color: var(--primary);
        }

        .btn {
            width: 100%;
            padding: 0.875rem 1.5rem;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.5);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-main);
            box-shadow: none;
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--text-muted);
            box-shadow: none;
        }

        .btn-secondary {
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: #c7d2fe;
            box-shadow: none;
        }

        .btn-secondary:hover {
            background: rgba(99, 102, 241, 0.2);
            border-color: var(--primary);
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.15);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        .alert {
            padding: 1rem;
            border-radius: 12px;
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .alert-info {
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            color: #c7d2fe;
        }

        .alert-info code {
            background: rgba(0, 0, 0, 0.3);
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-family: 'Fira Code', monospace;
            color: #a855f7;
            font-size: 0.8rem;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
        }

        /* Dashboard Layout Grid */
        #dashboard-view {
            display: none;
            flex-direction: column;
            gap: 2rem;
            width: 100%;
        }

        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 2rem;
        }

        @media (max-width: 768px) {
            .grid-2col {
                grid-template-columns: 1fr;
            }
        }

        /* Status indicators grid */
        .status-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .status-item {
            background: rgba(9, 13, 22, 0.4);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
        }

        .status-item:hover {
            border-color: rgba(99, 102, 241, 0.25);
            background: rgba(9, 13, 22, 0.6);
        }

        .status-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .status-name {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-main);
        }

        .status-desc {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .status-badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .badge-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-badge.ok {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        .status-badge.ok .badge-dot {
            background: var(--success);
            box-shadow: 0 0 8px var(--success);
        }

        .status-badge.warn {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.2);
        }
        .status-badge.warn .badge-dot {
            background: var(--warning);
            box-shadow: 0 0 8px var(--warning);
        }

        .status-badge.fail {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }
        .status-badge.fail .badge-dot {
            background: var(--danger);
            box-shadow: 0 0 8px var(--danger);
        }

        /* Database Error Console Drawer */
        .db-err-box {
            background: rgba(239, 68, 68, 0.05);
            border: 1px solid rgba(239, 68, 68, 0.15);
            border-radius: 8px;
            padding: 0.75rem;
            margin-top: 0.5rem;
            font-family: 'Fira Code', monospace;
            font-size: 0.75rem;
            color: #fca5a5;
            word-break: break-all;
            display: none;
        }

        /* Actions layout & Buttons */
        .actions-panel {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .quick-actions {
            border: 1px solid rgba(99, 102, 241, 0.3);
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.1) 0%, rgba(168, 85, 247, 0.05) 100%);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            position: relative;
            overflow: hidden;
        }

        .quick-actions::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.1) 0%, transparent 70%);
            z-index: 0;
            pointer-events: none;
        }

        .quick-actions-info {
            z-index: 1;
        }

        .quick-actions-info h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.25rem;
        }

        .quick-actions-info p {
            font-size: 0.85rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        .quick-btn {
            z-index: 1;
            padding: 1rem;
            font-size: 1.05rem;
            background: linear-gradient(135deg, #4f46e5, #9333ea);
        }

        .quick-btn:hover {
            box-shadow: 0 8px 30px rgba(79, 70, 229, 0.6);
        }

        /* Command buttons grid */
        .tools-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }

        @media (max-width: 480px) {
            .tools-grid {
                grid-template-columns: 1fr;
            }
        }

        .tool-card {
            background: rgba(9, 13, 22, 0.4);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1rem;
            transition: all 0.3s ease;
        }

        .tool-card:hover {
            border-color: rgba(99, 102, 241, 0.25);
            background: rgba(9, 13, 22, 0.6);
        }

        .tool-info h5 {
            font-size: 0.95rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.25rem;
        }

        .tool-info p {
            font-size: 0.75rem;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* Sleek Terminal styling */
        .terminal-container {
            width: 100%;
            display: flex;
            flex-direction: column;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
        }

        .terminal-header {
            background: rgba(255, 255, 255, 0.03);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .terminal-dots {
            display: flex;
            gap: 6px;
        }

        .terminal-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            display: inline-block;
        }

        .dot-red { background: #ff5f56; }
        .dot-yellow { background: #ffbd2e; }
        .dot-green { background: #27c93f; }

        .terminal-title {
            font-family: 'Fira Code', monospace;
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 500;
            letter-spacing: 0.05em;
        }

        .terminal-clear {
            font-size: 0.75rem;
            color: var(--text-muted);
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .terminal-clear:hover {
            color: var(--primary);
        }

        .terminal-body {
            background-color: var(--terminal-bg);
            padding: 1.25rem;
            height: 380px;
            overflow-y: auto;
            font-family: 'Fira Code', monospace;
            font-size: 0.85rem;
            line-height: 1.6;
            color: #d1d5db;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            scroll-behavior: smooth;
        }

        /* Scrollbar customizing */
        .terminal-body::-webkit-scrollbar {
            width: 8px;
        }
        .terminal-body::-webkit-scrollbar-track {
            background: transparent;
        }
        .terminal-body::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }
        .terminal-body::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .terminal-line {
            white-space: pre-wrap;
            word-break: break-all;
            opacity: 0.9;
        }

        .terminal-line.cmd {
            color: #a855f7;
            font-weight: 500;
            display: flex;
            gap: 0.5rem;
        }

        .terminal-line.cmd::before {
            content: "➜";
            color: #6366f1;
        }

        .terminal-line.info { color: #38bdf8; }
        .terminal-line.success { color: #34d399; }
        .terminal-line.warning { color: #fbbf24; }
        .terminal-line.error { color: #f87171; }
        .terminal-line.comment { color: #6b7280; font-style: italic; }

        .terminal-cursor {
            display: inline-block;
            width: 8px;
            height: 15px;
            background-color: #6366f1;
            margin-left: 2px;
            animation: blink 1s infinite;
            vertical-align: middle;
        }

        /* Top notifications bar */
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 999;
            background: rgba(13, 20, 38, 0.9);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            max-width: 350px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            transform: translateX(120%);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .toast-notification.show {
            transform: translateX(0);
        }

        .toast-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .toast-icon.success { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .toast-icon.error { background: rgba(239, 68, 68, 0.1); color: var(--danger); }
        .toast-icon.warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); }

        .toast-message {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-main);
        }

        footer {
            margin-top: auto;
            padding: 2rem 0;
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        footer a {
            color: var(--primary);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        footer a:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        /* Animations */
        @keyframes blink {
            0%, 100% { opacity: 0; }
            50% { opacity: 1; }
        }

        @keyframes pulse-glow {
            0%, 100% { transform: scale(1); box-shadow: 0 0 12px var(--primary); }
            50% { transform: scale(1.15); box-shadow: 0 0 20px var(--primary); }
        }

        .spin {
            animation: spinning 1s linear infinite;
        }

        @keyframes spinning {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <div class="container">
        <header>
            <div class="logo">
                <span class="logo-dot"></span>
                <span>Kasir Jagat</span>
            </div>
            <p>cPanel Deployment & Automated Setup Utility. Mempersiapkan Framework Laravel, migrasi database, dan link media dalam 1-klik tanpa menggunakan SSH Terminal.</p>
        </header>

        <!-- SECURE TOKEN LOGIN SECTION -->
        <div id="auth-view" class="glass-card">
            <div class="lock-icon-container">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </div>
            <h3 style="font-size: 1.5rem; font-weight: 600; margin-bottom: 0.5rem;">Deployment Locked</h3>
            <p style="color: var(--text-muted); font-size: 0.875rem; margin-bottom: 1.5rem;">Masukkan Setup Token rahasia Anda untuk membuka konsol deploy.</p>
            
            <div id="auth-alert" class="alert alert-error" style="display: none;"></div>

            <form id="auth-form" onsubmit="handleAuth(event)">
                <div class="form-group">
                    <label for="setup-token">SETUP TOKEN</label>
                    <div class="input-wrapper">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                        </svg>
                        <input type="password" id="setup-token" placeholder="Masukkan token..." required value="{{ $preProvidedToken }}">
                    </div>
                </div>
                <button type="submit" class="btn" id="btn-login">
                    <span>Unlock Utility</span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 18px; height: 18px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </button>
            </form>
        </div>

        <!-- MAIN DASHBOARD CONTENT SECTION -->
        <div id="dashboard-view" class="grid-2col">
            
            <!-- Left Column: Status panel -->
            <div class="status-panel">
                <div class="glass-card" style="height: 100%;">
                    <div class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>System Health Checklist</span>
                    </div>
                    
                    <div class="status-grid">
                        
                        <!-- PHP version -->
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-name">PHP Engine</span>
                                <span class="status-desc">Versi server minimal ^8.4</span>
                            </div>
                            <div class="status-badge ok" id="status-php">
                                <span class="badge-dot"></span>
                                <span class="badge-text">v8.4+</span>
                            </div>
                        </div>

                        <!-- Environment file -->
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-name">Environment (.env)</span>
                                <span class="status-desc">Konfigurasi database & app</span>
                            </div>
                            <div class="status-badge fail" id="status-env">
                                <span class="badge-dot"></span>
                                <span class="badge-text">Missing</span>
                            </div>
                        </div>

                        <!-- Application Key -->
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-name">App Encryption Key</span>
                                <span class="status-desc">Digunakan untuk keamanan & cookie</span>
                            </div>
                            <div class="status-badge fail" id="status-key">
                                <span class="badge-dot"></span>
                                <span class="badge-text">Unset</span>
                            </div>
                        </div>

                        <!-- Database Status -->
                        <div class="status-item" style="flex-direction: column; align-items: stretch; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div class="status-info">
                                    <span class="status-name">Koneksi Database</span>
                                    <span class="status-desc" id="db-details">Checking connection...</span>
                                </div>
                                <div class="status-badge fail" id="status-db">
                                    <span class="badge-dot"></span>
                                    <span class="badge-text">Not Connected</span>
                                </div>
                            </div>
                            <div class="db-err-box" id="db-error-console"></div>
                        </div>

                        <!-- Migrations status -->
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-name">Tabel Database</span>
                                <span class="status-desc" id="migrations-details">Skema tabel & seeder</span>
                            </div>
                            <div class="status-badge fail" id="status-migrations">
                                <span class="badge-dot"></span>
                                <span class="badge-text">No Tables</span>
                            </div>
                        </div>

                        <!-- Storage Symlink -->
                        <div class="status-item">
                            <div class="status-info">
                                <span class="status-name">Storage Symlink</span>
                                <span class="status-desc">Link folder media/file public</span>
                            </div>
                            <div class="status-badge fail" id="status-storage">
                                <span class="badge-dot"></span>
                                <span class="badge-text">Disconnected</span>
                            </div>
                        </div>

                    </div>

                    <div style="margin-top: 1.5rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <button onclick="fetchStatus()" class="btn btn-outline" style="padding: 0.6rem 1rem; font-size: 0.85rem; border-radius: 8px;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 14px; height: 14px;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            Refresh Status
                        </button>
                        <button onclick="logout()" class="btn btn-outline" style="padding: 0.6rem 1rem; font-size: 0.85rem; border-radius: 8px; color: var(--danger); border-color: rgba(239, 68, 68, 0.1);">
                            Lock Utility
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Control tools & Terminal -->
            <div class="actions-panel">
                
                <!-- Quick Deployment block -->
                <div class="quick-actions glass-card">
                    <div class="quick-actions-info">
                        <h4>One-Click Quick Setup</h4>
                        <p>Lakukan seluruh deployment setup otomatis. Kami akan menyalin .env, generate key, membuat storage symlink, menjalankan migrasi database & seeders, serta mengoptimalkan sistem cache.</p>
                    </div>
                    <button class="btn quick-btn" id="btn-quick-setup" onclick="runQuickSetup()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 20px; height: 20px;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                        <span>Jalankan Automated Setup</span>
                    </button>
                </div>

                <!-- Individual tools -->
                <div class="glass-card">
                    <div class="card-title">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12a7.5 7.5 0 0 0 15 0m-15 0a7.5 7.5 0 1 1 15 0m-15 0H3m16.5 0H21m-1.5 0H12m-8.457 3.077 1.41-.513m14.095-5.13 1.41-.513M5.106 17.785l1.15-.827m11.379-8.16 1.15-.827M8.14 21.27l.707-1.03m7.56-11.02.707-1.03M12 3v1.5m0 15V21m-4.743-10L6.75 9.75m8.5 4.5-1.5 1.5M18 12a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
                        </svg>
                        <span>Advanced Command Control</span>
                    </div>

                    <div class="tools-grid">
                        
                        <!-- Init env -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Inisialisasi .env</h5>
                                <p>Salin file boilerplate .env.example</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('init_env', 'Menyalin file .env.example...')">Copy .env</button>
                        </div>

                        <!-- Gen Key -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Generate App Key</h5>
                                <p>Jalankan artisan key:generate</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('generate_key', 'Menghasikan encryption key...')">Generate Key</button>
                        </div>

                        <!-- Storage Link -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Storage Link</h5>
                                <p>Jalankan artisan storage:link</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('storage_link', 'Menghubungkan public/storage...')">Link Storage</button>
                        </div>

                        <!-- Database Migrate -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Migrasi Database</h5>
                                <p>Jalankan artisan migrate --force</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('migrate', 'Menjalankan skema migrasi database...')">Migrate</button>
                        </div>

                        <!-- Database Migrate Fresh -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Migrasi Database Fresh (Reset)</h5>
                                <p style="color: #f87171; font-weight: 500; font-size: 0.8rem;">⚠️ HAPUS SEMUA TABEL & reset database!</p>
                            </div>
                            <button class="btn" style="background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);" onclick="confirmMigrateFresh()">Migrate Fresh</button>
                        </div>

                        <!-- Seed database -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Seed Database</h5>
                                <p>Jalankan artisan db:seed --force</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('seed', 'Memasukkan data seeder awal...')">Run Seeders</button>
                        </div>

                        <!-- Clear Cache -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Bersihkan Cache</h5>
                                <p>Clear config, route, view, cache</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('clear_cache', 'Membersihkan cache framework...')">Clear Cache</button>
                        </div>

                        <!-- Composer Autoload -->
                        <div class="tool-card">
                            <div class="tool-info">
                                <h5>Composer Autoload</h5>
                                <p>Jalankan composer dump-autoload</p>
                            </div>
                            <button class="btn btn-secondary" onclick="runCommand('dump_autoload', 'Menjalankan composer dump-autoload...')">Dump Autoload</button>
                        </div>

                    </div>
                </div>

            </div>

        </div>

        <!-- CLI LIVE OUTPUT TERMINAL -->
        <div id="terminal-view" class="terminal-container" style="display: none;">
            <div class="terminal-header">
                <div class="terminal-dots">
                    <span class="terminal-dot dot-red"></span>
                    <span class="terminal-dot dot-yellow"></span>
                    <span class="terminal-dot dot-green"></span>
                </div>
                <div class="terminal-title">KASIR JAGAT - LIVE DEPLOYMENT OUTPUT</div>
                <div class="terminal-clear" onclick="clearTerminal()">Clear Console</div>
            </div>
            <div class="terminal-body" id="terminal-body">
                <div class="terminal-line comment"># Kasir Jagat Deployment Console initialized.</div>
                <div class="terminal-line comment"># Siap menjalankan konfigurasi otomatis.</div>
                <div class="terminal-line"><span class="terminal-cursor"></span></div>
            </div>
        </div>

        <!-- Toast alerts notifications -->
        <div class="toast-notification" id="toast">
            <div class="toast-icon success" id="toast-icon">✓</div>
            <div class="toast-message" id="toast-message">Setup berhasil dilakukan</div>
        </div>

        <footer>
            <span>Kasir Jagat API v1.0.0 &copy; 2026. Made with ❤️ for cPanel Shared Hosting.</span>
            <span>Ingat untuk <strong style="color: var(--danger);">menghapus atau memblokir</strong> endpoint ini setelah setup selesai untuk alasan keamanan!</span>
        </footer>
    </div>

    <script>
        // Session storage key
        const TOKEN_KEY = 'kasir_jagat_setup_token';
        
        // Auto check token from sessionStorage or URL
        window.addEventListener('DOMContentLoaded', () => {
            const savedToken = sessionStorage.getItem(TOKEN_KEY);
            const urlToken = document.getElementById('setup-token').value;

            if (urlToken) {
                // If token was output from controller dynamically
                sessionStorage.setItem(TOKEN_KEY, urlToken);
                document.getElementById('setup-token').value = '';
                unlockDashboard();
            } else if (savedToken) {
                unlockDashboard();
            }
        });

        // Trigger Login
        function handleAuth(e) {
            e.preventDefault();
            const token = document.getElementById('setup-token').value.trim();
            const btn = document.getElementById('btn-login');
            const alertBox = document.getElementById('auth-alert');
            
            if (!token) return;

            btn.disabled = true;
            btn.innerHTML = 'Validating... <span class="spin">⏳</span>';
            alertBox.style.display = 'none';

            // Send dynamic AJAX call to check token validity
            fetch(window.location.pathname + '?ajax=1&action=status', {
                method: 'GET',
                headers: {
                    'X-Setup-Token': token,
                    'Accept': 'application/json'
                }
            })
            .then(res => {
                if (res.status === 200) {
                    sessionStorage.setItem(TOKEN_KEY, token);
                    showToast('Access Granted!', 'success');
                    unlockDashboard();
                } else {
                    throw new Error('Setup token tidak valid.');
                }
            })
            .catch(err => {
                alertBox.textContent = err.message;
                alertBox.style.display = 'block';
                btn.disabled = false;
                btn.innerHTML = '<span>Unlock Utility</span>';
            });
        }

        // Lock/Logout
        function logout() {
            sessionStorage.removeItem(TOKEN_KEY);
            window.location.reload();
        }

        // Switch locked layout to dashboard
        function unlockDashboard() {
            document.getElementById('auth-view').style.display = 'none';
            document.getElementById('dashboard-view').style.display = 'flex';
            document.getElementById('terminal-view').style.display = 'flex';
            
            printTerminal('Authorized successfully. Checking system health...', 'success');
            fetchStatus();
        }

        // Fetch framework status health
        function fetchStatus() {
            const token = sessionStorage.getItem(TOKEN_KEY);
            
            fetch(window.location.pathname + '?ajax=1&action=status', {
                method: 'GET',
                headers: {
                    'X-Setup-Token': token,
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    updateStatusUI(res.data);
                } else {
                    showToast('Gagal memuat status', 'error');
                }
            })
            .catch(err => {
                showToast('Error koneksi status', 'error');
            });
        }

        // Update health DOM indicators
        function updateStatusUI(data) {
            // PHP Engine
            const phpBadge = document.getElementById('status-php');
            phpBadge.className = 'status-badge ok';
            phpBadge.querySelector('.badge-text').textContent = 'PHP ' + data.php_version;

            // Env File
            const envBadge = document.getElementById('status-env');
            if (data.env_exists) {
                envBadge.className = 'status-badge ok';
                envBadge.querySelector('.badge-text').textContent = 'Ready (.env)';
            } else if (data.env_example_exists) {
                envBadge.className = 'status-badge warn';
                envBadge.querySelector('.badge-text').textContent = 'Example Ready';
            } else {
                envBadge.className = 'status-badge fail';
                envBadge.querySelector('.badge-text').textContent = 'No Env File';
            }

            // App Key
            const keyBadge = document.getElementById('status-key');
            if (data.key_exists) {
                keyBadge.className = 'status-badge ok';
                keyBadge.querySelector('.badge-text').textContent = 'Configured';
            } else {
                keyBadge.className = 'status-badge fail';
                keyBadge.querySelector('.badge-text').textContent = 'Unset';
            }

            // Database Connection
            const dbBadge = document.getElementById('status-db');
            const dbDetails = document.getElementById('db-details');
            const dbErrBox = document.getElementById('db-error-console');

            if (data.db_connected) {
                dbBadge.className = 'status-badge ok';
                dbBadge.querySelector('.badge-text').textContent = 'Connected';
                dbDetails.innerHTML = `<span style="color:#a855f7;">${data.db_driver}</span>://${data.db_user}@${data.db_host}/${data.db_name}`;
                dbErrBox.style.display = 'none';
            } else {
                dbBadge.className = 'status-badge fail';
                dbBadge.querySelector('.badge-text').textContent = 'Disconnected';
                dbDetails.textContent = 'Gagal terhubung database';
                if (data.db_error) {
                    dbErrBox.textContent = data.db_error;
                    dbErrBox.style.display = 'block';
                } else {
                    dbErrBox.style.display = 'none';
                }
            }

            // Migrations Status
            const migBadge = document.getElementById('status-migrations');
            const migDetails = document.getElementById('migrations-details');
            if (data.db_connected) {
                if (data.migrations_table_exists) {
                    migBadge.className = 'status-badge ok';
                    migBadge.querySelector('.badge-text').textContent = 'Migrated';
                    migDetails.textContent = `Tabel Migrations: ${data.migrations_count} batches`;
                } else {
                    migBadge.className = 'status-badge warn';
                    migBadge.querySelector('.badge-text').textContent = 'No Tables';
                    migDetails.textContent = 'Koneksi OK, database masih kosong';
                }
            } else {
                migBadge.className = 'status-badge fail';
                migBadge.querySelector('.badge-text').textContent = 'Unavailable';
                migDetails.textContent = 'Membutuhkan database terhubung';
            }

            // Storage Link
            const storeBadge = document.getElementById('status-storage');
            if (data.storage_link_exists && data.storage_link_is_valid) {
                storeBadge.className = 'status-badge ok';
                storeBadge.querySelector('.badge-text').textContent = 'Linked';
            } else if (data.storage_link_exists) {
                storeBadge.className = 'status-badge warn';
                storeBadge.querySelector('.badge-text').textContent = 'Broken Link';
            } else {
                storeBadge.className = 'status-badge fail';
                storeBadge.querySelector('.badge-text').textContent = 'Missing Link';
            }
        }

        // Confirm and run migrate:fresh
        function confirmMigrateFresh() {
            if (confirm("⚠️ PERINGATAN KESELAMATAN DATABASE!\n\nApakah Anda yakin ingin menjalankan 'migrate:fresh'?\nTindakan ini akan MENGHAPUS SEMUA TABEL di database Anda saat ini dan memulainya dari awal. Semua data transaksi, item, dan tenant yang sudah ada akan HILANG SELAMANYA.\n\nApakah Anda ingin melanjutkan?")) {
                runCommand('migrate_fresh', 'Menghapus semua tabel dan melakukan migrasi bersih (Fresh)...');
            }
        }

        // General command trigger
        function runCommand(action, logText = null, isBatch = false) {
            const token = sessionStorage.getItem(TOKEN_KEY);
            if (!token) return Promise.reject('Token missing');

            if (logText) {
                printTerminal(logText, 'info');
                printTerminal(`php artisan ${action === 'init_env' ? 'env:copy' : action.replace('_', ':')}`, 'cmd');
            }

            // Disable buttons to prevent duplicate runs
            setButtonsDisabled(true);

            return fetch(window.location.pathname + '?ajax=1&action=' + action, {
                method: 'POST',
                headers: {
                    'X-Setup-Token': token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '' // Bypass Laravel standard CSRF for this setup tool
                }
            })
            .then(res => {
                if (!res.ok) {
                    return res.json().then(errData => {
                        throw new Error(errData.message || 'Eksekusi gagal');
                    });
                }
                return res.json();
            })
            .then(res => {
                if (res.status === 'success') {
                    printTerminal(res.output, 'success');
                    showToast(res.message, 'success');
                } else if (res.status === 'warning') {
                    printTerminal(res.output, 'warning');
                    showToast(res.message, 'warning');
                }
                
                if (!isBatch) {
                    fetchStatus();
                    setButtonsDisabled(false);
                }
                return res;
            })
            .catch(err => {
                printTerminal('ERROR: ' + err.message, 'error');
                showToast(err.message, 'error');
                if (!isBatch) {
                    fetchStatus();
                    setButtonsDisabled(false);
                }
                throw err;
            });
        }

        // Run entire pipeline in sequence
        async function runQuickSetup() {
            setButtonsDisabled(true);
            printTerminal('=== MENJALANKAN AUTOMATED DEPLOYMENT SETUP ===', 'info');
            
            try {
                // Step 1: Copy env
                await runCommand('init_env', 'Langkah 1/6: Menginisialisasi environment (.env)...', true);
                
                // Step 2: Generate Key
                await runCommand('generate_key', 'Langkah 2/6: Membuat Application Security Key...', true);
                
                // Step 3: Clear existing cache (ensures new DB config and Key load correctly!)
                await runCommand('clear_cache', 'Langkah 3/6: Membersihkan cache konfigurasi usang...', true);
                
                // Step 4: Storage Link
                await runCommand('storage_link', 'Langkah 4/6: Menghubungkan symlink folder media storage...', true);
                
                // Step 5: Migrate Database
                await runCommand('migrate', 'Langkah 5/6: Membuat skema tabel database migrations...', true);
                
                // Step 6: Seed Database
                await runCommand('seed', 'Langkah 6/6: Mengisi record master data awal...', true);
                
                // Final step: Optimize cache
                printTerminal('Mengoptimalkan sistem cache framework...', 'info');
                await runCommand('optimize', null, true);

                printTerminal('=== AUTOMATED SETUP SELESAI DENGAN SUKSES! ===', 'success');
                printTerminal('Aplikasi Laravel Anda sekarang terkonfigurasi dengan sempurna.', 'success');
                printTerminal('Silakan akses endpoint utama untuk menguji API Anda.', 'info');
                showToast('Deployment Setup Berhasil!', 'success');
            } catch (err) {
                printTerminal('=== DEPLOYMENT TERHENTI KARENA ERROR ===', 'error');
                printTerminal('Segera verifikasi kredensial database di cPanel File Manager Anda pada file .env lalu coba lagi.', 'warning');
                showToast('Setup dihentikan: ' + err.message, 'error');
            } finally {
                fetchStatus();
                setButtonsDisabled(false);
            }
        }

        // Utility: Disable all operational controls during running
        function setButtonsDisabled(disabled) {
            const buttons = document.querySelectorAll('button:not(#btn-login)');
            buttons.forEach(btn => {
                btn.disabled = disabled;
                if (disabled) {
                    btn.style.opacity = '0.6';
                } else {
                    btn.style.opacity = '1';
                }
            });
        }

        // Terminal printer helper
        function printTerminal(text, type = 'info') {
            const body = document.getElementById('terminal-body');
            const cursor = body.querySelector('.terminal-cursor').parentNode;
            
            // Clean up backslashes/quotes for terminal lines
            const lines = text.split('\\n');
            
            lines.forEach(line => {
                if (line.trim() === '' && lines.length > 1) return;
                
                const div = document.createElement('div');
                div.className = 'terminal-line ' + type;
                div.textContent = line;
                
                body.insertBefore(div, cursor);
            });

            // Scroll down
            body.scrollTop = body.scrollHeight;
        }

        // Console clear helper
        function clearTerminal() {
            const body = document.getElementById('terminal-body');
            body.innerHTML = `
                <div class="terminal-line comment"># Console cleared. Ready.</div>
                <div><span class="terminal-cursor"></span></div>
            `;
        }

        // Toast alert helper
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const icon = document.getElementById('toast-icon');
            const msg = document.getElementById('toast-message');

            icon.className = 'toast-icon ' + type;
            icon.textContent = type === 'success' ? '✓' : (type === 'warning' ? '⚠' : '✗');
            msg.textContent = message;
            
            toast.className = 'toast-notification show';
            
            setTimeout(() => {
                toast.className = 'toast-notification';
            }, 4000);
        }
    </script>

</body>
</html>

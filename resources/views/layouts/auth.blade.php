<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DAVAHOME RX POS - Desktop Pharmacy Login')</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    
    <style>
        /* CRITICAL RESET FOR FULL-SCREEN PHARMACY LOGIN */
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            min-height: 100vh !important;
            max-width: 100vw !important;
            max-height: 100vh !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
            background-color: #022c22 !important;
        }

        /* SINGLE CENTERED COLUMN LAYOUT OVER FULL-SCREEN PHARMACY BACKGROUND */
        .davahome-fullscreen-root {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: linear-gradient(135deg, rgba(4, 47, 46, 0.70) 0%, rgba(15, 23, 42, 0.82) 100%), url('/assets/images/pharmacy_bg_reference.jpg') center/cover no-repeat !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
            z-index: 999999 !important;
        }

        .davahome-fullscreen-root *, 
        .davahome-fullscreen-root *::before, 
        .davahome-fullscreen-root *::after {
            box-sizing: border-box !important;
        }

        /* TOP CENTERED LOGO WRAPPER */
        .davahome-top-logo-wrap {
            margin-bottom: 22px !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            width: 100% !important;
            z-index: 2 !important;
        }

        .davahome-top-logo-wrap img,
        .davahome-top-logo-wrap svg {
            max-width: 280px !important;
            width: 280px !important;
            height: auto !important;
            display: block !important;
            margin: 0 auto !important;
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.5)) !important;
        }

        /* LOGIN CARD DIRECTLY BELOW LOGO */
        .davahome-card {
            width: 400px !important;
            max-width: calc(100% - 40px) !important;
            background: rgba(255, 255, 255, 0.96) !important;
            backdrop-filter: blur(16px) !important;
            border-radius: 20px !important;
            padding: 38px 32px !important;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.5) !important;
            box-sizing: border-box !important;
            z-index: 2 !important;
        }

        /* FORM INPUTS & BUTTONS */
        .davahome-field-group {
            margin-bottom: 20px !important;
        }

        .davahome-field-label-row {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            margin-bottom: 6px !important;
        }

        .davahome-field-label {
            color: #0F172A !important;
            font-weight: 700 !important;
            font-size: 0.775rem !important;
            letter-spacing: 0.5px !important;
            margin: 0 !important;
            display: block !important;
        }

        .davahome-forgot-pass {
            color: #16833B !important;
            font-size: 0.775rem !important;
            font-weight: 700 !important;
            text-decoration: none !important;
        }

        .davahome-input-box {
            display: flex !important;
            align-items: center !important;
            width: 100% !important;
            height: 48px !important;
            box-sizing: border-box !important;
        }

        .davahome-input-icon {
            width: 44px !important;
            height: 48px !important;
            background-color: #F8FAFC !important;
            border: 1.5px solid #CBD5E1 !important;
            border-right: none !important;
            color: #16833B !important;
            border-radius: 8px 0 0 8px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 1.1rem !important;
            flex-shrink: 0 !important;
            box-sizing: border-box !important;
        }

        .davahome-input-text {
            flex: 1 !important;
            width: 100% !important;
            height: 48px !important;
            border: 1.5px solid #CBD5E1 !important;
            border-radius: 0 8px 8px 0 !important;
            padding: 0 14px !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
            color: #0F172A !important;
            background-color: #FFFFFF !important;
            outline: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            box-sizing: border-box !important;
        }

        .davahome-input-text:focus {
            border-color: #16833B !important;
            box-shadow: 0 0 0 3px rgba(22, 131, 59, 0.18) !important;
        }

        .davahome-password-wrapper {
            position: relative !important;
            flex: 1 !important;
            display: flex !important;
            align-items: center !important;
            height: 48px !important;
        }

        .davahome-password-wrapper .davahome-input-text {
            border-radius: 0 8px 8px 0 !important;
            padding-right: 44px !important;
        }

        .davahome-eye-toggle {
            position: absolute !important;
            right: 8px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            background: transparent !important;
            border: none !important;
            color: #64748B !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            width: 32px !important;
            height: 32px !important;
            padding: 0 !important;
            border-radius: 6px !important;
            transition: color 0.15s ease, background-color 0.15s ease !important;
            box-sizing: border-box !important;
            z-index: 10 !important;
        }

        .davahome-eye-toggle:hover {
            color: #16833B !important;
            background-color: rgba(22, 131, 59, 0.12) !important;
        }

        .davahome-eye-toggle:focus-visible {
            outline: 2px solid #16833B !important;
            outline-offset: 1px !important;
        }

        .davahome-eye-toggle i {
            font-size: 1.15rem !important;
            line-height: 1 !important;
            display: inline-block !important;
        }

        .davahome-submit-btn {
            width: 100% !important;
            height: 52px !important;
            background: #16833B !important;
            border: none !important;
            border-radius: 8px !important;
            color: #FFFFFF !important;
            font-weight: 800 !important;
            font-size: 1rem !important;
            letter-spacing: 0.8px !important;
            box-shadow: 0 4px 14px rgba(22, 131, 59, 0.35) !important;
            cursor: pointer !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            margin-top: 10px !important;
            box-sizing: border-box !important;
        }

        .davahome-submit-btn:hover {
            background-color: #11692E !important;
        }

    </style>
</head>
<body style="margin: 0; padding: 0; overflow: hidden; width: 100vw; height: 100vh;">
    @include('partials.global_loader')
    @yield('content')
</body>
</html>

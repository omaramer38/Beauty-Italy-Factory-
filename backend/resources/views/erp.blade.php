<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>بيوتي إيطالي فاكتوري ERP · نظام إدارة التصنيع الدوائي والتجميلي</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Main ERP Stylesheet (Milano Luxury Atelier & GMP Aesthetic) -->
  <link rel="stylesheet" href="/css/erp.css">

  <!-- React 18, Babel Standalone, QRCodeJS & jsQR Client-Side Decoder -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/react/18.2.0/umd/react.production.min.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/react-dom/18.2.0/umd/react-dom.production.min.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/babel-standalone/7.23.5/babel.min.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>
  <script src="/js/jsQR.min.js"></script>
  <script>
    if (!window.jsQR) {
      var s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
      document.head.appendChild(s);
    }
  </script>
  <script src="/js/pdf.min.js"></script>
  <script>
    if (window.pdfjsLib) {
      window.pdfjsLib.GlobalWorkerOptions.workerSrc = '/js/pdf.worker.min.js';
    }
  </script>
</head>
<body>
  <div id="root">
    <div style="min-height: 100vh; display: grid; place-items: center; background: linear-gradient(160deg, #131014 0%, #221c24 100%); color: #f5f1ea; font-family: 'Cairo', 'Plus Jakarta Sans', sans-serif;">
      <div style="text-align: center;">
        <div style="width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(145deg, #e2c07d, #b8893a); color: #131014; display: grid; place-items: center; margin: 0 auto 18px; font-weight: 800; font-size: 26px; box-shadow: 0 8px 24px rgba(184,137,58,0.35);">B</div>
        <h2 style="font-size: 22px; font-weight: 800; letter-spacing: -0.2px;">Beauty Italy Factory ERP</h2>
        <p style="color: #d4af63; font-size: 13px; margin-top: 6px;">جاري تحميل نواة التحكم التصنيعي · ISO 22716 GMP...</p>
      </div>
    </div>
  </div>

  <script>
    window.addEventListener('error', function(e) {
      console.error('Captured ERP error:', e);
      // Don't show red banner for generic cross-origin resource load warnings
      if (e.message === 'Script error.' && (!e.filename || e.filename.indexOf('http') === -1)) {
        return;
      }
      var errDiv = document.getElementById('erp-error-banner');
      if (!errDiv) {
        errDiv = document.createElement('div');
        errDiv.id = 'erp-error-banner';
        errDiv.style = 'position:fixed;top:10px;left:50%;transform:translateX(-50%);background:#ef4444;color:white;padding:12px 20px;border-radius:8px;font-size:12px;z-index:9999;box-shadow:0 10px 30px rgba(0,0,0,0.3);max-width:90%;font-family:sans-serif;white-space:pre-wrap;';
        document.body.appendChild(errDiv);
      }
      var msg = (e.error && (e.error.stack || e.error.message)) || e.message || 'Script Execution Error';
      errDiv.innerHTML = '<strong>Application Error:</strong> ' + msg;
    });
  </script>

  <script type="text/babel">
    const { useState, useEffect, useRef, createContext, useContext } = React;

    {{-- Localization & Bilingual Engine (AR / EN) --}}
    @include('components.common.i18n')

    {{-- Common Shared Components --}}
    @include('components.common.icons')
    @include('components.common.ui-primitives')
    @include('components.common.omnibox')

    {{-- Business Logic Modules --}}
    @include('components.modules.auth-login')
    @include('components.modules.dashboard')
    @include('components.modules.inventory')
    @include('components.modules.procurement')
    @include('components.modules.formulation')
    @include('components.modules.dispensing')
    @include('components.modules.quality')
    @include('components.modules.vision-qc')
    @include('components.modules.traceability')
    @include('components.modules.sales-ai')
    @include('components.modules.rag-ai')
    @include('components.modules.admin')

    {{-- Root App Shell & Dispatcher --}}
    @include('components.shell.app-shell')
  </script>
</body>
</html>

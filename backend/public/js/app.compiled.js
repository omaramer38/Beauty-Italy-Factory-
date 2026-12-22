const {
  useState,
  useEffect,
  useRef
} = React;

// Common Icons Component
const paths = {
  grid: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("rect", {
    x: "3",
    y: "3",
    width: "7",
    height: "7",
    rx: "1"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "14",
    y: "3",
    width: "7",
    height: "7",
    rx: "1"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "3",
    y: "14",
    width: "7",
    height: "7",
    rx: "1"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "14",
    y: "14",
    width: "7",
    height: "7",
    rx: "1"
  })),
  box: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"
  }), /*#__PURE__*/React.createElement("path", {
    d: "m3.3 7 8.7 5 8.7-5"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M12 22V12"
  })),
  boxes: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "m21 8-9 5-9-5 9-5 9 5Z"
  }), /*#__PURE__*/React.createElement("path", {
    d: "m3 8 9 5 9-5v8l-9 5-9-5V8Z"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M12 13v8"
  })),
  flask: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M7.5 15h9"
  })),
  scale: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M6 20h12M12 4v16M4 7h16M4 7l-2 6h4L4 7ZM20 7l-2 6h4l-2-6Z"
  })),
  shield: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z"
  }), /*#__PURE__*/React.createElement("path", {
    d: "m9 12 2 2 4-4"
  })),
  trace: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("circle", {
    cx: "5",
    cy: "5",
    r: "2"
  }), /*#__PURE__*/React.createElement("circle", {
    cx: "19",
    cy: "12",
    r: "2"
  }), /*#__PURE__*/React.createElement("circle", {
    cx: "5",
    cy: "19",
    r: "2"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M7 5h4a4 4 0 0 1 4 4v0a3 3 0 0 0 3 3M7 19h4a4 4 0 0 0 4-4v0a3 3 0 0 1 3-3"
  })),
  search: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("circle", {
    cx: "11",
    cy: "11",
    r: "7"
  }), /*#__PURE__*/React.createElement("path", {
    d: "m20 20-4-4"
  })),
  bell: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"
  })),
  chevron: /*#__PURE__*/React.createElement("path", {
    d: "m9 18 6-6-6-6"
  }),
  plus: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M12 5v14M5 12h14"
  })),
  scan: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M4 7V4h3M17 4h3v3M20 17v3h-3M7 20H4v-3M7 9v6M10 9v6M14 9v6M17 9v6"
  })),
  check: /*#__PURE__*/React.createElement("path", {
    d: "m5 12 4 4L19 6"
  }),
  clock: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("circle", {
    cx: "12",
    cy: "12",
    r: "9"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M12 7v6l4 2"
  })),
  alert: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M12 3 2.5 20h19L12 3Z"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M12 9v5M12 17h.01"
  })),
  arrow: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M5 12h14M14 7l5 5-5 5"
  })),
  file: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M6 2h8l4 4v16H6V2Z"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M14 2v5h5M9 12h6M9 16h6"
  })),
  close: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "m6 6 12 12M18 6 6 18"
  })),
  lock: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("rect", {
    x: "4",
    y: "10",
    width: "16",
    height: "11",
    rx: "2"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M8 10V7a4 4 0 0 1 8 0v3"
  })),
  qr: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("rect", {
    x: "3",
    y: "3",
    width: "7",
    height: "7"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "14",
    y: "3",
    width: "7",
    height: "7"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "3",
    y: "14",
    width: "7",
    height: "7"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "5",
    y: "5",
    width: "3",
    height: "3",
    fill: "currentColor"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "16",
    y: "5",
    width: "3",
    height: "3",
    fill: "currentColor"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "5",
    y: "16",
    width: "3",
    height: "3",
    fill: "currentColor"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M14 14h3v3h-3zM18 18h3v3h-3zM14 18h2v3h-2zM18 14h3v2h-3z"
  })),
  printer: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("path", {
    d: "M6 9V2h12v7"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"
  }), /*#__PURE__*/React.createElement("rect", {
    x: "6",
    y: "14",
    width: "12",
    height: "8"
  })),
  sparkles: /*#__PURE__*/React.createElement("path", {
    d: "m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3z"
  }),
  edit: /*#__PURE__*/React.createElement("path", {
    d: "M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"
  }),
  trash: /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("polyline", {
    points: "3 6 5 6 21 6"
  }), /*#__PURE__*/React.createElement("path", {
    d: "M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"
  }), /*#__PURE__*/React.createElement("line", {
    x1: "10",
    y1: "11",
    x2: "10",
    y2: "17"
  }), /*#__PURE__*/React.createElement("line", {
    x1: "14",
    y1: "11",
    x2: "14",
    y2: "17"
  }))
};
function Icon({
  name,
  size = 18
}) {
  return /*#__PURE__*/React.createElement("svg", {
    width: size,
    height: size,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: "1.8",
    strokeLinecap: "round",
    strokeLinejoin: "round"
  }, paths[name] || null);
}

// Common UI Primitives Component
function Button({
  children,
  variant = 'primary',
  icon,
  onClick,
  className = '',
  type = 'button',
  disabled = false,
  style
}) {
  return /*#__PURE__*/React.createElement("button", {
    type: type,
    onClick: onClick,
    disabled: disabled,
    style: style,
    className: `btn btn-${variant} ${className}`
  }, icon && /*#__PURE__*/React.createElement(Icon, {
    name: icon,
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, children));
}
function Status({
  type,
  children
}) {
  return /*#__PURE__*/React.createElement("span", {
    className: `status status-${type}`
  }, /*#__PURE__*/React.createElement("span", {
    className: "status-dot"
  }), children);
}

// High-Reliability QRCode renderer with auto-retry & industrial label support
function QRCodeImage({
  text,
  size = 110,
  showLabel = false,
  labelText = ''
}) {
  const containerRef = useRef(null);
  useEffect(() => {
    if (!containerRef.current) return;
    let attempts = 0;
    const renderQR = () => {
      if (!containerRef.current) return;
      if (window.QRCode) {
        containerRef.current.innerHTML = '';
        try {
          new window.QRCode(containerRef.current, {
            text: text || 'BEAUTY-ITALY-ERP',
            width: size,
            height: size,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: window.QRCode.CorrectLevel.M
          });
        } catch (e) {
          console.warn('QR render error:', e);
        }
      } else if (attempts < 10) {
        attempts++;
        setTimeout(renderQR, 150);
      }
    };
    renderQR();
  }, [text, size]);
  return /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'inline-flex',
      flexDirection: 'column',
      alignItems: 'center',
      background: 'white',
      padding: '6px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0',
      boxShadow: '0 1px 2px rgba(0,0,0,0.05)'
    }
  }, /*#__PURE__*/React.createElement("div", {
    ref: containerRef,
    style: {
      width: size,
      height: size,
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center'
    }
  }), showLabel && /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 'bold',
      color: '#334155',
      fontFamily: 'monospace',
      marginTop: '4px',
      textAlign: 'center'
    }
  }, labelText || text));
}

// Direct Official PDF & Clean Print Export Engine (Generates isolated A4 PDF sheet without web UI)
window.downloadReportPdf = function (elementId, filename, isPrintAction) {
  const el = document.getElementById(elementId);
  if (!el) {
    alert('Report sheet not found: ' + elementId);
    return;
  }
  const printWindow = window.open('', '_blank', 'width=950,height=850');
  if (!printWindow) {
    window.print();
    return;
  }
  const title = filename ? filename.replace('.pdf', '') : 'Official Factory Report';
  const htmlContent = ['<!DOCTYPE html>', '<html><head>', '<meta charset="UTF-8">', '<title>' + title + '</title>', '<link rel="stylesheet" href="/css/erp.css">', '<style>', '@page { size: A4 portrait; margin: 8mm; }', 'body { background: white !important; padding: 16px !important; margin: 0 !important; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: #0f172a; -webkit-print-color-adjust: exact; print-color-adjust: exact; }', '.report-paper { margin: 0 auto !important; box-shadow: none !important; border: 1px solid #cbd5e1 !important; max-width: 850px; padding: 24px; background: white !important; }', '.report-table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 11px; }', '.report-table th, .report-table td { border: 1px solid #cbd5e1 !important; padding: 6px 10px; text-align: left; }', '.report-table th { background: #f8fafc !important; font-weight: 700; color: #334155; }', '@media print {', '  .no-print { display: none !important; }', '  body { padding: 0 !important; }', '  .report-paper { border: none !important; padding: 0 !important; max-width: 100% !important; }', '}', '</style>', '</head><body>', '<div class="no-print" style="max-width:850px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;padding:12px 18px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,0.05);">', '  <div style="display:flex;align-items:center;gap:10px;">', '    <span style="font-size:16px;">📄</span>', '    <div>', '      <strong style="font-size:13px;color:#0f172a;display:block;">' + title + '</strong>', '      <small style="color:#64748b;font-size:11px;">Beauty Italy Factory Official ISO 22716 Document</small>', '    </div>', '  </div>', '  <div style="display:flex;gap:8px;">', '    <button onclick="window.print()" style="padding:8px 16px;background:#4f46e5;color:white;border:none;border-radius:6px;font-weight:600;font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">🖨️ Print / Save as PDF</button>', '    <button onclick="window.close()" style="padding:8px 14px;background:#e2e8f0;color:#334155;border:none;border-radius:6px;font-weight:600;font-size:12px;cursor:pointer;">Close</button>', '  </div>', '</div>', el.outerHTML, '</body></html>'].join('\n');
  printWindow.document.write(htmlContent);
  printWindow.document.close();
  printWindow.focus();
  setTimeout(() => {
    printWindow.print();
  }, 400);
};
window.cleanPrint = function (elementId, filename) {
  window.downloadReportPdf(elementId, filename, true);
};

// High-Resolution Image Exporter for Industrial Drum Labels & QR codes
window.saveQrLabelImage = function (modalData, qrContainerId, filename) {
  if (!modalData) return;
  const qrContainer = qrContainerId ? document.getElementById(qrContainerId) : document.getElementById('drum-qr-container');
  const qrCanvas = qrContainer ? qrContainer.querySelector('canvas') : null;
  const qrImg = qrContainer ? qrContainer.querySelector('img') : null;
  const canvas = document.createElement('canvas');
  const ctx = canvas.getContext('2d');
  canvas.width = 680;
  canvas.height = 780;

  // Background
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);

  // Border
  ctx.strokeStyle = '#94a3b8';
  ctx.lineWidth = 3;
  if (ctx.setLineDash) {
    ctx.setLineDash([8, 6]);
  }
  ctx.strokeRect(20, 20, canvas.width - 40, canvas.height - 40);
  if (ctx.setLineDash) {
    ctx.setLineDash([]);
  }

  // Header
  ctx.fillStyle = '#64748b';
  ctx.font = 'bold 16px sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText('BEAUTY ITALY FACTORY · MILANO', canvas.width / 2, 65);

  // Lot
  ctx.fillStyle = '#0f172a';
  ctx.font = 'bold 36px sans-serif';
  ctx.fillText(modalData.lot || 'LOT-UNKNOWN', canvas.width / 2, 115);

  // Material Name & Code
  ctx.fillStyle = '#334155';
  ctx.font = '600 18px sans-serif';
  const nameCode = (modalData.name || '') + (modalData.code ? ' (' + modalData.code + ')' : '');
  ctx.fillText(nameCode, canvas.width / 2, 150);

  // QR Code
  const qrSize = 250;
  const qrX = (canvas.width - qrSize) / 2;
  const qrY = 175;
  if (qrCanvas) {
    ctx.drawImage(qrCanvas, qrX, qrY, qrSize, qrSize);
  } else if (qrImg && qrImg.src) {
    ctx.drawImage(qrImg, qrX, qrY, qrSize, qrSize);
  } else {
    ctx.strokeStyle = '#cbd5e1';
    ctx.strokeRect(qrX, qrY, qrSize, qrSize);
  }

  // Monospace Lot text under QR
  ctx.fillStyle = '#475569';
  ctx.font = 'bold 15px monospace';
  ctx.fillText(modalData.lot || '', canvas.width / 2, qrY + qrSize + 24);

  // Status Badge Pill
  const isApproved = modalData.status === 'Approved';
  const badgeY = qrY + qrSize + 48;
  const badgeWidth = 380;
  const badgeHeight = 42;
  const badgeX = (canvas.width - badgeWidth) / 2;
  ctx.fillStyle = isApproved ? '#dcfce7' : '#fef3c7';
  ctx.beginPath();
  if (typeof ctx.roundRect === 'function') {
    ctx.roundRect(badgeX, badgeY, badgeWidth, badgeHeight, 21);
  } else {
    ctx.rect(badgeX, badgeY, badgeWidth, badgeHeight);
  }
  ctx.fill();
  ctx.strokeStyle = isApproved ? '#86efac' : '#fde68a';
  ctx.lineWidth = 1.5;
  ctx.stroke();
  ctx.fillStyle = isApproved ? '#166534' : '#92400e';
  ctx.font = 'bold 15px sans-serif';
  ctx.fillText(isApproved ? '✓ APPROVED FOR MES USE' : '⚠ QUARANTINE — DO NOT WEIGH', canvas.width / 2, badgeY + 26);

  // Divider Line
  const divY = badgeY + 70;
  ctx.strokeStyle = '#e2e8f0';
  ctx.lineWidth = 1.5;
  ctx.beginPath();
  ctx.moveTo(50, divY);
  ctx.lineTo(canvas.width - 50, divY);
  ctx.stroke();

  // Bottom Meta Info (3 Columns)
  ctx.fillStyle = '#334155';
  ctx.font = '16px sans-serif';
  ctx.textAlign = 'left';
  ctx.fillText('Qty: ' + (modalData.qty || '') + ' ' + (modalData.unit || ''), 60, divY + 36);
  ctx.textAlign = 'center';
  ctx.fillText('Loc: ' + (modalData.location || '-'), canvas.width / 2, divY + 36);
  ctx.textAlign = 'right';
  ctx.fillText('Exp: ' + (modalData.expiry || '-'), canvas.width - 60, divY + 36);

  // Compliance Footer
  ctx.fillStyle = '#94a3b8';
  ctx.font = '12px sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText('GMP ISO 22716 Controlled Material · 21 CFR Part 11 Certified', canvas.width / 2, canvas.height - 35);

  // Trigger download
  const link = document.createElement('a');
  link.download = filename || 'Label-' + (modalData.lot || 'Lot') + '.png';
  link.href = canvas.toDataURL('image/png');
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

// Direct QR Code Only Image Exporter
window.saveQrOnlyImage = function (qrContainerId, filename) {
  const qrContainer = qrContainerId ? document.getElementById(qrContainerId) : document.getElementById('drum-qr-container');
  if (!qrContainer) {
    alert('QR Container not found');
    return;
  }
  const qrCanvas = qrContainer.querySelector('canvas');
  const qrImg = qrContainer.querySelector('img');
  let dataUrl = null;
  if (qrCanvas) {
    const c = document.createElement('canvas');
    c.width = 440;
    c.height = 440;
    const ctx = c.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, 440, 440);
    ctx.drawImage(qrCanvas, 20, 20, 400, 400);
    dataUrl = c.toDataURL('image/png');
  } else if (qrImg && qrImg.src && qrImg.src.startsWith('data:')) {
    dataUrl = qrImg.src;
  }
  if (!dataUrl) {
    alert('QR Code is still rendering, please click again in a second.');
    return;
  }
  const link = document.createElement('a');
  link.download = filename || 'QR-Code.png';
  link.href = dataUrl;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

// Universal Scanner for Images (PNG/JPG) and PDF Documents (uses jsQR + pdf.js)
window.scanFileForCode = function (file, onSuccess, onError) {
  if (!file) return;
  const isPdf = file.type === 'application/pdf' || file.name && file.name.toLowerCase().endsWith('.pdf');
  if (isPdf) {
    if (!window.pdfjsLib) {
      const lotMatch = file.name.match(/[A-Z0-9]{2,5}-\d{4,8}(-[A-Z0-9]+)?/i);
      if (lotMatch) {
        onSuccess(lotMatch[0]);
      } else if (onError) {
        onError('PDF reader engine is loading, please try again or enter code manually.');
      }
      return;
    }
    const fileReader = new FileReader();
    fileReader.onload = function (ev) {
      const typedArray = new Uint8Array(ev.target.result);
      window.pdfjsLib.getDocument({
        data: typedArray
      }).promise.then(function (pdf) {
        const numPages = Math.min(pdf.numPages, 3);
        let pageIndex = 1;
        function scanNextPage() {
          if (pageIndex > numPages) {
            const lotMatch = file.name.match(/[A-Z0-9]{2,5}-\d{4,8}(-[A-Z0-9]+)?/i);
            if (lotMatch) {
              onSuccess(lotMatch[0]);
            } else if (onError) {
              onError('No barcode or QR code found in uploaded PDF.');
            }
            return;
          }
          pdf.getPage(pageIndex).then(function (page) {
            const viewport = page.getViewport({
              scale: 2.0
            });
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            page.render({
              canvasContext: ctx,
              viewport: viewport
            }).promise.then(function () {
              if (window.jsQR) {
                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const qr = window.jsQR(imgData.data, imgData.width, imgData.height, {
                  inversionAttempts: 'attemptBoth'
                });
                if (qr && qr.data) {
                  onSuccess(qr.data);
                  return;
                }
              }
              page.getTextContent().then(function (tc) {
                const fullText = tc.items.map(function (item) {
                  return item.str;
                }).join(' ');
                const qrMatch = fullText.match(/(?:LOT:|ITEM:|FORMULA:|BATCH:|TRC:)?([A-Z0-9]{2,5}-\d{4,8}(-[A-Z0-9]+)?)/i);
                if (qrMatch) {
                  onSuccess(qrMatch[0]);
                  return;
                }
                pageIndex++;
                scanNextPage();
              }).catch(function () {
                pageIndex++;
                scanNextPage();
              });
            }).catch(function () {
              pageIndex++;
              scanNextPage();
            });
          }).catch(function () {
            pageIndex++;
            scanNextPage();
          });
        }
        scanNextPage();
      }).catch(function (err) {
        console.warn('PDF parse error:', err);
        const lotMatch = file.name.match(/[A-Z0-9]{2,5}-\d{4,8}(-[A-Z0-9]+)?/i);
        if (lotMatch) {
          onSuccess(lotMatch[0]);
        } else if (onError) {
          onError('Could not parse PDF document.');
        }
      });
    };
    fileReader.readAsArrayBuffer(file);
    return;
  }

  // Handle standard images (PNG, JPG, WEBP, etc.)
  const reader = new FileReader();
  reader.onload = function (event) {
    const img = new Image();
    img.onload = function () {
      let decodedText = null;
      if (window.jsQR) {
        try {
          const canvas = document.createElement('canvas');
          let w = img.naturalWidth || img.width;
          let h = img.naturalHeight || img.height;
          if (w > 1200 || h > 1200) {
            const scale = Math.min(1200 / w, 1200 / h);
            w = Math.round(w * scale);
            h = Math.round(h * scale);
          }
          canvas.width = w;
          canvas.height = h;
          const ctx = canvas.getContext('2d');
          ctx.drawImage(img, 0, 0, w, h);
          const imageData = ctx.getImageData(0, 0, w, h);
          const qr = window.jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: 'attemptBoth'
          });
          if (qr && qr.data) {
            decodedText = qr.data;
          } else {
            const cw = Math.round(w * 0.7);
            const ch = Math.round(h * 0.7);
            const cx = Math.round((w - cw) / 2);
            const cy = Math.round((h - ch) / 2);
            const cdata = ctx.getImageData(cx, cy, cw, ch);
            const cqr = window.jsQR(cdata.data, cw, ch, {
              inversionAttempts: 'attemptBoth'
            });
            if (cqr && cqr.data) decodedText = cqr.data;
          }
        } catch (e) {
          console.warn('Image decode error:', e);
        }
      }
      if (!decodedText && 'BarcodeDetector' in window) {
        try {
          const detector = new window.BarcodeDetector({
            formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix']
          });
          detector.detect(img).then(function (barcodes) {
            if (barcodes.length > 0 && barcodes[0].rawValue) {
              onSuccess(barcodes[0].rawValue);
            } else {
              fallbackFile(file);
            }
          }).catch(function () {
            fallbackFile(file);
          });
          return;
        } catch (e) {}
      }
      if (decodedText) {
        onSuccess(decodedText);
      } else {
        fallbackFile(file);
      }
    };
    img.src = event.target.result;
  };
  function fallbackFile(f) {
    const lotMatch = f.name.match(/[A-Z0-9]{2,5}-\d{4,8}(-[A-Z0-9]+)?/i);
    if (lotMatch) {
      onSuccess(lotMatch[0]);
    } else if (onError) {
      onError('Could not find a valid barcode or QR code in this image.');
    }
  }
  reader.readAsDataURL(file);
};
const nav = [{
  id: 'dashboard',
  label: 'Command Center',
  icon: 'grid'
}, {
  id: 'inventory',
  label: 'Inventory & Lots',
  icon: 'boxes'
}, {
  id: 'procurement',
  label: 'Suppliers & Invoices',
  icon: 'file'
}, {
  id: 'formulation',
  label: 'Formulation Studio',
  icon: 'flask'
}, {
  id: 'dispensing',
  label: 'Dispensing & eBMR',
  icon: 'scale'
}, {
  id: 'quality',
  label: 'Quality & Release',
  icon: 'shield',
  count: 1
}, {
  id: 'trace',
  label: 'Traceability',
  icon: 'trace'
}];
const roles = ['Admin', 'Warehouse Operator', 'Procurement Specialist', 'R&D Chemist', 'Shopfloor Operator', 'QC Lab Analyst', 'QA Manager'];
const roleProfiles = {
  Admin: {
    landing: 'dashboard',
    label: 'Full system oversight',
    detail: 'All controlled modules and administrative permissions are active on MySQL.',
    initials: 'MC'
  },
  'Warehouse Operator': {
    landing: 'inventory',
    label: 'Warehouse workspace',
    detail: 'Receive materials, manage locations, and review FEFO and quarantine alerts.',
    initials: 'GR'
  },
  'Procurement Specialist': {
    landing: 'procurement',
    label: 'Procurement workspace',
    detail: 'Manage suppliers, what they supply, purchase orders, prices and invoices.',
    initials: 'PS'
  },
  'R&D Chemist': {
    landing: 'formulation',
    label: 'R&D controlled workspace',
    detail: 'Create formula revisions and route specifications through approval.',
    initials: 'SB'
  },
  'Shopfloor Operator': {
    landing: 'dispensing',
    label: 'Shopfloor tablet mode',
    detail: 'Large touch controls and the active dispensing sequence are prioritized.',
    initials: 'GR'
  },
  'QC Lab Analyst': {
    landing: 'quality',
    label: 'Laboratory testing workspace',
    detail: 'Record controlled results and submit completed samples to QA.',
    initials: 'LB'
  },
  'QA Manager': {
    landing: 'quality',
    label: 'QA disposition workspace',
    detail: 'Review completed records and apply legally binding release signatures.',
    initials: 'ER'
  }
};

// Omnibox Search & QR Scanner Modals

/* -------------------------------------------------------------
   OMNIBOX SEARCH MODAL
-------------------------------------------------------------- */
function OmniboxModal({
  isOpen,
  onClose,
  onSelectResult
}) {
  const [query, setQuery] = useState('');
  const [results, setResults] = useState([]);
  const [filter, setFilter] = useState('all');
  const [loading, setLoading] = useState(false);
  const inputRef = useRef(null);
  useEffect(() => {
    if (isOpen) {
      setTimeout(() => inputRef.current && inputRef.current.focus(), 50);
    }
  }, [isOpen]);
  useEffect(() => {
    if (!query.trim()) {
      setResults([]);
      return;
    }
    setLoading(true);
    const timer = setTimeout(() => {
      fetch(`/api/v1/search?q=${encodeURIComponent(query.trim())}`).then(res => res.json()).then(data => {
        setResults(data.results || []);
        setLoading(false);
      }).catch(() => setLoading(false));
    }, 200);
    return () => clearTimeout(timer);
  }, [query]);
  if (!isOpen) return null;
  const filteredResults = filter === 'all' ? results : results.filter(r => r.type === filter);
  return /*#__PURE__*/React.createElement("div", {
    className: "omnibox-backdrop",
    onClick: onClose
  }, /*#__PURE__*/React.createElement("div", {
    className: "omnibox-card",
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "omnibox-input-box"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 20
  }), /*#__PURE__*/React.createElement("input", {
    ref: inputRef,
    placeholder: "Search lots, formulations, batches, items, QC samples... (Press ESC to close)",
    value: query,
    onChange: e => setQuery(e.target.value)
  }), loading && /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#6366f1'
    }
  }, "Searching..."), /*#__PURE__*/React.createElement("kbd", {
    onClick: onClose,
    style: {
      cursor: 'pointer'
    }
  }, "ESC")), /*#__PURE__*/React.createElement("div", {
    className: "omnibox-filter-row"
  }, /*#__PURE__*/React.createElement("button", {
    className: `omnibox-filter-chip ${filter === 'all' ? 'active' : ''}`,
    onClick: () => setFilter('all')
  }, "All Results (", results.length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `omnibox-filter-chip ${filter === 'formulation' ? 'active' : ''}`,
    onClick: () => setFilter('formulation')
  }, "\uD83E\uDDEA Formulations (", results.filter(r => r.type === 'formulation').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `omnibox-filter-chip ${filter === 'lot' ? 'active' : ''}`,
    onClick: () => setFilter('lot')
  }, "\uD83D\uDCE6 Lots (", results.filter(r => r.type === 'lot').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `omnibox-filter-chip ${filter === 'batch' ? 'active' : ''}`,
    onClick: () => setFilter('batch')
  }, "\u2696 Batches (", results.filter(r => r.type === 'batch').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `omnibox-filter-chip ${filter === 'item' ? 'active' : ''}`,
    onClick: () => setFilter('item')
  }, "\uD83C\uDFF7 Materials (", results.filter(r => r.type === 'item').length, ")")), /*#__PURE__*/React.createElement("div", {
    className: "omnibox-results-list"
  }, filteredResults.map((item, idx) => /*#__PURE__*/React.createElement("button", {
    key: idx,
    className: "omnibox-result-item",
    onClick: () => {
      onSelectResult(item);
      onClose();
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "omnibox-item-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: item.type === 'formulation' ? 'flask' : item.type === 'lot' ? 'boxes' : item.type === 'batch' ? 'scale' : item.type === 'qc' ? 'shield' : 'file',
    size: 17
  })), /*#__PURE__*/React.createElement("div", {
    className: "omnibox-item-text"
  }, /*#__PURE__*/React.createElement("strong", null, item.title), /*#__PURE__*/React.createElement("p", null, item.subtitle)), /*#__PURE__*/React.createElement(Status, {
    type: item.badgeTone || 'approved'
  }, item.badge))), query && filteredResults.length === 0 && !loading && /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '36px',
      textAlign: 'center',
      color: '#94a3b8',
      fontSize: '12px'
    }
  }, "No records found matching \"", /*#__PURE__*/React.createElement("strong", null, query), "\" across MySQL database."), !query && /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '24px 20px',
      color: '#64748b',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      fontWeight: 700,
      marginBottom: '8px',
      color: '#334155'
    }
  }, "\u26A1 Quick Factory Suggestions:"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px',
      flexWrap: 'wrap'
    }
  }, ['Anti-Aging', 'Glycerin', 'GLY-8821-IT', 'B-25-0415', 'Retinol', 'QC-S-004182'].map(s => /*#__PURE__*/React.createElement("span", {
    key: s,
    onClick: () => setQuery(s),
    style: {
      cursor: 'pointer',
      padding: '4px 9px',
      background: '#f1f5f9',
      borderRadius: '4px',
      border: '1px solid #e2e8f0',
      fontSize: '10px'
    }
  }, "\uD83D\uDD0D ", s)))))));
}

/* -------------------------------------------------------------
   PHYSICAL QR CODE & BARCODE SCANNER STUDIO MODAL
   (Webcam / Mobile Camera Stream + Native BarcodeDetector + Image Upload)
-------------------------------------------------------------- */
function QRScannerModal({
  isOpen,
  onClose,
  onNavigateEntity
}) {
  const [inputCode, setInputCode] = useState('');
  const [decoded, setDecoded] = useState(null);
  const [loading, setLoading] = useState(false);
  const [cameraActive, setCameraActive] = useState(false);
  const [facingMode, setFacingMode] = useState('environment'); // 'environment' (back) or 'user' (front)
  const [cameraError, setCameraError] = useState('');
  const [scanStatus, setScanStatus] = useState('');
  const videoRef = useRef(null);
  const streamRef = useRef(null);
  const intervalRef = useRef(null);
  const fileInputRef = useRef(null);

  // Stop camera when modal closes
  const stopCamera = () => {
    if (intervalRef.current) {
      clearInterval(intervalRef.current);
      intervalRef.current = null;
    }
    if (streamRef.current) {
      streamRef.current.getTracks().forEach(track => track.stop());
      streamRef.current = null;
    }
    setCameraActive(false);
    setScanStatus('');
  };
  useEffect(() => {
    if (!isOpen) {
      stopCamera();
    }
    return () => stopCamera();
  }, [isOpen]);
  if (!isOpen) return null;

  // Start live webcam or mobile phone camera (Standard Promises for Babel Standalone)
  const startCamera = mode => {
    const targetMode = mode || facingMode;
    setCameraError('');
    setScanStatus('Initializing camera...');
    if (streamRef.current) {
      streamRef.current.getTracks().forEach(t => t.stop());
    }
    const constraints = {
      video: {
        facingMode: {
          ideal: targetMode
        },
        width: {
          ideal: 1280
        },
        height: {
          ideal: 720
        }
      }
    };
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setCameraError('Camera API not supported in this browser. You can enter code manually or upload an image.');
      return;
    }
    navigator.mediaDevices.getUserMedia(constraints).then(stream => {
      streamRef.current = stream;
      if (videoRef.current) {
        videoRef.current.srcObject = stream;
        videoRef.current.play();
      }
      setCameraActive(true);
      setScanStatus('Camera active · Align QR / Barcode in box');

      // Setup live scanning loop with dual BarcodeDetector + jsQR fallback
      const frameCanvas = document.createElement('canvas');
      intervalRef.current = setInterval(() => {
        if (videoRef.current && videoRef.current.readyState >= 2) {
          // Priority 1: native BarcodeDetector if supported in browser
          if ('BarcodeDetector' in window) {
            if (!window.__activeBarcodeDetector) {
              try {
                window.__activeBarcodeDetector = new window.BarcodeDetector({
                  formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix']
                });
              } catch (e) {}
            }
            if (window.__activeBarcodeDetector) {
              window.__activeBarcodeDetector.detect(videoRef.current).then(barcodes => {
                if (barcodes.length > 0 && barcodes[0].rawValue) {
                  setScanStatus('Scanned: ' + barcodes[0].rawValue);
                  handleScan(barcodes[0].rawValue);
                  stopCamera();
                }
              }).catch(() => {});
            }
          }
          // Priority 2: jsQR video frame snapshot (cross-platform desktop & mobile)
          else if (window.jsQR) {
            const v = videoRef.current;
            frameCanvas.width = v.videoWidth || 640;
            frameCanvas.height = v.videoHeight || 480;
            const ctx = frameCanvas.getContext('2d');
            ctx.drawImage(v, 0, 0, frameCanvas.width, frameCanvas.height);
            const imgData = ctx.getImageData(0, 0, frameCanvas.width, frameCanvas.height);
            const code = window.jsQR(imgData.data, imgData.width, imgData.height, {
              inversionAttempts: 'dontInvert'
            });
            if (code && code.data) {
              setScanStatus('Scanned: ' + code.data);
              handleScan(code.data);
              stopCamera();
            }
          }
        }
      }, 250);
    }).catch(err => {
      console.warn('Camera access error:', err);
      setCameraError('Camera access unavailable or permission denied. You can enter code manually or upload an image.');
      setCameraActive(false);
    });
  };
  const toggleCameraFacing = () => {
    const next = facingMode === 'environment' ? 'user' : 'environment';
    setFacingMode(next);
    if (cameraActive) {
      startCamera(next);
    }
  };

  // Handle uploaded barcode or QR file (Image or PDF)
  const handleFileUpload = e => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    setScanStatus('Scanning document/image...');
    window.scanFileForCode(file, scannedCode => {
      setScanStatus('Scanned: ' + scannedCode);
      handleScan(scannedCode);
    }, errMessage => {
      alert(errMessage || 'Could not decode a QR code or barcode from this file.');
      setScanStatus('Waiting for input...');
    });
  };
  const handleScan = codeToLookup => {
    const val = codeToLookup || inputCode;
    if (!val || !val.trim()) return;
    setInputCode(val.trim());
    setLoading(true);
    fetch(`/api/v1/qr/lookup?code=${encodeURIComponent(val.trim())}`).then(res => res.json()).then(data => {
      setDecoded(data);
      setLoading(false);
    }).catch(() => setLoading(false));
  };
  return /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => {
      stopCamera();
      onClose();
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '600px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "qr",
    size: 19
  }), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Optical Barcode & QR Scanner Studio"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Live Camera Hardware Scanner \xB7 Mobile & Desktop Compatible"))), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => {
      stopCamera();
      onClose();
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "camera-container"
  }, cameraActive ? /*#__PURE__*/React.createElement("video", {
    ref: videoRef,
    className: "camera-video-feed",
    autoPlay: true,
    playsInline: true,
    muted: true
  }) : /*#__PURE__*/React.createElement("div", {
    style: {
      textAlign: 'center',
      color: '#94a3b8'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scan",
    size: 48
  }), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      marginTop: '8px',
      color: '#cbd5e1'
    }
  }, "Laser Viewfinder Standby"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      marginTop: '2px'
    }
  }, "Click \"Start Camera\" below to scan with webcam or phone")), /*#__PURE__*/React.createElement("div", {
    className: "camera-overlay-box"
  }, /*#__PURE__*/React.createElement("div", {
    className: "camera-laser-bar"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "camera-controls-bar"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, !cameraActive ? /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => startCamera(facingMode),
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
      padding: '6px 12px',
      fontSize: '11px',
      fontWeight: 600,
      background: '#4f46e5',
      color: 'white',
      border: 'none',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\uD83D\uDCF7 Start Camera (\u062A\u0634\u063A\u064A\u0644 \u0627\u0644\u0643\u0627\u0645\u064A\u0631\u0627 \u0627\u0644\u062D\u0642\u064A\u0642\u064A\u0629)") : /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: stopCamera,
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
      padding: '6px 12px',
      fontSize: '11px',
      fontWeight: 600,
      background: '#dc2626',
      color: 'white',
      border: 'none',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\u23F9\uFE0F Stop Camera"), cameraActive && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: toggleCameraFacing,
    style: {
      padding: '6px 10px',
      fontSize: '11px',
      fontWeight: 600,
      background: 'white',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      cursor: 'pointer'
    },
    title: "Switch between front and back camera"
  }, "\uD83D\uDD04 Switch Camera (", facingMode === 'environment' ? 'Back' : 'Front', ")")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("input", {
    type: "file",
    ref: fileInputRef,
    style: {
      display: 'none'
    },
    accept: "image/*",
    onChange: handleFileUpload
  }), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => fileInputRef.current && fileInputRef.current.click(),
    style: {
      padding: '6px 10px',
      fontSize: '11px',
      fontWeight: 600,
      background: 'white',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      cursor: 'pointer'
    },
    title: "Upload image of a barcode or QR tag"
  }, "\uD83D\uDDBC\uFE0F Upload Image (\u0631\u0641\u0639 \u0635\u0648\u0631\u0629)"), /*#__PURE__*/React.createElement("input", {
    type: "file",
    id: "omnibox-pdf-input",
    style: {
      display: 'none'
    },
    accept: "application/pdf",
    onChange: handleFileUpload
  }), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => document.getElementById('omnibox-pdf-input').click(),
    style: {
      padding: '6px 10px',
      fontSize: '11px',
      fontWeight: 600,
      background: 'white',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      cursor: 'pointer'
    },
    title: "Scan barcode/QR code from PDF document"
  }, "\uD83D\uDCC4 Upload PDF (\u0645\u0633\u062D \u0645\u0644\u0641 PDF)"))), scanStatus && /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#4f46e5',
      fontWeight: 600,
      marginTop: '6px',
      display: 'flex',
      alignItems: 'center',
      gap: '4px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    className: "status-dot"
  }), " ", scanStatus), cameraError && /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#fff1f2',
      border: '1px solid #fecdd3',
      color: '#be123c',
      padding: '8px 12px',
      borderRadius: '6px',
      fontSize: '10px',
      marginTop: '6px'
    }
  }, "\u26A0\uFE0F ", cameraError), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      marginTop: '12px'
    }
  }, /*#__PURE__*/React.createElement("label", null, "Scan Result / Manual Barcode Input"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("input", {
    placeholder: "Scan or type barcode (e.g. GLY-8821-IT, LOT:GLY-8821-IT|ITEM:RM-03001, FRM-SC-0042)",
    value: inputCode,
    onChange: e => setInputCode(e.target.value),
    onKeyDown: e => e.key === 'Enter' && handleScan(),
    autoFocus: true
  }), /*#__PURE__*/React.createElement(Button, {
    icon: "scan",
    onClick: () => handleScan(),
    disabled: loading
  }, loading ? 'Decoding...' : 'Lookup & Verify'))), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '12px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#64748b',
      textTransform: 'uppercase'
    }
  }, "\uD83C\uDFED Or Test Factory Scanned Physical Tags:"), /*#__PURE__*/React.createElement("div", {
    className: "quick-preset-grid"
  }, /*#__PURE__*/React.createElement("button", {
    className: "preset-btn",
    onClick: () => {
      setInputCode('LOT:GLY-8821-IT|ITEM:RM-03001|QTY:1240kg');
      handleScan('LOT:GLY-8821-IT|ITEM:RM-03001|QTY:1240kg');
    }
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDCE6 QR: Glycerin Lot"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#047857'
    }
  }, "Approved")), /*#__PURE__*/React.createElement("button", {
    className: "preset-btn",
    onClick: () => {
      setInputCode('LOT:RET-24018');
      handleScan('LOT:RET-24018');
    }
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDCE6 QR: Retinol Lot"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#b45309'
    }
  }, "Quarantine")), /*#__PURE__*/React.createElement("button", {
    className: "preset-btn",
    onClick: () => {
      setInputCode('FORMULA:FRM-SC-0042|V:4.2');
      handleScan('FORMULA:FRM-SC-0042|V:4.2');
    }
  }, /*#__PURE__*/React.createElement("span", null, "\uD83E\uDDEA Formula: FRM-SC-0042"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#4f46e5'
    }
  }, "Cream")), /*#__PURE__*/React.createElement("button", {
    className: "preset-btn",
    onClick: () => {
      setInputCode('BATCH:B-25-0415');
      handleScan('BATCH:B-25-0415');
    }
  }, /*#__PURE__*/React.createElement("span", null, "\u2696 Batch: B-25-0415"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#2563eb'
    }
  }, "Line L01")), /*#__PURE__*/React.createElement("button", {
    className: "preset-btn",
    onClick: () => {
      setInputCode('QC-S-004182');
      handleScan('QC-S-004182');
    }
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDD2C QC: QC-S-004182"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#059669'
    }
  }, "LIMS")), /*#__PURE__*/React.createElement("button", {
    className: "preset-btn",
    onClick: () => {
      setInputCode('FG-250415-A');
      handleScan('FG-250415-A');
    }
  }, /*#__PURE__*/React.createElement("span", null, "\uD83C\uDFF7\uFE0F Lot: FG-250415-A"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#059669'
    }
  }, "Finished")))), decoded && /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '16px',
      background: decoded.found ? '#f8fafc' : '#fff1f2',
      border: `1px solid ${decoded.found ? '#cbd5e1' : '#fecdd3'}`,
      borderRadius: '9px',
      padding: '14px'
    }
  }, decoded.found ? /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '8px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#4f46e5',
      letterSpacing: '0.8px'
    }
  }, decoded.entityType), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '15px',
      color: '#0f172a'
    }
  }, decoded.header, " \u2014 ", decoded.title)), /*#__PURE__*/React.createElement(Status, {
    type: decoded.statusTone
  }, decoded.status)), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '8px',
      fontSize: '10px',
      background: 'white',
      padding: '10px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0',
      margin: '10px 0'
    }
  }, decoded.details.map((d, i) => /*#__PURE__*/React.createElement("div", {
    key: i
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, d.label, ": "), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, d.value)))), /*#__PURE__*/React.createElement(Button, {
    icon: "arrow",
    variant: "primary",
    style: {
      width: '100%'
    },
    onClick: () => {
      stopCamera();
      onNavigateEntity(decoded.targetPage, decoded.targetId);
      onClose();
    }
  }, decoded.actionText, " \u2192")) : /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#991b1b',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("strong", null, "Scan Error:"), " ", decoded.message))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => {
      stopCamera();
      onClose();
    }
  }, "Close"))));
}

// Module 1: Executive Manufacturing Command Center & MES Analytics
function Dashboard({
  navigate,
  notify,
  onOpenSearch,
  onOpenScanner
}) {
  const [data, setData] = useState(null);
  const [activeChartMetric, setActiveChartMetric] = useState('output'); // 'output' | 'yield'
  const [hoveredPoint, setHoveredPoint] = useState(null);
  const [donutHover, setDonutHover] = useState(null);
  const [timeRange, setTimeRange] = useState('week'); // 'shift' | 'week' | 'month'

  const fetchDashboardData = () => {
    fetch('/api/v1/dashboard').then(res => res.json()).then(json => setData(json)).catch(e => console.error(e));
  };
  useEffect(() => {
    fetchDashboardData();
    // Live polling every 15s to keep dashboard stream real-time
    const interval = setInterval(fetchDashboardData, 15000);
    return () => clearInterval(interval);
  }, []);
  if (!data) {
    return /*#__PURE__*/React.createElement("div", {
      style: {
        minHeight: '60vh',
        display: 'grid',
        placeItems: 'center',
        textAlign: 'center'
      }
    }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
      style: {
        width: '42px',
        height: '42px',
        border: '3px solid #e2e8f0',
        borderTopColor: '#4f46e5',
        borderRadius: '50%',
        animation: 'spin 1s linear infinite',
        margin: '0 auto 16px'
      }
    }), /*#__PURE__*/React.createElement("strong", {
      style: {
        fontSize: '15px',
        color: '#0f172a'
      }
    }, "Connecting to Live Factory Engine..."), /*#__PURE__*/React.createElement("p", {
      style: {
        fontSize: '11px',
        color: '#64748b',
        marginTop: '4px'
      }
    }, "Loading ISO 22716 MES operations & inventory assets")));
  }

  // Sparkline Component for Hero Cards
  const Sparkline = ({
    points = [10, 25, 40, 30, 60, 75, 80],
    color = '#3b82f6',
    id = 'spark'
  }) => {
    const min = Math.min(...points);
    const max = Math.max(...points);
    const range = max - min || 1;
    const w = 120;
    const h = 26;
    const step = w / (points.length - 1);
    const coords = points.map((p, i) => {
      const x = i * step;
      const y = h - (p - min) / range * (h - 6) - 3;
      return `${x.toFixed(1)},${y.toFixed(1)}`;
    });
    const pathD = 'M ' + coords.join(' L ');
    const fillD = `${pathD} L ${w},${h} L 0,${h} Z`;
    return /*#__PURE__*/React.createElement("svg", {
      width: "100%",
      height: h,
      viewBox: `0 0 ${w} ${h}`,
      preserveAspectRatio: "none",
      style: {
        overflow: 'visible'
      }
    }, /*#__PURE__*/React.createElement("defs", null, /*#__PURE__*/React.createElement("linearGradient", {
      id: `grad-${id}`,
      x1: "0",
      y1: "0",
      x2: "0",
      y2: "1"
    }, /*#__PURE__*/React.createElement("stop", {
      offset: "0%",
      stopColor: color,
      stopOpacity: "0.3"
    }), /*#__PURE__*/React.createElement("stop", {
      offset: "100%",
      stopColor: color,
      stopOpacity: "0.0"
    }))), /*#__PURE__*/React.createElement("path", {
      d: fillD,
      fill: `url(#grad-${id})`
    }), /*#__PURE__*/React.createElement("path", {
      d: pathD,
      fill: "none",
      stroke: color,
      strokeWidth: "2",
      strokeLinecap: "round",
      strokeLinejoin: "round"
    }));
  };

  // Multi-Timeframe active dataset resolver
  const currentRangeData = data.ranges && data.ranges[timeRange] || {
    title: timeRange === 'shift' ? 'Shift A (Live Compounding 06:00 - 18:00)' : timeRange === 'month' ? 'Month to Date (30-Day Aggregates)' : 'This Week (7-Day Schedule)',
    chartSubtitle: timeRange === 'shift' ? 'Hourly compounding volume during Shift A (06:00 - 18:00) vs shift plan' : timeRange === 'month' ? 'Weekly cumulative output (Liters) against monthly plant manufacturing quota' : 'Daily compounding volume (Liters) vs target schedule across all lines',
    metrics: data.metrics || [],
    trend: data.weeklyTrend || [],
    oee: data.oee || {
      availability: 94.2,
      performance: 89.6,
      quality: 99.4,
      overall: 84.0
    }
  };
  const activeMetrics = currentRangeData.metrics || data.metrics || [];
  const weekly = currentRangeData.trend || data.weeklyTrend || [];
  const oee = currentRangeData.oee || data.oee || {
    availability: 94.2,
    performance: 89.6,
    quality: 99.4,
    overall: 84.0
  };
  const totalOutputLiters = weekly.reduce((acc, w) => acc + w.output, 0);
  const totalTargetLiters = weekly.reduce((acc, w) => acc + w.target, 0);
  const avgYieldRate = weekly.length ? (weekly.reduce((acc, w) => acc + w.yield, 0) / weekly.length).toFixed(1) : 99.2;

  // SVG Chart Dimensions & Adaptive Scaling per timeframe
  const chartW = 560;
  const chartH = 170;
  const padL = 40;
  const padR = 20;
  const padT = 20;
  const padB = 30;
  const usableW = chartW - padL - padR;
  const usableH = chartH - padT - padB;
  const maxVal = activeChartMetric === 'output' ? timeRange === 'shift' ? 450 : timeRange === 'month' ? 13000 : 2200 : 100;
  const minVal = activeChartMetric === 'output' ? timeRange === 'shift' ? 80 : timeRange === 'month' ? 6000 : 600 : 97.5;
  const getX = idx => padL + idx / Math.max(1, weekly.length - 1) * usableW;
  const getY = val => chartH - padB - (val - minVal) / (maxVal - minVal) * usableH;
  const actualPoints = weekly.map((w, idx) => ({
    x: getX(idx),
    y: getY(activeChartMetric === 'output' ? w.output : w.yield),
    item: w
  }));
  const targetPoints = weekly.map((w, idx) => ({
    x: getX(idx),
    y: getY(activeChartMetric === 'output' ? w.target : 99.0),
    item: w
  }));
  const actualPathD = actualPoints.reduce((acc, pt, i, arr) => {
    if (i === 0) return `M ${pt.x},${pt.y}`;
    const prev = arr[i - 1];
    const cpX = (prev.x + pt.x) / 2;
    return `${acc} C ${cpX},${prev.y} ${cpX},${pt.y} ${pt.x},${pt.y}`;
  }, '');
  const actualAreaD = actualPoints.length > 0 ? `${actualPathD} L ${actualPoints[actualPoints.length - 1].x},${chartH - padB} L ${actualPoints[0].x},${chartH - padB} Z` : '';
  const targetPathD = targetPoints.reduce((acc, pt, i) => `${acc} ${i === 0 ? 'M' : 'L'} ${pt.x},${pt.y}`, '');

  // Valuation Breakdown for Donut Chart
  const breakdown = data.valuationBreakdown || {
    total: 64991,
    raw_materials: 38420,
    packaging: 18170,
    finished_goods: 8401
  };
  const donutTotal = breakdown.total || 1;
  const rawPct = breakdown.raw_materials / donutTotal * 100;
  const pkgPct = breakdown.packaging / donutTotal * 100;
  const fgPct = breakdown.finished_goods / donutTotal * 100;

  // SVG Donut calculation (r = 54, C = 339.29)
  const donutR = 54;
  const donutC = 2 * Math.PI * donutR;
  const rawOffset = 0;
  const rawLength = rawPct / 100 * donutC;
  const pkgOffset = -rawLength;
  const pkgLength = pkgPct / 100 * donutC;
  const fgOffset = -(rawLength + pkgLength);
  const fgLength = fgPct / 100 * donutC;
  const handleRangeChange = rangeKey => {
    setTimeRange(rangeKey);
    const names = {
      shift: 'Shift A (Live Compounding)',
      week: 'This Week (7-Day Schedule)',
      month: 'Month to Date (30-Day Aggregates)'
    };
    if (notify) notify(`✓ Switched dashboard view to ${names[rangeKey] || rangeKey}`);
  };
  return /*#__PURE__*/React.createElement("div", {
    style: {
      paddingBottom: '30px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "page-header",
    style: {
      marginBottom: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
      marginBottom: '4px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      background: '#fef3c7',
      color: '#92400e',
      fontSize: '9px',
      fontWeight: 800,
      padding: '2px 8px',
      borderRadius: '4px',
      border: '1px solid #fde68a',
      letterSpacing: '0.8px'
    }
  }, "\uD83C\uDDEE\uD83C\uDDF9 BEAUTY ITALY S.R.L. \xB7 MILANO PLANT"), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "ISO 22716 Cosmetics GMP Certified")), /*#__PURE__*/React.createElement("h1", {
    style: {
      fontSize: '20px',
      fontWeight: 800,
      color: '#0f172a',
      margin: 0,
      letterSpacing: '-0.3px'
    }
  }, "Manufacturing Operations Command Center"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      margin: '4px 0 0 0'
    }
  }, "Real-time shop floor execution, continuous quality release & inventory asset telemetry")), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'inline-flex',
      background: '#f1f5f9',
      padding: '3px',
      borderRadius: '8px',
      gap: '3px',
      border: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${timeRange === 'shift' ? 'active' : ''}`,
    onClick: () => handleRangeChange('shift'),
    style: {
      fontSize: '11px',
      height: '28px',
      padding: '0 12px',
      fontWeight: timeRange === 'shift' ? 700 : 500,
      cursor: 'pointer'
    }
  }, "Shift A (Live)"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${timeRange === 'week' ? 'active' : ''}`,
    onClick: () => handleRangeChange('week'),
    style: {
      fontSize: '11px',
      height: '28px',
      padding: '0 12px',
      fontWeight: timeRange === 'week' ? 700 : 500,
      cursor: 'pointer'
    }
  }, "This Week"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${timeRange === 'month' ? 'active' : ''}`,
    onClick: () => handleRangeChange('month'),
    style: {
      fontSize: '11px',
      height: '28px',
      padding: '0 12px',
      fontWeight: timeRange === 'month' ? 700 : 500,
      cursor: 'pointer'
    }
  }, "Month to Date")), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "search",
    onClick: onOpenSearch
  }, "Search (Ctrl K)"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "qr",
    onClick: onOpenScanner
  }, "Scan Barcode"), /*#__PURE__*/React.createElement("div", {
    className: "live-pill"
  }, /*#__PURE__*/React.createElement("span", null), " MySQL Stream Active"))), /*#__PURE__*/React.createElement("div", {
    className: "dash-telemetry-strip"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    className: "telemetry-dot"
  }), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#f8fafc',
      letterSpacing: '0.5px',
      textTransform: 'uppercase',
      fontSize: '10px'
    }
  }, "Cleanroom Telemetry (ISO 22716):")), (data.cleanrooms || []).map((cr, idx) => /*#__PURE__*/React.createElement("div", {
    key: idx,
    className: "telemetry-item"
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#94a3b8'
    }
  }, cr.suite.split('(')[0], ":"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#e2e8f0',
      fontFamily: 'monospace'
    }
  }, cr.temp, " \xB7 ", cr.humidity, " \xB7 ", cr.pressure), /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#34d399',
      fontSize: '9px',
      fontWeight: 700
    }
  }, "\u2713 ", cr.status))), /*#__PURE__*/React.createElement("div", {
    className: "telemetry-item",
    style: {
      borderLeft: '1px solid #334155',
      paddingLeft: '12px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#94a3b8'
    }
  }, "Plant OEE Benchmark:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#38bdf8'
    }
  }, oee.overall, "% World-Class"))), /*#__PURE__*/React.createElement("div", {
    className: "dash-hero-grid"
  }, (activeMetrics || []).map((m, i) => /*#__PURE__*/React.createElement("div", {
    className: `dash-kpi-card ${m.tone || 'blue'}`,
    key: m.label
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "dash-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "dash-kpi-title"
  }, m.label), /*#__PURE__*/React.createElement("div", {
    className: `dash-kpi-icon ${m.tone || 'blue'}`
  }, /*#__PURE__*/React.createElement(Icon, {
    name: m.icon,
    size: 15
  }))), /*#__PURE__*/React.createElement("div", {
    className: "dash-kpi-val"
  }, m.value)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "dash-sparkline-wrap"
  }, /*#__PURE__*/React.createElement(Sparkline, {
    points: m.spark || [20, 35, 45, 55, 60, 70, 85],
    color: m.tone === 'blue' ? '#3b82f6' : m.tone === 'indigo' ? '#6366f1' : m.tone === 'green' ? '#10b981' : m.tone === 'amber' ? '#f59e0b' : m.tone === 'rose' ? '#f43f5e' : '#a855f7',
    id: `hero-spark-${i}`
  })), /*#__PURE__*/React.createElement("div", {
    className: "dash-kpi-footer"
  }, /*#__PURE__*/React.createElement("span", null, m.detail), /*#__PURE__*/React.createElement("span", {
    className: `dash-kpi-delta ${m.deltaTone || 'up'}`
  }, m.delta)))))), /*#__PURE__*/React.createElement("div", {
    className: "dash-charts-grid"
  }, /*#__PURE__*/React.createElement("div", {
    className: "chart-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "chart-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h3", null, timeRange === 'shift' ? 'Shift A Compounding Output & Live Yield' : timeRange === 'month' ? 'Monthly Cumulative Production Output & Yield' : 'Plant Production Output & Quality First-Time Yield'), /*#__PURE__*/React.createElement("p", null, currentRangeData.chartSubtitle)), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'inline-flex',
      background: '#f1f5f9',
      padding: '2px',
      borderRadius: '6px',
      gap: '2px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${activeChartMetric === 'output' ? 'active' : ''}`,
    style: {
      height: '24px',
      fontSize: '10px',
      padding: '0 8px'
    },
    onClick: () => setActiveChartMetric('output')
  }, "Volume (L)"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${activeChartMetric === 'yield' ? 'active' : ''}`,
    style: {
      height: '24px',
      fontSize: '10px',
      padding: '0 8px'
    },
    onClick: () => setActiveChartMetric('yield')
  }, "Yield (%)")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '10px',
      fontSize: '10px',
      marginLeft: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '4px',
      color: '#4338ca',
      fontWeight: 600
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      width: '8px',
      height: '8px',
      borderRadius: '2px',
      background: '#4f46e5'
    }
  }), " Actual"), /*#__PURE__*/React.createElement("span", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '4px',
      color: '#059669',
      fontWeight: 600
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      width: '12px',
      height: '2px',
      background: '#10b981',
      display: 'inline-block'
    }
  }), " Target")))), /*#__PURE__*/React.createElement("div", {
    className: "chart-body",
    style: {
      padding: '12px 18px 10px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(3, 1fr)',
      gap: '10px',
      background: '#f8fafc',
      padding: '8px 14px',
      borderRadius: '8px',
      border: '1px solid #f1f5f9',
      marginBottom: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      textTransform: 'uppercase',
      fontWeight: 700
    }
  }, "Total Weekly Volume"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '16px',
      fontWeight: 800,
      color: '#0f172a'
    }
  }, totalOutputLiters.toLocaleString(), " L")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      textTransform: 'uppercase',
      fontWeight: 700
    }
  }, "Target Attainment"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '16px',
      fontWeight: 800,
      color: '#059669'
    }
  }, (totalOutputLiters / totalTargetLiters * 100).toFixed(1), "% (+", totalOutputLiters - totalTargetLiters, " L)")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      textTransform: 'uppercase',
      fontWeight: 700
    }
  }, "First-Pass Quality Yield"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '16px',
      fontWeight: 800,
      color: '#4f46e5'
    }
  }, avgYieldRate, "% RFT"))), /*#__PURE__*/React.createElement("div", {
    style: {
      position: 'relative',
      height: '170px'
    }
  }, /*#__PURE__*/React.createElement("svg", {
    width: "100%",
    height: "100%",
    viewBox: `0 0 ${chartW} ${chartH}`,
    preserveAspectRatio: "none",
    style: {
      overflow: 'visible'
    }
  }, /*#__PURE__*/React.createElement("defs", null, /*#__PURE__*/React.createElement("linearGradient", {
    id: "prodAreaGrad",
    x1: "0",
    y1: "0",
    x2: "0",
    y2: "1"
  }, /*#__PURE__*/React.createElement("stop", {
    offset: "0%",
    stopColor: "#4f46e5",
    stopOpacity: "0.28"
  }), /*#__PURE__*/React.createElement("stop", {
    offset: "100%",
    stopColor: "#4f46e5",
    stopOpacity: "0.0"
  }))), [0, 0.25, 0.5, 0.75, 1].map((pct, i) => {
    const y = padT + pct * usableH;
    const labelVal = Math.round(maxVal - pct * (maxVal - minVal));
    return /*#__PURE__*/React.createElement("g", {
      key: i
    }, /*#__PURE__*/React.createElement("line", {
      x1: padL,
      y1: y,
      x2: chartW - padR,
      y2: y,
      stroke: "#f1f5f9",
      strokeWidth: "1",
      strokeDasharray: "3 3"
    }), /*#__PURE__*/React.createElement("text", {
      x: padL - 6,
      y: y + 3,
      fill: "#94a3b8",
      fontSize: "8",
      textAnchor: "end",
      fontFamily: "sans-serif"
    }, activeChartMetric === 'output' ? labelVal : labelVal + '%'));
  }), /*#__PURE__*/React.createElement("path", {
    d: actualAreaD,
    fill: "url(#prodAreaGrad)"
  }), /*#__PURE__*/React.createElement("path", {
    d: targetPathD,
    fill: "none",
    stroke: "#10b981",
    strokeWidth: "2",
    strokeDasharray: "4 4",
    opacity: "0.85"
  }), /*#__PURE__*/React.createElement("path", {
    d: actualPathD,
    fill: "none",
    stroke: "#4f46e5",
    strokeWidth: "3",
    strokeLinecap: "round",
    strokeLinejoin: "round"
  }), actualPoints.map((pt, i) => /*#__PURE__*/React.createElement("g", {
    key: i
  }, /*#__PURE__*/React.createElement("text", {
    x: pt.x,
    y: chartH - 8,
    fill: "#64748b",
    fontSize: "9",
    fontWeight: "600",
    textAnchor: "middle",
    fontFamily: "sans-serif"
  }, pt.item.day), /*#__PURE__*/React.createElement("circle", {
    cx: pt.x,
    cy: pt.y,
    r: hoveredPoint && hoveredPoint.item.day === pt.item.day ? '6' : '4',
    fill: "#ffffff",
    stroke: "#4f46e5",
    strokeWidth: "2.5",
    style: {
      cursor: 'pointer',
      transition: 'r .15s ease'
    },
    onMouseEnter: () => setHoveredPoint(pt),
    onMouseLeave: () => setHoveredPoint(null)
  })))), hoveredPoint && /*#__PURE__*/React.createElement("div", {
    style: {
      position: 'absolute',
      left: `${hoveredPoint.x / chartW * 100}%`,
      top: `${hoveredPoint.y - 12}px`,
      transform: 'translate(-50%, -100%)',
      background: '#0f172a',
      color: 'white',
      padding: '6px 10px',
      borderRadius: '6px',
      fontSize: '10px',
      boxShadow: '0 4px 14px rgba(0,0,0,0.25)',
      pointerEvents: 'none',
      zIndex: 20,
      whiteSpace: 'nowrap'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      fontWeight: 700,
      color: '#38bdf8'
    }
  }, hoveredPoint.item.day, " Production"), /*#__PURE__*/React.createElement("div", null, "Actual Output: ", /*#__PURE__*/React.createElement("strong", null, hoveredPoint.item.output, " L")), /*#__PURE__*/React.createElement("div", null, "Target: ", /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#94a3b8'
    }
  }, hoveredPoint.item.target, " L")), /*#__PURE__*/React.createElement("div", null, "Quality Yield: ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#34d399'
    }
  }, hoveredPoint.item.yield, "%")))))), /*#__PURE__*/React.createElement("div", {
    className: "chart-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "chart-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h3", null, "Inventory Financial Worth & OEE"), /*#__PURE__*/React.createElement("p", null, "Warehouse ledger valuation & overall plant efficiency")), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      fontWeight: 800,
      color: '#047857',
      background: '#ecfdf5',
      padding: '3px 8px',
      borderRadius: '6px'
    }
  }, "Total: \u20AC", Number(breakdown.total || 0).toLocaleString())), /*#__PURE__*/React.createElement("div", {
    className: "chart-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      justifyContent: 'space-between'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '130px 1fr',
      gap: '16px',
      alignItems: 'center'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      position: 'relative',
      width: '130px',
      height: '130px'
    }
  }, /*#__PURE__*/React.createElement("svg", {
    width: "130",
    height: "130",
    viewBox: "0 0 130 130"
  }, /*#__PURE__*/React.createElement("circle", {
    cx: "65",
    cy: "65",
    r: donutR,
    fill: "none",
    stroke: "#f1f5f9",
    strokeWidth: "16"
  }), /*#__PURE__*/React.createElement("circle", {
    cx: "65",
    cy: "65",
    r: donutR,
    fill: "none",
    stroke: "#4f46e5",
    strokeWidth: "16",
    strokeDasharray: `${rawLength} ${donutC - rawLength}`,
    strokeDashoffset: rawOffset,
    transform: "rotate(-90 65 65)",
    style: {
      transition: 'stroke-width .2s ease',
      cursor: 'pointer'
    },
    onMouseEnter: () => setDonutHover('raw'),
    onMouseLeave: () => setDonutHover(null)
  }), /*#__PURE__*/React.createElement("circle", {
    cx: "65",
    cy: "65",
    r: donutR,
    fill: "none",
    stroke: "#f59e0b",
    strokeWidth: "16",
    strokeDasharray: `${pkgLength} ${donutC - pkgLength}`,
    strokeDashoffset: pkgOffset,
    transform: "rotate(-90 65 65)",
    style: {
      transition: 'stroke-width .2s ease',
      cursor: 'pointer'
    },
    onMouseEnter: () => setDonutHover('pkg'),
    onMouseLeave: () => setDonutHover(null)
  }), /*#__PURE__*/React.createElement("circle", {
    cx: "65",
    cy: "65",
    r: donutR,
    fill: "none",
    stroke: "#10b981",
    strokeWidth: "16",
    strokeDasharray: `${fgLength} ${donutC - fgLength}`,
    strokeDashoffset: fgOffset,
    transform: "rotate(-90 65 65)",
    style: {
      transition: 'stroke-width .2s ease',
      cursor: 'pointer'
    },
    onMouseEnter: () => setDonutHover('fg'),
    onMouseLeave: () => setDonutHover(null)
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      position: 'absolute',
      inset: 0,
      display: 'flex',
      flexDirection: 'column',
      alignItems: 'center',
      justifyContent: 'center',
      pointerEvents: 'none'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#64748b'
    }
  }, "TOTAL ASSETS"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: '#0f172a',
      fontWeight: 800
    }
  }, "\u20AC", (breakdown.total / 1000).toFixed(1), "k"))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      fontSize: '11px',
      marginBottom: '2px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#0f172a',
      fontWeight: 600
    }
  }, "\uD83E\uDDEA Raw Materials"), /*#__PURE__*/React.createElement("strong", null, "\u20AC", Number(breakdown.raw_materials || 0).toLocaleString(), " (", rawPct.toFixed(0), "%)")), /*#__PURE__*/React.createElement("div", {
    style: {
      height: '5px',
      background: '#e2e8f0',
      borderRadius: '4px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      width: `${rawPct}%`,
      height: '100%',
      background: '#4f46e5'
    }
  }))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      fontSize: '11px',
      marginBottom: '2px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#0f172a',
      fontWeight: 600
    }
  }, "\uD83D\uDCE6 Packaging & Bottles"), /*#__PURE__*/React.createElement("strong", null, "\u20AC", Number(breakdown.packaging || 0).toLocaleString(), " (", pkgPct.toFixed(0), "%)")), /*#__PURE__*/React.createElement("div", {
    style: {
      height: '5px',
      background: '#e2e8f0',
      borderRadius: '4px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      width: `${pkgPct}%`,
      height: '100%',
      background: '#f59e0b'
    }
  }))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      fontSize: '11px',
      marginBottom: '2px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#0f172a',
      fontWeight: 600
    }
  }, "\u2728 Finished Products"), /*#__PURE__*/React.createElement("strong", null, "\u20AC", Number(breakdown.finished_goods || 0).toLocaleString(), " (", fgPct.toFixed(0), "%)")), /*#__PURE__*/React.createElement("div", {
    style: {
      height: '5px',
      background: '#e2e8f0',
      borderRadius: '4px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      width: `${fgPct}%`,
      height: '100%',
      background: '#10b981'
    }
  }))))), /*#__PURE__*/React.createElement("div", {
    style: {
      borderTop: '1px solid #f1f5f9',
      paddingTop: '10px',
      marginTop: '12px',
      display: 'grid',
      gridTemplateColumns: 'repeat(3, 1fr)',
      gap: '8px',
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '6px',
      borderRadius: '6px',
      border: '1px solid #f1f5f9'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      display: 'block',
      textTransform: 'uppercase',
      fontWeight: 700
    }
  }, "Line Availability"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: '#2563eb'
    }
  }, oee.availability, "%")), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '6px',
      borderRadius: '6px',
      border: '1px solid #f1f5f9'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      display: 'block',
      textTransform: 'uppercase',
      fontWeight: 700
    }
  }, "Run Performance"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: '#d97706'
    }
  }, oee.performance, "%")), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '6px',
      borderRadius: '6px',
      border: '1px solid #f1f5f9'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      display: 'block',
      textTransform: 'uppercase',
      fontWeight: 700
    }
  }, "Quality Rate"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: '#059669'
    }
  }, oee.quality, "%")))))), /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      marginBottom: '16px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-heading",
    style: {
      background: '#fafbfc'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Manufacturing Command Operations Hub"), /*#__PURE__*/React.createElement("p", null, "Access active shop-floor modules and regulated GMP workflows")), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#64748b',
      fontWeight: 600
    }
  }, "5 Core Operational Centers")), /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '14px 16px',
      background: 'white'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-grid"
  }, /*#__PURE__*/React.createElement("button", {
    className: "dash-quick-btn",
    onClick: () => navigate('inventory')
  }, /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-icon",
    style: {
      background: '#eff6ff',
      color: '#2563eb'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes",
    size: 18
  })), /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-text"
  }, /*#__PURE__*/React.createElement("strong", null, "New Goods Receipt"), /*#__PURE__*/React.createElement("small", null, "Receive & quarantine materials"))), /*#__PURE__*/React.createElement("button", {
    className: "dash-quick-btn",
    onClick: () => navigate('procurement')
  }, /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-icon",
    style: {
      background: '#eef2ff',
      color: '#4f46e5'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 18
  })), /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-text"
  }, /*#__PURE__*/React.createElement("strong", null, "Procurement & POs"), /*#__PURE__*/React.createElement("small", null, "Vendors, invoices & pricing"))), /*#__PURE__*/React.createElement("button", {
    className: "dash-quick-btn",
    onClick: () => navigate('formulation')
  }, /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-icon",
    style: {
      background: '#faf5ff',
      color: '#9333ea'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "flask",
    size: 18
  })), /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-text"
  }, /*#__PURE__*/React.createElement("strong", null, "Formulation Studio"), /*#__PURE__*/React.createElement("small", null, "R&D recipes & scaling lines"))), /*#__PURE__*/React.createElement("button", {
    className: "dash-quick-btn",
    onClick: () => navigate('dispensing')
  }, /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-icon",
    style: {
      background: '#fffbeb',
      color: '#d97706'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scale",
    size: 18
  })), /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-text"
  }, /*#__PURE__*/React.createElement("strong", null, "Dispensing & eBMR"), /*#__PURE__*/React.createElement("small", null, "Mettler Toledo weighing station"))), /*#__PURE__*/React.createElement("button", {
    className: "dash-quick-btn",
    onClick: () => navigate('quality')
  }, /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-icon",
    style: {
      background: '#ecfdf5',
      color: '#059669'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "shield",
    size: 18
  })), /*#__PURE__*/React.createElement("div", {
    className: "dash-quick-text"
  }, /*#__PURE__*/React.createElement("strong", null, "Quality & Release"), /*#__PURE__*/React.createElement("small", null, "Assays, COA & lab release")))))), /*#__PURE__*/React.createElement("div", {
    className: "dashboard-lower"
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-heading",
    style: {
      background: '#fafbfc'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Live MES Production Floor Monitor"), /*#__PURE__*/React.createElement("p", null, "Active lines connected to automated bulk mixers & packaging lines")), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#059669',
      background: '#ecfdf5',
      padding: '3px 8px',
      borderRadius: '4px',
      fontWeight: 700
    }
  }, "\u25CF 3 Lines Active")), /*#__PURE__*/React.createElement("div", {
    className: "timeline-head",
    style: {
      gridTemplateColumns: '230px 1fr 140px 90px'
    }
  }, /*#__PURE__*/React.createElement("span", null, "Line / Product / Batch"), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "06:00 (Shift Start)"), /*#__PURE__*/React.createElement("span", null, "12:00"), /*#__PURE__*/React.createElement("span", null, "18:00 (Shift End)")), /*#__PURE__*/React.createElement("span", null, "Current Stage"), /*#__PURE__*/React.createElement("span", {
    style: {
      textAlign: 'right'
    }
  }, "Actions")), data.lines.map(line => /*#__PURE__*/React.createElement("div", {
    className: "timeline-row",
    key: line.line,
    style: {
      gridTemplateColumns: '230px 1fr 140px 90px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "line-name"
  }, /*#__PURE__*/React.createElement("b", {
    style: {
      fontWeight: 800
    }
  }, line.line), /*#__PURE__*/React.createElement("span", null, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '11px',
      color: '#0f172a'
    }
  }, line.product), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#4f46e5',
      fontWeight: 600
    }
  }, line.batch, " \xB7 ", line.operator))), /*#__PURE__*/React.createElement("div", {
    className: "timeline-track",
    style: {
      borderRadius: '4px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: `timeline-bar bar-${line.tone}`,
    style: {
      width: `${line.progress}%`,
      minWidth: '80px',
      transition: 'width 0.4s ease'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '8px',
      fontWeight: 800
    }
  }, line.status), /*#__PURE__*/React.createElement("b", null, line.progress, "%"))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 600,
      color: '#334155',
      display: 'block',
      lineHeight: '1.2'
    }
  }, line.stage)), /*#__PURE__*/React.createElement("div", {
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px',
      borderColor: '#c7d2fe',
      color: '#4338ca'
    },
    onClick: () => navigate('dispensing'),
    title: "Open live batch execution in Dispensing & MES"
  }, "Open MES \u2197"))))), /*#__PURE__*/React.createElement("div", {
    className: "section-card attention-card",
    style: {
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-heading",
    style: {
      background: '#fafbfc'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Immediate Attention Radar"), /*#__PURE__*/React.createElement("p", null, "Risk-prioritized queue for GMP compliance")), /*#__PURE__*/React.createElement("span", {
    className: "count-badge",
    style: {
      background: '#fef2f2',
      color: '#b91c1c',
      border: '1px solid #fecaca'
    }
  }, (data.attention || []).length)), /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '8px 12px'
    }
  }, (data.attention || []).map((a, idx) => /*#__PURE__*/React.createElement("div", {
    key: idx,
    className: "attention-item",
    style: {
      padding: '10px 8px',
      borderBottom: idx < data.attention.length - 1 ? '1px solid #f1f5f9' : 'none'
    }
  }, /*#__PURE__*/React.createElement("span", {
    className: `attention-mark ${a.tone}`
  }), /*#__PURE__*/React.createElement("span", {
    style: {
      flex: 1,
      minWidth: 0
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '11px',
      color: '#0f172a'
    }
  }, a.title), a.priority && /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '8px',
      fontWeight: 800,
      padding: '1px 5px',
      borderRadius: '4px',
      background: a.tone === 'danger' ? '#fee2e2' : a.tone === 'warning' ? '#fef3c7' : '#e0e7ff',
      color: a.tone === 'danger' ? '#b91c1c' : a.tone === 'warning' ? '#b45309' : '#3730a3'
    }
  }, a.priority)), /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      display: 'block',
      marginTop: '2px'
    }
  }, a.code)), /*#__PURE__*/React.createElement("b", {
    style: {
      fontSize: '9px',
      color: a.tone === 'danger' ? '#b91c1c' : a.tone === 'warning' ? '#b45309' : '#2563eb',
      whiteSpace: 'nowrap'
    }
  }, a.due)))), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '10px 14px',
      borderTop: '1px solid #f1f5f9',
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Shift A QA Lead: Elena Rossi"), /*#__PURE__*/React.createElement("button", {
    className: "lot-link",
    style: {
      fontSize: '10px',
      fontWeight: 700
    },
    onClick: () => navigate('quality')
  }, "QA Laboratory Review \u2197")))));
}
// Module 2: Inventory & Lots (WMS) & Master Items Catalog
function Inventory({
  notify,
  initialLotNumber,
  navigate
}) {
  const [activeView, setActiveView] = useState('lots'); // 'lots' | 'catalog'
  const [lots, setLots] = useState([]);
  const [stats, setStats] = useState(null);
  const [filter, setFilter] = useState('All');
  const [itemFilter, setItemFilter] = useState('All');
  const [search, setSearch] = useState(initialLotNumber || '');
  const [itemSearch, setItemSearch] = useState('');
  const [selected, setSelected] = useState(null);
  const [ledger, setLedger] = useState([]);
  const [itemsList, setItemsList] = useState([]);
  const [suppliersList, setSuppliersList] = useState([]);
  const [invoicesList, setInvoicesList] = useState([]);

  // Modals state
  const [barcodeModal, setBarcodeModal] = useState(null);
  const [receiptModal, setReceiptModal] = useState(false);
  const [transferModal, setTransferModal] = useState(null);
  const [newLocation, setNewLocation] = useState('');

  // Edit Lot state
  const [editLotModal, setEditLotModal] = useState(null);
  const [editLotForm, setEditLotForm] = useState({
    quantity: '',
    storage_location: '',
    expiry_date: '',
    status: 'Approved',
    supplier_name: '',
    source_document: '',
    reason: ''
  });

  // Delete Lot state
  const [deleteLotModal, setDeleteLotModal] = useState(null);

  // Master Item modal state (create / edit)
  const [itemModal, setItemModal] = useState(false);
  const [editingItem, setEditingItem] = useState(null);
  const [itemForm, setItemForm] = useState({
    code: '',
    name: '',
    type: 'packaging',
    unit: 'pcs',
    cost_per_unit: '0.00',
    function: '',
    inci_name: '',
    technical_name: '',
    cas_number: '',
    allergens: 'None'
  });

  // Delete Item state
  const [deleteItemModal, setDeleteItemModal] = useState(null);

  // Goods Receipt Form
  const [receiptForm, setReceiptForm] = useState({
    item_id: '',
    quantity: '',
    supplier_name: '',
    source_document: '',
    expiry_date: '',
    storage_location: 'WH-Q · Quarantine Bay · Q01'
  });
  const refreshData = () => {
    fetch('/api/v1/lots').then(res => res.json()).then(data => {
      setLots(data);
      if (initialLotNumber) {
        const matched = data.find(l => l.lot === initialLotNumber);
        if (matched) openLot(matched);
      }
    }).catch(err => console.error('Error fetching lots:', err));
    fetch('/api/v1/warehouse/stats').then(res => res.json()).then(data => setStats(data)).catch(err => console.error('Error fetching stats:', err));
    fetch('/api/v1/items').then(res => res.json()).then(data => {
      setItemsList(data);
      if (data.length > 0 && !receiptForm.item_id) {
        setReceiptForm(f => ({
          ...f,
          item_id: data[0].id
        }));
      }
    }).catch(err => console.error('Error fetching items:', err));
    fetch('/api/v1/suppliers').then(res => res.json()).then(data => {
      setSuppliersList(data);
      if (data.length > 0 && !receiptForm.supplier_name) {
        setReceiptForm(f => ({
          ...f,
          supplier_name: data[0].name
        }));
      }
    }).catch(err => console.error('Error fetching suppliers:', err));
    fetch('/api/v1/invoices').then(res => res.json()).then(data => setInvoicesList(data)).catch(err => console.error('Error fetching invoices:', err));
  };
  useEffect(() => {
    refreshData();
  }, []);
  const openLot = lot => {
    setSelected(lot);
    fetch(`/api/v1/lots/${lot.lot}/ledger`).then(res => res.json()).then(data => setLedger(data.ledger || [])).catch(err => console.error('Error fetching ledger:', err));
  };

  // --- Lot Operations ---
  const submitReceipt = e => {
    e.preventDefault();
    fetch('/api/v1/lots/receipt', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(receiptForm)
    }).then(res => res.json()).then(data => {
      setReceiptModal(false);
      notify(data.message || 'Goods received successfully!');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to process goods receipt');
    });
  };
  const submitTransfer = () => {
    if (!transferModal || !newLocation) return;
    fetch(`/api/v1/lots/${transferModal.id}/location`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        storage_location: newLocation
      })
    }).then(res => res.json()).then(data => {
      setTransferModal(null);
      notify(data.message || 'Location updated successfully');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to update location');
    });
  };
  const openEditLot = lot => {
    setEditLotModal(lot);
    setEditLotForm({
      quantity: lot.raw_qty !== undefined ? lot.raw_qty : parseFloat(String(lot.qty).replace(/,/g, '')),
      storage_location: lot.location || '',
      expiry_date: lot.raw_expiry || '',
      status: lot.status || 'Approved',
      supplier_name: lot.supplier || '',
      source_document: lot.sourceDocument || '',
      reason: 'Physical weight / stock adjustment (تسوية وتصحيح رصيد)'
    });
  };
  const submitEditLot = e => {
    e.preventDefault();
    if (!editLotModal) return;
    fetch(`/api/v1/lots/${editLotModal.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(editLotForm)
    }).then(res => res.json()).then(data => {
      if (data.error) {
        alert(data.error);
        return;
      }
      setEditLotModal(null);
      notify(data.message || 'Lot details and quantity updated successfully!');
      refreshData();
      if (selected && selected.id === editLotModal.id) {
        setSelected(null);
      }
    }).catch(err => {
      console.error(err);
      notify('Failed to update lot details');
    });
  };
  const submitDeleteLot = () => {
    if (!deleteLotModal) return;
    fetch(`/api/v1/lots/${deleteLotModal.id}`, {
      method: 'DELETE'
    }).then(res => res.json()).then(data => {
      if (data.error) {
        alert(data.error);
        return;
      }
      setDeleteLotModal(null);
      if (selected && selected.id === deleteLotModal.id) {
        setSelected(null);
      }
      notify(data.message || 'Lot deleted permanently!');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to delete lot');
    });
  };

  // --- Item Operations ---
  const openNewItem = presetType => {
    setEditingItem(null);
    const type = presetType || 'packaging';
    const unit = type === 'packaging' || type === 'finished_good' ? 'pcs' : 'kg';
    const prefix = type === 'packaging' ? 'PK' : type === 'finished_good' ? 'FG' : type === 'raw_material' ? 'RM' : 'BLK';
    const randomCode = `${prefix}-${Math.floor(1000 + Math.random() * 9000)}`;
    setItemForm({
      code: randomCode,
      name: '',
      type: type,
      unit: unit,
      cost_per_unit: '0.00',
      function: type === 'packaging' ? 'Secondary Packaging / Carton Box / Label' : '',
      inci_name: '',
      technical_name: '',
      cas_number: '',
      allergens: 'None'
    });
    setItemModal(true);
  };
  const openEditItem = item => {
    setEditingItem(item);
    setItemForm({
      code: item.code || '',
      name: item.name || '',
      type: item.type || 'packaging',
      unit: item.unit || 'pcs',
      cost_per_unit: item.cost_per_unit !== undefined ? String(item.cost_per_unit) : '0.00',
      function: item.function || '',
      inci_name: item.inci_name || '',
      technical_name: item.technical_name || '',
      cas_number: item.cas_number || '',
      allergens: item.allergens || 'None'
    });
    setItemModal(true);
  };
  const submitItemForm = e => {
    e.preventDefault();
    const url = editingItem ? `/api/v1/items/${editingItem.id}` : '/api/v1/items';
    const method = editingItem ? 'PUT' : 'POST';
    fetch(url, {
      method: method,
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(itemForm)
    }).then(res => res.json()).then(data => {
      if (data.errors) {
        const firstErr = Object.values(data.errors)[0][0];
        alert(firstErr);
        return;
      }
      if (data.error) {
        alert(data.error);
        return;
      }
      setItemModal(false);
      notify(data.message || 'Item saved successfully!');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to save item');
    });
  };
  const submitDeleteItem = () => {
    if (!deleteItemModal) return;
    fetch(`/api/v1/items/${deleteItemModal.id}`, {
      method: 'DELETE'
    }).then(res => res.json()).then(data => {
      if (data.error) {
        alert(data.error);
        return;
      }
      setDeleteItemModal(null);
      notify(data.message || 'Item deleted permanently!');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to delete item');
    });
  };
  const handleQuickReceive = item => {
    setReceiptForm({
      item_id: item.id,
      quantity: '',
      supplier_name: '',
      source_document: `GR-${new Date().getFullYear()}-${Math.floor(1000 + Math.random() * 9000)}`,
      expiry_date: '',
      storage_location: item.type === 'packaging' ? 'WH-P · Packaging Hall · P01' : 'WH-Q · Quarantine Bay · Q01'
    });
    setActiveView('lots');
    setReceiptModal(true);
  };

  // --- Filtering ---
  const filteredLots = lots.filter(l => {
    if (filter === 'Quarantine' && l.status !== 'Quarantine') return false;
    if (filter === 'Approved' && l.status !== 'Approved') return false;
    if (filter === 'FEFO' && !l.fefo) return false;
    if (filter === 'RM' && l.type !== 'raw_material') return false;
    if (filter === 'PK' && l.type !== 'packaging') return false;
    if (filter === 'FG' && l.type !== 'finished_good') return false;
    if (search) {
      const s = search.toLowerCase();
      return l.lot.toLowerCase().includes(s) || l.name.toLowerCase().includes(s) || l.code.toLowerCase().includes(s) || l.location.toLowerCase().includes(s) || l.supplier && l.supplier.toLowerCase().includes(s);
    }
    return true;
  });
  const filteredItems = itemsList.filter(it => {
    if (itemFilter === 'RM' && it.type !== 'raw_material') return false;
    if (itemFilter === 'PK' && it.type !== 'packaging') return false;
    if (itemFilter === 'FG' && it.type !== 'finished_good') return false;
    if (itemFilter === 'BULK' && it.type !== 'bulk_semi_finished') return false;
    if (itemSearch) {
      const s = itemSearch.toLowerCase();
      return it.code.toLowerCase().includes(s) || it.name.toLowerCase().includes(s) || it.inci_name && it.inci_name.toLowerCase().includes(s) || it.function && it.function.toLowerCase().includes(s);
    }
    return true;
  });
  const rawMaterialsCount = itemsList.filter(i => i.type === 'raw_material').length;
  const packagingCount = itemsList.filter(i => i.type === 'packaging').length;
  const finishedGoodsCount = itemsList.filter(i => i.type === 'finished_good').length;
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "page-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "eyebrow"
  }, "WAREHOUSE MANAGEMENT SYSTEM (WMS) \xB7 LOT LEDGER & MASTER CATALOG"), /*#__PURE__*/React.createElement("h1", null, "Inventory, Lots & Master Catalog"), /*#__PURE__*/React.createElement("p", null, "Complete control over Raw Materials, Packaging (Boxes, Bottles, Labels), and Finished Goods")), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, activeView === 'lots' ? /*#__PURE__*/React.createElement(Button, {
    icon: "plus",
    onClick: () => setReceiptModal(true)
  }, "New Goods Receipt") : /*#__PURE__*/React.createElement(Button, {
    icon: "plus",
    onClick: () => openNewItem('packaging')
  }, "New Master Item"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-tabs-bar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-nav-group"
  }, /*#__PURE__*/React.createElement("button", {
    className: `proc-nav-btn ${activeView === 'lots' ? 'active' : ''}`,
    onClick: () => setActiveView('lots')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Lots Inventory"), /*#__PURE__*/React.createElement("span", {
    className: "proc-nav-count"
  }, lots.length)), /*#__PURE__*/React.createElement("button", {
    className: `proc-nav-btn ${activeView === 'catalog' ? 'active' : ''}`,
    onClick: () => setActiveView('catalog')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Master Items Catalog"), /*#__PURE__*/React.createElement("span", {
    className: "proc-nav-count"
  }, itemsList.length))), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, /*#__PURE__*/React.createElement("span", null, "Storage Zones: ", /*#__PURE__*/React.createElement("strong", null, "WH-A, WH-Q, WH-P, WH-R"), " \xB7 GMP Segregation"))), activeView === 'lots' && /*#__PURE__*/React.createElement(React.Fragment, null, stats && stats.zones && /*#__PURE__*/React.createElement("div", {
    className: "zone-grid"
  }, stats.zones.map(z => /*#__PURE__*/React.createElement("div", {
    className: "zone-card",
    key: z.code
  }, /*#__PURE__*/React.createElement("div", {
    className: "zone-top"
  }, /*#__PURE__*/React.createElement("span", null, z.code, " \xB7 ", z.name), /*#__PURE__*/React.createElement("b", {
    style: {
      color: z.status === 'Priority QC' ? '#b45309' : z.status === 'Locked GMP' ? '#be123c' : '#047857'
    }
  }, z.status)), /*#__PURE__*/React.createElement("strong", null, z.count, " / ", z.capacity, " Lots (", z.occupancy, "%)"), /*#__PURE__*/React.createElement("div", {
    className: "zone-bar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "zone-fill",
    style: {
      width: `${z.occupancy}%`,
      background: z.code === 'WH-Q' ? '#f59e0b' : z.code === 'WH-R' ? '#ef4444' : '#10b981'
    }
  }))))), /*#__PURE__*/React.createElement("div", {
    className: "section-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "filter-tabs"
  }, /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'All' ? 'active' : ''}`,
    onClick: () => setFilter('All')
  }, "All Lots (", lots.length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'Quarantine' ? 'active' : ''}`,
    onClick: () => setFilter('Quarantine')
  }, "\uD83D\uDFE7 Quarantine Only (", lots.filter(l => l.status === 'Quarantine').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'Approved' ? 'active' : ''}`,
    onClick: () => setFilter('Approved')
  }, "\uD83D\uDFE9 Approved (", lots.filter(l => l.status === 'Approved').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'FEFO' ? 'active' : ''}`,
    onClick: () => setFilter('FEFO')
  }, "\u23F3 FEFO Expiring Soon (", lots.filter(l => l.fefo !== '').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'RM' ? 'active' : ''}`,
    onClick: () => setFilter('RM')
  }, "\uD83E\uDDEA Raw Materials (", lots.filter(l => l.type === 'raw_material').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'PK' ? 'active' : ''}`,
    onClick: () => setFilter('PK')
  }, "\uD83D\uDCE6 Packaging (", lots.filter(l => l.type === 'packaging').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${filter === 'FG' ? 'active' : ''}`,
    onClick: () => setFilter('FG')
  }, "\u2728 Finished Goods (", lots.filter(l => l.type === 'finished_good').length, ")")), /*#__PURE__*/React.createElement("div", {
    className: "table-toolbar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "search table-search"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 16
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Search by lot number, item name, location, supplier...",
    value: search,
    onChange: e => setSearch(e.target.value)
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Showing ", /*#__PURE__*/React.createElement("strong", null, filteredLots.length), " of ", lots.length, " active lots in MySQL")), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Item Code"), /*#__PURE__*/React.createElement("th", null, "Product / Material"), /*#__PURE__*/React.createElement("th", null, "Category"), /*#__PURE__*/React.createElement("th", null, "Lot Number"), /*#__PURE__*/React.createElement("th", null, "Expiry Date"), /*#__PURE__*/React.createElement("th", null, "Storage Location"), /*#__PURE__*/React.createElement("th", null, "Status"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Available Qty / Weight"), /*#__PURE__*/React.createElement("th", null, "Unit"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'right'
    }
  }, "Actions"))), /*#__PURE__*/React.createElement("tbody", null, filteredLots.map(lot => /*#__PURE__*/React.createElement("tr", {
    key: lot.lot,
    onClick: () => openLot(lot)
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("code", null, lot.code)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, lot.name)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      padding: '2px 6px',
      borderRadius: '4px',
      background: lot.type === 'packaging' ? '#fef3c7' : lot.type === 'finished_good' ? '#f5f3ff' : '#eff6ff',
      color: lot.type === 'packaging' ? '#92400e' : lot.type === 'finished_good' ? '#6b21a8' : '#1e40af'
    }
  }, lot.type === 'packaging' ? '📦 Packaging' : lot.type === 'finished_good' ? '✨ Finished Good' : '🧪 Raw Material')), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("button", {
    className: "lot-link"
  }, lot.lot)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("div", null, lot.expiry, lot.fefo && /*#__PURE__*/React.createElement("small", {
    style: {
      display: 'block',
      color: '#be123c',
      fontWeight: 'bold'
    }
  }, "\u23F3 ", lot.fefo, " left (FEFO)"))), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", null, lot.location)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement(Status, {
    type: lot.status === 'Approved' ? 'approved' : lot.status === 'Quarantine' ? 'warning' : 'danger'
  }, lot.status)), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("strong", null, lot.qty)), /*#__PURE__*/React.createElement("td", null, lot.unit), /*#__PURE__*/React.createElement("td", {
    onClick: e => e.stopPropagation(),
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '5px',
      justifyContent: 'flex-end'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px'
    },
    title: "Edit quantity, weight, location or status",
    onClick: () => openEditLot(lot)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "edit",
    size: 13
  }), " Edit / Weight"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px'
    },
    onClick: () => setBarcodeModal(lot)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "qr",
    size: 13
  }), " QR Label"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px'
    },
    onClick: () => {
      setTransferModal(lot);
      setNewLocation(lot.location);
    }
  }, "Move"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px',
      color: '#be123c'
    },
    title: "Delete this lot permanently",
    onClick: () => setDeleteLotModal(lot)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "trash",
    size: 13
  }), " Del"))))), filteredLots.length === 0 && /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("td", {
    colSpan: "10",
    style: {
      textAlign: 'center',
      padding: '32px',
      color: '#94a3b8'
    }
  }, "No lots match the current filter or search criteria."))))))), activeView === 'catalog' && /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-grid"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card blue"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "TOTAL MASTER ITEMS"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#eff6ff',
      color: '#2563eb'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, itemsList.length), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDCCB Registered in factory master database"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card emerald"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "RAW MATERIALS (RM)"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#ecfdf5',
      color: '#059669'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "flask",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, rawMaterialsCount), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\uD83E\uDDEA Actives, humectants & natural oils"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card amber"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "PACKAGING & LABELS (PK)"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#fffbeb',
      color: '#d97706'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, packagingCount), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDCE6 Boxes, bottles, jars & stickers"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card purple"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "FINISHED PRODUCTS (FG)"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#f5f3ff',
      color: '#7c3aed'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "sparkles",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, finishedGoodsCount), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\u2728 Commercial released cosmetic items")))), /*#__PURE__*/React.createElement("div", {
    className: "section-card"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '14px',
      flexWrap: 'wrap',
      gap: '10px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "filter-tabs",
    style: {
      marginBottom: 0
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${itemFilter === 'All' ? 'active' : ''}`,
    onClick: () => setItemFilter('All')
  }, "All Catalog (", itemsList.length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${itemFilter === 'RM' ? 'active' : ''}`,
    onClick: () => setItemFilter('RM')
  }, "\uD83E\uDDEA Raw Materials (", rawMaterialsCount, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${itemFilter === 'PK' ? 'active' : ''}`,
    onClick: () => setItemFilter('PK')
  }, "\uD83D\uDCE6 Packaging & Boxes & Labels (", packagingCount, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${itemFilter === 'FG' ? 'active' : ''}`,
    onClick: () => setItemFilter('FG')
  }, "\u2728 Finished Goods (", finishedGoodsCount, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${itemFilter === 'BULK' ? 'active' : ''}`,
    onClick: () => setItemFilter('BULK')
  }, "\u2697\uFE0F Bulk")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "plus",
    onClick: () => openNewItem('packaging')
  }, "+ Add Packaging (Box/Sticker)"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "plus",
    onClick: () => openNewItem('raw_material')
  }, "+ Add Raw Material / Product"))), /*#__PURE__*/React.createElement("div", {
    className: "table-toolbar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "search table-search"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 16
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Search catalog by code, item name, INCI, or function...",
    value: itemSearch,
    onChange: e => setItemSearch(e.target.value)
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Showing ", /*#__PURE__*/React.createElement("strong", null, filteredItems.length), " of ", itemsList.length, " items registered")), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Code"), /*#__PURE__*/React.createElement("th", null, "Item / Product Name"), /*#__PURE__*/React.createElement("th", null, "Classification"), /*#__PURE__*/React.createElement("th", null, "Unit"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Cost / Unit"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Total On-Hand Stock"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Lots Count"), /*#__PURE__*/React.createElement("th", null, "Technical / Function"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'right'
    }
  }, "Actions"))), /*#__PURE__*/React.createElement("tbody", null, filteredItems.map(item => /*#__PURE__*/React.createElement("tr", {
    key: item.id
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("code", null, item.code)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, item.name), item.inci_name && /*#__PURE__*/React.createElement("small", {
    style: {
      display: 'block',
      color: '#64748b'
    }
  }, "INCI: ", item.inci_name)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    className: `badge-cat ${item.type === 'packaging' ? 'pk' : item.type === 'finished_good' ? 'fg' : item.type === 'bulk_semi_finished' ? 'bulk' : 'rm'}`
  }, item.type === 'packaging' ? '📦 Packaging' : item.type === 'finished_good' ? '✨ Finished Good' : item.type === 'bulk_semi_finished' ? '⚗️ Bulk' : '🧪 Raw Material')), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("code", null, item.unit)), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("strong", null, "\u20AC", parseFloat(item.cost_per_unit || 0).toFixed(2))), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: item.total_stock > 0 ? '#047857' : '#94a3b8'
    }
  }, item.total_stock !== undefined ? Number(item.total_stock).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }) : '0.00', " ", item.unit)), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      background: '#f8fafc',
      padding: '2px 7px',
      borderRadius: '10px',
      border: '1px solid #e2e8f0',
      fontSize: '10px'
    }
  }, item.lots_count || 0)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, item.function || item.technical_name || '—')), /*#__PURE__*/React.createElement("td", {
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '5px',
      justifyContent: 'flex-end'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px',
      color: '#047857'
    },
    title: "View pricing, purchase orders and financial valuation in Procurement",
    onClick: () => {
      if (navigate) navigate('procurement');
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scale",
    size: 12
  }), " Price & POs"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px',
      color: '#4f46e5'
    },
    title: "Receive new physical stock for this item",
    onClick: () => handleQuickReceive(item)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "plus",
    size: 13
  }), " Receive"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px'
    },
    title: "Edit item code, name, unit or cost",
    onClick: () => openEditItem(item)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "edit",
    size: 13
  }), " Edit"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 8px',
      fontSize: '9px',
      color: '#be123c'
    },
    title: "Delete this master item",
    onClick: () => setDeleteItemModal(item)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "trash",
    size: 13
  }), " Del"))))), filteredItems.length === 0 && /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("td", {
    colSpan: "9",
    style: {
      textAlign: 'center',
      padding: '32px',
      color: '#94a3b8'
    }
  }, "No items found matching the selected filter or search."))))))), selected && /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
    className: "drawer-overlay",
    onClick: () => setSelected(null)
  }), /*#__PURE__*/React.createElement("aside", {
    className: "drawer"
  }, /*#__PURE__*/React.createElement("div", {
    className: "drawer-head"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "LOT DETAILS & IMMUTABLE LEDGER"), /*#__PURE__*/React.createElement("h2", null, selected.lot), /*#__PURE__*/React.createElement("p", null, selected.name)), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setSelected(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '14px'
    }
  }, /*#__PURE__*/React.createElement(Status, {
    type: selected.status === 'Approved' ? 'approved' : selected.status === 'Quarantine' ? 'warning' : 'danger'
  }, selected.status), /*#__PURE__*/React.createElement(QRCodeImage, {
    text: `LOT:${selected.lot}|CODE:${selected.code}|QTY:${selected.qty}`,
    size: 60
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px',
      marginBottom: '14px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      flex: 1,
      height: '30px',
      fontSize: '10px'
    },
    onClick: () => openEditLot(selected)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "edit",
    size: 13
  }), " Edit / Adjust Weight"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '30px',
      fontSize: '10px',
      color: '#be123c'
    },
    onClick: () => setDeleteLotModal(selected)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "trash",
    size: 13
  }), " Delete Lot")), /*#__PURE__*/React.createElement("div", {
    className: "drawer-section"
  }, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      marginBottom: '8px'
    }
  }, "Physical Lot Master"), /*#__PURE__*/React.createElement("dl", null, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("dt", null, "Item Code"), /*#__PURE__*/React.createElement("dd", null, selected.code)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("dt", null, "Current Quantity"), /*#__PURE__*/React.createElement("dd", null, selected.qty, " ", selected.unit)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("dt", null, "Current Location"), /*#__PURE__*/React.createElement("dd", null, selected.location)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("dt", null, "Expiry Date"), /*#__PURE__*/React.createElement("dd", null, selected.expiry)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("dt", null, "Supplier / Origin"), /*#__PURE__*/React.createElement("dd", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", null, selected.supplier || 'Factory Generated'), selected.supplier && navigate && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => {
      setSelected(null);
      navigate('procurement');
    },
    style: {
      border: 'none',
      background: '#e0e7ff',
      color: '#4338ca',
      padding: '2px 6px',
      borderRadius: '4px',
      fontSize: '9px',
      fontWeight: 700,
      cursor: 'pointer'
    },
    title: "View Supplier Profile & Pricing in Procurement"
  }, "Supplier Profile \u2197"))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("dt", null, "Source PO / GRN"), /*#__PURE__*/React.createElement("dd", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", null, selected.sourceDocument), selected.sourceDocument && selected.sourceDocument.startsWith('INV-') && navigate && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => {
      setSelected(null);
      navigate('procurement');
    },
    style: {
      border: 'none',
      background: '#e0e7ff',
      color: '#4338ca',
      padding: '2px 6px',
      borderRadius: '4px',
      fontSize: '9px',
      fontWeight: 700,
      cursor: 'pointer'
    },
    title: "View Purchase Invoice & Audit Slip"
  }, "View PO \u2197"))))), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '20px'
    }
  }, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      marginBottom: '10px'
    }
  }, "Immutable Movement Ledger"), ledger.map((entry, idx) => /*#__PURE__*/React.createElement("div", {
    key: idx,
    className: "ledger-entry"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      fontSize: '10px'
    }
  }, /*#__PURE__*/React.createElement("strong", null, entry.action), /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#94a3b8'
    }
  }, entry.date)), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#475569',
      marginTop: '2px'
    }
  }, entry.detail), /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '8px',
      color: '#94a3b8'
    }
  }, "User: ", entry.user, " \xB7 Doc: ", entry.document)))))), receiptModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setReceiptModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "New Goods Receipt \xB7 Receive Stock"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "\u0625\u0630\u0646 \u0627\u0633\u062A\u0644\u0627\u0645 \u0628\u0636\u0627\u0639\u0629 \u0644\u0644\u0645\u062E\u0632\u0646 \u0648\u062A\u0648\u0644\u064A\u062F \u062A\u0634\u063A\u064A\u0644\u0629 \u062C\u062F\u064A\u062F\u0629")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setReceiptModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("form", {
    onSubmit: submitReceipt
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Material / Packaging / Product Master Item *"), /*#__PURE__*/React.createElement("select", {
    value: receiptForm.item_id,
    onChange: e => setReceiptForm({
      ...receiptForm,
      item_id: e.target.value
    }),
    required: true
  }, itemsList.map(it => /*#__PURE__*/React.createElement("option", {
    key: it.id,
    value: it.id
  }, it.code, " \u2014 ", it.name, " [", it.type, "] (", it.unit, ")")))), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Received Quantity / Weight (\u0627\u0644\u0643\u0645\u064A\u0629 \u0623\u0648 \u0627\u0644\u0648\u0632\u0646) *"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.001",
    placeholder: "e.g. 500",
    value: receiptForm.quantity,
    onChange: e => setReceiptForm({
      ...receiptForm,
      quantity: e.target.value
    }),
    required: true,
    style: {
      fontWeight: 700
    }
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Expiration Date (\u062A\u0627\u0631\u064A\u062E \u0627\u0644\u0635\u0644\u0627\u062D\u064A\u0629)"), /*#__PURE__*/React.createElement("input", {
    type: "date",
    value: receiptForm.expiry_date,
    onChange: e => setReceiptForm({
      ...receiptForm,
      expiry_date: e.target.value
    })
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '4px'
    }
  }, /*#__PURE__*/React.createElement("label", {
    style: {
      margin: 0
    }
  }, "Approved Factory Supplier *"), navigate && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => {
      setReceiptModal(false);
      navigate('procurement');
    },
    style: {
      border: 'none',
      background: 'none',
      color: '#4f46e5',
      fontSize: '10px',
      cursor: 'pointer',
      textDecoration: 'underline'
    }
  }, "+ Manage Suppliers in Procurement \u2197")), /*#__PURE__*/React.createElement("select", {
    value: receiptForm.supplier_name,
    onChange: e => {
      const val = e.target.value;
      setReceiptForm({
        ...receiptForm,
        supplier_name: val
      });
      const matchingInv = invoicesList.find(i => i.supplier_name === val && i.status !== 'Received');
      if (matchingInv) {
        setReceiptForm(prev => ({
          ...prev,
          supplier_name: val,
          source_document: matchingInv.invoice_number
        }));
      }
    },
    required: true
  }, /*#__PURE__*/React.createElement("option", {
    value: ""
  }, "-- Select Factory Supplier --"), suppliersList.map(s => /*#__PURE__*/React.createElement("option", {
    key: s.id,
    value: s.name
  }, s.name, " (", s.code, ") ", s.materials_supplied ? `· Supplies: ${s.materials_supplied.substring(0, 32)}...` : '')), /*#__PURE__*/React.createElement("option", {
    value: "Custom"
  }, "Custom / Other Supplier..."))), receiptForm.supplier_name === 'Custom' && /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Enter Custom Supplier Name *"), /*#__PURE__*/React.createElement("input", {
    placeholder: "e.g. Lonza, Givaudan, BASF, Bormioli Luigi",
    value: receiptForm.custom_name || '',
    onChange: e => setReceiptForm({
      ...receiptForm,
      custom_name: e.target.value,
      supplier_name: e.target.value
    }),
    required: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Source Document (Purchase Order / Invoice #) *"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("input", {
    placeholder: "e.g. INV-2026-0881 / PO-2026-0041",
    value: receiptForm.source_document,
    onChange: e => setReceiptForm({
      ...receiptForm,
      source_document: e.target.value
    }),
    required: true,
    style: {
      flex: 1
    }
  }), invoicesList.length > 0 && /*#__PURE__*/React.createElement("select", {
    style: {
      width: '160px',
      fontSize: '11px'
    },
    onChange: e => {
      if (e.target.value) setReceiptForm({
        ...receiptForm,
        source_document: e.target.value
      });
    },
    value: ""
  }, /*#__PURE__*/React.createElement("option", {
    value: ""
  }, "Pick From POs..."), invoicesList.map(inv => /*#__PURE__*/React.createElement("option", {
    key: inv.id,
    value: inv.invoice_number
  }, inv.invoice_number, " (", inv.supplier_name.split(' ')[0], ")"))))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Storage Bay / Rack (\u0645\u0643\u0627\u0646 \u0627\u0644\u062A\u062E\u0632\u064A\u0646 \u0627\u0644\u0623\u0648\u0644\u064A)"), /*#__PURE__*/React.createElement("input", {
    value: receiptForm.storage_location,
    onChange: e => setReceiptForm({
      ...receiptForm,
      storage_location: e.target.value
    }),
    placeholder: "WH-Q \xB7 Quarantine Bay \xB7 Q01"
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#fef3c7',
      border: '1px solid #fde68a',
      padding: '10px 12px',
      borderRadius: '6px',
      fontSize: '10px',
      color: '#92400e'
    }
  }, "\u26A0 ", /*#__PURE__*/React.createElement("strong", null, "ISO 22716 Mandatory Hold:"), " All newly received lots automatically enter Quarantine in Zone WH-Q until QC inspection release.")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setReceiptModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit"
  }, "Receive Goods & Create Lot"))))), editLotModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setEditLotModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '520px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Edit Lot & Adjust Weight / Quantity"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      marginTop: '2px'
    }
  }, "\u062A\u0639\u062F\u064A\u0644 \u0628\u064A\u0627\u0646\u0627\u062A \u0627\u0644\u062A\u0634\u063A\u064A\u0644\u0629 \u0648\u0627\u0644\u0648\u0632\u0646/\u0627\u0644\u0643\u0645\u064A\u0629 \u0648\u0627\u0644\u062D\u0627\u0644\u0629 \xB7 Lot: ", /*#__PURE__*/React.createElement("strong", null, editLotModal.lot))), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setEditLotModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("form", {
    onSubmit: submitEditLot
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '10px 14px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0',
      marginBottom: '14px',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      marginBottom: '4px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, "Item Code / Name:"), /*#__PURE__*/React.createElement("strong", null, editLotModal.code, " \u2014 ", editLotModal.name)), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, "Current Registered Qty:"), /*#__PURE__*/React.createElement("strong", null, editLotModal.qty, " ", editLotModal.unit))), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "New Quantity / Weight (\u0627\u0644\u0648\u0632\u0646 \u0623\u0648 \u0627\u0644\u0643\u0645\u064A\u0629 \u0627\u0644\u062C\u062F\u064A\u062F\u0629) *"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.001",
    min: "0",
    value: editLotForm.quantity,
    onChange: e => setEditLotForm({
      ...editLotForm,
      quantity: e.target.value
    }),
    required: true,
    style: {
      fontWeight: 700,
      fontSize: '14px'
    }
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Unit of Measure (\u0648\u062D\u062F\u0629 \u0627\u0644\u0642\u064A\u0627\u0633)"), /*#__PURE__*/React.createElement("input", {
    value: editLotModal.unit,
    readOnly: true,
    style: {
      background: '#f8fafc',
      color: '#64748b'
    }
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Status (\u062D\u0627\u0644\u0629 \u0627\u0644\u062A\u0634\u063A\u064A\u0644\u0629)"), /*#__PURE__*/React.createElement("select", {
    value: editLotForm.status,
    onChange: e => setEditLotForm({
      ...editLotForm,
      status: e.target.value
    })
  }, /*#__PURE__*/React.createElement("option", {
    value: "Approved"
  }, "Approved (\u0645\u0639\u062A\u0645\u062F \u0644\u0644\u0625\u0646\u062A\u0627\u062C/\u0627\u0644\u0628\u064A\u0639)"), /*#__PURE__*/React.createElement("option", {
    value: "Quarantine"
  }, "Quarantine (\u062D\u062C\u0631 \u0635\u062D\u064A QC)"), /*#__PURE__*/React.createElement("option", {
    value: "Rejected"
  }, "Rejected (\u0645\u0631\u0641\u0648\u0636)"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Expiry Date (\u062A\u0627\u0631\u064A\u062E \u0627\u0644\u0635\u0644\u0627\u062D\u064A\u0629)"), /*#__PURE__*/React.createElement("input", {
    type: "date",
    value: editLotForm.expiry_date || '',
    onChange: e => setEditLotForm({
      ...editLotForm,
      expiry_date: e.target.value
    })
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Storage Location (\u0645\u0648\u0642\u0639 \u0627\u0644\u062A\u062E\u0632\u064A\u0646 \u0648\u0627\u0644\u0631\u0641)"), /*#__PURE__*/React.createElement("input", {
    value: editLotForm.storage_location,
    onChange: e => setEditLotForm({
      ...editLotForm,
      storage_location: e.target.value
    }),
    placeholder: "e.g. WH-A \xB7 A03 \xB7 S12"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Supplier / Manufacturer (\u0627\u0644\u0645\u0648\u0631\u062F)"), /*#__PURE__*/React.createElement("input", {
    value: editLotForm.supplier_name,
    onChange: e => setEditLotForm({
      ...editLotForm,
      supplier_name: e.target.value
    }),
    placeholder: "e.g. Lonza, BASF, Vetro Italia"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Source Document (\u0645\u0633\u062A\u0646\u062F \u0627\u0644\u0625\u0630\u0646)"), /*#__PURE__*/React.createElement("input", {
    value: editLotForm.source_document,
    onChange: e => setEditLotForm({
      ...editLotForm,
      source_document: e.target.value
    }),
    placeholder: "e.g. PO-2026-0041"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Adjustment Reason / Audit Note (\u0633\u0628\u0628 \u0627\u0644\u062A\u0639\u062F\u064A\u0644 / \u0645\u0644\u0627\u062D\u0638\u0627\u062A \u0627\u0644\u062C\u0631\u062F) *"), /*#__PURE__*/React.createElement("input", {
    value: editLotForm.reason,
    onChange: e => setEditLotForm({
      ...editLotForm,
      reason: e.target.value
    }),
    placeholder: "\u0645\u062B\u0627\u0644: \u062A\u0635\u062D\u064A\u062D \u0648\u0632\u0646 \u0641\u0639\u0644\u064A \u0628\u0627\u0644\u0645\u064A\u0632\u0627\u0646 / \u0643\u0633\u0631 \u0639\u0628\u0648\u0627\u062A / \u062A\u0633\u0648\u064A\u0629 \u062C\u0631\u062F\u064A\u0629",
    required: true
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setEditLotModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit"
  }, "Save Changes & Log Ledger"))))), deleteLotModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setDeleteLotModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '440px',
      borderTop: '4px solid #ef4444'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      color: '#be123c'
    }
  }, "Delete Lot Permanently"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "\u062D\u0630\u0641 \u0627\u0644\u062A\u0634\u063A\u064A\u0644\u0629 \u0646\u0647\u0627\u0626\u064A\u0627\u064B \u0645\u0646 \u0642\u0627\u0639\u062F\u0629 \u0627\u0644\u0628\u064A\u0627\u0646\u0627\u062A")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setDeleteLotModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '12px',
      color: '#334155',
      lineHeight: '1.6'
    }
  }, "Are you sure you want to completely delete Lot ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, deleteLotModal.lot), " (", /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, deleteLotModal.name), ")?"), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#fef2f2',
      border: '1px solid #fecaca',
      padding: '10px 14px',
      borderRadius: '8px',
      marginTop: '12px',
      fontSize: '11px',
      color: '#991b1b'
    }
  }, "\u26A0 ", /*#__PURE__*/React.createElement("strong", null, "Warning:"), " This will erase the remaining ", /*#__PURE__*/React.createElement("strong", null, deleteLotModal.qty, " ", deleteLotModal.unit), " and all linked immutable movement ledger history for this lot.")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setDeleteLotModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-danger",
    onClick: submitDeleteLot,
    style: {
      height: '34px',
      padding: '0 14px',
      fontWeight: 700
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "trash",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Delete Lot Completely"))))), itemModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setItemModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '580px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, editingItem ? `Edit Item: ${editingItem.code}` : 'Create New Master Item / Product'), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      marginTop: '2px'
    }
  }, editingItem ? 'تعديل بيانات الصنف أو المنتج أو مادة التعبئة' : 'إضافة صنف جديد (مادة خام، علبة كرتون، ستيكر، أو منتج نهائي)')), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setItemModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("form", {
    onSubmit: submitItemForm
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Item Code (\u0643\u0648\u062F \u0627\u0644\u0635\u0646\u0641 \u0627\u0644\u0641\u0631\u064A\u062F) *"), /*#__PURE__*/React.createElement("input", {
    value: itemForm.code,
    onChange: e => setItemForm({
      ...itemForm,
      code: e.target.value
    }),
    placeholder: "e.g. PK-00520, RM-00210, FG-250430",
    required: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Classification / Type (\u0646\u0648\u0639 \u0627\u0644\u0635\u0646\u0641) *"), /*#__PURE__*/React.createElement("select", {
    value: itemForm.type,
    onChange: e => {
      const newType = e.target.value;
      const newUnit = newType === 'packaging' || newType === 'finished_good' ? 'pcs' : 'kg';
      setItemForm({
        ...itemForm,
        type: newType,
        unit: newUnit
      });
    },
    required: true
  }, /*#__PURE__*/React.createElement("option", {
    value: "packaging"
  }, "\uD83D\uDCE6 Packaging (\u0639\u0644\u0628\u0629\u060C \u0643\u0631\u062A\u0648\u0646\u0629\u060C \u0628\u0631\u0637\u0645\u0627\u0646\u060C \u0632\u062C\u0627\u062C\u0629\u060C \u0633\u062A\u064A\u0643\u0631/\u0645\u0644\u0635\u0642)"), /*#__PURE__*/React.createElement("option", {
    value: "raw_material"
  }, "\uD83E\uDDEA Raw Material (\u0645\u0627\u062F\u0629 \u062E\u0627\u0645 \u0643\u064A\u0645\u064A\u0627\u0626\u064A\u0629 \u0623\u0648 \u0637\u0628\u064A\u0639\u064A\u0629)"), /*#__PURE__*/React.createElement("option", {
    value: "finished_good"
  }, "\u2728 Finished Good (\u0645\u0646\u062A\u062C \u0646\u0647\u0627\u0626\u064A \u062A\u0627\u0645 \u0627\u0644\u0635\u0646\u0639)"), /*#__PURE__*/React.createElement("option", {
    value: "bulk_semi_finished"
  }, "\u2697\uFE0F Bulk Semi-Finished (\u0645\u0633\u062A\u062D\u0636\u0631 \u0646\u0635\u0641 \u0645\u0635\u0646\u0651\u0639)")))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Item Name (\u0627\u0633\u0645 \u0627\u0644\u0635\u0646\u0641 \u0628\u0627\u0644\u0639\u0631\u0628\u064A\u0629 \u0623\u0648 \u0627\u0644\u0625\u0646\u062C\u0644\u064A\u0632\u064A\u0629) *"), /*#__PURE__*/React.createElement("input", {
    value: itemForm.name,
    onChange: e => setItemForm({
      ...itemForm,
      name: e.target.value
    }),
    placeholder: "e.g. Folding Outer Carton Box 50ml / \u0639\u0644\u0628\u0629 \u0643\u0631\u062A\u0648\u0646 \u0633\u064A\u0631\u0648\u0645 30 \u0645\u0644",
    required: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Unit of Measure (\u0648\u062D\u062F\u0629 \u0627\u0644\u0642\u064A\u0627\u0633) *"), /*#__PURE__*/React.createElement("select", {
    value: itemForm.unit,
    onChange: e => setItemForm({
      ...itemForm,
      unit: e.target.value
    }),
    required: true
  }, /*#__PURE__*/React.createElement("option", {
    value: "pcs"
  }, "pcs (\u0642\u0637\u0639\u0629 / \u0639\u0644\u0628\u0629 / \u0633\u062A\u064A\u0643\u0631)"), /*#__PURE__*/React.createElement("option", {
    value: "kg"
  }, "kg (\u0643\u064A\u0644\u0648\u062C\u0631\u0627\u0645)"), /*#__PURE__*/React.createElement("option", {
    value: "g"
  }, "g (\u062C\u0631\u0627\u0645)"), /*#__PURE__*/React.createElement("option", {
    value: "L"
  }, "L (\u0644\u062A\u0631)"), /*#__PURE__*/React.createElement("option", {
    value: "ml"
  }, "ml (\u0645\u0644\u0644\u064A\u0644\u062A\u0631)"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Cost per Unit (\u0627\u0644\u062A\u0643\u0644\u0641\u0629 \u0644\u0644\u0648\u062D\u062F\u0629)"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.01",
    min: "0",
    value: itemForm.cost_per_unit,
    onChange: e => setItemForm({
      ...itemForm,
      cost_per_unit: e.target.value
    }),
    placeholder: "e.g. 0.45"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Function / Role (\u0627\u0644\u0648\u0638\u064A\u0641\u0629 \u0623\u0648 \u0627\u0644\u0627\u0633\u062A\u062E\u062F\u0627\u0645)"), /*#__PURE__*/React.createElement("input", {
    value: itemForm.function,
    onChange: e => setItemForm({
      ...itemForm,
      function: e.target.value
    }),
    placeholder: "e.g. Secondary Packaging, Primary Bottle, Humectant, Finished Cream"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "INCI / Scientific Name (\u0627\u0644\u0627\u0633\u0645 \u0627\u0644\u0639\u0644\u0645\u064A / INCI)"), /*#__PURE__*/React.createElement("input", {
    value: itemForm.inci_name,
    onChange: e => setItemForm({
      ...itemForm,
      inci_name: e.target.value
    }),
    placeholder: "e.g. Aqua, Glycerin, Niacinamide (\u0644\u0644\u0645\u0648\u0627\u062F \u0627\u0644\u062E\u0627\u0645)"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Technical Specification (\u0627\u0644\u0645\u0648\u0627\u0635\u0641\u0629 \u0627\u0644\u0641\u0646\u064A\u0629)"), /*#__PURE__*/React.createElement("input", {
    value: itemForm.technical_name,
    onChange: e => setItemForm({
      ...itemForm,
      technical_name: e.target.value
    }),
    placeholder: "e.g. 350gsm Matte Lamination Foil Embossed"
  })))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setItemModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit"
  }, editingItem ? 'Save Item Changes' : 'Create Master Item'))))), deleteItemModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setDeleteItemModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '440px',
      borderTop: '4px solid #ef4444'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      color: '#be123c'
    }
  }, "Delete Master Item"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "\u062D\u0630\u0641 \u0627\u0644\u0635\u0646\u0641 \u0646\u0647\u0627\u0626\u064A\u0627\u064B \u0645\u0646 \u0627\u0644\u0633\u064A\u0633\u062A\u0645")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setDeleteItemModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '12px',
      color: '#334155',
      lineHeight: '1.6'
    }
  }, "Are you sure you want to permanently delete Item ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, deleteItemModal.code), " \u2014 ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, deleteItemModal.name), "?"), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#fef2f2',
      border: '1px solid #fecaca',
      padding: '10px 14px',
      borderRadius: '8px',
      marginTop: '12px',
      fontSize: '11px',
      color: '#991b1b'
    }
  }, "\u26A0 ", /*#__PURE__*/React.createElement("strong", null, "Critical:"), " Deleting this item will also remove all associated lots (", deleteItemModal.lots_count || 0, " active lots) and formula lines.")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setDeleteItemModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-danger",
    onClick: submitDeleteItem,
    style: {
      height: '34px',
      padding: '0 14px',
      fontWeight: 700
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "trash",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Delete Item Completely"))))), barcodeModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setBarcodeModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '480px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "Drum Barcode & QR Label"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setBarcodeModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("div", {
    id: "drum-label-paper",
    className: "report-paper",
    style: {
      border: '2px dashed #94a3b8',
      borderRadius: '8px',
      padding: '16px',
      background: 'white',
      maxWidth: '340px',
      margin: '0 auto'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      letterSpacing: '1px',
      color: '#64748b'
    }
  }, "BEAUTY ITALY FACTORY \xB7 MILANO"), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '18px',
      margin: '4px 0',
      color: '#0f172a'
    }
  }, barcodeModal.lot), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      fontWeight: 600,
      color: '#334155'
    }
  }, barcodeModal.name, " (", barcodeModal.code, ")"), /*#__PURE__*/React.createElement("div", {
    id: "drum-qr-container",
    style: {
      margin: '12px 0',
      position: 'relative',
      display: 'inline-block'
    }
  }, /*#__PURE__*/React.createElement(QRCodeImage, {
    text: `LOT:${barcodeModal.lot}|ITEM:${barcodeModal.code}|QTY:${barcodeModal.qty}${barcodeModal.unit}`,
    size: 120,
    showLabel: true,
    labelText: barcodeModal.lot
  }), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '6px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => window.saveQrOnlyImage('drum-qr-container', `QR-${barcodeModal.lot}.png`),
    style: {
      background: 'none',
      border: 'none',
      color: '#4f46e5',
      fontSize: '11px',
      cursor: 'pointer',
      textDecoration: 'underline',
      fontWeight: 600
    },
    title: "Download isolated QR code square only"
  }, "\uD83D\uDD33 Save QR Only (PNG)"))), /*#__PURE__*/React.createElement(Status, {
    type: barcodeModal.status === 'Approved' ? 'approved' : 'warning'
  }, barcodeModal.status === 'Approved' ? '✓ APPROVED FOR MES USE' : '⚠ QUARANTINE — DO NOT WEIGH'), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      fontSize: '9px',
      borderTop: '1px solid #e2e8f0',
      paddingTop: '8px',
      marginTop: '12px',
      color: '#64748b'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("b", null, "Qty:"), " ", barcodeModal.qty, " ", barcodeModal.unit), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("b", null, "Loc:"), " ", barcodeModal.location), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("b", null, "Exp:"), " ", barcodeModal.expiry)))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer",
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      gap: '8px',
      flexWrap: 'wrap'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setBarcodeModal(null)
  }, "Close"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px',
      flexWrap: 'wrap'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => window.cleanPrint('drum-label-paper', `Label-${barcodeModal.lot}.pdf`)
  }, "\uD83D\uDDA8\uFE0F Clean Print"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "file",
    onClick: () => window.saveQrLabelImage(barcodeModal, 'drum-qr-container', `Label-${barcodeModal.lot}.png`)
  }, "\uD83D\uDDBC\uFE0F Save Image (PNG)"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "file",
    onClick: () => window.downloadReportPdf('drum-label-paper', `Label-${barcodeModal.lot}.pdf`)
  }, "\uD83D\uDCE5 Download Label PDF"))))), transferModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setTransferModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '440px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "Transfer Location: Lot ", transferModal.lot), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setTransferModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Current Location"), /*#__PURE__*/React.createElement("input", {
    value: transferModal.location,
    readOnly: true,
    style: {
      background: '#f8fafc'
    }
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "New Storage Bay / Rack"), /*#__PURE__*/React.createElement("select", {
    value: newLocation,
    onChange: e => setNewLocation(e.target.value)
  }, /*#__PURE__*/React.createElement("optgroup", {
    label: "Main Warehouse WH-A (Raw Materials)"
  }, /*#__PURE__*/React.createElement("option", {
    value: "WH-A \xB7 A01 \xB7 S08"
  }, "WH-A \xB7 Rack A01 \xB7 Shelf S08"), /*#__PURE__*/React.createElement("option", {
    value: "WH-A \xB7 A02 \xB7 S04"
  }, "WH-A \xB7 Rack A02 \xB7 Shelf S04"), /*#__PURE__*/React.createElement("option", {
    value: "WH-A \xB7 A03 \xB7 S12"
  }, "WH-A \xB7 Rack A03 \xB7 Shelf S12"), /*#__PURE__*/React.createElement("option", {
    value: "WH-A \xB7 A04 \xB7 S02"
  }, "WH-A \xB7 Rack A04 \xB7 Shelf S02")), /*#__PURE__*/React.createElement("optgroup", {
    label: "Quarantine Isolation WH-Q"
  }, /*#__PURE__*/React.createElement("option", {
    value: "WH-Q \xB7 Quarantine Bay \xB7 Q01"
  }, "WH-Q \xB7 Quarantine Bay \xB7 Q01"), /*#__PURE__*/React.createElement("option", {
    value: "WH-Q \xB7 Quarantine Bay \xB7 Q02"
  }, "WH-Q \xB7 Quarantine Bay \xB7 Q02")), /*#__PURE__*/React.createElement("optgroup", {
    label: "Packaging WH-P"
  }, /*#__PURE__*/React.createElement("option", {
    value: "WH-P \xB7 P04 \xB7 S01"
  }, "WH-P \xB7 Glass Racks \xB7 P04"), /*#__PURE__*/React.createElement("option", {
    value: "WH-P \xB7 P07 \xB7 S02"
  }, "WH-P \xB7 Bottles Bay \xB7 P07")), /*#__PURE__*/React.createElement("optgroup", {
    label: "Rejected Cage WH-R"
  }, /*#__PURE__*/React.createElement("option", {
    value: "WH-R \xB7 Isolation Cage \xB7 R02"
  }, "WH-R \xB7 Isolation Cage \xB7 R02"))))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setTransferModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    onClick: submitTransfer
  }, "Update Location & Log Ledger")))));
}

// Module: Procurement, Suppliers, Invoices & Material Prices
function Procurement({
  notify,
  onReceiveToWarehouse,
  navigate,
  initialTarget
}) {
  const [subTab, setSubTab] = useState('invoices'); // 'invoices' | 'suppliers' | 'pricing'
  const [invoices, setInvoices] = useState([]);
  const [suppliers, setSuppliers] = useState([]);
  const [itemsList, setItemsList] = useState([]);
  const [valuationData, setValuationData] = useState(null);
  const [receivingInvoice, setReceivingInvoice] = useState(false);

  // Search & Filter
  const [invFilter, setInvFilter] = useState('All');
  const [invSearch, setInvSearch] = useState('');
  const [supSearch, setSupSearch] = useState('');
  const [priceSearch, setPriceSearch] = useState('');

  // Modals
  const [viewInvoice, setViewInvoice] = useState(null);
  const [invoiceModal, setInvoiceModal] = useState(false);
  const [supplierModal, setSupplierModal] = useState(false);
  const [editingSupplier, setEditingSupplier] = useState(null);
  const [deleteSupplierModal, setDeleteSupplierModal] = useState(null);
  const [deleteInvoiceModal, setDeleteInvoiceModal] = useState(null);
  const [editPriceModal, setEditPriceModal] = useState(null);
  const [newPriceValue, setNewPriceValue] = useState('');

  // New Invoice Form state
  const [invoiceForm, setInvoiceForm] = useState({
    supplier_id: '',
    invoice_number: '',
    invoice_date: new Date().toISOString().split('T')[0],
    due_date: '',
    status: 'Approved',
    currency: '€',
    tax_percent: '14.00',
    notes: '',
    items: [{
      item_id: '',
      quantity: 100,
      unit_price: 0
    }]
  });

  // Supplier Form state
  const [supplierForm, setSupplierForm] = useState({
    code: '',
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    materials_supplied: '',
    payment_terms: 'Net 30 Days',
    tax_number: '',
    status: 'Active',
    notes: ''
  });
  const refreshData = () => {
    fetch('/api/v1/invoices').then(res => res.json()).then(data => setInvoices(data)).catch(err => console.error(err));
    fetch('/api/v1/suppliers').then(res => res.json()).then(data => {
      setSuppliers(data);
      if (data.length > 0 && !invoiceForm.supplier_id) {
        setInvoiceForm(f => ({
          ...f,
          supplier_id: data[0].id
        }));
      }
    }).catch(err => console.error(err));
    fetch('/api/v1/items').then(res => res.json()).then(data => {
      setItemsList(data);
      if (data.length > 0 && invoiceForm.items[0] && !invoiceForm.items[0].item_id) {
        setInvoiceForm(f => ({
          ...f,
          items: [{
            item_id: data[0].id,
            quantity: 100,
            unit_price: data[0].cost_per_unit || 0
          }]
        }));
      }
    }).catch(err => console.error(err));
    fetch('/api/v1/procurement/valuation').then(res => res.json()).then(data => setValuationData(data)).catch(err => console.error(err));
  };
  useEffect(() => {
    refreshData();
  }, []);
  useEffect(() => {
    if (initialTarget) {
      const tgt = String(initialTarget).trim();
      if (tgt.startsWith('INV-') || tgt.startsWith('PO-')) {
        setSubTab('invoices');
        setInvSearch(tgt);
      } else if (tgt.startsWith('RM-') || tgt.startsWith('PK-') || tgt.startsWith('FG-') || tgt.startsWith('MAT-')) {
        setSubTab('pricing');
        setPriceSearch(tgt);
      } else {
        setSubTab('suppliers');
        setSupSearch(tgt);
      }
    }
  }, [initialTarget]);

  // Direct Warehouse Receiving from Purchase Invoice
  const handleReceiveInvoice = async invoiceId => {
    if (!confirm('Receive this invoice into warehouse? This will generate quarantine inventory lots in the warehouse for all line items.')) return;
    setReceivingInvoice(true);
    try {
      const res = await fetch(`/api/v1/invoices/${invoiceId}/receive`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          performed_by: 'Warehouse Receiving Specialist'
        })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        notify(`✓ ${data.message}`);
        setViewInvoice(prev => prev ? {
          ...prev,
          status: 'Received'
        } : null);
        refreshData();
      } else {
        alert(data.error || 'Failed to receive invoice');
      }
    } catch (e) {
      console.error(e);
      alert('Network or server error while receiving invoice.');
    } finally {
      setReceivingInvoice(false);
    }
  };

  // --- Invoice Operations ---
  const handleAddInvoiceLine = () => {
    const defaultItem = itemsList[0] || {
      id: '',
      cost_per_unit: 0
    };
    setInvoiceForm(f => ({
      ...f,
      items: [...f.items, {
        item_id: defaultItem.id,
        quantity: 50,
        unit_price: defaultItem.cost_per_unit || 0
      }]
    }));
  };
  const handleRemoveInvoiceLine = idx => {
    if (invoiceForm.items.length <= 1) return;
    setInvoiceForm(f => ({
      ...f,
      items: f.items.filter((_, i) => i !== idx)
    }));
  };
  const handleInvoiceItemChange = (idx, field, value) => {
    const newItems = [...invoiceForm.items];
    newItems[idx][field] = value;
    if (field === 'item_id') {
      const selected = itemsList.find(it => String(it.id) === String(value));
      if (selected) {
        newItems[idx].unit_price = selected.cost_per_unit || 0;
      }
    }
    setInvoiceForm(f => ({
      ...f,
      items: newItems
    }));
  };
  const calculateInvoiceTotals = () => {
    let subtotal = 0;
    invoiceForm.items.forEach(it => {
      subtotal += parseFloat(it.quantity || 0) * parseFloat(it.unit_price || 0);
    });
    const taxRate = parseFloat(invoiceForm.tax_percent || 0);
    const tax = subtotal * taxRate / 100;
    const total = subtotal + tax;
    return {
      subtotal,
      tax,
      total
    };
  };
  const submitInvoice = e => {
    e.preventDefault();
    fetch('/api/v1/invoices', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(invoiceForm)
    }).then(res => res.json()).then(data => {
      if (data.errors || data.error) {
        alert(data.error || Object.values(data.errors)[0][0]);
        return;
      }
      setInvoiceModal(false);
      notify(data.message || 'Invoice generated successfully!');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to generate invoice');
    });
  };
  const submitDeleteInvoice = () => {
    if (!deleteInvoiceModal) return;
    fetch(`/api/v1/invoices/${deleteInvoiceModal.id}`, {
      method: 'DELETE'
    }).then(res => res.json()).then(data => {
      setDeleteInvoiceModal(null);
      notify(data.message || 'Invoice deleted');
      refreshData();
    }).catch(err => console.error(err));
  };

  // --- Supplier Operations ---
  const openNewSupplier = () => {
    setEditingSupplier(null);
    setSupplierForm({
      code: `SUP-${Math.floor(100 + Math.random() * 900)}`,
      name: '',
      contact_person: '',
      phone: '',
      email: '',
      address: '',
      materials_supplied: '',
      payment_terms: 'Net 30 Days',
      tax_number: '',
      status: 'Active',
      notes: ''
    });
    setSupplierModal(true);
  };
  const openEditSupplier = sup => {
    setEditingSupplier(sup);
    setSupplierForm({
      code: sup.code || '',
      name: sup.name || '',
      contact_person: sup.contact_person || '',
      phone: sup.phone || '',
      email: sup.email || '',
      address: sup.address || '',
      materials_supplied: sup.materials_supplied || '',
      payment_terms: sup.payment_terms || 'Net 30 Days',
      tax_number: sup.tax_number || '',
      status: sup.status || 'Active',
      notes: sup.notes || ''
    });
    setSupplierModal(true);
  };
  const submitSupplier = e => {
    e.preventDefault();
    const url = editingSupplier ? `/api/v1/suppliers/${editingSupplier.id}` : '/api/v1/suppliers';
    const method = editingSupplier ? 'PUT' : 'POST';
    fetch(url, {
      method: method,
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(supplierForm)
    }).then(res => res.json()).then(data => {
      if (data.errors || data.error) {
        alert(data.error || Object.values(data.errors)[0][0]);
        return;
      }
      setSupplierModal(false);
      notify(data.message || 'Supplier saved successfully!');
      refreshData();
    }).catch(err => {
      console.error(err);
      notify('Failed to save supplier');
    });
  };
  const submitDeleteSupplier = () => {
    if (!deleteSupplierModal) return;
    fetch(`/api/v1/suppliers/${deleteSupplierModal.id}`, {
      method: 'DELETE'
    }).then(res => res.json()).then(data => {
      setDeleteSupplierModal(null);
      notify(data.message || 'Supplier deleted');
      refreshData();
    }).catch(err => console.error(err));
  };

  // --- Price Update Operation ---
  const submitUpdatePrice = e => {
    e.preventDefault();
    if (!editPriceModal) return;
    fetch(`/api/v1/items/${editPriceModal.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        code: editPriceModal.code,
        name: editPriceModal.name,
        type: editPriceModal.type,
        unit: editPriceModal.unit,
        cost_per_unit: parseFloat(newPriceValue || 0),
        function: editPriceModal.function,
        inci_name: editPriceModal.inci_name,
        technical_name: editPriceModal.technical_name
      })
    }).then(res => res.json()).then(data => {
      setEditPriceModal(null);
      notify(`Price for ${editPriceModal.code} updated to €${parseFloat(newPriceValue).toFixed(2)}`);
      refreshData();
    }).catch(err => console.error(err));
  };

  // --- Filters ---
  const filteredInvoices = invoices.filter(inv => {
    if (invFilter === 'Approved' && inv.status !== 'Approved') return false;
    if (invFilter === 'Received' && inv.status !== 'Received') return false;
    if (invFilter === 'Paid' && inv.status !== 'Paid') return false;
    if (invSearch) {
      const s = invSearch.toLowerCase();
      return inv.invoice_number.toLowerCase().includes(s) || inv.supplier_name.toLowerCase().includes(s);
    }
    return true;
  });
  const filteredSuppliers = suppliers.filter(sup => {
    if (supSearch) {
      const s = supSearch.toLowerCase();
      return sup.name.toLowerCase().includes(s) || sup.code.toLowerCase().includes(s) || sup.materials_supplied && sup.materials_supplied.toLowerCase().includes(s) || sup.contact_person && sup.contact_person.toLowerCase().includes(s);
    }
    return true;
  });
  const filteredPrices = (valuationData ? valuationData.items : itemsList).filter(it => {
    if (priceSearch) {
      const s = priceSearch.toLowerCase();
      return it.name.toLowerCase().includes(s) || it.code.toLowerCase().includes(s) || it.type && it.type.toLowerCase().includes(s);
    }
    return true;
  });
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "page-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "eyebrow"
  }, "PROCUREMENT & PURCHASING \xB7 ISO 22716 COMPLIANT ERP"), /*#__PURE__*/React.createElement("h1", null, "Procurement, Suppliers & Invoices"), /*#__PURE__*/React.createElement("p", null, "Full control over suppliers, materials supplied, purchase orders, printable invoices & material costs")), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, subTab === 'invoices' && /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "plus",
    onClick: () => setInvoiceModal(true)
  }, "+ New Purchase Invoice / PO"), subTab === 'suppliers' && /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "plus",
    onClick: openNewSupplier
  }, "+ Register New Supplier"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-tabs-bar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-nav-group"
  }, /*#__PURE__*/React.createElement("button", {
    className: `proc-nav-btn ${subTab === 'invoices' ? 'active' : ''}`,
    onClick: () => setSubTab('invoices')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Purchase Invoices & Orders"), /*#__PURE__*/React.createElement("span", {
    className: "proc-nav-count"
  }, invoices.length)), /*#__PURE__*/React.createElement("button", {
    className: `proc-nav-btn ${subTab === 'suppliers' ? 'active' : ''}`,
    onClick: () => setSubTab('suppliers')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "user",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Suppliers Directory"), /*#__PURE__*/React.createElement("span", {
    className: "proc-nav-count"
  }, suppliers.length)), /*#__PURE__*/React.createElement("button", {
    className: `proc-nav-btn ${subTab === 'pricing' ? 'active' : ''}`,
    onClick: () => setSubTab('pricing')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scale",
    size: 15
  }), /*#__PURE__*/React.createElement("span", null, "Material Prices & Valuation"))), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    className: "warehouse-dot"
  }), /*#__PURE__*/React.createElement("span", null, "Active Currency: ", /*#__PURE__*/React.createElement("strong", null, "EUR (\u20AC)"), " \xB7 Tax Rate: ", /*#__PURE__*/React.createElement("strong", null, "14% VAT")))), subTab === 'invoices' && /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '12px 18px',
      borderBottom: '1px solid var(--border)',
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      flexWrap: 'wrap',
      gap: '12px',
      background: '#ffffff'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "filter-tabs",
    style: {
      marginBottom: 0,
      padding: '4px 6px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${invFilter === 'All' ? 'active' : ''}`,
    onClick: () => setInvFilter('All')
  }, "All Invoices (", invoices.length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${invFilter === 'Approved' ? 'active' : ''}`,
    onClick: () => setInvFilter('Approved')
  }, "Approved (", invoices.filter(i => i.status === 'Approved').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${invFilter === 'Received' ? 'active' : ''}`,
    onClick: () => setInvFilter('Received')
  }, "Received to Warehouse (", invoices.filter(i => i.status === 'Received').length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${invFilter === 'Paid' ? 'active' : ''}`,
    onClick: () => setInvFilter('Paid')
  }, "Paid (", invoices.filter(i => i.status === 'Paid').length, ")")), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "plus",
    onClick: () => setInvoiceModal(true)
  }, "Create Order")), /*#__PURE__*/React.createElement("div", {
    className: "table-toolbar",
    style: {
      background: '#f8fafc',
      padding: '12px 20px',
      borderBottom: '1px solid var(--border)'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "search table-search",
    style: {
      width: '380px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 16
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Search invoices by PO/INV number or supplier name...",
    value: invSearch,
    onChange: e => setInvSearch(e.target.value)
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Showing ", /*#__PURE__*/React.createElement("strong", null, filteredInvoices.length), " of ", invoices.length, " purchase invoices")), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Invoice / PO #"), /*#__PURE__*/React.createElement("th", null, "Supplier Name"), /*#__PURE__*/React.createElement("th", null, "Order Date"), /*#__PURE__*/React.createElement("th", null, "Due Date"), /*#__PURE__*/React.createElement("th", null, "Billed Items"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Subtotal (\u20AC)"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Total Amount (\u20AC)"), /*#__PURE__*/React.createElement("th", null, "Status"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'right'
    }
  }, "Actions"))), /*#__PURE__*/React.createElement("tbody", null, filteredInvoices.map(inv => /*#__PURE__*/React.createElement("tr", {
    key: inv.id
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("button", {
    className: "lot-link",
    style: {
      fontSize: '12px',
      fontWeight: 800
    },
    onClick: () => setViewInvoice(inv)
  }, inv.invoice_number)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, inv.supplier_name)), /*#__PURE__*/React.createElement("td", null, inv.invoice_date), /*#__PURE__*/React.createElement("td", null, inv.due_date ? /*#__PURE__*/React.createElement("span", null, inv.due_date) : /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#94a3b8'
    }
  }, "\u2014")), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    style: {
      background: '#f1f5f9',
      color: '#334155',
      padding: '3px 8px',
      borderRadius: '12px',
      fontSize: '10px',
      fontWeight: 700,
      border: '1px solid #e2e8f0'
    }
  }, inv.items_count, " items")), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, "\u20AC", parseFloat(inv.subtotal).toLocaleString('en-US', {
    minimumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#047857',
      fontSize: '13px'
    }
  }, "\u20AC", parseFloat(inv.total_amount).toLocaleString('en-US', {
    minimumFractionDigits: 2
  }))), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement(Status, {
    type: inv.status === 'Received' ? 'approved' : inv.status === 'Paid' ? 'approved' : inv.status === 'Approved' ? 'info' : 'warning'
  }, inv.status)), /*#__PURE__*/React.createElement("td", {
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '6px',
      justifyContent: 'flex-end'
    }
  }, inv.status !== 'Received' ? /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '28px',
      padding: '0 8px',
      fontSize: '10px',
      borderColor: '#86efac',
      color: '#15803d',
      background: '#f0fdf4'
    },
    title: "Receive items from this invoice into Warehouse Quarantine",
    onClick: () => handleReceiveInvoice(inv.id),
    disabled: receivingInvoice
  }, "\uD83D\uDCE5 Receive") : /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '28px',
      padding: '0 8px',
      fontSize: '10px',
      color: '#0369a1',
      borderColor: '#bae6fd'
    },
    title: "View received lots in Warehouse Inventory",
    onClick: () => {
      if (navigate) navigate('inventory');
    }
  }, "\uD83D\uDCE6 Lots"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '28px',
      padding: '0 10px',
      fontSize: '10px',
      borderColor: '#c7d2fe',
      color: '#4338ca',
      background: '#eef2ff'
    },
    title: "View, Print and Download official PDF invoice",
    onClick: () => setViewInvoice(inv)
  }, "\uD83D\uDDA8\uFE0F View & Print"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '28px',
      padding: '0 8px',
      fontSize: '10px',
      color: '#be123c',
      borderColor: '#fecdd3'
    },
    title: "Delete invoice",
    onClick: () => setDeleteInvoiceModal(inv)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "trash",
    size: 13
  })))))), filteredInvoices.length === 0 && /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("td", {
    colSpan: "9",
    style: {
      textAlign: 'center',
      padding: '36px',
      color: '#94a3b8'
    }
  }, "No purchase invoices match the current filter.")))))), subTab === 'suppliers' && /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '16px 20px',
      borderBottom: '1px solid var(--border)',
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      flexWrap: 'wrap',
      gap: '12px',
      background: '#ffffff'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px',
      fontWeight: 700,
      color: '#0f172a',
      margin: 0,
      letterSpacing: '-0.2px'
    }
  }, "Approved Factory Suppliers & Packaging Vendors"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      margin: '4px 0 0 0'
    }
  }, "ISO 22716 qualified suppliers of raw materials, active ingredients, and packaging containers")), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "plus",
    onClick: openNewSupplier
  }, "+ Register New Supplier")), /*#__PURE__*/React.createElement("div", {
    className: "table-toolbar",
    style: {
      background: '#f8fafc',
      padding: '12px 20px',
      borderBottom: '1px solid var(--border)'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "search table-search",
    style: {
      width: '380px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 16
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Search suppliers by name, code, contact, or supplied material...",
    value: supSearch,
    onChange: e => setSupSearch(e.target.value)
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Showing ", /*#__PURE__*/React.createElement("strong", null, filteredSuppliers.length), " of ", suppliers.length, " certified suppliers")), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Supplier Info"), /*#__PURE__*/React.createElement("th", null, "Contact Person"), /*#__PURE__*/React.createElement("th", null, "Contact Details"), /*#__PURE__*/React.createElement("th", null, "Supplied Materials & Packaging"), /*#__PURE__*/React.createElement("th", null, "Payment Terms"), /*#__PURE__*/React.createElement("th", null, "Orders Log"), /*#__PURE__*/React.createElement("th", null, "Status"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'right'
    }
  }, "Actions"))), /*#__PURE__*/React.createElement("tbody", null, filteredSuppliers.map(sup => {
    const initial = (sup.name || 'S').charAt(0).toUpperCase();
    const tags = (sup.materials_supplied || '').split(/[,،]/).map(t => t.trim()).filter(Boolean);
    return /*#__PURE__*/React.createElement("tr", {
      key: sup.id
    }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("div", {
      className: "sup-badge"
    }, /*#__PURE__*/React.createElement("div", {
      className: "sup-avatar"
    }, initial), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", {
      style: {
        fontSize: '12px',
        color: '#0f172a',
        display: 'block'
      }
    }, sup.name), /*#__PURE__*/React.createElement("code", {
      style: {
        fontSize: '10px',
        color: '#64748b'
      }
    }, sup.code), sup.tax_number && /*#__PURE__*/React.createElement("small", {
      style: {
        display: 'block',
        color: '#94a3b8',
        fontSize: '9px'
      }
    }, "VAT: ", sup.tax_number)))), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, sup.contact_person || '—')), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '11px',
        lineHeight: '1.4'
      }
    }, sup.phone && /*#__PURE__*/React.createElement("div", null, "\uD83D\uDCDE ", sup.phone), sup.email && /*#__PURE__*/React.createElement("div", {
      style: {
        color: '#4f46e5'
      }
    }, "\u2709 ", sup.email))), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("div", {
      className: "supply-tag-wrap"
    }, tags.length > 0 ? tags.map((tag, i) => /*#__PURE__*/React.createElement("span", {
      key: i,
      className: "supply-tag"
    }, "\uD83D\uDD39 ", tag)) : /*#__PURE__*/React.createElement("span", {
      style: {
        color: '#94a3b8',
        fontSize: '10px'
      }
    }, "Unspecified"))), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
      style: {
        fontSize: '11px',
        fontWeight: 600,
        color: '#334155'
      }
    }, sup.payment_terms)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
      style: {
        background: '#f1f5f9',
        color: '#0f172a',
        padding: '3px 8px',
        borderRadius: '10px',
        fontSize: '10px',
        fontWeight: 700,
        border: '1px solid #e2e8f0'
      }
    }, sup.invoices_count || 0, " Invoices")), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement(Status, {
      type: sup.status === 'Active' ? 'approved' : 'warning'
    }, sup.status)), /*#__PURE__*/React.createElement("td", {
      style: {
        textAlign: 'right'
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        display: 'flex',
        gap: '6px',
        justifyContent: 'flex-end'
      }
    }, /*#__PURE__*/React.createElement("button", {
      className: "btn btn-secondary",
      style: {
        height: '28px',
        padding: '0 8px',
        fontSize: '10px',
        color: '#4338ca',
        borderColor: '#c7d2fe'
      },
      title: "View lots received in warehouse from this supplier",
      onClick: () => {
        if (navigate) navigate('inventory');
      }
    }, /*#__PURE__*/React.createElement(Icon, {
      name: "box",
      size: 13
    }), " Lots"), /*#__PURE__*/React.createElement("button", {
      className: "btn btn-secondary",
      style: {
        height: '28px',
        padding: '0 9px',
        fontSize: '10px'
      },
      title: "Edit supplier details and materials",
      onClick: () => openEditSupplier(sup)
    }, /*#__PURE__*/React.createElement(Icon, {
      name: "edit",
      size: 13
    }), " Edit"), /*#__PURE__*/React.createElement("button", {
      className: "btn btn-secondary",
      style: {
        height: '28px',
        padding: '0 8px',
        fontSize: '10px',
        color: '#be123c',
        borderColor: '#fecdd3'
      },
      title: "Delete supplier",
      onClick: () => setDeleteSupplierModal(sup)
    }, /*#__PURE__*/React.createElement(Icon, {
      name: "trash",
      size: 13
    })))));
  }), filteredSuppliers.length === 0 && /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("td", {
    colSpan: "8",
    style: {
      textAlign: 'center',
      padding: '36px',
      color: '#94a3b8'
    }
  }, "No suppliers found matching your query.")))))), subTab === 'pricing' && /*#__PURE__*/React.createElement(React.Fragment, null, valuationData && /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-grid"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card emerald"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "TOTAL CAPITAL INVENTORY"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#ecfdf5',
      color: '#059669'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scale",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, "\u20AC", Number(valuationData.total_valuation || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDCB0 Total warehouse financial asset value"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card blue"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "RAW MATERIALS STOCK"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#eff6ff',
      color: '#2563eb'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "flask",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, "\u20AC", Number(valuationData.raw_materials_valuation || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\uD83E\uDDEA Chemicals, actives, extracts & oils"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card amber"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "PACKAGING & BOXES STOCK"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#fffbeb',
      color: '#d97706'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, "\u20AC", Number(valuationData.packaging_valuation || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\uD83D\uDCE6 Outer boxes, bottles, jars & labels"))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-card purple"
  }, /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-header"
  }, /*#__PURE__*/React.createElement("span", {
    className: "proc-kpi-title"
  }, "FINISHED GOODS STOCK"), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-icon",
    style: {
      background: '#f5f3ff',
      color: '#7c3aed'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "sparkles",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-value"
  }, "\u20AC", Number(valuationData.finished_goods_valuation || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("div", {
    className: "proc-kpi-sub"
  }, /*#__PURE__*/React.createElement("span", null, "\u2728 Released commercial skincare batches")))), /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '16px 20px',
      borderBottom: '1px solid var(--border)',
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      flexWrap: 'wrap',
      gap: '12px',
      background: '#ffffff'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px',
      fontWeight: 700,
      color: '#0f172a',
      margin: 0,
      letterSpacing: '-0.2px'
    }
  }, "Material Price List & Current Inventory Financial Worth"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      margin: '4px 0 0 0'
    }
  }, "Standard purchase unit costs and real-time ledger financial valuation for all catalog items"))), /*#__PURE__*/React.createElement("div", {
    className: "table-toolbar",
    style: {
      background: '#f8fafc',
      padding: '12px 20px',
      borderBottom: '1px solid var(--border)'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "search table-search",
    style: {
      width: '380px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 16
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Search materials by name or code...",
    value: priceSearch,
    onChange: e => setPriceSearch(e.target.value)
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Showing ", /*#__PURE__*/React.createElement("strong", null, filteredPrices.length), " items with live valuations")), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Item Code"), /*#__PURE__*/React.createElement("th", null, "Material / Packaging Name"), /*#__PURE__*/React.createElement("th", null, "Classification"), /*#__PURE__*/React.createElement("th", null, "Unit"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Cost / Unit (\u20AC)"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Available Stock"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Total Value (\u20AC)"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'right'
    }
  }, "Actions"))), /*#__PURE__*/React.createElement("tbody", null, filteredPrices.map(it => /*#__PURE__*/React.createElement("tr", {
    key: it.id
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("code", null, it.code)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, it.name)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    className: `badge-cat ${it.type === 'packaging' ? 'pk' : it.type === 'finished_good' ? 'fg' : 'rm'}`
  }, it.type === 'packaging' ? '📦 Packaging' : it.type === 'finished_good' ? '✨ Finished Good' : '🧪 Raw Material')), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("code", null, it.unit)), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: '#0f172a'
    }
  }, "\u20AC", parseFloat(it.cost || it.cost_per_unit || 0).toFixed(2))), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, parseFloat(it.stock_qty || it.total_stock || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2
  }), " ", it.unit), /*#__PURE__*/React.createElement("td", {
    className: "number"
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#047857',
      fontSize: '13px'
    }
  }, "\u20AC", parseFloat(it.valuation || parseFloat(it.total_stock || 0) * parseFloat(it.cost_per_unit || 0)).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }))), /*#__PURE__*/React.createElement("td", {
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '6px',
      justifyContent: 'flex-end'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '28px',
      padding: '0 8px',
      fontSize: '10px',
      color: '#0369a1',
      borderColor: '#bae6fd'
    },
    title: "Jump to Warehouse Lots for this item",
    onClick: () => {
      if (navigate) navigate('inventory');
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "box",
    size: 13
  }), " Stock"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-secondary",
    style: {
      height: '28px',
      padding: '0 10px',
      fontSize: '10px'
    },
    title: "Edit unit purchase price",
    onClick: () => {
      setEditPriceModal(it);
      setNewPriceValue(String(it.cost || it.cost_per_unit || 0));
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "edit",
    size: 13
  }), " Edit Price")))))))))), viewInvoice && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setViewInvoice(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '880px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Official Invoice / Purchase Order Document"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "\u0648\u062B\u064A\u0642\u0629 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629 \u0627\u0644\u0631\u0633\u0645\u064A\u0629 \u0644\u0645\u0635\u0646\u0639 Beauty Italy \xB7 \u062C\u0627\u0647\u0632\u0629 \u0644\u0644\u0637\u0628\u0627\u0639\u0629 \u0648\u0627\u0644\u062A\u0646\u0632\u064A\u0644 PDF")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setViewInvoice(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      maxHeight: '72vh',
      overflowY: 'auto',
      background: '#f1f5f9',
      padding: '24px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    id: "factory-invoice-sheet",
    className: "report-paper invoice-sheet-box"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'flex-start',
      borderBottom: '2px solid #0f172a',
      paddingBottom: '18px',
      marginBottom: '22px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '10px',
      marginBottom: '4px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      width: '34px',
      height: '34px',
      background: 'linear-gradient(135deg, #4f46e5, #3730a3)',
      color: 'white',
      borderRadius: '8px',
      display: 'grid',
      placeItems: 'center',
      fontWeight: 'bold',
      fontSize: '16px'
    }
  }, "B"), /*#__PURE__*/React.createElement("h1", {
    style: {
      fontSize: '22px',
      fontWeight: 800,
      margin: 0,
      letterSpacing: '-0.5px'
    }
  }, "BEAUTY ITALY FACTORY S.r.l.")), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569',
      fontWeight: 500
    }
  }, "Cosmetics & Skincare Manufacturing Plant"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Via dell'Industria 88, 20121 Milano, Italy \xB7 VAT: IT09841120159"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#047857',
      fontWeight: 700,
      marginTop: '4px',
      display: 'flex',
      alignItems: 'center',
      gap: '4px'
    }
  }, /*#__PURE__*/React.createElement("span", null, "\u2713 ISO 22716 Cosmetics GMP Certified"), /*#__PURE__*/React.createElement("span", null, "\xB7 Regulated Manufacturing Order"))), /*#__PURE__*/React.createElement("div", {
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "invoice-stamp"
  }, "PURCHASE INVOICE / PO"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '16px',
      fontWeight: 800,
      margin: '8px 0 4px',
      color: '#0f172a'
    }
  }, viewInvoice.invoice_number), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, "Date: ", /*#__PURE__*/React.createElement("strong", null, viewInvoice.invoice_date)), viewInvoice.due_date && /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, "Due Date: ", /*#__PURE__*/React.createElement("strong", null, viewInvoice.due_date)), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '6px'
    }
  }, /*#__PURE__*/React.createElement(Status, {
    type: viewInvoice.status === 'Received' ? 'approved' : 'info'
  }, viewInvoice.status)))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '20px',
      background: '#f8fafc',
      padding: '16px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0',
      marginBottom: '22px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      letterSpacing: '0.8px',
      textTransform: 'uppercase'
    }
  }, "ISSUED TO (SUPPLIER):"), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '15px',
      fontWeight: 700,
      margin: '6px 0 4px',
      color: '#0f172a'
    }
  }, viewInvoice.supplier_name), (() => {
    const sup = suppliers.find(s => s.id === viewInvoice.supplier_id || s.name === viewInvoice.supplier_name);
    return sup ? /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '11px',
        color: '#475569',
        lineHeight: '1.5'
      }
    }, sup.contact_person && /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Attn:"), " ", sup.contact_person), sup.phone && /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Phone:"), " ", sup.phone), sup.email && /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Email:"), " ", sup.email), sup.address && /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Address:"), " ", sup.address), sup.tax_number && /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "VAT/Tax:"), " ", sup.tax_number)) : null;
  })()), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      letterSpacing: '0.8px',
      textTransform: 'uppercase'
    }
  }, "SHIP TO & RECEIVING DOCK:"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '14px',
      fontWeight: 700,
      margin: '6px 0 4px',
      color: '#0f172a'
    }
  }, "Beauty Italy Factory \xB7 Receiving Dock WH-Q"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569',
      lineHeight: '1.5'
    }
  }, "Quarantine & Incoming Material Inspection Hall", /*#__PURE__*/React.createElement("br", null), "Via dell'Industria 88, 20121 Milano, Italy", /*#__PURE__*/React.createElement("br", null), /*#__PURE__*/React.createElement("strong", null, "Dock Master:"), " Giulia Romano (Warehouse Lead)"))), /*#__PURE__*/React.createElement("table", {
    className: "report-table",
    style: {
      width: '100%',
      borderCollapse: 'collapse',
      marginBottom: '22px'
    }
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", {
    style: {
      background: '#0f172a',
      color: 'white'
    }
  }, /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'left',
      fontSize: '11px'
    }
  }, "#"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'left',
      fontSize: '11px'
    }
  }, "Item Code"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'left',
      fontSize: '11px'
    }
  }, "Material / Packaging Description"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, "Quantity"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, "Unit"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, "Unit Price (\u20AC)"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, "Total Price (\u20AC)"))), /*#__PURE__*/React.createElement("tbody", null, (viewInvoice.items || []).map((line, idx) => /*#__PURE__*/React.createElement("tr", {
    key: line.id || idx,
    style: {
      borderBottom: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      fontSize: '11px'
    }
  }, idx + 1), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("code", null, line.item_code)), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("strong", null, line.item_name)), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, parseFloat(line.quantity).toLocaleString()), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, line.unit), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px'
    }
  }, "\u20AC", parseFloat(line.unit_price).toFixed(2)), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '9px 12px',
      textAlign: 'right',
      fontSize: '11px',
      fontWeight: 'bold'
    }
  }, "\u20AC", parseFloat(line.total_price).toFixed(2)))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'flex-end',
      marginBottom: '24px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "invoice-calc-box"
  }, /*#__PURE__*/React.createElement("div", {
    className: "invoice-calc-row"
  }, /*#__PURE__*/React.createElement("span", null, "Subtotal:"), /*#__PURE__*/React.createElement("strong", null, "\u20AC", parseFloat(viewInvoice.subtotal).toFixed(2))), /*#__PURE__*/React.createElement("div", {
    className: "invoice-calc-row"
  }, /*#__PURE__*/React.createElement("span", null, "VAT / Tax (", parseFloat(viewInvoice.tax_percent || 14).toFixed(0), "%):"), /*#__PURE__*/React.createElement("span", null, "\u20AC", parseFloat(viewInvoice.tax_amount).toFixed(2))), /*#__PURE__*/React.createElement("div", {
    className: "invoice-calc-row total"
  }, /*#__PURE__*/React.createElement("span", null, "Grand Total:"), /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#4f46e5'
    }
  }, "\u20AC", parseFloat(viewInvoice.total_amount).toFixed(2))))), viewInvoice.notes && /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569',
      background: '#f8fafc',
      padding: '10px 14px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0',
      marginBottom: '22px'
    }
  }, /*#__PURE__*/React.createElement("strong", null, "Terms & Notes:"), " ", viewInvoice.notes), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '30px',
      borderTop: '1px dashed #cbd5e1',
      paddingTop: '18px',
      fontSize: '10px',
      color: '#64748b'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, "PROCUREMENT AUTHORIZATION:"), /*#__PURE__*/React.createElement("br", null), "Marco Conti (Factory Operations Director)", /*#__PURE__*/React.createElement("br", null), "Electronic Approval: ", /*#__PURE__*/React.createElement("em", null, "VALIDATED ERP PO")), /*#__PURE__*/React.createElement("div", {
    style: {
      textAlign: 'right'
    }
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, "INCOMING QUALITY CONTROL (ISO 22716):"), /*#__PURE__*/React.createElement("br", null), "Elena Rossi (QA Manager)", /*#__PURE__*/React.createElement("br", null), "Disposition: ", /*#__PURE__*/React.createElement("em", null, "Controlled Material Receiving Required"))))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer",
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      flexWrap: 'wrap',
      gap: '10px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px',
      alignItems: 'center'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setViewInvoice(null)
  }, "Close"), viewInvoice.status !== 'Received' ? /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "box",
    onClick: () => handleReceiveInvoice(viewInvoice.id),
    disabled: receivingInvoice
  }, receivingInvoice ? 'Receiving into Warehouse...' : '📥 Receive into Warehouse (استلام في المخزن)') : /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "box",
    onClick: () => {
      setViewInvoice(null);
      if (navigate) navigate('inventory');
    }
  }, "\uD83D\uDCE6 View Lots in Warehouse")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => window.downloadReportPdf('factory-invoice-sheet', `Invoice-${viewInvoice.invoice_number}.pdf`, true)
  }, "\uD83D\uDDA8\uFE0F Clean Print Invoice"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "file",
    onClick: () => window.downloadReportPdf('factory-invoice-sheet', `Invoice-${viewInvoice.invoice_number}.pdf`)
  }, "\uD83D\uDCE5 Download Invoice PDF"))))), invoiceModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setInvoiceModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '720px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Create New Purchase Invoice / Order"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "\u0625\u0635\u062F\u0627\u0631 \u0623\u0645\u0631 \u0634\u0631\u0627\u0621 / \u0641\u0627\u062A\u0648\u0631\u0629 \u062A\u0648\u0631\u064A\u062F \u062C\u062F\u064A\u062F\u0629 \u0644\u0644\u0645\u0648\u0631\u062F")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setInvoiceModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("form", {
    onSubmit: submitInvoice
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      maxHeight: '68vh',
      overflowY: 'auto'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Select Supplier (\u0627\u0644\u0645\u0648\u0631\u062F) *"), /*#__PURE__*/React.createElement("select", {
    value: invoiceForm.supplier_id,
    onChange: e => setInvoiceForm({
      ...invoiceForm,
      supplier_id: e.target.value
    }),
    required: true
  }, suppliers.map(sup => /*#__PURE__*/React.createElement("option", {
    key: sup.id,
    value: sup.id
  }, sup.name, " (", sup.code, ")")))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Invoice / PO Number (\u0631\u0642\u0645 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629 \u0623\u0648 \u0627\u0644\u0625\u0630\u0646)"), /*#__PURE__*/React.createElement("input", {
    placeholder: "e.g. INV-2026-0099 (Leave blank for auto)",
    value: invoiceForm.invoice_number,
    onChange: e => setInvoiceForm({
      ...invoiceForm,
      invoice_number: e.target.value
    })
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Invoice Date (\u062A\u0627\u0631\u064A\u062E \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629) *"), /*#__PURE__*/React.createElement("input", {
    type: "date",
    value: invoiceForm.invoice_date,
    onChange: e => setInvoiceForm({
      ...invoiceForm,
      invoice_date: e.target.value
    }),
    required: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Payment Due Date (\u062A\u0627\u0631\u064A\u062E \u0627\u0644\u0627\u0633\u062A\u062D\u0642\u0627\u0642)"), /*#__PURE__*/React.createElement("input", {
    type: "date",
    value: invoiceForm.due_date,
    onChange: e => setInvoiceForm({
      ...invoiceForm,
      due_date: e.target.value
    })
  }))), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '10px'
    }
  }, /*#__PURE__*/React.createElement("label", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#0f172a',
      textTransform: 'uppercase',
      letterSpacing: '0.5px'
    }
  }, "Line Items \xB7 Materials & Quantities (\u0627\u0644\u0623\u0635\u0646\u0627\u0641 \u0627\u0644\u0645\u0637\u0644\u0648\u0628\u0629) *"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "btn btn-secondary",
    style: {
      height: '26px',
      padding: '0 10px',
      fontSize: '10px'
    },
    onClick: handleAddInvoiceLine
  }, "+ Add Item Row")), invoiceForm.items.map((line, idx) => {
    const rowLineTotal = (parseFloat(line.quantity || 0) * parseFloat(line.unit_price || 0)).toFixed(2);
    return /*#__PURE__*/React.createElement("div", {
      key: idx,
      className: "repeater-row"
    }, /*#__PURE__*/React.createElement("div", {
      className: "repeater-num"
    }, "#", idx + 1), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("select", {
      value: line.item_id,
      onChange: e => handleInvoiceItemChange(idx, 'item_id', e.target.value),
      required: true,
      style: {
        width: '100%',
        fontSize: '11px',
        height: '36px'
      }
    }, itemsList.map(it => /*#__PURE__*/React.createElement("option", {
      key: it.id,
      value: it.id
    }, it.code, " \u2014 ", it.name, " [", it.type, "]")))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("input", {
      type: "number",
      step: "0.01",
      min: "0.01",
      placeholder: "Quantity",
      value: line.quantity,
      onChange: e => handleInvoiceItemChange(idx, 'quantity', e.target.value),
      required: true,
      style: {
        width: '100%',
        fontSize: '12px',
        fontWeight: 700
      }
    })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("input", {
      type: "number",
      step: "0.01",
      min: "0",
      placeholder: "Unit Price (\u20AC)",
      value: line.unit_price,
      onChange: e => handleInvoiceItemChange(idx, 'unit_price', e.target.value),
      required: true,
      style: {
        width: '100%',
        fontSize: '12px'
      }
    })), /*#__PURE__*/React.createElement("div", {
      className: "repeater-total"
    }, "\u20AC", rowLineTotal), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("button", {
      type: "button",
      className: "btn-remove-row",
      onClick: () => handleRemoveInvoiceLine(idx),
      disabled: invoiceForm.items.length <= 1,
      title: "Remove this line"
    }, "\u2715")));
  })), (() => {
    const {
      subtotal,
      tax,
      total
    } = calculateInvoiceTotals();
    return /*#__PURE__*/React.createElement("div", {
      style: {
        background: '#f8fafc',
        border: '1px solid #e2e8f0',
        borderRadius: '8px',
        padding: '12px 16px',
        marginTop: '14px',
        fontSize: '12px'
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        display: 'flex',
        justifyContent: 'space-between',
        marginBottom: '4px'
      }
    }, /*#__PURE__*/React.createElement("span", null, "Subtotal:"), /*#__PURE__*/React.createElement("strong", null, "\u20AC", subtotal.toFixed(2))), /*#__PURE__*/React.createElement("div", {
      style: {
        display: 'flex',
        justifyContent: 'space-between',
        marginBottom: '4px',
        color: '#64748b'
      }
    }, /*#__PURE__*/React.createElement("span", null, "Tax (14% VAT):"), /*#__PURE__*/React.createElement("span", null, "\u20AC", tax.toFixed(2))), /*#__PURE__*/React.createElement("div", {
      style: {
        display: 'flex',
        justifyContent: 'space-between',
        fontSize: '14px',
        borderTop: '1px solid #cbd5e1',
        paddingTop: '6px',
        marginTop: '6px'
      }
    }, /*#__PURE__*/React.createElement("strong", {
      style: {
        color: '#0f172a'
      }
    }, "Estimated Total:"), /*#__PURE__*/React.createElement("strong", {
      style: {
        color: '#4f46e5'
      }
    }, "\u20AC", total.toFixed(2))));
  })(), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      marginTop: '14px'
    }
  }, /*#__PURE__*/React.createElement("label", null, "Notes / Delivery Terms (\u0645\u0644\u0627\u062D\u0638\u0627\u062A \u0623\u0645\u0631 \u0627\u0644\u0634\u0631\u0627\u0621)"), /*#__PURE__*/React.createElement("input", {
    placeholder: "e.g. Standard delivery within 5 business days to Milano dock.",
    value: invoiceForm.notes,
    onChange: e => setInvoiceForm({
      ...invoiceForm,
      notes: e.target.value
    })
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setInvoiceModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit"
  }, "Generate Official Invoice"))))), supplierModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setSupplierModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '600px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, editingSupplier ? `Edit Supplier: ${editingSupplier.name}` : 'Register New Supplier'), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, editingSupplier ? 'تعديل بيانات المورد والخامات التي يوردها' : 'إضافة مورد جديد وتحديد ما يورده للمصنع')), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setSupplierModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("form", {
    onSubmit: submitSupplier
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Supplier Name (\u0627\u0633\u0645 \u0627\u0644\u0645\u0648\u0631\u062F / \u0627\u0644\u0634\u0631\u0643\u0629) *"), /*#__PURE__*/React.createElement("input", {
    value: supplierForm.name,
    onChange: e => setSupplierForm({
      ...supplierForm,
      name: e.target.value
    }),
    placeholder: "e.g. BASF, Lonza, Vetro Packaging",
    required: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Supplier Code (\u0643\u0648\u062F \u0627\u0644\u0645\u0648\u0631\u062F)"), /*#__PURE__*/React.createElement("input", {
    value: supplierForm.code,
    onChange: e => setSupplierForm({
      ...supplierForm,
      code: e.target.value
    }),
    placeholder: "e.g. SUP-BASF"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "What Materials Do They Supply? (\u0628\u064A\u0648\u0631\u062F\u0644\u064A \u0627\u064A\u0647 \u0628\u0627\u0644\u0638\u0628\u0637\u061F) *"), /*#__PURE__*/React.createElement("textarea", {
    rows: "3",
    value: supplierForm.materials_supplied,
    onChange: e => setSupplierForm({
      ...supplierForm,
      materials_supplied: e.target.value
    }),
    placeholder: "\u0645\u062B\u0627\u0644: \u0639\u0644\u0628 \u0643\u0631\u062A\u0648\u0646 \u062E\u0627\u0631\u062C\u064A\u0629 30 \u0648 50 \u0645\u0644\u060C \u0645\u0644\u0635\u0642\u0627\u062A \u0641\u064A\u0646\u064A\u0644 \u0631\u0648\u0644\u0627\u062A\u060C \u0623\u0648 \u0645\u0648\u0627\u062F \u062E\u0627\u0645 \u0643\u064A\u0645\u064A\u0627\u0626\u064A\u0629 \u0648\u0632\u064A\u0648\u062A \u0637\u0628\u064A\u0639\u064A\u0629",
    required: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Contact Person (\u0627\u0644\u0634\u062E\u0635 \u0627\u0644\u0645\u0633\u0624\u0648\u0644)"), /*#__PURE__*/React.createElement("input", {
    value: supplierForm.contact_person,
    onChange: e => setSupplierForm({
      ...supplierForm,
      contact_person: e.target.value
    }),
    placeholder: "e.g. Marco Rossi"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Phone Number (\u0627\u0644\u0647\u0627\u062A\u0641)"), /*#__PURE__*/React.createElement("input", {
    value: supplierForm.phone,
    onChange: e => setSupplierForm({
      ...supplierForm,
      phone: e.target.value
    }),
    placeholder: "e.g. +39 02 4810 4110"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "form-grid-2"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Email Address (\u0627\u0644\u0628\u0631\u064A\u062F \u0627\u0644\u0625\u0644\u0643\u062A\u0631\u0648\u0646\u064A)"), /*#__PURE__*/React.createElement("input", {
    type: "email",
    value: supplierForm.email,
    onChange: e => setSupplierForm({
      ...supplierForm,
      email: e.target.value
    }),
    placeholder: "orders@supplier.com"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Payment Terms (\u0634\u0631\u0648\u0637 \u0627\u0644\u062F\u0641\u0639)"), /*#__PURE__*/React.createElement("select", {
    value: supplierForm.payment_terms,
    onChange: e => setSupplierForm({
      ...supplierForm,
      payment_terms: e.target.value
    })
  }, /*#__PURE__*/React.createElement("option", {
    value: "Net 30 Days"
  }, "Net 30 Days (\u0622\u062C\u0644 30 \u064A\u0648\u0645)"), /*#__PURE__*/React.createElement("option", {
    value: "Net 60 Days"
  }, "Net 60 Days (\u0622\u062C\u0644 60 \u064A\u0648\u0645)"), /*#__PURE__*/React.createElement("option", {
    value: "Cash on Delivery"
  }, "Cash on Delivery (\u062F\u0641\u0639 \u0639\u0646\u062F \u0627\u0644\u0627\u0633\u062A\u0644\u0627\u0645)"), /*#__PURE__*/React.createElement("option", {
    value: "100% Advance"
  }, "100% Advance (\u0645\u0642\u062F\u0645\u0627\u064B \u0628\u0627\u0644\u0643\u0627\u0645\u0644)")))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Full Address / Plant Location (\u0627\u0644\u0639\u0646\u0648\u0627\u0646)"), /*#__PURE__*/React.createElement("input", {
    value: supplierForm.address,
    onChange: e => setSupplierForm({
      ...supplierForm,
      address: e.target.value
    }),
    placeholder: "e.g. Via Marconato 8, Milano, Italy"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setSupplierModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit"
  }, editingSupplier ? 'Save Changes' : 'Register Supplier'))))), editPriceModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setEditPriceModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '420px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Update Unit Price / Cost"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "\u062A\u0639\u062F\u064A\u0644 \u0633\u0639\u0631 \u0634\u0631\u0627\u0621 \u0627\u0644\u0648\u062D\u062F\u0629 \u0644\u0640 ", editPriceModal.code)), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setEditPriceModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("form", {
    onSubmit: submitUpdatePrice
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '12px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0',
      marginBottom: '14px',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: '#0f172a'
    }
  }, editPriceModal.name), /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#64748b',
      marginTop: '3px'
    }
  }, "Classification: ", /*#__PURE__*/React.createElement("strong", null, editPriceModal.type), " \xB7 Unit: ", /*#__PURE__*/React.createElement("strong", null, editPriceModal.unit))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "New Cost / Unit (\u20AC / ", editPriceModal.unit, ") *"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.01",
    min: "0",
    value: newPriceValue,
    onChange: e => setNewPriceValue(e.target.value),
    required: true,
    style: {
      fontSize: '16px',
      fontWeight: 800,
      color: '#0f172a'
    }
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setEditPriceModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit"
  }, "Save New Price"))))), deleteSupplierModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setDeleteSupplierModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '440px',
      borderTop: '4px solid #ef4444'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", {
    style: {
      color: '#be123c'
    }
  }, "Delete Supplier"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setDeleteSupplierModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '12px',
      color: '#334155'
    }
  }, "Are you sure you want to permanently delete supplier ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, deleteSupplierModal.name), "?")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setDeleteSupplierModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-danger",
    onClick: submitDeleteSupplier
  }, "Delete Supplier")))), deleteInvoiceModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setDeleteInvoiceModal(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '440px',
      borderTop: '4px solid #ef4444'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", {
    style: {
      color: '#be123c'
    }
  }, "Delete Invoice"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setDeleteInvoiceModal(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '12px',
      color: '#334155'
    }
  }, "Are you sure you want to delete invoice ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a'
    }
  }, deleteInvoiceModal.invoice_number), "?")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setDeleteInvoiceModal(null)
  }, "Cancel"), /*#__PURE__*/React.createElement("button", {
    className: "btn btn-danger",
    onClick: submitDeleteInvoice
  }, "Delete Invoice")))));
}

// Module 3: Formulation Studio & BOM Master Recipe Editor

/* -------------------------------------------------------------
   PRINTABLE GMP MASTER FORMULATION SHEET MODAL
-------------------------------------------------------------- */
function MasterFormulaPrintModal({
  form,
  scaledSize,
  onClose
}) {
  if (!form) return null;
  return /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: onClose
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '820px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "Official GMP Master Formulation Specification (ISO 22716)"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: onClose
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    id: "print-area"
  }, /*#__PURE__*/React.createElement("div", {
    id: "master-formula-report-sheet",
    className: "report-paper",
    style: {
      border: '2px solid #0f172a',
      padding: '24px',
      background: 'white',
      fontFamily: 'serif'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      borderBottom: '2px solid #0f172a',
      paddingBottom: '12px',
      marginBottom: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h1", {
    style: {
      fontSize: '18px',
      fontWeight: 'bold'
    }
  }, "BEAUTY ITALY FACTORY S.P.A. \xB7 MILANO"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, "Standard Operating Procedure: GMP-SOP-FORM-042 \xB7 Controlled Copy"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#059669',
      fontWeight: 'bold',
      marginTop: '4px'
    }
  }, "ISO 22716 & EU Cosmetics Regulation (EC) 1223/2009 Certified")), /*#__PURE__*/React.createElement(QRCodeImage, {
    text: `FORMULA:${form.code}|V:${form.version}|BATCH:${scaledSize}KG`,
    size: 75,
    showLabel: true,
    labelText: form.code
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(4,1fr)',
      gap: '10px',
      fontSize: '10px',
      background: '#f8fafc',
      padding: '10px',
      border: '1px solid #cbd5e1',
      marginBottom: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Formula Code:"), " ", form.code), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Product:"), " ", form.productName), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Active Version:"), " ", form.version, " (", form.status, ")"), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Batch Target:"), " ", scaledSize, " kg"), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Author:"), " ", form.author), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Effective:"), " ", form.effectiveDate), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Target pH:"), " ", form.phSpec), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Viscosity:"), " ", form.viscositySpec)), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      marginBottom: '8px',
      textTransform: 'uppercase'
    }
  }, "Formula Composition Checklist (", scaledSize, " kg scaled)"), /*#__PURE__*/React.createElement("table", {
    style: {
      width: '100%',
      borderCollapse: 'collapse',
      fontSize: '10px',
      marginBottom: '16px'
    },
    border: "1"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", {
    style: {
      background: '#f1f5f9'
    }
  }, /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px'
    }
  }, "Phase"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px'
    }
  }, "Code"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px'
    }
  }, "INCI Name"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px'
    }
  }, "Technical Name"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px',
      textAlign: 'right'
    }
  }, "% w/w"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px',
      textAlign: 'right'
    }
  }, "Scale Qty (kg)"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px'
    }
  }, "Assigned Lot"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '6px'
    }
  }, "Weighed / Sign"))), /*#__PURE__*/React.createElement("tbody", null, form.lines.map((l, i) => /*#__PURE__*/React.createElement("tr", {
    key: i
  }, /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px',
      textAlign: 'center',
      fontWeight: 'bold'
    }
  }, l.phase), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px'
    }
  }, /*#__PURE__*/React.createElement("code", null, l.item_code)), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px'
    }
  }, /*#__PURE__*/React.createElement("strong", null, l.inci)), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px'
    }
  }, l.tech), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px',
      textAlign: 'right'
    }
  }, parseFloat(l.percentage).toFixed(3), "%"), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px',
      textAlign: 'right',
      fontWeight: 'bold'
    }
  }, (l.percentage / 100 * scaledSize).toFixed(2), " kg"), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px',
      fontSize: '9px'
    }
  }, l.stock.lot_number), /*#__PURE__*/React.createElement("td", {
    style: {
      padding: '6px',
      width: '80px',
      textAlign: 'center'
    }
  }, "[ \xA0 \xA0 \xA0 ]"))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(3, 1fr)',
      gap: '12px',
      borderTop: '1px solid #cbd5e1',
      paddingTop: '12px',
      fontSize: '9px'
    }
  }, form.approvals.map((app, i) => /*#__PURE__*/React.createElement("div", {
    key: i,
    style: {
      border: '1px solid #e2e8f0',
      padding: '8px',
      borderRadius: '4px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, app.role, ":"), " ", app.name), /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#047857',
      marginTop: '2px'
    }
  }, "\u2713 21 CFR Part 11 Electronically Signed"), /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#64748b'
    }
  }, "Date: ", app.signedAt)))))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: onClose
  }, "Close"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => window.cleanPrint('master-formula-report-sheet', `Master-Formula-${form.code}.pdf`)
  }, "\uD83D\uDDA8\uFE0F Clean Print (\u0637\u0628\u0627\u0639\u0629)"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "file",
    onClick: () => window.downloadReportPdf('master-formula-report-sheet', `Master-Formula-${form.code}.pdf`)
  }, "\uD83D\uDCE5 Download Official PDF (\u062A\u062D\u0645\u064A\u0644 \u062A\u0642\u0631\u064A\u0631 PDF)"))));
}

/* -------------------------------------------------------------
   FORMULATION STUDIO MAIN COMPONENT
-------------------------------------------------------------- */
function Formulation({
  activeCode,
  onLaunchBatch,
  notify,
  onOpenLot
}) {
  const [form, setForm] = useState(null);
  const [currentCode, setCurrentCode] = useState(activeCode || 'FRM-SC-0042');
  const [activeSubtab, setActiveSubtab] = useState('composition');
  const [scaledBatchSize, setScaledBatchSize] = useState(1000.00);
  const [tableSearch, setTableSearch] = useState('');
  const [phaseFilter, setPhaseFilter] = useState('ALL');
  const [printModal, setPrintModal] = useState(false);
  const [launchModal, setLaunchModal] = useState(false);
  const [newRevisionModal, setNewRevisionModal] = useState(false);
  const [launchLine, setLaunchLine] = useState('L01');

  // Master Items List & Modals
  const [availableItems, setAvailableItems] = useState([]);
  const [newFormulaModal, setNewFormulaModal] = useState(false);
  const [addIngModal, setAddIngModal] = useState(false);

  // New Formulation Builder State
  const [nfCode, setNfCode] = useState('FRM-SK-00' + Math.floor(Math.random() * 899 + 100));
  const [nfName, setNfName] = useState('Hydra-Luxe Botanical Face Cream 50ml');
  const [nfCategory, setNfCategory] = useState('Skincare');
  const [nfBatchSize, setNfBatchSize] = useState(1000.00);
  const [nfAuthor, setNfAuthor] = useState('Marco Conti (Admin)');
  const [nfPh, setNfPh] = useState('5.50 - 6.50');
  const [nfViscosity, setNfViscosity] = useState('18,000 - 24,000 cP');
  const [nfDensity, setNfDensity] = useState('0.98 - 1.02 g/ml');
  const defaultLines = [{
    phase: 'A',
    item_name: 'Purified Water EP/USP',
    item_code: 'RM-00001',
    inci_name: 'Aqua',
    function: 'Solvent',
    percentage: 67.5,
    cost_per_unit: 0.15
  }, {
    phase: 'A',
    item_name: 'Vegetable Glycerin 99.5%',
    item_code: 'RM-00002',
    inci_name: 'Glycerin',
    function: 'Humectant',
    percentage: 5.0,
    cost_per_unit: 2.80
  }, {
    phase: 'A',
    item_name: 'Niacinamide USP (Vitamin B3)',
    item_code: 'RM-00003',
    inci_name: 'Niacinamide',
    function: 'Active',
    percentage: 4.0,
    cost_per_unit: 14.50
  }, {
    phase: 'A',
    item_name: 'Xanthan Gum Transparent',
    item_code: 'RM-00004',
    inci_name: 'Xanthan Gum',
    function: 'Thickener',
    percentage: 0.5,
    cost_per_unit: 12.00
  }, {
    phase: 'B',
    item_name: 'Cetearyl Alcohol (Lanette O)',
    item_code: 'RM-00005',
    inci_name: 'Cetearyl Alcohol',
    function: 'Emulsifier',
    percentage: 6.0,
    cost_per_unit: 4.20
  }, {
    phase: 'B',
    item_name: 'Caprylic/Capric Triglyceride (MCT)',
    item_code: 'RM-00006',
    inci_name: 'Caprylic/Capric Triglyceride',
    function: 'Emollient',
    percentage: 8.0,
    cost_per_unit: 6.50
  }, {
    phase: 'B',
    item_name: 'Organic Shea Butter Refined',
    item_code: 'RM-00007',
    inci_name: 'Butyrospermum Parkii Butter',
    function: 'Emollient',
    percentage: 5.0,
    cost_per_unit: 9.80
  }, {
    phase: 'C',
    item_name: 'Retinol 10% Encapsulated',
    item_code: 'RM-00008',
    inci_name: 'Retinol',
    function: 'Active',
    percentage: 2.0,
    cost_per_unit: 120.00
  }, {
    phase: 'C',
    item_name: 'Euxyl PE 9010 Preservative',
    item_code: 'RM-00009',
    inci_name: 'Phenoxyethanol',
    function: 'Preservative',
    percentage: 1.0,
    cost_per_unit: 16.50
  }, {
    phase: 'C',
    item_name: 'Signature Fragrance Bloom',
    item_code: 'RM-00010',
    inci_name: 'Parfum',
    function: 'Fragrance',
    percentage: 1.0,
    cost_per_unit: 45.00
  }];
  const [nfLines, setNfLines] = useState(defaultLines);

  // Single Ingredient Add State
  const [singlePhase, setSinglePhase] = useState('A');
  const [singleItemId, setSingleItemId] = useState('');
  const [singleItemName, setSingleItemName] = useState('');
  const [singleItemCode, setSingleItemCode] = useState('');
  const [singlePct, setSinglePct] = useState('2.0');
  const [singleFunction, setSingleFunction] = useState('Active');
  const [singleCost, setSingleCost] = useState('10.0');
  useEffect(() => {
    fetch('/api/v1/items').then(r => r.json()).then(data => setAvailableItems(data || [])).catch(e => console.error(e));
  }, []);
  useEffect(() => {
    if (activeCode && activeCode !== currentCode) {
      setCurrentCode(activeCode);
    }
  }, [activeCode]);
  useEffect(() => {
    fetch(`/api/v1/formulations/${currentCode}`).then(res => res.json()).then(data => {
      setForm(data);
      setScaledBatchSize(data.targetBatchSize || 1000.00);
    }).catch(err => console.error(err));
  }, [currentCode]);
  if (!form) return /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '40px',
      textAlign: 'center',
      color: '#64748b'
    }
  }, "Connecting to MySQL Formulation Repository...");

  // Scale multiplier
  const scaleMultiplier = scaledBatchSize / (form.targetBatchSize || 1000.00);

  // Filter lines
  const filteredLines = form.lines.filter(l => {
    const matchesPhase = phaseFilter === 'ALL' || l.phase === phaseFilter;
    const q = tableSearch.toLowerCase();
    const matchesSearch = !q || l.inci.toLowerCase().includes(q) || l.tech.toLowerCase().includes(q) || l.item_code.toLowerCase().includes(q) || l.function.toLowerCase().includes(q) || l.cas_number.toLowerCase().includes(q);
    return matchesPhase && matchesSearch;
  });

  // Recalculated total cost for the current scaled batch
  const currentScaledTotalCost = form.lines.reduce((acc, l) => {
    const scaledQty = l.percentage / 100.0 * scaledBatchSize;
    return acc + scaledQty * l.cost_per_unit;
  }, 0);
  const costPerKg = scaledBatchSize > 0 ? (currentScaledTotalCost / scaledBatchSize).toFixed(2) : '0.00';
  const costPerUnit = (costPerKg * 0.05 + 0.65).toFixed(2); // 50ml + jar

  const handleConfirmLaunch = () => {
    fetch(`/api/v1/formulations/${form.code}/create-batch`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        target_size: scaledBatchSize,
        line_code: launchLine
      })
    }).then(res => res.json()).then(data => {
      setLaunchModal(false);
      notify(data.message);
      if (onLaunchBatch) onLaunchBatch(data.batch_number);
    }).catch(err => {
      notify('Error launching batch: ' + err.message);
    });
  };

  // Template Presets
  const loadTemplate = type => {
    if (type === 'cream') {
      setNfName('Hydra-Luxe Botanical Face Cream 50ml');
      setNfCategory('Skincare');
      setNfLines([{
        phase: 'A',
        item_name: 'Purified Water EP/USP',
        item_code: 'RM-00001',
        inci_name: 'Aqua',
        function: 'Solvent',
        percentage: 67.5,
        cost_per_unit: 0.15
      }, {
        phase: 'A',
        item_name: 'Vegetable Glycerin 99.5%',
        item_code: 'RM-00002',
        inci_name: 'Glycerin',
        function: 'Humectant',
        percentage: 5.0,
        cost_per_unit: 2.80
      }, {
        phase: 'A',
        item_name: 'Niacinamide USP (Vitamin B3)',
        item_code: 'RM-00003',
        inci_name: 'Niacinamide',
        function: 'Active',
        percentage: 4.0,
        cost_per_unit: 14.50
      }, {
        phase: 'A',
        item_name: 'Xanthan Gum Transparent',
        item_code: 'RM-00004',
        inci_name: 'Xanthan Gum',
        function: 'Thickener',
        percentage: 0.5,
        cost_per_unit: 12.00
      }, {
        phase: 'B',
        item_name: 'Cetearyl Alcohol (Lanette O)',
        item_code: 'RM-00005',
        inci_name: 'Cetearyl Alcohol',
        function: 'Emulsifier',
        percentage: 6.0,
        cost_per_unit: 4.20
      }, {
        phase: 'B',
        item_name: 'Caprylic/Capric Triglyceride (MCT)',
        item_code: 'RM-00006',
        inci_name: 'Caprylic/Capric Triglyceride',
        function: 'Emollient',
        percentage: 8.0,
        cost_per_unit: 6.50
      }, {
        phase: 'B',
        item_name: 'Organic Shea Butter Refined',
        item_code: 'RM-00007',
        inci_name: 'Butyrospermum Parkii Butter',
        function: 'Emollient',
        percentage: 5.0,
        cost_per_unit: 9.80
      }, {
        phase: 'C',
        item_name: 'Retinol 10% Encapsulated',
        item_code: 'RM-00008',
        inci_name: 'Retinol',
        function: 'Active',
        percentage: 2.0,
        cost_per_unit: 120.00
      }, {
        phase: 'C',
        item_name: 'Euxyl PE 9010 Preservative',
        item_code: 'RM-00009',
        inci_name: 'Phenoxyethanol',
        function: 'Preservative',
        percentage: 1.0,
        cost_per_unit: 16.50
      }, {
        phase: 'C',
        item_name: 'Signature Fragrance Bloom',
        item_code: 'RM-00010',
        inci_name: 'Parfum',
        function: 'Fragrance',
        percentage: 1.0,
        cost_per_unit: 45.00
      }]);
    } else if (type === 'serum') {
      setNfName('Vitamin C 15% & Hyaluronic Radiance Serum 30ml');
      setNfCategory('Skincare');
      setNfLines([{
        phase: 'A',
        item_name: 'Purified Water EP/USP',
        item_code: 'RM-00001',
        inci_name: 'Aqua',
        function: 'Solvent',
        percentage: 68.0,
        cost_per_unit: 0.15
      }, {
        phase: 'A',
        item_name: 'Vegetable Glycerin 99.5%',
        item_code: 'RM-00002',
        inci_name: 'Glycerin',
        function: 'Humectant',
        percentage: 7.0,
        cost_per_unit: 2.80
      }, {
        phase: 'A',
        item_name: 'Sodium Hyaluronate Multi-Molecular',
        item_code: 'RM-00011',
        inci_name: 'Sodium Hyaluronate',
        function: 'Active',
        percentage: 2.0,
        cost_per_unit: 85.00
      }, {
        phase: 'B',
        item_name: 'Ascorbyl Glucoside (Stable Vit C)',
        item_code: 'RM-00012',
        inci_name: 'Ascorbyl Glucoside',
        function: 'Active',
        percentage: 15.0,
        cost_per_unit: 48.00
      }, {
        phase: 'B',
        item_name: 'Ferulic Acid 98%',
        item_code: 'RM-00013',
        inci_name: 'Ferulic Acid',
        function: 'Antioxidant',
        percentage: 0.5,
        cost_per_unit: 95.00
      }, {
        phase: 'C',
        item_name: 'Euxyl PE 9010 Preservative',
        item_code: 'RM-00009',
        inci_name: 'Phenoxyethanol',
        function: 'Preservative',
        percentage: 1.0,
        cost_per_unit: 16.50
      }, {
        phase: 'C',
        item_name: 'Citric Acid / Sodium Citrate Buffer',
        item_code: 'RM-00014',
        inci_name: 'Citric Acid',
        function: 'pH Buffer',
        percentage: 6.5,
        cost_per_unit: 3.50
      }]);
    } else if (type === 'micellar') {
      setNfName('Gentle Purifying Micellar Cleanser 200ml');
      setNfCategory('Cleansers');
      setNfLines([{
        phase: 'A',
        item_name: 'Purified Water EP/USP',
        item_code: 'RM-00001',
        inci_name: 'Aqua',
        function: 'Solvent',
        percentage: 88.0,
        cost_per_unit: 0.15
      }, {
        phase: 'A',
        item_name: 'Hexylene Glycol',
        item_code: 'RM-00015',
        inci_name: 'Hexylene Glycol',
        function: 'Humectant',
        percentage: 3.5,
        cost_per_unit: 4.80
      }, {
        phase: 'A',
        item_name: 'Glycerin 99.5%',
        item_code: 'RM-00002',
        inci_name: 'Glycerin',
        function: 'Humectant',
        percentage: 3.0,
        cost_per_unit: 2.80
      }, {
        phase: 'B',
        item_name: 'Poloxamer 184 (Mild Micellar Surfactant)',
        item_code: 'RM-00016',
        inci_name: 'Poloxamer 184',
        function: 'Surfactant',
        percentage: 3.5,
        cost_per_unit: 14.00
      }, {
        phase: 'C',
        item_name: 'Disodium Cocoamphodiacetate',
        item_code: 'RM-00017',
        inci_name: 'Disodium Cocoamphodiacetate',
        function: 'Surfactant',
        percentage: 1.0,
        cost_per_unit: 7.20
      }, {
        phase: 'C',
        item_name: 'Euxyl PE 9010 Preservative',
        item_code: 'RM-00009',
        inci_name: 'Phenoxyethanol',
        function: 'Preservative',
        percentage: 1.0,
        cost_per_unit: 16.50
      }]);
    } else if (type === 'empty') {
      setNfLines([{
        phase: 'A',
        item_name: '',
        item_code: '',
        inci_name: '',
        function: 'Solvent',
        percentage: 0,
        cost_per_unit: 0
      }]);
    }
  };
  const handleNfLineChange = (index, field, value) => {
    const updated = [...nfLines];
    updated[index] = {
      ...updated[index],
      [field]: value
    };
    setNfLines(updated);
  };
  const handleAddNfLine = () => {
    setNfLines([...nfLines, {
      phase: 'B',
      item_name: '',
      item_code: '',
      inci_name: '',
      function: 'Active',
      percentage: 1.0,
      cost_per_unit: 5.0
    }]);
  };
  const handleRemoveNfLine = index => {
    setNfLines(nfLines.filter((_, i) => i !== index));
  };
  const nfTotalPercentage = nfLines.reduce((acc, l) => acc + (parseFloat(l.percentage) || 0), 0);
  const nfTotalBatchCost = nfLines.reduce((acc, l) => {
    const qty = (parseFloat(l.percentage) || 0) / 100.0 * nfBatchSize;
    return acc + qty * (parseFloat(l.cost_per_unit) || 0);
  }, 0);
  const nfCostPerKg = nfBatchSize > 0 ? (nfTotalBatchCost / nfBatchSize).toFixed(2) : '0.00';
  const nfCostPerUnit = (parseFloat(nfCostPerKg) * 0.05 + 0.65).toFixed(2);
  const handleSaveNewFormula = () => {
    if (!nfName.trim()) {
      notify('Please provide a Product Name');
      return;
    }
    if (nfLines.length === 0) {
      notify('Please add at least one ingredient line');
      return;
    }
    fetch('/api/v1/formulations', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        code: nfCode,
        product_name: nfName,
        category: nfCategory,
        version: 'v1.0',
        target_batch_size: nfBatchSize,
        author_name: nfAuthor,
        ph_spec: nfPh,
        viscosity_spec: nfViscosity,
        density_spec: nfDensity,
        lines: nfLines
      })
    }).then(res => res.json()).then(data => {
      if (data.success) {
        notify(data.message);
        setNewFormulaModal(false);
        setCurrentCode(data.code);
        // Refresh
        fetch(`/api/v1/formulations/${data.code}`).then(res => res.json()).then(d => {
          setForm(d);
          setScaledBatchSize(d.targetBatchSize || 1000.00);
        });
      } else {
        notify('Error: ' + (data.error || 'Failed to create formulation'));
      }
    }).catch(err => notify('Error: ' + err.message));
  };
  const handleSaveSingleIngredient = () => {
    if (!singleItemName.trim()) {
      notify('Please enter an ingredient name');
      return;
    }
    fetch(`/api/v1/formulations/${form.code}/lines`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        phase: singlePhase,
        item_name: singleItemName,
        item_code: singleItemCode,
        percentage: parseFloat(singlePct) || 1.0,
        function: singleFunction,
        cost_per_unit: parseFloat(singleCost) || 5.0
      })
    }).then(res => res.json()).then(data => {
      notify(data.message);
      setAddIngModal(false);
      // Refresh formula
      fetch(`/api/v1/formulations/${form.code}`).then(res => res.json()).then(d => setForm(d));
    }).catch(err => notify('Error adding ingredient: ' + err.message));
  };
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "formula-header-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "formula-top-row"
  }, /*#__PURE__*/React.createElement("div", {
    className: "formula-title-area"
  }, /*#__PURE__*/React.createElement("div", {
    className: "eyebrow"
  }, "R&D \xB7 COSMETIC FORMULATION & LIFE-CYCLE MANAGEMENT"), /*#__PURE__*/React.createElement("div", {
    className: "formula-selector"
  }, /*#__PURE__*/React.createElement("select", {
    className: "formula-dropdown",
    value: currentCode,
    onChange: e => setCurrentCode(e.target.value)
  }, form.allFormulations && form.allFormulations.map(f => /*#__PURE__*/React.createElement("option", {
    key: f.code,
    value: f.code
  }, f.code, " \xB7 ", f.product_name, " (", f.version, ") \u2014 ", f.status))), /*#__PURE__*/React.createElement(Status, {
    type: form.status === 'Approved' ? 'approved' : 'warning'
  }, form.status), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      background: '#e0e7ff',
      color: '#3730a3',
      padding: '3px 8px',
      borderRadius: '4px',
      fontWeight: 600
    }
  }, form.category)), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      marginTop: '4px'
    }
  }, "Author: ", /*#__PURE__*/React.createElement("strong", null, form.author), " \xB7 Effective Date: ", /*#__PURE__*/React.createElement("strong", null, form.effectiveDate), " \xB7 EU Cosmetics Regulation EC 1223/2009 & ISO 22716 Validated")), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "plus",
    onClick: () => setNewFormulaModal(true)
  }, "+ New Product Formulation (\u0625\u0636\u0627\u0641\u0629 \u062A\u0631\u0643\u064A\u0628\u0629 \u062C\u062F\u064A\u062F\u0629)"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => setPrintModal(true)
  }, "Print Master Sheet"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "plus",
    onClick: () => setNewRevisionModal(true)
  }, "New Revision"), /*#__PURE__*/React.createElement(Button, {
    variant: "success",
    icon: "scale",
    onClick: () => setLaunchModal(true)
  }, "\u26A1 Launch Production Batch (eBMR)"))), /*#__PURE__*/React.createElement("div", {
    className: "formula-kpi-bar"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "ACTIVE VERSION"), /*#__PURE__*/React.createElement("strong", null, form.version), /*#__PURE__*/React.createElement("small", null, "21 CFR Part 11 Signed")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "BATCH SCALE WEIGHT"), /*#__PURE__*/React.createElement("strong", null, scaledBatchSize.toLocaleString(), " kg"), /*#__PURE__*/React.createElement("small", null, (scaledBatchSize / 0.05).toLocaleString(), " Units (50ml)")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "FORMULA INTEGRITY"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: Math.abs(form.totalPercentage - 100) < 0.01 ? '#34d399' : '#f87171'
    }
  }, form.totalPercentage.toFixed(3), "%"), /*#__PURE__*/React.createElement("small", null, "GMP 100.000% Balance Check")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "ESTIMATED BATCH COST"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#38bdf8'
    }
  }, "\u20AC", currentScaledTotalCost.toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("small", null, "\u20AC", costPerKg, " / kg raw material")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "EST. UNIT COST"), /*#__PURE__*/React.createElement("strong", null, "\u20AC", costPerUnit, " / jar"), /*#__PURE__*/React.createElement("small", null, "Includes \u20AC0.65 Packaging"))), /*#__PURE__*/React.createElement("div", {
    className: "batch-scaler-wrap"
  }, /*#__PURE__*/React.createElement("span", null, "\u26A1 Interactive Batch Scaler:"), /*#__PURE__*/React.createElement("div", {
    className: "scaler-btn-group"
  }, [100, 250, 500, 1000, 2000, 5000].map(size => /*#__PURE__*/React.createElement("button", {
    key: size,
    className: `scale-chip ${scaledBatchSize === size ? 'active' : ''}`,
    onClick: () => setScaledBatchSize(size)
  }, size >= 1000 ? `${size / 1000}T Bulk` : `${size} kg`))), /*#__PURE__*/React.createElement("div", {
    style: {
      marginLeft: 'auto',
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Custom batch kg:"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    className: "custom-scale-input",
    value: scaledBatchSize,
    onChange: e => setScaledBatchSize(parseFloat(e.target.value) || 0)
  }), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 600
    }
  }, "kg")))), /*#__PURE__*/React.createElement("div", {
    className: "formula-subtabs"
  }, /*#__PURE__*/React.createElement("button", {
    className: `subtab-btn ${activeSubtab === 'composition' ? 'active' : ''}`,
    onClick: () => setActiveSubtab('composition')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes",
    size: 15
  }), " Formula Composition & Warehouse Stock (", form.lines.length, " Ingredients)"), /*#__PURE__*/React.createElement("button", {
    className: `subtab-btn ${activeSubtab === 'sop' ? 'active' : ''}`,
    onClick: () => setActiveSubtab('sop')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 15
  }), " Manufacturing SOP & Reactor Profile (", form.instructions ? form.instructions.length : 0, " Steps)"), /*#__PURE__*/React.createElement("button", {
    className: `subtab-btn ${activeSubtab === 'regulatory' ? 'active' : ''}`,
    onClick: () => setActiveSubtab('regulatory')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "shield",
    size: 15
  }), " EU Regulatory, CAS & Allergens"), /*#__PURE__*/React.createElement("button", {
    className: `subtab-btn ${activeSubtab === 'approvals' ? 'active' : ''}`,
    onClick: () => setActiveSubtab('approvals')
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "check",
    size: 15
  }), " Electronic Signatures & Audit Trail (", form.approvals.length, ")")), activeSubtab === 'composition' && /*#__PURE__*/React.createElement("div", {
    className: "formula-layout"
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "table-toolbar"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${phaseFilter === 'ALL' ? 'active' : ''}`,
    onClick: () => setPhaseFilter('ALL')
  }, "All Phases (", form.lines.length, ")"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${phaseFilter === 'A' ? 'active' : ''}`,
    onClick: () => setPhaseFilter('A')
  }, "Phase A \xB7 Aqueous"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${phaseFilter === 'B' ? 'active' : ''}`,
    onClick: () => setPhaseFilter('B')
  }, "Phase B \xB7 Lipid"), /*#__PURE__*/React.createElement("button", {
    className: `filter-btn ${phaseFilter === 'C' ? 'active' : ''}`,
    onClick: () => setPhaseFilter('C')
  }, "Phase C \xB7 Actives")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "search table-search"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 15
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Filter by INCI, technical name, CAS, function...",
    value: tableSearch,
    onChange: e => setTableSearch(e.target.value)
  })), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "plus",
    onClick: () => setAddIngModal(true)
  }, "+ Add Ingredient"))), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Phase"), /*#__PURE__*/React.createElement("th", null, "INCI Name & CAS"), /*#__PURE__*/React.createElement("th", null, "Technical Trade Name"), /*#__PURE__*/React.createElement("th", null, "Function"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "% w/w"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Scale Qty (", scaledBatchSize, " kg)"), /*#__PURE__*/React.createElement("th", {
    className: "number"
  }, "Cost (\u20AC)"), /*#__PURE__*/React.createElement("th", null, "Live Warehouse Stock"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'right'
    }
  }, "Action"))), /*#__PURE__*/React.createElement("tbody", null, filteredLines.map((l, i) => {
    const scaledQty = l.percentage / 100.0 * scaledBatchSize;
    const rowCost = scaledQty * l.cost_per_unit;
    return /*#__PURE__*/React.createElement("tr", {
      key: i
    }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
      className: `phase-badge phase-${l.phase.toLowerCase()}`
    }, l.phase)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, l.inci), /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '8px',
        color: '#64748b',
        marginTop: '1px'
      }
    }, "CAS: ", l.cas_number)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", null, l.tech), /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '8px',
        color: '#94a3b8'
      }
    }, /*#__PURE__*/React.createElement("code", null, l.item_code))), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
      style: {
        fontSize: '9px',
        background: '#f1f5f9',
        padding: '2px 6px',
        borderRadius: '4px',
        fontWeight: 600
      }
    }, l.function)), /*#__PURE__*/React.createElement("td", {
      className: "number",
      style: {
        fontWeight: 600
      }
    }, parseFloat(l.percentage).toFixed(3), "%"), /*#__PURE__*/React.createElement("td", {
      className: "number"
    }, /*#__PURE__*/React.createElement("strong", {
      style: {
        color: '#0f172a',
        fontSize: '12px'
      }
    }, scaledQty.toFixed(2)), " kg", /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '7px',
        color: '#64748b'
      }
    }, "Temp: ", l.target_temp)), /*#__PURE__*/React.createElement("td", {
      className: "number"
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        fontWeight: 600
      }
    }, "\u20AC", rowCost.toFixed(2)), /*#__PURE__*/React.createElement("small", {
      style: {
        fontSize: '7px',
        color: '#64748b'
      }
    }, "\u20AC", l.cost_per_unit.toFixed(2), "/kg")), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
      className: `stock-indicator stock-${l.stock.status === 'Sufficient' ? 'sufficient' : l.stock.status === 'Low Stock' ? 'low' : 'out'}`
    }, l.stock.status === 'Sufficient' ? '✓ ' : '⚠ ', " ", l.stock.status, " (", l.stock.approved, " kg)"), /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '8px',
        color: '#475569',
        marginTop: '2px'
      }
    }, "Lot: ", /*#__PURE__*/React.createElement("button", {
      className: "lot-link",
      onClick: () => onOpenLot && onOpenLot(l.stock.lot_number)
    }, l.stock.lot_number))), /*#__PURE__*/React.createElement("td", {
      style: {
        textAlign: 'right'
      }
    }, /*#__PURE__*/React.createElement("button", {
      className: "btn btn-secondary",
      style: {
        height: '24px',
        padding: '0 6px',
        fontSize: '8px'
      },
      title: "Inspect lot stock in warehouse",
      onClick: () => onOpenLot && onOpenLot(l.stock.lot_number)
    }, "View Lot")));
  })), /*#__PURE__*/React.createElement("tfoot", null, /*#__PURE__*/React.createElement("tr", {
    style: {
      background: '#f8fafc',
      fontWeight: 700,
      borderTop: '2px solid #cbd5e1'
    }
  }, /*#__PURE__*/React.createElement("td", {
    colSpan: 4,
    style: {
      padding: '12px 14px'
    }
  }, "TOTAL FORMULA BATCH ACCUMULATION (ISO 22716 VERIFIED)"), /*#__PURE__*/React.createElement("td", {
    className: "number",
    style: {
      color: '#047857'
    }
  }, form.totalPercentage.toFixed(3), "%"), /*#__PURE__*/React.createElement("td", {
    className: "number",
    style: {
      fontSize: '13px'
    }
  }, scaledBatchSize.toFixed(2), " kg"), /*#__PURE__*/React.createElement("td", {
    className: "number",
    style: {
      fontSize: '13px',
      color: '#2563eb'
    }
  }, "\u20AC", currentScaledTotalCost.toFixed(2)), /*#__PURE__*/React.createElement("td", {
    colSpan: 2,
    style: {
      fontSize: '9px',
      color: '#047857'
    }
  }, "\u2713 All Raw Material Lots Validated")))))), /*#__PURE__*/React.createElement("aside", {
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '16px'
    }
  }, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      marginBottom: '10px'
    }
  }, "Target QC Physical Specs"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '8px',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      borderBottom: '1px solid #f1f5f9',
      paddingBottom: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, "Target pH @ 25\xB0C:"), /*#__PURE__*/React.createElement("strong", null, form.phSpec)), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      borderBottom: '1px solid #f1f5f9',
      paddingBottom: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, "Viscosity @ 25\xB0C:"), /*#__PURE__*/React.createElement("strong", null, form.viscositySpec)), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      borderBottom: '1px solid #f1f5f9',
      paddingBottom: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, "Density @ 20\xB0C:"), /*#__PURE__*/React.createElement("strong", null, form.densitySpec)), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      paddingBottom: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, "Microbiology:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#047857'
    }
  }, "< 100 CFU/g (ISO 17516)")))), /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '16px'
    }
  }, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      marginBottom: '10px'
    }
  }, "Phase Weight Breakdown"), ['A', 'B', 'C'].map(p => {
    const phaseLines = form.lines.filter(l => l.phase === p);
    const phasePct = phaseLines.reduce((acc, l) => acc + l.percentage, 0);
    const phaseKg = phasePct / 100 * scaledBatchSize;
    return /*#__PURE__*/React.createElement("div", {
      key: p,
      style: {
        marginBottom: '10px'
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        display: 'flex',
        justifyContent: 'space-between',
        fontSize: '10px',
        marginBottom: '3px'
      }
    }, /*#__PURE__*/React.createElement("span", null, "Phase ", p, " (", p === 'A' ? 'Aqueous' : p === 'B' ? 'Lipid' : 'Cool Down', ")"), /*#__PURE__*/React.createElement("strong", null, phaseKg.toFixed(1), " kg (", phasePct.toFixed(1), "%)")), /*#__PURE__*/React.createElement("div", {
      style: {
        height: '6px',
        background: '#f1f5f9',
        borderRadius: '4px',
        overflow: 'hidden'
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        height: '100%',
        width: `${phasePct}%`,
        background: p === 'A' ? '#3b82f6' : p === 'B' ? '#a855f7' : '#f59e0b'
      }
    })));
  })), /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '16px',
      background: '#f0fdf4',
      borderColor: '#bbf7d0'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px',
      alignItems: 'center',
      marginBottom: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "check",
    size: 16
  }), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '11px',
      color: '#166534'
    }
  }, "Inventory Feasibility")), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#15803d',
      lineHeight: '1.4'
    }
  }, "All raw material lots required for ", /*#__PURE__*/React.createElement("strong", null, scaledBatchSize, " kg"), " are present in warehouse. Production batch can be safely dispensed."), /*#__PURE__*/React.createElement(Button, {
    variant: "success",
    icon: "scale",
    style: {
      width: '100%',
      marginTop: '10px'
    },
    onClick: () => setLaunchModal(true)
  }, "Schedule Batch Now")))), activeSubtab === 'sop' && /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '24px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '18px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px'
    }
  }, "Master Manufacturing SOP & Temperature Profile"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "SOP-MFG-042: Step-by-step compounding protocol for ", form.productName)), /*#__PURE__*/React.createElement("div", {
    className: "live-pill"
  }, /*#__PURE__*/React.createElement("span", null), " Vacuum Homogenizer L01 Ready")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '16px'
    }
  }, form.instructions && form.instructions.map(inst => /*#__PURE__*/React.createElement("div", {
    key: inst.step,
    style: {
      border: '1px solid #e2e8f0',
      borderRadius: '8px',
      padding: '16px',
      background: '#fafafa',
      display: 'flex',
      gap: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      width: '36px',
      height: '36px',
      borderRadius: '50%',
      background: '#1e293b',
      color: 'white',
      display: 'grid',
      placeItems: 'center',
      fontWeight: 'bold',
      fontSize: '14px',
      flexShrink: 0
    }
  }, inst.step), /*#__PURE__*/React.createElement("div", {
    style: {
      flex: 1
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '4px'
    }
  }, /*#__PURE__*/React.createElement("h4", {
    style: {
      fontSize: '13px',
      color: '#0f172a'
    }
  }, inst.phase), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 'bold',
      background: '#e0e7ff',
      color: '#3730a3',
      padding: '2px 8px',
      borderRadius: '4px'
    }
  }, "Target Temp: ", inst.temp)), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#334155',
      lineHeight: '1.5'
    }
  }, inst.text)))))), activeSubtab === 'regulatory' && /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '24px'
    }
  }, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px',
      marginBottom: '4px'
    }
  }, "EU Cosmetic Regulation (EC 1223/2009) & Allergen Dossier"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      marginBottom: '16px'
    }
  }, "Product Information File (PIF) Safety Assessment Checklist"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(3, 1fr)',
      gap: '14px',
      marginBottom: '20px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '14px',
      border: '1px solid #cbd5e1',
      borderRadius: '8px',
      background: '#f8fafc'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 'bold',
      color: '#64748b'
    }
  }, "SAFETY ASSESSMENT (CPSR)"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '13px',
      fontWeight: 'bold',
      color: '#047857',
      marginTop: '4px'
    }
  }, "\u2713 Approved Part A & B"), /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '8px',
      color: '#64748b'
    }
  }, "Assessor: Dr. A. Lombardi (Eurotox)")), /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '14px',
      border: '1px solid #cbd5e1',
      borderRadius: '8px',
      background: '#f8fafc'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 'bold',
      color: '#64748b'
    }
  }, "PRESERVATIVE CHALLENGE (ISO 11930)"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '13px',
      fontWeight: 'bold',
      color: '#047857',
      marginTop: '4px'
    }
  }, "\u2713 Passed (Log 4 Reduction)"), /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '8px',
      color: '#64748b'
    }
  }, "Euxyl PE 9010 @ 1.00%")), /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '14px',
      border: '1px solid #cbd5e1',
      borderRadius: '8px',
      background: '#f8fafc'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 'bold',
      color: '#64748b'
    }
  }, "CPNP NOTIFICATION PORTAL"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '13px',
      fontWeight: 'bold',
      color: '#2563eb',
      marginTop: '4px'
    }
  }, "CPNP # 3948210"), /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '8px',
      color: '#64748b'
    }
  }, "Valid in 27 EU Member States"))), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      marginBottom: '8px'
    }
  }, "EU 26 Fragrance Allergens Breakdown"), /*#__PURE__*/React.createElement("table", {
    className: "data-table",
    style: {
      border: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Raw Material"), /*#__PURE__*/React.createElement("th", null, "INCI Name"), /*#__PURE__*/React.createElement("th", null, "Declared Fragrance Allergens"), /*#__PURE__*/React.createElement("th", null, "Concentration in Product"), /*#__PURE__*/React.createElement("th", null, "Labeling Requirement"))), /*#__PURE__*/React.createElement("tbody", null, form.lines.map((l, idx) => /*#__PURE__*/React.createElement("tr", {
    key: idx
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, l.tech)), /*#__PURE__*/React.createElement("td", null, l.inci), /*#__PURE__*/React.createElement("td", null, l.allergens), /*#__PURE__*/React.createElement("td", null, l.allergens !== 'None' ? `${(l.percentage * 0.05).toFixed(3)}%` : '0.00%'), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement(Status, {
    type: l.allergens === 'None' ? 'approved' : 'warning'
  }, l.allergens === 'None' ? 'Not Required' : 'Must Declare on Box'))))))), activeSubtab === 'approvals' && /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '24px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px'
    }
  }, "21 CFR Part 11 Electronic Signature Log"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Tamper-evident audit trail for revision ", form.version)), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      background: '#f1f5f9',
      padding: '4px 8px',
      borderRadius: '4px',
      fontFamily: 'monospace'
    }
  }, "SHA-256: 8a4f9b2c7e108849c90f...")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '14px'
    }
  }, form.approvals.map((app, idx) => /*#__PURE__*/React.createElement("div", {
    key: idx,
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '14px',
      border: '1px solid #e2e8f0',
      padding: '14px',
      borderRadius: '8px',
      background: '#fafafa'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      width: '38px',
      height: '38px',
      borderRadius: '50%',
      background: '#d1fae5',
      color: '#047857',
      display: 'grid',
      placeItems: 'center',
      fontWeight: 'bold'
    }
  }, app.initials), /*#__PURE__*/React.createElement("div", {
    style: {
      flex: 1
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between'
    }
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '12px'
    }
  }, app.name), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b'
    }
  }, app.signedAt)), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#4338ca',
      fontWeight: 600
    }
  }, app.role), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      marginTop: '2px'
    }
  }, "\"I verify under 21 CFR Part 11 that this formulation specification conforms to all quality and safety benchmarks.\"")), /*#__PURE__*/React.createElement(Status, {
    type: "approved"
  }, "Validated"))))), launchModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setLaunchModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '520px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "Launch Production Batch (eBMR)"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setLaunchModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '12px',
      color: '#475569',
      marginBottom: '16px'
    }
  }, "This operation will schedule a new production batch for ", /*#__PURE__*/React.createElement("strong", null, form.productName), " and automatically generate all shopfloor dispensing steps from this approved formula."), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Target Batch Scale Size (kg)"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    value: scaledBatchSize,
    onChange: e => setScaledBatchSize(parseFloat(e.target.value) || 0)
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Assigned Production Line"), /*#__PURE__*/React.createElement("select", {
    value: launchLine,
    onChange: e => setLaunchLine(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "L01"
  }, "Line L01 \xB7 Main Vacuum Homogenizer 1,000L (Creams & Emulsions)"), /*#__PURE__*/React.createElement("option", {
    value: "L02"
  }, "Line L02 \xB7 Hot Melt Kettle 500L (Lip Balms & Sticks)"), /*#__PURE__*/React.createElement("option", {
    value: "L03"
  }, "Line L03 \xB7 High Speed Agitator 500L (Concentrated Serums)"), /*#__PURE__*/React.createElement("option", {
    value: "L04"
  }, "Line L04 \xB7 Continuous Bulk Tank 2,000L (Cleansers & Toners)"))), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#ecfdf5',
      border: '1px solid #a7f3d0',
      padding: '10px 12px',
      borderRadius: '6px',
      fontSize: '11px',
      color: '#065f46'
    }
  }, "\u2713 ", /*#__PURE__*/React.createElement("strong", null, "FEFO Allocation:"), " Approved raw material lots from Warehouse WH-A will be automatically allocated to the weighing steps.")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setLaunchModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "success",
    icon: "scale",
    onClick: handleConfirmLaunch
  }, "Confirm & Generate eBMR")))), printModal && /*#__PURE__*/React.createElement(MasterFormulaPrintModal, {
    form: form,
    scaledSize: scaledBatchSize,
    onClose: () => setPrintModal(false)
  }), newRevisionModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setNewRevisionModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '480px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "Create New Formulation Revision"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setNewRevisionModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Source Formula"), /*#__PURE__*/React.createElement("input", {
    value: `${form.code} (${form.productName})`,
    readOnly: true,
    style: {
      background: '#f8fafc'
    }
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "New Revision Version"), /*#__PURE__*/React.createElement("input", {
    defaultValue: "v2.5",
    placeholder: "e.g. v2.5"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Reason for Revision (Change Control)"), /*#__PURE__*/React.createElement("textarea", {
    placeholder: "e.g. Upgrade active Retinol concentration or replace fragrance supplier for hypoallergenic certification."
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setNewRevisionModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    onClick: () => {
      setNewRevisionModal(false);
      notify('New revision draft initiated in R&D sandbox.');
    }
  }, "Create Revision Draft")))), newFormulaModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setNewFormulaModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '960px',
      maxHeight: '94vh'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px'
    }
  }, "Create New Cosmetic Product Formulation (BOM & Master Recipe)"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b',
      marginTop: '2px'
    }
  }, "Define raw material percentages, phases, unit costs, and quality specs to save in MySQL")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setNewFormulaModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f1f5f9',
      border: '1px solid #cbd5e1',
      borderRadius: '8px',
      padding: '10px 14px',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      flexWrap: 'wrap',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#334155'
    }
  }, "\u26A1 Quick-Load Recipe Templates (\u0646\u0645\u0627\u0630\u062C \u062C\u0627\u0647\u0632\u0629 \u0633\u0631\u064A\u0639\u0629):"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '6px',
      flexWrap: 'wrap'
    }
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => loadTemplate('cream'),
    style: {
      padding: '4px 10px',
      fontSize: '11px',
      fontWeight: 600,
      border: '1px solid #cbd5e1',
      borderRadius: '4px',
      background: 'white',
      cursor: 'pointer'
    }
  }, "\uD83C\uDF3F Face Cream (100%)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => loadTemplate('serum'),
    style: {
      padding: '4px 10px',
      fontSize: '11px',
      fontWeight: 600,
      border: '1px solid #cbd5e1',
      borderRadius: '4px',
      background: 'white',
      cursor: 'pointer'
    }
  }, "\u2728 Vitamin C Serum (100%)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => loadTemplate('micellar'),
    style: {
      padding: '4px 10px',
      fontSize: '11px',
      fontWeight: 600,
      border: '1px solid #cbd5e1',
      borderRadius: '4px',
      background: 'white',
      cursor: 'pointer'
    }
  }, "\uD83D\uDCA7 Micellar Cleanser (100%)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => loadTemplate('empty'),
    style: {
      padding: '4px 8px',
      fontSize: '11px',
      color: '#64748b',
      border: '1px dashed #cbd5e1',
      borderRadius: '4px',
      background: 'transparent',
      cursor: 'pointer'
    }
  }, "Clear"))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '2fr 1fr 1fr 1fr',
      gap: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Product Name (\u0627\u0633\u0645 \u0627\u0644\u0645\u0646\u062A\u062C) *"), /*#__PURE__*/React.createElement("input", {
    value: nfName,
    onChange: e => setNfName(e.target.value),
    placeholder: "e.g. 24K Gold Collagen Cream 50ml"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Formula Code *"), /*#__PURE__*/React.createElement("input", {
    value: nfCode,
    onChange: e => setNfCode(e.target.value),
    placeholder: "e.g. FRM-SK-0099"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Category"), /*#__PURE__*/React.createElement("select", {
    value: nfCategory,
    onChange: e => setNfCategory(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "Skincare"
  }, "Skincare"), /*#__PURE__*/React.createElement("option", {
    value: "Haircare"
  }, "Haircare"), /*#__PURE__*/React.createElement("option", {
    value: "Bodycare"
  }, "Bodycare"), /*#__PURE__*/React.createElement("option", {
    value: "Cleansers"
  }, "Cleansers"), /*#__PURE__*/React.createElement("option", {
    value: "Color Cosmetics"
  }, "Color Cosmetics"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Std Batch Size (kg) *"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    value: nfBatchSize,
    onChange: e => setNfBatchSize(parseFloat(e.target.value) || 1000)
  }))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr 1fr 1fr',
      gap: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Author / Chemist"), /*#__PURE__*/React.createElement("input", {
    value: nfAuthor,
    onChange: e => setNfAuthor(e.target.value)
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "pH Specification"), /*#__PURE__*/React.createElement("input", {
    value: nfPh,
    onChange: e => setNfPh(e.target.value),
    placeholder: "5.50 - 6.50"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Viscosity Specification"), /*#__PURE__*/React.createElement("input", {
    value: nfViscosity,
    onChange: e => setNfViscosity(e.target.value),
    placeholder: "18,000 - 24,000 cP"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field",
    style: {
      margin: 0
    }
  }, /*#__PURE__*/React.createElement("label", null, "Density Specification"), /*#__PURE__*/React.createElement("input", {
    value: nfDensity,
    onChange: e => setNfDensity(e.target.value),
    placeholder: "0.98 - 1.02 g/ml"
  }))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      marginBottom: '8px'
    }
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '12px',
      color: '#1e293b'
    }
  }, "Ingredients Composition (% w/w & Costs) \u2014 ", nfLines.length, " Items:"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "plus",
    onClick: handleAddNfLine,
    style: {
      height: '32px',
      fontSize: '11px'
    }
  }, "+ Add Ingredient Line (\u0625\u0636\u0627\u0641\u0629 \u0645\u0627\u062F\u0629 \u062E\u0627\u0645)")), /*#__PURE__*/React.createElement("div", {
    style: {
      border: '1px solid #e2e8f0',
      borderRadius: '8px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("table", {
    style: {
      width: '100%',
      borderCollapse: 'collapse',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("thead", {
    style: {
      background: '#f8fafc',
      borderBottom: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'left',
      width: '70px'
    }
  }, "Phase"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'left'
    }
  }, "Raw Material Name"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'left',
      width: '110px'
    }
  }, "Function"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'right',
      width: '90px'
    }
  }, "% w/w"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'right',
      width: '90px'
    }
  }, "Scale Qty"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'right',
      width: '90px'
    }
  }, "Cost (\u20AC/kg)"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'right',
      width: '90px'
    }
  }, "Line Cost"), /*#__PURE__*/React.createElement("th", {
    style: {
      padding: '8px 10px',
      textAlign: 'center',
      width: '40px'
    }
  }))), /*#__PURE__*/React.createElement("tbody", null, nfLines.map((line, idx) => {
    const scaleKg = (parseFloat(line.percentage) || 0) / 100.0 * nfBatchSize;
    const lineCost = scaleKg * (parseFloat(line.cost_per_unit) || 0);
    return /*#__PURE__*/React.createElement("tr", {
      key: idx,
      style: {
        borderBottom: '1px solid #f1f5f9'
      }
    }, /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px'
      }
    }, /*#__PURE__*/React.createElement("select", {
      value: line.phase,
      onChange: e => handleNfLineChange(idx, 'phase', e.target.value),
      style: {
        width: '100%',
        height: '30px',
        fontWeight: 'bold',
        borderRadius: '4px',
        border: '1px solid #cbd5e1'
      }
    }, /*#__PURE__*/React.createElement("option", {
      value: "A"
    }, "Phase A"), /*#__PURE__*/React.createElement("option", {
      value: "B"
    }, "Phase B"), /*#__PURE__*/React.createElement("option", {
      value: "C"
    }, "Phase C"))), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px'
      }
    }, /*#__PURE__*/React.createElement("input", {
      value: line.item_name,
      onChange: e => handleNfLineChange(idx, 'item_name', e.target.value),
      placeholder: "Ingredient name (e.g. Purified Water)",
      style: {
        width: '100%',
        height: '30px',
        padding: '0 8px',
        borderRadius: '4px',
        border: '1px solid #cbd5e1',
        fontSize: '11px',
        fontWeight: 600
      }
    })), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px'
      }
    }, /*#__PURE__*/React.createElement("select", {
      value: line.function,
      onChange: e => handleNfLineChange(idx, 'function', e.target.value),
      style: {
        width: '100%',
        height: '30px',
        borderRadius: '4px',
        border: '1px solid #cbd5e1',
        fontSize: '10px'
      }
    }, /*#__PURE__*/React.createElement("option", {
      value: "Solvent"
    }, "Solvent"), /*#__PURE__*/React.createElement("option", {
      value: "Humectant"
    }, "Humectant"), /*#__PURE__*/React.createElement("option", {
      value: "Active"
    }, "Active"), /*#__PURE__*/React.createElement("option", {
      value: "Emulsifier"
    }, "Emulsifier"), /*#__PURE__*/React.createElement("option", {
      value: "Emollient"
    }, "Emollient"), /*#__PURE__*/React.createElement("option", {
      value: "Thickener"
    }, "Thickener"), /*#__PURE__*/React.createElement("option", {
      value: "Preservative"
    }, "Preservative"), /*#__PURE__*/React.createElement("option", {
      value: "Fragrance"
    }, "Fragrance"), /*#__PURE__*/React.createElement("option", {
      value: "pH Buffer"
    }, "pH Buffer"))), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px',
        textAlign: 'right'
      }
    }, /*#__PURE__*/React.createElement("input", {
      type: "number",
      step: "0.01",
      value: line.percentage,
      onChange: e => handleNfLineChange(idx, 'percentage', parseFloat(e.target.value) || 0),
      style: {
        width: '75px',
        height: '30px',
        textAlign: 'right',
        fontWeight: 'bold',
        padding: '0 6px',
        borderRadius: '4px',
        border: '1px solid #cbd5e1'
      }
    }), " %"), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px',
        textAlign: 'right',
        fontWeight: 600,
        color: '#334155'
      }
    }, scaleKg.toFixed(2), " kg"), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px',
        textAlign: 'right'
      }
    }, "\u20AC ", /*#__PURE__*/React.createElement("input", {
      type: "number",
      step: "0.01",
      value: line.cost_per_unit,
      onChange: e => handleNfLineChange(idx, 'cost_per_unit', parseFloat(e.target.value) || 0),
      style: {
        width: '65px',
        height: '30px',
        textAlign: 'right',
        padding: '0 6px',
        borderRadius: '4px',
        border: '1px solid #cbd5e1'
      }
    })), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px',
        textAlign: 'right',
        fontWeight: 'bold',
        color: '#0f172a'
      }
    }, "\u20AC", lineCost.toFixed(2)), /*#__PURE__*/React.createElement("td", {
      style: {
        padding: '6px 8px',
        textAlign: 'center'
      }
    }, /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: () => handleRemoveNfLine(idx),
      style: {
        border: 0,
        background: 'transparent',
        color: '#ef4444',
        cursor: 'pointer',
        fontSize: '13px'
      },
      title: "Delete line"
    }, "\u2715")));
  }))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1.2fr 1fr 1fr 1fr',
      gap: '10px',
      background: '#f8fafc',
      padding: '12px 16px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0',
      alignItems: 'center'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "FORMULA BALANCE CHECK"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: Math.abs(nfTotalPercentage - 100) < 0.05 ? '#059669' : '#dc2626'
    }
  }, nfTotalPercentage.toFixed(3), "%"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      fontWeight: 600,
      color: Math.abs(nfTotalPercentage - 100) < 0.05 ? '#059669' : '#dc2626'
    }
  }, Math.abs(nfTotalPercentage - 100) < 0.05 ? '✓ Balanced 100.000%' : `Difference: ${(100 - nfTotalPercentage).toFixed(3)}%`)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "EST. RAW MATERIAL COST"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: '#0284c7'
    }
  }, "\u20AC", nfTotalBatchCost.toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#64748b'
    }
  }, "For ", nfBatchSize, " kg batch")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "COST / KG"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: '#334155'
    }
  }, "\u20AC", nfCostPerKg), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#64748b'
    }
  }, "Raw materials only")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "EST. UNIT COST"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: '#10b981'
    }
  }, "\u20AC", nfCostPerUnit), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#64748b'
    }
  }, "Includes \u20AC0.65 Primary Jar")))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setNewFormulaModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "check",
    onClick: handleSaveNewFormula,
    style: {
      padding: '0 20px',
      height: '40px'
    }
  }, "Save & Approve Formulation (\u062D\u0641\u0638 \u0648\u0627\u0639\u062A\u0645\u0627\u062F \u0627\u0644\u062A\u0631\u0643\u064A\u0628\u0629)")))), addIngModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setAddIngModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '500px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Add Raw Material Ingredient"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Target Formula: ", form.code, " (", form.productName, ")")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setAddIngModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Select Existing Raw Material from Inventory"), /*#__PURE__*/React.createElement("select", {
    onChange: e => {
      const itm = availableItems.find(x => x.id === parseInt(e.target.value));
      if (itm) {
        setSingleItemName(itm.name);
        setSingleItemCode(itm.code);
        setSingleCost(itm.cost_per_unit || '5.0');
        setSingleFunction(itm.function || 'Active');
      }
    }
  }, /*#__PURE__*/React.createElement("option", {
    value: ""
  }, "-- Choose from Master Items or enter custom below --"), availableItems.map(itm => /*#__PURE__*/React.createElement("option", {
    key: itm.id,
    value: itm.id
  }, itm.code, " \xB7 ", itm.name, " (\u20AC", itm.cost_per_unit, "/kg)")))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Ingredient Name *"), /*#__PURE__*/React.createElement("input", {
    value: singleItemName,
    onChange: e => setSingleItemName(e.target.value),
    placeholder: "e.g. Hyaluronic Acid Multi-Molecular"
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '10px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Phase *"), /*#__PURE__*/React.createElement("select", {
    value: singlePhase,
    onChange: e => setSinglePhase(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "A"
  }, "Phase A (Aqueous)"), /*#__PURE__*/React.createElement("option", {
    value: "B"
  }, "Phase B (Lipid / Oil)"), /*#__PURE__*/React.createElement("option", {
    value: "C"
  }, "Phase C (Actives / Perfume)"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Percentage (% w/w) *"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.01",
    value: singlePct,
    onChange: e => setSinglePct(e.target.value)
  }))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '10px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Function"), /*#__PURE__*/React.createElement("select", {
    value: singleFunction,
    onChange: e => setSingleFunction(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "Active"
  }, "Active"), /*#__PURE__*/React.createElement("option", {
    value: "Humectant"
  }, "Humectant"), /*#__PURE__*/React.createElement("option", {
    value: "Emulsifier"
  }, "Emulsifier"), /*#__PURE__*/React.createElement("option", {
    value: "Emollient"
  }, "Emollient"), /*#__PURE__*/React.createElement("option", {
    value: "Thickener"
  }, "Thickener"), /*#__PURE__*/React.createElement("option", {
    value: "Preservative"
  }, "Preservative"), /*#__PURE__*/React.createElement("option", {
    value: "Fragrance"
  }, "Fragrance"), /*#__PURE__*/React.createElement("option", {
    value: "Solvent"
  }, "Solvent"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Cost (\u20AC / kg)"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.01",
    value: singleCost,
    onChange: e => setSingleCost(e.target.value)
  })))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setAddIngModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "check",
    onClick: handleSaveSingleIngredient
  }, "Add to Formula")))));
}

// Dispensing & eBMR Component (Enhanced Tablet Mode & Manual Override)
function Dispensing({
  notify,
  initialBatchNumber,
  onOpenScanner
}) {
  const [batch, setBatch] = useState(null);
  const [steps, setSteps] = useState([]);
  const [allBatches, setAllBatches] = useState([]);
  const [currentBatchNumber, setCurrentBatchNumber] = useState(initialBatchNumber || 'B-25-0415');
  const [activeStepIdx, setActiveStepIdx] = useState(1);

  // Scale Telemetry & Override States
  const [liveWeight, setLiveWeight] = useState(50.042);
  const [tareWeight, setTareWeight] = useState(0.000);
  const [isTareActive, setIsTareActive] = useState(false);

  // Manual Override States
  const [isManualMode, setIsManualMode] = useState(false);
  const [manualWeight, setManualWeight] = useState('50.042');
  const [manualReason, setManualReason] = useState('Physical scale display reading verified manually (discrepancy override)');

  // Deviation Reporting State
  const [devModal, setDevModal] = useState(false);
  const [devReason, setDevReason] = useState('Weight exceeds approved recipe tolerance range');
  useEffect(() => {
    fetch(`/api/v1/dispensing/${currentBatchNumber}`).then(res => res.json()).then(data => {
      setBatch(data.batch);
      setSteps(data.steps || []);
      setAllBatches(data.allBatches || []);

      // Set initial weight based on the active step
      if (data.steps && data.steps.length > 0) {
        const initialStep = data.steps[activeStepIdx] || data.steps[0];
        const w = parseFloat(initialStep.actual_weight || initialStep.target_weight || 50.0);
        setLiveWeight(w);
        setManualWeight(w.toFixed(3));
      }
    });
  }, [currentBatchNumber]);
  if (!batch) return /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '40px',
      textAlign: 'center'
    }
  }, "Loading Electronic Batch Record...");
  const activeStep = steps[activeStepIdx] || steps[0];

  // Weight Calculations (Gross, Tare, Net)
  const grossScaleWeight = parseFloat(liveWeight) || 0;
  const netScaleWeight = Math.max(0, parseFloat((grossScaleWeight - tareWeight).toFixed(3)));

  // Effective Dispensed Weight (Manual or Scale)
  const effectiveWeight = isManualMode ? parseFloat(manualWeight) || 0 : netScaleWeight;
  const targetWeight = parseFloat(activeStep ? activeStep.target_weight : 0) || 0;
  const tolPercent = parseFloat(activeStep ? activeStep.tolerance_percent : 0.50) || 0.50;
  const minAllowed = targetWeight * (1 - tolPercent / 100);
  const maxAllowed = targetWeight * (1 + tolPercent / 100);
  const delta = effectiveWeight - targetWeight;
  const deltaPercent = targetWeight > 0 ? delta / targetWeight * 100 : 0;
  const isInTolerance = effectiveWeight >= minAllowed && effectiveWeight <= maxAllowed && effectiveWeight > 0;
  const isUnder = effectiveWeight < minAllowed && effectiveWeight > 0;
  const isOver = effectiveWeight > maxAllowed;
  const isEmpty = effectiveWeight <= 0;

  // Overall Batch Progress
  const signedCount = steps.filter(s => s.is_signed).length;
  const overallPercent = steps.length > 0 ? Math.round(signedCount / steps.length * 100) : 0;

  // Gauge Fill and Color
  let gaugePercent = 0;
  if (targetWeight > 0) {
    gaugePercent = Math.min(100, Math.max(0, effectiveWeight / targetWeight * 100));
  }
  let gaugeColor = '#94a3b8';
  let statusBadge = {
    type: 'neutral',
    text: 'Waiting for weight...'
  };
  if (isEmpty) {
    gaugeColor = '#94a3b8';
    statusBadge = {
      type: 'neutral',
      text: '0.000 kg · Scale Empty'
    };
  } else if (isInTolerance) {
    gaugeColor = '#10b981';
    statusBadge = {
      type: 'approved',
      text: `Within Tolerance (${deltaPercent >= 0 ? '+' : ''}${deltaPercent.toFixed(3)}%) ✓`
    };
  } else if (isUnder) {
    gaugeColor = '#f59e0b';
    statusBadge = {
      type: 'warning',
      text: `Under Target by ${(minAllowed - effectiveWeight).toFixed(3)} kg (${deltaPercent.toFixed(2)}%)`
    };
  } else if (isOver) {
    gaugeColor = '#ef4444';
    statusBadge = {
      type: 'danger',
      text: `Over Target by +${(effectiveWeight - maxAllowed).toFixed(3)} kg (+${deltaPercent.toFixed(2)}%) ⚠️`
    };
  }

  // Step Selection
  const handleSelectStep = idx => {
    setActiveStepIdx(idx);
    const st = steps[idx];
    if (st) {
      const w = parseFloat(st.actual_weight || st.target_weight || 50.0);
      setLiveWeight(w);
      setManualWeight(w.toFixed(3));
      setTareWeight(0.000);
      setIsTareActive(false);
    }
  };

  // Tare & Zero
  const handleTare = () => {
    setTareWeight(grossScaleWeight);
    setIsTareActive(true);
    notify(`Tare Zeroed: Container weight (${grossScaleWeight.toFixed(3)} kg) deducted`);
  };
  const handleResetTare = () => {
    setTareWeight(0.000);
    setIsTareActive(false);
    notify('Tare Reset: Showing Gross Scale Weight');
  };

  // Simulation Helpers for Dev/Testing
  const setSimTarget = () => {
    setLiveWeight(targetWeight);
    setManualWeight(targetWeight.toFixed(3));
  };
  const setSimUnder = () => {
    const val = parseFloat((targetWeight * 0.95).toFixed(3));
    setLiveWeight(val);
    setManualWeight(val.toFixed(3));
  };
  const setSimOver = () => {
    const val = parseFloat((targetWeight * 1.03).toFixed(3));
    setLiveWeight(val);
    setManualWeight(val.toFixed(3));
  };
  const setSimZero = () => {
    setLiveWeight(0.000);
    setManualWeight('0.000');
  };
  const adjustSimWeight = deltaKg => {
    const newVal = Math.max(0, parseFloat((effectiveWeight + deltaKg).toFixed(3)));
    if (isManualMode) {
      setManualWeight(newVal.toFixed(3));
    } else {
      setLiveWeight(parseFloat((newVal + tareWeight).toFixed(3)));
    }
  };

  // Sign / Confirm Dispense Step
  const handleSign = () => {
    if (!activeStep) return;
    fetch('/api/v1/dispensing/sign', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        stepId: activeStep.id,
        actualWeight: effectiveWeight,
        operator: 'Giulia Romano (Dispense Lead)',
        isManual: isManualMode,
        manualReason: isManualMode ? manualReason : '',
        tareWeight: tareWeight
      })
    }).then(res => res.json()).then(data => {
      notify(data.message);
      // Refresh batch & steps
      fetch(`/api/v1/dispensing/${currentBatchNumber}`).then(res => res.json()).then(d => {
        setSteps(d.steps || []);
        if (d.batch) setBatch(d.batch);
        // Advance step if not at last step
        if (activeStepIdx < (d.steps || []).length - 1) {
          const nextIdx = activeStepIdx + 1;
          setActiveStepIdx(nextIdx);
          const nextStep = d.steps[nextIdx];
          if (nextStep) {
            const nw = parseFloat(nextStep.actual_weight || nextStep.target_weight || 50.0);
            setLiveWeight(nw);
            setManualWeight(nw.toFixed(3));
            setTareWeight(0.000);
            setIsTareActive(false);
          }
        }
      });
    });
  };

  // Handle Deviation Submission
  const handleReportDeviation = () => {
    setDevModal(false);
    notify(`Deviation Logged for Step #${activeStep.step_number}: ${devReason} (Routed to QA Supervisor)`);
  };
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "page-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "eyebrow"
  }, "ELECTRONIC BATCH RECORD \xB7 WEIGHING STATION ", batch.station), /*#__PURE__*/React.createElement("h1", null, "Batch Dispensing (Tablet Mode)"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
      marginTop: '4px'
    }
  }, /*#__PURE__*/React.createElement("select", {
    style: {
      height: '30px',
      fontWeight: 'bold',
      fontSize: '12px',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      padding: '0 8px'
    },
    value: currentBatchNumber,
    onChange: e => setCurrentBatchNumber(e.target.value)
  }, allBatches.map(b => /*#__PURE__*/React.createElement("option", {
    key: b.batch_number,
    value: b.batch_number
  }, b.batch_number, " \xB7 ", b.product_name, " (", b.line_code, ") \u2014 ", b.status))), /*#__PURE__*/React.createElement(Status, {
    type: "approved"
  }, batch.scaleModel, " ", batch.scaleStatus))), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "qr",
    onClick: onOpenScanner
  }, "Scan Material QR"))), /*#__PURE__*/React.createElement("div", {
    className: "batch-progress-strip"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      minWidth: '190px',
      fontSize: '11px',
      fontWeight: 600,
      color: '#334155'
    }
  }, /*#__PURE__*/React.createElement("span", null, "Dispensing Sequence: "), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#4f46e5'
    }
  }, signedCount, " of ", steps.length, " materials"), /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b'
    }
  }, " (", overallPercent, "%)")), /*#__PURE__*/React.createElement("div", {
    className: "batch-progress-track"
  }, /*#__PURE__*/React.createElement("div", {
    className: "batch-progress-fill",
    style: {
      width: `${overallPercent}%`
    }
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: overallPercent === 100 ? '#047857' : '#4f46e5'
    }
  }, overallPercent === 100 ? 'Batch Dispensed 100% ✓' : `${overallPercent}% Complete`)), /*#__PURE__*/React.createElement("div", {
    className: "dispense-layout"
  }, /*#__PURE__*/React.createElement("aside", {
    className: "step-list"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '12px',
      borderBottom: '1px solid #e2e8f0',
      background: '#f8fafc'
    }
  }, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '11px',
      fontWeight: 700
    }
  }, "Dispensing Sequence (", steps.length, " Steps)")), steps.map((st, i) => /*#__PURE__*/React.createElement("button", {
    key: st.id,
    className: st.is_signed ? 'done' : i === activeStepIdx ? 'active' : '',
    onClick: () => handleSelectStep(i)
  }, /*#__PURE__*/React.createElement("span", null, st.is_signed ? '✓' : st.step_number), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, st.material_name), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#64748b'
    }
  }, st.target_weight, " kg (Phase ", st.phase, ")"))))), activeStep && /*#__PURE__*/React.createElement("div", {
    className: "weigh-workspace"
  }, /*#__PURE__*/React.createElement("div", {
    className: "material-head"
  }, /*#__PURE__*/React.createElement("div", {
    className: "material-phase"
  }, activeStep.phase), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#4f46e5'
    }
  }, "MATERIAL ", activeStep.step_number, " OF ", steps.length), /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '18px'
    }
  }, activeStep.material_name), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Item Code: ", activeStep.item_code)), /*#__PURE__*/React.createElement("div", {
    style: {
      marginLeft: 'auto'
    }
  }, /*#__PURE__*/React.createElement(Status, {
    type: activeStep.is_signed ? 'approved' : 'warning'
  }, activeStep.is_signed ? 'Step Signed ✓' : 'Weighing Required'))), /*#__PURE__*/React.createElement("div", {
    className: "scan-panel"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      marginBottom: '4px'
    }
  }, /*#__PURE__*/React.createElement("label", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#475569'
    }
  }, "Allocated Approved Raw Material Lot & Physical Drum Verification"), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#64748b'
    }
  }, "ISO 22716 Line Clearance Rule")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scan",
    size: 20
  }), /*#__PURE__*/React.createElement("input", {
    value: activeStep.scanned_lot_number || 'NO LOT ASSIGNED',
    readOnly: true,
    style: {
      fontWeight: 'bold'
    }
  }), /*#__PURE__*/React.createElement(Status, {
    type: "approved"
  }, "\u2713 Physical Drum Lot Verified"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: onOpenScanner,
    style: {
      padding: '6px 12px',
      fontSize: '10px',
      fontWeight: 700,
      color: '#4f46e5',
      background: '#eef2ff',
      border: '1px solid #c7d2fe',
      borderRadius: '6px',
      cursor: 'pointer',
      whiteSpace: 'nowrap'
    },
    title: "Scan physical raw material drum QR barcode"
  }, "\uD83D\uDCF7 Scan Drum QR Tag"))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      flexWrap: 'wrap',
      alignItems: 'center',
      justifyContent: 'space-between',
      background: '#f8fafc',
      padding: '10px 14px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#475569'
    }
  }, "Reading Mode:"), /*#__PURE__*/React.createElement("div", {
    className: "mode-switch-group"
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: `mode-switch-btn ${!isManualMode ? 'active' : ''}`,
    onClick: () => setIsManualMode(false)
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '4px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      width: '7px',
      height: '7px',
      borderRadius: '50%',
      background: '#10b981'
    }
  }), "Scale Hardware (Auto Stream)")), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: `mode-switch-btn ${isManualMode ? 'active' : ''}`,
    onClick: () => {
      setIsManualMode(true);
      if (!manualWeight) setManualWeight(effectiveWeight.toFixed(3));
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '4px'
    }
  }, "\u270F\uFE0F Manual Override (\u062A\u0639\u062F\u064A\u0644 \u064A\u062F\u0648\u064A)")))), !isManualMode && /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Tare: ", /*#__PURE__*/React.createElement("strong", null, tareWeight.toFixed(3), " kg")), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: handleTare,
    style: {
      padding: '3px 8px',
      fontSize: '10px',
      fontWeight: 600,
      border: '1px solid #cbd5e1',
      borderRadius: '4px',
      background: 'white'
    },
    title: "Deduct container weight"
  }, "Tare / Zero (\u062A\u0635\u0641\u064A\u0631 \u0627\u0644\u0648\u0639\u0627\u0621)"), isTareActive && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: handleResetTare,
    style: {
      padding: '3px 6px',
      fontSize: '10px',
      color: '#be123c',
      border: '1px solid #fecdd3',
      borderRadius: '4px',
      background: '#fff1f2'
    }
  }, "Clear Tare"))), isManualMode && /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#fffbeb',
      border: '1px solid #fde68a',
      borderRadius: '8px',
      padding: '12px 14px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
      marginBottom: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "alert",
    size: 16
  }), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '12px',
      color: '#92400e'
    }
  }, "Manual Weight Override Active (\u0625\u062F\u062E\u0627\u0644 \u0648\u062A\u0639\u062F\u064A\u0644 \u064A\u062F\u0648\u064A)"), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#b45309',
      marginLeft: 'auto'
    }
  }, "GMP 21 CFR Part 11 Audit Trail Enabled")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 2fr',
      gap: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("label", {
    style: {
      display: 'block',
      fontSize: '10px',
      fontWeight: 700,
      color: '#78350f',
      marginBottom: '4px'
    }
  }, "Actual Physical Weight (kg) *"), /*#__PURE__*/React.createElement("input", {
    type: "number",
    step: "0.001",
    style: {
      width: '100%',
      height: '36px',
      fontSize: '16px',
      fontWeight: 'bold',
      padding: '0 10px',
      border: '2px solid #f59e0b',
      borderRadius: '6px',
      background: 'white',
      color: '#78350f'
    },
    value: manualWeight,
    onChange: e => setManualWeight(e.target.value),
    placeholder: "Enter verified weight"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("label", {
    style: {
      display: 'block',
      fontSize: '10px',
      fontWeight: 700,
      color: '#78350f',
      marginBottom: '4px'
    }
  }, "Override Justification / \u0633\u0628\u0628 \u0627\u0644\u062A\u0639\u062F\u064A\u0644 \u0627\u0644\u064A\u062F\u0648\u064A *"), /*#__PURE__*/React.createElement("select", {
    style: {
      width: '100%',
      height: '36px',
      fontSize: '11px',
      fontWeight: 600,
      padding: '0 8px',
      border: '1px solid #d97706',
      borderRadius: '6px',
      background: 'white'
    },
    value: manualReason,
    onChange: e => setManualReason(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "Physical scale display reading verified manually (discrepancy override)"
  }, "Physical scale display reading verified manually (\u0642\u0631\u0627\u0621\u0629 \u0627\u0644\u0645\u064A\u0632\u0627\u0646 \u0627\u0644\u0641\u064A\u0632\u064A\u0627\u0626\u064A \u0635\u062D\u064A\u062D\u0629 \u0648\u064A\u0648\u062C\u062F \u062A\u0623\u062E\u0631 \u0628\u0627\u0644\u0633\u064A\u0633\u062A\u0645)"), /*#__PURE__*/React.createElement("option", {
    value: "Mettler Toledo RS232 / TCP sync latency override"
  }, "Scale interface communication latency override (\u062A\u0623\u062E\u0631 \u0641\u064A \u0625\u0634\u0627\u0631\u0629 \u0634\u0628\u0643\u0629 \u0627\u0644\u0645\u064A\u0632\u0627\u0646)"), /*#__PURE__*/React.createElement("option", {
    value: "Certified secondary external floor scale used"
  }, "Secondary certified floor scale used for high-volume liquid (\u062A\u0645 \u0627\u0633\u062A\u062E\u062F\u0627\u0645 \u0645\u064A\u0632\u0627\u0646 \u0623\u0631\u0636\u064A \u0645\u0639\u062A\u0645\u062F \u0644\u0644\u0645\u064A\u0627\u0647)"), /*#__PURE__*/React.createElement("option", {
    value: "Approved deviation dispensation from Production Lead"
  }, "Approved deviation from Production Chemist (\u0645\u0648\u0627\u0641\u0642\u0629 \u0645\u0639\u062A\u0645\u062F\u0629 \u0645\u0646 \u0627\u0644\u0643\u064A\u0645\u064A\u0627\u0626\u064A \u0627\u0644\u0645\u0633\u0624\u0648\u0644)"))))), /*#__PURE__*/React.createElement("div", {
    className: "weight-grid"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Target Recipe Weight"), /*#__PURE__*/React.createElement("strong", null, targetWeight.toFixed(3), " ", /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '14px'
    }
  }, "kg")), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '9px',
      color: '#64748b'
    }
  }, "Tolerance: \xB1", tolPercent.toFixed(2), "% (", minAllowed.toFixed(3), " \u2013 ", maxAllowed.toFixed(3), " kg)")), /*#__PURE__*/React.createElement("div", {
    style: {
      background: isInTolerance ? '#ecfdf5' : isUnder ? '#fffbeb' : isOver ? '#fff1f2' : '#f8fafc',
      borderColor: isInTolerance ? '#a7f3d0' : isUnder ? '#fde68a' : isOver ? '#fecdd3' : '#e2e8f0',
      borderWidth: '1px',
      borderStyle: 'solid',
      borderRadius: '8px',
      padding: '16px',
      textAlign: 'center',
      position: 'relative'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: isInTolerance ? '#047857' : isUnder ? '#b45309' : isOver ? '#be123c' : '#64748b'
    }
  }, isManualMode ? 'Manual Input Weight' : 'Live Net Weight (STABLE)'), isManualMode && /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      background: '#fef3c7',
      color: '#b45309',
      padding: '1px 5px',
      borderRadius: '4px',
      fontWeight: 'bold'
    }
  }, "MANUAL")), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: isInTolerance ? '#065f46' : isUnder ? '#b45309' : isOver ? '#9f1239' : '#0f172a'
    }
  }, effectiveWeight.toFixed(3), " ", /*#__PURE__*/React.createElement("small", {
    style: {
      fontSize: '14px'
    }
  }, "kg")), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: isInTolerance ? '#047857' : isUnder ? '#b45309' : isOver ? '#be123c' : '#64748b'
    }
  }, /*#__PURE__*/React.createElement(Status, {
    type: statusBadge.type
  }, statusBadge.text)))), /*#__PURE__*/React.createElement("div", {
    className: "gauge-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "gauge-header"
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#475569'
    }
  }, "Tolerance Visual Gauge (\u0645\u0624\u0634\u0631 \u0627\u0644\u0645\u0644\u0621 \u0648\u0627\u0644\u0648\u0632\u0646 \u0627\u0644\u062F\u0648\u0627\u0626\u064A)"), /*#__PURE__*/React.createElement("span", {
    style: {
      color: gaugeColor,
      fontWeight: 700
    }
  }, effectiveWeight.toFixed(3), " / ", targetWeight.toFixed(3), " kg (", targetWeight > 0 ? Math.round(effectiveWeight / targetWeight * 100) : 0, "%)")), /*#__PURE__*/React.createElement("div", {
    className: "gauge-track"
  }, /*#__PURE__*/React.createElement("div", {
    className: "gauge-fill",
    style: {
      width: `${gaugePercent}%`,
      backgroundColor: gaugeColor
    }
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      fontSize: '9px',
      color: '#64748b',
      marginTop: '4px'
    }
  }, /*#__PURE__*/React.createElement("span", null, "0.000 kg"), /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#047857',
      fontWeight: 'bold'
    }
  }, "Target Zone: ", minAllowed.toFixed(3), " \u2013 ", maxAllowed.toFixed(3), " kg (\xB1", tolPercent, "%)"), /*#__PURE__*/React.createElement("span", null, targetWeight.toFixed(3), " kg"))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      borderTop: '1px solid #e2e8f0',
      paddingTop: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", null, !isInTolerance && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => setDevModal(true),
    style: {
      height: '38px',
      padding: '0 14px',
      fontSize: '12px',
      fontWeight: 600,
      color: '#be123c',
      border: '1px solid #fecdd3',
      borderRadius: '6px',
      background: '#fff1f2',
      cursor: 'pointer'
    }
  }, "\u26A0\uFE0F Report Deviation (\u0625\u0628\u0644\u0627\u063A \u0639\u0646 \u062D\u064A\u0648\u062F)")), /*#__PURE__*/React.createElement(Button, {
    variant: isInTolerance || isManualMode ? "primary" : "secondary",
    icon: "check",
    style: {
      height: '42px',
      padding: '0 24px',
      fontSize: '13px'
    },
    onClick: handleSign
  }, activeStep.is_signed ? 'Re-confirm & Update Weight' : isManualMode ? 'Confirm & Sign (Manual Override)' : 'Confirm & Sign Dispense Step'))), /*#__PURE__*/React.createElement("aside", null, /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '16px'
    }
  }, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      marginBottom: '8px'
    }
  }, "Station WS-02 Telemetry"), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#0f172a',
      color: '#34d399',
      padding: '14px',
      borderRadius: '6px',
      textAlign: 'center',
      fontFamily: 'monospace',
      marginBottom: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '24px',
      fontWeight: 'bold'
    }
  }, grossScaleWeight.toFixed(3), " kg"), /*#__PURE__*/React.createElement("small", {
    style: {
      color: '#94a3b8'
    }
  }, "METTLER TOLEDO ICS685 \xB7 CALIBRATED"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#6ee7b7',
      marginTop: '6px'
    }
  }, "Gross: ", grossScaleWeight.toFixed(3), " | Tare: ", tareWeight.toFixed(3), " | Net: ", netScaleWeight.toFixed(3), " kg")), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#64748b',
      display: 'flex',
      flexDirection: 'column',
      gap: '5px'
    }
  }, /*#__PURE__*/React.createElement("div", null, "Operator: ", /*#__PURE__*/React.createElement("strong", null, "Giulia Romano (Dispense Lead)")), /*#__PURE__*/React.createElement("div", null, "Batch Target: ", /*#__PURE__*/React.createElement("strong", null, batch.targetSize)), /*#__PURE__*/React.createElement("div", null, "Line: ", /*#__PURE__*/React.createElement("strong", null, batch.line)), /*#__PURE__*/React.createElement("div", null, "Active Mode: ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: isManualMode ? '#d97706' : '#059669'
    }
  }, isManualMode ? 'Manual Override (يدوي)' : 'Live Scale Stream (آلي)')), /*#__PURE__*/React.createElement("div", null, "Scale Sync: ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#059669'
    }
  }, "Connected & Stable \u2713"))), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '16px',
      borderTop: '1px solid #e2e8f0',
      paddingTop: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      marginBottom: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#475569'
    }
  }, "\uD83D\uDEE0\uFE0F Scale Simulator (\u0645\u062D\u0627\u0643\u064A \u0627\u0644\u0645\u064A\u0632\u0627\u0646)"), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      color: '#6366f1'
    }
  }, "Quick Test")), /*#__PURE__*/React.createElement("div", {
    className: "sim-bar"
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "sim-btn",
    onClick: setSimTarget,
    title: "Set weight to exact recipe target"
  }, "\uD83C\uDFAF Exact Target"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "sim-btn",
    onClick: setSimUnder,
    title: "Set -5% under target"
  }, "\uD83D\uDD3B -5% Under"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "sim-btn",
    onClick: setSimOver,
    title: "Set +3% over target"
  }, "\uD83D\uDD3A +3% Over"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "sim-btn",
    onClick: setSimZero,
    title: "Clear to zero"
  }, "\u2B55 Zero"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "sim-btn",
    onClick: () => adjustSimWeight(0.050),
    title: "Add 50 grams"
  }, "+50g"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "sim-btn",
    onClick: () => adjustSimWeight(-0.050),
    title: "Deduct 50 grams"
  }, "-50g")))))), devModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay"
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '440px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "alert",
    size: 18
  }), /*#__PURE__*/React.createElement("h2", null, "Report Weighing Deviation (\u062A\u0633\u062C\u064A\u0644 \u062D\u064A\u0648\u062F \u0648\u0632\u0646)")), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setDevModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close",
    size: 16
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '12px'
    }
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, "Step #", activeStep.step_number, " (", activeStep.material_name, ") weight is ", /*#__PURE__*/React.createElement("strong", null, effectiveWeight.toFixed(3), " kg"), " against target ", /*#__PURE__*/React.createElement("strong", null, targetWeight.toFixed(3), " kg"), "."), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("label", {
    style: {
      display: 'block',
      fontSize: '10px',
      fontWeight: 700,
      color: '#334155',
      marginBottom: '4px'
    }
  }, "Deviation Reason / \u0633\u0628\u0628 \u0627\u0644\u062D\u064A\u0648\u062F"), /*#__PURE__*/React.createElement("select", {
    style: {
      width: '100%',
      height: '36px',
      fontSize: '11px',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      padding: '0 8px'
    },
    value: devReason,
    onChange: e => setDevReason(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "Weight exceeds approved recipe tolerance range"
  }, "Weight exceeds approved recipe tolerance range (\u062A\u062C\u0627\u0648\u0632 \u0646\u0633\u0628\u0629 \u0627\u0644\u0633\u0645\u0627\u062D\u064A\u0629 \u0627\u0644\u0645\u0639\u062A\u0645\u062F\u0629)"), /*#__PURE__*/React.createElement("option", {
    value: "Raw material physical spill during dispensing"
  }, "Raw material physical spill during dispensing (\u0627\u0646\u0633\u0643\u0627\u0628 \u0623\u062B\u0646\u0627\u0621 \u0627\u0644\u0635\u0628)"), /*#__PURE__*/React.createElement("option", {
    value: "Incomplete lot container balance"
  }, "Incomplete lot container balance (\u0627\u0646\u062A\u0647\u0627\u0621 \u0631\u0635\u064A\u062F \u0627\u0644\u0628\u0631\u0645\u064A\u0644 \u0642\u0628\u0644 \u0625\u0643\u0645\u0627\u0644 \u0627\u0644\u0648\u0632\u0646)"), /*#__PURE__*/React.createElement("option", {
    value: "Scale reading fluctuation / unstable environmental air draft"
  }, "Scale reading fluctuation / draft (\u062A\u0630\u0628\u0630\u0628 \u0627\u0644\u0642\u0631\u0627\u0621\u0629 \u0628\u0633\u0628\u0628 \u062A\u064A\u0627\u0631 \u0647\u0648\u0627\u0626\u064A)")))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer",
    style: {
      display: 'flex',
      justifyContent: 'flex-end',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setDevModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "danger",
    onClick: handleReportDeviation
  }, "Submit Deviation to QA")))));
}

// Quality & Release Component (LIMS, Audit Report & OOS Engine)
function Quality({
  notify
}) {
  const [data, setData] = useState(null);
  const [currentSampleNumber, setCurrentSampleNumber] = useState('QC-S-004182');
  const [tests, setTests] = useState([]);
  const [released, setReleased] = useState(false);
  const [rejected, setRejected] = useState(false);

  // Modals
  const [releaseModal, setReleaseModal] = useState(false);
  const [rejectModal, setRejectModal] = useState(false);
  const [rejectDisposition, setRejectDisposition] = useState('Rejected');
  const [rejectReason, setRejectReason] = useState('Critical Out-of-Specification (OOS) parameter detected');
  const [editModal, setEditModal] = useState(false);
  const [activeTest, setActiveTest] = useState(null);
  const [reportModal, setReportModal] = useState(false);

  // Edit Test Form
  const [editActual, setEditActual] = useState('');
  const [editStatus, setEditStatus] = useState('Pass');
  const [editNote, setEditNote] = useState('');
  useEffect(() => {
    fetch(`/api/v1/quality/${currentSampleNumber}`).then(res => res.json()).then(d => {
      setData(d);
      setTests(d.tests || []);
      setReleased(d.sample && d.sample.status === 'Approved');
      setRejected(d.sample && (d.sample.status === 'Rejected' || d.sample.status === 'QC Hold'));
    }).catch(err => console.error(err));
  }, [currentSampleNumber]);
  if (!data) return /*#__PURE__*/React.createElement("div", {
    style: {
      padding: '40px',
      textAlign: 'center',
      color: '#64748b'
    }
  }, "Loading LIMS Quality Records...");

  // Smart Analysis Function for each test parameter
  const analyzeTest = t => {
    const actualStr = (t.actual_result || '').trim();
    const minStr = (t.min_spec || '').trim();
    const maxStr = (t.max_spec || '').trim();

    // Check if numeric
    const actualNum = parseFloat(actualStr.replace(/[^0-9.]/g, ''));
    const minNum = minStr ? parseFloat(minStr.replace(/[^0-9.]/g, '')) : null;
    const maxNum = maxStr ? parseFloat(maxStr.replace(/[^0-9.]/g, '')) : null;
    let deviationPct = null;
    let deviationText = '0.00% (Conforming)';
    let isPass = t.status === 'Pass';
    let isBorderline = false;
    let nominalTarget = '—';
    if (!isNaN(actualNum) && (minNum !== null || maxNum !== null)) {
      let target = 0;
      if (minNum !== null && maxNum !== null) {
        target = (minNum + maxNum) / 2;
        nominalTarget = target.toFixed(2);
      } else if (minNum !== null) {
        target = minNum;
        nominalTarget = '≥ ' + minNum;
      } else if (maxNum !== null) {
        target = maxNum;
        nominalTarget = '≤ ' + maxNum;
      }
      if (target > 0) {
        const delta = actualNum - target;
        deviationPct = delta / target * 100;
        deviationText = (deviationPct >= 0 ? '+' : '') + deviationPct.toFixed(2) + '%';
      }
      if (minNum !== null && actualNum < minNum) {
        isPass = false;
        deviationText += ' (Below Minimum ⚠️)';
      } else if (maxNum !== null && actualNum > maxNum) {
        isPass = false;
        deviationText += ' (Above Maximum ⚠️)';
      } else {
        isPass = true;
        if (minNum !== null && actualNum <= minNum * 1.02) isBorderline = true;
        if (maxNum !== null && actualNum >= maxNum * 0.98) isBorderline = true;
      }
    } else {
      // Qualitative / Sensory Evaluation (Odor, Appearance, Color)
      nominalTarget = minStr || 'Standard Reference';
      const lower = actualStr.toLowerCase();
      if (lower.includes('fail') || lower.includes('cloudy') || lower.includes('precipitate') || lower.includes('separated') || lower.includes('rancid')) {
        isPass = false;
        deviationText = 'Sensory Defect (OOS)';
      } else if (lower.includes('subdued') || lower.includes('weak') || lower.includes('faint') || lower.includes('borderline')) {
        isPass = true;
        isBorderline = true;
        deviationText = 'Subdued Profile (75% match)';
      } else {
        isPass = true;
        deviationText = '100% Conforming ✓';
      }
    }
    return {
      ...t,
      isPass,
      isBorderline,
      deviationPct,
      deviationText,
      nominalTarget
    };
  };
  const analyzedTests = tests.map(analyzeTest);
  const passedCount = analyzedTests.filter(t => t.isPass).length;
  const failedCount = analyzedTests.filter(t => !t.isPass).length;
  const borderlineCount = analyzedTests.filter(t => t.isBorderline).length;
  const totalCount = analyzedTests.length;
  const conformanceRate = totalCount > 0 ? Math.round(passedCount / totalCount * 100) : 100;

  // Open Edit Modal for a single test
  const handleOpenEdit = t => {
    setActiveTest(t);
    setEditActual(t.actual_result);
    setEditStatus(t.status || 'Pass');
    setEditNote(t.notes || '');
    setEditModal(true);
  };

  // Save Edited Test
  const handleSaveTest = () => {
    if (!activeTest) return;
    fetch('/api/v1/quality/test/update', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        testId: activeTest.id,
        actualResult: editActual,
        status: editStatus,
        notes: editNote
      })
    }).then(res => res.json()).then(data => {
      notify(data.message);
      setEditModal(false);
      // Update local state
      const updated = tests.map(x => x.id === activeTest.id ? {
        ...x,
        actual_result: editActual,
        status: editStatus,
        notes: editNote
      } : x);
      setTests(updated);
    }).catch(err => notify('Error updating test: ' + err.message));
  };

  // QA Final Release
  const handleRelease = () => {
    fetch('/api/v1/quality/release', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        batchNumber: data.sample.batchNumber,
        reason: 'Commercial Distribution under ISO 22716'
      })
    }).then(res => res.json()).then(resData => {
      setReleaseModal(false);
      setReleased(true);
      setRejected(false);
      notify(resData.message);
    });
  };

  // QA Reject / Quarantine
  const handleReject = () => {
    fetch('/api/v1/quality/reject', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        batchNumber: data.sample.batchNumber,
        disposition: rejectDisposition,
        reason: rejectReason,
        qaManager: 'Elena Rossi (Head of QA)'
      })
    }).then(res => res.json()).then(resData => {
      setRejectModal(false);
      setRejected(true);
      setReleased(false);
      notify(resData.message);
    });
  };
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "page-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "eyebrow"
  }, "QUALITY CONTROL (LIMS) \xB7 SAMPLE ", data.sample.sampleNumber), /*#__PURE__*/React.createElement("h1", null, "Batch Quality Review & Disposition"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
      marginTop: '4px'
    }
  }, /*#__PURE__*/React.createElement("select", {
    style: {
      height: '32px',
      fontWeight: 'bold',
      fontSize: '12px',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      padding: '0 8px'
    },
    value: currentSampleNumber,
    onChange: e => setCurrentSampleNumber(e.target.value)
  }, data.allSamples && data.allSamples.map(s => /*#__PURE__*/React.createElement("option", {
    key: s.sample_number,
    value: s.sample_number
  }, s.sample_number, " \xB7 ", s.batch_number, " \u2014 ", s.product_name, " (", s.status, ")"))), /*#__PURE__*/React.createElement(Status, {
    type: released ? 'approved' : rejected ? 'danger' : 'warning'
  }, released ? 'Released for Sale' : rejected ? 'Batch Rejected / On Hold' : 'Pending QA Release'))), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "file",
    onClick: () => setReportModal(true)
  }, "\uD83D\uDCD1 Full Quality Inspection & COA Report (\u0627\u0644\u062A\u0642\u0631\u064A\u0631 \u0627\u0644\u0634\u0627\u0645\u0644 \u0644\u0644\u062C\u0648\u062F\u0629)"))), /*#__PURE__*/React.createElement("div", {
    className: "qa-banner"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "shield"
  }), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Segregation of Duties Enforced (ISO 22716 & 21 CFR Part 11)"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px'
    }
  }, "Analyzed by ", /*#__PURE__*/React.createElement("strong", null, data.sample.analyst), ". Final disposition requires authorized QA Manager digital signature.")), /*#__PURE__*/React.createElement("div", {
    style: {
      marginLeft: 'auto',
      fontSize: '11px',
      fontWeight: 600
    }
  }, "Testing Date: ", data.sample.testDate)), /*#__PURE__*/React.createElement("div", {
    className: "quality-metrics-grid"
  }, /*#__PURE__*/React.createElement("div", {
    className: "qc-metric-card"
  }, /*#__PURE__*/React.createElement("span", null, "Overall Quality Index"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: conformanceRate === 100 ? '#059669' : '#dc2626'
    }
  }, conformanceRate, "%"), /*#__PURE__*/React.createElement("small", null, passedCount, " of ", totalCount, " parameters conform")), /*#__PURE__*/React.createElement("div", {
    className: "qc-metric-card"
  }, /*#__PURE__*/React.createElement("span", null, "Conforming Tests"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#059669'
    }
  }, passedCount, " / ", totalCount), /*#__PURE__*/React.createElement("small", null, "European Pharmacopoeia Specs")), /*#__PURE__*/React.createElement("div", {
    className: "qc-metric-card"
  }, /*#__PURE__*/React.createElement("span", null, "Out-of-Specification (OOS)"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: failedCount > 0 ? '#dc2626' : '#64748b'
    }
  }, failedCount, " Critical Defect", failedCount === 1 ? '' : 's'), /*#__PURE__*/React.createElement("small", null, failedCount > 0 ? 'Requires QA deviation inquiry' : 'Zero deviations detected')), /*#__PURE__*/React.createElement("div", {
    className: "qc-metric-card"
  }, /*#__PURE__*/React.createElement("span", null, "Microbiology Status"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#059669'
    }
  }, "Pass (< 10 CFU/g)"), /*#__PURE__*/React.createElement("small", null, "ISO 17516 Certified Sterile"))), /*#__PURE__*/React.createElement("div", {
    className: "quality-layout"
  }, /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      padding: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      marginBottom: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px'
    }
  }, "Analytical Chemistry & Physical Release Specifications"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: '#64748b'
    }
  }, "Click \"Edit\" on any row to input real lab readings, change pH/viscosity, or log sensory notes.")), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      fontWeight: 600,
      color: '#4f46e5'
    }
  }, "Specification: SPEC-QC-2026 v4.2")), /*#__PURE__*/React.createElement("div", {
    className: "data-table-wrap"
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Parameter"), /*#__PURE__*/React.createElement("th", null, "Specification Range"), /*#__PURE__*/React.createElement("th", null, "Nominal Target"), /*#__PURE__*/React.createElement("th", null, "Actual Reading"), /*#__PURE__*/React.createElement("th", null, "Variance / Deviation %"), /*#__PURE__*/React.createElement("th", null, "Analyst Observation Note"), /*#__PURE__*/React.createElement("th", null, "Status"), /*#__PURE__*/React.createElement("th", {
    style: {
      textAlign: 'center'
    }
  }, "Action"))), /*#__PURE__*/React.createElement("tbody", null, analyzedTests.map(t => /*#__PURE__*/React.createElement("tr", {
    key: t.id,
    style: {
      background: !t.isPass ? '#fff1f2' : t.isBorderline ? '#fffbeb' : 'white'
    }
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, t.parameter_name)), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, t.min_spec, " ", t.max_spec ? `– ${t.max_spec}` : ''), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '11px',
      fontWeight: 600,
      color: '#334155'
    }
  }, t.nominalTarget), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", {
    style: {
      color: !t.isPass ? '#9f1239' : '#0f172a'
    }
  }, t.actual_result)), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: !t.isPass ? '#dc2626' : t.isBorderline ? '#d97706' : '#059669',
      background: !t.isPass ? '#fee2e2' : t.isBorderline ? '#fef3c7' : '#ecfdf5',
      padding: '2px 6px',
      borderRadius: '4px'
    }
  }, t.deviationText)), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '10px',
      color: '#64748b',
      maxWidth: '200px'
    }
  }, t.notes || (t.parameter_name === 'Odor' ? 'Clean characteristic fragrance benchmark' : 'Parameter within normal target curve')), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement(Status, {
    type: !t.isPass ? 'danger' : t.isBorderline ? 'warning' : 'approved'
  }, !t.isPass ? 'Fail (OOS)' : t.isBorderline ? 'Borderline' : 'Pass')), /*#__PURE__*/React.createElement("td", {
    style: {
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => handleOpenEdit(t),
    style: {
      padding: '3px 8px',
      fontSize: '10px',
      fontWeight: 600,
      border: '1px solid #cbd5e1',
      borderRadius: '4px',
      background: 'white',
      cursor: 'pointer'
    },
    title: "Edit actual reading and notes"
  }, "\u270F\uFE0F Edit")))))))), /*#__PURE__*/React.createElement("aside", {
    className: "release-panel"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      color: '#a7f3d0',
      fontSize: '13px',
      marginBottom: '14px'
    }
  }, "FINAL QA DISPOSITION"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      display: 'flex',
      flexDirection: 'column',
      gap: '10px'
    }
  }, /*#__PURE__*/React.createElement("p", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#34d399'
    }
  }, "\u2713"), " All 9 dispensing steps electronically signed"), /*#__PURE__*/React.createElement("p", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: failedCount === 0 ? '#34d399' : '#f87171'
    }
  }, failedCount === 0 ? '✓' : '✕'), passedCount, "/", totalCount, " QC parameters conform to Pharmacopoeia"), /*#__PURE__*/React.createElement("p", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#34d399'
    }
  }, "\u2713"), " COA Certificate verified & linked"), /*#__PURE__*/React.createElement("p", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#34d399'
    }
  }, "\u2713"), " Traceability chain complete from supplier lots")), failedCount > 0 && /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#7f1d1d',
      border: '1px solid #f87171',
      borderRadius: '6px',
      padding: '10px',
      marginTop: '16px',
      fontSize: '10px',
      color: '#fecdd3'
    }
  }, "\u26A0\uFE0F ", /*#__PURE__*/React.createElement("strong", null, "CRITICAL OUT-OF-SPECIFICATION DETECTED:"), " Commercial distribution is strictly blocked until QA deviation inquiry or batch rejection.")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '8px',
      marginTop: '20px'
    }
  }, failedCount === 0 ? /*#__PURE__*/React.createElement(Button, {
    variant: "success",
    icon: "lock",
    style: {
      width: '100%',
      height: '42px',
      fontSize: '12px'
    },
    onClick: () => setReleaseModal(true)
  }, released ? 'Batch Released for Distribution ✓' : 'Apply 21 CFR Part 11 Release') : /*#__PURE__*/React.createElement("div", {
    style: {
      width: '100%',
      textAlign: 'center',
      padding: '10px',
      background: '#334155',
      borderRadius: '6px',
      fontSize: '11px',
      color: '#94a3b8',
      fontWeight: 600
    }
  }, "\uD83D\uDD12 Release Blocked by Quality Gate"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => {
      setRejectDisposition('Conditional Hold');
      setRejectModal(true);
    },
    style: {
      padding: '8px',
      fontSize: '10px',
      fontWeight: 600,
      color: '#f59e0b',
      background: '#1e293b',
      border: '1px solid #d97706',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\u26A0\uFE0F Quarantine Hold"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => {
      setRejectDisposition('Rejected');
      setRejectModal(true);
    },
    style: {
      padding: '8px',
      fontSize: '10px',
      fontWeight: 600,
      color: '#f87171',
      background: '#1e293b',
      border: '1px solid #ef4444',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\u274C Reject Batch"))))), editModal && activeTest && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setEditModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '480px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Edit Lab Reading: ", activeTest.parameter_name), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Specification: ", activeTest.min_spec, " ", activeTest.max_spec ? `– ${activeTest.max_spec}` : '')), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setEditModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '12px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Actual Measured Value / \u0627\u0644\u0642\u064A\u0645\u0629 \u0627\u0644\u0645\u0642\u0627\u0633\u0629 *"), /*#__PURE__*/React.createElement("input", {
    value: editActual,
    onChange: e => {
      setEditActual(e.target.value);
    },
    placeholder: "e.g. 5.58 or 7.20 or Conforms",
    autoFocus: true
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Evaluation Status"), /*#__PURE__*/React.createElement("select", {
    value: editStatus,
    onChange: e => setEditStatus(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "Pass"
  }, "Pass (Conforming / \u0645\u0637\u0627\u0628\u0642)"), /*#__PURE__*/React.createElement("option", {
    value: "Fail"
  }, "Fail (Out of Specification / \u063A\u064A\u0631 \u0645\u0637\u0627\u0628\u0642)"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Analyst Observation & Sensory Notes / \u0645\u0644\u0627\u062D\u0638\u0627\u062A \u0627\u0644\u0645\u062D\u0644\u0644"), /*#__PURE__*/React.createElement("textarea", {
    value: editNote,
    onChange: e => setEditNote(e.target.value),
    placeholder: "e.g. \u0627\u0644\u0631\u0627\u0626\u062D\u0629 \u062E\u0641\u064A\u0641\u0629 \u0645\u0642\u0627\u0631\u0646\u0629 \u0628\u0627\u0644\u0645\u0639\u064A\u0627\u0631 \u0627\u0644\u0645\u0631\u062C\u0639\u064A \u0623\u0648 \u0632\u064A\u0627\u062F\u0629 \u0641\u064A \u062F\u0631\u062C\u0629 \u0627\u0644\u062D\u0645\u0648\u0636\u0629 \u0628\u0633\u0628\u0628 \u0627\u0644\u0645\u062D\u0644\u0648\u0644 \u0627\u0644\u0645\u0646\u0638\u0645"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setEditModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "check",
    onClick: handleSaveTest
  }, "Update Test Reading")))), releaseModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setReleaseModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '480px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "21 CFR Part 11 Electronic Signature Release"), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setReleaseModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "QA Manager Password"), /*#__PURE__*/React.createElement("input", {
    type: "password",
    placeholder: "\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022",
    autoFocus: true,
    defaultValue: "quality2026"
  })), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Reason for Release"), /*#__PURE__*/React.createElement("select", null, /*#__PURE__*/React.createElement("option", null, "Authorized for Commercial Distribution (ISO 22716)"), /*#__PURE__*/React.createElement("option", null, "Authorized for Clinical Trial Batching"), /*#__PURE__*/React.createElement("option", null, "Conditional release per approved change control"))), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#64748b',
      background: '#f8fafc',
      padding: '10px',
      borderRadius: '6px'
    }
  }, "I understand that this electronic signature is the legally binding equivalent of my traditional handwritten signature.")), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setReleaseModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "success",
    icon: "lock",
    onClick: handleRelease
  }, "Sign & Release Batch")))), rejectModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setRejectModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '480px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("h2", null, "QA Batch Disposition: ", rejectDisposition), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setRejectModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body"
  }, /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Disposition Decision"), /*#__PURE__*/React.createElement("select", {
    value: rejectDisposition,
    onChange: e => setRejectDisposition(e.target.value)
  }, /*#__PURE__*/React.createElement("option", {
    value: "Rejected"
  }, "Rejected & Condemned (\u0625\u0639\u062F\u0627\u0645 \u0627\u0644\u062A\u0634\u063A\u064A\u0644\u0629 \u0648\u0631\u0641\u0636\u0647\u0627 \u0646\u0647\u0627\u0626\u064A\u0627\u064B)"), /*#__PURE__*/React.createElement("option", {
    value: "Conditional Hold"
  }, "Quarantine Hold (\u0625\u064A\u0642\u0627\u0641 \u0648\u062A\u062D\u0641\u0638 \u0644\u0625\u0639\u0627\u062F\u0629 \u0627\u0644\u0641\u062D\u0635 \u0648\u0627\u0644\u062A\u0642\u064A\u064A\u0645)"))), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Root Cause Justification / \u0633\u0628\u0628 \u0627\u0644\u0631\u0641\u0636 \u0623\u0648 \u0627\u0644\u0625\u064A\u0642\u0627\u0641 *"), /*#__PURE__*/React.createElement("textarea", {
    value: rejectReason,
    onChange: e => setRejectReason(e.target.value),
    placeholder: "e.g. Critical deviation in pH or microbial count exceeding Pharmacopoeia limits."
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setRejectModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "danger",
    icon: "alert",
    onClick: handleReject
  }, "Confirm ", rejectDisposition)))), reportModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setReportModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '920px',
      maxHeight: '92vh'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 20
  }), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Official Certificate of Analysis (COA) & Batch Quality Audit Report"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Beauty Italy Manufacturing Lab \xB7 ISO 22716 & EU Cosmetics Regulation EC 1223/2009"))), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setReportModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      background: '#f8fafc',
      padding: '20px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    id: "quality-coa-report-sheet",
    className: "report-paper"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      borderBottom: '2px solid #0f172a',
      paddingBottom: '14px',
      marginBottom: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '18px',
      fontWeight: 800,
      color: '#0f172a'
    }
  }, "Beauty Italy Factory S.p.A."), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, "Via dell'Industria 42, 20121 Milano, Italy \xB7 QA/QC Laboratory Division"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#4f46e5',
      marginTop: '4px'
    }
  }, "CERTIFICATE OF ANALYSIS # ", data.sample.coaFilename || 'COA-QC-004182.pdf'), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#059669',
      fontWeight: 600,
      marginTop: '2px'
    }
  }, "GMP ISO 22716 & European Pharmacopoeia Conforming")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '14px'
    }
  }, /*#__PURE__*/React.createElement(QRCodeImage, {
    text: `COA:${data.sample.sampleNumber}|BATCH:${data.sample.batchNumber}|STATUS:${data.sample.status}`,
    size: 68,
    showLabel: true,
    labelText: data.sample.sampleNumber
  }), /*#__PURE__*/React.createElement("div", {
    style: {
      textAlign: 'right',
      fontSize: '11px',
      color: '#334155'
    }
  }, /*#__PURE__*/React.createElement("div", null, "Document: ", /*#__PURE__*/React.createElement("strong", null, "COA-SPEC-4182")), /*#__PURE__*/React.createElement("div", null, "Date of Issue: ", /*#__PURE__*/React.createElement("strong", null, data.sample.testDate)), /*#__PURE__*/React.createElement("div", null, "Status: ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: released ? '#059669' : rejected ? '#dc2626' : '#d97706'
    }
  }, data.sample.status))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(4, 1fr)',
      gap: '10px',
      background: '#f1f5f9',
      padding: '12px',
      borderRadius: '6px',
      fontSize: '11px',
      marginBottom: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Product Name:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, data.sample.productName)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Batch Number:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, data.sample.batchNumber)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Sample ID:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, data.sample.sampleNumber)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Inspecting Chemist:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, data.sample.analyst))), /*#__PURE__*/React.createElement("div", {
    style: {
      marginBottom: '18px',
      padding: '14px',
      background: failedCount === 0 ? '#ecfdf5' : '#fff1f2',
      border: `1px solid ${failedCount === 0 ? '#a7f3d0' : '#fecdd3'}`,
      borderRadius: '8px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      marginBottom: '6px'
    }
  }, /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '13px',
      color: failedCount === 0 ? '#065f46' : '#9f1239'
    }
  }, failedCount === 0 ? '✓ ALL PARAMETERS MEET COMMERCIAL SPECIFICATIONS' : '⚠️ OUT-OF-SPECIFICATION (OOS) DEVIATIONS IDENTIFIED'), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: failedCount === 0 ? '#059669' : '#dc2626'
    }
  }, "Quality Conformance Score: ", conformanceRate, "%")), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '11px',
      color: failedCount === 0 ? '#047857' : '#be123c',
      lineHeight: 1.5
    }
  }, failedCount === 0 ? `All 7 chemical, physical, and microbiological quality attributes conform rigorously to the validated registration dossier. TVC microbial count conforms to sterile standards (< 10 CFU/g).` : `The batch exhibited ${failedCount} parameter(s) outside permissible pharmacological tolerances. Disposition requires corrective intervention or formal condemnation.`)), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      color: '#1e293b',
      marginBottom: '8px'
    }
  }, "Analytical Measurements, Tolerance Deltas & Observations:"), /*#__PURE__*/React.createElement("table", {
    className: "report-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Parameter"), /*#__PURE__*/React.createElement("th", null, "Specification Range"), /*#__PURE__*/React.createElement("th", null, "Nominal Target"), /*#__PURE__*/React.createElement("th", null, "Observed Result"), /*#__PURE__*/React.createElement("th", null, "Deviation / Conformance"), /*#__PURE__*/React.createElement("th", null, "Status"), /*#__PURE__*/React.createElement("th", null, "Analyst Notes"))), /*#__PURE__*/React.createElement("tbody", null, analyzedTests.map(t => /*#__PURE__*/React.createElement("tr", {
    key: t.id
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, t.parameter_name)), /*#__PURE__*/React.createElement("td", null, t.min_spec, " ", t.max_spec ? `– ${t.max_spec}` : ''), /*#__PURE__*/React.createElement("td", null, t.nominalTarget), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, t.actual_result)), /*#__PURE__*/React.createElement("td", {
    style: {
      fontWeight: 700,
      color: !t.isPass ? '#dc2626' : t.isBorderline ? '#d97706' : '#059669'
    }
  }, t.deviationText), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: t.isPass ? '#059669' : '#dc2626'
    }
  }, t.isPass ? 'PASS ✓' : 'FAIL (OOS) ✕')), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, t.notes || (t.parameter_name === 'Odor' ? 'Clean botanical scent profile' : 'Standard conformance curve')))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '20px',
      marginTop: '24px',
      paddingTop: '16px',
      borderTop: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '12px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b'
    }
  }, "ANALYTICAL TESTING OFFICER"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '13px',
      fontWeight: 700,
      color: '#0f172a',
      marginTop: '4px'
    }
  }, "Luca Bellini (Senior Analyst)"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#059669',
      marginTop: '2px'
    }
  }, "\u2713 Electronically Signed \xB7 ", data.sample.testDate, " \xB7 10:24 CET"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#94a3b8',
      marginTop: '4px',
      fontFamily: 'monospace'
    }
  }, "SHA256: 8f4a21...b83e")), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '12px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b'
    }
  }, "QA AUTHORIZED DISPOSITION"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '13px',
      fontWeight: 700,
      color: '#0f172a',
      marginTop: '4px'
    }
  }, "Elena Rossi (Head of Quality)"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: released ? '#059669' : rejected ? '#dc2626' : '#d97706',
      marginTop: '2px'
    }
  }, released ? '✓ Legally Binding 21 CFR Part 11 Release' : rejected ? '✕ Batch Disposition: Condemned / Rejected' : '⌛ Pending Final QA Electronic Signature'), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      color: '#94a3b8',
      marginTop: '4px',
      fontFamily: 'monospace'
    }
  }, "ISO 22716 Cosmetics GMP Certified"))))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setReportModal(false)
  }, "Close"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => window.cleanPrint('quality-coa-report-sheet', data.sample.coaFilename || `COA-${data.sample.sampleNumber}.pdf`)
  }, "\uD83D\uDDA8\uFE0F Clean Print (\u0637\u0628\u0627\u0639\u0629)"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "file",
    onClick: () => window.downloadReportPdf('quality-coa-report-sheet', data.sample.coaFilename || `COA-${data.sample.sampleNumber}.pdf`)
  }, "\uD83D\uDCE5 Download Official PDF (\u062A\u062D\u0645\u064A\u0644 \u062A\u0642\u0631\u064A\u0631 PDF)")))));
}

// Traceability Component (Forward & Backward Genealogy, Barcode Scanner, Recall Center, Dossier)
function Traceability({
  notify,
  onOpenScanner,
  navigate
}) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedLot, setSelectedLot] = useState('FG-250415-A');
  const [direction, setDirection] = useState('backward'); // 'backward' or 'forward'

  // Modals
  const [activeNode, setActiveNode] = useState(null);
  const [recallModal, setRecallModal] = useState(false);
  const [barcodeModal, setBarcodeModal] = useState(false);
  const [dossierModal, setDossierModal] = useState(false);
  const [quarantined, setQuarantined] = useState(false);
  const [barcodeInput, setBarcodeInput] = useState('');
  const [scanStatus, setScanStatus] = useState('');
  const [cameraActive, setCameraActive] = useState(false);
  const traceVideoRef = useRef(null);
  const traceStreamRef = useRef(null);
  const traceIntervalRef = useRef(null);
  const stopTraceCamera = () => {
    if (traceStreamRef.current) {
      traceStreamRef.current.getTracks().forEach(t => t.stop());
      traceStreamRef.current = null;
    }
    if (traceIntervalRef.current) {
      clearInterval(traceIntervalRef.current);
      traceIntervalRef.current = null;
    }
    setCameraActive(false);
  };
  const startTraceCamera = () => {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      alert('Camera API is not supported in this browser.');
      return;
    }
    setScanStatus('Initializing camera...');
    navigator.mediaDevices.getUserMedia({
      video: {
        facingMode: 'environment',
        width: {
          ideal: 1280
        }
      }
    }).then(stream => {
      traceStreamRef.current = stream;
      if (traceVideoRef.current) {
        traceVideoRef.current.srcObject = stream;
        traceVideoRef.current.play();
      }
      setCameraActive(true);
      setScanStatus('Camera active · Align code in viewfinder');
      const frameCanvas = document.createElement('canvas');
      traceIntervalRef.current = setInterval(() => {
        if (traceVideoRef.current && traceVideoRef.current.readyState >= 2) {
          if ('BarcodeDetector' in window) {
            if (!window.__traceDetector) {
              try {
                window.__traceDetector = new window.BarcodeDetector({
                  formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix']
                });
              } catch (e) {}
            }
            if (window.__traceDetector) {
              window.__traceDetector.detect(traceVideoRef.current).then(barcodes => {
                if (barcodes.length > 0 && barcodes[0].rawValue) {
                  stopTraceCamera();
                  handleScanBarcode(barcodes[0].rawValue);
                }
              }).catch(() => {});
            }
          } else if (window.jsQR) {
            const v = traceVideoRef.current;
            frameCanvas.width = v.videoWidth || 640;
            frameCanvas.height = v.videoHeight || 480;
            const ctx = frameCanvas.getContext('2d');
            ctx.drawImage(v, 0, 0, frameCanvas.width, frameCanvas.height);
            const imgData = ctx.getImageData(0, 0, frameCanvas.width, frameCanvas.height);
            const code = window.jsQR(imgData.data, imgData.width, imgData.height, {
              inversionAttempts: 'dontInvert'
            });
            if (code && code.data) {
              stopTraceCamera();
              handleScanBarcode(code.data);
            }
          }
        }
      }, 250);
    }).catch(err => {
      alert('Camera permission denied or camera unavailable.');
      setCameraActive(false);
    });
  };
  const handleTraceFileUpload = e => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    setScanStatus('Scanning document/image...');
    window.scanFileForCode(file, scannedCode => {
      setScanStatus('Decoded: ' + scannedCode);
      stopTraceCamera();
      handleScanBarcode(scannedCode);
    }, errMsg => {
      alert(errMsg || 'Could not find a valid barcode or QR code in file.');
      setScanStatus('');
    });
  };
  const fetchTrace = query => {
    setLoading(true);
    fetch(`/api/v1/traceability?query=${encodeURIComponent(query)}`).then(res => res.json()).then(d => {
      setData(d);
      setLoading(false);
      if (d.record && d.record.finished_lot) {
        setSelectedLot(d.record.finished_lot);
      }
    }).catch(err => {
      console.error(err);
      setLoading(false);
    });
  };
  useEffect(() => {
    fetchTrace(selectedLot);
  }, [selectedLot]);
  const handleSearchSubmit = e => {
    if (e) e.preventDefault();
    if (searchQuery.trim()) {
      fetchTrace(searchQuery.trim());
      if (notify) notify(`Tracing entity: ${searchQuery.trim()}`);
    }
  };
  const handleScanBarcode = code => {
    let cleanCode = code;
    if (typeof code === 'string' && code.includes(':')) {
      const match = code.match(/(?:LOT|ITEM|BATCH|FORMULA|TRC):([^|;,\n\r]+)/i);
      if (match && match[1]) {
        cleanCode = match[1].trim();
      }
    }
    setBarcodeInput(cleanCode);
    setSearchQuery(cleanCode);
    fetchTrace(cleanCode);
    if (notify) notify(`📷 Barcode Scanned: ${cleanCode}`);
    stopTraceCamera();
    setBarcodeModal(false);
  };
  const handleNodeClick = nodeCode => {
    if (!data || !data.nodeDetails) return;
    const details = data.nodeDetails[nodeCode];
    if (details) {
      setActiveNode(details);
    } else {
      setActiveNode({
        code: nodeCode,
        type: 'System Node',
        title: nodeCode,
        status: 'Verified In System',
        fields: {
          'Entity Code': nodeCode,
          'Trace Status': 'Conforms to GMP Chain'
        }
      });
    }
  };
  const handleTriggerRecall = () => {
    if (!data || !data.record) return;
    fetch('/api/v1/traceability/recall-hold', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        lotNumber: data.record.finished_lot,
        reason: 'Critical Out-of-Specification Contamination Alert (Simulated / Regulatory Protocol)',
        authorizedBy: 'Elena Rossi (Head of QA)'
      })
    }).then(res => res.json()).then(resData => {
      setQuarantined(true);
      setRecallModal(false);
      if (notify) notify(resData.message);
    }).catch(err => {
      if (notify) notify('Recall trigger error: ' + err.message);
    });
  };
  if (!data && loading) {
    return /*#__PURE__*/React.createElement("div", {
      style: {
        padding: '40px',
        textAlign: 'center',
        color: '#64748b'
      }
    }, "Loading GMP Traceability Genealogy...");
  }
  const record = data && data.record || {};
  const stats = data && data.stats || {};
  const matchedEntity = data && data.matchedEntity || {};
  const rawMaterials = record.raw_materials || [];
  const deliveries = record.customer_deliveries || [];
  const recallAnalysis = data && data.recallAnalysis || {};
  const isNodeMatched = code => {
    if (!searchQuery) return false;
    return (code || '').toLowerCase().includes(searchQuery.toLowerCase().trim());
  };
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "page-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "eyebrow"
  }, "GMP TRACEABILITY MATRIX \xB7 FORWARD & BACKWARD GENEALOGY"), /*#__PURE__*/React.createElement("h1", null, "Full Lot Traceability Chain"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
      marginTop: '4px',
      flexWrap: 'wrap'
    }
  }, /*#__PURE__*/React.createElement("select", {
    style: {
      height: '32px',
      fontWeight: 'bold',
      fontSize: '12px',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      padding: '0 8px',
      background: 'white'
    },
    value: selectedLot,
    onChange: e => {
      setSelectedLot(e.target.value);
      setSearchQuery(e.target.value);
    }
  }, data && data.allRecords && data.allRecords.map(r => /*#__PURE__*/React.createElement("option", {
    key: r.finished_lot,
    value: r.finished_lot
  }, r.finished_lot, " \u2014 ", r.product_name, " (", r.units, " units)"))), /*#__PURE__*/React.createElement(Status, {
    type: quarantined ? 'danger' : 'approved'
  }, quarantined ? '🚨 Emergency Quarantine Recall Active' : 'GMP Certified Audit Chain'), matchedEntity.type && /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      background: '#e0e7ff',
      color: '#4338ca',
      padding: '3px 8px',
      borderRadius: '4px',
      fontWeight: 600
    }
  }, "Active Trace: ", matchedEntity.type))), /*#__PURE__*/React.createElement("div", {
    className: "header-actions"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "search",
    onClick: () => setBarcodeModal(true)
  }, "\uD83D\uDCF7 Scan Barcode (\u0645\u0633\u062D \u0627\u0644\u0628\u0627\u0631\u0643\u0648\u062F)"), /*#__PURE__*/React.createElement(Button, {
    variant: "danger",
    icon: "alert",
    onClick: () => setRecallModal(true)
  }, "\uD83D\uDEA8 Simulate Recall (\u0645\u062D\u0627\u0643\u0627\u0629 \u0633\u062D\u0628 \u0627\u0644\u0645\u0646\u062A\u062C)"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "file",
    onClick: () => setDossierModal(true)
  }, "\uD83D\uDCD1 Official Dossier (\u0645\u0644\u0641 \u0627\u0644\u062A\u062A\u0628\u0639)"))), /*#__PURE__*/React.createElement("div", {
    className: "section-card",
    style: {
      marginBottom: '14px',
      padding: '12px 16px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      gap: '14px',
      flexWrap: 'wrap'
    }
  }, /*#__PURE__*/React.createElement("form", {
    onSubmit: handleSearchSubmit,
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px',
      flex: 1,
      minWidth: '320px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      position: 'relative',
      flex: 1
    }
  }, /*#__PURE__*/React.createElement("input", {
    type: "text",
    placeholder: "\uD83D\uDD0D Search or scan any Barcode, Lot #, PO, MO, or Customer (e.g. GLY-8821-IT, NIA-24091, FG-250415-A)...",
    value: searchQuery,
    onChange: e => setSearchQuery(e.target.value),
    style: {
      width: '100%',
      height: '36px',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      padding: '0 12px',
      fontSize: '11px',
      background: '#f8fafc'
    }
  }), searchQuery && /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => {
      setSearchQuery('');
      fetchTrace(selectedLot);
    },
    style: {
      position: 'absolute',
      right: '8px',
      top: '9px',
      background: 'none',
      border: 'none',
      color: '#94a3b8',
      cursor: 'pointer',
      fontWeight: 'bold'
    }
  }, "\u2715")), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    type: "submit",
    style: {
      height: '36px',
      fontSize: '11px'
    }
  }, "Search")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px',
      background: '#f1f5f9',
      padding: '3px',
      borderRadius: '8px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => setDirection('backward'),
    style: {
      padding: '6px 12px',
      fontSize: '11px',
      fontWeight: 600,
      borderRadius: '6px',
      border: 'none',
      background: direction === 'backward' ? 'white' : 'transparent',
      color: direction === 'backward' ? '#1e293b' : '#64748b',
      boxShadow: direction === 'backward' ? '0 1px 3px rgba(0,0,0,0.1)' : 'none',
      cursor: 'pointer'
    }
  }, "\u2B05\uFE0F Backward Tracing (\u0645\u0646 \u0627\u0644\u0633\u0648\u0642 \u0644\u0644\u0645\u0648\u0631\u062F)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => setDirection('forward'),
    style: {
      padding: '6px 12px',
      fontSize: '11px',
      fontWeight: 600,
      borderRadius: '6px',
      border: 'none',
      background: direction === 'forward' ? 'white' : 'transparent',
      color: direction === 'forward' ? '#1e293b' : '#64748b',
      boxShadow: direction === 'forward' ? '0 1px 3px rgba(0,0,0,0.1)' : 'none',
      cursor: 'pointer'
    }
  }, "\u27A1\uFE0F Forward Tracing (\u0645\u0646 \u0627\u0644\u0645\u0627\u062F\u0629 \u0644\u0644\u0623\u0633\u0648\u0627\u0642)"))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '6px',
      marginTop: '10px',
      flexWrap: 'wrap'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      textTransform: 'uppercase'
    }
  }, "Quick Scan Test:"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('FG-250415-A')
  }, "\uD83C\uDFF7\uFE0F FG-250415-A (Cream)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('GLY-8821-IT')
  }, "\uD83C\uDFF7\uFE0F GLY-8821-IT (Glycerin - Shared)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('NIA-24091')
  }, "\uD83C\uDFF7\uFE0F NIA-24091 (Niacinamide)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('PO-2025-0189')
  }, "\uD83C\uDFF7\uFE0F PO-2025-0189 (Supplier)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('DN-2025-1184')
  }, "\uD83C\uDFF7\uFE0F DN-2025-1184 (Customer)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('FG-250398-B')
  }, "\uD83C\uDFF7\uFE0F FG-250398-B (Serum)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('FG-250416-C')
  }, "\uD83C\uDFF7\uFE0F FG-250416-C (Micellar)"))), /*#__PURE__*/React.createElement("div", {
    className: "trace-stats-grid"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-stat-card"
  }, /*#__PURE__*/React.createElement("span", null, "Traced Raw Materials"), /*#__PURE__*/React.createElement("strong", null, stats.materialsTraced || rawMaterials.length, " Active Lots"), /*#__PURE__*/React.createElement("small", null, "European Pharmacopoeia Grade")), /*#__PURE__*/React.createElement("div", {
    className: "trace-stat-card"
  }, /*#__PURE__*/React.createElement("span", null, "Production Order (MO)"), /*#__PURE__*/React.createElement("strong", null, record.production_order || 'MO-2025-0415'), /*#__PURE__*/React.createElement("small", null, "Cleanroom Suite Grade D")), /*#__PURE__*/React.createElement("div", {
    className: "trace-stat-card"
  }, /*#__PURE__*/React.createElement("span", null, "Packaged Commercial Units"), /*#__PURE__*/React.createElement("strong", null, stats.finishedUnits || '18,400', " Units"), /*#__PURE__*/React.createElement("small", null, "Expiry: 36 Months Stability")), /*#__PURE__*/React.createElement("div", {
    className: "trace-stat-card"
  }, /*#__PURE__*/React.createElement("span", null, "Customer Deliveries"), /*#__PURE__*/React.createElement("strong", null, stats.customersImpacted || deliveries.length, " Destinations"), /*#__PURE__*/React.createElement("small", null, "Delivered & In-Transit")), /*#__PURE__*/React.createElement("div", {
    className: "trace-stat-card"
  }, /*#__PURE__*/React.createElement("span", null, "Batch Commercial Value"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#059669'
    }
  }, stats.batchValueEur || '€ 460,000'), /*#__PURE__*/React.createElement("small", null, "Full Chain Audited & Locked"))), /*#__PURE__*/React.createElement("div", {
    className: "section-card trace-canvas",
    style: {
      padding: 0,
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-toolbar"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      color: '#1e293b'
    }
  }, "Genealogy Matrix: ", record.product_name), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "(Click on ANY card below for deep lot inspection & attached COA)")), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      fontWeight: 600,
      color: '#4f46e5'
    }
  }, "Mode: ", direction === 'backward' ? 'Market ➔ Supply Chain (Reverse Audit)' : 'Supply Chain ➔ Market (Forward Distribution)')), /*#__PURE__*/React.createElement("div", {
    className: "trace-map",
    style: {
      minHeight: '440px'
    }
  }, /*#__PURE__*/React.createElement("svg", {
    viewBox: "0 0 1200 440",
    preserveAspectRatio: "none"
  }, /*#__PURE__*/React.createElement("path", {
    d: "M105 220 C150 220 150 85 220 85 M105 220 C150 220 150 355 220 355 M315 85 C355 85 360 220 420 220 M315 355 C355 355 360 220 420 220 M515 220H620 M715 220H820 M915 220 C970 220 965 85 1020 85 M915 220 C970 220 965 355 1020 355"
  })), /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-0 node-y-1 ${isNodeMatched(record.supplier_po) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(record.supplier_po),
    title: "Click to view Supplier PO Details & Audit Slip"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "SUPPLIER PO"), /*#__PURE__*/React.createElement("strong", null, record.supplier_po), /*#__PURE__*/React.createElement("p", null, record.supplier_name ? record.supplier_name.split('&')[0] : 'Supplier'))), rawMaterials.length > 0 && /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-1 node-y-0 ${isNodeMatched(rawMaterials[0].lot) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(rawMaterials[0].lot),
    title: "Click to inspect Raw Material Lot & Test Specs"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "RAW LOT \xB7 INGREDIENT"), /*#__PURE__*/React.createElement("strong", null, rawMaterials[0].lot), /*#__PURE__*/React.createElement("p", null, rawMaterials[0].name ? rawMaterials[0].name.split('(')[0] : 'Raw Lot', " (", rawMaterials[0].qty, ")"))), rawMaterials.length > 1 && /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-1 node-y-2 ${isNodeMatched(rawMaterials[1].lot) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(rawMaterials[1].lot),
    title: "Click to inspect Raw Material Lot & Test Specs"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "boxes"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "RAW LOT \xB7 INGREDIENT"), /*#__PURE__*/React.createElement("strong", null, rawMaterials[1].lot), /*#__PURE__*/React.createElement("p", null, rawMaterials[1].name ? rawMaterials[1].name.split('(')[0] : 'Raw Lot', " (", rawMaterials[1].qty, ")"))), /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-2 node-y-1 ${isNodeMatched(record.production_order) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(record.production_order),
    title: "Click to view Production Order & eBMR electronic record"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "scale"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "PRODUCTION MO"), /*#__PURE__*/React.createElement("strong", null, record.production_order), /*#__PURE__*/React.createElement("p", null, "Line L01 \xB7 1,000 kg Batch"))), /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-3 node-y-1 ${isNodeMatched(record.bulk_batch) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(record.bulk_batch),
    title: "Click to view Bulk Batch & Tank QA parameters"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "shield"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "BULK BATCH (TANK)"), /*#__PURE__*/React.createElement("strong", null, record.bulk_batch), /*#__PURE__*/React.createElement("p", null, "QA Approved Base"))), /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-4 node-y-1 ${quarantined ? 'quarantined' : ''} ${isNodeMatched(record.finished_lot) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(record.finished_lot),
    title: "Click to view Commercial Finished Lot Specifications"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "shield"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "FINISHED LOT (COMMERCIAL)"), /*#__PURE__*/React.createElement("strong", null, record.finished_lot), /*#__PURE__*/React.createElement("p", null, stats.finishedUnits || '18,400', " units ", quarantined ? '⚠️ QUARANTINE' : '✓ Released'))), deliveries.length > 0 && /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-5 node-y-0 ${isNodeMatched(deliveries[0].doc) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(deliveries[0].doc),
    title: "Click to view Delivery Note & Courier Dispatch"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "arrow"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "OUTBOUND DELIVERY"), /*#__PURE__*/React.createElement("strong", null, deliveries[0].doc), /*#__PURE__*/React.createElement("p", null, deliveries[0].customer, " (", deliveries[0].qty, ")"))), deliveries.length > 1 && /*#__PURE__*/React.createElement("div", {
    className: `trace-node node-col-5 node-y-2 ${isNodeMatched(deliveries[1].doc) ? 'matched' : ''}`,
    onClick: () => handleNodeClick(deliveries[1].doc),
    title: "Click to view Delivery Note & Courier Dispatch"
  }, /*#__PURE__*/React.createElement("div", {
    className: "trace-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "arrow"
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("small", null, "OUTBOUND DELIVERY"), /*#__PURE__*/React.createElement("strong", null, deliveries[1].doc), /*#__PURE__*/React.createElement("p", null, deliveries[1].customer, " (", deliveries[1].qty, ")"))))), activeNode && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setActiveNode(null)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '580px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#4f46e5',
      textTransform: 'uppercase'
    }
  }, activeNode.type), /*#__PURE__*/React.createElement("h2", {
    style: {
      fontSize: '15px'
    }
  }, activeNode.code, " \xB7 ", activeNode.title)), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setActiveNode(null)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#ecfdf5',
      border: '1px solid #a7f3d0',
      borderRadius: '6px',
      padding: '10px 14px',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#065f46'
    }
  }, "Status: ", activeNode.status), /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '10px',
      color: '#047857',
      fontWeight: 600
    }
  }, "GMP 21 CFR Part 11 Compliant \u2713")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr',
      gap: '8px',
      background: '#f8fafc',
      padding: '12px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0'
    }
  }, activeNode.fields && Object.entries(activeNode.fields).map(([k, v]) => /*#__PURE__*/React.createElement("div", {
    key: k,
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      padding: '4px 0',
      borderBottom: '1px solid #f1f5f9',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#64748b',
      fontWeight: 600
    }
  }, k, ":"), /*#__PURE__*/React.createElement("strong", {
    style: {
      color: '#0f172a',
      textAlign: 'right',
      maxWidth: '340px'
    }
  }, v)))), activeNode.coaAvailable && /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      background: '#eef2ff',
      padding: '10px 14px',
      borderRadius: '6px',
      border: '1px solid #c7d2fe'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#3730a3'
    }
  }, "Official Attached Document:"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#4338ca',
      fontFamily: 'monospace'
    }
  }, activeNode.coaFilename)), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "file",
    onClick: () => notify(`Opening ${activeNode.coaFilename}...`)
  }, "View Document"))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer",
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setActiveNode(null)
  }, "Close"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px'
    }
  }, activeNode.type === 'Supplier Purchase Order' && navigate && /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "file",
    onClick: () => {
      setActiveNode(null);
      navigate('procurement');
    }
  }, "Open in Procurement \u2197"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "search",
    onClick: () => {
      setSearchQuery(activeNode.code);
      fetchTrace(activeNode.code);
      setActiveNode(null);
    }
  }, "Focus Trace on this Node"))))), barcodeModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => {
      stopTraceCamera();
      setBarcodeModal(false);
    }
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '540px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 20
  }), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Industrial Barcode & QR Scanner (\u0645\u0633\u062D \u0627\u0644\u0628\u0627\u0631\u0643\u0648\u062F)"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Optical Image (PNG/JPG), PDF Document & Camera Integration"))), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => {
      stopTraceCamera();
      setBarcodeModal(false);
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      height: '170px',
      background: '#0f172a',
      borderRadius: '8px',
      position: 'relative',
      overflow: 'hidden',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center'
    }
  }, cameraActive ? /*#__PURE__*/React.createElement("video", {
    ref: traceVideoRef,
    autoPlay: true,
    playsInline: true,
    muted: true,
    style: {
      width: '100%',
      height: '100%',
      objectFit: 'cover'
    }
  }) : /*#__PURE__*/React.createElement("div", {
    style: {
      border: '2px dashed #38bdf8',
      width: '70%',
      height: '70%',
      borderRadius: '6px',
      display: 'flex',
      flexDirection: 'column',
      alignItems: 'center',
      justifyContent: 'center'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#94a3b8',
      fontSize: '10px',
      textTransform: 'uppercase',
      letterSpacing: '1px'
    }
  }, scanStatus || 'Align Barcode / QR In Target'), /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#38bdf8',
      fontSize: '14px',
      fontWeight: 'bold',
      fontFamily: 'monospace',
      marginTop: '4px'
    }
  }, "||| | |||| | ||| |||||")), /*#__PURE__*/React.createElement("div", {
    style: {
      position: 'absolute',
      top: '50%',
      left: '10%',
      right: '10%',
      height: '2px',
      background: '#ef4444',
      boxShadow: '0 0 10px #ef4444'
    }
  })), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px',
      flexWrap: 'wrap',
      justifyContent: 'center',
      background: '#f8fafc',
      padding: '10px',
      borderRadius: '8px',
      border: '1px solid #e2e8f0'
    }
  }, !cameraActive ? /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: startTraceCamera,
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
      padding: '7px 14px',
      fontSize: '11px',
      fontWeight: 600,
      background: '#4f46e5',
      color: 'white',
      border: 'none',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\uD83D\uDCF7 Start Camera (\u062A\u0634\u063A\u064A\u0644 \u0627\u0644\u0643\u0627\u0645\u064A\u0631\u0627)") : /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: stopTraceCamera,
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
      padding: '7px 14px',
      fontSize: '11px',
      fontWeight: 600,
      background: '#dc2626',
      color: 'white',
      border: 'none',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\u23F9\uFE0F Stop Camera"), /*#__PURE__*/React.createElement("input", {
    type: "file",
    id: "trace-image-input",
    style: {
      display: 'none'
    },
    accept: "image/*",
    onChange: handleTraceFileUpload
  }), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => document.getElementById('trace-image-input').click(),
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
      padding: '7px 14px',
      fontSize: '11px',
      fontWeight: 600,
      background: 'white',
      color: '#1e293b',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\uD83D\uDDBC\uFE0F Scan Image (\u0645\u0633\u062D \u0635\u0648\u0631\u0629 \u0643\u0648\u062F)"), /*#__PURE__*/React.createElement("input", {
    type: "file",
    id: "trace-pdf-input",
    style: {
      display: 'none'
    },
    accept: "application/pdf",
    onChange: handleTraceFileUpload
  }), /*#__PURE__*/React.createElement("button", {
    type: "button",
    onClick: () => document.getElementById('trace-pdf-input').click(),
    style: {
      display: 'inline-flex',
      alignItems: 'center',
      gap: '6px',
      padding: '7px 14px',
      fontSize: '11px',
      fontWeight: 600,
      background: 'white',
      color: '#1e293b',
      border: '1px solid #cbd5e1',
      borderRadius: '6px',
      cursor: 'pointer'
    }
  }, "\uD83D\uDCC4 Scan PDF (\u0645\u0633\u062D \u0645\u0646 \u0645\u0644\u0641 PDF)")), scanStatus && /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#4f46e5',
      fontWeight: 600,
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("span", {
    className: "status-dot"
  }), " ", scanStatus), /*#__PURE__*/React.createElement("div", {
    className: "form-field"
  }, /*#__PURE__*/React.createElement("label", null, "Manual Barcode Input / \u0623\u062F\u062E\u0644 \u0643\u0648\u062F \u0627\u0644\u0628\u0627\u0631\u0643\u0648\u062F \u064A\u062F\u0648\u064A\u0627\u064B"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement("input", {
    value: barcodeInput,
    onChange: e => setBarcodeInput(e.target.value),
    placeholder: "Scan or type barcode (e.g. FG-250415-A)",
    autoFocus: true,
    onKeyDown: e => {
      if (e.key === 'Enter') handleScanBarcode(barcodeInput);
    }
  }), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    onClick: () => handleScanBarcode(barcodeInput)
  }, "Scan"))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#64748b',
      textTransform: 'uppercase',
      marginBottom: '6px'
    }
  }, "Or click a test barcode to simulate scanning:"), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('FG-250415-A')
  }, "Cream (FG-250415-A)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('GLY-8821-IT')
  }, "Glycerin (GLY-8821-IT)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('NIA-24091')
  }, "Niacinamide (NIA-24091)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('PO-2025-0189')
  }, "Supplier PO-2025-0189"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('FG-250398-B')
  }, "Serum (FG-250398-B)"), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "barcode-pill",
    onClick: () => handleScanBarcode('FG-250416-C')
  }, "Micellar (FG-250416-C)")))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => {
      stopTraceCamera();
      setBarcodeModal(false);
    }
  }, "Close")))), recallModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setRecallModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '640px'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header",
    style: {
      background: '#fef2f2'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "alert",
    size: 20
  }), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", {
    style: {
      color: '#991b1b'
    }
  }, "\uD83D\uDEA8 Emergency Product Recall & Risk Assessment Center"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#b91c1c'
    }
  }, "ISO 22716 & EU Cosmetics Regulation (EC) No 1223/2009 Article 25 Protocol"))), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setRecallModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    id: "recall-notice-report-sheet",
    style: {
      display: 'flex',
      flexDirection: 'column',
      gap: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#fff1f2',
      border: '1px solid #fecdd3',
      borderRadius: '8px',
      padding: '12px',
      fontSize: '11px',
      color: '#9f1239'
    }
  }, /*#__PURE__*/React.createElement("strong", null, "EMERGENCY RECALL PROTOCOL SIMULATION:"), /*#__PURE__*/React.createElement("div", {
    style: {
      marginTop: '4px',
      lineHeight: 1.4
    }
  }, "Target Lot: ", /*#__PURE__*/React.createElement("strong", null, record.finished_lot), " (", record.product_name, "). Risk Classification: ", /*#__PURE__*/React.createElement("strong", null, recallAnalysis.riskScore || 'Critical Class I'), ".")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(3, 1fr)',
      gap: '10px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '10px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0',
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "UNITS IN MARKET"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: '#dc2626'
    }
  }, recallAnalysis.totalUnitsAtRisk || '18,400')), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '10px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0',
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "RETAIL EXPOSURE"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: '#dc2626'
    }
  }, recallAnalysis.retailExposureEur || '€ 460,000')), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '10px',
      borderRadius: '6px',
      border: '1px solid #e2e8f0',
      textAlign: 'center'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      fontSize: '9px',
      fontWeight: 700,
      color: '#64748b',
      display: 'block'
    }
  }, "AFFECTED CLIENTS"), /*#__PURE__*/React.createElement("strong", {
    style: {
      fontSize: '16px',
      color: '#dc2626'
    }
  }, deliveries.length, " Wholesalers"))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#1e293b',
      marginBottom: '6px'
    }
  }, "Emergency Customer Recall Roster (Wholesalers to notify):"), /*#__PURE__*/React.createElement("div", {
    style: {
      border: '1px solid #e2e8f0',
      borderRadius: '6px',
      overflow: 'hidden'
    }
  }, /*#__PURE__*/React.createElement("table", {
    className: "data-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Customer Hub"), /*#__PURE__*/React.createElement("th", null, "Units"), /*#__PURE__*/React.createElement("th", null, "Emergency Contact Phone"), /*#__PURE__*/React.createElement("th", null, "Official Regulatory Email"))), /*#__PURE__*/React.createElement("tbody", null, recallAnalysis.customerContacts && recallAnalysis.customerContacts.map((c, idx) => /*#__PURE__*/React.createElement("tr", {
    key: idx
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, c.customer)), /*#__PURE__*/React.createElement("td", null, c.qty), /*#__PURE__*/React.createElement("td", {
    style: {
      fontFamily: 'monospace',
      color: '#0369a1'
    }
  }, c.phone), /*#__PURE__*/React.createElement("td", {
    style: {
      fontFamily: 'monospace',
      color: '#4f46e5'
    }
  }, c.email))))))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#1e293b',
      marginBottom: '6px'
    }
  }, "Regulatory Compliance Checklist (AIFA & EU Portal):"), /*#__PURE__*/React.createElement("div", {
    style: {
      background: '#f8fafc',
      padding: '10px',
      borderRadius: '6px',
      fontSize: '10px',
      display: 'flex',
      flexDirection: 'column',
      gap: '6px'
    }
  }, recallAnalysis.actionPlan && recallAnalysis.actionPlan.map((step, idx) => /*#__PURE__*/React.createElement("div", {
    key: idx,
    style: {
      display: 'flex',
      alignItems: 'flex-start',
      gap: '6px'
    }
  }, /*#__PURE__*/React.createElement("span", {
    style: {
      color: '#059669',
      fontWeight: 'bold'
    }
  }, "\u2713"), /*#__PURE__*/React.createElement("span", null, step)))))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer",
    style: {
      background: '#fef2f2'
    }
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setRecallModal(false)
  }, "Cancel"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => window.cleanPrint('recall-notice-report-sheet', `Emergency-Recall-Notice-${record.finished_lot}.pdf`)
  }, "\uD83D\uDDA8\uFE0F Clean Print"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "file",
    onClick: () => window.downloadReportPdf('recall-notice-report-sheet', `Emergency-Recall-Notice-${record.finished_lot}.pdf`)
  }, "\uD83D\uDCE5 Download Notice PDF"), /*#__PURE__*/React.createElement(Button, {
    variant: "danger",
    icon: "alert",
    onClick: handleTriggerRecall
  }, "\uD83D\uDD12 Execute Immediate Quarantine Hold")))), dossierModal && /*#__PURE__*/React.createElement("div", {
    className: "modal-overlay",
    onClick: () => setDossierModal(false)
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal",
    style: {
      maxWidth: '880px',
      maxHeight: '92vh'
    },
    onClick: e => e.stopPropagation()
  }, /*#__PURE__*/React.createElement("div", {
    className: "modal-header"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '8px'
    }
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "file",
    size: 20
  }), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("h2", null, "Official GMP Certificate of Genealogy & Traceability Audit Dossier"), /*#__PURE__*/React.createElement("p", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, "Beauty Italy Manufacturing Plant \xB7 Compliant with 21 CFR Part 11 & ISO 22716"))), /*#__PURE__*/React.createElement("button", {
    className: "icon-button",
    onClick: () => setDossierModal(false)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "close"
  }))), /*#__PURE__*/React.createElement("div", {
    className: "modal-body",
    style: {
      background: '#f8fafc',
      padding: '20px'
    }
  }, /*#__PURE__*/React.createElement("div", {
    id: "traceability-dossier-report-sheet",
    className: "report-paper"
  }, /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      justifyContent: 'space-between',
      borderBottom: '2px solid #0f172a',
      paddingBottom: '12px',
      marginBottom: '14px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '18px',
      fontWeight: 800,
      color: '#0f172a'
    }
  }, "Beauty Italy Factory S.p.A."), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      color: '#475569'
    }
  }, "Industrial Quality Oversight Division \xB7 Milan, Italy"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '11px',
      fontWeight: 700,
      color: '#4f46e5',
      marginTop: '4px'
    }
  }, "TRACEABILITY DOSSIER # TRC-2026-", record.finished_lot), /*#__PURE__*/React.createElement("div", {
    style: {
      fontSize: '10px',
      color: '#059669',
      fontWeight: 600,
      marginTop: '2px'
    }
  }, "ISO 22716 & 21 CFR Part 11 Validated Genealogy")), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'flex',
      alignItems: 'center',
      gap: '14px'
    }
  }, /*#__PURE__*/React.createElement(QRCodeImage, {
    text: `TRC:${record.finished_lot}|MO:${record.production_order}`,
    size: 68,
    showLabel: true,
    labelText: record.finished_lot
  }), /*#__PURE__*/React.createElement("div", {
    style: {
      textAlign: 'right',
      fontSize: '11px',
      color: '#334155'
    }
  }, /*#__PURE__*/React.createElement("div", null, "Genealogy Date: ", /*#__PURE__*/React.createElement("strong", null, new Date().toLocaleDateString())), /*#__PURE__*/React.createElement("div", null, "Compliance: ", /*#__PURE__*/React.createElement("strong", null, "ISO 22716 Certified")), /*#__PURE__*/React.createElement("div", null, "Audit Status: ", /*#__PURE__*/React.createElement("strong", {
    style: {
      color: quarantined ? '#dc2626' : '#059669'
    }
  }, quarantined ? 'QUARANTINED' : 'VERIFIED'))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: 'repeat(4, 1fr)',
      gap: '10px',
      background: '#f1f5f9',
      padding: '10px',
      borderRadius: '6px',
      fontSize: '11px',
      marginBottom: '16px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Finished Lot:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, record.finished_lot)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Product Name:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, record.product_name)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Production MO:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, record.production_order)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", null, "Bulk Batch:"), /*#__PURE__*/React.createElement("strong", {
    style: {
      display: 'block'
    }
  }, record.bulk_batch))), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      color: '#1e293b',
      marginBottom: '6px'
    }
  }, "1. Upstream Raw Material Ingredients Genealogy (Supplier \u2794 Bulk):"), /*#__PURE__*/React.createElement("table", {
    className: "report-table",
    style: {
      marginBottom: '16px'
    }
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Raw Material Lot"), /*#__PURE__*/React.createElement("th", null, "Ingredient Name"), /*#__PURE__*/React.createElement("th", null, "Supplier Vendor"), /*#__PURE__*/React.createElement("th", null, "Weighed Qty"), /*#__PURE__*/React.createElement("th", null, "Storage Location"), /*#__PURE__*/React.createElement("th", null, "COA Status"))), /*#__PURE__*/React.createElement("tbody", null, rawMaterials.map((r, i) => /*#__PURE__*/React.createElement("tr", {
    key: i
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, r.lot)), /*#__PURE__*/React.createElement("td", null, r.name), /*#__PURE__*/React.createElement("td", null, r.supplier || record.supplier_name), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, r.qty)), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '10px',
      color: '#64748b'
    }
  }, r.bin || 'Warehouse Zone A'), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#059669'
    }
  }, "Verified \u2713"))))), /*#__PURE__*/React.createElement("h3", {
    style: {
      fontSize: '12px',
      fontWeight: 700,
      color: '#1e293b',
      marginBottom: '6px'
    }
  }, "2. Downstream Outbound Distribution Genealogy (Bulk \u2794 Market):"), /*#__PURE__*/React.createElement("table", {
    className: "report-table"
  }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", null, /*#__PURE__*/React.createElement("th", null, "Delivery Note (DN)"), /*#__PURE__*/React.createElement("th", null, "Customer Recipient"), /*#__PURE__*/React.createElement("th", null, "Packaged Quantity"), /*#__PURE__*/React.createElement("th", null, "Carrier Tracking"), /*#__PURE__*/React.createElement("th", null, "Delivery Status"))), /*#__PURE__*/React.createElement("tbody", null, deliveries.map((d, i) => /*#__PURE__*/React.createElement("tr", {
    key: i
  }, /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, d.doc)), /*#__PURE__*/React.createElement("td", null, d.customer), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("strong", null, d.qty)), /*#__PURE__*/React.createElement("td", {
    style: {
      fontFamily: 'monospace',
      fontSize: '10px'
    }
  }, d.tracking || 'TRK-9812401'), /*#__PURE__*/React.createElement("td", {
    style: {
      fontSize: '10px',
      fontWeight: 700,
      color: '#059669'
    }
  }, d.status, " \u2713"))))), /*#__PURE__*/React.createElement("div", {
    style: {
      display: 'grid',
      gridTemplateColumns: '1fr 1fr',
      gap: '20px',
      marginTop: '20px',
      paddingTop: '14px',
      borderTop: '1px solid #e2e8f0',
      fontSize: '11px'
    }
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#64748b'
    }
  }, "WAREHOUSE & DISPENSING SUPERVISOR"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontWeight: 700,
      marginTop: '4px'
    }
  }, "Giulia Romano \xB7 WS-02 Signed")), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    style: {
      color: '#64748b'
    }
  }, "HEAD OF QUALITY AUDIT"), /*#__PURE__*/React.createElement("div", {
    style: {
      fontWeight: 700,
      marginTop: '4px'
    }
  }, "Elena Rossi \xB7 21 CFR Part 11 Certified"))))), /*#__PURE__*/React.createElement("div", {
    className: "modal-footer"
  }, /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    onClick: () => setDossierModal(false)
  }, "Close"), /*#__PURE__*/React.createElement(Button, {
    variant: "secondary",
    icon: "printer",
    onClick: () => window.cleanPrint('traceability-dossier-report-sheet', `Traceability-Dossier-${record.finished_lot}.pdf`)
  }, "\uD83D\uDDA8\uFE0F Clean Print (\u0637\u0628\u0627\u0639\u0629)"), /*#__PURE__*/React.createElement(Button, {
    variant: "primary",
    icon: "file",
    onClick: () => window.downloadReportPdf('traceability-dossier-report-sheet', `Traceability-Dossier-${record.finished_lot}.pdf`)
  }, "\uD83D\uDCE5 Download Official PDF (\u062A\u062D\u0645\u064A\u0644 \u0645\u0644\u0641 \u0627\u0644\u062A\u062A\u0628\u0639 PDF)")))));
}

// Root Application Shell (App Component, Sidebar, Topbar, Role Switcher, Route Dispatcher)
function App() {
  const [page, setPage] = useState('formulation'); // Default to formulation studio as requested by user
  const [role, setRole] = useState('Admin');
  const [roleOpen, setRoleOpen] = useState(false);
  const [toast, setToast] = useState('');
  const [omniboxOpen, setOmniboxOpen] = useState(false);
  const [scannerOpen, setScannerOpen] = useState(false);
  const [targetEntityId, setTargetEntityId] = useState(null);
  const notify = msg => {
    setToast(msg);
    setTimeout(() => setToast(''), 3500);
  };

  // Handle keyboard shortcut Ctrl+K / Cmd+K
  useEffect(() => {
    const handleKeyDown = e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setOmniboxOpen(prev => !prev);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, []);
  const handleOmniboxSelect = item => {
    if (item.target === 'formulation') {
      setTargetEntityId(item.payload);
      setPage('formulation');
    } else if (item.target === 'inventory') {
      setTargetEntityId(item.payload);
      setPage('inventory');
    } else if (item.target === 'dispensing') {
      setTargetEntityId(item.payload);
      setPage('dispensing');
    } else if (item.target === 'quality') {
      setPage('quality');
    } else if (item.target === 'procurement') {
      setTargetEntityId(item.payload);
      setPage('procurement');
    }
  };
  const handleNavigateFromScanner = (targetPage, targetId) => {
    setTargetEntityId(targetId);
    setPage(targetPage);
  };
  const content = {
    dashboard: /*#__PURE__*/React.createElement(Dashboard, {
      navigate: setPage,
      notify: notify,
      onOpenSearch: () => setOmniboxOpen(true),
      onOpenScanner: () => setScannerOpen(true)
    }),
    inventory: /*#__PURE__*/React.createElement(Inventory, {
      notify: notify,
      navigate: setPage,
      initialLotNumber: page === 'inventory' ? targetEntityId : null
    }),
    procurement: /*#__PURE__*/React.createElement(Procurement, {
      notify: notify,
      navigate: setPage,
      initialTarget: page === 'procurement' ? targetEntityId : null,
      onReceiveToWarehouse: () => setPage('inventory')
    }),
    formulation: /*#__PURE__*/React.createElement(Formulation, {
      activeCode: page === 'formulation' ? targetEntityId : 'FRM-SC-0042',
      notify: notify,
      onLaunchBatch: batchNum => {
        setTargetEntityId(batchNum);
        setPage('dispensing');
      },
      onOpenLot: lotNum => {
        setTargetEntityId(lotNum);
        setPage('inventory');
      }
    }),
    dispensing: /*#__PURE__*/React.createElement(Dispensing, {
      notify: notify,
      initialBatchNumber: page === 'dispensing' ? targetEntityId : null,
      onOpenScanner: () => setScannerOpen(true)
    }),
    quality: /*#__PURE__*/React.createElement(Quality, {
      notify: notify
    }),
    trace: /*#__PURE__*/React.createElement(Traceability, {
      notify: notify,
      navigate: setPage,
      onOpenScanner: () => setScannerOpen(true)
    })
  };
  return /*#__PURE__*/React.createElement("div", {
    className: "app-shell"
  }, /*#__PURE__*/React.createElement("aside", {
    className: "sidebar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "brand"
  }, /*#__PURE__*/React.createElement("div", {
    className: "brand-mark"
  }, "B"), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "Beauty Italy"), /*#__PURE__*/React.createElement("span", null, "Factory ERP"))), /*#__PURE__*/React.createElement("div", {
    className: "nav-section-label"
  }, role === 'Admin' ? 'ALL OPERATIONS' : `${role.toUpperCase()} VIEW`), /*#__PURE__*/React.createElement("nav", null, nav.map(item => /*#__PURE__*/React.createElement("button", {
    key: item.id,
    className: `nav-item ${page === item.id ? 'active' : ''}`,
    onClick: () => setPage(item.id)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: item.icon
  }), /*#__PURE__*/React.createElement("span", null, item.label)))), /*#__PURE__*/React.createElement("div", {
    className: "sidebar-spacer"
  }), /*#__PURE__*/React.createElement("div", {
    className: "compliance-card"
  }, /*#__PURE__*/React.createElement("div", {
    className: "compliance-icon"
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "shield",
    size: 16
  })), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, "GMP ISO 22716"), /*#__PURE__*/React.createElement("span", null, "MySQL Connected")), /*#__PURE__*/React.createElement(Status, {
    type: "approved"
  }, "Live"))), /*#__PURE__*/React.createElement("div", {
    className: "main-shell"
  }, /*#__PURE__*/React.createElement("header", {
    className: "topbar"
  }, /*#__PURE__*/React.createElement("div", {
    className: "search",
    onClick: () => setOmniboxOpen(true)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "search",
    size: 17
  }), /*#__PURE__*/React.createElement("input", {
    placeholder: "Search lots, batches, formulations in MySQL...",
    readOnly: true
  }), /*#__PURE__*/React.createElement("kbd", null, "Ctrl K")), /*#__PURE__*/React.createElement("button", {
    className: "btn-qr-scan",
    onClick: () => setScannerOpen(true)
  }, /*#__PURE__*/React.createElement(Icon, {
    name: "qr",
    size: 17
  }), /*#__PURE__*/React.createElement("span", null, "Scan QR / Barcode")), /*#__PURE__*/React.createElement("div", {
    className: "topbar-right"
  }, /*#__PURE__*/React.createElement("div", {
    className: "warehouse"
  }, /*#__PURE__*/React.createElement("span", {
    className: "warehouse-dot"
  }), /*#__PURE__*/React.createElement("span", null, "IT \xB7 Main Plant")), /*#__PURE__*/React.createElement("div", {
    className: "role-switcher"
  }, /*#__PURE__*/React.createElement("button", {
    className: "user-profile",
    onClick: () => setRoleOpen(!roleOpen)
  }, /*#__PURE__*/React.createElement("div", {
    className: "avatar"
  }, roleProfiles[role].initials), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("strong", null, role === 'Admin' ? 'Marco Conti' : role), /*#__PURE__*/React.createElement("span", null, "Active role \xB7 ", /*#__PURE__*/React.createElement("b", null, role)))), roleOpen && /*#__PURE__*/React.createElement("div", {
    className: "role-menu"
  }, /*#__PURE__*/React.createElement("div", {
    className: "role-menu-head"
  }, /*#__PURE__*/React.createElement("span", null, "SWITCH USER ROLE (RBAC)")), roles.map(r => /*#__PURE__*/React.createElement("button", {
    key: r,
    className: role === r ? 'active' : '',
    onClick: () => {
      setRole(r);
      setPage(roleProfiles[r].landing);
      setRoleOpen(false);
      notify(`Switched to ${r}`);
    }
  }, /*#__PURE__*/React.createElement("span", {
    className: "role-avatar"
  }, roleProfiles[r].initials), /*#__PURE__*/React.createElement("span", null, /*#__PURE__*/React.createElement("strong", null, r), /*#__PURE__*/React.createElement("small", null, roleProfiles[r].label)))))))), /*#__PURE__*/React.createElement("div", {
    className: "role-context"
  }, /*#__PURE__*/React.createElement("span", null, roleProfiles[role].label), /*#__PURE__*/React.createElement("p", null, roleProfiles[role].detail), /*#__PURE__*/React.createElement("b", null, "RBAC MYSQL ACTIVE")), /*#__PURE__*/React.createElement("main", null, content[page])), /*#__PURE__*/React.createElement(OmniboxModal, {
    isOpen: omniboxOpen,
    onClose: () => setOmniboxOpen(false),
    onSelectResult: handleOmniboxSelect
  }), /*#__PURE__*/React.createElement(QRScannerModal, {
    isOpen: scannerOpen,
    onClose: () => setScannerOpen(false),
    onNavigateEntity: handleNavigateFromScanner
  }), toast && /*#__PURE__*/React.createElement("div", {
    className: "toast"
  }, /*#__PURE__*/React.createElement("span", null, /*#__PURE__*/React.createElement(Icon, {
    name: "check",
    size: 15
  })), toast));
}
ReactDOM.createRoot(document.getElementById('root')).render(/*#__PURE__*/React.createElement(App, null));
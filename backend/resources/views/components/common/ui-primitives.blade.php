@verbatim
// Common UI Primitives Component
function Button({ children, variant = 'primary', icon, onClick, className = '', type = 'button', disabled = false, style }) {
  return (
    <button type={type} onClick={onClick} disabled={disabled} style={style} className={`btn btn-${variant} ${className}`}>
      {icon && <Icon name={icon} size={15}/>}
      <span>{children}</span>
    </button>
  );
}

function Status({ type, children }) {
  return (
    <span className={`status status-${type}`}>
      <span className="status-dot"/>
      {children}
    </span>
  );
}

function Loader({ text }) {
  return (
    <div style={{ padding: '48px 20px', textAlign: 'center', color: 'var(--slate-500)', fontSize: 13 }}>
      <div style={{ width: 28, height: 28, border: '3px solid var(--slate-200)', borderTopColor: 'var(--indigo)', borderRadius: '50%', margin: '0 auto 12px', animation: 'spin 0.8s linear infinite' }}/>
      <div>{text || 'Loading...'}</div>
      <style>{`@keyframes spin { to { transform: rotate(360deg); } }`}</style>
    </div>
  );
}

// High-Reliability QRCode renderer with auto-retry & industrial label support
function QRCodeImage({ text, size = 110, showLabel = false, labelText = '' }) {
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
            correctLevel: window.QRCode.CorrectLevel.M,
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

  return (
    <div style={{ display: 'inline-flex', flexDirection: 'column', alignItems: 'center', background: 'white', padding: '6px', borderRadius: '6px', border: '1px solid #e2e8f0', boxShadow: '0 1px 2px rgba(0,0,0,0.05)' }}>
      <div ref={containerRef} style={{ width: size, height: size, display: 'flex', alignItems: 'center', justifyContent: 'center' }} />
      {showLabel && (
        <span style={{ fontSize: '9px', fontWeight: 'bold', color: '#334155', fontFamily: 'monospace', marginTop: '4px', textAlign: 'center' }}>
          {labelText || text}
        </span>
      )}
    </div>
  );
}

// Convert live <canvas> elements (e.g. QR codes) inside a printable sheet into crisp <img> tags before cloning
function serializePrintableHtml(el) {
  const clone = el.cloneNode(true);
  const origCanvases = el.querySelectorAll('canvas');
  const cloneCanvases = clone.querySelectorAll('canvas');
  origCanvases.forEach((origCanvas, idx) => {
    const targetCanvas = cloneCanvases[idx];
    if (!targetCanvas || !targetCanvas.parentNode) return;
    try {
      const img = document.createElement('img');
      img.src = origCanvas.toDataURL('image/png');
      img.style.width = origCanvas.style.width || (origCanvas.width + 'px');
      img.style.height = origCanvas.style.height || (origCanvas.height + 'px');
      img.style.display = 'block';
      targetCanvas.parentNode.replaceChild(img, targetCanvas);
    } catch (e) {}
  });
  return clone.outerHTML;
}

function buildStandaloneDocumentHtml(el, title, withPrintToolbar = true) {
  const isArDoc = window.__ERP_LANG__ === 'ar';
  const bodyHtml = serializePrintableHtml(el);
  const originCss = window.location.origin + '/css/erp.css';
  return [
    '<!DOCTYPE html>',
    `<html lang="${isArDoc ? 'ar' : 'en'}" dir="${isArDoc ? 'rtl' : 'ltr'}"><head>`,
    '<meta charset="UTF-8">',
    '<title>' + title + '</title>',
    '<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">',
    `<link rel="stylesheet" href="${originCss}">`,
    '<style>',
    '@page { size: A4 portrait; margin: 10mm; }',
    'body { background: #f5f1ea !important; padding: 20px !important; margin: 0 !important; font-family: "Cairo", "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, sans-serif; color: #131014; -webkit-print-color-adjust: exact; print-color-adjust: exact; }',
    '.report-paper, .invoice-sheet-box { margin: 0 auto !important; box-shadow: 0 8px 30px rgba(19,16,20,0.08) !important; border: 1px solid #d1c9d3 !important; max-width: 820px; padding: 30px 34px; background: white !important; border-radius: 12px; }',
    '.report-table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 11.5px; }',
    '.report-table th, .report-table td { border: 1px solid #e6dfd6 !important; padding: 8px 10px; text-align: start; }',
    '.report-table th { background: #faf8f4 !important; font-weight: 700; color: #3c3440; }',
    '@media print {',
    '  .no-print { display: none !important; }',
    '  body { background: white !important; padding: 0 !important; }',
    '  .report-paper, .invoice-sheet-box { border: none !important; box-shadow: none !important; padding: 0 !important; max-width: 100% !important; border-radius: 0 !important; }',
    '}',
    '</style>',
    '</head><body>',
    withPrintToolbar ? [
      '<div class="no-print" style="max-width:820px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;padding:12px 18px;background:#ffffff;border:1px solid #e6dfd6;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.05);">',
      '  <div style="display:flex;align-items:center;gap:10px;">',
      '    <span style="font-size:18px;">📄</span>',
      '    <div>',
      '      <strong style="font-size:13px;color:#131014;display:block;">' + title + '</strong>',
      `      <small style="color:#756b78;font-size:11px;">${isArDoc ? 'فاتورة ووثيقة رسمية · بيوتي إيطالي فاكتوري ISO 22716' : 'Beauty Italy Factory Official Invoice · ISO 22716'}</small>`,
      '    </div>',
      '  </div>',
      '  <div style="display:flex;gap:8px;">',
      `    <button onclick="window.print()" style="padding:8px 16px;background:#131014;color:#f5f1ea;border:none;border-radius:7px;font-weight:700;font-size:12px;cursor:pointer;display:flex;align-items:center;gap:6px;">🖨️ ${isArDoc ? 'طباعة / حفظ PDF' : 'Print / Save PDF'}</button>`,
      `    <button onclick="window.close()" style="padding:8px 14px;background:#eee8df;color:#3c3440;border:none;border-radius:7px;font-weight:700;font-size:12px;cursor:pointer;">${isArDoc ? 'إغلاق' : 'Close'}</button>`,
      '  </div>',
      '</div>',
    ].join('\n') : '',
    bodyHtml,
    '</body></html>'
  ].join('\n');
}

// Direct Official PDF & Clean Print Export Engine (Generates isolated A4 PDF sheet without web UI)
window.downloadReportPdf = function(elementId, filename, isPrintAction) {
  const el = document.getElementById(elementId);
  if (!el) {
    alert('Report sheet not found: ' + elementId);
    return;
  }
  const title = filename ? filename.replace('.pdf', '') : (window.__ERP_LANG__ === 'ar' ? 'فاتورة المصنع الرسمية' : 'Official Factory Invoice');
  const printWindow = window.open('', '_blank', 'width=960,height=880');
  if (!printWindow) {
    window.print();
    return;
  }
  const htmlContent = buildStandaloneDocumentHtml(el, title, true);
  printWindow.document.write(htmlContent);
  printWindow.document.close();
  printWindow.focus();
  setTimeout(() => {
    printWindow.print();
  }, 450);
};

// Direct Download Self-Contained Invoice File (.html printable archive)
window.downloadInvoiceFile = function(elementId, filename) {
  const el = document.getElementById(elementId);
  if (!el) return;
  const title = filename ? filename.replace(/\.(pdf|html)$/i, '') : 'Invoice';
  const html = buildStandaloneDocumentHtml(el, title, false);
  const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = (title || 'Invoice') + '.html';
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  setTimeout(() => URL.revokeObjectURL(url), 1000);
};

window.cleanPrint = function(elementId, filename) {
  window.downloadReportPdf(elementId, filename, true);
};

// Luxury Beauty Italy Factory SVG Emblem (Self-contained for Print/PDF)
function FactoryLogoSvg({ size = 54 }) {
  return (
    <svg width={size} height={size} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" style={{ flexShrink: 0 }}>
      <defs>
        <linearGradient id="bifGoldGrad" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stopColor="#e8ca88"/>
          <stop offset="55%" stopColor="#b8893a"/>
          <stop offset="100%" stopColor="#8e6622"/>
        </linearGradient>
      </defs>
      <rect x="2" y="2" width="60" height="60" rx="14" fill="#131014" stroke="url(#bifGoldGrad)" strokeWidth="2.5"/>
      <rect x="7" y="7" width="50" height="50" rx="10" stroke="rgba(212,175,99,0.35)" strokeWidth="1"/>
      <path d="M21 18H35.5C40.2 18 43.5 20.6 43.5 24.8C43.5 27.6 41.8 29.8 39 30.8C42.5 31.8 44.5 34.4 44.5 37.8C44.5 42.6 40.8 45.5 35.2 45.5H21V18ZM27 29H34.2C36.6 29 38 27.8 38 25.8C38 23.8 36.6 22.7 34.2 22.7H27V29ZM27 40.8H34.8C37.5 40.8 39 39.5 39 37.2C39 34.9 37.5 33.6 34.8 33.6H27V40.8Z" fill="url(#bifGoldGrad)"/>
      <circle cx="48" cy="16" r="3" fill="#137a5b"/>
    </svg>
  );
}

// Unified Official A4 Invoice Sheet (Supports Purchase Invoices from Suppliers & Sales Invoices to Brands/Clients)
function OfficialInvoiceSheet({
  sheetId = 'official-invoice-sheet',
  mode = 'sales', // 'sales' | 'purchase'
  docNumber,
  docDate,
  dueDate,
  status,
  party = {}, // { name, brandName, code, contact, phone, email, address, taxNumber, paymentTerms }
  items = [], // [{ name, code, orderedQty, fulfilledQty, unit, unitPrice, totalPrice }]
  dispatches = [], // Optional delivery notes [{ dispatch_number, lot_number, quantity, unit, dispatched_at }]
  subtotal = 0,
  taxPercent = 0,
  taxAmount = 0,
  totalAmount = 0,
  paidAmount = 0,
  currency = '€',
  notes = '',
}) {
  const { L } = useLang();
  const isSales = mode === 'sales';
  const remainingAmt = Math.max(0, Math.round((Number(totalAmount || 0) - Number(paidAmount || 0)) * 100) / 100);
  const paymentBadge = Number(totalAmount) <= 0
    ? L('بدون قيمة', 'N/A')
    : (remainingAmt <= 0.01
      ? L('مدفوعة بالكامل ✓', 'PAID IN FULL ✓')
      : (Number(paidAmount) > 0 ? L('مدفوعة جزئياً (عربون)', 'PARTIALLY PAID') : L('مستحقة الدفع (آجل)', 'UNPAID / DUE')));

  return (
    <div id={sheetId} className="invoice-sheet-box" style={{ background: '#ffffff', color: '#131014', padding: '26px 28px', borderRadius: 12, border: '1px solid #d1c9d3' }}>
      {/* Header: Factory Crest Logo + Legal Info + Invoice QR */}
      <div className="inv-header-flex" style={{ paddingBottom: 18, borderBottom: '2px solid #131014' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}>
          <FactoryLogoSvg size={58}/>
          <div>
            <div style={{ fontSize: 19, fontWeight: 800, color: '#131014', letterSpacing: '-0.2px' }}>
              {L('مصنع بيوتي إيطالي لمستحضرات التجميل', 'BEAUTY ITALY FACTORY S.r.l.')}
            </div>
            <div style={{ fontSize: 11, fontWeight: 700, color: '#8e6622', letterSpacing: '0.8px', textTransform: 'uppercase', marginTop: 2 }}>
              {L('التصنيع للغير والعلامات التجارية الخاصة · ISO 22716 GMP', 'Contract & Private-Label Cosmetics Manufacturing · ISO 22716')}
            </div>
            <div style={{ fontSize: 11, color: '#574e5b', marginTop: 4 }}>
              Via dell&apos;Industria 42, 20138 Milano (MI), Italy · VAT: IT09841250154 · +39 02 8945 1100
            </div>
          </div>
        </div>

        <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}>
          <div style={{ textAlign: 'end' }}>
            <div style={{ display: 'inline-block', padding: '4px 10px', borderRadius: 6, background: isSales ? '#131014' : '#fbf5e8', color: isSales ? '#d4af63' : '#8e6622', border: '1px solid #b8893a', fontSize: 10.5, fontWeight: 800, letterSpacing: '0.6px' }}>
              {isSales ? L('فاتورة مبيعات وإذن تسليم', 'CLIENT TAX INVOICE') : L('فاتورة مشتريات / أمر توريد', 'SUPPLIER PURCHASE INVOICE')}
            </div>
            <div style={{ fontSize: 18, fontWeight: 800, color: '#131014', marginTop: 5, fontFamily: 'monospace' }}>{docNumber}</div>
            <div style={{ fontSize: 11, color: '#574e5b' }}>{L('التاريخ:', 'Date:')} <strong>{docDate || '-'}</strong></div>
            {dueDate && <div style={{ fontSize: 11, color: '#574e5b' }}>{L('الاستحقاق:', 'Due:')} <strong>{dueDate}</strong></div>}
          </div>
          <QRCodeImage text={`${isSales ? 'INV-SO' : 'INV-PO'}:${docNumber}`} size={76}/>
        </div>
      </div>

      {/* Parties Grid: Issuer / Recipient Details */}
      <div className="inv-parties-grid" style={{ marginTop: 16, marginBottom: 16 }}>
        <div style={{ padding: '12px 14px', borderRadius: 9, background: '#faf8f4', border: '1px solid #e6dfd6', fontSize: 12 }}>
          <div style={{ fontSize: 10, fontWeight: 800, color: '#8e6622', textTransform: 'uppercase', marginBottom: 5 }}>
            {isSales ? L('بيانات العميل / البراند (المُستلم)', 'BILL TO · CLIENT / BRAND') : L('بيانات المورد (الجهة الموردة)', 'VENDOR / SUPPLIER')}
          </div>
          <div style={{ fontSize: 14, fontWeight: 800, color: '#131014' }}>{party.name || '-'}</div>
          {party.brandName && party.brandName !== party.name && (
            <div style={{ fontSize: 11.5, fontWeight: 700, color: '#137a5b', marginTop: 2 }}>{L('البراند:', 'Brand:')} {party.brandName}</div>
          )}
          <div style={{ color: '#574e5b', marginTop: 4, lineHeight: 1.55 }}>
            {party.code && <div>{L('الكود:', 'Code:')} <code>{party.code}</code></div>}
            {party.contact && <div>{L('المسؤول:', 'Contact:')} {party.contact}</div>}
            {party.phone && <div>{L('الهاتف:', 'Phone:')} {party.phone}</div>}
            {party.address && <div>{L('العنوان:', 'Address:')} {party.address}</div>}
            {party.taxNumber && <div>{L('الرقم الضريبي:', 'Tax/VAT:')} {party.taxNumber}</div>}
          </div>
        </div>

        <div style={{ padding: '12px 14px', borderRadius: 9, background: '#faf8f4', border: '1px solid #e6dfd6', fontSize: 12, display: 'flex', flexDirection: 'column', justifyContent: 'space-between' }}>
          <div>
            <div style={{ fontSize: 10, fontWeight: 800, color: '#8e6622', textTransform: 'uppercase', marginBottom: 5 }}>
              {L('تفاصيل التنفيذ وشروط الفاتورة', 'FULFILLMENT & PAYMENT TERMS')}
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', padding: '3px 0' }}>
              <span style={{ color: '#574e5b' }}>{L('حالة الطلبية:', 'Order Status:')}</span>
              <strong>{status || '-'}</strong>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', padding: '3px 0' }}>
              <span style={{ color: '#574e5b' }}>{L('حالة السداد:', 'Payment Status:')}</span>
              <strong style={{ color: remainingAmt <= 0.01 ? '#0c5942' : '#97580a' }}>{paymentBadge}</strong>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', padding: '3px 0' }}>
              <span style={{ color: '#574e5b' }}>{L('شروط الدفع:', 'Terms:')}</span>
              <strong>{party.paymentTerms || 'Net 30 Days'}</strong>
            </div>
          </div>
          <div style={{ marginTop: 8, textAlign: 'end' }}>
            <span className="invoice-stamp">{L('معتمد · BEAUTY ITALY GMP', 'VERIFIED · BEAUTY ITALY GMP')}</span>
          </div>
        </div>
      </div>

      {/* Line Items Table */}
      <div className="table-wrap">
      <table className="report-table" style={{ width: '100%', borderCollapse: 'collapse', fontSize: 12 }}>
        <thead>
          <tr>
            <th>#</th>
            <th>{L('الصنف / المنتج', 'Product / Material')}</th>
            <th>{L('الكمية المطلوبة', 'Ordered Qty')}</th>
            <th>{isSales ? L('المُسلّم فعلياً', 'Delivered') : L('المُستلم بالمخزن', 'Received')}</th>
            <th>{L('المتبقي', 'Remaining')}</th>
            <th>{L('سعر الوحدة', 'Unit Price')}</th>
            <th>{L('الإجمالي', 'Line Total')}</th>
          </tr>
        </thead>
        <tbody>
          {items.map((it, idx) => {
            const ordQ = Number(it.orderedQty ?? it.quantity ?? 0);
            const fulQ = Number(it.fulfilledQty ?? 0);
            const remQ = Math.max(0, Math.round((ordQ - fulQ) * 1000) / 1000);
            const uPrice = Number(it.unitPrice ?? it.unit_price ?? 0);
            const lTotal = Number(it.totalPrice ?? it.total_price ?? (ordQ * uPrice));
            return (
              <tr key={idx}>
                <td>{idx + 1}</td>
                <td>
                  <strong>{it.name || it.item_name}</strong>
                  {it.code && <div style={{ fontSize: 10.5, color: '#756b78' }}>{it.code}</div>}
                </td>
                <td><strong>{ordQ.toLocaleString()} {it.unit}</strong></td>
                <td style={{ color: '#0c5942', fontWeight: 700 }}>{fulQ.toLocaleString()} {it.unit}</td>
                <td style={{ color: remQ > 0 ? '#97580a' : '#756b78', fontWeight: remQ > 0 ? 700 : 400 }}>{remQ.toLocaleString()} {it.unit}</td>
                <td>{currency}{uPrice.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                <td><strong>{currency}{lTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong></td>
              </tr>
            );
          })}
        </tbody>
      </table>
      </div>

      {/* Shipment / Lot Traceability Strip (for Sales Dispatches) */}
      {dispatches.length > 0 && (
        <div style={{ marginTop: 14, padding: '10px 12px', background: '#faf8f4', borderRadius: 8, border: '1px solid #e6dfd6', fontSize: 11.5 }}>
          <strong style={{ display: 'block', marginBottom: 6, color: '#3c3440' }}>
            {L('سجل دفعات التسليم وأرقام التشغيلات (Lots Dispatched):', 'Delivery Notes & Batch Lot Traceability:')}
          </strong>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
            {dispatches.map((d, i) => (
              <span key={i} style={{ padding: '4px 9px', background: '#ffffff', border: '1px solid #d1c9d3', borderRadius: 6 }}>
                <strong>{d.dispatch_number}</strong> · Lot <code>{d.lot_number}</code> · {Number(d.quantity).toLocaleString()} {d.unit} ({String(d.dispatched_at || '').slice(0, 10)})
              </span>
            ))}
          </div>
        </div>
      )}

      {/* Totals & Notes Footer */}
      <div className="inv-footer-flex" style={{ marginTop: 18 }}>
        <div style={{ flex: 1, minWidth: 220, fontSize: 11.5, color: '#574e5b' }}>
          {notes && (
            <div style={{ padding: '10px 12px', background: '#faf8f4', borderRadius: 8, border: '1px solid #e6dfd6', marginBottom: 10 }}>
              <strong style={{ color: '#131014', display: 'block', marginBottom: 2 }}>{L('ملاحظات الفاتورة:', 'Notes:')}</strong>
              {notes}
            </div>
          )}
          <div className="form-row-2" style={{ gap: 18, marginTop: 14 }}>
            <div style={{ borderTop: '1px dashed #9b919e', paddingTop: 6 }}>
              <strong style={{ fontSize: 11, color: '#131014' }}>{L('إدارة الحسابات والمبيعات', 'Finance & Accounts')}</strong>
              <div style={{ fontSize: 10, color: '#756b78' }}>Beauty Italy Factory ERP</div>
            </div>
            <div style={{ borderTop: '1px dashed #9b919e', paddingTop: 6 }}>
              <strong style={{ fontSize: 11, color: '#131014' }}>{isSales ? L('توقيع استلام العميل', 'Client / Carrier Receipt') : L('توقيع استلام المخزن', 'Warehouse Receiving')}</strong>
              <div style={{ fontSize: 10, color: '#756b78' }}>ISO 22716 Traceable</div>
            </div>
          </div>
        </div>

        <div className="invoice-calc-box" style={{ minWidth: 280 }}>
          <div className="invoice-calc-row">
            <span>{L('المجموع الفرعي:', 'Subtotal:')}</span>
            <strong>{currency}{Number(subtotal || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
          </div>
          <div className="invoice-calc-row">
            <span>{L(`الضريبة (${taxPercent}%):`, `VAT / Tax (${taxPercent}%):`)}</span>
            <strong>{currency}{Number(taxAmount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
          </div>
          <div className="invoice-calc-row total">
            <span>{L('الإجمالي النهائي:', 'Grand Total:')}</span>
            <span>{currency}{Number(totalAmount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
          </div>
          {isSales && (
            <>
              <div className="invoice-calc-row" style={{ marginTop: 6, color: '#0c5942' }}>
                <span>{L('المدفوع / العربون:', 'Paid Amount:')}</span>
                <strong>{currency}{Number(paidAmount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
              </div>
              <div className="invoice-calc-row" style={{ color: remainingAmt > 0 ? '#94233b' : '#574e5b', fontWeight: 700 }}>
                <span>{L('المتبقي للسداد:', 'Balance Due:')}</span>
                <strong>{currency}{remainingAmt.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  );
}

// High-Resolution Image Exporter for Industrial Drum Labels & QR codes
window.saveQrLabelImage = function(modalData, qrContainerId, filename) {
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
  link.download = filename || ('Label-' + (modalData.lot || 'Lot') + '.png');
  link.href = canvas.toDataURL('image/png');
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

// Direct QR Code Only Image Exporter
window.saveQrOnlyImage = function(qrContainerId, filename) {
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
window.scanFileForCode = function(file, onSuccess, onError) {
  if (!file) return;

  const isPdf = file.type === 'application/pdf' || (file.name && file.name.toLowerCase().endsWith('.pdf'));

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
    fileReader.onload = function(ev) {
      const typedArray = new Uint8Array(ev.target.result);
      window.pdfjsLib.getDocument({ data: typedArray }).promise
        .then(function(pdf) {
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

            pdf.getPage(pageIndex).then(function(page) {
              const viewport = page.getViewport({ scale: 2.0 });
              const canvas = document.createElement('canvas');
              const ctx = canvas.getContext('2d');
              canvas.width = viewport.width;
              canvas.height = viewport.height;

              page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function() {
                if (window.jsQR) {
                  const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                  const qr = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'attemptBoth' });
                  if (qr && qr.data) {
                    onSuccess(qr.data);
                    return;
                  }
                }

                page.getTextContent().then(function(tc) {
                  const fullText = tc.items.map(function(item) { return item.str; }).join(' ');
                  const qrMatch = fullText.match(/(?:LOT:|ITEM:|FORMULA:|BATCH:|TRC:)?([A-Z0-9]{2,5}-\d{4,8}(-[A-Z0-9]+)?)/i);
                  if (qrMatch) {
                    onSuccess(qrMatch[0]);
                    return;
                  }
                  pageIndex++;
                  scanNextPage();
                }).catch(function() {
                  pageIndex++;
                  scanNextPage();
                });
              }).catch(function() {
                pageIndex++;
                scanNextPage();
              });
            }).catch(function() {
              pageIndex++;
              scanNextPage();
            });
          }

          scanNextPage();
        })
        .catch(function(err) {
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
  reader.onload = function(event) {
    const img = new Image();
    img.onload = function() {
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

          const qr = window.jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'attemptBoth' });
          if (qr && qr.data) {
            decodedText = qr.data;
          } else {
            const cw = Math.round(w * 0.7);
            const ch = Math.round(h * 0.7);
            const cx = Math.round((w - cw) / 2);
            const cy = Math.round((h - ch) / 2);
            const cdata = ctx.getImageData(cx, cy, cw, ch);
            const cqr = window.jsQR(cdata.data, cw, ch, { inversionAttempts: 'attemptBoth' });
            if (cqr && cqr.data) decodedText = cqr.data;
          }
        } catch (e) {
          console.warn('Image decode error:', e);
        }
      }

      if (!decodedText && 'BarcodeDetector' in window) {
        try {
          const detector = new window.BarcodeDetector({ formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'data_matrix'] });
          detector.detect(img).then(function(barcodes) {
            if (barcodes.length > 0 && barcodes[0].rawValue) {
              onSuccess(barcodes[0].rawValue);
            } else {
              fallbackFile(file);
            }
          }).catch(function() { fallbackFile(file); });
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

const nav = [
  { id: 'dashboard', label: 'Cycle Overview', icon: 'grid' },
  { id: 'procurement', label: '1. Procurement', icon: 'file' },
  { id: 'inventory', label: '2. Inventory & QC Gate', icon: 'boxes' },
  { id: 'formulation', label: '3. Formulation & BOM', icon: 'flask' },
  { id: 'dispensing', label: '4. Production & Weighing', icon: 'scale' },
  { id: 'quality', label: '5. Quality & Release', icon: 'shield' },
  { id: 'vision_qc', label: '5B. AI Vision QC', icon: 'scan' },
  { id: 'trace', label: '6. Sales & Traceability', icon: 'trace' },
  { id: 'sales_ai', label: '7. AI Sales Forecast', icon: 'sparkles' },
  { id: 'rag_ai', label: '8. RAG Assistant', icon: 'file' },
  { id: 'admin', label: 'Admin & Audit Trail', icon: 'users' },
];

function CycleBar({ currentPage, navigate }) {
  const { L } = useLang();
  const stages = [
    { id: 'procurement', num: 1, title: L('شراء واستلام', 'Procurement'), sub: L('موردين ← حجر', 'PO -> Quarantine') },
    { id: 'inventory', num: 2, title: L('المخزن والفحص', 'Inventory Gate'), sub: L('اعتماد الخامات', 'Approve Lots') },
    { id: 'formulation', num: 3, title: L('التركيبة والجاهزية', 'Formula & Check'), sub: L('فحص النقص', 'Shortage Gate') },
    { id: 'dispensing', num: 4, title: L('التصنيع والوزن', 'Production'), sub: L('صرف وخصم', 'Weigh & Consume') },
    { id: 'quality', num: 5, title: L('الجودة والإفراج', 'QA Release'), sub: L('منتج تام', 'To Finished Stock') },
    { id: 'trace', num: 6, title: L('المبيعات والتتبع', 'Sales & Trace'), sub: L('صرف وتتبع', 'Demand & Recall') },
  ];
  const currentIdx = stages.findIndex(s => s.id === currentPage);

  return (
    <div className="cycle-stepper">
      {stages.map((s, idx) => {
        const state = currentIdx === -1 ? '' : (idx < currentIdx ? 'done' : (idx === currentIdx ? 'active' : ''));
        return (
          <React.Fragment key={s.id}>
            <button className={`cycle-step ${state}`} onClick={() => navigate && navigate(s.id)} type="button">
              <span className="cycle-num">{state === 'done' ? '✓' : s.num}</span>
              <span className="cycle-text">
                <strong>{s.title}</strong>
                <small>{s.sub}</small>
              </span>
            </button>
            {idx < stages.length - 1 && <span className="cycle-arrow">→</span>}
          </React.Fragment>
        );
      })}
    </div>
  );
}

const roles = ['Admin', 'Warehouse Operator', 'Procurement Specialist', 'R&D Chemist', 'Shopfloor Operator', 'QC Lab Analyst', 'QA Manager'];
const roleProfiles = {
  Admin: { landing: 'dashboard', label: 'Full system oversight', detail: 'All controlled modules, user management, and immutable 21 CFR Part 11 audit logs.', initials: 'MC' },
  'Warehouse Operator': { landing: 'inventory', label: 'Warehouse workspace', detail: 'Receive shipments, move storage racks, and dispatch FEFO sales orders.', initials: 'GR' },
  'Procurement Specialist': { landing: 'procurement', label: 'Procurement workspace', detail: 'Manage qualified suppliers, purchase orders, and inbound invoices.', initials: 'CM' },
  'R&D Chemist': { landing: 'formulation', label: 'R&D controlled workspace', detail: 'Design 100% formulas, verify stock availability, and launch batches.', initials: 'SB' },
  'Shopfloor Operator': { landing: 'dispensing', label: 'Shopfloor tablet mode', detail: 'Execute eBMR weighing steps with scale tolerance verification.', initials: 'MF' },
  'QC Lab Analyst': { landing: 'quality', label: 'Laboratory testing workspace', detail: 'Approve/reject Quarantine raw lots and record LIMS assay test results.', initials: 'LB' },
  'QA Manager': { landing: 'quality', label: 'QA disposition workspace', detail: 'Approve formulas, sign 21 CFR Part 11 batch releases, and audit compliance.', initials: 'ER' },
};

// Global Sanctum Token Management & Authenticated Fetch Interceptor
window.getAuthToken = () => localStorage.getItem('bif_auth_token') || '';
window.setAuthToken = (token) => {
  if (token) localStorage.setItem('bif_auth_token', token);
  else localStorage.removeItem('bif_auth_token');
};

if (!window.__BIF_FETCH_PATCHED__) {
  window.__BIF_FETCH_PATCHED__ = true;
  const origFetch = window.fetch.bind(window);
  window.fetch = async function(input, init = {}) {
    const url = typeof input === 'string' ? input : (input?.url || '');
    const isApi = url.startsWith('/api/') || url.includes('/api/v1/');
    if (isApi) {
      const headers = new Headers(init.headers || {});
      if (!headers.has('Accept')) headers.set('Accept', 'application/json');
      const token = window.getAuthToken();
      if (token && !headers.has('Authorization')) {
        headers.set('Authorization', `Bearer ${token}`);
      }
      init = { ...init, headers };
    }
    const res = await origFetch(input, init);
    if (isApi && res.status === 401 && !url.includes('/auth/login')) {
      window.setAuthToken('');
      window.dispatchEvent(new CustomEvent('bif:unauthorized'));
    }
    return res;
  };
}

// Unified JSON fetch helper: always requests JSON and extracts Laravel validation/server errors safely
async function apiJson(url, options = {}) {
  const headers = {
    'Accept': 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.headers || {}),
  };
  const res = await fetch(url, { ...options, headers });
  let data = {};
  try {
    data = await res.json();
  } catch (e) {
    data = { error: `Server error (${res.status})` };
  }
  const firstValidationErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
  const errorMsg = (window.__ERP_LANG__ === 'ar' && data?.error_ar)
    ? data.error_ar
    : (data?.error || firstValidationErr || data?.message || `Request failed (${res.status})`);
  return { ok: res.ok, status: res.status, data, errorMsg };
}
@endverbatim

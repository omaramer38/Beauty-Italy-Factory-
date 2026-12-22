@verbatim
// Omnibox Search & QR Scanner Modals

/* -------------------------------------------------------------
   OMNIBOX SEARCH MODAL
-------------------------------------------------------------- */
function OmniboxModal({ isOpen, onClose, onSelectResult }) {
  const { t, L } = useLang();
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
      fetch(`/api/v1/search?q=${encodeURIComponent(query.trim())}`)
        .then(res => res.json())
        .then(data => {
          setResults(data.results || []);
          setLoading(false);
        })
        .catch(() => setLoading(false));
    }, 200);
    return () => clearTimeout(timer);
  }, [query]);

  if (!isOpen) return null;

  const filteredResults = filter === 'all' ? results : results.filter(r => r.type === filter);

  return (
    <div className="omnibox-backdrop" onClick={onClose}>
      <div className="omnibox-card" onClick={e => e.stopPropagation()}>
        <div className="omnibox-input-box">
          <Icon name="search" size={20}/>
          <input 
            ref={inputRef} 
            placeholder={t('omni_placeholder')} 
            value={query}
            onChange={e => setQuery(e.target.value)}
          />
          {loading && <span style={{ fontSize: '11px', color: 'var(--gold-dark)' }}>{t('omni_searching')}</span>}
          <kbd onClick={onClose} style={{ cursor: 'pointer' }}>ESC</kbd>
        </div>

        <div className="omnibox-filter-row">
          <button className={`omnibox-filter-chip ${filter === 'all' ? 'active' : ''}`} onClick={() => setFilter('all')}>{t('omni_all')} ({results.length})</button>
          <button className={`omnibox-filter-chip ${filter === 'formulation' ? 'active' : ''}`} onClick={() => setFilter('formulation')}>{t('omni_formulations')} ({results.filter(r => r.type === 'formulation').length})</button>
          <button className={`omnibox-filter-chip ${filter === 'lot' ? 'active' : ''}`} onClick={() => setFilter('lot')}>{t('omni_lots')} ({results.filter(r => r.type === 'lot').length})</button>
          <button className={`omnibox-filter-chip ${filter === 'batch' ? 'active' : ''}`} onClick={() => setFilter('batch')}>{t('omni_batches')} ({results.filter(r => r.type === 'batch').length})</button>
          <button className={`omnibox-filter-chip ${filter === 'item' ? 'active' : ''}`} onClick={() => setFilter('item')}>{t('omni_items')} ({results.filter(r => r.type === 'item').length})</button>
        </div>

        <div className="omnibox-results-list">
          {filteredResults.map((item, idx) => (
            <button 
              key={idx} 
              className="omnibox-result-item" 
              onClick={() => {
                onSelectResult(item);
                onClose();
              }}
            >
              <div className="omnibox-item-icon">
                <Icon name={item.type === 'formulation' ? 'flask' : item.type === 'lot' ? 'boxes' : item.type === 'batch' ? 'scale' : item.type === 'qc' ? 'shield' : 'file'} size={17}/>
              </div>
              <div className="omnibox-item-text">
                <strong>{item.title}</strong>
                <p>{item.subtitle}</p>
              </div>
              <Status type={item.badgeTone || 'approved'}>{window.trStatus(item.badge)}</Status>
            </button>
          ))}

          {query && filteredResults.length === 0 && !loading && (
            <div style={{ padding: '36px', textAlign: 'center', color: 'var(--stone-400)', fontSize: '13px' }}>
              {t('omni_empty')} "<strong>{query}</strong>"
            </div>
          )}

          {!query && (
            <div style={{ padding: '24px 20px', color: 'var(--stone-500)', fontSize: '12px' }}>
              <div style={{ fontWeight: 700, marginBottom: '10px', color: 'var(--noir-800)' }}>{t('omni_suggestions')}</div>
              <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
                {['Anti-Aging', 'Glycerin', 'GLY-8821-IT', 'B-25-0415', 'Retinol', 'QC-S-004182'].map(s => (
                  <span key={s} onClick={() => setQuery(s)} style={{ cursor: 'pointer', padding: '5px 10px', background: 'var(--stone-100)', borderRadius: '6px', border: '1px solid var(--stone-200)', fontSize: '11px' }}>
                    🔍 {s}
                  </span>
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

/* -------------------------------------------------------------
   PHYSICAL QR CODE & BARCODE SCANNER STUDIO MODAL
   (Webcam / Mobile Camera Stream + Native BarcodeDetector + Image Upload)
-------------------------------------------------------------- */
function QRScannerModal({ isOpen, onClose, onNavigateEntity }) {
  const { t, L } = useLang();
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
  const startCamera = (mode) => {
    const targetMode = mode || facingMode;
    setCameraError('');
    setScanStatus('Initializing camera...');
    
    if (streamRef.current) {
      streamRef.current.getTracks().forEach(t => t.stop());
    }

    const constraints = {
      video: {
        facingMode: { ideal: targetMode },
        width: { ideal: 1280 },
        height: { ideal: 720 },
      }
    };

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setCameraError('Camera API not supported in this browser. You can enter code manually or upload an image.');
      return;
    }

    navigator.mediaDevices.getUserMedia(constraints)
      .then(stream => {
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
                window.__activeBarcodeDetector.detect(videoRef.current)
                  .then(barcodes => {
                    if (barcodes.length > 0 && barcodes[0].rawValue) {
                      setScanStatus('Scanned: ' + barcodes[0].rawValue);
                      handleScan(barcodes[0].rawValue);
                      stopCamera();
                    }
                  })
                  .catch(() => {});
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
              const code = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
              if (code && code.data) {
                setScanStatus('Scanned: ' + code.data);
                handleScan(code.data);
                stopCamera();
              }
            }
          }
        }, 250);
      })
      .catch(err => {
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
  const handleFileUpload = (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;

    setScanStatus('Scanning document/image...');
    window.scanFileForCode(
      file,
      (scannedCode) => {
        setScanStatus('Scanned: ' + scannedCode);
        handleScan(scannedCode);
      },
      (errMessage) => {
        alert(errMessage || 'Could not decode a QR code or barcode from this file.');
        setScanStatus('Waiting for input...');
      }
    );
  };

  const handleScan = (codeToLookup) => {
    const val = codeToLookup || inputCode;
    if (!val || !val.trim()) return;
    setInputCode(val.trim());
    setLoading(true);
    fetch(`/api/v1/qr/lookup?code=${encodeURIComponent(val.trim())}`)
      .then(res => res.json())
      .then(data => {
        setDecoded(data);
        setLoading(false);
      })
      .catch(() => setLoading(false));
  };

  return (
    <div className="modal-overlay" onClick={() => { stopCamera(); onClose(); }}>
      <div className="modal" style={{ maxWidth: '600px' }} onClick={e => e.stopPropagation()}>
        <div className="modal-header">
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <Icon name="qr" size={19}/>
            <div>
              <h2>{t('scan_title')}</h2>
              <p style={{ fontSize: '11px', color: 'var(--stone-500)' }}>{t('scan_sub')}</p>
            </div>
          </div>
          <button className="icon-button" onClick={() => { stopCamera(); onClose(); }}><Icon name="close" size={16}/></button>
        </div>

        <div className="modal-body">
          
          {/* Live Camera Feed / Visual Viewfinder */}
          <div className="camera-container">
            {cameraActive ? (
              <video 
                ref={videoRef} 
                className="camera-video-feed" 
                autoPlay 
                playsInline 
                muted
              />
            ) : (
              <div style={{ textAlign: 'center', color: 'var(--stone-400)' }}>
                <Icon name="scan" size={48}/>
                <div style={{ fontSize: '12px', marginTop: '8px', color: '#e6dfd6' }}>
                  {t('scan_standby')}
                </div>
                <div style={{ fontSize: '10px', color: 'var(--stone-400)', marginTop: '3px' }}>
                  {t('scan_standby_hint')}
                </div>
              </div>
            )}
            
            {/* Viewfinder Target & Animated Laser */}
            <div className="camera-overlay-box">
              <div className="camera-laser-bar"/>
            </div>
          </div>

          {/* Camera Hardware Controls */}
          <div className="camera-controls-bar">
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              {!cameraActive ? (
                <button 
                  type="button" 
                  onClick={() => startCamera(facingMode)}
                  className="btn btn-primary"
                  style={{ height: '32px', fontSize: '11px' }}
                >
                  {t('scan_start_cam')}
                </button>
              ) : (
                <button 
                  type="button" 
                  onClick={stopCamera}
                  className="btn btn-danger"
                  style={{ height: '32px', fontSize: '11px' }}
                >
                  {t('scan_stop_cam')}
                </button>
              )}

              {cameraActive && (
                <button 
                  type="button" 
                  onClick={toggleCameraFacing}
                  className="btn btn-secondary"
                  style={{ height: '32px', fontSize: '11px' }}
                >
                  {t('scan_switch_cam')} ({facingMode === 'environment' ? t('scan_cam_back') : t('scan_cam_front')})
                </button>
              )}
            </div>

            <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <input 
                type="file" 
                ref={fileInputRef} 
                style={{ display: 'none' }} 
                accept="image/*" 
                onChange={handleFileUpload}
              />
              <button 
                type="button" 
                onClick={() => fileInputRef.current && fileInputRef.current.click()}
                className="btn btn-secondary"
                style={{ height: '32px', fontSize: '11px' }}
              >
                {t('scan_upload_img')}
              </button>

              <input 
                type="file" 
                id="omnibox-pdf-input" 
                style={{ display: 'none' }} 
                accept="application/pdf" 
                onChange={handleFileUpload}
              />
              <button 
                type="button" 
                onClick={() => document.getElementById('omnibox-pdf-input').click()}
                className="btn btn-secondary"
                style={{ height: '32px', fontSize: '11px' }}
              >
                {t('scan_upload_pdf')}
              </button>
            </div>
          </div>

          {scanStatus && (
            <div style={{ fontSize: '11px', color: 'var(--gold-dark)', fontWeight: 700, marginTop: '8px', display: 'flex', alignItems: 'center', gap: '6px' }}>
              <span className="status-dot"/> {scanStatus}
            </div>
          )}

          {cameraError && (
            <div style={{ background: 'var(--rose-light)', border: '1px solid #f5c6cf', color: 'var(--rose-dark)', padding: '8px 12px', borderRadius: '8px', fontSize: '11px', marginTop: '8px' }}>
              ⚠️ {cameraError}
            </div>
          )}

          {/* Barcode input field */}
          <div className="form-field" style={{ marginTop: '14px' }}>
            <label>{t('scan_manual_label')}</label>
            <div style={{ display: 'flex', gap: '8px' }}>
              <input 
                placeholder={t('scan_manual_ph')} 
                value={inputCode} 
                onChange={e => setInputCode(e.target.value)}
                onKeyDown={e => e.key === 'Enter' && handleScan()}
                autoFocus
              />
              <Button icon="scan" onClick={() => handleScan()} disabled={loading}>
                {loading ? t('scan_decoding') : t('scan_lookup')}
              </Button>
            </div>
          </div>

          {/* Factory Quick-Scan Presets */}
          <div style={{ marginTop: '14px' }}>
            <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--stone-500)' }}>{t('scan_presets')}</span>
            <div className="quick-preset-grid">
              <button className="preset-btn" onClick={() => { setInputCode('LOT:GLY-8821-IT|ITEM:RM-03001|QTY:1240kg'); handleScan('LOT:GLY-8821-IT|ITEM:RM-03001|QTY:1240kg'); }}>
                <span>📦 {L('QR: تشغيلة جلسرين', 'QR: Glycerin Lot')}</span><small style={{ color: 'var(--emerald-dark)' }}>{window.trStatus('Approved')}</small>
              </button>
              <button className="preset-btn" onClick={() => { setInputCode('LOT:RET-24018'); handleScan('LOT:RET-24018'); }}>
                <span>📦 {L('QR: تشغيلة ريتينول', 'QR: Retinol Lot')}</span><small style={{ color: 'var(--amber-dark)' }}>{window.trStatus('Quarantine')}</small>
              </button>
              <button className="preset-btn" onClick={() => { setInputCode('FORMULA:FRM-SC-0042|V:4.2'); handleScan('FORMULA:FRM-SC-0042|V:4.2'); }}>
                <span>🧪 {L('تركيبة: FRM-SC-0042', 'Formula: FRM-SC-0042')}</span><small style={{ color: 'var(--gold-dark)' }}>{L('كريم', 'Cream')}</small>
              </button>
              <button className="preset-btn" onClick={() => { setInputCode('BATCH:B-25-0415'); handleScan('BATCH:B-25-0415'); }}>
                <span>⚖ {L('دفعة: B-25-0415', 'Batch: B-25-0415')}</span><small style={{ color: 'var(--sapphire)' }}>{L('خط L01', 'Line L01')}</small>
              </button>
              <button className="preset-btn" onClick={() => { setInputCode('QC-S-004182'); handleScan('QC-S-004182'); }}>
                <span>🔬 {L('جودة: QC-S-004182', 'QC: QC-S-004182')}</span><small style={{ color: 'var(--emerald)' }}>LIMS</small>
              </button>
              <button className="preset-btn" onClick={() => { setInputCode('FG-250415-A'); handleScan('FG-250415-A'); }}>
                <span>🏷️ {L('تشغيلة: FG-250415-A', 'Lot: FG-250415-A')}</span><small style={{ color: 'var(--emerald)' }}>{L('نهائي', 'Finished')}</small>
              </button>
            </div>
          </div>

          {/* Decoded Entity Card */}
          {decoded && (
            <div style={{ marginTop: '16px', background: decoded.found ? 'var(--stone-50)' : 'var(--rose-light)', border: `1px solid ${decoded.found ? 'var(--stone-300)' : '#f5c6cf'}`, borderRadius: '10px', padding: '14px' }}>
              {decoded.found ? (
                <div>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
                    <div>
                      <span style={{ fontSize: '10px', fontWeight: 700, color: 'var(--gold-dark)', letterSpacing: '0.6px' }}>{decoded.entityType}</span>
                      <h3 style={{ fontSize: '15px', color: 'var(--noir-950)' }}>{decoded.header} — {decoded.title}</h3>
                    </div>
                    <Status type={decoded.statusTone}>{window.trStatus(decoded.status)}</Status>
                  </div>

                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', fontSize: '11px', background: 'white', padding: '10px', borderRadius: '8px', border: '1px solid var(--stone-200)', margin: '10px 0' }}>
                    {decoded.details.map((d, i) => (
                      <div key={i}>
                        <span style={{ color: 'var(--stone-500)' }}>{d.label}: </span>
                        <strong style={{ color: 'var(--noir-950)' }}>{d.value}</strong>
                      </div>
                    ))}
                  </div>

                  <Button icon="arrow" variant="primary" style={{ width: '100%' }} onClick={() => {
                    stopCamera();
                    onNavigateEntity(decoded.targetPage, decoded.targetId);
                    onClose();
                  }}>
                    {decoded.actionText}
                  </Button>
                </div>
              ) : (
                <div style={{ color: 'var(--rose-dark)', fontSize: '12px' }}>
                  <strong>{t('scan_error')}</strong> {decoded.message}
                </div>
              )}
            </div>
          )}
        </div>

        <div className="modal-footer">
          <Button variant="secondary" onClick={() => { stopCamera(); onClose(); }}>{t('close')}</Button>
        </div>
      </div>
    </div>
  );
}
@endverbatim

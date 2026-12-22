@verbatim
// Stage 5B: Cosmetics AI Visual Quality Inspection (YOLO11 + AnomalyCLIP via Laravel Proxy)
function VisionQc({ notify, navigate, initialSampleNumber }) {
  const { L } = useLang();
  const [statusData, setStatusData] = useState(null);
  const [statusLoading, setStatusLoading] = useState(true);
  const [samples, setSamples] = useState([]);
  const [selectedSample, setSelectedSample] = useState(initialSampleNumber || '');
  const [recordAsQcTest, setRecordAsQcTest] = useState(true);

  const [selectedFile, setSelectedFile] = useState(null);
  const [previewUrl, setPreviewUrl] = useState('');
  const [cameraOpen, setCameraOpen] = useState(false);
  const [cameraStarting, setCameraStarting] = useState(false);
  const [inspecting, setInspecting] = useState(false);
  const [result, setResult] = useState(null);
  const [activeImageTab, setActiveImageTab] = useState('overlay'); // 'overlay' | 'heatmap' | 'yolo' | 'original'
  const [errorMsg, setErrorMsg] = useState('');
  const videoRef = useRef(null);
  const streamRef = useRef(null);
  const nativeCameraInputRef = useRef(null);

  const stopCamera = () => {
    if (streamRef.current) {
      streamRef.current.getTracks().forEach(t => t.stop());
      streamRef.current = null;
    }
    if (videoRef.current) {
      videoRef.current.srcObject = null;
    }
    setCameraOpen(false);
    setCameraStarting(false);
  };

  useEffect(() => {
    if (initialSampleNumber) setSelectedSample(initialSampleNumber);
  }, [initialSampleNumber]);

  useEffect(() => {
    return () => {
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      if (streamRef.current) streamRef.current.getTracks().forEach(t => t.stop());
    };
  }, [previewUrl]);

  const setImageFile = (file) => {
    setErrorMsg('');
    setResult(null);
    if (!file) {
      setSelectedFile(null);
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      setPreviewUrl('');
      return false;
    }
    const maxKb = Number(statusData?.max_upload_kb || 8192);
    if (file.size > maxKb * 1024) {
      setSelectedFile(null);
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      setPreviewUrl('');
      setErrorMsg(L(`حجم الصورة أكبر من الحد المسموح (${Math.round(maxKb / 1024)} MB).`, `Image exceeds max allowed size (${Math.round(maxKb / 1024)} MB).`));
      return false;
    }
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    setSelectedFile(file);
    setPreviewUrl(URL.createObjectURL(file));
    return true;
  };

  const openCamera = async () => {
    setErrorMsg('');
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      if (nativeCameraInputRef.current) nativeCameraInputRef.current.click();
      return;
    }
    setCameraStarting(true);
    setCameraOpen(true);
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 960 } },
        audio: false,
      });
      streamRef.current = stream;
      if (videoRef.current) {
        videoRef.current.srcObject = stream;
        await videoRef.current.play();
      }
    } catch (err) {
      stopCamera();
      if (nativeCameraInputRef.current) {
        nativeCameraInputRef.current.click();
      } else {
        setErrorMsg(L('تعذر فتح الكاميرا — تأكد من إعطاء صلاحية الكاميرا للمتصفح.', 'Could not open camera. Please allow camera permission.'));
      }
    } finally {
      setCameraStarting(false);
    }
  };

  const captureFromCamera = () => {
    const video = videoRef.current;
    if (!video || !video.videoWidth) return;
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob((blob) => {
      if (!blob) return;
      const captured = new File([blob], `camera-qc-${Date.now()}.jpg`, { type: 'image/jpeg' });
      setImageFile(captured);
      stopCamera();
      notify(L('تم التقاط الصورة من الكاميرا بنجاح', 'Photo captured from camera'));
    }, 'image/jpeg', 0.92);
  };

  const checkStatus = async (forceRefresh = false) => {
    setStatusLoading(true);
    try {
      const url = forceRefresh ? '/api/v1/ai/vision/status?refresh=1' : '/api/v1/ai/vision/status';
      const { ok, data } = await apiJson(url);
      if (ok && data) setStatusData(data);
    } catch (e) {
      setStatusData({ health: { online: false, status: 'error', message: 'Network error' } });
    } finally {
      setStatusLoading(false);
    }
  };

  const loadSamples = async () => {
    try {
      const { ok, data } = await apiJson('/api/v1/ai/vision/samples');
      if (ok && data?.samples) setSamples(data.samples);
    } catch (e) {}
  };

  useEffect(() => {
    checkStatus(false);
    loadSamples();
  }, []);

  const handleFileChange = (e) => {
    const file = e.target.files?.[0];
    const ok = setImageFile(file);
    if (!ok) e.target.value = '';
  };

  const handleInspect = async (e) => {
    e.preventDefault();
    setErrorMsg('');
    setResult(null);

    if (!selectedFile) {
      setErrorMsg(L('يرجى رفع صورة المنتج أو العبوة أولاً.', 'Please select a product/packaging image first.'));
      return;
    }

    setInspecting(true);
    try {
      const formData = new FormData();
      formData.append('file', selectedFile);
      if (selectedSample) {
        formData.append('sample_number', selectedSample);
        formData.append('record_as_qc_test', recordAsQcTest ? '1' : '0');
      }

      const token = window.getAuthToken ? window.getAuthToken() : '';
      const headers = { 'Accept': 'application/json' };
      if (token) headers['Authorization'] = `Bearer ${token}`;

      const res = await fetch('/api/v1/ai/vision/inspect', {
        method: 'POST',
        headers,
        body: formData,
      });

      if (res.status === 401) {
        if (window.setAuthToken) window.setAuthToken('');
        window.dispatchEvent(new CustomEvent('bif:unauthorized'));
        return;
      }

      let data = {};
      try { data = await res.json(); } catch (err) {}

      if (!res.ok || !data?.inspection) {
        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
        setErrorMsg(firstErr || data?.message || L('فشل الاتصال بخدمة فحص الجودة بالصور.', 'Vision QC inspection failed.'));
        return;
      }

      setResult(data);
      setActiveImageTab('overlay');
      const verdict = data.inspection.status || 'DONE';
      if (data.qc_test_recorded) {
        notify(L(`تم الفحص (${verdict}) وتسجيل النتيجة تلقائياً في اختبارات الجودة`, `Inspection (${verdict}) recorded in QC lab tests!`));
      } else {
        notify(L(`اكتمل فحص الصورة بالذكاء الاصطناعي (${verdict})`, `AI visual inspection complete (${verdict})`));
      }
    } catch (err) {
      setErrorMsg(L('حدث خطأ أثناء رفع الصورة أو انتظار رد الموديل.', 'Network error while inspecting image.'));
    } finally {
      setInspecting(false);
    }
  };

  const health = statusData?.health || {};
  const isOnline = Boolean(health.online);
  const inspection = result?.inspection || null;
  const isGood = String(inspection?.status || '').toUpperCase() === 'GOOD';
  const scorePct = inspection?.anomaly_score != null ? Math.min(100, Math.round(Number(inspection.anomaly_score) * 100)) : 0;
  const thresholdPct = inspection?.anomaly_threshold != null ? Math.round(Number(inspection.anomaly_threshold) * 100) : 85;

  const getActiveImageSrc = () => {
    if (!inspection) return previewUrl;
    if (activeImageTab === 'heatmap' && inspection.images?.heatmap_png_base64) {
      return `data:image/png;base64,${inspection.images.heatmap_png_base64}`;
    }
    if (activeImageTab === 'overlay' && inspection.images?.overlay_png_base64) {
      return `data:image/png;base64,${inspection.images.overlay_png_base64}`;
    }
    if (activeImageTab === 'yolo' && inspection.images?.yolo_annotated_png_base64) {
      return `data:image/png;base64,${inspection.images.yolo_annotated_png_base64}`;
    }
    return previewUrl;
  };

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('فحص الجودة البصري · YOLO11 + ANOMALYCLIP', 'AI VISION QC · YOLO11 + ANOMALYCLIP')}</span>
          <h1>{L('فحص عيوب العبوات بالذكاء الاصطناعي', 'AI Packaging & Defect Inspection')}</h1>
          <p>{L('اربط صورة العبوة أو العينة مباشرة بـ (٥. الجودة والإفراج) لكشف العيوب بالـ Heatmap وتصنيف المكونات بـ YOLO11 وتسجيل النتيجة تلقائياً في سجل اختبارات العينة.', 'Link packaging photos directly to Stage 5 (Quality & Release) for AnomalyCLIP heatmap defect detection, YOLO11 object detection, and automatic QC test logging.')}</p>
        </div>
        <div className="head-actions" style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
          <Button variant="secondary" icon="clock" onClick={() => checkStatus(true)} disabled={statusLoading}>
            {statusLoading ? L('جاري الفحص...', 'Checking...') : L('فحص الاتصال', 'Check Health')}
          </Button>
          {navigate && (
            <Button variant="secondary" icon="shield" onClick={() => navigate('quality')}>
              {L('العودة للجودة والإفراج', 'Open Quality & Release')}
            </Button>
          )}
        </div>
      </div>

      {/* Service Health Card */}
      <div className="card card-pad" style={{ marginBottom: 18, padding: 16, display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
          <div style={{ width: 40, height: 40, borderRadius: 12, display: 'grid', placeItems: 'center', background: isOnline ? 'var(--emerald-light)' : 'var(--amber-light)', color: isOnline ? 'var(--emerald-dark)' : 'var(--amber-dark)' }}>
            <Icon name="scan" size={20}/>
          </div>
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
              <strong style={{ fontSize: 14 }}>{L('حالة خدمة الفحص البصري (YOLO11 + AnomalyCLIP)', 'Vision QC Microservice Status')}</strong>
              <Status type={isOnline ? 'approved' : (health.configured ? 'warning' : 'danger')}>
                {isOnline ? L('متصل وجاهز', 'Online') : (health.status || 'Offline')}
              </Status>
            </div>
            <div style={{ fontSize: 12, color: 'var(--stone-500)', marginTop: 3 }}>
              {health.message || L('تحقق من إعداد VISION_QC_API_URL في backend/.env', 'Configure VISION_QC_API_URL in backend/.env')}
              {health.host && <span style={{ marginInlineStart: 8, fontFamily: 'monospace' }}>({health.host})</span>}
            </div>
          </div>
        </div>
        <div style={{ display: 'flex', gap: '8px 16px', fontSize: 12, flexWrap: 'wrap' }}>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('الموديلات', 'Models')}: </span><strong>{health.models_loaded ? 'Loaded' : '—'}</strong></div>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('الحد الأقصى', 'Max Upload')}: </span><strong>{Math.round(Number(statusData?.max_upload_kb || 8192) / 1024)} MB</strong></div>
          <div><span style={{ color: 'var(--stone-500)' }}>{L('زمن الرد', 'Latency')}: </span><strong>{health.latency_ms ? `${health.latency_ms} ms` : '—'}</strong></div>
        </div>
      </div>

      {errorMsg && (
        <div className="card card-pad" style={{ marginBottom: 16, padding: 14, borderColor: 'var(--rose)', background: 'var(--rose-light)', color: 'var(--rose-dark)', fontSize: 13, fontWeight: 600 }}>
          ⚠ {errorMsg}
        </div>
      )}

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(min(100%, 320px), 1fr))', gap: 18, alignItems: 'start' }}>
        {/* Upload & Cycle Link Form */}
        <form onSubmit={handleInspect} className="card card-pad" style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14, minWidth: 0 }}>
          <h3 style={{ margin: 0, fontSize: 15 }}>{L('رفع صورة للفحص وربطها بعينة الجودة', 'Upload Image & Link to QC Sample')}</h3>

          <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600 }}>
            {L('ربط بعينة جودة من السايكل (اختياري)', 'Link to ERP QC Sample (optional)')}
            <select className="erp-input" value={selectedSample} onChange={e => setSelectedSample(e.target.value)}>
              <option value="">{L('— فحص مستقل بدون ربط بعينة —', '— Standalone inspection —')}</option>
              {samples.map(s => (
                <option key={s.id} value={s.sample_number}>
                  {s.sample_number} · {s.batch_number} · {s.product_name} ({s.status})
                </option>
              ))}
            </select>
          </label>

          {selectedSample && (
            <label style={{ display: 'flex', alignItems: 'center', gap: 8, fontSize: 12, cursor: 'pointer', background: 'var(--stone-50)', padding: 10, borderRadius: 10, border: '1px solid var(--stone-200)' }}>
              <input type="checkbox" checked={recordAsQcTest} onChange={e => setRecordAsQcTest(e.target.checked)}/>
              <span>{L('تسجيل نتيجة الفحص تلقائياً كاختبار في جدول الجودة (qc_test_results)', 'Auto-record Pass/Fail result into qc_test_results for QA release')}</span>
            </label>
          )}

          <label style={{ display: 'flex', flexDirection: 'column', gap: 6, fontSize: 12, fontWeight: 600 }}>
            {L('صورة العبوة / المنتج (JPG, PNG, WEBP, BMP)', 'Product / Packaging Photo (JPG, PNG, WEBP, BMP)')}
            <input type="file" accept="image/jpeg,image/png,image/webp,image/bmp" onChange={handleFileChange} className="erp-input"/>
          </label>

          {/* Direct Camera Capture (Mobile rear camera + Desktop/Tablet live webcam) */}
          <input
            ref={nativeCameraInputRef}
            type="file"
            accept="image/*"
            capture="environment"
            onChange={handleFileChange}
            style={{ display: 'none' }}
          />
          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            <Button type="button" variant="secondary" icon="scan" onClick={openCamera} disabled={cameraStarting}>
              {cameraStarting ? L('جاري فتح الكاميرا...', 'Opening camera...') : L('تصوير مباشر بالكاميرا', 'Take Photo with Camera')}
            </Button>
          </div>

          {cameraOpen && (
            <div style={{ border: '1px solid var(--stone-300)', borderRadius: 12, overflow: 'hidden', background: '#131014', padding: 10, display: 'flex', flexDirection: 'column', gap: 10 }}>
              <video ref={videoRef} playsInline muted autoPlay style={{ width: '100%', maxHeight: 280, borderRadius: 8, objectFit: 'cover', background: '#000' }}/>
              <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', justifyContent: 'center' }}>
                <Button type="button" variant="primary" icon="check" onClick={captureFromCamera}>
                  {L('التقاط الصورة', 'Capture Photo')}
                </Button>
                <Button type="button" variant="secondary" icon="close" onClick={stopCamera}>
                  {L('إلغاء', 'Cancel')}
                </Button>
              </div>
            </div>
          )}

          {previewUrl && (
            <div style={{ border: '1px solid var(--stone-200)', borderRadius: 12, overflow: 'hidden', background: 'var(--stone-50)', textAlign: 'center', padding: 8 }}>
              <img src={previewUrl} alt="Preview" style={{ maxWidth: '100%', maxHeight: 240, borderRadius: 8, objectFit: 'contain' }}/>
            </div>
          )}

          <Button type="submit" variant="primary" icon="scan" disabled={inspecting || !selectedFile}>
            {inspecting ? L('جاري الفحص بالذكاء الاصطناعي...', 'Inspecting with AI...') : L('تشغيل الفحص البصري', 'Run AI Visual Inspection')}
          </Button>
          <small style={{ fontSize: 11, color: 'var(--stone-500)' }}>
            {L('ملاحظة: الفحص الأول على CPU قد يستغرق 5–20 ثانية بسبب AnomalyCLIP (ViT-L/14).', 'Note: CPU inference takes ~5–20s per image because of AnomalyCLIP (ViT-L/14).')}
          </small>
        </form>

        {/* Results Panel */}
        <div className="card card-pad" style={{ padding: 20, minHeight: 320, minWidth: 0 }}>
          {inspecting ? (
            <Loader text={L('جاري تحليل الصورة عبر YOLO11 + AnomalyCLIP...', 'Analyzing image with YOLO11 + AnomalyCLIP...')}/>
          ) : !inspection ? (
            <div style={{ textAlign: 'center', padding: '64px 20px', color: 'var(--stone-500)' }}>
              <div style={{ marginBottom: 10, opacity: 0.6 }}><Icon name="scan" size={32}/></div>
              <strong style={{ display: 'block', fontSize: 14, color: 'var(--noir-800)', marginBottom: 6 }}>
                {L('نتيجة الفحص والـ Heatmap ستظهر هنا', 'Inspection verdict & heatmap will appear here')}
              </strong>
              <span style={{ fontSize: 12 }}>
                {L('ارفع صورة عبوة واضغط "تشغيل الفحص البصري".', 'Upload a packaging photo and click Run AI Visual Inspection.')}
              </span>
            </div>
          ) : (
            <div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 14 }}>
                <div>
                  <strong style={{ fontSize: 16 }}>
                    {isGood ? L('المنتج مطابق (GOOD)', 'PASS — GOOD') : L('يوجد عيب محتمل (DEFECTIVE)', 'ALERT — DEFECTIVE')}
                  </strong>
                  <div style={{ fontSize: 11, color: 'var(--stone-500)' }}>
                    {inspection.image_width}×{inspection.image_height}px · {inspection.detection_count ?? 0} {L('عنصر مكتشف', 'objects detected')}
                    {result?.sample ? ` · ${result.sample.sample_number}` : ''}
                  </div>
                </div>
                <Status type={isGood ? 'approved' : 'danger'}>
                  {inspection.status}
                </Status>
              </div>

              {/* Anomaly Score Bar */}
              <div style={{ background: 'var(--stone-50)', border: '1px solid var(--stone-200)', borderRadius: 12, padding: 12, marginBottom: 14 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 12, marginBottom: 6 }}>
                  <span>{L('مؤشر العيب (Anomaly Score)', 'Anomaly Score')}</span>
                  <strong>{Number(inspection.anomaly_score ?? 0).toFixed(4)} / {L('الحد:', 'Threshold:')} {inspection.anomaly_threshold ?? 0.85}</strong>
                </div>
                <div style={{ position: 'relative', height: 10, borderRadius: 99, background: 'var(--stone-200)', overflow: 'hidden' }}>
                  <div style={{ width: `${scorePct}%`, height: '100%', background: isGood ? 'var(--emerald)' : 'var(--rose)' }}/>
                  <div title={`Threshold ${thresholdPct}%`} style={{ position: 'absolute', top: 0, bottom: 0, left: `${thresholdPct}%`, width: 2, background: 'var(--noir-950)' }}/>
                </div>
              </div>

              {result?.qc_test_recorded && (
                <div style={{ background: 'var(--emerald-light)', color: 'var(--emerald-dark)', borderRadius: 10, padding: '8px 12px', fontSize: 12, fontWeight: 600, marginBottom: 14 }}>
                  ✓ {L(`تم حفظ النتيجة تلقائياً في اختبارات العينة ${result.sample?.sample_number || ''}`, `Saved automatically to QC tests for ${result.sample?.sample_number || ''}`)}
                </div>
              )}

              {result?.qc_test_note && (
                <div style={{ background: 'var(--amber-light)', color: 'var(--amber-dark)', borderRadius: 10, padding: '8px 12px', fontSize: 12, fontWeight: 600, marginBottom: 14 }}>
                  ℹ {result.qc_test_note}
                </div>
              )}

              {/* Image Comparison Tabs */}
              <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', marginBottom: 10 }}>
                {[
                  ['overlay', L('Overlay (الدمج)', 'Overlay')],
                  ['heatmap', L('Heatmap (الحرارية)', 'Heatmap')],
                  ['yolo', L('YOLO Detection', 'YOLO Boxes')],
                  ['original', L('الأصلية', 'Original')],
                ].map(([key, label]) => (
                  <button key={key} type="button" className={`btn-ghost ${activeImageTab === key ? 'active' : ''}`} style={{ fontSize: 12 }} onClick={() => setActiveImageTab(key)}>
                    {label}
                  </button>
                ))}
              </div>
              <div style={{ border: '1px solid var(--stone-200)', borderRadius: 12, overflow: 'hidden', background: 'var(--stone-50)', textAlign: 'center', padding: 8, marginBottom: 16 }}>
                <img src={getActiveImageSrc()} alt={activeImageTab} style={{ maxWidth: '100%', maxHeight: 340, borderRadius: 8, objectFit: 'contain' }}/>
              </div>

              {/* YOLO Detections Table */}
              {Array.isArray(inspection.detected_objects) && inspection.detected_objects.length > 0 && (
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>{L('الفئة (Class)', 'Class')}</th>
                        <th>{L('الثقة', 'Confidence')}</th>
                        <th>{L('الموقع (Box)', 'Bounding Box')}</th>
                      </tr>
                    </thead>
                    <tbody>
                      {inspection.detected_objects.map((det, idx) => (
                        <tr key={idx}>
                          <td><strong>{det.class_name}</strong></td>
                          <td>{(Number(det.confidence || 0) * 100).toFixed(1)}%</td>
                          <td style={{ fontFamily: 'monospace', fontSize: 11, whiteSpace: 'nowrap' }}>
                            [{det.bounding_box?.x1}, {det.bounding_box?.y1}, {det.bounding_box?.x2}, {det.bounding_box?.y2}]
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
@endverbatim

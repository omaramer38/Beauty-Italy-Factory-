@verbatim
// Stage 4: Production & Weighing (Step-by-Step Guided eBMR + Web Serial Scale + Packaging Yield)
function Dispensing({ notify, navigate, initialBatchNumber, onOpenScanner }) {
  const { L } = useLang();
  const [batchNumber, setBatchNumber] = useState(initialBatchNumber || 'default');
  const [tab, setTab] = useState('active');
  const [logFilter, setLogFilter] = useState('today');
  const [logSearch, setLogSearch] = useState('');
  const [logPage, setLogPage] = useState(1);
  const logPageSize = 8;
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [weights, setWeights] = useState({});
  const [signingId, setSigningId] = useState(null);
  const [manualOverride, setManualOverride] = useState(false);
  const [manualReason, setManualReason] = useState('');

  // Scale connection (Web Serial API or Simulator)
  const [scaleConnected, setScaleConnected] = useState(false);
  const [scaleStatus, setScaleStatus] = useState('');
  const scaleReaderRef = useRef(null);

  // Packaging yield calculator at 100%
  const [packWeightGrams, setPackWeightGrams] = useState(50);
  const [actualPackedUnits, setActualPackedUnits] = useState('');

  // Launch Saved Product Batch modal right inside Stage 4 (with Multiplier & Pieces scaling)
  const [showLaunchModal, setShowLaunchModal] = useState(false);
  const [launchSearch, setLaunchSearch] = useState('');
  const [selectedFormulaCode, setSelectedFormulaCode] = useState('');
  const [launchTargetSize, setLaunchTargetSize] = useState('');
  const [launchTargetUnits, setLaunchTargetUnits] = useState('');
  const [launchLineCode, setLaunchLineCode] = useState('L01');
  const [launchAvail, setLaunchAvail] = useState(null);
  const [launchLoading, setLaunchLoading] = useState(false);
  const [launching, setLaunching] = useState(false);

  const loadBatch = async (bn) => {
    setLoading(true);
    try {
      const res = await fetch(`/api/v1/dispensing/${encodeURIComponent(bn || 'default')}`).then(r => r.json());
      setData(res);
      const initW = {};
      (res.steps || []).forEach(s => { initW[s.id] = s.actual_weight ?? s.target_weight; });
      setWeights(initW);
    } catch (e) {}
    setLoading(false);
  };

  useEffect(() => { loadBatch(batchNumber); }, [batchNumber]);
  useEffect(() => { setLogPage(1); }, [logFilter, logSearch]);

  const activeStep = (data?.steps || []).find(s => !s.is_signed) || null;

  const connectSerialScale = async () => {
    if (!('serial' in navigator)) {
      notify(L('المتصفح لا يدعم Web Serial — استخدم Chrome أو Edge، أو جرب القراءة التجريبية', 'Web Serial not supported — use Chrome/Edge or Simulate'));
      return;
    }
    try {
      const port = await navigator.serial.requestPort();
      await port.open({ baudRate: 9600 });
      setScaleConnected(true);
      setScaleStatus(L('متصل بالميزان (USB/Serial)', 'Scale Connected (USB/Serial)'));
      notify(L('تم توصيل الميزان بنجاح — سيتم سحب القراءة تلقائياً', 'Scale connected!'));

      const decoder = new TextDecoderStream();
      port.readable.pipeTo(decoder.writable);
      const reader = decoder.readable.getReader();
      scaleReaderRef.current = reader;

      let buffer = '';
      while (true) {
        const { value, done } = await reader.read();
        if (done) break;
        buffer += value;
        const lines = buffer.split(/\r?\n/);
        buffer = lines.pop() || '';
        for (const line of lines) {
          const match = line.match(/[-+]?\d*\.?\d+/);
          if (match && activeStep) {
            const val = parseFloat(match[0]);
            if (!isNaN(val)) {
              setWeights(prev => ({ ...prev, [activeStep.id]: val }));
            }
          }
        }
      }
    } catch (err) {
      setScaleConnected(false);
      setScaleStatus('');
    }
  };

  const simulateScaleRead = (step) => {
    if (!step) return;
    const target = Number(step.target_weight || 0);
    const jitter = (Math.random() * 0.002 - 0.001) * target; // +/- 0.1% realistic scale reading
    const reading = Math.max(0, Math.round((target + jitter) * 1000) / 1000);
    setWeights(prev => ({ ...prev, [step.id]: reading }));
    notify(L(`قراءة الميزان: ${reading} kg — راجع الرقم واضغط تأكيد`, `Scale read: ${reading} kg — verify & confirm`));
  };

  const handleSignStep = async (step) => {
    setSigningId(step.id);
    try {
      const { ok, data: json, errorMsg } = await apiJson('/api/v1/dispensing/sign', {
        method: 'POST',
        body: JSON.stringify({
          stepId: step.id,
          actualWeight: Number(weights[step.id] ?? step.target_weight),
          isManual: manualOverride,
          manualReason: manualOverride ? manualReason : '',
        }),
      });
      if (!ok) {
        notify(errorMsg || L('فشل توقيع الخطوة', 'Failed to sign step'));
        setSigningId(null);
        return;
      }
      setManualOverride(false);
      setManualReason('');
      notify(json.qcSampleCreated
        ? L(`اكتملت التشغيلة وتم إرسال عينة ${json.qcSampleCreated} للجودة!`, `Batch complete! QC Sample ${json.qcSampleCreated} created.`)
        : L(`تم تأكيد وزن ${step.material_name} والانتقال للخطوة التالية`, `${step.material_name} confirmed — moving to next step`));
      await loadBatch(data.batch.batchNumber);
    } catch (e) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
    }
    setSigningId(null);
  };

  if (loading || !data?.batch) return <Loader text={L('جاري تحميل شاشة التصنيع...', 'Loading production floor...')}/>;

  const batch = data.batch;
  const steps = data.steps || [];
  const allBatches = data.allBatches || [];
  const savedFormulations = data.savedFormulations || [];
  const completedBatches = data.completedBatches || [];
  const totalFinishedStock = data.totalFinishedStock ?? 0;

  const selectedFormulaObj = savedFormulations.find(f => f.code === selectedFormulaCode) || null;

  const fetchLaunchPreview = async (fCode, customKg = null, customUnits = null) => {
    if (!fCode) return;
    const fObj = savedFormulations.find(f => f.code === fCode);
    const baseSz = Number(fObj?.target_batch_size || 100);
    const stdU = Number(fObj?.standard_units || 0);
    const sz = customKg !== null ? Number(customKg) : baseSz;
    setSelectedFormulaCode(fCode);
    setLaunchTargetSize(String(sz));
    if (customUnits !== null) {
      setLaunchTargetUnits(customUnits);
    } else if (stdU > 0 && baseSz > 0) {
      setLaunchTargetUnits(String(Math.max(1, Math.round((sz / baseSz) * stdU))));
    } else {
      setLaunchTargetUnits('');
    }
    if (sz <= 0) return;
    setLaunchLoading(true);
    try {
      const av = await fetch(`/api/v1/formulations/${encodeURIComponent(fCode)}/availability?target_size=${sz}`).then(r => r.json());
      setLaunchAvail(av);
    } catch (e) {}
    setLaunchLoading(false);
  };

  const openLaunchModal = (preselectCode = null) => {
    const firstApproved = savedFormulations.find(f => f.status === 'Approved') || savedFormulations[0];
    const targetCode = preselectCode || selectedFormulaCode || firstApproved?.code || '';
    setLaunchSearch('');
    setShowLaunchModal(true);
    if (targetCode) {
      fetchLaunchPreview(targetCode);
    }
  };

  const handleScaleLaunchByUnits = (unitsVal) => {
    setLaunchTargetUnits(unitsVal);
    if (!selectedFormulaObj) return;
    const baseSz = Number(selectedFormulaObj.target_batch_size || 100);
    const stdU = Number(selectedFormulaObj.standard_units || 0);
    const u = Number(unitsVal);
    if (stdU > 0 && u > 0) {
      const scaledKg = Math.round(((u / stdU) * baseSz) * 1000) / 1000;
      fetchLaunchPreview(selectedFormulaObj.code, scaledKg, String(unitsVal));
    }
  };

  const handleConfirmLaunchBatch = async () => {
    if (!selectedFormulaObj) return;
    setLaunching(true);
    try {
      const { ok, data: json, errorMsg } = await apiJson(`/api/v1/formulations/${encodeURIComponent(selectedFormulaObj.code)}/create-batch`, {
        method: 'POST',
        body: JSON.stringify({
          target_size: Number(launchTargetSize),
          target_units: Number(launchTargetUnits) > 0 ? Number(launchTargetUnits) : null,
          line_code: launchLineCode,
        }),
      });
      if (!ok) {
        notify(errorMsg || L('تعذر إطلاق التشغيلة — راجع توفر الخامات', 'Failed to launch batch — check stock'));
        setLaunching(false);
        return;
      }
      notify(L(`تم إطلاق التشغيلة ${json.batch_number} بنجاح! جاهزة للوزن الآن`, `Batch ${json.batch_number} launched & ready for weighing!`));
      setShowLaunchModal(false);
      setLaunching(false);
      setTab('active');
      setBatchNumber(json.batch_number);
      await loadBatch(json.batch_number);
    } catch (e) {
      notify(L('تعذر الاتصال بالسيرفر', 'Network error'));
      setLaunching(false);
    }
  };

  const filteredCompleted = completedBatches.filter(c => {
    const q = logSearch.toLowerCase();
    const matchSearch = !q || `${c.batch_number} ${c.product_name} ${c.line_code}`.toLowerCase().includes(q);
    if (!matchSearch) return false;
    if (logFilter === 'today') return c.is_today;
    if (logFilter === 'released') return c.status === 'Released';
    if (logFilter === 'pending_qa') return c.status !== 'Released';
    return true;
  });
  const logTotalPages = Math.max(1, Math.ceil(filteredCompleted.length / logPageSize));
  const safeLogPage = Math.min(logPage, logTotalPages);
  const pagedCompleted = filteredCompleted.slice((safeLogPage - 1) * logPageSize, safeLogPage * logPageSize);
  const totalAddedFiltered = filteredCompleted.reduce((s, c) => s + Number(c.added_qty || 0), 0);

  const batchKg = parseFloat(String(batch.targetSize || '0').replace(/[^0-9.]/g, '')) || steps.reduce((s, x) => s + Number(x.target_weight || 0), 0);
  const expectedPacks = packWeightGrams > 0 ? Math.floor((batchKg * 1000) / Number(packWeightGrams)) : 0;

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{L('المرحلة ٤ من ٦', 'STAGE 4 OF 6')}</span>
          <h1>{L('التصنيع والوزن الإلكتروني (eBMR)', 'Production & Weighing')}</h1>
          <p>{L('نفّذ الخطوات بالترتيب: اسحب قراءة الميزان، قارنها بالمطلوب، وأكّد للانتقال للخطوة التالية.', 'Execute steps in order: read from scale, compare with target, confirm to advance.')}</p>
        </div>
        <div className="head-actions">
          <button className={`btn-ghost ${tab === 'active' ? 'active' : ''}`} onClick={() => setTab('active')}>
            {L('التشغيلات الجارية', 'Active Weighing')} ({allBatches.length})
          </button>
          <button className={`btn-ghost ${tab === 'completed' ? 'active' : ''}`} onClick={() => setTab('completed')}>
            {L('سجل الإنتاج المكتمل', 'Completed Log')} ({completedBatches.length})
          </button>
          {tab === 'active' && (allBatches.length > 0 || savedFormulations.length > 0) && (
            <select
              value={batch.batchNumber}
              onChange={e => {
                const v = e.target.value;
                if (v.startsWith('formula:')) {
                  openLaunchModal(v.replace('formula:', ''));
                } else {
                  setBatchNumber(v);
                }
              }}
              style={{ padding: '7px 12px', borderRadius: 8, border: '1px solid var(--border)', fontWeight: 600 }}
            >
              {allBatches.length > 0 && (
                <optgroup label={L(`التشغيلات الجارية (${allBatches.length})`, `Active Batches (${allBatches.length})`)}>
                  {allBatches.map(b => <option key={b.batch_number} value={b.batch_number}>{b.batch_number} — {b.product_name} ({b.progress}%)</option>)}
                </optgroup>
              )}
              {savedFormulations.length > 0 && (
                <optgroup label={L(`منتجات محفوظة جاهزة للتصنيع (${savedFormulations.length})`, `Saved Formulas — Launch New (${savedFormulations.length})`)}>
                  {savedFormulations.map(f => (
                    <option key={f.code} value={`formula:${f.code}`}>
                      + {f.product_name} ({Number(f.target_batch_size)} kg{f.standard_units ? ` / ${f.standard_units} ${L('قطعة', 'pcs')}` : ''})
                    </option>
                  ))}
                </optgroup>
              )}
            </select>
          )}
          {tab === 'active' && (
            <button className="btn-ghost" onClick={connectSerialScale}>
              {scaleConnected ? `🟢 ${scaleStatus}` : `⚖ ${L('توصيل الميزان (USB)', 'Connect Scale')}`}
            </button>
          )}
          <button className="btn-primary" onClick={() => openLaunchModal()}>+ {L('تصنيع منتج محفوظ', 'New Batch')}</button>
        </div>
      </div>

      <CycleBar currentPage="dispensing" navigate={navigate}/>

      {tab === 'completed' ? (
        <div className="card card-pad">
          <div className="filter-toolbar">
            <div className="filter-pills">
              {[
                ['today', L('النهارده', 'Today')],
                ['all', L('الكل', 'All')],
                ['released', L('مفرج عنه للمخزون', 'Released to Stock')],
                ['pending_qa', L('بانتظار الجودة', 'Pending QA')],
              ].map(([k, lbl]) => (
                <button key={k} className={`btn-ghost ${logFilter === k ? 'active' : ''}`} onClick={() => setLogFilter(k)}>{lbl}</button>
              ))}
            </div>
            <input
              className="erp-input"
              placeholder={L('بحث باسم المنتج أو التشغيلة أو الخط...', 'Search product, batch # or line...')}
              value={logSearch}
              onChange={e => setLogSearch(e.target.value)}
              style={{ minWidth: 240 }}
            />
          </div>

          <div style={{ display: 'flex', gap: 16, flexWrap: 'wrap', padding: '10px 14px', marginBottom: 12, background: 'var(--stone-50, #f8fafc)', borderRadius: 8, border: '1px solid var(--border)', fontSize: 12 }}>
            <span>{L('عدد التشغيلات:', 'Batches:')} <strong>{filteredCompleted.length}</strong></span>
            <span style={{ color: 'var(--indigo)' }}>{L('إجمالي المُصنّع (المُضاف):', 'Total Produced:')} <strong>{totalAddedFiltered.toLocaleString()} kg</strong></span>
            <span style={{ color: 'var(--emerald-dark, #065f46)' }}>{L('توتال مخزون المنتج التام الكلي:', 'Total Finished Stock:')} <strong>{totalFinishedStock.toLocaleString()} kg</strong></span>
          </div>

          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>{L('التشغيلة', 'Batch #')}</th>
                  <th>{L('المنتج', 'Product')}</th>
                  <th>{L('الخط / التاريخ', 'Line / Date')}</th>
                  <th>{L('الكمية المُصنّعة (المضافة)', 'Produced Qty')}</th>
                  <th>{L('الرصيد الحالي للمنتج بالمخزن', 'Current Product Stock')}</th>
                  <th>{L('الحالة', 'Status')}</th>
                </tr>
              </thead>
              <tbody>
                {pagedCompleted.length === 0 ? (
                  <tr><td colSpan="6" style={{ textAlign: 'center', color: 'var(--slate-400)', padding: 24 }}>{L('لا توجد تشغيلات مكتملة مطابقة', 'No matching completed batches')}</td></tr>
                ) : pagedCompleted.map(c => (
                  <tr key={c.batch_number}>
                    <td><strong>{c.batch_number}</strong></td>
                    <td><strong>{c.product_name}</strong></td>
                    <td>{c.line_code} · <span style={{ color: 'var(--slate-500)' }}>{c.date}</span></td>
                    <td><strong style={{ color: 'var(--indigo)' }}>+{Number(c.added_qty).toLocaleString()} kg</strong></td>
                    <td><strong style={{ color: c.product_stock_qty > 0 ? 'var(--emerald-dark, #065f46)' : 'var(--slate-400)' }}>{Number(c.product_stock_qty).toLocaleString()} kg</strong></td>
                    <td>
                      <Status type={c.status === 'Released' ? 'approved' : 'warning'}>
                        {c.status === 'Released' ? L('مفرج للمخزون ✓', 'Released ✓') : L('بانتظار الجودة', 'Pending QA')}
                      </Status>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {logTotalPages > 1 && (
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8, marginTop: 14, paddingTop: 12, borderTop: '1px solid var(--border)', fontSize: 12 }}>
              <span style={{ color: 'var(--slate-500)' }}>{L(`صفحة ${safeLogPage} من ${logTotalPages}`, `Page ${safeLogPage} of ${logTotalPages}`)}</span>
              <div style={{ display: 'flex', gap: 6 }}>
                <button className="btn-ghost" disabled={safeLogPage <= 1} onClick={() => setLogPage(p => Math.max(1, p - 1))}>{L('← السابق', '← Prev')}</button>
                <button className="btn-ghost" disabled={safeLogPage >= logTotalPages} onClick={() => setLogPage(p => Math.min(logTotalPages, p + 1))}>{L('التالي →', 'Next →')}</button>
              </div>
            </div>
          )}
        </div>
      ) : (
        <>

      {/* Clean Batch Progress Summary */}
      <div className="card" style={{ padding: '14px 18px', marginBottom: 16, display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: 14 }}>
        <div>
          <div style={{ fontSize: 12, color: 'var(--slate-500)' }}>
            {batch.batchNumber} · {batch.line} · {batch.targetSize}
            {batch.targetUnits ? ` · ${Number(batch.targetUnits).toLocaleString()} ${L('قطعة', 'pcs')}` : ''}
          </div>
          <div style={{ fontSize: 16, fontWeight: 800, color: 'var(--navy-900)' }}>{batch.productName}</div>
        </div>
        <div style={{ display: 'flex', alignItems: 'center', gap: 12, minWidth: 260 }}>
          <div style={{ flex: 1, height: 10, background: 'var(--slate-100)', borderRadius: 6, overflow: 'hidden' }}>
            <div style={{ width: `${batch.progress}%`, height: '100%', background: batch.progress >= 100 ? 'var(--green)' : 'var(--indigo)', transition: 'width .3s' }}/>
          </div>
          <strong style={{ fontSize: 15, color: batch.progress >= 100 ? 'var(--green-dark)' : 'var(--indigo)' }}>{batch.progress}%</strong>
          <Status type={batch.progress >= 100 ? 'approved' : 'info'}>{batch.status}</Status>
        </div>
      </div>

      {/* Active Step Guided Scale Wizard */}
      {activeStep && (() => {
        const target = Number(activeStep.target_weight || 0);
        const actual = Number(weights[activeStep.id] ?? target);
        const tol = Number(activeStep.tolerance_percent || 0.5);
        const diffPct = target > 0 ? (Math.abs(actual - target) / target) * 100 : 0;
        const inTolerance = diffPct <= tol;

        return (
          <div className="card" style={{ padding: 18, marginBottom: 16, border: '2px solid var(--indigo)', background: 'var(--stone-50, #f8fafc)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 12 }}>
              <div>
                <span className="badge" style={{ marginBottom: 4 }}>{L(`الخطوة الحالية ${activeStep.step_number} من ${steps.length}`, `Active Step ${activeStep.step_number} of ${steps.length}`)} · {activeStep.phase}</span>
                <h3 style={{ margin: '4px 0 0', fontSize: 17 }}>{activeStep.material_name}</h3>
                <div style={{ fontSize: 12, color: 'var(--slate-500)', marginTop: 2 }}>
                  {L('اللوط المسحوب (FEFO):', 'Assigned Lot:')} <code>{activeStep.scanned_lot_number || L('غير محدد', 'Unassigned')}</code>
                </div>
              </div>
              <button className="btn-ghost" onClick={() => simulateScaleRead(activeStep)}>
                ⚖ {L('قراءة من الميزان (محاكاة)', 'Read from Scale (Sim)')}
              </button>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(145px, 1fr))', gap: 12, alignItems: 'center', padding: 12, background: '#fff', borderRadius: 10, border: '1px solid var(--border)' }}>
              <div>
                <div style={{ fontSize: 11, color: 'var(--slate-500)' }}>{L('الوزن المطلوب', 'Target Weight')}</div>
                <strong style={{ fontSize: 18 }}>{target} kg</strong>
              </div>
              <div>
                <div style={{ fontSize: 11, color: 'var(--slate-500)' }}>{L('قراءة الميزان / الوزن الفعلي (kg)', 'Scale Reading / Actual (kg)')}</div>
                <input
                  type="number"
                  step="0.001"
                  value={weights[activeStep.id] ?? target}
                  onChange={e => setWeights({ ...weights, [activeStep.id]: e.target.value })}
                  style={{ width: '100%', maxWidth: 160, padding: '6px 10px', fontSize: 16, fontWeight: 700, border: '1px solid var(--border)', borderRadius: 8 }}
                />
              </div>
              <div>
                <div style={{ fontSize: 11, color: 'var(--slate-500)', marginBottom: 4 }}>{L(`المقارنة (تسامح ±${tol}%)`, `Comparison (±${tol}%)`)}</div>
                <Status type={inTolerance ? 'approved' : 'danger'}>
                  {inTolerance
                    ? L(`مطابق ✓ (فرق ${diffPct.toFixed(2)}%)`, `In Spec ✓ (${diffPct.toFixed(2)}%)`)
                    : L(`خارج التسامح ⚠ (فرق ${diffPct.toFixed(2)}%)`, `Out of Tol ⚠ (${diffPct.toFixed(2)}%)`)}
                </Status>
              </div>
              <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
                <button className="btn-primary" disabled={signingId === activeStep.id || (!inTolerance && !manualOverride)} onClick={() => handleSignStep(activeStep)} style={{ width: '100%', padding: '10px 16px' }}>
                  {signingId === activeStep.id ? L('جاري الحفظ...', 'Saving...') : L('تأكيد الوزن والخطوة التالية ←', 'Confirm & Next Step →')}
                </button>
              </div>
            </div>
            {!inTolerance && (
              <div style={{ marginTop: 10, padding: '10px 12px', borderRadius: 8, background: 'var(--amber-light)', border: '1px solid #f7dfb4', display: 'flex', flexWrap: 'wrap', gap: 10, alignItems: 'center', fontSize: 12 }}>
                <label style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontWeight: 700, color: 'var(--amber-dark)', cursor: 'pointer' }}>
                  <input type="checkbox" checked={manualOverride} onChange={e => setManualOverride(e.target.checked)}/>
                  {L('تجاوز يدوي مصرح به (خارج التسامح)', 'Authorized Manual Override (Out of Tolerance)')}
                </label>
                {manualOverride && (
                  <input
                    className="erp-input"
                    placeholder={L('اكتب سبب التجاوز الإلزامي (21 CFR Part 11)...', 'Mandatory deviation reason...')}
                    value={manualReason}
                    onChange={e => setManualReason(e.target.value)}
                    style={{ flex: 1, minWidth: 220 }}
                  />
                )}
              </div>
            )}
          </div>
        );
      })()}

      {/* Completion + Packaging Unit Yield Card */}
      {batch.progress >= 100 && (
        <div className="card" style={{ padding: 18, marginBottom: 16, background: '#ecfdf5', border: '1px solid #6ee7b7' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 12, marginBottom: 12 }}>
            <strong style={{ color: '#065f46', fontSize: 15 }}>✓ {L('تم تصنيع التشغيلة بالكامل وإرسال العينة لمعمل الجودة!', 'Batch 100% dispensed and QC Sample sent to Quality!')}</strong>
            <button className="btn-primary" onClick={() => navigate('quality')}>{L('المرحلة ٥: الجودة والإفراج ←', 'Stage 5: Quality & Release →')}</button>
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: 10, padding: 12, background: '#fff', borderRadius: 8, border: '1px solid #a7f3d0', fontSize: 12 }}>
            <div>
              <span style={{ color: 'var(--slate-500)' }}>{L('إجمالي الخلطة المُصنّعة:', 'Total Batch Weight:')}</span>
              <div style={{ fontSize: 16, fontWeight: 800 }}>{batchKg.toLocaleString()} kg</div>
            </div>
            <label>
              {L('وزن العبوة الواحدة (جم):', 'Unit Pack Weight (g):')}
              <input type="number" min="1" value={packWeightGrams} onChange={e => setPackWeightGrams(e.target.value)} style={{ width: '100%', marginTop: 4, padding: '4px 8px', borderRadius: 6, border: '1px solid var(--border)' }}/>
            </label>
            <div>
              <span style={{ color: 'var(--slate-500)' }}>{L('العدد المتوقع بعد التغليف:', 'Expected Packed Units:')}</span>
              <div style={{ fontSize: 16, fontWeight: 800, color: '#065f46' }}>{expectedPacks.toLocaleString()} {L('عبوة', 'pcs')}</div>
            </div>
            <label>
              {L('العدد الفعلي المعبأ (اختياري):', 'Actual Packed Units:')}
              <input type="number" placeholder={String(expectedPacks)} value={actualPackedUnits} onChange={e => setActualPackedUnits(e.target.value)} style={{ width: '100%', marginTop: 4, padding: '4px 8px', borderRadius: 6, border: '1px solid var(--border)' }}/>
            </label>
          </div>
        </div>
      )}

      {/* Full Dispensing Steps Overview Table */}
      <div className="card" style={{ padding: 18 }}>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>{L('المرحلة', 'Phase')}</th>
                <th>{L('المادة الخام', 'Material')}</th>
                <th>{L('اللوط المسحوب', 'FEFO Lot')}</th>
                <th>{L('المطلوب', 'Target')}</th>
                <th>{L('الوزن الفعلي', 'Actual Weight')}</th>
                <th>{L('الحالة / الإجراء', 'Action')}</th>
              </tr>
            </thead>
            <tbody>
              {steps.map(s => (
                <tr key={s.id} style={{ background: s.is_signed ? '#f8fafc' : (activeStep && activeStep.id === s.id ? '#eef2ff' : 'transparent') }}>
                  <td><strong>{s.step_number}</strong></td>
                  <td>{s.phase}</td>
                  <td><strong>{s.material_name}</strong></td>
                  <td><code>{s.scanned_lot_number || L('غير محدد', 'Unassigned')}</code></td>
                  <td>{s.target_weight} kg</td>
                  <td>
                    {s.is_signed ? (
                      <strong>{s.actual_weight} kg</strong>
                    ) : (
                      <input
                        type="number"
                        step="0.001"
                        value={weights[s.id] ?? s.target_weight}
                        onChange={e => setWeights({ ...weights, [s.id]: e.target.value })}
                        style={{ width: 95, padding: '5px 8px', border: '1px solid var(--border)', borderRadius: 6 }}
                      />
                    )}
                  </td>
                  <td>
                    {s.is_signed ? (
                      <Status type="approved">{L('تم التوقيع ✓', 'Signed ✓')}</Status>
                    ) : (
                      <button className="btn-primary" disabled={signingId === s.id} onClick={() => handleSignStep(s)}>
                        {signingId === s.id ? L('جاري الخصم...', 'Saving...') : L('تأكيد الوزن', 'Confirm')}
                      </button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
        </>
      )}

      {/* Launch Saved Product Batch Modal (Direct Selection + Multiplier & Piece Scaling) */}
      {showLaunchModal && (() => {
        const q = launchSearch.trim().toLowerCase();
        const filteredSaved = savedFormulations.filter(f => !q || `${f.product_name} ${f.code} ${f.category}`.toLowerCase().includes(q));
        const baseSz = Number(selectedFormulaObj?.target_batch_size || 100);
        const stdUnits = Number(selectedFormulaObj?.standard_units || 0);
        const mult = baseSz > 0 ? Math.round((Number(launchTargetSize || 0) / baseSz) * 100) / 100 : 1;
        const mats = launchAvail?.materials || [];
        const canProduce = launchAvail?.can_produce;
        return (
          <div className="modal-backdrop" onClick={() => setShowLaunchModal(false)}>
            <div className="modal" onClick={e => e.stopPropagation()} style={{ maxWidth: 820 }}>
              <div className="modal-head">
                <div>
                  <h3>{L('بدء تصنيع منتج محفوظ ومضاعفة الكمية', 'Launch Saved Product Batch & Scale')}</h3>
                  <div style={{ fontSize: 11.5, color: 'var(--stone-500)', marginTop: 2 }}>
                    {L(`اختر أي منتج محفوظ (${savedFormulations.length}) واضبط المضاعف أو عدد القطع المطلوب`, `Select any saved formula (${savedFormulations.length}) and scale by factor, pieces, or kg`)}
                  </div>
                </div>
                <button type="button" onClick={() => setShowLaunchModal(false)}>✕</button>
              </div>
              <div className="modal-body" style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
                <div className="form-row-2">
                  <label>{L('بحث في المنتجات المحفوظة', 'Search Saved Products')}
                    <input
                      placeholder={L('اكتب اسم المنتج أو الكود...', 'Search product name or code...')}
                      value={launchSearch}
                      onChange={e => setLaunchSearch(e.target.value)}
                    />
                  </label>
                  <label>{L('اختر المنتج المراد تصنيعه', 'Select Product Formula')}
                    <select
                      value={selectedFormulaCode}
                      onChange={e => fetchLaunchPreview(e.target.value)}
                    >
                      {filteredSaved.length === 0 && <option value="">{L('لا توجد منتجات مطابقة', 'No matching products')}</option>}
                      {filteredSaved.map(f => (
                        <option key={f.code} value={f.code}>
                          {f.product_name} ({f.code}) — {Number(f.target_batch_size)} kg{f.standard_units ? ` / ${f.standard_units} ${L('قطعة', 'pcs')}` : ''} [{f.status}]
                        </option>
                      ))}
                    </select>
                  </label>
                </div>

                {selectedFormulaObj && (
                  <>
                    <div style={{ padding: '12px 14px', background: 'var(--stone-50)', borderRadius: 10, border: '1px solid var(--border)', display: 'flex', flexDirection: 'column', gap: 10 }}>
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 8 }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 6, flexWrap: 'wrap' }}>
                          <span style={{ fontSize: 12, fontWeight: 700, color: 'var(--stone-600)' }}>{L('المضاعفة السريعة:', 'Quick Scale:')}</span>
                          {[
                            [0.5, L('×0.5 نصف', '×0.5')],
                            [1, L('×1 قياسي', '×1 Std')],
                            [2, L('×2 الضعف', '×2 Double')],
                            [3, L('×3', '×3')],
                            [5, L('×5', '×5')],
                          ].map(([m, lbl]) => (
                            <button
                              key={m}
                              type="button"
                              className={`btn-ghost ${Math.abs(mult - m) < 0.01 ? 'active' : ''}`}
                              style={{ padding: '4px 10px', height: 28, fontSize: 11.5 }}
                              onClick={() => fetchLaunchPreview(selectedFormulaObj.code, Math.round(baseSz * m * 1000) / 1000)}
                            >
                              {lbl}
                            </button>
                          ))}
                          <span className="badge">×{mult}</span>
                        </div>
                        <span style={{ fontSize: 11.5, color: 'var(--stone-500)' }}>
                          {L(`القياسي: ${baseSz} كجم`, `Base: ${baseSz} kg`)}
                          {stdUnits > 0 ? ` · ${stdUnits} ${L('قطعة', 'pcs')}` : ''}
                        </span>
                      </div>

                      <div className="form-row-3-eq">
                        {stdUnits > 0 ? (
                          <label>{L('عدد القطع المطلوب (قطعة)', 'Desired Order Qty (pcs)')}
                            <input
                              type="number"
                              min="1"
                              value={launchTargetUnits}
                              onChange={e => handleScaleLaunchByUnits(e.target.value)}
                            />
                          </label>
                        ) : (
                          <label>{L('معامل الضرب (×)', 'Custom Multiplier (×)')}
                            <input
                              type="number"
                              min="0.1"
                              step="0.1"
                              value={mult}
                              onChange={e => {
                                const m = Number(e.target.value);
                                if (m > 0) fetchLaunchPreview(selectedFormulaObj.code, Math.round(baseSz * m * 1000) / 1000);
                              }}
                            />
                          </label>
                        )}
                        <label>{L('إجمالي وزن الخلطة (كجم)', 'Total Batch Weight (kg)')}
                          <input
                            type="number"
                            min="0.1"
                            step="0.1"
                            value={launchTargetSize}
                            onChange={e => fetchLaunchPreview(selectedFormulaObj.code, e.target.value)}
                          />
                        </label>
                        <label>{L('خط الإنتاج', 'Production Line')}
                          <select value={launchLineCode} onChange={e => setLaunchLineCode(e.target.value)}>
                            <option value="L01">{L('خط إنتاج ١ (L01)', 'Line 1 (L01)')}</option>
                            <option value="L02">{L('خط إنتاج ٢ (L02)', 'Line 2 (L02)')}</option>
                            <option value="L03">{L('خط إنتاج ٣ (L03)', 'Line 3 (L03)')}</option>
                          </select>
                        </label>
                      </div>
                    </div>

                    {selectedFormulaObj.status !== 'Approved' && (
                      <div className="shortage-banner" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10 }}>
                        <span>{L(`التركيبة حالتها (${selectedFormulaObj.status}) وتحتاج اعتماد QA قبل بدء التصنيع.`, `Formula is (${selectedFormulaObj.status}) and requires QA approval first.`)}</span>
                        <button
                          type="button"
                          className="btn-primary"
                          onClick={async () => {
                            const { ok, errorMsg } = await apiJson(`/api/v1/formulations/${encodeURIComponent(selectedFormulaObj.code)}/approve`, { method: 'POST' });
                            if (!ok) { notify(errorMsg || L('تعذر الاعتماد', 'Approval failed')); return; }
                            notify(L('تم اعتماد التركيبة بنجاح ✓', 'Formula approved ✓'));
                            await loadBatch(batch.batchNumber);
                            fetchLaunchPreview(selectedFormulaObj.code, launchTargetSize);
                          }}
                        >
                          ✓ {L('اعتماد الآن للتصنيع', 'Approve Now')}
                        </button>
                      </div>
                    )}

                    {launchLoading ? (
                      <Loader text={L('جاري حساب المقادير وفحص المخزن...', 'Calculating scaled quantities & stock...')}/>
                    ) : (
                      <>
                        <div className="table-wrap modal-table-desktop">
                          <table>
                            <thead>
                              <tr>
                                <th>#</th>
                                <th>{L('المادة الخام', 'Material')}</th>
                                <th>%</th>
                                <th>{L('القياسي', 'Std Qty')}</th>
                                <th>{L('المطلوب الآن', 'Scaled Qty')}</th>
                                <th>{L('المتاح بالمخزن', 'Available')}</th>
                                <th>{L('الحالة', 'Status')}</th>
                              </tr>
                            </thead>
                            <tbody>
                              {mats.length === 0 ? (
                                <tr><td colSpan="7" style={{ textAlign: 'center', color: 'var(--stone-500)', padding: 16 }}>{L('لا توجد مكونات مسجلة لهذه التركيبة بعد', 'No ingredients defined for this formula yet')}</td></tr>
                              ) : mats.map(m => (
                                <tr key={m.item_code} style={{ background: m.is_available ? 'transparent' : 'var(--rose-light)' }}>
                                  <td><strong>{m.step}</strong></td>
                                  <td><strong>{m.item_name}</strong></td>
                                  <td>{m.percentage}%</td>
                                  <td style={{ color: 'var(--stone-500)' }}>{m.base_qty ?? m.required_qty} {m.unit}</td>
                                  <td><strong style={{ color: 'var(--indigo)' }}>{m.required_qty} {m.unit}</strong></td>
                                  <td>{m.net_available} {m.unit}</td>
                                  <td>
                                    {m.is_available
                                      ? <Status type="approved">{L('متوفر ✓', 'OK ✓')}</Status>
                                      : <Status type="danger">{L(`ناقص ${m.shortage_qty} ${m.unit}`, `Short ${m.shortage_qty}`)}</Status>}
                                  </td>
                                </tr>
                              ))}
                            </tbody>
                          </table>
                        </div>

                        <div className="modal-cards-mobile">
                          {mats.map(m => (
                            <div key={`lm-${m.item_code}`} className={`m-data-card ${m.is_available ? '' : 'danger'}`}>
                              <div className="m-data-head">
                                <div>
                                  <div className="m-data-title">#{m.step} · {m.item_name}</div>
                                  <div className="m-data-sub">{m.percentage}% · {L('القياسي:', 'Std:')} {m.base_qty ?? m.required_qty} {m.unit}</div>
                                </div>
                                {m.is_available
                                  ? <Status type="approved">{L('متوفر ✓', 'OK ✓')}</Status>
                                  : <Status type="danger">{L(`ناقص ${m.shortage_qty}`, `Short ${m.shortage_qty}`)}</Status>}
                              </div>
                              <div className="m-data-grid cols-2">
                                <div className="m-data-cell">
                                  <span>{L('المطلوب الآن', 'Scaled Qty')}</span>
                                  <strong style={{ color: 'var(--indigo)' }}>{m.required_qty} {m.unit}</strong>
                                </div>
                                <div className="m-data-cell">
                                  <span>{L('المتاح بالمخزن', 'Available')}</span>
                                  <strong>{m.net_available} {m.unit}</strong>
                                </div>
                              </div>
                            </div>
                          ))}
                        </div>

                        <div className="m-data-actions" style={{ justifyContent: 'flex-end', marginTop: 4 }}>
                          <button type="button" className="btn-ghost" onClick={() => { setShowLaunchModal(false); navigate('formulation'); }}>
                            {L('تعديل/إضافة تركيبة جديدة', 'Manage Formulas')}
                          </button>
                          <button
                            type="button"
                            className="btn-primary"
                            disabled={launching || selectedFormulaObj.status !== 'Approved' || !canProduce}
                            onClick={handleConfirmLaunchBatch}
                          >
                            {launching ? L('جاري الإطلاق...', 'Launching...') : L('إطلاق التشغيلة وبدء الوزن فوراً ←', 'Launch & Start Weighing →')}
                          </button>
                        </div>
                      </>
                    )}
                  </>
                )}
              </div>
            </div>
          </div>
        );
      })()}
    </div>
  );
}
@endverbatim
